<?php
// ============================================
// LISTAR PRODUTOS (RF15)
// ============================================
require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa GET.']);
    exit;
}

autenticar(['gerente']);

$incluirInativos = isset($_GET['incluir_inativos']) && $_GET['incluir_inativos'] == '1';

try {
    $pdo = getLigacaoBD();
    $sql = "SELECT id, nome, descricao, ativo, criado_em FROM produtos";
    if (!$incluirInativos) $sql .= " WHERE ativo = 1";
    $sql .= " ORDER BY nome";

    $produtos = $pdo->query($sql)->fetchAll();
    echo json_encode(['sucesso' => true, 'total' => count($produtos), 'produtos' => $produtos]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}