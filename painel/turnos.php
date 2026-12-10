<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/comum/painel.php';
require_once dirname(__DIR__) . '/comum/regras-horario.php';

$gerente = painel_exigir_gerente();
$pdo = db();
$estabelecimentoId = (int)$gerente['estabelecimento_id'];
$erro = null;
$editingId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$emEdicao = null;
$fusohorario = new DateTimeZone('Europe/Lisbon');
$utc = new DateTimeZone('UTC');

if ($editingId !== null) {
    $consulta = $pdo->prepare('SELECT * FROM turnos WHERE id=:id AND estabelecimento_id=:est');
    $consulta->execute(['id' => $editingId, 'est' => $estabelecimentoId]);
    $emEdicao = $consulta->fetch();
    if (!$emEdicao) {
        painel_aviso('error', 'Turno não encontrado.');
        header('Location: turnos.php');
        exit;
    }
}

function miolo_turno_local_entrada(?string $utcValor): string
{
    if (!$utcValor) {
        return '';
    }
    return (new DateTimeImmutable($utcValor, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Europe/Lisbon'))->format('Y-m-d\\TH:i');
}

function miolo_turno_local_hora(?string $utcValor): string
{
    if (!$utcValor) {
        return '';
    }
    return (new DateTimeImmutable($utcValor, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Europe/Lisbon'))->format('H:i');
}

function miolo_validar_data(string $dataTexto): string
{
    try {
        return web_valid_ymd($dataTexto);
    } catch (Throwable) {
        throw new InvalidArgumentException('Indique uma data válida.');
    }
}

function miolo_turno_tem_dia_folga(PDO $pdo, int $estabelecimentoId, int $colaboradorId, DateTimeImmutable $inicioLocal, DateTimeImmutable $fimLocal): bool
{
    $dataTexto = $inicioLocal->setTime(0, 0);
    $ultimoData = $fimLocal->modify('-1 second')->setTime(0, 0);
    while ($dataTexto <= $ultimoData) {
        if (miolo_tem_agendado_dia_folga($pdo, $estabelecimentoId, $colaboradorId, $dataTexto->format('Y-m-d'))) {
            return true;
        }
        $dataTexto = $dataTexto->modify('+1 day');
    }
    return false;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    painel_verificar_csrf();
    $acao = (string)($_POST['acao'] ?? '');
    try {
        if ($acao === 'cancelar_dia_folga') {
            $diaFolgaId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($diaFolgaId === false) {
                throw new InvalidArgumentException('Folga não encontrada.');
            }
            $pdo->beginTransaction();
            $procurar = $pdo->prepare("SELECT id, colaborador_id, data_trabalho FROM folgas_colaboradores
                WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'
                LIMIT 1 FOR UPDATE");
            $procurar->execute(['id' => $diaFolgaId, 'est' => $estabelecimentoId]);
            $diaFolga = $procurar->fetch();
            if (!$diaFolga) {
                throw new InvalidArgumentException('A folga não existe ou já foi cancelada.');
            }
            $pdo->prepare("UPDATE folgas_colaboradores SET estado='cancelado' WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'")
                ->execute(['id' => $diaFolgaId, 'est' => $estabelecimentoId]);
            registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerente['id'], null, 'dia_folga_cancelado', 'folga_colaborador', (int)$diaFolgaId,
                ['colaborador_id' => (int)$diaFolga['colaborador_id'], 'data_trabalho' => $diaFolga['data_trabalho']]);
            $pdo->commit();
            painel_aviso('success', 'Folga cancelada.');
            header('Location: turnos.php');
            exit;
        }

        if (!in_array($acao, ['criar', 'atualizar'], true)) {
            if ($acao === 'cancelar') {
                $id = (int)($_POST['id'] ?? 0);
                $pdo->beginTransaction();
                $turnoInstrucao = $pdo->prepare("SELECT id, colaborador_id, inicio_em, fim_em FROM turnos
                    WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'
                    LIMIT 1 FOR UPDATE");
                $turnoInstrucao->execute(['id' => $id, 'est' => $estabelecimentoId]);
                $turnoCancelado = $turnoInstrucao->fetch();
                if (!$turnoCancelado) {
                    throw new InvalidArgumentException('Turno não encontrado ou já cancelado.');
                }
                if (tem_picagem($pdo, $id)) {
                    throw new InvalidArgumentException('Não é possível cancelar um turno com picagens associadas.');
                }
                $instrucao = $pdo->prepare("UPDATE turnos SET estado='cancelado', atualizado_por_gerente_id=:gerente WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'");
                $instrucao->execute(['gerente' => $gerente['id'], 'id' => $id, 'est' => $estabelecimentoId]);
                if ($instrucao->rowCount() !== 1) {
                    throw new InvalidArgumentException('Turno não encontrado ou já cancelado.');
                }
                registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerente['id'], null, 'turno_cancelado', 'turno', $id);
                $intervaloCancelado = intervalo_turno_notificacao((string)$turnoCancelado['inicio_em'], (string)$turnoCancelado['fim_em']);
                criar_notificacao_colaborador($pdo, $estabelecimentoId, (int)$turnoCancelado['colaborador_id'], 'turno_cancelado',
                    'Turno cancelado', 'O teu turno de ' . $intervaloCancelado . ' foi cancelado.', $id);
                $pdo->commit();
                painel_aviso('success', 'Turno cancelado.');
                header('Location: turnos.php');
                exit;
            }
            throw new InvalidArgumentException('Ação desconhecida.');
        }

        $id = $acao === 'atualizar' ? (int)($_POST['id'] ?? 0) : null;
        if ($acao === 'atualizar' && (!$id || $editingId !== $id)) {
            throw new InvalidArgumentException('Turno a editar inválido.');
        }
        $colaboradorId = (int)($_POST['colaborador_id'] ?? 0);
        if ($colaboradorId < 1) {
            throw new InvalidArgumentException('Selecione um colaborador.');
        }
        $pdo->beginTransaction();
        $colaboradorInstrucao = $pdo->prepare('SELECT id, contratados_semanais_minutos FROM colaboradores WHERE id=:id AND estabelecimento_id=:est AND ativo=1 FOR UPDATE');
        $colaboradorInstrucao->execute(['id' => $colaboradorId, 'est' => $estabelecimentoId]);
        $colaborador = $colaboradorInstrucao->fetch();
        if (!$colaborador) {
            throw new InvalidArgumentException('O colaborador não existe ou está inativo.');
        }

        $turnoCodigo = strtoupper(trim((string)($_POST['turno_codigo'] ?? 'CUSTOM')));
        $epocaEtiqueta = trim((string)($_POST['epoca_etiqueta'] ?? ''));
        $notas = trim((string)($_POST['notas'] ?? ''));
        $legalRevisaoNota = trim((string)($_POST['legal_revisao_nota'] ?? ''));
        if ($epocaEtiqueta !== '' && mb_strlen($epocaEtiqueta) > 100) {
            throw new InvalidArgumentException('A designação da época não pode exceder 100 caracteres.');
        }
        if (mb_strlen($notas) > 500 || mb_strlen($legalRevisaoNota) > 500) {
            throw new InvalidArgumentException('As notas não podem exceder 500 caracteres.');
        }

        // A folga é guardada como dia de calendário, não como um turno fictício com horas.
        if ($turnoCodigo === 'F') {
            if ($acao === 'atualizar') {
                throw new InvalidArgumentException('Para transformar um turno em folga, cancele-o e crie a folga separadamente.');
            }
            $data = miolo_validar_data((string)($_POST['data_folga'] ?? ''));
            $diaInicio = new DateTimeImmutable($data . ' 00:00:00', $fusohorario);
            $diaFim = $diaInicio->modify('+1 day');
            $diaInicioUtc = $diaInicio->setTimezone($utc)->format('Y-m-d H:i:s');
            $diaFimUtc = $diaFim->setTimezone($utc)->format('Y-m-d H:i:s');
            $existingShift = $pdo->prepare(
                "SELECT id
                 FROM turnos
                 WHERE estabelecimento_id = :est
                   AND colaborador_id = :colaborador
                   AND estado = 'agendado'
                   AND inicio_em < :dia_fim
                   AND fim_em > :dia_inicio
                 LIMIT 1"
            );
            $existingShift->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'dia_fim' => $diaFimUtc, 'dia_inicio' => $diaInicioUtc]);
            if ($existingShift->fetchColumn()) {
                throw new InvalidArgumentException('Já existe um turno nesse dia. Cancele ou altere o turno antes de registar a folga.');
            }
            $guardarFolga = $pdo->prepare("INSERT INTO folgas_colaboradores (estabelecimento_id, colaborador_id, data_trabalho, dia_codigo, epoca_etiqueta, notas, estado, criado_por_gerente_id)
                VALUES (:est, :colaborador, :data_trabalho, 'F', :season, :notas, 'agendado', :gerente)
                ON DUPLICATE KEY UPDATE
                dia_codigo = 'F',
                epoca_etiqueta = VALUES(epoca_etiqueta),
                notas = VALUES(notas),
                estado = 'agendado',
                criado_por_gerente_id = VALUES(criado_por_gerente_id),
                atualizado_em = CURRENT_TIMESTAMP");
            $guardarFolga->execute([
                'est' => $estabelecimentoId,
                'colaborador' => $colaboradorId,
                'data_trabalho' => $data,
                'season' => $epocaEtiqueta ?: null,
                'notas' => $notas ?: null,
                'gerente' => $gerente['id'],
            ]);
            $obterId = $pdo->prepare('SELECT id FROM folgas_colaboradores WHERE estabelecimento_id=:est AND colaborador_id=:colaborador AND data_trabalho=:data_trabalho');
            $obterId->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'data_trabalho' => $data]);
            $diaFolgaId = (int)$obterId->fetchColumn();
            registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerente['id'], null, 'dia_folga_criado', 'folga_colaborador', $diaFolgaId,
                ['colaborador_id' => $colaboradorId, 'data_trabalho' => $data, 'epoca_etiqueta' => $epocaEtiqueta ?: null]);
            $pdo->commit();
            painel_aviso('success', 'Folga registada.');
            header('Location: turnos.php');
            exit;
        }

        if (!in_array($turnoCodigo, ['M', 'M2', 'T', 'P', 'CUSTOM'], true)) {
            throw new InvalidArgumentException('Selecione um código de turno válido.');
        }
        $inicioRaw = trim((string)($_POST['inicio_em'] ?? ''));
        $fimRaw = trim((string)($_POST['fim_em'] ?? ''));
        try {
            $inicioLocal = new DateTimeImmutable($inicioRaw, $fusohorario);
            $fimLocal = new DateTimeImmutable($fimRaw, $fusohorario);
            $inicio = local_datahora_ate_utc($inicioRaw);
            $fim = local_datahora_ate_utc($fimRaw);
        } catch (Throwable) {
            throw new InvalidArgumentException('Indique uma data e hora válidas para o início e o fim.');
        }
        if ($fim <= $inicio) {
            throw new InvalidArgumentException('O fim do turno tem de ser posterior ao início.');
        }
        $elapsedMinutes = (int)floor((strtotime($fim . ' UTC') - strtotime($inicio . ' UTC')) / 60);
        if ($elapsedMinutes > 18 * 60) {
            throw new InvalidArgumentException('O turno não pode exceder 18 horas nesta versão.');
        }
        if (miolo_turno_tem_dia_folga($pdo, $estabelecimentoId, $colaboradorId, $inicioLocal, $fimLocal)) {
            throw new InvalidArgumentException('O colaborador tem uma folga registada num dos dias abrangidos por este turno. Cancele a folga ou altere o horário.');
        }

        $pausaInicioHora = trim((string)($_POST['pausa_inicio_hora'] ?? ''));
        $pausaFimHora = trim((string)($_POST['pausa_fim_hora'] ?? ''));
        $pausaInicioUtc = null;
        $pausaFimUtc = null;
        $pausaMinutos = 0;
        if ($pausaInicioHora !== '' || $pausaFimHora !== '') {
            if ($pausaInicioHora === '' || $pausaFimHora === '') {
                throw new InvalidArgumentException('Preencha as duas horas da pausa, ou deixe ambas vazias.');
            }
            $pausaIntervalo = miolo_interpretar_prevista_pausa($inicioRaw, $fimRaw, $pausaInicioHora, $pausaFimHora);
            $pausaInicioUtc = $pausaIntervalo['inicio_em'];
            $pausaFimUtc = $pausaIntervalo['fim_em'];
            $pausaMinutos = (int)$pausaIntervalo['minutes'];
        }
        if ($pausaMinutos > $elapsedMinutes) {
            throw new InvalidArgumentException('A pausa não pode ser maior do que o turno.');
        }

        if ($id !== null) {
            $antigoInstrucao = $pdo->prepare('SELECT * FROM turnos WHERE id=:id AND estabelecimento_id=:est LIMIT 1 FOR UPDATE');
            $antigoInstrucao->execute(['id' => $id, 'est' => $estabelecimentoId]);
            $antigo = $antigoInstrucao->fetch();
            if (!$antigo) {
                throw new InvalidArgumentException('Turno não encontrado.');
            }
            if ($antigo['estado'] !== 'agendado') {
                throw new InvalidArgumentException('Só é possível editar turnos agendados.');
            }
            if (tem_picagem($pdo, $id)) {
                throw new InvalidArgumentException('Este turno já tem picagens e não pode ser alterado.');
            }
        }
        if (turno_tem_sobreposicao($pdo, $estabelecimentoId, $colaboradorId, $inicio, $fim, $id)) {
            throw new InvalidArgumentException(
                'O colaborador já tem um turno sobreposto nesse período.'
            );
        }

        $avisos = miolo_horario_conformidade_avisos($pdo, $estabelecimentoId, $colaboradorId, $inicio, $fim, $pausaMinutos, $pausaInicioUtc, $pausaFimUtc, $id);
        if ($avisos && $legalRevisaoNota === '') {
            throw new InvalidArgumentException(
                "O horário precisa de revisão antes de ser guardado:\n- "
                . implode("\n- ", $avisos)
                . "\n\nSe existir uma regra contratual ou exceção aplicável, "
                . "registe-a em 'Justificação legal/contratual'. A nota não prova, "
                . 'por si só, que o horário é legal.'
            );
        }

        if ($id !== null) {
            $guardar = $pdo->prepare("UPDATE turnos SET colaborador_id=:colaborador, turno_codigo=:codigo, inicio_em=:starts, fim_em=:ends,
                prevista_pausa_inicio_em=:pausa_inicio, prevista_pausa_fim_em=:pausa_fim, naoremunerada_pausa_minutos=:pausa_minutos,
                epoca_etiqueta=:season, legal_revisao_nota=:legal_nota, notas=:notas, atualizado_por_gerente_id=:gerente
                WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'");
            $guardar->execute(['colaborador' => $colaboradorId, 'codigo' => $turnoCodigo, 'starts' => $inicio, 'ends' => $fim,
                'pausa_inicio' => $pausaInicioUtc, 'pausa_fim' => $pausaFimUtc, 'pausa_minutos' => $pausaMinutos,
                'season' => $epocaEtiqueta ?: null, 'legal_nota' => $legalRevisaoNota ?: null, 'notas' => $notas ?: null,
                'gerente' => $gerente['id'], 'id' => $id, 'est' => $estabelecimentoId]);
            registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerente['id'], null, 'turno_atualizado', 'turno', $id,
                [
                    'colaborador_id' => $colaboradorId,
                    'turno_codigo' => $turnoCodigo,
                    'inicio_em' => $inicio,
                    'fim_em' => $fim,
                    'epoca_etiqueta' => $epocaEtiqueta ?: null,
                    'revisao_avisos' => $avisos,
                ]);
            $intervaloNovo = intervalo_turno_notificacao($inicio, $fim);
            if ((int)$antigo['colaborador_id'] !== $colaboradorId) {
                $intervaloAntigo = intervalo_turno_notificacao((string)$antigo['inicio_em'], (string)$antigo['fim_em']);
                criar_notificacao_colaborador($pdo, $estabelecimentoId, (int)$antigo['colaborador_id'], 'turno_retirado',
                    'Turno retirado', 'O turno de ' . $intervaloAntigo . ' deixou de estar atribuído a ti.');
                criar_notificacao_colaborador($pdo, $estabelecimentoId, $colaboradorId, 'turno_atribuido',
                    'Novo turno atribuído', 'Foi-te atribuído um turno para ' . $intervaloNovo . '.', $id);
            } else {
                criar_notificacao_colaborador($pdo, $estabelecimentoId, $colaboradorId, 'turno_atualizado',
                    'Turno atualizado', 'O teu turno foi atualizado para ' . $intervaloNovo . '.', $id);
            }
            painel_aviso('success', 'Turno atualizado.');
        } else {
            $guardar = $pdo->prepare("INSERT INTO turnos (estabelecimento_id, colaborador_id, turno_codigo, inicio_em, fim_em,
                prevista_pausa_inicio_em, prevista_pausa_fim_em, naoremunerada_pausa_minutos, epoca_etiqueta, legal_revisao_nota, estado, notas, criado_por_gerente_id)
                VALUES (:est, :colaborador, :codigo, :starts, :ends, :pausa_inicio, :pausa_fim, :pausa_minutos, :season, :legal_nota, 'agendado', :notas, :gerente)");
            $guardar->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'codigo' => $turnoCodigo, 'starts' => $inicio, 'ends' => $fim,
                'pausa_inicio' => $pausaInicioUtc, 'pausa_fim' => $pausaFimUtc, 'pausa_minutos' => $pausaMinutos,
                'season' => $epocaEtiqueta ?: null, 'legal_nota' => $legalRevisaoNota ?: null, 'notas' => $notas ?: null, 'gerente' => $gerente['id']]);
            $id = (int)$pdo->lastInsertId();
            registo_auditoria(
                $pdo,
                'gerente',
                $estabelecimentoId,
                $gerente['id'],
                null,
                'turno_criado',
                'turno',
                $id,
                [
                    'colaborador_id' => $colaboradorId,
                    'turno_codigo' => $turnoCodigo,
                    'inicio_em' => $inicio,
                    'fim_em' => $fim,
                    'epoca_etiqueta' => $epocaEtiqueta ?: null,
                    'revisao_avisos' => $avisos,
                ]
            );
            $intervaloNovo = intervalo_turno_notificacao($inicio, $fim);
            criar_notificacao_colaborador($pdo, $estabelecimentoId, $colaboradorId, 'turno_atribuido',
                'Novo turno atribuído', 'Foi-te atribuído um turno para ' . $intervaloNovo . '.', $id);
            painel_aviso('success', 'Turno criado.');
        }
        $pdo->commit();
        header('Location: turnos.php');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[SaborGest horários] ' . $e->getMessage());
        $erro = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Não foi possível guardar. Verifique a configuração e os dados do formulário.';
    }
}

