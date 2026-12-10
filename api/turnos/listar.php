<?php
// ============================================
// LISTAR TURNOS (RF07 - Consulta de turnos)
// ============================================
// Método: GET
// Parâmetro opcional: utilizador_id (para ver só os turnos de um colaborador)
// ============================================

require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa GET.']);
    exit;
}

$sessao = autenticar(); // qualquer utilizador autenticado (RF04, RF07)

$utilizadorId = $_GET['utilizador_id'] ?? null;

// RF07 - um funcionário só pode consultar os SEUS próprios turnos
if ($sessao['role'] === 'funcionario') {
    $utilizadorId = $sessao['utilizador_id'];
}

try {
    $pdo = getLigacaoBD();

    if ($utilizadorId !== null) {
        $stmt = $pdo->prepare(
            "SELECT t.id, t.utilizador_id, u.nome AS nome_colaborador, 
                    t.data_inicio_prevista, t.data_fim_prevista, t.estado
             FROM turnos t
             JOIN utilizadores u ON u.id = t.utilizador_id
             WHERE t.utilizador_id = ?
             ORDER BY t.data_inicio_prevista"
        );
        $stmt->execute([$utilizadorId]);
    } else {
        $stmt = $pdo->query(
            "SELECT t.id, t.utilizador_id, u.nome AS nome_colaborador, 
                    t.data_inicio_prevista, t.data_fim_prevista, t.estado
             FROM turnos t
             JOIN utilizadores u ON u.id = t.utilizador_id
             ORDER BY t.data_inicio_prevista"
        );
    }

    $turnos = $stmt->fetchAll();

    echo json_encode([
        'sucesso' => true,
        'total' => count($turnos),
        'turnos' => $turnos
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}