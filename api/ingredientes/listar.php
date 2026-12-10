<?php
// ============================================
// LISTAR INGREDIENTES (RF16, RF20) - com estado de stock (RF22, RF23)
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
    $sql = "SELECT id, nome, unidade, stock_atual, stock_minimo, ativo, criado_em FROM ingredientes";
    if (!$incluirInativos) $sql .= " WHERE ativo = 1";
    $sql .= " ORDER BY nome";

    $ingredientes = $pdo->query($sql)->fetchAll();

    // RF22/RF23 - calcula o estado (NORMAL / BAIXO / ESGOTADO) para cada item
    foreach ($ingredientes as &$i) {
        if ($i['stock_atual'] <= 0) {
            $i['estado'] = 'ESGOTADO';
        } elseif ($i['stock_atual'] <= $i['stock_minimo']) {
            $i['estado'] = 'BAIXO';
        } else {
            $i['estado'] = 'NORMAL';
        }
    }

    echo json_encode(['sucesso' => true, 'total' => count($ingredientes), 'ingredientes' => $ingredientes]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}