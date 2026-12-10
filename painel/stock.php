<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';
require_once dirname(__DIR__) . '/comum/notificacoes-push.php';
require_once dirname(__DIR__) . '/comum/stock.php';

$gerente = painel_exigir_gerente();
$pdo = db();
$estabelecimentoId = (int)$gerente['estabelecimento_id'];
$gerenteId = (int)$gerente['id'];
$erro = null;

function stock_numero(mixed $valor, string $etiqueta): float
{
    if (!is_string($valor) && !is_int($valor) && !is_float($valor)) {
        throw new InvalidArgumentException($etiqueta . ' tem de ser um valor numérico.');
    }

    $bruto = str_replace(',', '.', trim((string)$valor));

    if ($bruto === '' || !is_numeric($bruto)) {
        throw new InvalidArgumentException($etiqueta . ' tem de ser um número válido.');
    }

    $numero = (float)$bruto;

    if (!is_finite($numero) || $numero < 0 || $numero > 999999999.999) {
        throw new InvalidArgumentException($etiqueta . ' tem de ser igual ou superior a zero.');
    }

    return round($numero, 3);
}

function stock_quantidade_etiqueta(mixed $quantidade, string $unidade): string
{
    return number_format((float)$quantidade, 3, ',', '.') . ' ' . $unidade;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    painel_verificar_csrf();

    if (isset($_POST['acao']) && !is_string($_POST['acao'])) {
        painel_aviso('error', 'A ação indicada é inválida.');
        header('Location: stock.php');
        exit;
    }
    $acao = (string)($_POST['acao'] ?? '');

    try {
        if ($acao === 'criar_produto') {
            foreach (['nome', 'codigo_barras', 'categoria', 'unidade'] as $campoTexto) {
                if (isset($_POST[$campoTexto]) && !is_string($_POST[$campoTexto])) {
                    throw new InvalidArgumentException("O campo {$campoTexto} tem de ser texto.");
                }
            }

            $nome = trim((string)($_POST['nome'] ?? ''));
            $codigoBarras = trim((string)($_POST['codigo_barras'] ?? ''));
            $categoria = trim((string)($_POST['categoria'] ?? ''));
            $unidade = (string)($_POST['unidade'] ?? 'un');
            $quantidade = stock_numero($_POST['quantidade'] ?? '', 'A quantidade inicial');
            $minimo = stock_numero($_POST['minimo_quantidade'] ?? '', 'O stock mínimo');

            if ($nome === '' || mb_strlen($nome) > 160) {
                throw new InvalidArgumentException('Indique o nome do produto (máximo de 160 caracteres).');
            }

            if (mb_strlen($codigoBarras) > 80 || preg_match('/[\\x00-\\x1F\\x7F]/', $codigoBarras)) {
                throw new InvalidArgumentException('O código de barras pode ter até 80 caracteres e não pode conter caracteres de controlo.');
            }

            if ($categoria !== '' && mb_strlen($categoria) > 100) {
                throw new InvalidArgumentException('A categoria pode ter até 100 caracteres.');
            }

            if (!in_array($unidade, ['un', 'kg', 'g', 'l', 'ml'], true)) {
                throw new InvalidArgumentException('Selecione uma unidade válida.');
            }

            $verificar = $pdo->prepare(
                'SELECT id FROM stock_produtos
                 WHERE estabelecimento_id = :est AND codigo_barras = :codigo_barras
                 LIMIT 1'
            );
            $verificar->execute([
                'est' => $estabelecimentoId,
                'codigo_barras' => $codigoBarras !== '' ? $codigoBarras : null,
            ]);

            if ($codigoBarras !== '' && $verificar->fetchColumn()) {
                throw new InvalidArgumentException('Já existe um produto com esse código de barras.');
            }

            $pdo->beginTransaction();

            $insercao = $pdo->prepare(
                'INSERT INTO stock_produtos
                    (estabelecimento_id, codigo_barras, nome, categoria, unidade, quantidade,
                     minimo_quantidade, criado_por_gerente_id, atualizado_por_gerente_id)
                 VALUES
                    (:est, :codigo_barras, :nome, :categoria, :unidade, :quantidade,
                     :minimo, :criado_gerente, :atualizado_gerente)'
            );
            $insercao->execute([
                'est' => $estabelecimentoId,
                'codigo_barras' => $codigoBarras !== '' ? $codigoBarras : null,
                'nome' => $nome,
                'categoria' => $categoria !== '' ? $categoria : null,
                'unidade' => $unidade,
                'quantidade' => $quantidade,
                'minimo' => $minimo,
                'criado_gerente' => $gerenteId,
                'atualizado_gerente' => $gerenteId,
            ]);

            $produtoId = (int)$pdo->lastInsertId();

            if ($quantidade > 0) {
                $movimento = $pdo->prepare(
                    'INSERT INTO stock_movimentos
                        (estabelecimento_id, produto_id, gerente_id, movimento_tipo,
                         quantidade_alteracao, quantidade_antes, quantidade_depois, nota)
                     VALUES
                        (:est, :produto, :gerente, "entrada_stock", :change, 0, :after, :nota)'
                );
                $movimento->execute([
                    'est' => $estabelecimentoId,
                    'produto' => $produtoId,
                    'gerente' => $gerenteId,
                    'change' => $quantidade,
                    'after' => $quantidade,
                    'nota' => 'Stock inicial',
                ]);
            }

            registo_auditoria(
                $pdo,
                'gerente',
                $estabelecimentoId,
                $gerenteId,
                null,
                'stock_produto_criado',
                'stock_produto',
                $produtoId,
                ['codigo_barras' => $codigoBarras !== '' ? $codigoBarras : null, 'unidade' => $unidade]
            );

            $pdo->commit();
            if ($quantidade <= $minimo) {
                stock_enviar_push_alerta($pdo, $estabelecimentoId);
            }

            painel_aviso('success', 'Produto criado e stock inicial registado.');
            header('Location: stock.php');
            exit;
        }

        if ($acao === 'movimento') {
            if (isset($_POST['movimento_tipo']) && !is_string($_POST['movimento_tipo'])) {
                throw new InvalidArgumentException('O tipo de movimento tem de ser texto.');
            }
            if (isset($_POST['nota']) && !is_string($_POST['nota'])) {
                throw new InvalidArgumentException('A observação tem de ser texto.');
            }

            if (!isset($_POST['produto_id']) || !is_string($_POST['produto_id'])) {
                throw new InvalidArgumentException('Selecione um produto válido.');
            }
            $produtoId = filter_var($_POST['produto_id'], FILTER_VALIDATE_INT);
            $tipo = (string)($_POST['movimento_tipo'] ?? '');
            $quantidade = stock_numero($_POST['quantidade'] ?? '', 'A quantidade');
            $nota = trim((string)($_POST['nota'] ?? ''));

            if (!$produtoId) {
                throw new InvalidArgumentException('Selecione um produto válido.');
            }

            if (!in_array($tipo, ['entrada_stock', 'saida_stock', 'ajuste', 'desperdicio'], true)) {
                throw new InvalidArgumentException('Selecione um tipo de movimento válido.');
            }

            // Num ajuste, a quantidade é o stock final e pode ser zero.
            if ($tipo !== 'ajuste' && $quantidade <= 0) {
                throw new InvalidArgumentException('A quantidade tem de ser superior a zero.');
            }

            if (mb_strlen($nota) > 500) {
                throw new InvalidArgumentException('A observação pode ter até 500 caracteres.');
            }

            $pdo->beginTransaction();

            $select = $pdo->prepare(
                'SELECT id, nome, unidade, quantidade, minimo_quantidade
                 FROM stock_produtos
                 WHERE id = :id AND estabelecimento_id = :est AND ativo = 1
                 FOR UPDATE'
            );
            $select->execute([
                'id' => $produtoId,
                'est' => $estabelecimentoId,
            ]);
            $produto = $select->fetch();

            if (!$produto) {
                throw new InvalidArgumentException('Produto não encontrado ou inativo.');
            }

            $antes = (float) $produto['quantidade'];
            $minimoQuantidade = (float) $produto['minimo_quantidade'];

            // A API e o painel Web calculam o resultado do movimento da mesma forma.
            $movimento = stock_calcular_movimento($antes, $tipo, $quantidade);
            $antes = $movimento['quantidade_antes'];
            $alteracao = $movimento['quantidade_alteracao'];
            $depois = $movimento['quantidade_depois'];

            $atualizar = $pdo->prepare(
                'UPDATE stock_produtos
                 SET quantidade = :quantidade, atualizado_por_gerente_id = :gerente
                 WHERE id = :id AND estabelecimento_id = :est'
            );
            $atualizar->execute([
                'quantidade' => $depois,
                'gerente' => $gerenteId,
                'id' => $produtoId,
                'est' => $estabelecimentoId,
            ]);

            $insercao = $pdo->prepare(
                'INSERT INTO stock_movimentos
                    (estabelecimento_id, produto_id, gerente_id, movimento_tipo,
                     quantidade_alteracao, quantidade_antes, quantidade_depois, nota)
                 VALUES
                    (:est, :produto, :gerente, :type, :change, :before, :after, :nota)'
            );
            $insercao->execute([
                'est' => $estabelecimentoId,
                'produto' => $produtoId,
                'gerente' => $gerenteId,
                'type' => $tipo,
                'change' => $alteracao,
                'before' => $antes,
                'after' => $depois,
                'nota' => $nota !== '' ? $nota : null,
            ]);

            registo_auditoria(
                $pdo,
                'gerente',
                $estabelecimentoId,
                $gerenteId,
                null,
                'stock_movement_' . $tipo,
                'stock_produto',
                $produtoId,
                ['quantidade_antes' => $antes, 'quantidade_depois' => $depois]
            );

            $pdo->commit();

            if ($antes > $minimoQuantidade && $depois <= $minimoQuantidade) {
                stock_enviar_push_alerta($pdo, $estabelecimentoId);
            }

            painel_aviso('success', 'Movimento de stock registado.');
            header('Location: stock.php');
            exit;
        }

        if ($acao === 'desativar_produto') {
            $produtoId = filter_var($_POST['produto_id'] ?? null, FILTER_VALIDATE_INT);

            if (!$produtoId) {
                throw new InvalidArgumentException('Produto inválido.');
            }

            $pdo->beginTransaction();

            $atualizar = $pdo->prepare(
                'UPDATE stock_produtos
                 SET ativo = 0, atualizado_por_gerente_id = :gerente
                 WHERE id = :id AND estabelecimento_id = :est AND ativo = 1'
            );
            $atualizar->execute([
                'gerente' => $gerenteId,
                'id' => $produtoId,
                'est' => $estabelecimentoId,
            ]);

            if ($atualizar->rowCount() > 0) {
                registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'stock_produto_desativado', 'stock_produto', $produtoId);
            }

            $pdo->commit();

            painel_aviso('success', 'Produto desativado. O histórico de movimentos foi preservado.');
            header('Location: stock.php');
            exit;
        }

        throw new InvalidArgumentException('Ação desconhecida.');
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('[SaborGest stock] ' . $excecao->getMessage());

        if (
            $excecao instanceof PDOException
            && (int) ($excecao->errorInfo[1] ?? 0) === 1062
        ) {
            $erro = 'Já existe um produto com esse código de barras. Pesquise-o para atualizar o stock.';
        } else {
            $erro = $excecao instanceof InvalidArgumentException
                ? $excecao->getMessage()
                : 'Não foi possível guardar a alteração. Confirme os dados e tente novamente.';
        }
    }
}

