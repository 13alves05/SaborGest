<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';
require_once dirname(__DIR__, 3) . '/comum/notificacoes-push.php';

exigir_http_metodo(['GET', 'POST']);

$pdo = api_database();
$reivindicacoes = exigir_gerente();
$estabelecimentoId = gerente_estabelecimento($pdo, $reivindicacoes);
$gerenteId = (int) $reivindicacoes['sub'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $valorPesquisa = $_GET['q'] ?? '';
    if (!is_string($valorPesquisa)) {
        api_erro(422, 'pesquisa_invalida', 'O termo de pesquisa tem de ser texto.');
    }
    $search = trim($valorPesquisa);

    $sql = 'SELECT id, codigo_barras, nome, categoria, unidade, quantidade, minimo_quantidade
            FROM stock_produtos
            WHERE estabelecimento_id = :estabelecimento
              AND ativo = 1';
    $parametros = [
        'estabelecimento' => $estabelecimentoId,
    ];

    if ($search !== '') {
        $sql .= ' AND (codigo_barras = :codigo_barras OR nome LIKE :nome)';
        $parametros['codigo_barras'] = $search;
        $parametros['nome'] = '%' . $search . '%';
        // A correspondência exata do código tem de sobreviver ao LIMIT,
        // mesmo quando existem mais de 100 nomes com correspondência parcial.
        $sql .= ' ORDER BY (codigo_barras = :codigo_barras_exato) DESC, nome LIMIT 100';
        $parametros['codigo_barras_exato'] = $search;
    } else {
        $sql .= ' ORDER BY nome LIMIT 100';
    }

    $instrucao = $pdo->prepare($sql);
    $instrucao->execute($parametros);
    $produtos = $instrucao->fetchAll();

    foreach ($produtos as &$produto) {
        $produto['id'] = (int) $produto['id'];
        $produto['quantidade'] = (float) $produto['quantidade'];
        $produto['minimo_quantidade'] = (float) $produto['minimo_quantidade'];
        $produto['stock_baixo'] = $produto['quantidade'] <= $produto['minimo_quantidade'];
    }
    unset($produto);

    api_ok([
        'produtos' => $produtos,
    ]);
}

$dados = json_entrada();

foreach (['codigo_barras', 'nome', 'categoria', 'unidade'] as $campoTexto) {
    if (isset($dados[$campoTexto]) && !is_string($dados[$campoTexto])) {
        api_erro(422, 'campo_texto_invalido', "O campo {$campoTexto} tem de ser texto.");
    }
}

$valorQuantidade = $dados['quantidade'] ?? null;
$valorMinimo = $dados['minimo_quantidade'] ?? 0;
foreach (['quantidade' => $valorQuantidade, 'minimo_quantidade' => $valorMinimo] as $campoNumero => $valorNumero) {
    if (!is_int($valorNumero) && !is_float($valorNumero) && !is_string($valorNumero)) {
        api_erro(422, 'quantidade_invalida', "O campo {$campoNumero} tem de ser numérico.");
    }
}

$codigoBarras = trim((string) ($dados['codigo_barras'] ?? ''));
$nome = trim((string) ($dados['nome'] ?? ''));
$categoria = trim((string) ($dados['categoria'] ?? ''));
$unidade = (string) ($dados['unidade'] ?? 'un');
$quantidade = filter_var($valorQuantidade, FILTER_VALIDATE_FLOAT);
$minimo = filter_var($valorMinimo, FILTER_VALIDATE_FLOAT);

if ($nome === '' || mb_strlen($nome) > 160) {
    api_erro(
        422,
        'nome_invalido',
        'Indique o nome do produto (máximo de 160 caracteres).'
    );
}

if (mb_strlen($codigoBarras) > 80 || preg_match('/[\\x00-\\x1F\\x7F]/', $codigoBarras)) {
    api_erro(
        422,
        'codigo_barras_invalido',
        'O código de barras pode ter até 80 caracteres e não pode conter caracteres de controlo.'
    );
}

if ($categoria !== '' && mb_strlen($categoria) > 100) {
    api_erro(
        422,
        'categoria_invalida',
        'A categoria pode ter até 100 caracteres.'
    );
}

if (!in_array($unidade, ['un', 'kg', 'g', 'l', 'ml'], true)) {
    api_erro(
        422,
        'unidade_invalida',
        'Selecione uma unidade válida.'
    );
}

