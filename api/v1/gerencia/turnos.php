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
    $de = valid_ymd((string) ($_GET['de'] ?? date('Y-m-d')), 'de');
    $ate = valid_ymd((string) ($_GET['ate'] ?? date('Y-m-d', strtotime('+30 days'))), 'ate');
    if ($ate < $de) {
        api_erro(422, 'erro_validacao', 'A data final tem de ser igual ou posterior à inicial.');
    }
    $deUtc = (new DateTimeImmutable($de . ' 00:00:00', new DateTimeZone('Europe/Lisbon')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $ateUtc = (new DateTimeImmutable($ate . ' 00:00:00', new DateTimeZone('Europe/Lisbon')))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $instrucao = $pdo->prepare('SELECT s.id, s.colaborador_id, e.colaborador_codigo, e.primeiro_nome, e.ultimo_nome, s.turno_codigo,
        s.inicio_em, s.fim_em, s.prevista_pausa_inicio_em, s.prevista_pausa_fim_em, s.naoremunerada_pausa_minutos,
        s.epoca_etiqueta, s.legal_revisao_nota, s.estado, s.notas, ar.id AS picagem_id, ar.estado AS picagem_estado,
        ar.entrada_em, ar.saida_em
        FROM turnos s JOIN colaboradores e ON e.id=s.colaborador_id
        LEFT JOIN picagens ar ON ar.turno_id=s.id
        WHERE s.estabelecimento_id=:est AND s.inicio_em<:ate_data AND s.fim_em>=:de_data
        ORDER BY s.inicio_em, e.ultimo_nome, e.primeiro_nome');
    $instrucao->execute(['est' => $estabelecimentoId, 'de_data' => $deUtc, 'ate_data' => $ateUtc]);
    $linhas = $instrucao->fetchAll();
    foreach ($linhas as &$linha) {
        foreach (['id', 'colaborador_id', 'naoremunerada_pausa_minutos'] as $campo) {
            $linha[$campo] = (int) $linha[$campo];
        }
        $linha['picagem_id'] = $linha['picagem_id'] === null ? null : (int) $linha['picagem_id'];
        foreach (['inicio_em', 'fim_em', 'prevista_pausa_inicio_em', 'prevista_pausa_fim_em', 'entrada_em', 'saida_em'] as $campo) {
            if ($linha[$campo] !== null) {
                $linha[$campo] = utc_datahora_ate_iso($linha[$campo]);
            }
        }
    }
    unset($linha);
    $folga = $pdo->prepare("SELECT d.id, d.colaborador_id, e.colaborador_codigo, e.primeiro_nome, e.ultimo_nome, d.data_trabalho, d.dia_codigo, d.epoca_etiqueta, d.notas, d.estado
        FROM folgas_colaboradores d JOIN colaboradores e ON e.id=d.colaborador_id
        WHERE d.estabelecimento_id=:est AND d.data_trabalho>=:de_data AND d.data_trabalho<=:ate_data ORDER BY d.data_trabalho, e.ultimo_nome, e.primeiro_nome");
    $folga->execute(['est' => $estabelecimentoId, 'de_data' => $de, 'ate_data' => $ate]);
    $diaFolgaLinhas = $folga->fetchAll();
    foreach ($diaFolgaLinhas as &$diaFolga) {
        $diaFolga['id'] = (int) $diaFolga['id'];
        $diaFolga['colaborador_id'] = (int) $diaFolga['colaborador_id'];
    }
    unset($diaFolga);
    api_ok(['turnos' => $linhas, 'dias_folga' => $diaFolgaLinhas, 'de' => $de, 'ate' => $ate, 'fusohorario' => 'Europe/Lisbon']);
}

$dados = json_entrada();
$acao = (string)($dados['acao'] ?? '');

if ($acao === 'dia_folga_criar') {
    $colaboradorId = positivo_inteiro($dados['colaborador_id'] ?? null, 'colaborador_id');
    $dataTexto = valid_ymd($dados['data_trabalho'] ?? null, 'data_trabalho');
    $epoca = opcional_texto($dados['epoca_etiqueta'] ?? null, 100);
    $notas = opcional_texto($dados['notas'] ?? null, 500);
    $tz = new DateTimeZone('Europe/Lisbon');
    $diaInicio = new DateTimeImmutable($dataTexto . ' 00:00:00', $tz);
    $diaFim = $diaInicio->modify('+1 day');
    $diaInicioUtc = $diaInicio->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $diaFimUtc = $diaFim->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();
    try {
        $colaborador = bloquear_colaborador_para_planeamento($pdo, $estabelecimentoId, $colaboradorId);
        if (!$colaborador) {
            $pdo->rollBack();
            api_erro(404, 'colaborador_nao_encontrado', 'Colaborador não encontrado ou inativo.');
        }
        $temTurno = $pdo->prepare("SELECT id FROM turnos
            WHERE estabelecimento_id = :est
                AND colaborador_id = :colaborador
                AND estado = 'agendado'
                AND inicio_em < :dia_fim
                AND fim_em > :dia_inicio
            LIMIT 1");
        $temTurno->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'dia_fim' => $diaFimUtc, 'dia_inicio' => $diaInicioUtc]);
        if ($temTurno->fetchColumn()) {
            $pdo->rollBack();
            api_erro(409, 'folga_em_conflito', 'O colaborador já tem um turno nesse dia.');
        }
        $guardar = $pdo->prepare("INSERT INTO folgas_colaboradores (estabelecimento_id, colaborador_id, data_trabalho, dia_codigo, epoca_etiqueta, notas, estado, criado_por_gerente_id)
            VALUES (:est, :colaborador, :data_trabalho, 'F', :season, :notas, 'agendado', :gerente)
            ON DUPLICATE KEY UPDATE
                dia_codigo = 'F',
                epoca_etiqueta = VALUES(epoca_etiqueta),
                notas = VALUES(notas),
                estado = 'agendado',
                criado_por_gerente_id = VALUES(criado_por_gerente_id),
                atualizado_em = CURRENT_TIMESTAMP");
        $guardar->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'data_trabalho' => $dataTexto, 'season' => $epoca, 'notas' => $notas, 'gerente' => $gerenteId]);
        $idInstrucao = $pdo->prepare('SELECT id FROM folgas_colaboradores WHERE estabelecimento_id=:est AND colaborador_id=:colaborador AND data_trabalho=:data_trabalho');
        $idInstrucao->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'data_trabalho' => $dataTexto]);
        $id = (int)$idInstrucao->fetchColumn();
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'dia_folga_criado', 'folga_colaborador', $id,
            ['colaborador_id' => $colaboradorId, 'data_trabalho' => $dataTexto, 'epoca_etiqueta' => $epoca]);
        $pdo->commit();
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $excecao;
    }
    api_ok(['id' => $id, 'mensagem' => 'Folga registada.'], 201);
}

