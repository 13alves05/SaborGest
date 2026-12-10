<?php
// ============================================
// CRIAR PRODUTO (RF15)
// ============================================
// Método: POST | Dados: nome, descricao (opcional)
// Só o gerente pode gerir produtos.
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

$nome = trim($_POST['nome'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');

if ($nome === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'O nome do produto é obrigatório.']);
    exit;
}

try {
    $pdo = getLigacaoBD();
    $stmt = $pdo->prepare("INSERT INTO produtos (nome, descricao) VALUES (?, ?)");
    $stmt->execute([$nome, $descricao !== '' ? $descricao : null]);

    http_response_code(201);
    echo json_encode(['sucesso' => true, 'mensagem' => 'Produto criado com sucesso.', 'id' => $pdo->lastInsertId()]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}