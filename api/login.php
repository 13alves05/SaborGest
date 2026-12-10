<?php
// ============================================
// LOGIN (RF01 - Autenticação, RF02 - Controlo de acesso)
// ============================================
// Método: POST
// Dados esperados: email, password
// ============================================

require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido. Usa POST.']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'Faltam campos obrigatórios: email, password.']);
    exit;
}

try {
    $pdo = getLigacaoBD();

    $stmt = $pdo->prepare("SELECT id, nome, email, password_hash, role, ativo FROM utilizadores WHERE email = ?");
    $stmt->execute([$email]);
    $utilizador = $stmt->fetch();

    // Mensagem genérica sempre igual, para não revelar se o email existe ou não
    $erroCredenciais = ['erro' => 'Credenciais inválidas.'];

    if (!$utilizador) {
        http_response_code(401);
        echo json_encode($erroCredenciais);
        exit;
    }

    if (!$utilizador['ativo']) {
        http_response_code(403);
        echo json_encode(['erro' => 'Conta desativada.']);
        exit;
    }

    if (!password_verify($password, $utilizador['password_hash'])) {
        http_response_code(401);
        echo json_encode($erroCredenciais);
        exit;
    }

    // Login bem-sucedido - gera um token de sessão válido por 8 horas
    $token = bin2hex(random_bytes(32));
    $expiraEm = date('Y-m-d H:i:s', strtotime('+8 hours'));

    $stmt = $pdo->prepare("INSERT INTO sessoes (utilizador_id, token, expira_em) VALUES (?, ?, ?)");
    $stmt->execute([$utilizador['id'], $token, $expiraEm]);

    echo json_encode([
        'sucesso' => true,
        'token' => $token,
        'utilizador' => [
            'id' => $utilizador['id'],
            'nome' => $utilizador['nome'],
            'email' => $utilizador['email'],
            'role' => $utilizador['role']
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno no servidor.']);
}