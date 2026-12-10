<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';

exigir_http_metodo(['GET', 'POST']);

$reivindicacoes = exigir_colaborador();
$colaboradorId = (int)($reivindicacoes['colaborador_id'] ?? $reivindicacoes['sub'] ?? 0);
$estabelecimentoId = selecionado_estabelecimento_id($reivindicacoes);
$pdo = api_database();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (($_GET['opcoes'] ?? '') === '1') {
        $permissao = $pdo->prepare('SELECT ativo, aceita_trocas_turno
            FROM colaboradores
            WHERE id = :colaborador AND estabelecimento_id = :est
            LIMIT 1');
        $permissao->execute([
            'colaborador' => $colaboradorId,
            'est' => $estabelecimentoId,
        ]);
        $colaboradorAtual = $permissao->fetch();

        if (!$colaboradorAtual || !(int)$colaboradorAtual['ativo']) {
            api_erro(403, 'colaborador_inativo', 'A sessão já não está autorizada.');
        }

        $inicioJanela = gmdate('Y-m-d H:i:s');
        $fimJanela = gmdate('Y-m-d H:i:s', time() + 60 * 86400);

        $propriosInstrucao = $pdo->prepare("SELECT t.id, t.inicio_em, t.fim_em
            FROM turnos t
            WHERE t.estabelecimento_id = :est
                AND t.colaborador_id = :colaborador
                AND t.estado = 'agendado'
                AND t.inicio_em > :inicio
                AND t.inicio_em < :fim
                AND NOT EXISTS (SELECT 1 FROM picagens p WHERE p.turno_id = t.id)
                AND NOT EXISTS (
                    SELECT 1 FROM turno_troca_pedidos r
                    WHERE r.estado = 'pendente'
                        AND (r.requerente_turno_id = t.id OR r.alvo_turno_id = t.id)
                )
            ORDER BY t.inicio_em
            LIMIT 100");
        $propriosInstrucao->execute([
            'est' => $estabelecimentoId,
            'colaborador' => $colaboradorId,
            'inicio' => $inicioJanela,
            'fim' => $fimJanela,
        ]);

        $disponiveisInstrucao = $pdo->prepare("SELECT t.id, t.inicio_em, t.fim_em
            FROM turnos t
            JOIN colaboradores c ON c.id = t.colaborador_id
                AND c.estabelecimento_id = t.estabelecimento_id
                AND c.ativo = 1
                AND c.aceita_trocas_turno = 1
            WHERE t.estabelecimento_id = :est
                AND t.colaborador_id <> :colaborador
                AND t.estado = 'agendado'
                AND t.inicio_em > :inicio
                AND t.inicio_em < :fim
                AND NOT EXISTS (SELECT 1 FROM picagens p WHERE p.turno_id = t.id)
                AND NOT EXISTS (
                    SELECT 1 FROM turno_troca_pedidos r
                    WHERE r.estado = 'pendente'
                        AND (r.requerente_turno_id = t.id OR r.alvo_turno_id = t.id)
                )
            ORDER BY t.inicio_em
            LIMIT 100");
        $disponiveisInstrucao->execute([
            'est' => $estabelecimentoId,
            'colaborador' => $colaboradorId,
            'inicio' => $inicioJanela,
            'fim' => $fimJanela,
        ]);

        $formatarTurnos = static function (array $turnos): array {
            foreach ($turnos as &$turno) {
                $turno['id'] = (int)$turno['id'];
                $turno['inicio_em'] = utc_datahora_ate_iso($turno['inicio_em']);
                $turno['fim_em'] = utc_datahora_ate_iso($turno['fim_em']);
            }
            unset($turno);
            return $turnos;
        };

        api_ok([
            'turnos_proprios' => $formatarTurnos($propriosInstrucao->fetchAll()),
            'turnos_disponiveis' => $formatarTurnos($disponiveisInstrucao->fetchAll()),
            'aceita_trocas_turno' => (bool)$colaboradorAtual['aceita_trocas_turno'],
        ]);
    }

    $instrucao = $pdo->prepare("SELECT
            r.id,
            r.requerente_turno_id,
            r.alvo_turno_id,
            r.estado,
            r.pedido_nota,
            r.decisao_nota,
            r.pedido_em,
            r.decidido_em,
            req.primeiro_nome AS requerente_primeiro_nome,
            req.ultimo_nome AS requerente_ultimo_nome,
            tar.primeiro_nome AS alvo_primeiro_nome,
            tar.ultimo_nome AS alvo_ultimo_nome,
            rs.inicio_em AS requerente_inicio_em,
            ts.inicio_em AS alvo_inicio_em
        FROM turno_troca_pedidos r
        JOIN colaboradores req ON req.id = r.requerente_colaborador_id
        JOIN colaboradores tar ON tar.id = r.alvo_colaborador_id
        JOIN turnos rs ON rs.id = r.requerente_turno_id
        JOIN turnos ts ON ts.id = r.alvo_turno_id
        WHERE r.estabelecimento_id = :est
            AND (
                r.requerente_colaborador_id = :colaborador_ped
                OR r.alvo_colaborador_id = :colaborador_alvo
            )
        ORDER BY r.pedido_em DESC
        LIMIT 100");

    $instrucao->execute([
        'est' => $estabelecimentoId,
        'colaborador_ped' => $colaboradorId,
        'colaborador_alvo' => $colaboradorId,
    ]);

    $linhas = $instrucao->fetchAll();

    foreach ($linhas as &$linha) {
        foreach (['requerente_inicio_em', 'alvo_inicio_em', 'pedido_em', 'decidido_em'] as $campo) {
            if ($linha[$campo] !== null) {
                $linha[$campo] = utc_datahora_ate_iso($linha[$campo]);
            }
        }
    }
    unset($linha);

    api_ok(['pedidos' => $linhas]);
}

$dados = json_entrada();

if (($dados['acao'] ?? '') === 'definir_disponibilidade') {
    if (!array_key_exists('aceita_trocas_turno', $dados) || !is_bool($dados['aceita_trocas_turno'])) {
        api_erro(422, 'preferencia_invalida', 'Indique se aceita ou não disponibilizar turnos para troca.');
    }

    $pdo->beginTransaction();
    try {
        $bloquear = $pdo->prepare('SELECT ativo, aceita_trocas_turno
            FROM colaboradores
            WHERE id = :colaborador AND estabelecimento_id = :est
            LIMIT 1 FOR UPDATE');
        $bloquear->execute([
            'colaborador' => $colaboradorId,
            'est' => $estabelecimentoId,
        ]);
        $estadoAnterior = $bloquear->fetch();

        if (!$estadoAnterior || !(int)$estadoAnterior['ativo']) {
            $pdo->rollBack();
            api_erro(403, 'colaborador_inativo', 'A sessão já não está autorizada.');
        }

        $novoEstado = $dados['aceita_trocas_turno'] ? 1 : 0;
        $estadoAntigo = (int)$estadoAnterior['aceita_trocas_turno'];
        if ($novoEstado !== $estadoAntigo) {
            $atualizacao = $pdo->prepare('UPDATE colaboradores
                SET aceita_trocas_turno = :aceita
                WHERE id = :colaborador AND estabelecimento_id = :est');
            $atualizacao->execute([
                'aceita' => $novoEstado,
                'colaborador' => $colaboradorId,
                'est' => $estabelecimentoId,
            ]);

            registo_auditoria(
                $pdo,
                'colaborador',
                $estabelecimentoId,
                null,
                $colaboradorId,
                'preferencia_troca_atualizada',
                'colaborador',
                $colaboradorId,
                ['aceita_trocas_turno' => ['antes' => $estadoAntigo, 'depois' => $novoEstado]]
            );
        }

        $pdo->commit();
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $excecao;
    }

    api_ok([
        'aceita_trocas_turno' => $dados['aceita_trocas_turno'],
        'mensagem' => $dados['aceita_trocas_turno']
            ? 'Os teus turnos futuros elegíveis podem ser apresentados para pedidos de troca.'
            : 'Os teus turnos deixaram de estar disponíveis para novos pedidos de troca.',
    ]);
}

if (($dados['acao'] ?? '') !== 'request') {
    api_erro(422, 'acao_invalida', 'A ação deve ser request.');
}

$requerenteTurnoId = positivo_inteiro($dados['requerente_turno_id'] ?? null, 'requerente_turno_id');
$alvoTurnoId = positivo_inteiro($dados['alvo_turno_id'] ?? null, 'alvo_turno_id');

if ($requerenteTurnoId === $alvoTurnoId) {
    api_erro(422, 'mesmo_turno', 'Escolha dois turnos diferentes.');
}

$nota = opcional_texto($dados['pedido_nota'] ?? null, 500);

$pdo->beginTransaction();

try {
    // Descobre primeiro os colaboradores associados aos turnos, sem bloquear linhas.
    // Depois bloqueia sempre colaboradores por ID e só depois turnos por ID,
    // mantendo a ordem usada pela gestão de horários e desativações.
    $shiftIds = [$requerenteTurnoId, $alvoTurnoId];
    sort($shiftIds);

    $identificarTurnos = $pdo->prepare(
        'SELECT id, colaborador_id FROM turnos WHERE id = :id AND estabelecimento_id = :est'
    );
    $colaboradoresIds = [];
    $colaboradorPorTurno = [];
    foreach ($shiftIds as $turnoId) {
        $identificarTurnos->execute(['id' => $turnoId, 'est' => $estabelecimentoId]);
        $identidadeTurno = $identificarTurnos->fetch();
        if (!$identidadeTurno) {
            $pdo->rollBack();
            api_erro(404, 'turno_nao_encontrado', 'Um dos turnos não foi encontrado.');
        }
        $colaboradoresIds[] = (int)$identidadeTurno['colaborador_id'];
        $colaboradorPorTurno[$turnoId] = (int)$identidadeTurno['colaborador_id'];
    }

    $colaboradoresIds = array_values(array_unique($colaboradoresIds));
    sort($colaboradoresIds);
    $bloquearColaborador = $pdo->prepare(
        'SELECT id, ativo, aceita_trocas_turno
         FROM colaboradores
         WHERE id = :id AND estabelecimento_id = :est
         FOR UPDATE'
    );
    $estadosAtivos = [];
    foreach ($colaboradoresIds as $idColaborador) {
        $bloquearColaborador->execute(['id' => $idColaborador, 'est' => $estabelecimentoId]);
        $colaborador = $bloquearColaborador->fetch();
        if (!$colaborador || !(int)$colaborador['ativo']) {
            $pdo->rollBack();
            api_erro(409, 'colaborador_inativo', 'Não é possível pedir uma troca com um colaborador inativo.');
        }
        $estadosAtivos[(int)$colaborador['id']] = [
            'ativo' => true,
            'aceita_trocas_turno' => (bool)$colaborador['aceita_trocas_turno'],
        ];
    }

    $linhas = [];
    $bloqueio = $pdo->prepare(
        'SELECT * FROM turnos WHERE id = :id AND estabelecimento_id = :est FOR UPDATE'
    );
    foreach ($shiftIds as $turnoId) {
        $bloqueio->execute(['id' => $turnoId, 'est' => $estabelecimentoId]);
        $turno = $bloqueio->fetch();
        if (!$turno) {
            $pdo->rollBack();
            api_erro(404, 'turno_nao_encontrado', 'Um dos turnos não foi encontrado.');
        }
        $linhas[$turnoId] = $turno;
    }

    $proprio = $linhas[$requerenteTurnoId];
    $alvo = $linhas[$alvoTurnoId];

    // Confirma que a associação não mudou entre a leitura inicial e os bloqueios.
    if (
        (int)$proprio['colaborador_id'] !== ($colaboradorPorTurno[$requerenteTurnoId] ?? 0)
        || (int)$alvo['colaborador_id'] !== ($colaboradorPorTurno[$alvoTurnoId] ?? 0)
        || !isset($estadosAtivos[(int)$proprio['colaborador_id']])
        || !isset($estadosAtivos[(int)$alvo['colaborador_id']])
    ) {
        $pdo->rollBack();
        api_erro(409, 'turno_alterado', 'Um dos turnos foi alterado. Atualize a lista e tente novamente.');
    }

    if ((int)$proprio['colaborador_id'] !== $colaboradorId) {
        $pdo->rollBack();
        api_erro(403, 'turno_nao_e_teu', 'Só pode pedir a troca de um turno seu.');
    }

    if ((int)$alvo['colaborador_id'] === $colaboradorId) {
        $pdo->rollBack();
        api_erro(422, 'mesmo_colaborador', 'O outro turno tem de pertencer a outro colaborador.');
    }

    if (!($estadosAtivos[(int)$alvo['colaborador_id']]['aceita_trocas_turno'] ?? false)) {
        $pdo->rollBack();
        api_erro(409, 'trocas_nao_aceites', 'O titular do outro turno não está a aceitar pedidos de troca.');
    }

    if (
        $proprio['estado'] !== 'agendado'
        || $alvo['estado'] !== 'agendado'
        || $proprio['inicio_em'] <= gmdate('Y-m-d H:i:s')
        || $alvo['inicio_em'] <= gmdate('Y-m-d H:i:s')
        || tem_picagem($pdo, $requerenteTurnoId)
        || tem_picagem($pdo, $alvoTurnoId)
    ) {
        $pdo->rollBack();
        api_erro(
            409,
            'turno_nao_trocavel',
            'Só pode pedir trocas de turnos futuros, agendados e sem picagens.'
        );
    }

    $duplicate = $pdo->prepare(
        "SELECT id
        FROM turno_troca_pedidos
        WHERE estado = 'pendente'
            AND (
                requerente_turno_id IN (:a, :b)
                OR alvo_turno_id IN (:c, :d)
            )
        LIMIT 1"
    );
    $duplicate->execute([
        'a' => $requerenteTurnoId,
        'b' => $alvoTurnoId,
        'c' => $requerenteTurnoId,
        'd' => $alvoTurnoId,
    ]);

    if ($duplicate->fetchColumn()) {
        $pdo->rollBack();
        api_erro(409, 'troca_ja_pendente', 'Já existe um pedido pendente para um destes turnos.');
    }

    $insercao = $pdo->prepare(
        "INSERT INTO turno_troca_pedidos (
            estabelecimento_id,
            requerente_colaborador_id,
            alvo_colaborador_id,
            requerente_turno_id,
            alvo_turno_id,
            estado,
            pedido_nota
        ) VALUES (
            :est,
            :requerente,
            :target,
            :rs,
            :ts,
            'pendente',
            :nota
        )"
    );
    $insercao->execute([
        'est' => $estabelecimentoId,
        'requerente' => $colaboradorId,
        'target' => (int)$alvo['colaborador_id'],
        'rs' => $requerenteTurnoId,
        'ts' => $alvoTurnoId,
        'nota' => $nota,
    ]);

    $id = (int)$pdo->lastInsertId();

    registo_auditoria(
        $pdo,
        'colaborador',
        $estabelecimentoId,
        null,
        $colaboradorId,
        'turno_troca_pedida',
        'turno_troca_pedido',
        $id
    );

    $pdo->commit();

    api_ok([
        'id' => $id,
        'mensagem' => 'Pedido de troca enviado à gerência.',
    ], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw $e;
}
