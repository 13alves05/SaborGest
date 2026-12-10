<?php
// ============================================
// DESATIVAR PRODUTO (RF15)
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
if ($id === '' || !ctype_digit((string)$id)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o id do produto.']);
    exit;
}

try {
    $pdo = getLigacaoBD();
    $stmt = $pdo->prepare("SELECT id FROM produtos WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['erro' => 'Produto não encontrado.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE produtos SET ativo = 0 WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['sucesso' => true, 'mensagem' => 'Produto desativado com sucesso.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}