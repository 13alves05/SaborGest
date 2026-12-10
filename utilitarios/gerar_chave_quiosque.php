<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$dispositivoChave = bin2hex(random_bytes(32));

echo "CHAVE PARA INTRODUZIR NO TABLET (guardar num local seguro):" . PHP_EOL;
echo $dispositivoChave . PHP_EOL . PHP_EOL;
echo "HASH SHA-256 (informativo; novas instalações devem registar a chave em painel/dispositivos.php):" . PHP_EOL;
echo hash('sha256', $dispositivoChave) . PHP_EOL;
