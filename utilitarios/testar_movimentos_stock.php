<?php
declare(strict_types=1);

// Este utilitário só deve ser executado a partir da linha de comandos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/comum/stock.php';

$passou = 0;
$falhadas = 0;

$afirmar = static function (string $nome, callable $teste) use (&$passou, &$falhadas): void
{
    try
    {
        $teste();
        $passou++;
        echo "[OK] {$nome}" . PHP_EOL;
    }
    catch (Throwable $excecao)
    {
        $falhadas++;
        echo "[FALHOU] {$nome}: {$excecao->getMessage()}" . PHP_EOL;
    }
};

$assertMovement = static function (
    string $nome,
    float $antes,
    string $tipo,
    float $quantidade,
    float $expectedBefore,
    float $expectedChange,
    float $expectedAfter
) use ($afirmar): void
{
    $afirmar($nome, static function () use (
        $antes,
        $tipo,
        $quantidade,
        $expectedBefore,
        $expectedChange,
        $expectedAfter
    ): void
    {
        $actual = stock_calcular_movimento($antes, $tipo, $quantidade);

        $expected = [
            'quantidade_antes' => $expectedBefore,
            'quantidade_alteracao' => $expectedChange,
            'quantidade_depois' => $expectedAfter,
        ];

        foreach ($expected as $chave => $valor)
        {
            if (abs($actual[$chave] - $valor) > 0.000001)
            {
                throw new RuntimeException(
                    "{$chave}: esperado {$valor}, recebido {$actual[$chave]}."
                );
            }
        }
    });
};

$assertThrows = static function (
    string $nome,
    float $antes,
    string $tipo,
    float $quantidade,
    string $expectedCode
) use ($afirmar): void
{
    $afirmar($nome, static function () use (
        $antes,
        $tipo,
        $quantidade,
        $expectedCode
    ): void
    {
        try
        {
            stock_calcular_movimento($antes, $tipo, $quantidade);
        }
        catch (StockMovementValidationException $excecao)
        {
            if ($excecao->erroCodigo !== $expectedCode)
            {
                throw new RuntimeException(
                    "Esperado {$expectedCode}, recebido {$excecao->erroCodigo}."
                );
            }

            return;
        }

        throw new RuntimeException('Era esperado um erro de validação.');
    });
};

$assertMovement(
    'Entrada aumenta o stock',
    4.250,
    'entrada_stock',
    1.250,
    4.250,
    1.250,
    5.500
);

$assertMovement(
    'Saída reduz o stock',
    4.250,
    'saida_stock',
    0.500,
    4.250,
    -0.500,
    3.750
);

$assertMovement(
    'Desperdício reduz o stock',
    4.250,
    'desperdicio',
    1.000,
    4.250,
    -1.000,
    3.250
);

$assertMovement(
    'Ajuste permite definir o stock final como zero',
    4.250,
    'ajuste',
    0.000,
    4.250,
    -4.250,
    0.000
);

$assertMovement(
    'Ajuste define o total final e calcula a diferença',
    4.250,
    'ajuste',
    3.100,
    4.250,
    -1.150,
    3.100
);

$assertMovement(
    'Quantidades são normalizadas a três casas decimais',
    2.123,
    'entrada_stock',
    0.4567,
    2.123,
    0.457,
    2.580
);

$assertThrows(
    'Saída que deixaria stock negativo é rejeitada',
    4.250,
    'saida_stock',
    4.251,
    'stock_ficaria_negativo'
);

$assertThrows(
    'Quantidade zero não é aceite numa entrada',
    1.000,
    'entrada_stock',
    0.000,
    'precisao_quantidade_invalida'
);

$assertThrows(
    'Ajuste com valor negativo é rejeitado',
    1.000,
    'ajuste',
    -0.001,
    'quantidade_invalida'
);

$assertThrows(
    'Tipo de movimento desconhecido é rejeitado',
    1.000,
    'unknown',
    1.000,
    'tipo_movimento_invalido'
);

$assertMovement(
    'O limite máximo DECIMAL(12,3) é aceite sem ultrapassar a coluna',
    999999999.999,
    'ajuste',
    999999999.999,
    999999999.999,
    0.000,
    999999999.999
);

$assertThrows(
    'Quantidade positiva que arredonda para zero é rejeitada',
    1.000,
    'entrada_stock',
    0.0004,
    'precisao_quantidade_invalida'
);

$assertThrows(
    'NaN é rejeitado como quantidade',
    1.000,
    'entrada_stock',
    NAN,
    'quantidade_invalida'
);

$assertThrows(
    'Infinito é rejeitado como quantidade',
    1.000,
    'entrada_stock',
    INF,
    'quantidade_invalida'
);

$assertThrows(
    'Stock acima da capacidade da base de dados é rejeitado',
    999999999.999,
    'entrada_stock',
    0.001,
    'limite_stock_excedido'
);

$assertMovement(
    'Saída que esgota exatamente o stock é aceite',
    2.500,
    'saida_stock',
    2.500,
    2.500,
    -2.500,
    0.000
);

$assertMovement(
    'Desperdício que esgota exatamente o stock é aceite',
    1.250,
    'desperdicio',
    1.250,
    1.250,
    -1.250,
    0.000
);

$assertThrows(
    'Stock inicial negativo é rejeitado',
    -0.001,
    'entrada_stock',
    0.001,
    'quantidade_stock_invalida'
);

$assertThrows(
    'Stock inicial NaN é rejeitado',
    NAN,
    'entrada_stock',
    0.001,
    'quantidade_stock_invalida'
);

$assertThrows(
    'Stock inicial infinito é rejeitado',
    INF,
    'entrada_stock',
    0.001,
    'quantidade_stock_invalida'
);

$assertThrows(
    'Stock inicial acima do limite DECIMAL(12,3) é rejeitado',
    1000000000.000,
    'entrada_stock',
    0.001,
    'quantidade_stock_invalida'
);

echo PHP_EOL;
echo "Testes de movimentos de stock: {$passou} aprovados, {$falhadas} falhados." . PHP_EOL;

exit($falhadas === 0 ? 0 : 1);
