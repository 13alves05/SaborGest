<?php
// ============================================
// CRIAR TURNO (RF05 - Gestão de turnos, RF06 - Validação de sobreposição)
// ============================================
// Método: POST
// Dados esperados: utilizador_id, data_inicio_prevista, data_fim_prevista
// Formato das datas: YYYY-MM-DD HH:MM:SS
// ============================================

require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa POST.']);
    exit;
}

autenticar(['gerente']); // RF05 - só o gerente cria turnos

$utilizadorId = $_POST['utilizador_id'] ?? '';
$inicio = $_POST['data_inicio_prevista'] ?? '';
$fim = $_POST['data_fim_prevista'] ?? '';

if ($utilizadorId === '' || $inicio === '' || $fim === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'Faltam campos obrigatórios: utilizador_id, data_inicio_prevista, data_fim_prevista.']);
    exit;
}

// Validar formato das datas
$dtInicio = DateTime::createFromFormat('Y-m-d H:i:s', $inicio);
$dtFim = DateTime::createFromFormat('Y-m-d H:i:s', $fim);

if (!$dtInicio || !$dtFim) {
    http_response_code(400);
    echo json_encode(['erro' => 'Formato de data inválido. Usa YYYY-MM-DD HH:MM:SS.']);
    exit;
}

if ($dtFim <= $dtInicio) {
    http_response_code(400);
    echo json_encode(['erro' => 'A data de fim deve ser depois da data de início.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    // Confirma que o colaborador existe e está ativo
    $stmt = $pdo->prepare("SELECT id, ativo FROM utilizadores WHERE id = ?");
    $stmt->execute([$utilizadorId]);
    $colaborador = $stmt->fetch();

    if (!$colaborador) {
        http_response_code(404);
        echo json_encode(['erro' => 'Colaborador não encontrado.']);
        exit;
    }

    if (!$colaborador['ativo']) {
        http_response_code(400);
        echo json_encode(['erro' => 'Não é possível atribuir turnos a um colaborador inativo.']);
        exit;
    }

    // RF06 - Verificar sobreposição de turnos para o mesmo colaborador
    // Dois intervalos [A,B] e [C,D] sobrepõem-se se A < D e C < B
    $stmt = $pdo->prepare(
        "SELECT id FROM turnos 
         WHERE utilizador_id = ? 
         AND estado != 'cancelado'
         AND data_inicio_prevista < ? 
         AND data_fim_prevista > ?"
    );
    $stmt->execute([$utilizadorId, $fim, $inicio]);

    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['erro' => 'Já existe um turno sobreposto para este colaborador neste período.']);
        exit;
    }

    // Criar o turno
    $stmt = $pdo->prepare(
        "INSERT INTO turnos (utilizador_id, data_inicio_prevista, data_fim_prevista, estado) 
         VALUES (?, ?, ?, 'planeado')"
    );
    $stmt->execute([$utilizadorId, $inicio, $fim]);

    http_response_code(201);
    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Turno criado com sucesso.',
        'id' => $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}