if ($acao === 'dia_folga_cancelar') {
    $id = positivo_inteiro($dados['id'] ?? null, 'id');
    $pdo->beginTransaction();
    try {
        $folgaInstrucao = $pdo->prepare("SELECT id FROM folgas_colaboradores
            WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'
            LIMIT 1 FOR UPDATE");
        $folgaInstrucao->execute(['id' => $id, 'est' => $estabelecimentoId]);
        if (!$folgaInstrucao->fetchColumn()) {
            $pdo->rollBack();
            api_erro(404, 'folga_nao_encontrada', 'Folga não encontrada ou já cancelada.');
        }
        $instrucao = $pdo->prepare("UPDATE folgas_colaboradores SET estado='cancelado' WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'");
        $instrucao->execute(['id' => $id, 'est' => $estabelecimentoId]);
        if ($instrucao->rowCount() !== 1) {
            $pdo->rollBack();
            api_erro(404, 'folga_nao_encontrada', 'Folga não encontrada ou já cancelada.');
        }
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'dia_folga_cancelado', 'folga_colaborador', $id);
        $pdo->commit();
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $excecao;
    }
    api_ok(['mensagem' => 'Folga cancelada.']);
}

if ($acao === 'criar' || $acao === 'atualizar') {
    $id = $acao === 'atualizar' ? positivo_inteiro($dados['id'] ?? null, 'id') : null;
    $colaboradorId = positivo_inteiro($dados['colaborador_id'] ?? null, 'colaborador_id');
    garantir_colaborador_pertence($pdo, $colaboradorId, $estabelecimentoId);
    $turnoCodigo = strtoupper((string) ($dados['turno_codigo'] ?? 'CUSTOM'));
    if (!in_array($turnoCodigo, ['M', 'M2', 'T', 'P', 'CUSTOM'], true)) {
        api_erro(
            422,
            'codigo_turno_invalido',
            'O código deve ser M, M2, T, P ou CUSTOM. As folgas são registadas como dia_folga_criar.'
        );
    }
    $inicio = interpretar_datahora_utc($dados['inicio_em'] ?? null, 'inicio_em');
    $fim = interpretar_datahora_utc($dados['fim_em'] ?? null, 'fim_em');
    if ($fim <= $inicio) {
        api_erro(422, 'intervalo_turno_invalido', 'O fim do turno tem de ser posterior ao início.');
    }
    $elapsedMinutes = (int) floor((strtotime($fim . ' UTC') - strtotime($inicio . ' UTC')) / 60);
    if ($elapsedMinutes > 18 * 60) {
        api_erro(422, 'duracao_turno_invalida', 'O turno não pode exceder 18 horas.');
    }

    $pausaInicioRaw = $dados['prevista_pausa_inicio_em'] ?? null;
    $pausaFimRaw = $dados['prevista_pausa_fim_em'] ?? null;
    $pausaInicio = ($pausaInicioRaw === null || $pausaInicioRaw === '') ? null : interpretar_datahora_utc($pausaInicioRaw, 'prevista_pausa_inicio_em');
    $pausaFim = ($pausaFimRaw === null || $pausaFimRaw === '') ? null : interpretar_datahora_utc($pausaFimRaw, 'prevista_pausa_fim_em');
    if (($pausaInicio === null) !== ($pausaFim === null)) {
        api_erro(422, 'pausa_invalida', 'Indique o início e o fim da pausa ou deixe ambos vazios.');
    }
    $pausaMinutos = 0;
    if ($pausaInicio !== null && $pausaFim !== null) {
        if ($pausaInicio <= $inicio || $pausaFim <= $pausaInicio || $pausaFim >= $fim) {
            api_erro(422, 'pausa_invalida', 'A pausa deve ficar dentro do turno.');
        }
        $pausaMinutos = (int) floor((strtotime($pausaFim . ' UTC') - strtotime($pausaInicio . ' UTC')) / 60);
    }
    $epoca = opcional_texto($dados['epoca_etiqueta'] ?? null, 100);
    $legalRevisaoNota = opcional_texto($dados['legal_revisao_nota'] ?? null, 500);
    $notas = opcional_texto($dados['notas'] ?? null, 500);

    $pdo->beginTransaction();
    $erroTransacao = static function (int $estado, string $codigo, string $mensagem, array $extra = []) use ($pdo): never {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        api_erro($estado, $codigo, $mensagem, $extra);
    };
    try {
        $colaboradorBloqueado = bloquear_colaborador_para_planeamento($pdo, $estabelecimentoId, $colaboradorId);
        if (!$colaboradorBloqueado) {
            $erroTransacao(404, 'colaborador_nao_encontrado', 'Colaborador não encontrado ou inativo.');
        }
        if (miolo_turno_abrange_dia_folga($pdo, $estabelecimentoId, $colaboradorId, $inicio, $fim)) {
            $erroTransacao(409, 'folga_em_conflito', 'O colaborador tem uma folga registada num dos dias abrangidos pelo turno.');
        }
        if ($id !== null) {
            $antigoInstrucao = $pdo->prepare('SELECT * FROM turnos WHERE id=:id AND estabelecimento_id=:est LIMIT 1 FOR UPDATE');
            $antigoInstrucao->execute(['id' => $id, 'est' => $estabelecimentoId]);
            $antigo = $antigoInstrucao->fetch();
            if (!$antigo) {
                $erroTransacao(404, 'turno_nao_encontrado', 'Turno não encontrado.');
            }
            if ($antigo['estado'] !== 'agendado') {
                $erroTransacao(409, 'turno_nao_editavel', 'Só é possível editar turnos agendados.');
            }
            if (tem_picagem($pdo, $id)) {
                $erroTransacao(409, 'picagem_existe', 'Não é possível alterar um turno depois de existir uma picagem.');
            }
        }
        if (turno_tem_sobreposicao($pdo, $estabelecimentoId, $colaboradorId, $inicio, $fim, $id)) {
            $erroTransacao(409, 'turno_sobreposto', 'O colaborador já tem um turno sobreposto nesse período.');
        }

        $avisos = miolo_horario_conformidade_avisos($pdo, $estabelecimentoId, $colaboradorId, $inicio, $fim, $pausaMinutos, $pausaInicio, $pausaFim, $id);
        if ($avisos && $legalRevisaoNota === null) {
            $erroTransacao(
                422,
                'horario_precisa_revisao',
                'O horário precisa de revisão. Registe uma justificação legal/contratual se existir uma exceção aplicável.',
                ['avisos' => $avisos]
            );
        }

    if ($id === null) {
        $instrucao = $pdo->prepare("INSERT INTO turnos (
            estabelecimento_id,
            colaborador_id,
            turno_codigo,
            inicio_em,
            fim_em,
            prevista_pausa_inicio_em,
            prevista_pausa_fim_em,
            naoremunerada_pausa_minutos,
            epoca_etiqueta,
            legal_revisao_nota,
            estado,
            notas,
            criado_por_gerente_id
        ) VALUES (
            :est,
            :colaborador,
            :codigo,
            :starts,
            :ends,
            :pausa_inicio,
            :pausa_fim,
            :pausa_minutos,
            :season,
            :legal_nota,
            'agendado',
            :notas,
            :gerente
        )");
        $instrucao->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'codigo' => $turnoCodigo, 'starts' => $inicio, 'ends' => $fim,
            'pausa_inicio' => $pausaInicio, 'pausa_fim' => $pausaFim, 'pausa_minutos' => $pausaMinutos, 'season' => $epoca, 'legal_nota' => $legalRevisaoNota,
            'notas' => $notas, 'gerente' => $gerenteId]);
        $id = (int) $pdo->lastInsertId();
        $auditoriaAcao = 'turno_criado';
    } else {
        $instrucao = $pdo->prepare("UPDATE turnos SET colaborador_id=:colaborador, turno_codigo=:codigo, inicio_em=:starts, fim_em=:ends,
            prevista_pausa_inicio_em=:pausa_inicio, prevista_pausa_fim_em=:pausa_fim, naoremunerada_pausa_minutos=:pausa_minutos,
            epoca_etiqueta=:season, legal_revisao_nota=:legal_nota, notas=:notas, atualizado_por_gerente_id=:gerente
            WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'");
        $instrucao->execute(['colaborador' => $colaboradorId, 'codigo' => $turnoCodigo, 'starts' => $inicio, 'ends' => $fim,
            'pausa_inicio' => $pausaInicio, 'pausa_fim' => $pausaFim, 'pausa_minutos' => $pausaMinutos, 'season' => $epoca, 'legal_nota' => $legalRevisaoNota,
            'notas' => $notas, 'gerente' => $gerenteId, 'id' => $id, 'est' => $estabelecimentoId]);
        $auditoriaAcao = 'turno_atualizado';
    }

    $intervaloNovo = intervalo_turno_notificacao($inicio, $fim);
    if ($acao === 'criar') {
        criar_notificacao_colaborador($pdo, $estabelecimentoId, $colaboradorId, 'turno_atribuido',
            'Novo turno atribuído', 'Foi-te atribuído um turno para ' . $intervaloNovo . '.', $id);
    } elseif ((int) $antigo['colaborador_id'] !== $colaboradorId) {
        $intervaloAntigo = intervalo_turno_notificacao((string)$antigo['inicio_em'], (string)$antigo['fim_em']);
        criar_notificacao_colaborador($pdo, $estabelecimentoId, (int) $antigo['colaborador_id'], 'turno_retirado',
            'Turno retirado', 'O turno de ' . $intervaloAntigo . ' deixou de estar atribuído a ti.');
        criar_notificacao_colaborador($pdo, $estabelecimentoId, $colaboradorId, 'turno_atribuido',
            'Novo turno atribuído', 'Foi-te atribuído um turno para ' . $intervaloNovo . '.', $id);
    } else {
        criar_notificacao_colaborador($pdo, $estabelecimentoId, $colaboradorId, 'turno_atualizado',
            'Turno atualizado', 'O teu turno foi atualizado para ' . $intervaloNovo . '.', $id);
    }

    registo_auditoria(
        $pdo,
        'gerente',
        $estabelecimentoId,
        $gerenteId,
        null,
        $auditoriaAcao,
        'turno',
        $id,
        [
            'colaborador_id' => $colaboradorId,
            'turno_codigo' => $turnoCodigo,
            'inicio_em' => $inicio,
            'fim_em' => $fim,
            'epoca_etiqueta' => $epoca,
            'revisao_avisos' => $avisos,
        ]
    );
        $pdo->commit();
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $excecao;
    }
    api_ok(['id' => $id, 'mensagem' => $acao === 'criar' ? 'Turno criado.' : 'Turno atualizado.', 'revisao_avisos' => $avisos], $acao === 'criar' ? 201 : 200);
}

