<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';
require_once dirname(__DIR__, 3) . '/comum/notificacoes-push.php';
require_once dirname(__DIR__, 3) . '/comum/stock.php';

exigir_http_metodo(['POST']);

$pdo = api_database();
$reivindicacoes = exigir_gerente();
$estabelecimentoId = gerente_estabelecimento($pdo, $reivindicacoes);
$gerenteId = (int) $reivindicacoes['sub'];
$dados = json_entrada();

$produtoId = positivo_inteiro($dados['produto_id'] ?? null, 'produto_id');
if (!isset($dados['movimento_tipo']) || !is_string($dados['movimento_tipo'])) {
    api_erro(422, 'tipo_movimento_invalido', 'O tipo de movimento tem de ser texto.');
}
$tipo = $dados['movimento_tipo'];
$valorQuantidade = $dados['quantidade'] ?? null;
if (!is_int($valorQuantidade) && !is_float($valorQuantidade) && !is_string($valorQuantidade)) {
    api_erro(422, 'quantidade_invalida', 'A quantidade tem de ser um valor numérico.');
}
$quantidade = filter_var($valorQuantidade, FILTER_VALIDATE_FLOAT);
if (isset($dados['nota']) && !is_string($dados['nota'])) {
    api_erro(422, 'nota_invalida', 'A observação tem de ser texto.');
}
$nota = trim((string) ($dados['nota'] ?? ''));

if (!in_array($tipo, ['entrada_stock', 'saida_stock', 'ajuste', 'desperdicio'], true)) {
    api_erro(422, 'tipo_movimento_invalido', 'Selecione um tipo de movimento válido.');
}

if (
    $quantidade === false
    || !is_finite((float) $quantidade)
    || ($tipo === 'ajuste' ? $quantidade < 0 : $quantidade <= 0)
    || $quantidade > 999999999.999
) {
    api_erro(
        422,
        'quantidade_invalida',
        $tipo === 'ajuste'
            ? 'A quantidade final não pode ser negativa.'
            : 'A quantidade tem de ser superior a zero.'
    );
}

// O stock é guardado com três casas decimais, por isso usamos a mesma precisão na API.
$quantidade = round((float) $quantidade, 3);

if ($tipo !== 'ajuste' && $quantidade <= 0) {
    api_erro(
        422,
        'precisao_quantidade_invalida',
        'A quantidade mínima para este movimento é 0,001.'
    );
}

if (mb_strlen($nota) > 500) {
    api_erro(422, 'nota_invalida', 'A observação pode ter até 500 caracteres.');
}

// Cada operação lógica tem uma chave UUID estável, reutilizada em tentativas após timeout.
$chaveIdempotencia = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null;
if (!is_string($chaveIdempotencia)) {
    api_erro(400, 'chave_idempotencia_obrigatoria', 'O cabeçalho Idempotency-Key é obrigatório.');
}
$chaveIdempotencia = strtolower(trim($chaveIdempotencia));
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $chaveIdempotencia)) {
    api_erro(400, 'chave_idempotencia_invalida', 'O cabeçalho Idempotency-Key tem de conter um UUID válido.');
}

