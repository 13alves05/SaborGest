<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';
require_once dirname(__DIR__, 3) . '/comum/regras-horario.php';

exigir_http_metodo(['GET', 'POST']);

$pdo = api_database();
$reivindicacoes = exigir_gerente();
$estabelecimentoId = gerente_estabelecimento($pdo, $reivindicacoes);
$gerenteId = (int) $reivindicacoes['sub'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $estado = (string) ($_GET['estado'] ?? 'pendente');
    if (!in_array($estado, ['pendente', 'aprovado', 'rejeitado', 'cancelado', 'all'], true)) {
        api_erro(422, 'erro_validacao', 'Estado de pedido inválido.');
    }

    $sql = "SELECT r.*, CONCAT(req.primeiro_nome, ' ', req.ultimo_nome) AS requerente_nome,
        CONCAT(tar.primeiro_nome, ' ', tar.ultimo_nome) AS alvo_nome,
        rs.inicio_em AS requerente_inicio_em, rs.fim_em AS requerente_fim_em,
        ts.inicio_em AS alvo_inicio_em, ts.fim_em AS alvo_fim_em
        FROM turno_troca_pedidos r
        JOIN colaboradores req ON req.id = r.requerente_colaborador_id
        JOIN colaboradores tar ON tar.id = r.alvo_colaborador_id
        JOIN turnos rs ON rs.id = r.requerente_turno_id
        JOIN turnos ts ON ts.id = r.alvo_turno_id
        WHERE r.estabelecimento_id = :est";
    $parametros = ['est' => $estabelecimentoId];
    if ($estado !== 'all') {
        $sql .= ' AND r.estado = :estado';
        $parametros['estado'] = $estado;
    }
    $sql .= ' ORDER BY r.pedido_em DESC LIMIT 200';

    $instrucao = $pdo->prepare($sql);
    $instrucao->execute($parametros);
    $linhas = $instrucao->fetchAll();
    foreach ($linhas as &$linha) {
        foreach (['requerente_inicio_em', 'requerente_fim_em', 'alvo_inicio_em', 'alvo_fim_em', 'pedido_em', 'decidido_em'] as $campo) {
            if ($linha[$campo] !== null) {
                $linha[$campo] = utc_datahora_ate_iso($linha[$campo]);
            }
        }
    }
    unset($linha);
    api_ok(['pedidos' => $linhas]);
}
$dados = json_entrada();
$acao = (string)($dados['acao'] ?? '');
$id = positivo_inteiro($dados['id'] ?? null, 'id');
if (!in_array($acao, ['aprovar', 'rejeitar'], true)) {
    api_erro(422, 'acao_invalida', 'A ação deve ser aprovar ou rejeitar.');
}
$decisaoNota = opcional_texto($dados['decisao_nota'] ?? null, 500);

