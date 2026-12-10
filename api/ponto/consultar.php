<?php
// ============================================
// CONSULTAR HISTÓRICO DE HORAS (RF13)
// ============================================
// Método: GET
// Parâmetro obrigatório: utilizador_id
// ============================================

require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa GET.']);
    exit;
}

$sessao = autenticar(); // RF13

$utilizadorId = $_GET['utilizador_id'] ?? '';

// RF13 - um funcionário só pode consultar o SEU próprio histórico
if ($sessao['role'] === 'funcionario') {
    $utilizadorId = $sessao['utilizador_id'];
}

if ($utilizadorId === '' || !ctype_digit((string)$utilizadorId)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o utilizador_id.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    $stmt = $pdo->prepare(
        "SELECT t.id AS turno_id, t.data_inicio_prevista, t.data_fim_prevista, t.estado,
                r.clock_in, r.clock_out, r.horas_trabalhadas, r.horas_extra,
                r.fechado_automaticamente
         FROM turnos t
         LEFT JOIN registos_ponto r ON r.turno_id = t.id
         WHERE t.utilizador_id = ?
         ORDER BY t.data_inicio_prevista DESC"
    );
    $stmt->execute([$utilizadorId]);
    $historico = $stmt->fetchAll();

    // Totais acumulados (só turnos já concluídos, com horas calculadas)
    $totalTrabalhadas = 0;
    $totalExtra = 0;
    foreach ($historico as $linha) {
        $totalTrabalhadas += (float)($linha['horas_trabalhadas'] ?? 0);
        $totalExtra += (float)($linha['horas_extra'] ?? 0);
    }

    echo json_encode([
        'sucesso' => true,
        'total_horas_trabalhadas' => round($totalTrabalhadas, 2),
        'total_horas_extra' => round($totalExtra, 2),
        'historico' => $historico
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}