$valorPesquisa = $_GET['q'] ?? '';
$search = is_string($valorPesquisa) ? trim($valorPesquisa) : '';
$incluirInativo = isset($_GET['all']);

$sql = 'SELECT * FROM stock_produtos WHERE estabelecimento_id = :est';
$parametros = ['est' => $estabelecimentoId];

if (!$incluirInativo) {
    $sql .= ' AND ativo = 1';
}

if ($search !== '') {
    $sql .= ' AND (nome LIKE :nome OR codigo_barras LIKE :codigo_barras OR categoria LIKE :categoria)';
    $escaped = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
    $parametros['nome'] = $escaped;
    $parametros['codigo_barras'] = $escaped;
    $parametros['categoria'] = $escaped;
}

$sql .= ' ORDER BY ativo DESC, nome';
$instrucao = $pdo->prepare($sql);
$instrucao->execute($parametros);
$produtos = $instrucao->fetchAll();

$summaryStmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS produto_total,
        COALESCE(SUM(CASE WHEN quantidade <= minimo_quantidade THEN 1 ELSE 0 END), 0) AS baixo_total
     FROM stock_produtos
     WHERE estabelecimento_id = :est AND ativo = 1'
);
$summaryStmt->execute(['est' => $estabelecimentoId]);
$summary = $summaryStmt->fetch() ?: ['produto_total' => 0, 'baixo_total' => 0];

