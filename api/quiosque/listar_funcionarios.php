<?php
// ============================================
// QUIOSQUE - LISTAR FUNCIONÁRIOS PARA SELEÇÃO
// ============================================
// Método: GET
// Parâmetro obrigatório: chave_dispositivo
// Devolve só id + nome (nada sensível), para mostrar uma
// lista de nomes no ecrã do tablet.
// ============================================

require_once '../../config.php';
require_once '../../utils.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa GET.']);
    exit;
}

verificarChaveQuiosque();

try {
    $pdo = getLigacaoBD();

    // Aproveita para fechar turnos esquecidos de dias anteriores
    fecharTurnosPendentes($pdo);

    $stmt = $pdo->query(
        "SELECT id, nome FROM utilizadores 
         WHERE ativo = 1 AND role = 'funcionario' 
         ORDER BY nome"
    );
    $funcionarios = $stmt->fetchAll();

    echo json_encode(['sucesso' => true, 'funcionarios' => $funcionarios]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}