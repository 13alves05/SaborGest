<?php
// ============================================
// CANCELAR TURNO (RF05)
// ============================================
// Método: POST
// Dados esperados: id
// ============================================

require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa POST.']);
    exit;
}

autenticar(['gerente']); // RF05 - só o gerente gere turnos

$id = $_POST['id'] ?? '';

if ($id === '' || !ctype_digit((string)$id)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o id do turno.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    $stmt = $pdo->prepare("SELECT id, estado FROM turnos WHERE id = ?");
    $stmt->execute([$id]);
    $turno = $stmt->fetch();

    if (!$turno) {
        http_response_code(404);
        echo json_encode(['erro' => 'Turno não encontrado.']);
        exit;
    }

    if ($turno['estado'] === 'concluido') {
        http_response_code(400);
        echo json_encode(['erro' => 'Não é possível cancelar um turno já concluído.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE turnos SET estado = 'cancelado' WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['sucesso' => true, 'mensagem' => 'Turno cancelado com sucesso.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}