// As quantidades só podem ser somadas entre produtos com a mesma unidade.
$quantidadesPorUnidadeStmt = $pdo->prepare(
    'SELECT unidade, COALESCE(SUM(quantidade), 0) AS quantidade_total
     FROM stock_produtos
     WHERE estabelecimento_id = :est AND ativo = 1
     GROUP BY unidade
     ORDER BY unidade'
);
$quantidadesPorUnidadeStmt->execute(['est' => $estabelecimentoId]);
$quantidadesPorUnidade = $quantidadesPorUnidadeStmt->fetchAll();

$movimentoInstrucao = $pdo->prepare(
    'SELECT sm.*, sp.nome AS produto_nome, sp.unidade, au.apresentacao_nome
     FROM stock_movimentos sm
     JOIN stock_produtos sp ON sp.id = sm.produto_id AND sp.estabelecimento_id = sm.estabelecimento_id
     LEFT JOIN gerentes au ON au.id = sm.gerente_id
     WHERE sm.estabelecimento_id = :est
     ORDER BY sm.criado_em DESC, sm.id DESC
     LIMIT 15'
);
$movimentoInstrucao->execute(['est' => $estabelecimentoId]);
$movimentos = $movimentoInstrucao->fetchAll();

$baixoInstrucao = $pdo->prepare(
    'SELECT id, nome, quantidade, minimo_quantidade, unidade
     FROM stock_produtos
     WHERE estabelecimento_id = :est AND ativo = 1 AND quantidade <= minimo_quantidade
     ORDER BY quantidade ASC, nome'
);
$baixoInstrucao->execute(['est' => $estabelecimentoId]);
$baixoProdutos = $baixoInstrucao->fetchAll();