if (
    $quantidade === false
    || !is_finite((float) $quantidade)
    || $quantidade < 0
    || $quantidade > 999999999.999
    || $minimo === false
    || !is_finite((float) $minimo)
    || $minimo < 0
    || $minimo > 999999999.999
) {
    api_erro(
        422,
        'quantidade_invalida',
        'As quantidades têm de ser números válidos iguais ou superiores a zero.'
    );
}

// A base de dados guarda três casas decimais; normalizamos antes de registar movimentos.
$quantidade = round((float) $quantidade, 3);
$minimo = round((float) $minimo, 3);

if ($codigoBarras !== '') {
    $verificar = $pdo->prepare(
        'SELECT id
         FROM stock_produtos
         WHERE estabelecimento_id = :estabelecimento
           AND codigo_barras = :codigo_barras
         LIMIT 1'
    );
    $verificar->execute([
        'estabelecimento' => $estabelecimentoId,
        'codigo_barras' => $codigoBarras,
    ]);

    if ($verificar->fetchColumn()) {
        api_erro(
            409,
            'codigo_barras_existe',
            'Já existe um produto com esse código de barras. Pesquise-o para atualizar o stock.'
        );
    }
}

$pdo->beginTransaction();

try {
    $insercao = $pdo->prepare(
        'INSERT INTO stock_produtos (
            estabelecimento_id,
            codigo_barras,
            nome,
            categoria,
            unidade,
            quantidade,
            minimo_quantidade,
            criado_por_gerente_id,
            atualizado_por_gerente_id
         ) VALUES (
            :estabelecimento,
            :codigo_barras,
            :nome,
            :categoria,
            :unidade,
            :quantidade,
            :minimo,
            :gerente_criou,
            :gerente_alterou
         )'
    );
    $insercao->execute([
        'estabelecimento' => $estabelecimentoId,
        'codigo_barras' => $codigoBarras !== '' ? $codigoBarras : null,
        'nome' => $nome,
        'categoria' => $categoria !== '' ? $categoria : null,
        'unidade' => $unidade,
        'quantidade' => $quantidade,
        'minimo' => $minimo,
        'gerente_criou' => $gerenteId,
        'gerente_alterou' => $gerenteId,
    ]);

    $produtoId = (int) $pdo->lastInsertId();

    if ($quantidade > 0) {
        $movimento = $pdo->prepare(
            'INSERT INTO stock_movimentos (
                estabelecimento_id,
                produto_id,
                gerente_id,
                movimento_tipo,
                quantidade_alteracao,
                quantidade_antes,
                quantidade_depois,
                nota
             ) VALUES (
                :estabelecimento,
                :produto,
                :gerente,
                "entrada_stock",
                :change,
                0,
                :after,
                :nota
             )'
        );
        $movimento->execute([
            'estabelecimento' => $estabelecimentoId,
            'produto' => $produtoId,
            'gerente' => $gerenteId,
            'change' => $quantidade,
            'after' => $quantidade,
            'nota' => 'Stock inicial através da API',
        ]);
    }

    registo_auditoria(
        $pdo,
        'gerente',
        $estabelecimentoId,
        $gerenteId,
        null,
        'stock_produto_criado_api',
        'stock_produto',
        $produtoId,
        [
            'codigo_barras' => $codigoBarras !== '' ? $codigoBarras : null,
            'unidade' => $unidade,
        ]
    );

    $pdo->commit();
} catch (Throwable $excecao) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // A verificação prévia melhora a mensagem, mas a chave UNIQUE é a proteção
    // definitiva contra duas criações simultâneas do mesmo código de barras.
    if (
        $excecao instanceof PDOException
        && (int) ($excecao->errorInfo[1] ?? 0) === 1062
        && $codigoBarras !== ''
    ) {
        api_erro(
            409,
            'codigo_barras_existe',
            'Já existe um produto com esse código de barras. Pesquise-o para atualizar o stock.'
        );
    }

    throw $excecao;
}

if ((float) $quantidade <= (float) $minimo) {
    stock_enviar_push_alerta($pdo, $estabelecimentoId);
}

api_ok(
    [
        'id' => $produtoId,
        'mensagem' => 'Produto criado.',
    ],
    201
);
