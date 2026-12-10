<?php
declare(strict_types=1);

/**
 * Notificações Web Push escritas sem bibliotecas externas.
 *
 * O servidor envia um pedido HTTP autenticado com VAPID (RFC 8292) ao serviço
 * push do browser. A notificação não leva texto: o service worker mostra uma
 * mensagem fixa de "stock baixo".
 */

/**
 * Converte a chave privada VAPID (32 bytes em base64url) numa chave PEM
 * que o OpenSSL consegue usar, juntando-lhe a chave pública (65 bytes).
 */
function vapid_privada_chave_pem(string $privadaChave, string $publicaChave): ?string
{
    $privadaRaw = base64url_decode($privadaChave);
    $publicaRaw = base64url_decode($publicaChave);
    if ($privadaRaw === false || strlen($privadaRaw) !== 32 || $publicaRaw === false || strlen($publicaRaw) !== 65) {
        return null;
    }

    // Estrutura ASN.1 de uma chave EC (curva prime256v1).
    $der = hex2bin('30770201010420') . $privadaRaw
        . hex2bin('a00a06082a8648ce3d030107a144034200') . $publicaRaw;

    return "-----BEGIN EC PRIVATE KEY-----\n"
        . chunk_split(base64_encode($der), 64, "\n")
        . "-----END EC PRIVATE KEY-----\n";
}

/**
 * Converte uma assinatura ECDSA em DER para o formato R||S (64 bytes) pedido pelo JWT ES256.
 */
