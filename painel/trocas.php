<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';
require_once dirname(__DIR__) . '/comum/regras-horario.php';

$gerente = painel_exigir_gerente();
$pdo = db();
$estabelecimentoId = (int) $gerente['estabelecimento_id'];
$erro = null;

// Trata as decisões da gerência sobre os pedidos de troca.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    painel_verificar_csrf();

    $pedidoId = (int) ($_POST['id'] ?? 0);
    $acao = (string) ($_POST['acao'] ?? '');
    $nota = trim((string) ($_POST['decisao_nota'] ?? ''));

    try {
        if (!in_array($acao, ['aprovar', 'rejeitar'], true)) {
            throw new InvalidArgumentException('Ação de decisão inválida.');
        }

        if (texto_tamanho($nota) > 500) {
            throw new InvalidArgumentException('A nota não pode exceder 500 caracteres.');
        }

        $pdo->beginTransaction();

        // Bloqueia o pedido para impedir duas decisões em simultâneo.
        $requestStatement = $pdo->prepare(
            "SELECT *
             FROM turno_troca_pedidos
             WHERE id = :id
               AND estabelecimento_id = :estabelecimento
               AND estado = 'pendente'
             FOR UPDATE"
        );
        $requestStatement->execute([
            'id' => $pedidoId,
            'estabelecimento' => $estabelecimentoId,
        ]);

        $pedido = $requestStatement->fetch();

        if (!$pedido) {
            $pdo->rollBack();
            throw new InvalidArgumentException('Pedido não encontrado ou já decidido.');
        }

        if ($acao === 'rejeitar') {
            $pdo->prepare(
                "UPDATE turno_troca_pedidos
                 SET estado = 'rejeitado',
                     decisao_nota = :nota,
                     decidido_em = UTC_TIMESTAMP(),
                     decidido_por_gerente_id = :gerente
                 WHERE id = :id AND estabelecimento_id = :estabelecimento"
            )->execute([
                'estabelecimento' => $estabelecimentoId,
                'nota' => $nota ?: null,
                'gerente' => $gerente['id'],
                'id' => $pedidoId,
            ]);

            registo_auditoria(
                $pdo,
                'gerente',
                $estabelecimentoId,
                $gerente['id'],
                null,
                'turno_troca_rejeitada',
                'turno_troca_pedido',
                $pedidoId
            );
            criar_notificacao_colaborador($pdo, $estabelecimentoId, (int)$pedido['requerente_colaborador_id'],
                'troca_rejeitada', 'Pedido de troca recusado', 'O teu pedido de troca foi recusado pela gerência.',
                (int)$pedido['requerente_turno_id']);
            criar_notificacao_colaborador($pdo, $estabelecimentoId, (int)$pedido['alvo_colaborador_id'],
                'troca_rejeitada', 'Pedido de troca recusado', 'Um pedido de troca que envolvia o teu turno foi recusado pela gerência.',
                (int)$pedido['alvo_turno_id']);

            $pdo->commit();
            painel_aviso('success', 'Pedido de troca recusado.');
            header('Location: trocas.php');
            exit;
        }

        // Bloqueia os dois turnos sempre pela mesma ordem.
        $requerenteTurnoId = (int) $pedido['requerente_turno_id'];
        $alvoTurnoId = (int) $pedido['alvo_turno_id'];
        $shiftIds = [$requerenteTurnoId, $alvoTurnoId];
        sort($shiftIds);

        // A ordem global de bloqueios é colaborador -> turno.
        $identificarTurno = $pdo->prepare(
            'SELECT id, colaborador_id
             FROM turnos
             WHERE id = :id AND estabelecimento_id = :estabelecimento'
        );
        $colaboradorPorTurno = [];
        $colaboradoresIds = [];
        foreach ($shiftIds as $turnoId) {
            $identificarTurno->execute([
                'id' => $turnoId,
                'estabelecimento' => $estabelecimentoId,
            ]);
            $identidade = $identificarTurno->fetch();
            if (!$identidade) {
                $pdo->rollBack();
                throw new InvalidArgumentException('Um dos turnos já não existe.');
            }
            $colaboradorPorTurno[$turnoId] = (int) $identidade['colaborador_id'];
            $colaboradoresIds[] = (int) $identidade['colaborador_id'];
        }

        $colaboradoresIds = array_values(array_unique($colaboradoresIds));
        sort($colaboradoresIds);
        $bloquearColaborador = $pdo->prepare(
            'SELECT id, ativo
             FROM colaboradores
             WHERE id = :id AND estabelecimento_id = :estabelecimento
             FOR UPDATE'
        );
        foreach ($colaboradoresIds as $colaboradorId) {
            $bloquearColaborador->execute([
                'id' => $colaboradorId,
                'estabelecimento' => $estabelecimentoId,
            ]);
            $colaborador = $bloquearColaborador->fetch();
            if (!$colaborador || !(int) $colaborador['ativo']) {
                $pdo->rollBack();
                throw new InvalidArgumentException('Um dos colaboradores já não está ativo.');
            }
        }

        $turnos = [];
        $lockStatement = $pdo->prepare(
            'SELECT *
             FROM turnos
             WHERE id = :id
               AND estabelecimento_id = :estabelecimento
             FOR UPDATE'
        );

        foreach ($shiftIds as $turnoId) {
            $lockStatement->execute([
                'id' => $turnoId,
                'estabelecimento' => $estabelecimentoId,
            ]);

            $turno = $lockStatement->fetch();

            if (!$turno) {
                $pdo->rollBack();
                throw new InvalidArgumentException('Um dos turnos já não existe.');
            }

            $turnos[$turnoId] = $turno;
        }

        $requerenteTurno = $turnos[$requerenteTurnoId];
        $alvoTurno = $turnos[$alvoTurnoId];

        $requerenteColaboradorId = (int) $pedido['requerente_colaborador_id'];
        $alvoColaboradorId = (int) $pedido['alvo_colaborador_id'];

        if (
            (int) $requerenteTurno['colaborador_id'] !== $requerenteColaboradorId
            || (int) $alvoTurno['colaborador_id'] !== $alvoColaboradorId
            || (int) $requerenteTurno['colaborador_id'] !== ($colaboradorPorTurno[$requerenteTurnoId] ?? 0)
            || (int) $alvoTurno['colaborador_id'] !== ($colaboradorPorTurno[$alvoTurnoId] ?? 0)
            || $requerenteTurno['estado'] !== 'agendado'
            || $alvoTurno['estado'] !== 'agendado'
        ) {
            $pdo->rollBack();
            throw new InvalidArgumentException(
                'Os turnos mudaram desde o pedido; não é possível aprovar.'
            );
        }

        $agoraUtc = gmdate('Y-m-d H:i:s');

        if (
            $requerenteTurno['inicio_em'] <= $agoraUtc
            || $alvoTurno['inicio_em'] <= $agoraUtc
        ) {
            $pdo->rollBack();
            throw new InvalidArgumentException(
                'Um dos turnos já começou. O pedido já não pode ser aprovado.'
            );
        }

        if (
            tem_picagem($pdo, $requerenteTurnoId)
            || tem_picagem($pdo, $alvoTurnoId)
        ) {
            $pdo->rollBack();
            throw new InvalidArgumentException(
                'Já existe uma picagem associada a um dos turnos.'
            );
        }

        // Confirma que a troca não cria sobreposições na agenda dos colaboradores.
        if (
            turno_tem_sobreposicao_excluindo(
                $pdo,
                $estabelecimentoId,
                $requerenteColaboradorId,
                $alvoTurno['inicio_em'],
                $alvoTurno['fim_em'],
                [$requerenteTurnoId, $alvoTurnoId]
            )
            || turno_tem_sobreposicao_excluindo(
                $pdo,
                $estabelecimentoId,
                $alvoColaboradorId,
                $requerenteTurno['inicio_em'],
                $requerenteTurno['fim_em'],
                [$requerenteTurnoId, $alvoTurnoId]
            )
        ) {
            $pdo->rollBack();
            throw new InvalidArgumentException(
                'A troca criaria uma sobreposição com outro turno.'
            );
        }

        if (
            miolo_turno_abrange_dia_folga(
                $pdo,
                $estabelecimentoId,
                $requerenteColaboradorId,
                $alvoTurno['inicio_em'],
                $alvoTurno['fim_em']
            )
            || miolo_turno_abrange_dia_folga(
                $pdo,
                $estabelecimentoId,
                $alvoColaboradorId,
                $requerenteTurno['inicio_em'],
                $requerenteTurno['fim_em']
            )
        ) {
            $pdo->rollBack();
            throw new InvalidArgumentException(
                'A troca atribuiria um turno a um colaborador que tem folga registada nesse dia.'
            );
        }

        // Reavalia as regras laborais antes de permitir a troca.
        $avisosRequerente = miolo_horario_conformidade_avisos(
            $pdo,
            $estabelecimentoId,
            $requerenteColaboradorId,
            $alvoTurno['inicio_em'],
            $alvoTurno['fim_em'],
            (int) $alvoTurno['naoremunerada_pausa_minutos'],
            $alvoTurno['prevista_pausa_inicio_em'],
            $alvoTurno['prevista_pausa_fim_em'],
            $requerenteTurnoId
        );

        $avisosAlvo = miolo_horario_conformidade_avisos(
            $pdo,
            $estabelecimentoId,
            $alvoColaboradorId,
            $requerenteTurno['inicio_em'],
            $requerenteTurno['fim_em'],
            (int) $requerenteTurno['naoremunerada_pausa_minutos'],
            $requerenteTurno['prevista_pausa_inicio_em'],
            $requerenteTurno['prevista_pausa_fim_em'],
            $alvoTurnoId
        );

        $revisaoAvisos = array_merge($avisosRequerente, $avisosAlvo);

        if ($revisaoAvisos && $nota === '') {
            $pdo->rollBack();

            throw new InvalidArgumentException(
                "A troca precisa de revisão antes de ser aprovada:\n- "
                . implode("\n- ", $revisaoAvisos)
                . "\n\nSe existir uma exceção legal/contratual aplicável, "
                . 'registe a justificação na nota da decisão.'
            );
        }

        // Troca os colaboradores associados aos turnos.
        $atualizarTurno = $pdo->prepare(
            'UPDATE turnos
             SET colaborador_id = :colaborador,
                 atualizado_por_gerente_id = :gerente
             WHERE id = :id AND estabelecimento_id = :estabelecimento'
        );

        $atualizarTurno->execute([
            'colaborador' => $requerenteColaboradorId,
            'gerente' => $gerente['id'],
            'id' => $alvoTurnoId,
            'estabelecimento' => $estabelecimentoId,
        ]);

        $atualizarTurno->execute([
            'colaborador' => $alvoColaboradorId,
            'gerente' => $gerente['id'],
            'id' => $requerenteTurnoId,
            'estabelecimento' => $estabelecimentoId,
        ]);

        $pdo->prepare(
            "UPDATE turno_troca_pedidos
             SET estado = 'aprovado',
                 decisao_nota = :nota,
                 decidido_em = UTC_TIMESTAMP(),
                 decidido_por_gerente_id = :gerente
             WHERE id = :id AND estabelecimento_id = :estabelecimento"
        )->execute([
            'nota' => $nota ?: null,
            'gerente' => $gerente['id'],
            'id' => $pedidoId,
            'estabelecimento' => $estabelecimentoId,
        ]);

        criar_notificacao_colaborador($pdo, $estabelecimentoId, $requerenteColaboradorId, 'troca_aprovada',
            'Troca aprovada', 'A troca foi aprovada. O teu novo turno é ' .
            intervalo_turno_notificacao((string)$alvoTurno['inicio_em'], (string)$alvoTurno['fim_em']) . '.',
            $alvoTurnoId);
        criar_notificacao_colaborador($pdo, $estabelecimentoId, $alvoColaboradorId, 'troca_aprovada',
            'Troca aprovada', 'A troca foi aprovada. O teu novo turno é ' .
            intervalo_turno_notificacao((string)$requerenteTurno['inicio_em'], (string)$requerenteTurno['fim_em']) . '.',
            $requerenteTurnoId);

        registo_auditoria(
            $pdo,
            'gerente',
            $estabelecimentoId,
            $gerente['id'],
            null,
            'turno_troca_aprovada',
            'turno_troca_pedido',
            $pedidoId,
            ['revisao_avisos' => $revisaoAvisos]
        );

        $pdo->commit();
        painel_aviso('success', 'Troca aprovada e turnos atribuídos.');
        header('Location: trocas.php');
        exit;
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('[SaborGest swaps] ' . $excecao->getMessage());

        $erro = $excecao instanceof InvalidArgumentException
            ? $excecao->getMessage()
            : 'Não foi possível decidir o pedido.';
    }
}