$colInstrucao = $pdo->prepare('SELECT id, colaborador_codigo, primeiro_nome, ultimo_nome FROM colaboradores WHERE estabelecimento_id=:est AND ativo=1 ORDER BY ultimo_nome, primeiro_nome');
$colInstrucao->execute(['est' => $estabelecimentoId]);
$colaboradores = $colInstrucao->fetchAll();

$hojeLocal = new DateTimeImmutable('today', $fusohorario);
$deLocal = $hojeLocal->modify('-14 days');
$ateLocal = $hojeLocal->modify('+60 days');
$deUtc = $deLocal->setTimezone($utc)->format('Y-m-d H:i:s');
$ateUtc = $ateLocal->setTimezone($utc)->format('Y-m-d H:i:s');
$turnoInstrucao = $pdo->prepare('SELECT s.*, e.colaborador_codigo, e.primeiro_nome, e.ultimo_nome, ar.id AS picagem_id, ar.estado AS picagem_estado
    FROM turnos s JOIN colaboradores e ON e.id=s.colaborador_id LEFT JOIN picagens ar ON ar.turno_id=s.id
    WHERE s.estabelecimento_id=:est AND s.inicio_em>=:de_data AND s.inicio_em<:ate_data ORDER BY s.inicio_em, e.ultimo_nome, e.primeiro_nome');
$turnoInstrucao->execute(['est' => $estabelecimentoId, 'de_data' => $deUtc, 'ate_data' => $ateUtc]);
$turnos = $turnoInstrucao->fetchAll();
$folgaInstrucao = $pdo->prepare("SELECT d.*, e.colaborador_codigo, e.primeiro_nome, e.ultimo_nome FROM folgas_colaboradores d JOIN colaboradores e ON e.id=d.colaborador_id
    WHERE d.estabelecimento_id=:est AND d.data_trabalho>=:de_data AND d.data_trabalho<=:ate_data ORDER BY d.data_trabalho, e.ultimo_nome, e.primeiro_nome");
$folgaInstrucao->execute(['est' => $estabelecimentoId, 'de_data' => $deLocal->format('Y-m-d'), 'ate_data' => $ateLocal->format('Y-m-d')]);
$diasFolga = $folgaInstrucao->fetchAll();

if ($erro && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $formulario = $_POST;
} elseif ($emEdicao) {
    $formulario = $emEdicao;
    $formulario['inicio_em'] = miolo_turno_local_entrada($emEdicao['inicio_em']);
    $formulario['fim_em'] = miolo_turno_local_entrada($emEdicao['fim_em']);
    $formulario['pausa_inicio_hora'] = miolo_turno_local_hora($emEdicao['prevista_pausa_inicio_em'] ?? null);
    $formulario['pausa_fim_hora'] = miolo_turno_local_hora($emEdicao['prevista_pausa_fim_em'] ?? null);
    $formulario['epoca_etiqueta'] = $emEdicao['epoca_etiqueta'] ?? '';
    $formulario['legal_revisao_nota'] = $emEdicao['legal_revisao_nota'] ?? '';
    $formulario['data_folga'] = $hojeLocal->format('Y-m-d');
} else {
    $formulario = ['id' => '', 'colaborador_id' => '', 'turno_codigo' => 'M', 'turno_data' => $hojeLocal->format('Y-m-d'),
        'data_folga' => $hojeLocal->format('Y-m-d'), 'inicio_em' => $hojeLocal->format('Y-m-d') . 'T07:00',
        'fim_em' => $hojeLocal->format('Y-m-d') . 'T14:00', 'pausa_inicio_hora' => '', 'pausa_fim_hora' => '',
        'epoca_etiqueta' => '', 'legal_revisao_nota' => '', 'naoremunerada_pausa_minutos' => 0, 'notas' => ''];
}

$shiftLabels = ['M' => 'Manhã', 'M2' => 'Manhã 2', 'T' => 'Tarde', 'P' => 'Fabrico', 'CUSTOM' => 'Personalizado'];
$notificacoesInstrucao = $pdo->prepare('SELECT n.id, n.tipo, n.titulo, n.mensagem, n.criado_em, n.lida_em,
    c.primeiro_nome, c.ultimo_nome, c.colaborador_codigo
    FROM notificacoes_colaboradores n
    JOIN colaboradores c ON c.id = n.colaborador_id
    WHERE n.estabelecimento_id = :estabelecimento
    ORDER BY n.criado_em DESC, n.id DESC
    LIMIT 20');
$notificacoesInstrucao->execute(['estabelecimento' => $estabelecimentoId]);
$notificacoesTurno = $notificacoesInstrucao->fetchAll();

painel_estrutura_inicio('Horários e turnos');
?>
<?php if ($erro): ?>
    <div class="notice error"><?= nl2br(h($erro)) ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <h2><?= $emEdicao ? 'Editar turno' : 'Adicionar turno ou folga' ?></h2>
        <?php if ($emEdicao): ?>
            <a class="button button-quiet button-small" href="turnos.php">Cancelar edição</a>
        <?php endif; ?>
    </div>

    <p class="muted small">
        Códigos de referência: M (07:00–14:00; ao domingo 08:00–14:00),
        M2 (09:00–15:00), T (14:00–20:00), P (horário definido para cada serviço)
        e F (folga). Pode ajustar as horas e identificar uma época como “Natal 2026”.
    </p>

    <form method="post" id="formularioTurno">
        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
        <input type="hidden" name="acao" value="<?= $emEdicao ? 'atualizar' : 'criar' ?>">
        <?php if ($emEdicao): ?>
            <input type="hidden" name="id" value="<?= (int)$emEdicao['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field full">
                <label for="colaborador_id">Colaborador</label>
                <select id="colaborador_id" name="colaborador_id" required>
                    <option value="">Selecionar colaborador</option>
                    <?php foreach ($colaboradores as $e): ?>
                        <option
                            value="<?= (int)$e['id'] ?>"
                            <?= (int)($formulario['colaborador_id'] ?? 0) === (int)$e['id'] ? 'selected' : '' ?>
                        >
                            <?= h($e['primeiro_nome'] . ' ' . $e['ultimo_nome'] . ' · ' . $e['colaborador_codigo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="turno_codigo">Tipo de horário</label>
                <select id="turno_codigo" name="turno_codigo" required <?= $emEdicao ? 'disabled' : '' ?>>
                    <option value="M" <?= ($formulario['turno_codigo'] ?? '') === 'M' ? 'selected' : '' ?>>M - Manhã</option>
                    <option value="M2" <?= ($formulario['turno_codigo'] ?? '') === 'M2' ? 'selected' : '' ?>>M2 - Manhã 2</option>
                    <option value="T" <?= ($formulario['turno_codigo'] ?? '') === 'T' ? 'selected' : '' ?>>T - Tarde</option>
                    <option value="P" <?= ($formulario['turno_codigo'] ?? '') === 'P' ? 'selected' : '' ?>>P - Fabrico (horário variável)</option>
                    <option value="CUSTOM" <?= ($formulario['turno_codigo'] ?? '') === 'CUSTOM' ? 'selected' : '' ?>>Personalizado / época especial</option>
                    <?php if (!$emEdicao): ?>
                        <option value="F" <?= ($formulario['turno_codigo'] ?? '') === 'F' ? 'selected' : '' ?>>F - Folga</option>
                    <?php endif; ?>
                </select>
                <?php if ($emEdicao): ?>
                    <input type="hidden" name="turno_codigo" value="<?= h($formulario['turno_codigo']) ?>">
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="epoca_etiqueta">Época / motivo (opcional)</label>
                <input
                    id="epoca_etiqueta"
                    name="epoca_etiqueta"
                    maxlength="100"
                    value="<?= h($formulario['epoca_etiqueta'] ?? '') ?>"
                    placeholder="Ex.: Natal 2026"
                >
            </div>

            <div class="field" id="campoData">
                <label for="turno_data">Data do turno</label>
                <input
                    id="turno_data"
                    name="turno_data"
                    type="date"
                    value="<?= h(substr((string)($formulario['inicio_em'] ?? $hojeLocal->format('Y-m-d')), 0, 10)) ?>"
                >
            </div>

            <div class="field" id="campoFolga">
                <label for="data_folga">Data da folga</label>
                <input
                    id="data_folga"
                    name="data_folga"
                    type="date"
                    value="<?= h($formulario['data_folga'] ?? $hojeLocal->format('Y-m-d')) ?>"
                >
            </div>

            <div id="camposTrabalho" class="field full">
                <div class="form-grid">
                    <div class="field">
                        <label for="inicio_em">Início previsto</label>
                        <input
                            id="inicio_em"
                            name="inicio_em"
                            type="datetime-local"
                            value="<?= h($formulario['inicio_em'] ?? '') ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="fim_em">Fim previsto</label>
                        <input
                            id="fim_em"
                            name="fim_em"
                            type="datetime-local"
                            value="<?= h($formulario['fim_em'] ?? '') ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="pausa_inicio_hora">Início da pausa (hora local)</label>
                        <input
                            id="pausa_inicio_hora"
                            name="pausa_inicio_hora"
                            type="time"
                            value="<?= h($formulario['pausa_inicio_hora'] ?? '') ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="pausa_fim_hora">Fim da pausa (hora local)</label>
                        <input
                            id="pausa_fim_hora"
                            name="pausa_fim_hora"
                            type="time"
                            value="<?= h($formulario['pausa_fim_hora'] ?? '') ?>"
                        >
                    </div>
                </div>

                <p class="muted small">
                    Para turnos com mais de cinco horas, indique a pausa planeada.
                    A validação usa a regra geral; um acordo coletivo pode prever condições específicas.
                </p>
            </div>

            <div class="field full">
                <label for="legal_revisao_nota">
                    Justificação legal/contratual (necessária quando surgem avisos)
                </label>
                <textarea
                    id="legal_revisao_nota"
                    name="legal_revisao_nota"
                    maxlength="500"
                    rows="2"
                    placeholder="Ex.: regime de adaptabilidade acordado; confirmar com a gerência/contabilista."
                ><?= h($formulario['legal_revisao_nota'] ?? '') ?></textarea>
                <p class="muted small">
                    Uma nota permite registar que a situação foi revista;
                    não prova, por si só, que a exceção é legal.
                </p>
            </div>

            <div class="field full">
                <label for="notas">Notas (opcional)</label>
                <input
                    id="notas"
                    name="notas"
                    maxlength="500"
                    value="<?= h($formulario['notas'] ?? '') ?>"
                    placeholder="Tarefa, substituição, observações…"
                >
            </div>
        </div>

        <div class="form-actions">
            <button class="button" type="submit">
                <?= $emEdicao ? 'Guardar alterações' : 'Guardar horário' ?>
            </button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Turnos próximos e recentes</h2>
        <span class="muted small"><?= count($turnos) ?> turnos</span>
    </div>

    <?php if (!$turnos): ?>
        <div class="empty">Ainda não existem turnos neste intervalo.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Colaborador</th>
                        <th>Tipo / época</th>
                        <th>Início</th>
                        <th>Fim</th>
                        <th>Pausa</th>
                        <th>Estado</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($turnos as $s): ?>
                        <tr>
                            <td>
                                <strong><?= h($s['primeiro_nome'] . ' ' . $s['ultimo_nome']) ?></strong>
                                <div class="muted small"><?= h($s['colaborador_codigo']) ?></div>
                            </td>
                            <td>
                                <strong><?= h($shiftLabels[$s['turno_codigo']] ?? $s['turno_codigo']) ?></strong>
                                <?php if ($s['epoca_etiqueta']): ?>
                                    <div class="muted small"><?= h($s['epoca_etiqueta']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= h((new DateTimeImmutable($s['inicio_em'], $utc))->setTimezone($fusohorario)->format('d/m/Y H:i')) ?>
                            </td>
                            <td>
                                <?= h((new DateTimeImmutable($s['fim_em'], $utc))->setTimezone($fusohorario)->format('d/m/Y H:i')) ?>
                            </td>
                            <td>
                                <?php if ($s['prevista_pausa_inicio_em'] && $s['prevista_pausa_fim_em']): ?>
                                    <?= h(
                                        miolo_turno_local_hora($s['prevista_pausa_inicio_em'])
                                        . '–' . miolo_turno_local_hora($s['prevista_pausa_fim_em'])
                                    ) ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="estado <?= h($s['estado']) ?>">
                                    <?= h($s['estado'] === 'agendado' ? 'Agendado' : 'Cancelado') ?>
                                </span>
                                <?php if ($s['legal_revisao_nota']): ?>
                                    <div class="muted small">Com revisão registada</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['estado'] === 'agendado'): ?>
                                    <div class="list-actions">
                                        <a
                                            class="button button-quiet button-small"
                                            href="turnos.php?edit=<?= (int)$s['id'] ?>"
                                        >
                                            Editar
                                        </a>
                                        <?php if (!$s['picagem_id']): ?>
                                            <form
                                                class="inline-form"
                                                method="post"
                                                data-confirm="Cancelar este turno?"
                                            >
                                                <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
                                                <input type="hidden" name="acao" value="cancelar">
                                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                <button class="button button-danger button-small" type="submit">
                                                    Cancelar
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    -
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
        <h2>Folgas registadas</h2>
        <span class="muted small">
            <?= count(array_filter($diasFolga, static fn($d) => $d['estado'] === 'agendado')) ?>
            ativas no intervalo
        </span>
    </div>

    <?php if (!$diasFolga): ?>
        <div class="empty">Ainda não existem folgas registadas neste intervalo.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Colaborador</th>
                        <th>Época</th>
                        <th>Notas</th>
                        <th>Estado</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($diasFolga as $d): ?>
                        <tr>
                            <td><?= h((new DateTimeImmutable($d['data_trabalho']))->format('d/m/Y')) ?></td>
                            <td>
                                <?= h($d['primeiro_nome'] . ' ' . $d['ultimo_nome']) ?>
                                <div class="muted small"><?= h($d['colaborador_codigo']) ?></div>
                            </td>
                            <td><?= h($d['epoca_etiqueta'] ?: '-') ?></td>
                            <td><?= h($d['notas'] ?: '-') ?></td>
                            <td>
                                <span class="estado <?= h($d['estado']) ?>">
                                    <?= h($d['estado'] === 'agendado' ? 'Folga' : 'Cancelada') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($d['estado'] === 'agendado'): ?>
                                    <form
                                        method="post"
                                        class="inline-form"
                                        data-confirm="Cancelar esta folga?"
                                    >
                                        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="cancelar_dia_folga">
                                        <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                        <button class="button button-danger button-small" type="submit">
                                            Cancelar
                                        </button>
                                    </form>
                                <?php else: ?>
                                    -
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
        <h2>Avisos de horário enviados</h2>
        <span class="muted small">Últimos 20</span>
    </div>
    <?php if (!$notificacoesTurno): ?>
        <div class="empty">Ainda não foram enviados avisos de horário.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Colaborador</th><th>Aviso</th><th>Data</th><th>Estado</th></tr></thead>
                <tbody>
                    <?php foreach ($notificacoesTurno as $aviso): ?>
                        <tr>
                            <td>
                                <?= h($aviso['primeiro_nome'] . ' ' . $aviso['ultimo_nome']) ?>
                                <div class="muted small"><?= h($aviso['colaborador_codigo']) ?></div>
                            </td>
                            <td><strong><?= h($aviso['titulo']) ?></strong><div class="muted small"><?= h($aviso['mensagem']) ?></div></td>
                            <td><?= h((new DateTimeImmutable($aviso['criado_em'], new DateTimeZone('UTC')))->setTimezone($fusohorario)->format('d/m/Y H:i')) ?></td>
                            <td><?= $aviso['lida_em'] !== null ? 'Lida' : 'Por ler' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<script src="recursos/formulario-turnos.js" data-editing="<?= $emEdicao ? '1' : '0' ?>" defer></script>
<?php painel_estrutura_fim(); ?>
