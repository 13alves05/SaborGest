<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/_arranque.php';
exigir_http_metodo(['POST']);
$reivindicacoes = exigir_colaborador();
$colaboradorId = (int)($reivindicacoes['colaborador_id'] ?? $reivindicacoes['sub'] ?? 0);
$estabelecimentoId = selecionado_estabelecimento_id($reivindicacoes);
$dados = json_entrada();
$acao = (string)($dados['acao'] ?? '');
if (!in_array($acao, ['entrada', 'saida', 'inicio_pausa', 'fim_pausa'], true)) {
    api_erro(422, 'erro_validacao', 'A ação de picagem não é válida.');
}
if ($acao === 'inicio_pausa') {
    api_erro(409, 'inicio_pausa_desativado', 'O início de novas pausas deixou de estar disponível.');
}
$pdo = api_database();
$pdo->beginTransaction();
try {
    // Serializa picagens apenas do mesmo colaborador, sem bloquear o estabelecimento inteiro.
    $colaboradorInstrucao = $pdo->prepare('SELECT id FROM colaboradores
        WHERE id = :colaborador AND estabelecimento_id = :estabelecimento AND ativo = 1
        LIMIT 1 FOR UPDATE');
    $colaboradorInstrucao->execute(['colaborador' => $colaboradorId, 'estabelecimento' => $estabelecimentoId]);
    if (!$colaboradorInstrucao->fetchColumn()) {
        $pdo->rollBack();
        api_erro(403, 'colaborador_indisponivel', 'Colaborador indisponível.');
    }
    $estInstrucao = $pdo->prepare('SELECT controla_pausas FROM estabelecimentos WHERE id = :id AND ativo = 1');
    $estInstrucao->execute(['id' => $estabelecimentoId]);
    $est = $estInstrucao->fetch();
    if (!$est) {
        $pdo->rollBack();
        api_erro(403, 'estabelecimento_proibido', 'Estabelecimento indisponível.');
    }
    $agora = gmdate('Y-m-d H:i:s');
    if ($acao === 'entrada') {
        $futuroLimite = gmdate('Y-m-d H:i:s', time() + 2 * 3600);
        $turnoInstrucao = $pdo->prepare("SELECT s.* FROM turnos s
            LEFT JOIN picagens ar ON ar.turno_id = s.id
            WHERE s.colaborador_id = :colaborador AND s.estabelecimento_id = :est AND s.estado = 'agendado'
              AND s.inicio_em <= :futuro_limite AND s.fim_em > :now AND ar.id IS NULL
            ORDER BY s.inicio_em LIMIT 1 FOR UPDATE");
        $turnoInstrucao->execute(['colaborador' => $colaboradorId, 'est' => $estabelecimentoId, 'futuro_limite' => $futuroLimite, 'now' => $agora]);
        $turno = $turnoInstrucao->fetch();
        if (!$turno) {
            $pdo->rollBack();
            api_erro(409, 'sem_turno_elegivel', 'Não existe um turno atribuído elegível para registar a entrada.');
        }
        $otherOpen = $pdo->prepare("SELECT ar.id FROM picagens ar JOIN turnos s ON s.id = ar.turno_id
            WHERE s.colaborador_id = :colaborador AND ar.estabelecimento_id = :est AND " . SQL_ATTENDANCE_BLOCKING . " LIMIT 1 FOR UPDATE");
        $otherOpen->execute(['colaborador' => $colaboradorId, 'est' => $estabelecimentoId]);
        if ($otherOpen->fetchColumn()) {
            $pdo->rollBack();
            api_erro(409, 'picagem_ja_aberta', 'Já existe um registo de trabalho em aberto.');
        }
        $ins = $pdo->prepare("INSERT INTO picagens (estabelecimento_id, turno_id, entrada_em, estado, origem_entrada)
            VALUES (:est, :turno, :entrada, 'aberta', 'quiosque')");
        $ins->execute(['est' => $estabelecimentoId, 'turno' => (int)$turno['id'], 'entrada' => $agora]);
        $picagemId = (int)$pdo->lastInsertId();
        registo_auditoria($pdo, 'colaborador', $estabelecimentoId, null, $colaboradorId, 'entrada', 'picagem', $picagemId, ['turno_id' => (int)$turno['id']]);
        $pdo->commit();
        api_ok(['acao' => $acao, 'mensagem' => 'Entrada registada com sucesso.', 'registado_em_utc' => utc_datahora_ate_iso_z($agora), 'picagem_id' => $picagemId], 201);
    }

    $picagemInstrucao = $pdo->prepare("SELECT ar.*, s.fim_em AS turno_fim_em
        FROM picagens ar JOIN turnos s ON s.id = ar.turno_id
        WHERE s.colaborador_id = :colaborador AND ar.estabelecimento_id = :est AND ar.estado IN ('aberta','em_pausa')
        ORDER BY ar.entrada_em DESC LIMIT 1 FOR UPDATE");
    $picagemInstrucao->execute(['colaborador' => $colaboradorId, 'est' => $estabelecimentoId]);
    $picagem = $picagemInstrucao->fetch();
    if (!$picagem) {
        $pdo->rollBack();
        api_erro(409, 'sem_picagem_aberta', 'Não existe um registo em aberto para esta ação.');
    }
    $picagemId = (int)$picagem['id'];

    if ($acao === 'saida') {
        if ($picagem['estado'] === 'em_pausa') {
            $pdo->rollBack();
            api_erro(409, 'pausa_ainda_aberta', 'Termine primeiro a pausa antes de registar a saída.');
        }
        $duracaoSegundos = strtotime($agora . ' UTC') - strtotime((string)$picagem['entrada_em'] . ' UTC');
        $tardiaDepoisTurnoSegundos = strtotime($agora . ' UTC') - strtotime((string)$picagem['turno_fim_em'] . ' UTC');
        $reviewReasons = [];
        if ($duracaoSegundos > MAX_ATTENDANCE_SECONDS) {
            $reviewReasons[] = 'A duração do registo ultrapassou 18 horas.';
        }
        if ($tardiaDepoisTurnoSegundos > CLOCK_OUT_TOLERANCE_SECONDS) {
            $reviewReasons[] = 'A saída foi registada mais de duas horas depois do fim do turno.';
        }
        $precisaRevisao = $reviewReasons !== [];
        $revisaoNota = $precisaRevisao ? implode(' ', $reviewReasons) : null;
        $upd = $pdo->prepare("UPDATE picagens
            SET saida_em = :now,
                estado = :estado,
                origem_saida = 'quiosque',
                precisa_revisao = :precisa_revisao,
                revisao_nota = :revisao_nota
            WHERE id = :id AND estado = 'aberta' AND saida_em IS NULL");
        $upd->execute([
            'now' => $agora,
            'estado' => $precisaRevisao ? 'precisa_revisao' : 'fechada',
            'precisa_revisao' => $precisaRevisao ? 1 : 0,
            'revisao_nota' => $revisaoNota,
            'id' => $picagemId,
        ]);
        if ($upd->rowCount() !== 1) {
            $pdo->rollBack();
            api_erro(409, 'picagem_ja_fechada', 'O registo já foi fechado. Atualize o ecrã.');
        }
        registo_auditoria($pdo, 'colaborador', $estabelecimentoId, null, $colaboradorId,
            $precisaRevisao ? 'picagem_saida_precisa_revisao' : 'saida',
            'picagem', $picagemId,
            $precisaRevisao ? ['revisao_nota' => $revisaoNota, 'duracao_segundos' => $duracaoSegundos] : []);
    } else {
        if ($picagem['estado'] !== 'em_pausa') {
            $pdo->rollBack();
            api_erro(409, 'sem_pausa_aberta', 'Não existe uma pausa em aberto.');
        }
        $pausaInstrucao = $pdo->prepare('SELECT id FROM pausas_picagem WHERE registo_picagem_id = :id AND terminado_em IS NULL ORDER BY iniciado_em DESC LIMIT 1 FOR UPDATE');
        $pausaInstrucao->execute(['id' => $picagemId]);
        $pausaId = (int)$pausaInstrucao->fetchColumn();
        if ($pausaId <= 0) {
            $pdo->rollBack();
            api_erro(409, 'dados_pausa_inconsistentes', 'O registo da pausa precisa de ser verificado pela gerência.');
        }
        $pdo->prepare("UPDATE pausas_picagem SET terminado_em = :now, fim_origem = 'quiosque' WHERE id = :id AND terminado_em IS NULL")
            ->execute(['now' => $agora, 'id' => $pausaId]);
        $pdo->prepare("UPDATE picagens SET estado = 'aberta' WHERE id = :id AND estado = 'em_pausa'")->execute(['id' => $picagemId]);
        registo_auditoria($pdo, 'colaborador', $estabelecimentoId, null, $colaboradorId, 'pausa_terminado', 'picagem', $picagemId);
    }
    $pdo->commit();
    api_ok(['acao' => $acao, 'mensagem' => match ($acao) {
        'saida' => $precisaRevisao
            ? 'Saída registada. A picagem ficou pendente de revisão pela gerência.'
            : 'Saída registada com sucesso.',
        'fim_pausa' => 'Pausa legada terminada.',
    }, 'registado_em_utc' => utc_datahora_ate_iso_z($agora), 'picagem_id' => $picagemId,
        'precisa_revisao' => $acao === 'saida' ? $precisaRevisao : false]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}