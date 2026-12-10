<?php
// ============================================
// REGISTAR SAÍDA (RF09, RF10, RF11, RF12)
// ============================================
// Método: POST
// Dados esperados: turno_id
// ============================================

require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa POST.']);
    exit;
}

$sessao = autenticar();

$turnoId = $_POST['turno_id'] ?? '';

if ($turnoId === '' || !ctype_digit((string)$turnoId)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o turno_id.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    // Vai buscar o turno (para saber a duração prevista) e o registo de ponto
    $stmt = $pdo->prepare(
        "SELECT t.utilizador_id, t.data_inicio_prevista, t.data_fim_prevista,
                r.id AS registo_id, r.clock_in, r.clock_out
         FROM turnos t
         JOIN registos_ponto r ON r.turno_id = t.id
         WHERE t.id = ?"
    );
    $stmt->execute([$turnoId]);
    $dados = $stmt->fetch();

    // RF10 - saída sem entrada
    if (!$dados) {
        http_response_code(400);
        echo json_encode(['erro' => 'Não existe registo de entrada para este turno.']);
        exit;
    }

    // RNF02 - um funcionário só pode registar saída no seu próprio turno
    if ($sessao['role'] === 'funcionario' && $dados['utilizador_id'] != $sessao['utilizador_id']) {
        http_response_code(403);
        echo json_encode(['erro' => 'Não podes registar saída num turno que não é teu.']);
        exit;
    }

    // RF10 - saída duplicada
    if ($dados['clock_out'] !== null) {
        http_response_code(409);
        echo json_encode(['erro' => 'Já existe um registo de saída para este turno.']);
        exit;
    }

    $agora = date('Y-m-d H:i:s');

    // RF11 - calcular horas trabalhadas
    $clockIn = new DateTime($dados['clock_in']);
    $clockOut = new DateTime($agora);
    $segundosTrabalhados = $clockOut->getTimestamp() - $clockIn->getTimestamp();
    $horasTrabalhadas = round($segundosTrabalhados / 3600, 2);

    // RF12 - calcular horas extra (trabalhadas acima do previsto no turno)
    $inicioPrevisto = new DateTime($dados['data_inicio_prevista']);
    $fimPrevisto = new DateTime($dados['data_fim_prevista']);
    $segundosPrevistos = $fimPrevisto->getTimestamp() - $inicioPrevisto->getTimestamp();
    $horasPrevistas = round($segundosPrevistos / 3600, 2);

    $horasExtra = max(0, round($horasTrabalhadas - $horasPrevistas, 2));

    // Guarda os resultados
    $stmt = $pdo->prepare(
        "UPDATE registos_ponto 
         SET clock_out = ?, horas_trabalhadas = ?, horas_extra = ? 
         WHERE id = ?"
    );
    $stmt->execute([$agora, $horasTrabalhadas, $horasExtra, $dados['registo_id']]);

    // Atualiza o estado do turno
    $stmt = $pdo->prepare("UPDATE turnos SET estado = 'concluido' WHERE id = ?");
    $stmt->execute([$turnoId]);

    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Saída registada com sucesso.',
        'clock_out' => $agora,
        'horas_previstas' => $horasPrevistas,
        'horas_trabalhadas' => $horasTrabalhadas,
        'horas_extra' => $horasExtra
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}