$pdo->beginTransaction();
try {
    $pedInstrucao = $pdo->prepare(
        "SELECT * FROM turno_troca_pedidos WHERE id = :id AND estabelecimento_id = :est AND estado = 'pendente' FOR UPDATE"
    );
    $pedInstrucao->execute(['id' => $id, 'est' => $estabelecimentoId]);
    $ped = $pedInstrucao->fetch();
    if (!$ped) {
        $pdo->rollBack();
        api_erro(404, 'troca_nao_pendente', 'Pedido não encontrado ou já decidido.');
    }

    if ($acao === 'rejeitar') {
        $pdo->prepare(
            "UPDATE turno_troca_pedidos
             SET estado = 'rejeitado', decisao_nota = :nota, decidido_em = UTC_TIMESTAMP(), decidido_por_gerente_id = :gerente
             WHERE id = :id AND estabelecimento_id = :est"
        )->execute(['nota' => $decisaoNota, 'gerente' => $gerenteId, 'id' => $id, 'est' => $estabelecimentoId]);
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'turno_troca_rejeitada', 'turno_troca_pedido', $id);
        criar_notificacao_colaborador($pdo, $estabelecimentoId, (int) $ped['requerente_colaborador_id'],
            'troca_rejeitada', 'Pedido de troca recusado', 'O teu pedido de troca foi recusado pela gerência.',
            (int) $ped['requerente_turno_id']);
        criar_notificacao_colaborador($pdo, $estabelecimentoId, (int) $ped['alvo_colaborador_id'],
            'troca_rejeitada', 'Pedido de troca recusado', 'Um pedido de troca que envolvia o teu turno foi recusado pela gerência.',
            (int) $ped['alvo_turno_id']);
        $pdo->commit();
        api_ok(['mensagem' => 'Pedido de troca recusado.']);
    }

    $aId = (int) $ped['requerente_turno_id'];
    $bId = (int) $ped['alvo_turno_id'];
    // Os turnos são bloqueados sempre pela mesma ordem para evitar bloqueios cruzados.
    $ids = [$aId, $bId];
    sort($ids);

    // Mantém a ordem global de bloqueios colaborador -> turno.
    $identificarTurno = $pdo->prepare(
        'SELECT id, colaborador_id FROM turnos WHERE id = :id AND estabelecimento_id = :est'
    );
    $colaboradorPorTurno = [];
    $colaboradoresIds = [];
    foreach ($ids as $turnoId) {
        $identificarTurno->execute(['id' => $turnoId, 'est' => $estabelecimentoId]);
        $identidade = $identificarTurno->fetch();
        if (!$identidade) {
            $pdo->rollBack();
            api_erro(409, 'turno_em_falta', 'Um dos turnos já não existe.');
        }
        $colaboradorPorTurno[$turnoId] = (int) $identidade['colaborador_id'];
        $colaboradoresIds[] = (int) $identidade['colaborador_id'];
    }

    $colaboradoresIds = array_values(array_unique($colaboradoresIds));
    sort($colaboradoresIds);
    $bloquearColaborador = $pdo->prepare(
        'SELECT id, ativo FROM colaboradores
         WHERE id = :id AND estabelecimento_id = :est
         FOR UPDATE'
    );
    foreach ($colaboradoresIds as $colaboradorId) {
        $bloquearColaborador->execute(['id' => $colaboradorId, 'est' => $estabelecimentoId]);
        $colaborador = $bloquearColaborador->fetch();
        if (!$colaborador || !(int) $colaborador['ativo']) {
            $pdo->rollBack();
            api_erro(409, 'colaborador_inativo', 'Um dos colaboradores já não está ativo.');
        }
    }

    $turnos = [];
    $bloqueio = $pdo->prepare('SELECT * FROM turnos WHERE id = :id AND estabelecimento_id = :est FOR UPDATE');
    foreach ($ids as $turnoId) {
        $bloqueio->execute(['id' => $turnoId, 'est' => $estabelecimentoId]);
        $turno = $bloqueio->fetch();
        if (!$turno) {
            $pdo->rollBack();
            api_erro(409, 'turno_em_falta', 'Um dos turnos já não existe.');
        }
        $turnos[$turnoId] = $turno;
    }
    $a = $turnos[$aId];
    $b = $turnos[$bId];
    if (
        (int) $a['colaborador_id'] !== (int) $ped['requerente_colaborador_id']
        || (int) $b['colaborador_id'] !== (int) $ped['alvo_colaborador_id']
        || (int) $a['colaborador_id'] !== ($colaboradorPorTurno[$aId] ?? 0)
        || (int) $b['colaborador_id'] !== ($colaboradorPorTurno[$bId] ?? 0)
        || $a['estado'] !== 'agendado'
        || $b['estado'] !== 'agendado'
    ) {
        $pdo->rollBack();
        api_erro(409, 'turno_alterado', 'Os turnos foram alterados desde o pedido. Rejeite este pedido e crie outro.');
    }
    $agoraUtc = gmdate('Y-m-d H:i:s');
    if ($a['inicio_em'] <= $agoraUtc || $b['inicio_em'] <= $agoraUtc) {
        $pdo->rollBack();
        api_erro(409, 'turno_ja_nao_futuro', 'Um dos turnos já começou. O pedido já não pode ser aprovado.');
    }
    if (tem_picagem($pdo, $aId) || tem_picagem($pdo, $bId)) {
        $pdo->rollBack();
        api_erro(409, 'picagem_existe', 'Não é possível aprovar uma troca depois de existirem picagens.');
    }

    $employeeA = (int) $ped['requerente_colaborador_id'];
    $employeeB = (int) $ped['alvo_colaborador_id'];
    if (
        turno_tem_sobreposicao_excluindo($pdo, $estabelecimentoId, $employeeA, $b['inicio_em'], $b['fim_em'], [$aId, $bId])
        || turno_tem_sobreposicao_excluindo($pdo, $estabelecimentoId, $employeeB, $a['inicio_em'], $a['fim_em'], [$aId, $bId])
    ) {
        $pdo->rollBack();
        api_erro(409, 'turno_sobreposto', 'A troca criaria uma sobreposição com outro turno.');
    }
    if (miolo_turno_abrange_dia_folga($pdo, $estabelecimentoId, $employeeA, $b['inicio_em'], $b['fim_em'])
        || miolo_turno_abrange_dia_folga($pdo, $estabelecimentoId, $employeeB, $a['inicio_em'], $a['fim_em'])) {
        $pdo->rollBack();
        api_erro(409, 'folga_em_conflito', 'A troca atribuiria um turno a um colaborador que tem folga registada nesse dia.');
    }
    $warningsA = miolo_horario_conformidade_avisos(
        $pdo, $estabelecimentoId, $employeeA, $b['inicio_em'], $b['fim_em'],
        (int) $b['naoremunerada_pausa_minutos'], $b['prevista_pausa_inicio_em'], $b['prevista_pausa_fim_em'], $aId
    );
    $warningsB = miolo_horario_conformidade_avisos(
        $pdo, $estabelecimentoId, $employeeB, $a['inicio_em'], $a['fim_em'],
        (int) $a['naoremunerada_pausa_minutos'], $a['prevista_pausa_inicio_em'], $a['prevista_pausa_fim_em'], $bId
    );
    $revisaoAvisos = ['requerente' => $warningsA, 'target' => $warningsB];
    if (($warningsA || $warningsB) && trim((string)$decisaoNota) === '') {
        $pdo->rollBack();
        api_erro(
            422,
            'horario_precisa_revisao',
            'A troca precisa de revisão. Indique uma justificação na nota da decisão '
                . 'se existir uma exceção legal/contratual aplicável.',
            ['avisos' => $revisaoAvisos]
        );
    }
    $upd = $pdo->prepare(
        'UPDATE turnos SET colaborador_id = :colaborador, atualizado_por_gerente_id = :gerente
         WHERE id = :id AND estabelecimento_id = :est'
    );
    $upd->execute(['colaborador' => $employeeA, 'gerente' => $gerenteId, 'id' => $bId, 'est' => $estabelecimentoId]);
    $upd->execute(['colaborador' => $employeeB, 'gerente' => $gerenteId, 'id' => $aId, 'est' => $estabelecimentoId]);
    $pdo->prepare(
        "UPDATE turno_troca_pedidos
         SET estado = 'aprovado', decisao_nota = :nota, decidido_em = UTC_TIMESTAMP(), decidido_por_gerente_id = :gerente
         WHERE id = :id AND estabelecimento_id = :est"
    )->execute(['nota' => $decisaoNota, 'gerente' => $gerenteId, 'id' => $id, 'est' => $estabelecimentoId]);
    criar_notificacao_colaborador($pdo, $estabelecimentoId, $employeeA, 'troca_aprovada',
        'Troca aprovada', 'A troca foi aprovada. O teu novo turno é ' .
        intervalo_turno_notificacao((string)$b['inicio_em'], (string)$b['fim_em']) . '.', $bId);
    criar_notificacao_colaborador($pdo, $estabelecimentoId, $employeeB, 'troca_aprovada',
        'Troca aprovada', 'A troca foi aprovada. O teu novo turno é ' .
        intervalo_turno_notificacao((string)$a['inicio_em'], (string)$a['fim_em']) . '.', $aId);

    registo_auditoria(
        $pdo,
        'gerente',
        $estabelecimentoId,
        $gerenteId,
        null,
        'turno_troca_aprovada',
        'turno_troca_pedido',
        $id,
        ['requerente_turno_id' => $aId, 'alvo_turno_id' => $bId, 'revisao_avisos' => $revisaoAvisos]
    );
    $pdo->commit();
    api_ok([
        'mensagem' => 'Troca aprovada; os dois turnos foram atribuídos aos novos colaboradores.',
        'revisao_avisos' => $revisaoAvisos,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}