painel_estrutura_inicio('Stock e produtos');
?>
<?php if ($erro !== null): ?>
    <div class="notice error"><?= h($erro) ?></div>
<?php endif; ?>

<div class="stock-summary">
    <article class="card">
        <div class="label">Produtos ativos</div>
        <div class="value"><?= h($summary['produto_total']) ?></div>
        <div class="caption">Registados neste estabelecimento</div>
    </article>
    <article class="card">
        <div class="label">Stock baixo</div>
        <div class="value"><?= h($summary['baixo_total']) ?></div>
        <div class="caption">Igual ou abaixo do mínimo</div>
    </article>
    <article class="card">
        <div class="label">Lista de compras</div>
        <div class="value"><?= h(count($baixoProdutos)) ?></div>
        <div class="caption">Produtos a repor</div>
    </article>
</div>

<section class="panel">
    <h2>Quantidade total por unidade</h2>
    <?php if (!$quantidadesPorUnidade): ?>
        <p class="muted small">Ainda não existem quantidades registadas.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Unidade</th>
                        <th>Quantidade total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($quantidadesPorUnidade as $totalUnidade): ?>
                        <tr>
                            <td><?= h($totalUnidade['unidade']) ?></td>
                            <td><?= h(stock_quantidade_etiqueta($totalUnidade['quantidade_total'], $totalUnidade['unidade'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="muted small">Os totais são separados por unidade para não misturar, por exemplo, unidades, quilogramas e litros.</p>
</section>

<section class="panel">
    <div class="panel-head"><h2>Alertas no telemóvel</h2></div>
    <p class="muted small">Receba um aviso quando um produto passar de stock suficiente para stock baixo. Requer HTTPS, autorização do browser e chaves VAPID no servidor.</p>
    <button class="button button-quiet" id="notificacoes-push" type="button">Ativar notificações push</button>
    <p class="muted small" id="estado-push" role="status" aria-live="polite"></p>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Registar produto</h2>
    </div>
    <p class="muted small">Pode introduzir o código de barras manualmente ou ler o código na aplicação Android.</p>
    <form method="post" action="stock.php">
        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
        <input type="hidden" name="acao" value="criar_produto">
        <div class="field">
            <label for="codigo_barras">Código de barras (opcional)</label>
            <input id="codigo_barras" name="codigo_barras" maxlength="80" autocomplete="off" inputmode="numeric">
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="nome">Nome do produto</label>
                <input id="nome" name="nome" maxlength="160" required>
            </div>
            <div class="field">
                <label for="categoria">Categoria (opcional)</label>
                <input id="categoria" name="categoria" maxlength="100" placeholder="Ex.: bebidas, farinha">
            </div>
            <div class="field">
                <label for="unidade">Unidade</label>
                <select id="unidade" name="unidade" required>
                    <option value="un">Unidades (un)</option>
                    <option value="kg">Quilogramas (kg)</option>
                    <option value="g">Gramas (g)</option>
                    <option value="l">Litros (l)</option>
                    <option value="ml">Mililitros (ml)</option>
                </select>
            </div>
            <div class="field">
                <label for="quantidade">Quantidade inicial</label>
                <input id="quantidade" name="quantidade" type="number" min="0" step="0.001" value="0" required inputmode="decimal">
            </div>
            <div class="field">
                <label for="minimo_quantidade">Alerta quando chegar a</label>
                <input id="minimo_quantidade" name="minimo_quantidade" type="number" min="0" step="0.001" value="0" required inputmode="decimal">
            </div>
        </div>
        <div class="form-actions">
            <button class="button" type="submit">Guardar produto</button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Produtos e quantidades</h2>
        <span class="muted small"><?= h(count($produtos)) ?> registos</span>
    </div>
    <form method="get" class="toolbar">
        <div class="field">
            <label for="q">Pesquisar produto ou código</label>
            <input id="q" name="q" value="<?= h($search) ?>" placeholder="Nome ou código de barras">
        </div>
        <label class="small">
            <input type="checkbox" name="all" value="1" <?= $incluirInativo ? 'checked' : '' ?>>
            Incluir inativos
        </label>
        <button class="button button-quiet" type="submit">Pesquisar</button>
    </form>

    <?php if (!$produtos): ?>
        <div class="empty">Ainda não existem produtos. Registe o primeiro no formulário acima.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Código</th>
                        <th>Stock atual</th>
                        <th>Mínimo</th>
                        <th>Movimento</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produtos as $produto): ?>
                        <tr>
                            <td>
                                <span class="stock-product-name"><?= h($produto['nome']) ?></span>
                                <div class="muted small"><?= h($produto['categoria'] ?: 'Sem categoria') ?></div>
                            </td>
                            <td><?= h($produto['codigo_barras'] ?: '-') ?></td>
                            <td>
                                <span class="<?= (float)$produto['quantidade'] <= (float)$produto['minimo_quantidade'] ? 'stock-low' : 'stock-ok' ?>">
                                    <?= h(stock_quantidade_etiqueta($produto['quantidade'], $produto['unidade'])) ?>
                                </span>
                            </td>
                            <td><?= h(stock_quantidade_etiqueta($produto['minimo_quantidade'], $produto['unidade'])) ?></td>
                            <td>
                                <?php if ($produto['ativo']): ?>
                                    <form method="post" class="stock-quantity">
                                        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="movimento">
                                        <input type="hidden" name="produto_id" value="<?= (int)$produto['id'] ?>">
                                        <label class="field">
                                            <span class="muted small">Quantidade</span>
                                            <input name="quantidade" type="number" min="0" step="0.001" required inputmode="decimal" aria-label="Quantidade do movimento para <?= h($produto['nome']) ?>">
                                        </label>
                                        <label class="field">
                                            <span class="muted small">Tipo</span>
                                            <select name="movimento_tipo" aria-label="Tipo de movimento para <?= h($produto['nome']) ?>">
                                                <option value="entrada_stock">Entrada</option>
                                                <option value="saida_stock">Saída</option>
                                                <option value="desperdicio">Desperdício</option>
                                                <option value="ajuste">Definir total</option>
                                            </select>
                                        </label>
                                        <button class="button button-small" type="submit">Registar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted small">Produto inativo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($produto['ativo']): ?>
                                    <form method="post" data-confirm="Desativar este produto? O histórico será preservado.">
                                        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="desativar_produto">
                                        <input type="hidden" name="produto_id" value="<?= (int)$produto['id'] ?>">
                                        <button class="button button-danger button-small" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted small">Inativo</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Lista de compras</h2>
        <span class="muted small"><?= h(count($baixoProdutos)) ?> produtos</span>
    </div>
    <?php if (!$baixoProdutos): ?>
        <div class="empty">Não há produtos abaixo do stock mínimo.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Stock atual</th>
                        <th>Mínimo</th>
                        <th>Falta repor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($baixoProdutos as $produto): ?>
                        <tr>
                            <td><?= h($produto['nome']) ?></td>
                            <td><?= h(stock_quantidade_etiqueta($produto['quantidade'], $produto['unidade'])) ?></td>
                            <td><?= h(stock_quantidade_etiqueta($produto['minimo_quantidade'], $produto['unidade'])) ?></td>
                            <td><?= h(stock_quantidade_etiqueta(max(0, (float)$produto['minimo_quantidade'] - (float)$produto['quantidade']), $produto['unidade'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Movimentos recentes</h2>
        <span class="muted small">Últimos 15 registos</span>
    </div>
    <?php if (!$movimentos): ?>
        <div class="empty">Os movimentos de stock ficarão registados aqui.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Produto</th>
                        <th>Tipo</th>
                        <th>Alteração</th>
                        <th>Antes / depois</th>
                        <th>Responsável</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimentos as $movimento): ?>
                        <tr>
                            <td><?= h((new DateTimeImmutable($movimento['criado_em'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Lisbon'))->format('d/m/Y H:i')) ?></td>
                            <td><?= h($movimento['produto_nome']) ?></td>
                            <td><?= h(match ($movimento['movimento_tipo']) {
                                'entrada_stock' => 'Entrada',
                                'saida_stock' => 'Saída',
                                'desperdicio' => 'Desperdício',
                                'ajuste' => 'Ajuste',
                                default => $movimento['movimento_tipo'],
                            }) ?></td>
                            <td><?= h(stock_quantidade_etiqueta($movimento['quantidade_alteracao'], $movimento['unidade'])) ?></td>
                            <td><?= h(stock_quantidade_etiqueta($movimento['quantidade_antes'], $movimento['unidade'])) ?> → <?= h(stock_quantidade_etiqueta($movimento['quantidade_depois'], $movimento['unidade'])) ?></td>
                            <td><?= h($movimento['apresentacao_nome'] ?: 'Conta removida') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<meta name="push-vapid-public-key" content="<?= h((string)(app_configuracao()['app']['push_vapid_publica_chave'] ?? '')) ?>">
<script src="recursos/notificacoes-push.js" defer></script>
<?php painel_estrutura_fim(); ?>