<?php
// ============================================
// CONSULTAR PRÓPRIO PERFIL (RF04)
// ============================================
// Método: GET
// Precisa de token de autenticação (qualquer role)
// ============================================

require_once '../config.php';
require_once '../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa GET.']);
    exit;
}

$sessao = autenticar();

try {
    $pdo = getLigacaoBD();
    $stmt = $pdo->prepare("SELECT id, nome, email, role, criado_em FROM utilizadores WHERE id = ?");
    $stmt->execute([$sessao['utilizador_id']]);
    $perfil = $stmt->fetch();

    echo json_encode(['sucesso' => true, 'perfil' => $perfil]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}