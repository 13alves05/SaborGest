<?php
// ============================================
// DESATIVAR COLABORADOR (RF03)
// ============================================
// Método: POST
// Dados esperados: id
// Nota: nunca apagamos o registo (haveria perda de histórico de
// turnos e horas - RNF13). Só marcamos como inativo.
// ============================================

require_once '../../config.php';
require_once '../../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa POST.']);
    exit;
}

autenticar(['gerente']); // RF03 - só o gerente gere colaboradores

$id = $_POST['id'] ?? '';

if ($id === '' || !ctype_digit((string)$id)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o id do colaborador.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    $stmt = $pdo->prepare("SELECT id, ativo FROM utilizadores WHERE id = ?");
    $stmt->execute([$id]);
    $colaborador = $stmt->fetch();

    if (!$colaborador) {
        http_response_code(404);
        echo json_encode(['erro' => 'Colaborador não encontrado.']);
        exit;
    }

    if (!$colaborador['ativo']) {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Colaborador já estava desativado.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE utilizadores SET ativo = 0 WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['sucesso' => true, 'mensagem' => 'Colaborador desativado com sucesso.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}