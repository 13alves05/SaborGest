<?php
// ============================================
// REGISTAR UTILIZADOR (RF03 - Gestão de colaboradores)
// ============================================
// Método: POST
// Dados esperados:
//   nome, email, password, role ('gerente' ou 'funcionario')
//   pin (obrigatório se role='funcionario' - 4 dígitos, para picar no quiosque)
//
// Segurança: se já existir pelo menos um gerente no sistema, este endpoint
// exige um token de gerente válido. Se ainda não existir NENHUM gerente
// (primeira utilização do sistema), permite criar sem token - é o
// "bootstrap" inicial do sistema.
// ============================================

require_once '../config.php';
require_once '../auth.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa POST.']);
    exit;
}

$pdo = getLigacaoBD();

// Verifica se já existe algum gerente - se sim, exige autenticação
$stmt = $pdo->query("SELECT COUNT(*) AS total FROM utilizadores WHERE role = 'gerente'");
$existeGerente = $stmt->fetch()['total'] > 0;

if ($existeGerente) {
    autenticar(['gerente']);
}

// 1. Ler os dados enviados
$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';
$pin = trim($_POST['pin'] ?? '');

// 2. Validar (RNF04 - Validação)
if ($nome === '' || $email === '' || $password === '' || $role === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'Faltam campos obrigatórios: nome, email, password, role.']);
    exit;
}

if (!in_array($role, ['gerente', 'funcionario'])) {
    http_response_code(400);
    echo json_encode(['erro' => "O campo 'role' deve ser 'gerente' ou 'funcionario'."]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Email inválido.']);
    exit;
}

// PIN obrigatório para funcionários (é o que vão usar no tablet/quiosque)
if ($role === 'funcionario') {
    if (!preg_match('/^\d{4}$/', $pin)) {
        http_response_code(400);
        echo json_encode(['erro' => 'O PIN é obrigatório para funcionários e deve ter exatamente 4 dígitos.']);
        exit;
    }
}

// 3. Nunca guardar password nem PIN em texto simples (RNF01)
$password_hash = password_hash($password, PASSWORD_DEFAULT);
$pin_hash = $pin !== '' ? password_hash($pin, PASSWORD_DEFAULT) : null;

// 4. Guardar na base de dados
try {
    // Verifica se o email já existe
    $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['erro' => 'Já existe um utilizador com este email.']);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO utilizadores (nome, email, password_hash, pin_hash, role) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$nome, $email, $password_hash, $pin_hash, $role]);

    http_response_code(201);
    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Utilizador criado com sucesso.',
        'id' => $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno ao criar utilizador.']);
}