// Hash semântico: normaliza a quantidade à precisão persistida e o texto já validado.
$pedidoHash = hash('sha256', json_encode([
    'estabelecimento_id' => $estabelecimentoId,
    'gerente_id' => $gerenteId,
    'produto_id' => $produtoId,
    'movimento_tipo' => $tipo,
    'quantidade' => number_format((float) $quantidade, 3, '.', ''),
    'nota' => $nota,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

$dadosRespostaMovimento = static function (array $movimento, bool $repetido = false): array {
    return [
        'produto_id' => (int) $movimento['produto_id'],
        'quantidade_antes' => (float) $movimento['quantidade_antes'],
        'quantidade_depois' => (float) $movimento['quantidade_depois'],
        'stock_baixo' => (bool) $movimento['stock_baixo'],
        'repetido' => $repetido,
        'mensagem' => 'Movimento de stock registado.',
    ];
};

$pdo->beginTransaction();

try {
    // Primeiro procura uma operação já confirmada. O resultado é uma fotografia do movimento original.
    $consultaIdempotencia = $pdo->prepare(
        'SELECT produto_id, quantidade_antes, quantidade_depois, stock_baixo, idempotencia_hash
         FROM stock_movimentos
         WHERE idempotencia_chave = :chave
         FOR UPDATE'
    );
    $consultaIdempotencia->execute([
        'chave' => $chaveIdempotencia,
    ]);
    $movimentoExistente = $consultaIdempotencia->fetch();

    if ($movimentoExistente) {
        $pdo->rollBack();

        if (
            !is_string($movimentoExistente['idempotencia_hash'])
            || !hash_equals($movimentoExistente['idempotencia_hash'], $pedidoHash)
        ) {
            api_erro(
                409,
                'chave_idempotencia_reutilizada',
                'Esta chave já foi utilizada com dados diferentes. Não foi criado outro movimento.'
            );
        }

        api_ok($dadosRespostaMovimento($movimentoExistente, true));
    }

    $select = $pdo->prepare(
        'SELECT id, nome, unidade, quantidade, minimo_quantidade
         FROM stock_produtos
         WHERE id = :id
           AND estabelecimento_id = :estabelecimento
           AND ativo = 1
         FOR UPDATE'
    );
    $select->execute([
        'id' => $produtoId,
        'estabelecimento' => $estabelecimentoId,
    ]);

    $produto = $select->fetch();

    if (!$produto) {
        $pdo->rollBack();

        api_erro(
            404,
            'produto_nao_encontrado',
            'Produto não encontrado ou inativo.'
        );
    }

    $antes = (float) $produto['quantidade'];
    $minimoQuantidade = (float) $produto['minimo_quantidade'];

    // A API e o painel Web usam a mesma regra para calcular o stock final.
    $movimento = stock_calcular_movimento($antes, $tipo, (float) $quantidade);
    $antes = $movimento['quantidade_antes'];
    $alteracao = $movimento['quantidade_alteracao'];
    $depois = $movimento['quantidade_depois'];

    $atualizar = $pdo->prepare(
        'UPDATE stock_produtos
         SET quantidade = :quantidade,
             atualizado_por_gerente_id = :gerente
         WHERE id = :id
           AND estabelecimento_id = :estabelecimento'
    );
    $atualizar->execute([
        'quantidade' => $depois,
        'gerente' => $gerenteId,
        'id' => $produtoId,
        'estabelecimento' => $estabelecimentoId,
    ]);

    $insercao = $pdo->prepare(
        'INSERT INTO stock_movimentos (
            estabelecimento_id,
            produto_id,
            gerente_id,
            movimento_tipo,
            quantidade_alteracao,
            quantidade_antes,
            quantidade_depois,
            nota,
            idempotencia_chave,
            idempotencia_hash,
            stock_baixo
         ) VALUES (
            :estabelecimento,
            :produto,
            :gerente,
            :type,
            :change,
            :before,
            :after,
            :nota,
            :idempotencia_chave,
            :idempotencia_hash,
            :stock_baixo
         )'
    );
    $insercao->execute([
        'estabelecimento' => $estabelecimentoId,
        'produto' => $produtoId,
        'gerente' => $gerenteId,
        'type' => $tipo,
        'change' => $alteracao,
        'before' => $antes,
        'after' => $depois,
        'nota' => $nota !== '' ? $nota : null,
        'idempotencia_chave' => $chaveIdempotencia,
        'idempotencia_hash' => $pedidoHash,
        'stock_baixo' => $depois <= $minimoQuantidade ? 1 : 0,
    ]);

    registo_auditoria(
        $pdo,
        'gerente',
        $estabelecimentoId,
        $gerenteId,
        null,
        'stock_movement_' . $tipo . '_api',
        'stock_produto',
        $produtoId,
        [
            'quantidade_antes' => $antes,
            'quantidade_depois' => $depois,
        ]
    );

    $pdo->commit();
} catch (StockMovementValidationException $excecao) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $estadoCodigo = $excecao->erroCodigo === 'stock_ficaria_negativo'
        ? 409
        : 422;

    api_erro(
        $estadoCodigo,
        $excecao->erroCodigo,
        $excecao->getMessage()
    );
} catch (PDOException $excecao) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Duas instâncias concorrentes podem não encontrar a chave no SELECT inicial.
    // A restrição UNIQUE escolhe uma vencedora; a outra devolve o resultado já gravado.
    $codigoSql = (int) ($excecao->errorInfo[1] ?? 0);
    if ($codigoSql !== 1062) {
        throw $excecao;
    }

    $consultaDuplicado = $pdo->prepare(
        'SELECT produto_id, quantidade_antes, quantidade_depois, stock_baixo, idempotencia_hash
         FROM stock_movimentos
         WHERE idempotencia_chave = :chave
         LIMIT 1'
    );
    $consultaDuplicado->execute([
        'chave' => $chaveIdempotencia,
    ]);
    $movimentoExistente = $consultaDuplicado->fetch();

    if (!$movimentoExistente) {
        throw $excecao;
    }

    if (
        !is_string($movimentoExistente['idempotencia_hash'])
        || !hash_equals($movimentoExistente['idempotencia_hash'], $pedidoHash)
    ) {
        api_erro(
            409,
            'chave_idempotencia_reutilizada',
            'Esta chave já foi utilizada com dados diferentes. Não foi criado outro movimento.'
        );
    }

    api_ok($dadosRespostaMovimento($movimentoExistente, true));
} catch (Throwable $excecao) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $excecao;
}

$baixoStock = $depois <= $minimoQuantidade;

if ($baixoStock && $antes > $minimoQuantidade) {
    stock_enviar_push_alerta($pdo, $estabelecimentoId);
}

api_ok(
    [
        'produto_id' => $produtoId,
        'quantidade_antes' => $antes,
        'quantidade_depois' => $depois,
        'stock_baixo' => $baixoStock,
        'repetido' => false,
        'mensagem' => 'Movimento de stock registado.',
    ],
    201
);
