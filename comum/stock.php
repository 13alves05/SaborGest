<?php
declare(strict_types=1);

/**
 * Erro de validação ao calcular um movimento de stock.
 *
 * O código permite que a API devolva uma resposta HTTP adequada sem
 * duplicar as regras de cálculo usadas pelo painel Web.
 */
final class StockMovementValidationException extends InvalidArgumentException
{
    public function __construct(
        public readonly string $erroCodigo,
        string $mensagem
    )
    {
        parent::__construct($mensagem);
    }
}

/**
 * Calcula as quantidades antes e depois de um movimento.
 *
 * A quantidade de um ajuste representa o stock final, pelo que pode ser zero.
 * Entradas, saídas e desperdícios representam uma alteração e têm de ser positivos.
 *
 * @return array{
 *     quantidade_antes: float,
 *     quantidade_alteracao: float,
 *     quantidade_depois: float
 * }
 */
function stock_calcular_movimento(
    float $quantidadeAntes,
    string $tipo,
    float $quantidade
): array
{
    $validTypes = ['entrada_stock', 'saida_stock', 'ajuste', 'desperdicio'];

    if (!in_array($tipo, $validTypes, true))
    {
        throw new StockMovementValidationException(
            'tipo_movimento_invalido',
            'Selecione um tipo de movimento válido.'
        );
    }

    $maximumQuantity = 999999999.999;

    if (
        !is_finite($quantidadeAntes)
        || $quantidadeAntes < 0
        || $quantidadeAntes > $maximumQuantity
    )
    {
        throw new StockMovementValidationException(
            'quantidade_stock_invalida',
            'O stock atual não é válido.'
        );
    }

    if (
        !is_finite($quantidade)
        || $quantidade < 0
        || $quantidade > $maximumQuantity
    )
    {
        throw new StockMovementValidationException(
            'quantidade_invalida',
            'A quantidade tem de ser um número válido.'
        );
    }

    // A coluna DECIMAL(12,3) guarda, no máximo, três casas decimais.
    $quantidadeAntes = round($quantidadeAntes, 3);
    $quantidade = round($quantidade, 3);

    if ($tipo !== 'ajuste' && $quantidade <= 0)
    {
        throw new StockMovementValidationException(
            'precisao_quantidade_invalida',
            'A quantidade mínima para este movimento é 0,001.'
        );
    }

    if ($tipo === 'ajuste')
    {
        $depois = $quantidade;
        $alteracao = round($depois - $quantidadeAntes, 3);
    }
    else
    {
        $alteracao = in_array($tipo, ['saida_stock', 'desperdicio'], true)
            ? -$quantidade
            : $quantidade;

        $depois = round($quantidadeAntes + $alteracao, 3);
    }

    if ($depois < 0)
    {
        throw new StockMovementValidationException(
            'stock_ficaria_negativo',
            'O movimento deixaria o stock negativo.'
        );
    }

    if ($depois > $maximumQuantity)
    {
        throw new StockMovementValidationException(
            'limite_stock_excedido',
            'O movimento ultrapassa o limite de stock suportado.'
        );
    }

    return [
        'quantidade_antes' => $quantidadeAntes,
        'quantidade_alteracao' => $alteracao,
        'quantidade_depois' => $depois,
    ];
}
