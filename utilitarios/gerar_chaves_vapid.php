<?php
declare(strict_types=1);

// Este utilitário só deve ser executado a partir da linha de comandos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/*
 * Gera um par de chaves VAPID para as notificações push.
 * Uso: php utilitarios/gerar_chaves_vapid.php
 * Copiar os valores para configuracao.php (push_vapid_publica_chave e push_vapid_privada_chave).
 */

function base64url(string $dados): string
{
    return rtrim(strtr(base64_encode($dados), '+/', '-_'), '=');
}

$chave = openssl_pkey_new([
    'curve_name' => 'prime256v1',
    'private_key_type' => OPENSSL_KEYTYPE_EC,
]);

if ($chave === false) {
    fwrite(STDERR, "Não foi possível gerar a chave. Confirme que a extensão openssl está ativa.\n");
    exit(1);
}

$detalhes = openssl_pkey_get_details($chave)['ec'];

// A chave pública tem 65 bytes: 0x04 seguido de x e y (32 bytes cada).
$publica = "\x04" . str_pad($detalhes['x'], 32, "\0", STR_PAD_LEFT) . str_pad($detalhes['y'], 32, "\0", STR_PAD_LEFT);
$privada = str_pad($detalhes['d'], 32, "\0", STR_PAD_LEFT);

echo "push_vapid_publica_chave:  " . base64url($publica) . PHP_EOL;
echo "push_vapid_privada_chave: " . base64url($privada) . PHP_EOL;
echo "A chave privada é secreta: não a coloque no repositório." . PHP_EOL;
