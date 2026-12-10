<?php
declare(strict_types=1);

require_once __DIR__ . '/base_dados.php';
require_once __DIR__ . '/auxiliares.php';

/**
 * Codifica texto em base64 "seguro para URLs" (sem +, / nem =), como o JWT exige.
 */
function base64url_encode(string $dados): string
{
    return rtrim(strtr(base64_encode($dados), '+/', '-_'), '=');
}

function base64url_decode(string $dados): string|false
{
    return base64_decode(strtr($dados, '-_', '+/'), true);
}

/** Devolve a validade efetiva partilhada pelo JWT e pelos clientes Android. */
function jwt_validade_segundos_efetiva(array $configuracaoApp): int
{
    return max(60, (int)($configuracaoApp['jwt_validade_segundos'] ?? 900));
}

/**
 * Cria um JWT assinado com HMAC-SHA256 (HS256): cabeçalho.payload.assinatura.
 */
function jwt_emitir(array $reivindicacoes): string
{
    $configuracaoApp = app_configuracao()['app'];
    $agora = time();
    $validade = jwt_validade_segundos_efetiva($configuracaoApp);
    // Claims reservados são sempre definidos pelo servidor, nunca pelo chamador.
    // Evita que uma utilização futura passe acidentalmente exp/iss/aud/jti externos.
    $payload = array_merge($reivindicacoes, [
        'iss' => (string)($configuracaoApp['jwt_emissor'] ?? 'SaborGest'),
        'aud' => (string)($configuracaoApp['jwt_audiencia'] ?? 'SaborGest-API'),
        'iat' => $agora,
        'nbf' => $agora - 2,
        'exp' => $agora + $validade,
        'jti' => bin2hex(random_bytes(16)),
    ]);

    $cabecalho = base64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
    $corpo = base64url_encode(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $signature = hash_hmac('sha256', $cabecalho . '.' . $corpo, (string)$configuracaoApp['jwt_segredo'], true);

    return $cabecalho . '.' . $corpo . '.' . base64url_encode($signature);
}

/**
 * Valida um JWT e devolve os claims. Em caso de erro devolve o motivo em $erro
 * ('invalid' ou 'expired').
 */
function jwt_descodificar_verificado(string $token, string &$erro): ?array
{
    $erro = 'invalid';
    $partes = explode('.', $token);
    if (count($partes) !== 3) {
        return null;
    }
    [$header64, $body64, $signature64] = $partes;

    $cabecalho = json_decode((string)base64url_decode($header64), true);
    // Só aceito HS256 para impedir que o token escolha outro algoritmo.
    if (!is_array($cabecalho) || ($cabecalho['alg'] ?? null) !== 'HS256') {
        return null;
    }

    $segredo = (string)app_configuracao()['app']['jwt_segredo'];
    $expected = hash_hmac('sha256', $header64 . '.' . $body64, $segredo, true);
    $received = base64url_decode($signature64);
    if ($received === false || !hash_equals($expected, $received)) {
        return null;
    }

    $reivindicacoes = json_decode((string)base64url_decode($body64), true);
    if (!is_array($reivindicacoes)) {
        return null;
    }

    $agora = time();
    if (!isset($reivindicacoes['exp']) || (int)$reivindicacoes['exp'] <= $agora - 5) {
        $erro = 'expired';
        return null;
    }
    if (isset($reivindicacoes['nbf']) && (int)$reivindicacoes['nbf'] > $agora + 5) {
        return null;
    }

    $erro = '';
    return $reivindicacoes;
}

function portador_token(): ?string
{
    $cabecalho = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$cabecalho && function_exists('getallheaders')) {
        $cabecalhos = getallheaders();
        $cabecalho = (string)($cabecalhos['Authorization'] ?? $cabecalhos['authorization'] ?? '');
    }
    return preg_match('/^Bearer\s+(.+)$/i', trim((string)$cabecalho), $m) ? trim($m[1]) : null;
}

