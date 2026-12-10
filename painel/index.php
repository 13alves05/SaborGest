<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';

$gerente = painel_exigir_gerente();
$pdo = db();
$estabelecimentoId = (int)$gerente['estabelecimento_id'];

// Define o intervalo do dia na hora local e converte-o para UTC para consultar a base de dados.
$fusohorario = new DateTimeZone('Europe/Lisbon');
$utc = new DateTimeZone('UTC');
$hojeLocal = new DateTimeImmutable('today', $fusohorario);
$de = $hojeLocal->setTimezone($utc)->format('Y-m-d H:i:s');
$ate = $hojeLocal->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');

$cards = [];

$instrucao = $pdo->prepare(
    "SELECT COUNT(*)
     FROM turnos
     WHERE estabelecimento_id = :est
       AND estado = 'agendado'
       AND inicio_em >= :from
       AND inicio_em < :to"
);
$instrucao->execute([
    'est' => $estabelecimentoId,
    'from' => $de,
    'to' => $ate,
]);
$cards[] = ['Turnos de hoje', (int)$instrucao->fetchColumn(), 'Horário previsto'];

$instrucao = $pdo->prepare(
    "SELECT COUNT(*)
     FROM colaboradores
     WHERE estabelecimento_id = :est
       AND ativo = 1"
);
$instrucao->execute(['est' => $estabelecimentoId]);
$cards[] = ['Colaboradores ativos', (int)$instrucao->fetchColumn(), 'Equipa registada'];

$instrucao = $pdo->prepare(
    "SELECT COUNT(*)
     FROM picagens ar
     JOIN turnos s ON s.id = ar.turno_id
     WHERE ar.estabelecimento_id = :est
       AND ar.estado IN ('aberta', 'em_pausa', 'precisa_revisao')"
);
$instrucao->execute(['est' => $estabelecimentoId]);
$cards[] = ['Picagens em aberto', (int)$instrucao->fetchColumn(), 'Requerem acompanhamento'];

$instrucao = $pdo->prepare(
    "SELECT COUNT(*)
     FROM turno_troca_pedidos
     WHERE estabelecimento_id = :est
       AND estado = 'pendente'"
);
$instrucao->execute(['est' => $estabelecimentoId]);
$cards[] = ['Trocas pendentes', (int)$instrucao->fetchColumn(), 'Aguardam decisão'];

// Conta turnos agendados que já terminaram sem qualquer registo de picagem.
$since = gmdate('Y-m-d H:i:s', time() - 60 * 86400);
$instrucao = $pdo->prepare(
    "SELECT COUNT(*)
     FROM turnos ws
     WHERE ws.estabelecimento_id = :est
       AND ws.estado = 'agendado'
       AND ws.inicio_em >= :since
       AND ws.inicio_em <= UTC_TIMESTAMP()
       AND NOT EXISTS (
           SELECT 1
           FROM picagens ar
           WHERE ar.turno_id = ws.id
       )"
);
$instrucao->execute([
    'est' => $estabelecimentoId,
    'since' => $since,
]);
$cards[] = ['Turnos sem picagem', (int)$instrucao->fetchColumn(), 'Verificar entradas em falta'];

// Dados para o bloco "Primeiros passos": verifica o que já foi feito.
$totalTurnos = $pdo->prepare('SELECT COUNT(*) FROM turnos WHERE estabelecimento_id = :est');
$totalTurnos->execute(['est' => $estabelecimentoId]);
$totalTurnos = (int)$totalTurnos->fetchColumn();
$totalPicagens = $pdo->prepare('SELECT COUNT(*) FROM picagens WHERE estabelecimento_id = :est');
$totalPicagens->execute(['est' => $estabelecimentoId]);
$totalPicagens = (int)$totalPicagens->fetchColumn();
$passos = [
    ['Adicionar os colaboradores', 'colaboradores.php', $cards[1][1] > 0],
    ['Criar os turnos da semana', 'turnos.php', $totalTurnos > 0],
    ['Ligar o quiosque Android e picar o ponto', 'ajuda.php#quiosque', $totalPicagens > 0],
];
$passosFeitos = count(array_filter($passos, static fn(array $p): bool => $p[2]));

