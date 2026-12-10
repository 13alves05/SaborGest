<?php
declare(strict_types=1);

function json_resposta(int $estado, array $payload): never
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function api_ok(array $dados = [], int $estado = 200): never
{
    json_resposta($estado, ['ok' => true, 'dados' => $dados]);
}

function api_erro(int $estado, string $codigo, string $mensagem, array $extra = []): never
{
    json_resposta($estado, ['ok' => false, 'erro' => array_merge(['codigo' => $codigo, 'mensagem' => $mensagem], $extra)]);
}

function exigir_http_metodo(array $permitido): void
{
    $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($metodo, $permitido, true)) {
        header('Allow: ' . implode(', ', $permitido));
        api_erro(405, 'metodo_nao_permitido', 'Método HTTP não permitido.');
    }
}

/** Limite defensivo para pedidos JSON da API (1 MiB). */
const SABORGEST_LIMITE_JSON_ENTRADA_BYTES = 1048576;

function json_entrada_excede_limite(int $tamanho): bool
{
    return $tamanho > SABORGEST_LIMITE_JSON_ENTRADA_BYTES;
}

function json_entrada(): array
{
    // Lê no máximo o limite mais um byte, para também detetar corpos sem Content-Length.
    $bruto = file_get_contents(
        'php://input',
        false,
        null,
        0,
        SABORGEST_LIMITE_JSON_ENTRADA_BYTES + 1
    );
    if ($bruto === false) {
        api_erro(400, 'corpo_ilegivel', 'Não foi possível ler o corpo do pedido.');
    }
    if (json_entrada_excede_limite(strlen($bruto))) {
        api_erro(413, 'corpo_demasiado_grande', 'O corpo do pedido excede o limite de 1 MiB.');
    }
    if (trim($bruto) === '') {
        return [];
    }
    $dados = json_decode($bruto, true);
    if (!is_array($dados)) {
        api_erro(400, 'json_invalido', 'O corpo do pedido tem de ser JSON válido.');
    }
    return $dados;
}

function positivo_inteiro(mixed $valor, string $campo): int
{
    // FILTER_VALIDATE_INT converte boolean true em 1; IDs vindos de JSON
    // têm de ser inteiros ou strings numéricas, nunca booleanos/floats/arrays.
    if (!is_int($valor)
        && (!is_string($valor) || preg_match('/^[1-9][0-9]*$/D', $valor) !== 1)) {
        api_erro(422, 'erro_validacao', "O campo {$campo} tem de ser um número inteiro positivo.");
    }

    $validated = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($validated === false) {
        api_erro(422, 'erro_validacao', "O campo {$campo} tem de ser um número inteiro positivo.");
    }
    return (int)$validated;
}

/**
 * Resolve o IP do cliente sem confiar em cabeçalhos enviados diretamente pelo utilizador.
 * X-Forwarded-For só é considerado quando REMOTE_ADDR pertence a um proxy configurado.
 */
function resolver_ip_cliente_para_limite(array $servidor, array $proxiesConfiaveis): string
{
    $normalizar = static function (string $ip): ?string {
        $ip = trim($ip);
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $binario = inet_pton($ip);
        return $binario === false ? null : strtolower((string)inet_ntop($binario));
    };

    $remoto = $normalizar((string)($servidor['REMOTE_ADDR'] ?? ''));
    if ($remoto === null) {
        throw new RuntimeException('Não foi possível determinar o endereço IP da ligação.');
    }

    $proxies = [];
    foreach ($proxiesConfiaveis as $proxy) {
        if (is_string($proxy) && ($ip = $normalizar($proxy)) !== null) {
            $proxies[] = $ip;
        }
    }

    if (!in_array($remoto, $proxies, true)) {
        return $remoto;
    }

    $cadeia = (string)($servidor['HTTP_X_FORWARDED_FOR'] ?? '');
    if ($cadeia === '' || strlen($cadeia) > 1024) {
        return $remoto;
    }

    $enderecos = array_reverse(explode(',', $cadeia));
    foreach ($enderecos as $endereco) {
        $ip = $normalizar($endereco);
        if ($ip === null) {
            continue;
        }
        if (!in_array($ip, $proxies, true)) {
            return $ip;
        }
    }

    return $remoto;
}

/** Devolve um identificador HMAC do IP, sem guardar o endereço em texto simples. */
function hash_ip_autenticacao(string $ip, string $segredo): string
{
    if ($segredo === '') {
        throw new RuntimeException('O segredo da aplicação não está disponível para proteger o limite por IP.');
    }
    return hash_hmac('sha256', $ip, $segredo);
}