// Prepara a lista de pedidos para o estado selecionado.
$estado = (string) ($_GET['estado'] ?? 'pendente');

if (!in_array($estado, ['pendente', 'aprovado', 'rejeitado', 'cancelado', 'all'], true)) {
    $estado = 'pendente';
}

$sql = "
    SELECT
        r.*,
        CONCAT(requester.primeiro_nome, ' ', requester.ultimo_nome) AS requerente_nome,
        CONCAT(target.primeiro_nome, ' ', target.ultimo_nome) AS alvo_nome,
        requerente_turno.inicio_em AS requerente_inicio_em,
        alvo_turno.inicio_em AS alvo_inicio_em
    FROM turno_troca_pedidos r
    JOIN colaboradores requester
        ON requester.id = r.requerente_colaborador_id
    JOIN colaboradores target
        ON target.id = r.alvo_colaborador_id
    JOIN turnos requerente_turno
        ON requerente_turno.id = r.requerente_turno_id
    JOIN turnos alvo_turno
        ON alvo_turno.id = r.alvo_turno_id
    WHERE r.estabelecimento_id = :estabelecimento
";

$parametros = ['estabelecimento' => $estabelecimentoId];

if ($estado !== 'all') {
    $sql .= ' AND r.estado = :estado';
    $parametros['estado'] = $estado;
}

