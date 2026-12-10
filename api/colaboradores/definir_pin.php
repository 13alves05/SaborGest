<?php
// ============================================
// DEFINIR/REPOR PIN DE UM COLABORADOR (RF03)
// ============================================
// Método: POST
// Dados esperados: id, pin (4 dígitos)
// Só o gerente pode fazer isto.
// ============================================

require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa POST.']);
    exit;
}

autenticar(['gerente']);

$id = $_POST['id'] ?? '';
$pin = trim($_POST['pin'] ?? '');

if ($id === '' || !ctype_digit((string)$id)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o id do colaborador.']);
    exit;
}

if (!preg_match('/^\d{4}$/', $pin)) {
    http_response_code(400);
    echo json_encode(['erro' => 'O PIN deve ter exatamente 4 dígitos.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    $stmt = $pdo->prepare("SELECT id, role FROM utilizadores WHERE id = ?");
    $stmt->execute([$id]);
    $colaborador = $stmt->fetch();

    if (!$colaborador) {
        http_response_code(404);
        echo json_encode(['erro' => 'Colaborador não encontrado.']);
        exit;
    }

    $pin_hash = password_hash($pin, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE utilizadores SET pin_hash = ? WHERE id = ?");
    $stmt->execute([$pin_hash, $id]);

    echo json_encode(['sucesso' => true, 'mensagem' => 'PIN atualizado com sucesso.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}