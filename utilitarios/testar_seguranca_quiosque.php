<?php
declare(strict_types=1);

// Este utilitário só deve ser executado a partir da linha de comandos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/comum/seguranca.php';

$passou = 0;
$falhadas = 0;

$teste = static function (string $nome, bool $condition) use (&$passou, &$falhadas): void {
    if ($condition) {
        $passou++;
        echo "[OK] {$nome}" . PHP_EOL;
        return;
    }

    $falhadas++;
    echo "[FALHOU] {$nome}" . PHP_EOL;
};

$primeiroChave = str_repeat('a', 64);
$secondKey = str_repeat('b', 64);
$primeiroHash = hash('sha256', $primeiroChave);
$secondHash = hash('sha256', $secondKey);

$teste(
    'Aceita uma chave correspondente ao hash configurado',
    quiosque_dispositivo_chave_corresponde_hashes($primeiroChave, [$primeiroHash])
);
$teste(
    'Aceita uma das chaves quando existem vários tablets',
    quiosque_dispositivo_chave_corresponde_hashes($secondKey, [$primeiroHash, $secondHash])
);
$teste(
    'Rejeita uma chave válida mas não autorizada',
    !quiosque_dispositivo_chave_corresponde_hashes(str_repeat('c', 64), [$primeiroHash])
);
$teste(
    'Rejeita uma chave com comprimento incorreto',
    !quiosque_dispositivo_chave_corresponde_hashes('abc', [$primeiroHash])
);
$teste(
    'Rejeita caracteres fora do formato hexadecimal',
    !quiosque_dispositivo_chave_corresponde_hashes(str_repeat('z', 64), [$primeiroHash])
);
$teste(
    'Rejeita a lista de dispositivos vazia',
    !quiosque_dispositivo_chave_corresponde_hashes($primeiroChave, [])
);
$teste(
    'Ignora hashes malformados sem autorizar o dispositivo',
    !quiosque_dispositivo_chave_corresponde_hashes($primeiroChave, ['hash-invalido'])
);
$teste(
    'Aceita uma sessão apresentada pelo mesmo tablet',
    quiosque_dispositivo_sessao_corresponde_hashes($primeiroHash, $primeiroHash)
);
$teste(
    'Rejeita uma sessão apresentada por outro tablet',
    !quiosque_dispositivo_sessao_corresponde_hashes($primeiroHash, $secondHash)
);
$teste(
    'Rejeita um hash de sessão malformado',
    !quiosque_dispositivo_sessao_corresponde_hashes('hash-invalido', $primeiroHash)
);
$teste(
    'A revogação remove o acesso nos pedidos seguintes',
    !quiosque_dispositivo_chave_corresponde_hashes($primeiroChave, [$secondHash])
);

echo PHP_EOL . "Autenticação do quiosque: {$passou} aprovados, {$falhadas} falhados." . PHP_EOL;
exit($falhadas === 0 ? 0 : 1);
