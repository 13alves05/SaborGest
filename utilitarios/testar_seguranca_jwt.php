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

$teste = static function (string $nome, bool $condicao) use (&$passou, &$falhadas): void {
    if ($condicao) {
        $passou++;
        echo "[OK] {$nome}" . PHP_EOL;
        return;
    }
    $falhadas++;
    echo "[FALHOU] {$nome}" . PHP_EOL;
};

$casos = [
    ['valor ausente usa 900 segundos', [], 900],
    ['valor nulo usa 900 segundos', ['jwt_validade_segundos' => null], 900],
    ['valor zero respeita o mínimo de 60 segundos', ['jwt_validade_segundos' => 0], 60],
    ['valor negativo respeita o mínimo de 60 segundos', ['jwt_validade_segundos' => -30], 60],
    ['valor inferior ao mínimo é normalizado', ['jwt_validade_segundos' => 30], 60],
    ['valor igual ao mínimo mantém 60 segundos', ['jwt_validade_segundos' => 60], 60],
    ['valor superior ao mínimo é preservado', ['jwt_validade_segundos' => 900], 900],
    ['valor numérico em texto é convertido', ['jwt_validade_segundos' => '120'], 120],
];

foreach ($casos as [$nome, $configuracao, $esperado]) {
    $teste($nome, jwt_validade_segundos_efetiva($configuracao) === $esperado);
}

echo PHP_EOL . "Validade JWT: {$passou} aprovados, {$falhadas} falhados." . PHP_EOL;
exit($falhadas === 0 ? 0 : 1);
