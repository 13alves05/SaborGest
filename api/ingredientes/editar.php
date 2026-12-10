<?php
// ============================================
// EDITAR INGREDIENTE (RF16)
// ============================================
// Nota: não altera o stock_atual por isso é feito só através dos
// movimentos de stock (a construir a seguir), para manter um
// histórico fiável (RNF13).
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

$id = $_POST['id'] ?? '';
$nome = trim($_POST['nome'] ?? '');
$unidade = trim($_POST['unidade'] ?? '');
$stockMinimo = $_POST['stock_minimo'] ?? null;

if ($id === '' || !ctype_digit((string)$id)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o id do ingrediente.']);
    exit;
}
if ($nome === '' || $unidade === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'Nome e unidade são obrigatórios.']);
    exit;
}
if ($stockMinimo !== null && (!is_numeric($stockMinimo) || $stockMinimo < 0)) {
    http_response_code(400);
    echo json_encode(['erro' => 'stock_minimo deve ser um número igual ou superior a zero.']);
    exit;
}

try {
    $pdo = getLigacaoBD();
    $stmt = $pdo->prepare("SELECT id FROM ingredientes WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['erro' => 'Ingrediente não encontrado.']);
        exit;
    }

    if ($stockMinimo !== null) {
        $stmt = $pdo->prepare("UPDATE ingredientes SET nome = ?, unidade = ?, stock_minimo = ? WHERE id = ?");
        $stmt->execute([$nome, $unidade, $stockMinimo, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE ingredientes SET nome = ?, unidade = ? WHERE id = ?");
        $stmt->execute([$nome, $unidade, $id]);
    }

    echo json_encode(['sucesso' => true, 'mensagem' => 'Ingrediente atualizado com sucesso.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}