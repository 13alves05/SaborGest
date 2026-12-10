<?php
// ============================================
// QUIOSQUE - PICAR PONTO (RF08, RF09, RF10, RF11, RF12)
// ============================================
// Método: POST
// Dados esperados: chave_dispositivo, utilizador_id, pin
//
// O sistema decide sozinho se é entrada ou saída:
//   - Se o funcionário já tem um turno em curso hoje → regista SAÍDA
//   - Senão, se tem um turno planeado para hoje → regista ENTRADA
//   - Senão → erro (não há turno para hoje)
// ============================================

require_once '../../config.php';
require_once '../../utils.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa POST.']);
    exit;
}

verificarChaveQuiosque();

$utilizadorId = $_POST['utilizador_id'] ?? '';
$pin = trim($_POST['pin'] ?? '');

if ($utilizadorId === '' || !ctype_digit((string)$utilizadorId) || $pin === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar utilizador_id e pin.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    // Limpa primeiro turnos esquecidos de dias anteriores
    fecharTurnosPendentes($pdo);

    // Confirma o funcionário e o PIN
    $stmt = $pdo->prepare(
        "SELECT id, nome, pin_hash, ativo FROM utilizadores WHERE id = ? AND role = 'funcionario'"
    );
    $stmt->execute([$utilizadorId]);
    $funcionario = $stmt->fetch();

    if (!$funcionario || !$funcionario['ativo']) {
        http_response_code(404);
        echo json_encode(['erro' => 'Funcionário não encontrado ou inativo.']);
        exit;
    }

    if (!$funcionario['pin_hash'] || !password_verify($pin, $funcionario['pin_hash'])) {
        http_response_code(401);
        echo json_encode(['erro' => 'PIN incorreto.']);
        exit;
    }

    // Existe um turno em curso (com registo aberto) para hoje?
    $stmt = $pdo->prepare(
        "SELECT t.id AS turno_id, t.data_inicio_prevista, t.data_fim_prevista,
                r.id AS registo_id, r.clock_in
         FROM turnos t
         JOIN registos_ponto r ON r.turno_id = t.id
         WHERE t.utilizador_id = ? AND r.clock_out IS NULL
         LIMIT 1"
    );
    $stmt->execute([$utilizadorId]);
    $turnoEmCurso = $stmt->fetch();

    if ($turnoEmCurso) {
        // ============ REGISTAR SAÍDA ============
        $agora = date('Y-m-d H:i:s');

        $clockIn = new DateTime($turnoEmCurso['clock_in']);
        $clockOut = new DateTime($agora);
        $horasTrabalhadas = round(($clockOut->getTimestamp() - $clockIn->getTimestamp()) / 3600, 2);

        $inicioPrevisto = new DateTime($turnoEmCurso['data_inicio_prevista']);
        $fimPrevisto = new DateTime($turnoEmCurso['data_fim_prevista']);
        $horasPrevistas = round(($fimPrevisto->getTimestamp() - $inicioPrevisto->getTimestamp()) / 3600, 2);

        $horasExtra = max(0, round($horasTrabalhadas - $horasPrevistas, 2));

        $stmt = $pdo->prepare(
            "UPDATE registos_ponto SET clock_out = ?, horas_trabalhadas = ?, horas_extra = ? WHERE id = ?"
        );
        $stmt->execute([$agora, $horasTrabalhadas, $horasExtra, $turnoEmCurso['registo_id']]);

        $stmt = $pdo->prepare("UPDATE turnos SET estado = 'concluido' WHERE id = ?");
        $stmt->execute([$turnoEmCurso['turno_id']]);

        echo json_encode([
            'sucesso' => true,
            'acao' => 'saida',
            'mensagem' => "Até já, {$funcionario['nome']}! Saída registada às " . date('H:i', strtotime($agora)) . ".",
            'horas_trabalhadas' => $horasTrabalhadas,
            'horas_extra' => $horasExtra
        ]);
        exit;
    }

    // Não há turno em curso OU existe um turno planeado para HOJE?
    $stmt = $pdo->prepare(
        "SELECT id FROM turnos 
         WHERE utilizador_id = ? AND estado = 'planeado' AND DATE(data_inicio_prevista) = ?
         ORDER BY data_inicio_prevista LIMIT 1"
    );
    $stmt->execute([$utilizadorId, date('Y-m-d')]);
    $turnoHoje = $stmt->fetch();

    if (!$turnoHoje) {
        http_response_code(404);
        echo json_encode(['erro' => "{$funcionario['nome']}, não tens nenhum turno agendado para hoje."]);
        exit;
    }

    // ============ REGISTAR ENTRADA ============
    $agora = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("INSERT INTO registos_ponto (turno_id, clock_in) VALUES (?, ?)");
    $stmt->execute([$turnoHoje['id'], $agora]);

    $stmt = $pdo->prepare("UPDATE turnos SET estado = 'em_curso' WHERE id = ?");
    $stmt->execute([$turnoHoje['id']]);

    echo json_encode([
        'sucesso' => true,
        'acao' => 'entrada',
        'mensagem' => "Bem-vindo, {$funcionario['nome']}! Entrada registada às " . date('H:i', strtotime($agora)) . "."
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}