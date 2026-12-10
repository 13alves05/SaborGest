<?php
// ============================================
// LISTAR COLABORADORES (RF03)
// ============================================
// Método: GET
// Parâmetro opcional: incluir_inativos=1 (por defeito só mostra ativos)
// ============================================

require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa GET.']);
    exit;
}

autenticar(['gerente']); // RF03 - só o gerente vê a lista completa

$incluirInativos = isset($_GET['incluir_inativos']) && $_GET['incluir_inativos'] == '1';

try {
    $pdo = getLigacaoBD();

    if ($incluirInativos) {
        $stmt = $pdo->query("SELECT id, nome, email, role, ativo, criado_em FROM utilizadores ORDER BY nome");
    } else {
        $stmt = $pdo->query("SELECT id, nome, email, role, ativo, criado_em FROM utilizadores WHERE ativo = 1 ORDER BY nome");
    }

    $colaboradores = $stmt->fetchAll();

    echo json_encode([
        'sucesso' => true,
        'total' => count($colaboradores),
        'colaboradores' => $colaboradores
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}