$recent = $pdo->prepare(
    "SELECT
         ar.id,
         ar.entrada_em,
         ar.saida_em,
         ar.estado,
         e.primeiro_nome,
         e.ultimo_nome,
         e.colaborador_codigo
     FROM picagens ar
     JOIN turnos s ON s.id = ar.turno_id
     JOIN colaboradores e ON e.id = s.colaborador_id
     WHERE ar.estabelecimento_id = :est
     ORDER BY ar.entrada_em DESC
     LIMIT 8"
);
$recent->execute(['est' => $estabelecimentoId]);
$linhas = $recent->fetchAll();

painel_estrutura_inicio('Visão geral');
$primeiroNome = explode(' ', (string)($gerente['nome'] ?? 'Gerência'))[0];
$hora = (int)(new DateTimeImmutable('now', $fusohorario))->format('G');
$saudacao = $hora < 12 ? 'Bom dia' : ($hora < 20 ? 'Boa tarde' : 'Boa noite');
?>

<section class="boas-vindas">
    <div>
        <h2><?= h($saudacao . ', ' . $primeiroNome) ?></h2>
        <p>O que quer fazer agora?</p>
    </div>
    <div class="acoes-rapidas">
        <a class="button" href="colaboradores.php">Adicionar colaborador</a>
        <a class="button" href="turnos.php">Criar turno</a>
        <a class="button button-quiet" href="assiduidade.php">Ver picagens</a>
        <a class="button button-quiet" href="ajuda.php">Ajuda</a>
    </div>
</section>

<?php if ($passosFeitos < count($passos)): ?>
<section class="panel primeiros-passos">
    <h2>Primeiros passos <span class="muted small"><?= $passosFeitos ?> de <?= count($passos) ?> concluídos</span></h2>
    <ol>
        <?php foreach ($passos as [$texto, $ligacao, $feito]): ?>
            <li class="<?= $feito ? 'feito' : '' ?>">
                <a href="<?= h($ligacao) ?>"><?= h($texto) ?></a>
                <?= $feito ? '<span class="estado fechada">Feito</span>' : '' ?>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php endif; ?>

<div class="grid cards">
    <?php foreach ($cards as [$etiqueta, $valor, $caption]): ?>
        <article class="card">
            <div class="label"><?= h($etiqueta) ?></div>
            <div class="value"><?= h($valor) ?></div>
            <div class="caption"><?= h($caption) ?></div>
        </article>
    <?php endforeach; ?>
</div>

<section class="panel">
    <div class="panel-head">
        <h2>Últimas picagens</h2>
        <a class="button button-quiet button-small" href="assiduidade.php">Ver todas</a>
    </div>

    <?php if (!$linhas): ?>
        <div class="empty">Ainda não existem picagens. Crie colaboradores e turnos para começar.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Colaborador</th>
                        <th>Entrada</th>
                        <th>Saída</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($linhas as $linha): ?>
                        <tr>
                            <td>
                                <strong><?= h($linha['primeiro_nome'] . ' ' . $linha['ultimo_nome']) ?></strong>
                                <div class="muted small"><?= h($linha['colaborador_codigo']) ?></div>
                            </td>
                            <td>
                                <?= h(
                                    $linha['entrada_em']
                                        ? (new DateTimeImmutable($linha['entrada_em'], $utc))
                                            ->setTimezone($fusohorario)
                                            ->format('d/m/Y H:i')
                                        : '-'
                                ) ?>
                            </td>
                            <td>
                                <?= h(
                                    $linha['saida_em']
                                        ? (new DateTimeImmutable($linha['saida_em'], $utc))
                                            ->setTimezone($fusohorario)
                                            ->format('d/m/Y H:i')
                                        : '-'
                                ) ?>
                            </td>
                            <td>
                                <span class="estado <?= h($linha['estado']) ?>">
                                    <?= h(match ($linha['estado']) {
                                        'aberta' => 'Em serviço',
                                        'em_pausa' => 'Em pausa',
                                        'fechada' => 'Fechado',
                                        'precisa_revisao' => 'Por rever',
                                        'anulada' => 'Anulado',
                                        default => $linha['estado'],
                                    }) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php painel_estrutura_fim(); ?>
