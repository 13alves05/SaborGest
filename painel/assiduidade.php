<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/comum/painel.php';

$gerente = painel_exigir_gerente();
$pdo = db();
$estabelecimentoId = (int)$gerente['estabelecimento_id'];
$erro = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    painel_verificar_csrf();
    $acao = (string)($_POST['acao'] ?? '');
    try {
        if ($acao === 'aprovar_revisao') {
            $revisaoId = filter_var($_POST['picagem_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $motivo = trim((string)($_POST['motivo'] ?? ''));
            if ($revisaoId === false) {
                throw new InvalidArgumentException('Registo de picagem inválido.');
            }
            if ($motivo === '' || strlen($motivo) > 500) {
                throw new InvalidArgumentException('Indique o motivo da aprovação (máximo 500 caracteres).');
            }
            aprovar_picagem_revisao($pdo, $estabelecimentoId, (int)$gerente['id'], (int)$revisaoId, $motivo);
            painel_aviso('success', 'Picagem aprovada. A decisão ficou registada na auditoria.');
            header('Location: assiduidade.php');
            exit;
        }
        if ($acao === 'registar_saida_em_falta') {
            $picagemId = filter_var($_POST['picagem_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $motivo = trim((string)($_POST['motivo'] ?? ''));
            if ($picagemId === false) {
                throw new InvalidArgumentException('Registo de picagem inválido.');
            }
            if ($motivo === '' || strlen($motivo) > 500) {
                throw new InvalidArgumentException('Indique o motivo do registo (máximo 500 caracteres).');
            }
            try {
                $saidaEm = local_datahora_ate_utc((string)($_POST['saida_em'] ?? ''));
            } catch (Throwable) {
                throw new InvalidArgumentException('Introduza uma data e hora de saída válidas.');
            }
            registar_saida_picagem_pendente($pdo, $estabelecimentoId, (int)$gerente['id'], (int)$picagemId, $saidaEm, $motivo);
            painel_aviso('success', 'Saída em falta registada. A picagem continua pendente até aprovação.');
            header('Location: assiduidade.php');
            exit;
        }

        if ($acao === 'criar_em_falta') {
            $turnoId = filter_var($_POST['turno_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($turnoId === false) {
                throw new InvalidArgumentException('Selecione um turno válido.');
            }
            $picagemEntradaRaw = trim((string)($_POST['entrada_em'] ?? ''));
            $picagemSaidaRaw = trim((string)($_POST['saida_em'] ?? ''));
            $motivo = trim((string)($_POST['motivo'] ?? ''));
            if ($picagemEntradaRaw === '') {
                throw new InvalidArgumentException('A entrada real é obrigatória.');
            }
            if ($motivo === '' || strlen($motivo) > 500) {
                throw new InvalidArgumentException('Indique o motivo do registo (máximo 500 caracteres).');
            }
            try {
                $picagemEntrada = local_datahora_ate_utc($picagemEntradaRaw);
                $picagemSaida = $picagemSaidaRaw !== '' ? local_datahora_ate_utc($picagemSaidaRaw) : null;
            } catch (Throwable) {
                throw new InvalidArgumentException('Introduza datas e horas válidas.');
            }
            $agora = gmdate('Y-m-d H:i:s');
            if (strtotime($picagemEntrada . ' UTC') > time() + 300) {
                throw new InvalidArgumentException('A entrada não pode estar no futuro.');
            }
            if ($picagemSaida !== null) {
                if ($picagemSaida < $picagemEntrada) {
                    throw new InvalidArgumentException('A saída não pode ser anterior à entrada.');
                }
                if (strtotime($picagemSaida . ' UTC') > time() + 300) {
                    throw new InvalidArgumentException('A saída não pode estar no futuro.');
                }
                if (strtotime($picagemSaida . ' UTC') - strtotime($picagemEntrada . ' UTC') > MAX_ATTENDANCE_SECONDS) {
                    throw new InvalidArgumentException('O registo não pode exceder 18 horas.');
                }
            }

            $preTurno = $pdo->prepare('SELECT colaborador_id FROM turnos WHERE id=:id AND estabelecimento_id=:est');
            $preTurno->execute(['id' => (int)$turnoId, 'est' => $estabelecimentoId]);
            $colaboradorId = (int)$preTurno->fetchColumn();
            if ($colaboradorId <= 0) {
                throw new InvalidArgumentException('Turno não encontrado.');
            }
            $pdo->beginTransaction();
            $colaboradorLock = $pdo->prepare('SELECT id FROM colaboradores
                WHERE id=:colaborador AND estabelecimento_id=:est AND ativo=1
                LIMIT 1 FOR UPDATE');
            $colaboradorLock->execute(['colaborador' => $colaboradorId, 'est' => $estabelecimentoId]);
            if (!$colaboradorLock->fetchColumn()) {
                $pdo->rollBack();
                throw new InvalidArgumentException('O colaborador já não está ativo neste estabelecimento.');
            }
            $turnoInstrucao = $pdo->prepare("SELECT s.id, s.colaborador_id, s.inicio_em, s.fim_em FROM turnos s
                WHERE s.id=:id AND s.estabelecimento_id=:est AND s.estado='agendado'
                  AND s.inicio_em <= UTC_TIMESTAMP()
                  AND NOT EXISTS (SELECT 1 FROM picagens ar WHERE ar.turno_id=s.id)
                FOR UPDATE");
            $turnoInstrucao->execute(['id' => (int)$turnoId, 'est' => $estabelecimentoId]);
            $turno = $turnoInstrucao->fetch();
            if (!$turno) {
                $pdo->rollBack();
                throw new InvalidArgumentException('O turno já tem uma picagem, foi cancelado ou ainda não começou.');
            }
            if ((int)$turno['colaborador_id'] !== $colaboradorId) {
                $pdo->rollBack();
                throw new InvalidArgumentException('O colaborador atribuído ao turno foi alterado. Atualize a lista e tente novamente.');
            }

            $abertaPicagem = $pdo->prepare("SELECT ar.id FROM picagens ar JOIN turnos ws ON ws.id=ar.turno_id
                WHERE ws.colaborador_id=:colaborador AND ar.estabelecimento_id=:est AND " . SQL_ATTENDANCE_BLOCKING . " LIMIT 1 FOR UPDATE");
            $abertaPicagem->execute(['colaborador' => (int)$turno['colaborador_id'], 'est' => $estabelecimentoId]);
            if ($abertaPicagem->fetchColumn()) {
                $pdo->rollBack();
                throw new InvalidArgumentException('O colaborador já tem um registo de trabalho em aberto. Resolva-o antes de criar outra picagem.');
            }

            $estado = $picagemSaida !== null ? 'fechada' : 'precisa_revisao';
            $precisaRevisao = $picagemSaida === null ? 1 : 0;
            $insercao = $pdo->prepare("INSERT INTO picagens
                (estabelecimento_id, turno_id, entrada_em, saida_em, estado, tipo_registo, origem_entrada, origem_saida,
                 precisa_revisao, revisao_nota, fechado_por_gerente_id)
                VALUES (:est, :turno, :entrada, :saida, :estado, 'manual', 'gerente', :origem_saida,
                        :precisa_revisao, :revisao_nota, :fechado_por)");
            $insercao->execute([
                'est' => $estabelecimentoId,
                'turno' => (int)$turnoId,
                'entrada' => $picagemEntrada,
                'saida' => $picagemSaida,
                'estado' => $estado,
                'origem_saida' => $picagemSaida !== null ? 'gerente' : null,
                'precisa_revisao' => $precisaRevisao,
                'revisao_nota' => $picagemSaida === null ? $motivo : null,
                'fechado_por' => $picagemSaida !== null ? (int)$gerente['id'] : null,
            ]);
            $picagemId = (int)$pdo->lastInsertId();
            registo_auditoria($pdo, 'gerente', $estabelecimentoId, (int)$gerente['id'], null, 'em_falta_picagem_criado', 'picagem', $picagemId,
                ['turno_id' => (int)$turnoId, 'motivo' => $motivo, 'tem_picagem_saida' => $picagemSaida !== null]);
            $pdo->commit();
            painel_aviso('success', $picagemSaida !== null
                ? 'Picagem manual em falta registada e fechada.'
                : 'Entrada manual registada. Falta registar a saída e aprovar a picagem.');
            header('Location: assiduidade.php');
            exit;
        }

        throw new InvalidArgumentException('Ação desconhecida.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[SaborGest attendance] ' . $e->getMessage());
        $erro = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Não foi possível guardar a alteração. Verifique o turno e a data.';
    }
}

$de = (string)($_GET['from'] ?? date('Y-m-d', strtotime('-7 days')));
$ate = (string)($_GET['to'] ?? date('Y-m-d'));
try {
    $de = web_valid_ymd($de);
    $ate = web_valid_ymd($ate);
    if ($ate < $de) {
        throw new InvalidArgumentException();
    }
} catch (Throwable) {
    $de = date('Y-m-d', strtotime('-7 days'));
    $ate = date('Y-m-d');
}
$onlyPending = ($_GET['pendentes'] ?? '') === '1';
$inicio = (new DateTimeImmutable($de . ' 00:00:00', new DateTimeZone('Europe/Lisbon')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
$fim = (new DateTimeImmutable($ate . ' 00:00:00', new DateTimeZone('Europe/Lisbon')))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
$listar = $pdo->prepare(
    'SELECT
        ar.*,
        s.inicio_em,
        s.fim_em,
        e.id AS colaborador_id,
        e.colaborador_codigo,
        e.primeiro_nome,
        e.ultimo_nome
     FROM picagens ar
     JOIN turnos s ON s.id = ar.turno_id
     JOIN colaboradores e ON e.id = s.colaborador_id
     WHERE ar.estabelecimento_id = :est
       AND ar.entrada_em >= :start
       AND ar.entrada_em < :end' . ($onlyPending ? " AND ar.estado = 'precisa_revisao'" : '') . '
     ORDER BY ar.entrada_em DESC
     LIMIT 300'
);
$listar->execute(['est' => $estabelecimentoId, 'start' => $inicio, 'end' => $fim]);
$registos = $listar->fetchAll();

$pendentesTotal = $pdo->prepare("SELECT COUNT(*) FROM picagens WHERE estabelecimento_id = :est AND estado = 'precisa_revisao'");
$pendentesTotal->execute(['est' => $estabelecimentoId]);
$pendingReviews = (int)$pendentesTotal->fetchColumn();
$statusLabels = ['aberta' => 'Em curso', 'em_pausa' => 'Em pausa', 'fechada' => 'Fechada', 'precisa_revisao' => 'Por rever', 'anulada' => 'Anulada'];

$missingSince = gmdate('Y-m-d H:i:s', time() - 60 * 86400);
$emFalta = $pdo->prepare("SELECT s.id,s.inicio_em,s.fim_em,e.colaborador_codigo,e.primeiro_nome,e.ultimo_nome
    FROM turnos s JOIN colaboradores e ON e.id=s.colaborador_id
    WHERE s.estabelecimento_id=:est AND s.estado='agendado' AND s.inicio_em>=:since AND s.inicio_em<=UTC_TIMESTAMP()
      AND NOT EXISTS (SELECT 1 FROM picagens ar WHERE ar.turno_id=s.id)
    ORDER BY s.inicio_em DESC LIMIT 100");
$emFalta->execute(['est' => $estabelecimentoId, 'since' => $missingSince]);
$emFaltaTurnos = $emFalta->fetchAll();

painel_estrutura_inicio('Picagens');
if ($erro): ?>
    <div class="notice error"><?= h($erro) ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <h2>Registar uma picagem em falta</h2>
        <span class="muted small">Registo manual</span>
    </div>

    <p class="muted small">
        Use esta opção quando o colaborador se esqueceu de registar a presença. Introduza as horas reais conhecidas; se a saída ficar em falta, terá de ser registada e a picagem aprovada pela gerência.
    </p>

    <?php if (!$emFaltaTurnos): ?>
        <div class="empty">Não existem turnos recentes sem picagem.</div>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
            <input type="hidden" name="acao" value="criar_em_falta">

            <div class="form-grid">
                <div class="field full">
                    <label for="turno_id">Turno sem picagem</label>
                    <select id="turno_id" name="turno_id" required>
                        <option value="">Selecionar turno</option>
                        <?php foreach ($emFaltaTurnos as $turno): ?>
                            <option value="<?= (int)$turno['id'] ?>">
                                <?= h(
                                    $turno['primeiro_nome'] . ' ' . $turno['ultimo_nome']
                                    . ' · ' . $turno['colaborador_codigo']
                                    . ' · ' . (new DateTimeImmutable($turno['inicio_em'], new DateTimeZone('UTC')))
                                        ->setTimezone(new DateTimeZone('Europe/Lisbon'))->format('d/m/Y H:i')
                                    . '–' . (new DateTimeImmutable($turno['fim_em'], new DateTimeZone('UTC')))
                                        ->setTimezone(new DateTimeZone('Europe/Lisbon'))->format('H:i')
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="em_falta_picagem_entrada">Entrada real</label>
                    <input id="em_falta_picagem_entrada" name="entrada_em" type="datetime-local" required>
                </div>

                <div class="field">
                    <label for="em_falta_picagem_saida">Saída real (se conhecida)</label>
                    <input id="em_falta_picagem_saida" name="saida_em" type="datetime-local">
                </div>

                <div class="field full">
                    <label for="motivo_em_falta">Motivo do registo</label>
                    <input
                        id="motivo_em_falta"
                        name="motivo"
                        maxlength="500"
                        required
                        placeholder="Ex.: esquecimento da picagem de entrada"
                    >
                </div>
            </div>

            <div class="form-actions">
                <button
                    class="button"
                    type="submit"
                    data-confirm="Criar uma picagem manual? A operação ficará registada na auditoria."
                >
                    Registar picagem em falta
                </button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Filtrar registos</h2>
    <form method="get" class="toolbar">
        <div class="field">
            <label for="from">De</label>
            <input id="from" name="from" type="date" value="<?= h($de) ?>">
        </div>
        <div class="field">
            <label for="to">Até</label>
            <input id="to" name="to" type="date" value="<?= h($ate) ?>">
        </div>
        <div class="field">
            <label for="pendentes">Estado</label>
            <select id="pendentes" name="pendentes">
                <option value="0">Todos os registos</option>
                <option value="1"<?= $onlyPending ? ' selected' : '' ?>>Só por rever</option>
            </select>
        </div>
        <button class="button button-quiet" type="submit">Filtrar</button>
    </form>
    <?php if ($pendingReviews > 0): ?>
        <p class="muted small">Existem <?= $pendingReviews ?> picagem(ns) por rever em todo o histórico. <a href="assiduidade.php?pendentes=1&amp;from=2000-01-01&amp;to=<?= h(date('Y-m-d')) ?>">Ver todas</a></p>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Registos de presença</h2>
        <span class="muted small">Máximo de 300 por consulta</span>
    </div>

    <?php if (!$registos): ?>
        <div class="empty">Não existem picagens no período selecionado.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Colaborador</th>
                        <th>Entrada real</th>
                        <th>Saída real</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Ações de revisão</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registos as $registo): ?>
                        <tr>
                            <td>
                                <strong><?= h($registo['primeiro_nome'] . ' ' . $registo['ultimo_nome']) ?></strong>
                                <div class="muted small"><?= h($registo['colaborador_codigo']) ?></div>
                            </td>
                            <td>
                                <?= h(
                                    (new DateTimeImmutable($registo['entrada_em'], new DateTimeZone('UTC')))
                                        ->setTimezone(new DateTimeZone('Europe/Lisbon'))->format('d/m/Y H:i')
                                ) ?>
                            </td>
                            <td>
                                <?php if ($registo['saida_em']): ?>
                                    <?= h(
                                        (new DateTimeImmutable($registo['saida_em'], new DateTimeZone('UTC')))
                                            ->setTimezone(new DateTimeZone('Europe/Lisbon'))->format('d/m/Y H:i')
                                    ) ?>
                                <?php else: ?>
                                    <span class="estado pendente">Sem saída</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="muted small"><?= $registo['tipo_registo'] === 'manual' ? 'Manual' : 'Normal' ?></span>
                            </td>
                            <td>
                                <span class="estado <?= h($registo['estado']) ?>">
                                    <?= h($statusLabels[$registo['estado']] ?? $registo['estado']) ?>
                                </span>
                                <?php if ($registo['precisa_revisao']): ?>
                                    <div class="muted small"><?= h($registo['revisao_nota']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $podeAprovar = $registo['estado'] === 'precisa_revisao' && $registo['saida_em'] !== null;
                                ?>
                                <?php if ($podeAprovar): ?>
                                    <form method="post" class="form-grid review-form">
                                        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="aprovar_revisao">
                                        <input type="hidden" name="picagem_id" value="<?= (int)$registo['id'] ?>">
                                        <div class="field">
                                            <label>Motivo da aprovação</label>
                                            <input name="motivo" maxlength="500" required>
                                        </div>
                                        <button class="button button-small" type="submit" data-confirm="Confirmas que as horas reais desta picagem estão corretas? A aprovação fecha o registo e fica na auditoria.">Confirmar horas e fechar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (in_array($registo['estado'], ['aberta', 'precisa_revisao'], true) && $registo['saida_em'] === null): ?>
                                    <form method="post" class="form-grid">
                                        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="registar_saida_em_falta">
                                        <input type="hidden" name="picagem_id" value="<?= (int)$registo['id'] ?>">
                                        <div class="field">
                                            <label>Saída real em falta</label>
                                            <input name="saida_em" type="datetime-local" required>
                                        </div>
                                        <div class="field">
                                            <label>Motivo</label>
                                            <input name="motivo" maxlength="500" required>
                                        </div>
                                        <button class="button button-small" type="submit" data-confirm="Registar esta saída real? A picagem continuará pendente até aprovação.">Registar saída em falta</button>
                                    </form>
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