function exigir_api(?string $requiredRole = null): array
{
    $token = portador_token();
    if (!$token) {
        api_erro(401, 'autenticacao_obrigatoria', 'É necessário iniciar sessão para continuar.');
    }

    $erro = '';
    $reivindicacoes = jwt_descodificar_verificado($token, $erro);
    if ($reivindicacoes === null) {
        if ($erro === 'expired') {
            api_erro(401, 'token_expirado', 'A sessão expirou. Inicie sessão novamente.');
        }
        api_erro(401, 'token_invalido', 'A sessão é inválida. Inicie sessão novamente.');
    }

    $configuracaoApp = app_configuracao()['app'];
    if (($reivindicacoes['iss'] ?? null) !== ($configuracaoApp['jwt_emissor'] ?? 'SaborGest')
        || ($reivindicacoes['aud'] ?? null) !== ($configuracaoApp['jwt_audiencia'] ?? 'SaborGest-API')) {
        api_erro(401, 'token_invalido', 'A sessão é inválida ou expirou. Inicie sessão novamente.');
    }

    // Só aceito os tipos de sessão emitidos atualmente pela API.
    $role = (string)($reivindicacoes['papel'] ?? '');
    if (!in_array($role, ['gerente', 'colaborador'], true)) {
        api_erro(401, 'token_invalido', 'A sessão é inválida. Inicie sessão novamente.');
    }

    if ($requiredRole !== null && $role !== $requiredRole) {
        api_erro(403, 'forbidden', 'Não tem permissões para executar esta operação.');
    }

    // Um token válido não deve conservar acesso depois de a conta de gerência
    // ser desativada ou perder o acesso ao estabelecimento.
    if ($role === 'gerente') {
        $gerenteId = filter_var($reivindicacoes['sub'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $empresaId = filter_var($reivindicacoes['empresa_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $estabelecimentoId = filter_var($reivindicacoes['estabelecimento_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($gerenteId === false || $empresaId === false || $estabelecimentoId === false) {
            api_erro(401, 'token_invalido', 'A sessão de gerência é inválida. Inicie sessão novamente.');
        }

        try {
            $instrucao = db()->prepare('SELECT 1
                FROM gerentes au
                JOIN empresas c ON c.id = au.empresa_id
                JOIN gerentes_estabelecimentos ae
                    ON ae.gerente_id = au.id AND ae.empresa_id = au.empresa_id
                JOIN estabelecimentos e
                    ON e.id = ae.estabelecimento_id AND e.empresa_id = ae.empresa_id
                WHERE au.id = :gerente
                  AND au.empresa_id = :empresa
                  AND ae.estabelecimento_id = :estabelecimento
                  AND au.ativo = 1
                  AND c.ativo = 1
                  AND e.ativo = 1
                LIMIT 1');
            $instrucao->execute([
                'gerente' => $gerenteId,
                'empresa' => $empresaId,
                'estabelecimento' => $estabelecimentoId,
            ]);
            $ativo = (bool)$instrucao->fetchColumn();
        } catch (Throwable $excecao) {
            error_log('[SaborGest API auth] ' . $excecao->getMessage());
            api_erro(503, 'autorizacao_indisponivel', 'Não foi possível confirmar as permissões. Tente novamente.');
        }

        if (!$ativo) {
            api_erro(401, 'gerente_sessao_inativo', 'A conta de gerência foi desativada ou perdeu acesso. Inicie sessão novamente.');
        }
    }

    return $reivindicacoes;
}

function selecionado_estabelecimento_id(array $reivindicacoes): int
{
    $id = (int)($reivindicacoes['estabelecimento_id'] ?? 0);
    if ($id <= 0) {
        api_erro(403, 'estabelecimento_obrigatorio', 'A conta não tem um estabelecimento associado.');
    }
    return $id;
}

function exigir_gerente(): array
{
    return exigir_api('gerente');
}

/**
 * Confirma que o pedido vem de um tablet configurado para o quiosque.
 * A configuração guarda hashes SHA-256, nunca a chave em texto simples.
 */
function quiosque_dispositivo_chave_corresponde_hashes(string $dispositivoChave, array $hashes): bool
{
    if (!preg_match('/^[a-f0-9]{64}$/D', $dispositivoChave)) {
        return false;
    }

    $candidateHash = hash('sha256', $dispositivoChave);
    foreach ($hashes as $configuradoHash) {
        if (is_string($configuradoHash)
            && preg_match('/^[a-f0-9]{64}$/iD', $configuradoHash)
            && hash_equals(strtolower($configuradoHash), $candidateHash)) {
            return true;
        }
    }

    return false;
}

/**
 * Confirma que o JWT foi emitido para o mesmo tablet que apresenta o pedido.
 */
function quiosque_dispositivo_sessao_corresponde_hashes(string $sessaoHash, string $pedidoHash): bool
{
    return preg_match('/^[a-f0-9]{64}$/D', $sessaoHash) === 1
        && preg_match('/^[a-f0-9]{64}$/D', $pedidoHash) === 1
        && hash_equals($sessaoHash, $pedidoHash);
}

/**
 * Exige uma chave de dispositivo válida antes de permitir acesso ao quiosque.
 */
function exigir_quiosque_dispositivo(): string
{
    $dispositivoChave = (string)($_SERVER['HTTP_X_KIOSK_DEVICE_KEY'] ?? '');
    if ($dispositivoChave === '' && function_exists('getallheaders')) {
        $cabecalhos = getallheaders();
        $dispositivoChave = (string)($cabecalhos['X-Kiosk-Device-Key'] ?? $cabecalhos['x-kiosk-device-key'] ?? '');
    }
    if (!preg_match('/^[a-f0-9]{64}$/D', $dispositivoChave)) {
        api_erro(401, 'quiosque_dispositivo_nao_autorizado', 'Este dispositivo não está autorizado a utilizar o quiosque.');
    }

    $hash = hash('sha256', $dispositivoChave);
    $configuracaoApp = app_configuracao()['app'];
    $pdo = db();
    $tabelaDisponivel = true;

    try {
        $instrucao = $pdo->prepare('SELECT estabelecimento_id, ativo
            FROM quiosque_dispositivos
            WHERE chave_hash = :hash
            LIMIT 1');
        $instrucao->execute(['hash' => $hash]);
        $dispositivo = $instrucao->fetch();
    } catch (PDOException $excecao) {
        $sqlState = (string)($excecao->errorInfo[0] ?? $excecao->getCode());
        if ($sqlState !== '42S02') {
            throw $excecao;
        }
        $tabelaDisponivel = false;
        $dispositivo = false;
    }

    if ($dispositivo) {
        $estabelecimentoConfigurado = configurado_quiosque_estabelecimento_id($pdo);
        if (!(int)$dispositivo['ativo']
            || (int)$dispositivo['estabelecimento_id'] !== $estabelecimentoConfigurado) {
            api_erro(401, 'quiosque_dispositivo_nao_autorizado', 'Este dispositivo está inativo ou não pertence ao estabelecimento configurado.');
        }
        return $hash;
    }

    // Compatibilidade temporária: permite os tablets antigos enquanto as respetivas
    // chaves são registadas no painel. Um registo inativo na BD nunca cai neste fallback.
    $hashesLegados = $configuracaoApp['quiosque_dispositivo_chave_hashes'] ?? [];
    if (is_array($hashesLegados)
        && quiosque_dispositivo_chave_corresponde_hashes($dispositivoChave, $hashesLegados)) {
        return $hash;
    }

    if (!$tabelaDisponivel) {
        api_erro(503, 'quiosque_dispositivos_migracao_pendente', 'A gestão de dispositivos ainda não foi instalada na base de dados.');
    }
    api_erro(401, 'quiosque_dispositivo_nao_autorizado', 'Este dispositivo não está autorizado a utilizar o quiosque.');
}

function exigir_colaborador(): array
{
    $reivindicacoes = exigir_api('colaborador');
    $dispositivoChaveHash = exigir_quiosque_dispositivo();
    $sessaoDispositivoHash = (string)($reivindicacoes['quiosque_dispositivo_chave_hash'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/D', $sessaoDispositivoHash)) {
        api_erro(401, 'quiosque_dispositivo_sessao_invalido', 'A sessão do colaborador é antiga ou inválida. Inicie sessão novamente.');
    }
    if (!quiosque_dispositivo_sessao_corresponde_hashes($sessaoDispositivoHash, $dispositivoChaveHash)) {
        api_erro(401, 'quiosque_dispositivo_sessao_divergente', 'Esta sessão pertence a outro dispositivo. Inicie sessão novamente no quiosque autorizado.');
    }
    $colaboradorId = (int)($reivindicacoes['colaborador_id'] ?? $reivindicacoes['sub'] ?? 0);
    $estabelecimentoId = selecionado_estabelecimento_id($reivindicacoes);
    if ($colaboradorId <= 0) {
        api_erro(401, 'token_colaborador_invalido', 'A sessão do colaborador é inválida. Introduza novamente o PIN.');
    }

    // Um JWT ainda válido não deve manter acesso depois de o colaborador ser desativado.
    $instrucao = db()->prepare('SELECT 1 FROM colaboradores e
        JOIN estabelecimentos s ON s.id = e.estabelecimento_id
        JOIN empresas c ON c.id = s.empresa_id
        WHERE e.id = :colaborador AND e.estabelecimento_id = :estabelecimento
          AND e.ativo = 1 AND s.ativo = 1 AND c.ativo = 1 LIMIT 1');
    $instrucao->execute(['colaborador' => $colaboradorId, 'estabelecimento' => $estabelecimentoId]);
    if (!$instrucao->fetchColumn()) {
        api_erro(401, 'colaborador_sessao_inativo', 'A sessão já não está ativa. Contacte a gerência.');
    }
    return $reivindicacoes;
}
