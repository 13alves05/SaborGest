<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';

$gerente = painel_exigir_gerente();
$pdo = db();
$estabelecimentoId = (int) $gerente['estabelecimento_id'];

$de = (string) ($_GET['from'] ?? date('Y-m-01'));
$ate = (string) ($_GET['to'] ?? date('Y-m-d'));

// Valida o período e repõe os valores predefinidos se a pesquisa for inválida.
try {
    $de = web_valid_ymd($de);
    $ate = web_valid_ymd($ate);

    if ($ate < $de) {
        throw new InvalidArgumentException('Período inválido.');
    }
} catch (Throwable) {
    $de = date('Y-m-01');
    $ate = date('Y-m-d');
}

// Converte o intervalo local para UTC, como os registos são guardados na base de dados.
$inicio = (new DateTimeImmutable(
    $de . ' 00:00:00',
    new DateTimeZone('Europe/Lisbon')
))
    ->setTimezone(new DateTimeZone('UTC'))
    ->format('Y-m-d H:i:s');

$fim = (new DateTimeImmutable(
    $ate . ' 00:00:00',
    new DateTimeZone('Europe/Lisbon')
))
    ->modify('+1 day')
    ->setTimezone(new DateTimeZone('UTC'))
    ->format('Y-m-d H:i:s');

// Soma apenas picagens fechadas e mantém as situações por rever em separado.
$sql = "
    SELECT
        e.id,
        e.colaborador_codigo,
        e.primeiro_nome,
        e.ultimo_nome,
        COALESCE(
            SUM(
                CASE
                    WHEN ar.estado = 'fechada' AND ar.saida_em IS NOT NULL THEN
                        FLOOR(
                            GREATEST(
                                0,
                                TIMESTAMPDIFF(SECOND, ar.entrada_em, ar.saida_em)
                                - CASE
                                    WHEN est.controla_pausas = 1 THEN COALESCE(
                                        (
                                            SELECT SUM(TIMESTAMPDIFF(SECOND, b.iniciado_em, b.terminado_em))
                                            FROM pausas_picagem b
                                            WHERE b.registo_picagem_id = ar.id
                                              AND b.terminado_em IS NOT NULL
                                        ),
                                        0
                                    )
                                    ELSE COALESCE(s.naoremunerada_pausa_minutos, 0) * 60
                                END
                            ) / 60
                        )
                    ELSE 0
                END
            ),
            0
        ) AS trabalhados_minutos,
        SUM(
            CASE
                WHEN s.id IS NOT NULL
                 AND (
                     ar.id IS NULL
                     OR ar.estado IN ('aberta', 'em_pausa', 'precisa_revisao')
                     OR ar.saida_em IS NULL
                 )
                THEN 1
                ELSE 0
            END
        ) AS pendentes_total,
        SUM(
            CASE
                WHEN ar.estado = 'fechada' AND ar.saida_em IS NOT NULL
                THEN 1
                ELSE 0
            END
        ) AS concluidos_total
    FROM colaboradores e
    LEFT JOIN turnos s
        ON s.colaborador_id = e.id
       AND s.estabelecimento_id = :turno_est
       AND s.estado = 'agendado'
       AND s.inicio_em >= :start
       AND s.inicio_em < :end
    LEFT JOIN picagens ar
        ON ar.turno_id = s.id
       AND ar.estabelecimento_id = :registo_est
    JOIN estabelecimentos est
        ON est.id = e.estabelecimento_id
    WHERE e.estabelecimento_id = :colaborador_est
      AND (e.ativo = 1 OR s.id IS NOT NULL)
    GROUP BY
        e.id,
        e.colaborador_codigo,
        e.primeiro_nome,
        e.ultimo_nome
    ORDER BY e.ultimo_nome, e.primeiro_nome
";

$instrucaoSql = $pdo->prepare($sql);
$instrucaoSql->execute([
    'turno_est' => $estabelecimentoId,
    'registo_est' => $estabelecimentoId,
    'start' => $inicio,
    'end' => $fim,
    'colaborador_est' => $estabelecimentoId,
]);

$linhas = $instrucaoSql->fetchAll();

