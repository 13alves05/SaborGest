<?php
// ============================================
// CRIAR INGREDIENTE (RF16)
// ============================================
// Método: POST | Dados: nome, unidade, stock_minimo (opcional, default 0)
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
$unidade = trim($_POST['unidade'] ?? '');
$stockMinimo = $_POST['stock_minimo'] ?? '0';

if ($nome === '' || $unidade === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'Nome e unidade são obrigatórios.']);
    exit;
}
if (!is_numeric($stockMinimo) || $stockMinimo < 0) {
    http_response_code(400);
    echo json_encode(['erro' => 'stock_minimo deve ser um número igual ou superior a zero.']);
    exit;
}

try {
    $pdo = getLigacaoBD();
    $stmt = $pdo->prepare(
        "INSERT INTO ingredientes (nome, unidade, stock_atual, stock_minimo) VALUES (?, ?, 0, ?)"
    );
    $stmt->execute([$nome, $unidade, $stockMinimo]);

    http_response_code(201);
    echo json_encode(['sucesso' => true, 'mensagem' => 'Ingrediente criado com sucesso.', 'id' => $pdo->lastInsertId()]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}