if ($acao === 'cancelar') {
    $id = positivo_inteiro($dados['id'] ?? null, 'id');
    $pdo->beginTransaction();
    try {
        $turnoInstrucao = $pdo->prepare("SELECT id, colaborador_id, inicio_em, fim_em FROM turnos
            WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'
            LIMIT 1 FOR UPDATE");
        $turnoInstrucao->execute(['id' => $id, 'est' => $estabelecimentoId]);
        $turno = $turnoInstrucao->fetch();
        if (!$turno) {
            $pdo->rollBack();
            api_erro(404, 'turno_nao_encontrado_ou_cancelado', 'Turno não encontrado ou já cancelado.');
        }
        if (tem_picagem($pdo, $id)) {
            $pdo->rollBack();
            api_erro(409, 'picagem_existe', 'Não é possível cancelar um turno com registos de presença associados.');
        }
        $instrucao = $pdo->prepare("UPDATE turnos SET estado='cancelado', atualizado_por_gerente_id=:gerente WHERE id=:id AND estabelecimento_id=:est AND estado='agendado'");
        $instrucao->execute(['gerente' => $gerenteId, 'id' => $id, 'est' => $estabelecimentoId]);
        if ($instrucao->rowCount() !== 1) {
            $pdo->rollBack();
            api_erro(404, 'turno_nao_encontrado_ou_cancelado', 'Turno não encontrado ou já cancelado.');
        }
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'turno_cancelado', 'turno', $id);
        $intervaloCancelado = intervalo_turno_notificacao((string)$turno['inicio_em'], (string)$turno['fim_em']);
        criar_notificacao_colaborador($pdo, $estabelecimentoId, (int)$turno['colaborador_id'], 'turno_cancelado',
            'Turno cancelado', 'O teu turno de ' . $intervaloCancelado . ' foi cancelado.', $id);
        $pdo->commit();
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $excecao;
    }
    api_ok(['mensagem' => 'Turno cancelado.']);
}
api_erro(422, 'acao_invalida', 'A ação deve ser criar, atualizar, cancelar, dia_folga_criar ou dia_folga_cancelar.');