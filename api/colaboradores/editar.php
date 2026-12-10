<?php
// ============================================
// EDITAR COLABORADOR (RF03)
// ============================================
// Método: POST
// Dados esperados: id, e pelo menos um de: nome, email, role
// (não altera password aqui - isso seria um endpoint à parte)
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
$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$role = $_POST['role'] ?? '';

if ($id === '' || !ctype_digit((string) $id)) {
    http_response_code(400);
    echo json_encode(['erro' => 'É necessário indicar o id do colaborador.']);
    exit;
}

if ($nome === '' && $email === '' && $role === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'Indica pelo menos um campo para alterar: nome, email ou role.']);
    exit;
}

if ($role !== '' && !in_array($role, ['gerente', 'funcionario'])) {
    http_response_code(400);
    echo json_encode(['erro' => "O campo 'role' deve ser 'gerente' ou 'funcionario'."]);
    exit;
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Email inválido.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    // Confirma que o colaborador existe
    $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['erro' => 'Colaborador não encontrado.']);
        exit;
    }

    // Construir a query dinamicamente, só com os campos enviados
    $campos = [];
    $valores = [];

    if ($nome !== '') {
        $campos[] = "nome = ?";
        $valores[] = $nome;
    }
    if ($email !== '') {
        $campos[] = "email = ?";
        $valores[] = $email;
    }
    if ($role !== '') {
        $campos[] = "role = ?";
        $valores[] = $role;
    }

    $valores[] = $id;

    $sql = "UPDATE utilizadores SET " . implode(', ', $campos) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($valores);

    echo json_encode(['sucesso' => true, 'mensagem' => 'Colaborador atualizado com sucesso.']);

} catch (PDOException $e) {
    // Email duplicado, por exemplo
    if ($e->getCode() == 23000) {
        http_response_code(409);
        echo json_encode(['erro' => 'Já existe um colaborador com este email.']);
        exit;
    }
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}