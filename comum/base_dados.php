<?php
declare(strict_types=1);

/*
 * Trata da configuração da aplicação e da ligação à base de dados.
 * A configuração é validada antes de ser usada, para detetar problemas cedo.
 */

/**
 * Confirma se a configuração tem os dados necessários antes de ligar à base de dados.
 * Em produção, também verifica o URL, o segredo JWT e as credenciais SQL.
 */
function validar_app_configuracao(array $configuracao): array
{
    if (!isset($configuracao['app'], $configuracao['base_dados'])
        || !is_array($configuracao['app'])
        || !is_array($configuracao['base_dados'])) {
        throw new RuntimeException('A configuração da aplicação é inválida.');
    }

    $ambiente = (string)($configuracao['app']['ambiente'] ?? 'desenvolvimento');
    if (!in_array($ambiente, ['desenvolvimento', 'producao'], true)) {
        throw new RuntimeException('O ambiente tem de ser desenvolvimento ou producao.');
    }

    $quiosqueChaveHashes = $configuracao['app']['quiosque_dispositivo_chave_hashes'] ?? [];
    if (!is_array($quiosqueChaveHashes)) {
        throw new RuntimeException('app.quiosque_dispositivo_chave_hashes tem de ser uma lista de hashes SHA-256.');
    }
    foreach ($quiosqueChaveHashes as $hash) {
        if (!is_string($hash) || !preg_match('/^[a-f0-9]{64}$/iD', $hash)) {
            throw new RuntimeException('Cada chave do quiosque tem de ser guardada como um hash SHA-256 hexadecimal.');
        }
    }

    $proxiesConfiaveis = $configuracao['app']['confiaveis_proxies'] ?? [];
    if (!is_array($proxiesConfiaveis)) {
        throw new RuntimeException('app.confiaveis_proxies tem de ser uma lista de endereços IP.');
    }
    foreach ($proxiesConfiaveis as $proxy) {
        if (!is_string($proxy) || filter_var(trim($proxy), FILTER_VALIDATE_IP) === false) {
            throw new RuntimeException('Cada proxy confiável tem de ser um endereço IPv4 ou IPv6 válido.');
        }
    }

    $jwtSegredo = (string)($configuracao['app']['jwt_segredo'] ?? '');
    $minimoSegredoTamanho = $ambiente === 'producao' ? 64 : 32;
    if (strlen($jwtSegredo) < $minimoSegredoTamanho
        || preg_match('/^(SUBSTITUIR|CHANGE[_-]?ME|YOUR[_-])/i', $jwtSegredo)) {
        throw new RuntimeException(
            'Defina um segredo JWT aleatório com pelo menos '
            . $minimoSegredoTamanho . ' caracteres em configuracao.php.'
        );
    }

    if ($ambiente === 'producao') {
        // A autenticação dos tablets é gerida pela tabela quiosque_dispositivos.
        // A lista de hashes em configuração mantém-se apenas como compatibilidade transitória.

        $baseUrl = trim((string)($configuracao['app']['base_url'] ?? ''));
        $url = parse_url($baseUrl);
        $host = strtolower(rtrim((string)($url['host'] ?? ''), '.'));

        if (($url['scheme'] ?? '') !== 'https'
            || $host === ''
            || in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.localhost')) {
            throw new RuntimeException('Em produção, app.base_url tem de usar HTTPS e um domínio acessível.');
        }

        $nomeutilizador = trim((string)($configuracao['base_dados']['utilizador'] ?? ''));
        $palavrapasse = (string)($configuracao['base_dados']['palavra_passe'] ?? '');
        if ($nomeutilizador === '' || strcasecmp($nomeutilizador, 'root') === 0 || $palavrapasse === '') {
            throw new RuntimeException('Em produção, configure um utilizador SQL dedicado e uma palavra-passe não vazia.');
        }

        // Em produção, os erros ficam no registo em vez de aparecerem no ecrã.
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
    }

    return $configuracao;
}

/**
 * Carrega a configuração uma única vez e define o fuso horário da aplicação.
 */