$sql .= ' ORDER BY r.pedido_em DESC LIMIT 200';

$instrucaoSql = $pdo->prepare($sql);
$instrucaoSql->execute($parametros);
$pedidos = $instrucaoSql->fetchAll();

painel_estrutura_inicio('Trocas de turnos');
?>

<?php if ($erro): ?>
    <div class="notice error"><?= h($erro) ?></div>
<?php endif; ?>

<section class="panel">
    <form method="get" class="toolbar">
        <div class="field">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <?php
                $statusLabels = [
                    'pendente' => 'Pendentes',
                    'aprovado' => 'Aprovadas',
                    'rejeitado' => 'Recusadas',
                    'cancelado' => 'Canceladas',
                    'all' => 'Todas',
                ];
                ?>
                <?php foreach ($statusLabels as $valor => $etiqueta): ?>
                    <option
                        value="<?= h($valor) ?>"
                        <?= $estado === $valor ? 'selected' : '' ?>
                    >
                        <?= h($etiqueta) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button class="button button-quiet" type="submit">Filtrar</button>
    </form>

    <?php if (!$pedidos): ?>
        <div class="empty">Não existem pedidos neste estado.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Turno a trocar</th>
                        <th>Estado</th>
                        <th>Pedido em</th>
                        <th>Decisão da gerência</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $pedido): ?>
                        <?php
                        $requerenteInicio = (new DateTimeImmutable(
                            $pedido['requerente_inicio_em'],
                            new DateTimeZone('UTC')
                        ))->setTimezone(new DateTimeZone('Europe/Lisbon'));

                        $alvoInicio = (new DateTimeImmutable(
                            $pedido['alvo_inicio_em'],
                            new DateTimeZone('UTC')
                        ))->setTimezone(new DateTimeZone('Europe/Lisbon'));

                        $pedidoEm = (new DateTimeImmutable(
                            $pedido['pedido_em'],
                            new DateTimeZone('UTC')
                        ))->setTimezone(new DateTimeZone('Europe/Lisbon'));

                        $estadoEtiqueta = match ($pedido['estado']) {
                            'pendente' => 'Pendente',
                            'aprovado' => 'Aprovada',
                            'rejeitado' => 'Recusada',
                            'cancelado' => 'Cancelada',
                            default => $pedido['estado'],
                        };
                        ?>
                        <tr>
                            <td>
                                <strong><?= h($pedido['requerente_nome']) ?></strong>
                                <div class="muted small">
                                    quer trocar com <?= h($pedido['alvo_nome']) ?>
                                </div>

                                <?php if ($pedido['pedido_nota']): ?>
                                    <div class="small">
                                        <?= h($pedido['pedido_nota']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div><?= h($requerenteInicio->format('d/m/Y H:i')) ?></div>
                                <div class="muted small">por</div>
                                <div><?= h($alvoInicio->format('d/m/Y H:i')) ?></div>
                            </td>

                            <td>
                                <span class="estado <?= h($pedido['estado']) ?>">
                                    <?= h($estadoEtiqueta) ?>
                                </span>
                            </td>

                            <td><?= h($pedidoEm->format('d/m/Y H:i')) ?></td>

                            <td>
                                <?php if ($pedido['estado'] === 'pendente'): ?>
                                    <form method="post" class="swap-decision-form">
                                        <input
                                            type="hidden"
                                            name="token_csrf"
                                            value="<?= h(painel_csrf_token()) ?>"
                                        >
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $pedido['id'] ?>"
                                        >

                                        <div class="field">
                                            <label>
                                                Nota / justificação (necessária se existirem avisos)
                                            </label>
                                            <input name="decisao_nota" maxlength="500">
                                        </div>

                                        <div class="form-actions">
                                            <button
                                                class="button button-small"
                                                name="acao"
                                                value="aprovar"
                                                data-confirm="Aprovar esta troca e trocar os colaboradores atribuídos aos turnos?"
                                            >
                                                Aprovar
                                            </button>
                                            <button
                                                class="button button-danger button-small"
                                                name="acao"
                                                value="rejeitar"
                                            >
                                                Recusar
                                            </button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <?= h($pedido['decisao_nota'] ?: '-') ?>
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
