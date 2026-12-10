<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';

header('Content-Type: application/json; charset=utf-8');

$gerente = painel_exigir_gerente();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST')
{
    http_response_code(405);
    echo json_encode([
        'error' => 'Método não permitido.',
    ]);
    exit;
}

// O token CSRF impede que outro site registe subscrições na sessão da gerência.
$csrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$sessaoToken = (string) ($_SESSION['token_csrf'] ?? '');

if ($csrf === '' || !hash_equals($sessaoToken, $csrf))
{
    http_response_code(419);
    echo json_encode([
        'error' => 'A sessão expirou. Atualize a página.',
    ]);
    exit;
}

// Aplicar o mesmo limite de 1 MiB usado nos restantes pedidos JSON.
$bruto = file_get_contents(
    'php://input',
    false,
    null,
    0,
    SABORGEST_LIMITE_JSON_ENTRADA_BYTES + 1
);

if ($bruto === false)
{
    http_response_code(400);
    echo json_encode([
        'error' => 'Não foi possível ler o pedido.',
    ]);
    exit;
}

if (json_entrada_excede_limite(strlen($bruto)))
{
    http_response_code(413);
    echo json_encode([
        'error' => 'O pedido excede o limite de 1 MiB.',
    ]);
    exit;
}

$corpo = json_decode($bruto, true);

if (!is_array($corpo))
{
    http_response_code(400);
    echo json_encode([
        'error' => 'Pedido inválido.',
    ]);
    exit;
}

$acao = (string) ($corpo['acao'] ?? '');
if (!in_array($acao, ['subscribe', 'unsubscribe'], true))
{
    http_response_code(400);
    echo json_encode([
        'error' => 'Ação desconhecida.',
    ]);
    exit;
}

/**
 * Aceita apenas endpoints HTTPS dos serviços de push dos browsers (FCM/Chrome,
 * Mozilla, Windows/Edge e Apple), para o servidor não enviar pedidos a destinos arbitrários.
 */
function permitido_push_endpoint(string $endpoint): bool
{
    $partes = parse_url($endpoint);
    if ($partes === false
        || ($partes['scheme'] ?? '') !== 'https'
        || isset($partes['user'])
        || (isset($partes['port']) && $partes['port'] !== 443)) {
        return false;
    }

    $host = strtolower((string)($partes['host'] ?? ''));
    $exactHosts = ['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'web.push.apple.com'];
    if (in_array($host, $exactHosts, true)) {
        return true;
    }

    return str_ends_with($host, '.notify.windows.com');
}

if ($acao === 'unsubscribe') {
    $endpoint = trim((string) ($corpo['endpoint'] ?? ''));
    if ($endpoint === '' || strlen($endpoint) > 2048 || !permitido_push_endpoint($endpoint)) {
        http_response_code(400);
        echo json_encode(['error' => 'Endpoint inválido.']);
        exit;
    }

    $pdo = db();
    $eliminar = $pdo->prepare(
        'DELETE FROM push_subscricoes
         WHERE endpoint_hash = :endpoint_hash
           AND gerente_id = :gerente
           AND estabelecimento_id = :estabelecimento'
    );
    $eliminar->execute([
        'endpoint_hash' => hash('sha256', $endpoint),
        'gerente' => (int) $gerente['id'],
        'estabelecimento' => (int) $gerente['estabelecimento_id'],
    ]);

    echo json_encode(['ok' => true]);
    exit;
}

$subscricao = $corpo['subscription'] ?? null;

// Validamos a estrutura antes de aceder às suas propriedades.
if (!is_array($subscricao))
{
    http_response_code(400);
    echo json_encode([
        'error' => 'Subscrição inválida.',
    ]);
    exit;
}

$endpoint = trim((string) ($subscricao['endpoint'] ?? ''));
$chaves = is_array($subscricao['keys'] ?? null)
    ? $subscricao['keys']
    : [];

$p256dh = trim((string) ($chaves['p256dh'] ?? ''));
$auth = trim((string) ($chaves['auth'] ?? ''));

if (
    !permitido_push_endpoint($endpoint)
    || strlen($endpoint) > 2048
    || $p256dh === ''
    || strlen($p256dh) > 255
    || $auth === ''
    || strlen($auth) > 255
)
{
    http_response_code(400);
    echo json_encode([
        'error' => 'Subscrição inválida.',
    ]);
    exit;
}

try
{
    $pdo = db();
    $instrucaoSql = $pdo->prepare(
        'INSERT INTO push_subscricoes (
            estabelecimento_id,
            gerente_id,
            endpoint,
            endpoint_hash,
            p256dh_chave,
            auth_chave
        ) VALUES (
            :estabelecimento,
            :gerente,
            :endpoint,
            :endpoint_hash,
            :p256dh,
            :auth
        )
        ON DUPLICATE KEY UPDATE
            estabelecimento_id = VALUES(estabelecimento_id),
            gerente_id = VALUES(gerente_id),
            endpoint = VALUES(endpoint),
            p256dh_chave = VALUES(p256dh_chave),
            auth_chave = VALUES(auth_chave)'
    );

    $instrucaoSql->execute([
        'estabelecimento' => (int) $gerente['estabelecimento_id'],
        'gerente' => (int) $gerente['id'],
        'endpoint' => $endpoint,
        'endpoint_hash' => hash('sha256', $endpoint),
        'p256dh' => $p256dh,
        'auth' => $auth,
    ]);

    echo json_encode([
        'ok' => true,
    ]);
}
catch (Throwable $excecao)
{
    // Os detalhes ficam no log do servidor; a resposta não expõe informação interna.
    error_log('[SaborGest Push Subscription] ' . $excecao->getMessage());

    http_response_code(500);
    echo json_encode([
        'error' => 'Não foi possível guardar a subscrição.',
    ]);
}
