<?php
// ============================================
// REGISTAR ENTRADA (RF08, RF10)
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

$sessao = autenticar(); // qualquer utilizador autenticado

$turnoId = $_POST['turno_id'] ?? '';

if ($turnoId === '' || !ctype_digit((string)$turnoId)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o turno_id.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    // Confirma que o turno existe (UC05 - pré-condição)
    $stmt = $pdo->prepare("SELECT id, utilizador_id, estado FROM turnos WHERE id = ?");
    $stmt->execute([$turnoId]);
    $turno = $stmt->fetch();

    if (!$turno) {
        http_response_code(404);
        echo json_encode(['erro' => 'Turno não encontrado.']);
        exit;
    }

    // RNF02 - um funcionário só pode registar entrada no seu próprio turno
    if ($sessao['role'] === 'funcionario' && $turno['utilizador_id'] != $sessao['utilizador_id']) {
        http_response_code(403);
        echo json_encode(['erro' => 'Não podes registar entrada num turno que não é teu.']);
        exit;
    }

    if ($turno['estado'] === 'cancelado') {
        http_response_code(400);
        echo json_encode(['erro' => 'Não é possível registar entrada num turno cancelado.']);
        exit;
    }

    // RF10 - entrada duplicada: já existe registo_ponto para este turno?
    $stmt = $pdo->prepare("SELECT id FROM registos_ponto WHERE turno_id = ?");
    $stmt->execute([$turnoId]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['erro' => 'Já existe um registo de entrada para este turno.']);
        exit;
    }

    // Regista a entrada com a hora atual do servidor
    $agora = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare(
        "INSERT INTO registos_ponto (turno_id, clock_in) VALUES (?, ?)"
    );
    $stmt->execute([$turnoId, $agora]);

    // Atualiza o estado do turno
    $stmt = $pdo->prepare("UPDATE turnos SET estado = 'em_curso' WHERE id = ?");
    $stmt->execute([$turnoId]);

    http_response_code(201);
    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Entrada registada com sucesso.',
        'clock_in' => $agora
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}