// Exporta o mesmo resultado em CSV, com proteção contra fórmulas de folha de cálculo.
if (($_GET['csv'] ?? '') === '1') {
    header('Content-Type: text/csv; charset=utf-8');
    header(
        'Content-Disposition: attachment; filename="saborgest_horas_'
        . $de . '_' . $ate . '.csv"'
    );

    $saida = fopen('php://output', 'w');
    fwrite($saida, "\xEF\xBB\xBF");

    fputcsv(
        $saida,
        [
            'Código',
            'Nome',
            'Horas confirmadas',
            'Minutos confirmados',
            'Turnos concluídos',
            'Pendências',
            'Período início',
            'Período fim',
        ],
        ';'
    );

    foreach ($linhas as $linha) {
        $nome = $linha['primeiro_nome'] . ' ' . $linha['ultimo_nome'];

        $cells = [
            $linha['colaborador_codigo'],
            $nome,
            number_format(((int) $linha['trabalhados_minutos']) / 60, 2, ',', ''),
            (int) $linha['trabalhados_minutos'],
            (int) $linha['concluidos_total'],
            (int) $linha['pendentes_total'],
            $de,
            $ate,
        ];

        foreach ($cells as &$cell) {
            $cell = (string) $cell;

            if (preg_match('/^[\x00-\x20]*[=+@\-]/', $cell)) {
                $cell = "'" . $cell;
            }
        }

        unset($cell);
        fputcsv($saida, $cells, ';');
    }

    fclose($saida);
    exit;
}

$sumMinutes = array_sum(
    array_map(
        static fn ($linha): int => (int) $linha['trabalhados_minutos'],
        $linhas
    )
);

$pendentesTotal = array_sum(
    array_map(
        static fn ($linha): int => (int) $linha['pendentes_total'],
        $linhas
    )
);

painel_estrutura_inicio('Relatório de horas');
?>

<section class="panel">
    <h2>Período a consultar</h2>

    <form method="get" class="toolbar">
        <div class="field">
            <label for="from">De</label>
            <input
                id="from"
                name="from"
                type="date"
                value="<?= h($de) ?>"
                required
            >
        </div>

        <div class="field">
            <label for="to">Até</label>
            <input
                id="to"
                name="to"
                type="date"
                value="<?= h($ate) ?>"
                required
            >
        </div>

        <button class="button" type="submit">Atualizar relatório</button>

        <a
            class="button button-quiet"
            href="horas.php?from=<?= h($de) ?>&amp;to=<?= h($ate) ?>&amp;csv=1"
        >
            Exportar CSV
        </a>
    </form>

    <p class="muted small">
        Os totais incluem apenas picagens fechadas. Quando as pausas reais estão
        ativadas, descontam-se os intervalos registados; caso contrário, é
        descontada a pausa não remunerada prevista no turno. Registos incompletos
        aparecem em separado.
    </p>
</section>

<div class="grid cards">
    <article class="card">
        <div class="label">Horas confirmadas</div>
        <div class="value">
            <?= number_format($sumMinutes / 60, 2, ',', ' ') ?> h
        </div>
        <div class="caption">Soma da equipa no período</div>
    </article>

    <article class="card">
        <div class="label">Pendências</div>
        <div class="value"><?= $pendentesTotal ?></div>
        <div class="caption">Precisam de revisão</div>
    </article>

    <article class="card">
        <div class="label">Colaboradores</div>
        <div class="value"><?= count($linhas) ?></div>
        <div class="caption">Ativos ou com turnos no período</div>
    </article>

    <article class="card">
        <div class="label">Período</div>
        <div class="value value-small">
            <?= h(date('d/m', strtotime($de))) ?>
            –
            <?= h(date('d/m/Y', strtotime($ate))) ?>
        </div>
        <div class="caption">Fuso Europe/Lisbon</div>
    </article>
</div>

<section class="panel">
    <div class="panel-head">
        <h2>Totais por colaborador</h2>
        <span class="muted small">Sem cálculo de salário nesta versão</span>
    </div>

    <?php if (!$linhas): ?>
        <div class="empty">
            Não existem colaboradores ativos ou turnos no período.
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Colaborador</th>
                        <th>Horas confirmadas</th>
                        <th>Turnos concluídos</th>
                        <th>Pendências</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($linhas as $linha): ?>
                        <tr>
                            <td><?= h($linha['colaborador_codigo']) ?></td>
                            <td>
                                <?= h($linha['primeiro_nome'] . ' ' . $linha['ultimo_nome']) ?>
                            </td>
                            <td>
                                <strong>
                                    <?= h(number_format(
                                        ((int) $linha['trabalhados_minutos']) / 60,
                                        2,
                                        ',',
                                        ' '
                                    )) ?> h
                                </strong>
                                <div class="muted small">
                                    <?= (int) $linha['trabalhados_minutos'] ?> minutos
                                </div>
                            </td>
                            <td><?= (int) $linha['concluidos_total'] ?></td>
                            <td>
                                <?php if ((int) $linha['pendentes_total']): ?>
                                    <span class="estado pendente">
                                        <?= (int) $linha['pendentes_total'] ?>
                                    </span>
                                <?php else: ?>
                                    0
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php painel_estrutura_fim(); ?>