/** Confirma se o IP já está temporariamente bloqueado por falhas de autenticação. */
function ip_autenticacao_bloqueado(PDO $pdo): bool
{
    $ip = resolver_ip_cliente_para_limite(
        $_SERVER,
        app_configuracao()['app']['confiaveis_proxies'] ?? []
    );
    $hash = hash_ip_autenticacao($ip, (string)app_configuracao()['app']['jwt_segredo']);
    $instrucao = $pdo->prepare('SELECT 1 FROM limites_tentativas_ip
        WHERE ip_hash = :hash AND bloqueado_ate > UTC_TIMESTAMP() LIMIT 1');
    $instrucao->execute(['hash' => $hash]);
    return (bool)$instrucao->fetchColumn();
}

/**
 * Regista atomicamente uma tentativa de autenticação por IP.
 * Política: 20 tentativas em 15 minutos originam bloqueio de 15 minutos.
 */
function registar_tentativa_autenticacao_ip(PDO $pdo): void
{
    $configuracaoApp = app_configuracao()['app'];
    $ip = resolver_ip_cliente_para_limite(
        $_SERVER,
        $configuracaoApp['confiaveis_proxies'] ?? []
    );
    $hash = hash_ip_autenticacao($ip, (string)($configuracaoApp['jwt_segredo'] ?? ''));

    $instrucao = $pdo->prepare('INSERT INTO limites_tentativas_ip
        (ip_hash, janela_inicio, tentativas, bloqueado_ate, atualizado_em)
        VALUES (:hash, UTC_TIMESTAMP(), 1, NULL, UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE
            bloqueado_ate = CASE
                WHEN janela_inicio <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE THEN NULL
                WHEN tentativas + 1 >= 20
                    AND (bloqueado_ate IS NULL OR bloqueado_ate <= UTC_TIMESTAMP())
                    THEN UTC_TIMESTAMP() + INTERVAL 15 MINUTE
                ELSE bloqueado_ate
            END,
            tentativas = CASE
                WHEN janela_inicio <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE THEN 1
                ELSE LEAST(tentativas + 1, 65535)
            END,
            janela_inicio = CASE
                WHEN janela_inicio <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE THEN UTC_TIMESTAMP()
                ELSE janela_inicio
            END,
            atualizado_em = UTC_TIMESTAMP()');
    $instrucao->execute(['hash' => $hash]);

    // Limpeza oportunista: remove até 500 hashes sem atividade há mais de 30 dias.
    if (random_int(1, 100) === 1) {
        try {
            $pdo->exec('DELETE FROM limites_tentativas_ip
                WHERE atualizado_em < UTC_TIMESTAMP() - INTERVAL 30 DAY
                LIMIT 500');
        } catch (Throwable $excecao) {
            error_log('[SaborGest IP rate limit cleanup] ' . $excecao->getMessage());
        }
    }
}

function texto_tamanho(string $valor): int
{
    return function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
}

function obrigatorio_texto(mixed $valor, string $campo, int $maximoTamanho = 255): string
{
    if (!is_string($valor)) {
        api_erro(422, 'erro_validacao', "O campo {$campo} é obrigatório.");
    }
    $valor = trim($valor);
    if ($valor === '' || texto_tamanho($valor) > $maximoTamanho) {
        api_erro(422, 'erro_validacao', "O campo {$campo} é obrigatório e não pode exceder {$maximoTamanho} caracteres.");
    }
    return $valor;
}

function opcional_texto(mixed $valor, int $maximoTamanho = 255): ?string
{
    if ($valor === null) {
        return null;
    }
    if (!is_string($valor)) {
        api_erro(422, 'erro_validacao', 'Um campo de texto tem um formato inválido.');
    }
    $valor = trim($valor);
    if ($valor === '') {
        return null;
    }
    if (texto_tamanho($valor) > $maximoTamanho) {
        api_erro(422, 'erro_validacao', "O texto não pode exceder {$maximoTamanho} caracteres.");
    }
    return $valor;
}

/**
 * Analisa uma data/hora ISO 8601 com fuso explícito e rejeita datas normalizadas
 * automaticamente pelo PHP (por exemplo, 31 de fevereiro).
 */
function datahora_iso_com_fuso(string $valor): DateTimeImmutable
{
    $valor = trim($valor);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d{1,9})?)?(?:Z|[+-]\d{2}:\d{2})$/D', $valor)) {
        throw new InvalidArgumentException('A data/hora tem de estar em formato ISO 8601 e incluir fuso horário.');
    }

    try {
        $dt = new DateTimeImmutable($valor);
    } catch (Throwable) {
        throw new InvalidArgumentException('A data/hora indicada não é válida.');
    }

    $erros = DateTimeImmutable::getLastErrors();
    if ($erros !== false && ($erros['warning_count'] > 0 || $erros['error_count'] > 0)) {
        throw new InvalidArgumentException('A data/hora indicada não é válida.');
    }

    return $dt;
}

function interpretar_datahora_utc(mixed $valor, string $campo): string
{
    if (!is_string($valor) || trim($valor) === '') {
        api_erro(422, 'erro_validacao', "O campo {$campo} é obrigatório.");
    }
    try {
        $dt = datahora_iso_com_fuso($valor);
        return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    } catch (InvalidArgumentException) {
        api_erro(422, 'erro_validacao', "O campo {$campo} não contém uma data/hora ISO 8601 válida com fuso horário.");
    }
}

/**
 * Converte um DATETIME guardado em UTC num ISO 8601 que clientes como o Android conseguem interpretar.
 * A base de dados não guarda o fuso dentro do DATETIME, por isso indicamos aqui que o valor original é UTC.
 */
function utc_datahora_ate_iso(?string $valor, string $fusohorario = 'Europe/Lisbon'): ?string
{
    if ($valor === null || $valor === '') {
        return null;
    }
    return (new DateTimeImmutable($valor, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone($fusohorario))
        ->format(DateTimeInterface::ATOM);
}

/** Devolve uma data explicitamente em UTC, para respostas cujo campo acaba em _utc. */
function utc_datahora_ate_iso_z(?string $valor): ?string
{
    if ($valor === null || $valor === '') {
        return null;
    }
    return (new DateTimeImmutable($valor, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('UTC'))
        ->format('Y-m-d\TH:i:s\Z');
}

function local_datahora_ate_utc(string $valor, string $fusohorario = 'Europe/Lisbon'): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valor, new DateTimeZone($fusohorario));
    $erros = DateTimeImmutable::getLastErrors();
    if (!$dt || ($erros !== false && ($erros['warning_count'] > 0 || $erros['error_count'] > 0)) || $dt->format('Y-m-d\TH:i') !== $valor) {
        throw new InvalidArgumentException('Data/hora inválida.');
    }
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function utc_ate_local_entrada(?string $valor, string $fusohorario = 'Europe/Lisbon'): string
{
    if (!$valor) {
        return '';
    }
    return (new DateTimeImmutable($valor, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone($fusohorario))->format('Y-m-d\TH:i');
}

function valid_ymd(mixed $valor, string $campo): string
{
    if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
        api_erro(422, 'erro_validacao', "O campo {$campo} deve ter o formato AAAA-MM-DD.");
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    if (!$dt || $dt->format('Y-m-d') !== $valor) {
        api_erro(422, 'erro_validacao', "O campo {$campo} não contém uma data válida.");
    }
    return $valor;
}

function registo_auditoria(PDO $pdo, string $autorTipo, ?int $estabelecimentoId, ?int $gerenteId, ?int $colaboradorId,
                   string $acao, string $entidadeTipo, ?int $entidadeId = null, array $detalhes = []): void
{
    $instrucao = $pdo->prepare('INSERT INTO registos_auditoria
        (estabelecimento_id, autor_tipo, gerente_id, colaborador_id, acao, entidade_tipo, entidade_id, detalhes_json, ip_endereco)
        VALUES (:est, :actor, :gerente, :colaborador, :acao, :entity, :entidade_id, :details, :ip)');
    $instrucao->execute([
        'est' => $estabelecimentoId,
        'actor' => $autorTipo,
        'gerente' => $gerenteId,
        'colaborador' => $colaboradorId,
        'acao' => $acao,
        'entity' => $entidadeTipo,
        'entidade_id' => $entidadeId,
        'details' => $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        'ip' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
    ]);
}

function seguro_api_arranque(): void
{
    set_exception_handler(static function (Throwable $e): void {
        error_log('[SaborGest API] ' . get_class($e) . ': ' . $e->getMessage());
        if (!headers_sent()) {
            api_erro(500, 'erro_interno', 'Ocorreu um erro interno. Tente novamente ou contacte a gerência.');
        }
    });
}

function colaborador_apresentacao_nome(array $colaborador): string
{
    return trim((string)$colaborador['primeiro_nome'] . ' ' . (string)$colaborador['ultimo_nome']);
}