function ecdsa_der_ate_raw(string $der): ?string
{
    $offset = 2;
    if (ord($der[1]) & 0x80) {
        $offset += ord($der[1]) & 0x7f;
    }

    $partes = [];
    for ($i = 0; $i < 2; $i++) {
        if (!isset($der[$offset + 1]) || ord($der[$offset]) !== 0x02) {
            return null;
        }
        $tamanho = ord($der[$offset + 1]);
        $valor = substr($der, $offset + 2, $tamanho);
        $partes[] = str_pad(ltrim($valor, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $offset += 2 + $tamanho;
    }

    return $partes[0] . $partes[1];
}

/**
 * Cria o JWT VAPID (ES256) para o servidor de push de $endpoint.
 */
function vapid_jwt(string $endpoint, string $assunto, string $publicaChave, string $privadaChave): ?string
{
    $partes = parse_url($endpoint);
    // Endpoints Push usam HTTPS; nunca enviar JWT VAPID por HTTP.
    if (!isset($partes['scheme'], $partes['host']) || strtolower((string)$partes['scheme']) !== 'https') {
        return null;
    }
    $audiencia = 'https://' . $partes['host'] . (isset($partes['port']) ? ':' . $partes['port'] : '');

    $pem = vapid_privada_chave_pem($privadaChave, $publicaChave);
    if ($pem === null) {
        return null;
    }

    $cabecalho = base64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $corpo = base64url_encode(json_encode([
        'aud' => $audiencia,
        'exp' => time() + 12 * 3600,
        'sub' => $assunto,
    ], JSON_UNESCAPED_SLASHES));

    $derSignature = '';
    if (!openssl_sign($cabecalho . '.' . $corpo, $derSignature, $pem, OPENSSL_ALGO_SHA256)) {
        return null;
    }
    $rawSignature = ecdsa_der_ate_raw($derSignature);

    return $rawSignature === null ? null : $cabecalho . '.' . $corpo . '.' . base64url_encode($rawSignature);
}

/**
 * Envia um pedido push vazio. Devolve o código HTTP (0 se não houve resposta).
 */
function painel_push_enviar(string $endpoint, string $assunto, string $publicaChave, string $privadaChave): int
{
    $jwt = vapid_jwt($endpoint, $assunto, $publicaChave, $privadaChave);
    if ($jwt === null) {
        return 0;
    }

    $curl = curl_init($endpoint);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => '',
        CURLOPT_HTTPHEADER => [
            'Authorization: vapid t=' . $jwt . ', k=' . $publicaChave,
            'TTL: 300',
            'Content-Length: 0',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ]);
    curl_exec($curl);
    $estado = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    return $estado;
}

/**
 * Envia um alerta aos browsers da gerência quando o stock fica baixo.
 *
 * A função não impede o registo de um movimento se o serviço push falhar.
 * O estado do stock e o histórico são guardados antes do envio da notificação.
 */
function stock_enviar_push_alerta(PDO $pdo, int $estabelecimentoId): void
{
    try
    {
        $settings = app_configuracao()['app'] ?? [];

        $publicaChave = trim((string) ($settings['push_vapid_publica_chave'] ?? ''));
        $privadaChave = trim((string) ($settings['push_vapid_privada_chave'] ?? ''));
        $assunto = trim((string) ($settings['push_vapid_assunto'] ?? ''));
    }
    catch (Throwable $excecao)
    {
        // Até a leitura da configuração é secundária: o movimento já pode estar confirmado.
        error_log('[SaborGest Push] Não foi possível ler a configuração VAPID: ' . $excecao->getMessage());
        return;
    }

    // As notificações são opcionais; sem as chaves VAPID, o stock continua a funcionar.
    if ($publicaChave === '' || $privadaChave === '' || $assunto === '')
    {
        return;
    }

    // A notificação é enviada apenas a gerentes ativos que ainda tenham acesso
    // à empresa e ao estabelecimento. Uma subscrição antiga não mantém permissões.
    try
    {
        $instrucaoSql = $pdo->prepare(
            'SELECT ps.id, ps.endpoint, ps.p256dh_chave, ps.auth_chave
             FROM push_subscricoes ps
             JOIN gerentes au ON au.id = ps.gerente_id
             JOIN empresas c ON c.id = au.empresa_id
             JOIN estabelecimentos e
               ON e.id = ps.estabelecimento_id AND e.empresa_id = au.empresa_id
             JOIN gerentes_estabelecimentos ae
               ON ae.gerente_id = au.id
              AND ae.empresa_id = au.empresa_id
              AND ae.estabelecimento_id = ps.estabelecimento_id
             WHERE ps.estabelecimento_id = :estabelecimento
               AND au.ativo = 1
               AND c.ativo = 1
               AND e.ativo = 1'
        );
        $instrucaoSql->execute([
            'estabelecimento' => $estabelecimentoId,
        ]);
        $subscricoes = $instrucaoSql->fetchAll();
    }
    catch (Throwable $excecao)
    {
        // Push é secundário: uma falha ao consultar subscrições não invalida
        // um movimento de stock que já tenha sido guardado na base de dados.
        error_log('[SaborGest Push] Não foi possível consultar subscrições: ' . $excecao->getMessage());
        return;
    }

    if (!$subscricoes)
    {
        return;
    }

    foreach ($subscricoes as $linha)
    {
        try
        {
            $estado = painel_push_enviar($linha['endpoint'], $assunto, $publicaChave, $privadaChave);
        }
        catch (Throwable $excecao)
        {
            // Uma falha push é registada, mas não desfaz o movimento de stock.
            error_log('[SaborGest Push] ' . $excecao->getMessage());
            continue;
        }

        // 404 e 410 indicam que a subscrição expirou: apago-a para não voltar a tentar.
        if ($estado === 404 || $estado === 410)
        {
            try
            {
                $eliminar = $pdo->prepare('DELETE FROM push_subscricoes WHERE id = :id');
                $eliminar->execute(['id' => (int) $linha['id']]);
            }
            catch (Throwable $excecao)
            {
                // A limpeza da subscrição é secundária e não deve transformar
                // um movimento de stock já confirmado numa resposta HTTP de erro.
                error_log('[SaborGest Push] Não foi possível remover subscrição expirada: ' . $excecao->getMessage());
            }
        }
    }
}