function app_configuracao(): array
{
    static $configuracao = null;
    if ($configuracao !== null) {
        return $configuracao;
    }

    $caminho = dirname(__DIR__) . '/configuracao.php';
    if (!is_file($caminho)) {
        throw new RuntimeException('Falta configuracao.php. Copie configuracao.exemplo.php e configure o ambiente.');
    }

    $loadedConfig = require $caminho;
    if (!is_array($loadedConfig)) {
        throw new RuntimeException('A configuração da aplicação tem de devolver um array.');
    }

    $configuracao = validar_app_configuracao($loadedConfig);
    date_default_timezone_set($configuracao['app']['fusohorario'] ?? 'Europe/Lisbon');

    return $configuracao;
}

/**
 * Devolve o ambiente configurado. Sem configuração válida assume produção,
 * que é a opção mais restritiva.
 */
function painel_ambiente(): string
{
    try {
        return (string)(app_configuracao()['app']['ambiente'] ?? 'desenvolvimento');
    } catch (Throwable) {
        // Uma configuração ausente ou inválida é tratada como produção.
        // Desativar a apresentação de erros também neste percurso: a validação
        // normal da configuração ainda não conseguiu aplicar estas diretivas.
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        return 'producao';
    }
}

/**
 * Confirma HTTPS encaminhado apenas por um proxy explicitamente confiável.
 * Normaliza os IPs para aceitar espaços de configuração e formas IPv6 equivalentes.
 * A função separada permite testar a confiança sem carregar a configuração real.
 */
function pedido_https_atraves_proxy(array $servidor, array $proxiesConfiaveis): bool
{
    $normalizarIp = static function (mixed $valor): ?string {
        if (!is_string($valor)) {
            return null;
        }
        $binario = @inet_pton(trim($valor));
        return $binario === false ? null : bin2hex($binario);
    };

    $remoto = $normalizarIp($servidor['REMOTE_ADDR'] ?? null);
    if ($remoto === null) {
        return false;
    }

    $remotoEhConfiavel = false;
    foreach ($proxiesConfiaveis as $proxy) {
        if ($normalizarIp($proxy) === $remoto) {
            $remotoEhConfiavel = true;
            break;
        }
    }

    if (!$remotoEhConfiavel) {
        return false;
    }

    return strtolower(trim((string)($servidor['HTTP_X_FORWARDED_PROTO'] ?? ''))) === 'https';
}

/**
 * Indica se o pedido chegou por HTTPS. O cabeçalho X-Forwarded-Proto só é
 * aceite quando o pedido vem de um proxy listado em app.confiaveis_proxies.
 */
function pedido_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    try {
        $confiaveis = app_configuracao()['app']['confiaveis_proxies'] ?? [];
    } catch (Throwable) {
        return false;
    }

    return is_array($confiaveis) && pedido_https_atraves_proxy($_SERVER, $confiaveis);
}

/**
 * Constrói o destino HTTPS usando a origem configurada, nunca o Host enviado pelo cliente.
 * Conserva o caminho e a query originais para instalações em subdiretórios.
 */
function construir_url_https_pedido(string $baseUrl, string $requestUri): string
{
    $partes = parse_url($baseUrl);
    $host = (string)($partes['host'] ?? '');
    if (($partes['scheme'] ?? '') !== 'https' || $host === '') {
        throw new RuntimeException('A origem HTTPS configurada é inválida.');
    }

    if (str_contains($host, ':') && !str_starts_with($host, '[')) {
        $host = '[' . $host . ']';
    }
    $porta = isset($partes['port']) ? ':' . (int)$partes['port'] : '';

    // REQUEST_URI vem do servidor; rejeitar formas ambíguas e caracteres de cabeçalho.
    if (!str_starts_with($requestUri, '/')
        || str_starts_with($requestUri, '//')
        || preg_match('/[\\r\\n]/', $requestUri)) {
        $requestUri = '/';
    }

    return 'https://' . $host . $porta . $requestUri;
}

/**
 * Cria e reutiliza a ligação PDO à base de dados.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $configuracaoApp = app_configuracao()['base_dados'];
    $host = (string)($configuracaoApp['host'] ?? '127.0.0.1');
    $port = (int)($configuracaoApp['port'] ?? 3306);
    $nome = (string)($configuracaoApp['nome'] ?? 'saborgest');
    $charset = (string)($configuracaoApp['charset'] ?? 'utf8mb4');
    $dsn = "mysql:host={$host};port={$port};dbname={$nome};charset={$charset}";

    $pdo = new PDO($dsn, (string)($configuracaoApp['utilizador'] ?? ''), (string)($configuracaoApp['palavra_passe'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);

    $pdo->exec("SET time_zone = '+00:00'");

    return $pdo;
}
