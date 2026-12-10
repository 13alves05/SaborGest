<?php
// ============================================
// QUIOSQUE - CONSULTAR AS MINHAS HORAS (RF04, RF13)
// ============================================
// Método: POST
// Dados esperados: chave_dispositivo, utilizador_id, pin
//
// Autenticação própria por PIN (não usa token de sessão), porque
// este ecrã corre no tablet partilhado, não num telemóvel pessoal.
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

    $stmt = $pdo->prepare(
        "SELECT id, nome, email, pin_hash, ativo FROM utilizadores WHERE id = ? AND role = 'funcionario'"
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

    // RF04 - dados do próprio perfil
    $perfil = ['id' => $funcionario['id'], 'nome' => $funcionario['nome'], 'email' => $funcionario['email']];

    // RF13 - histórico de horas (só os últimos 10 turnos, para não sobrecarregar o ecrã do tablet)
    $stmt = $pdo->prepare(
        "SELECT t.id AS turno_id, t.data_inicio_prevista, t.data_fim_prevista, t.estado,
                r.clock_in, r.clock_out, r.horas_trabalhadas, r.horas_extra, r.fechado_automaticamente
         FROM turnos t
         LEFT JOIN registos_ponto r ON r.turno_id = t.id
         WHERE t.utilizador_id = ?
         ORDER BY t.data_inicio_prevista DESC
         LIMIT 10"
    );
    $stmt->execute([$utilizadorId]);
    $historico = $stmt->fetchAll();

    $totalTrabalhadas = 0;
    $totalExtra = 0;
    foreach ($historico as $linha) {
        $totalTrabalhadas += (float)($linha['horas_trabalhadas'] ?? 0);
        $totalExtra += (float)($linha['horas_extra'] ?? 0);
    }

    echo json_encode([
        'sucesso' => true,
        'perfil' => $perfil,
        'total_horas_trabalhadas' => round($totalTrabalhadas, 2),
        'total_horas_extra' => round($totalExtra, 2),
        'historico' => $historico
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}