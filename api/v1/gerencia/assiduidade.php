<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';

exigir_http_metodo(['GET', 'POST']);

$pdo = api_database();
$reivindicacoes = exigir_gerente();
$estabelecimentoId = gerente_estabelecimento($pdo, $reivindicacoes);
$gerenteId = (int) $reivindicacoes['sub'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $de = valid_ymd((string) ($_GET['de'] ?? date('Y-m-d', strtotime('-7 days'))), 'de');
    $ate = valid_ymd((string) ($_GET['ate'] ?? date('Y-m-d')), 'ate');
    if ($ate < $de) {
        api_erro(422, 'erro_validacao', 'A data final tem de ser igual ou posterior à inicial.');
    }
    $deUtc = (new DateTimeImmutable(
        $de . ' 00:00:00',
        new DateTimeZone('Europe/Lisbon')
    ))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $ateUtc = (new DateTimeImmutable(
        $ate . ' 00:00:00',
        new DateTimeZone('Europe/Lisbon')
    ))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $parametros = ['est' => $estabelecimentoId, 'de' => $deUtc, 'ate' => $ateUtc];
    $sql = "SELECT ar.id, ar.turno_id, ar.entrada_em, ar.saida_em, ar.estado, ar.tipo_registo, ar.precisa_revisao, ar.revisao_nota,
        e.id AS colaborador_id, e.colaborador_codigo, e.primeiro_nome, e.ultimo_nome, s.inicio_em, s.fim_em
        FROM picagens ar JOIN turnos s ON s.id=ar.turno_id
        JOIN colaboradores e ON e.id=s.colaborador_id
        WHERE ar.estabelecimento_id=:est AND ar.entrada_em >= :de AND ar.entrada_em < :ate";
    if (isset($_GET['colaborador_id']) && $_GET['colaborador_id'] !== '') {
        $parametros['colaborador'] = positivo_inteiro($_GET['colaborador_id'], 'colaborador_id');
        $sql .= ' AND e.id=:colaborador';
    }
    if (isset($_GET['estado']) && $_GET['estado'] !== '') {
        $estado = $_GET['estado'];
        if (!is_string($estado)
            || !in_array($estado, ['aberta', 'em_pausa', 'fechada', 'precisa_revisao', 'anulada'], true)) {
            api_erro(422, 'estado_invalido', 'O estado indicado não é válido.');
        }
        $parametros['estado'] = $estado;
        $sql .= ' AND ar.estado = :estado';
    }
    $sql .= ' ORDER BY ar.entrada_em DESC LIMIT 500';
    $instrucao = $pdo->prepare($sql);
    $instrucao->execute($parametros);
    $linhas = $instrucao->fetchAll();
    foreach ($linhas as &$r) {
        foreach (['id', 'turno_id', 'colaborador_id'] as $f) {
            $r[$f] = (int) $r[$f];
        }
        foreach (['entrada_em', 'saida_em', 'inicio_em', 'fim_em'] as $campo) {
            if ($r[$campo] !== null) {
                $r[$campo] = (new DateTimeImmutable($r[$campo], new DateTimeZone('UTC')))
                    ->setTimezone(new DateTimeZone('Europe/Lisbon'))
                    ->format(DateTimeInterface::ATOM);
            }
        }
        $r['precisa_revisao'] = (bool) $r['precisa_revisao'];
    }
    unset($r);
    api_ok(['picagem' => $linhas, 'de' => $de, 'ate' => $ate]);
}

$dados = json_entrada();
$acao = (string)($dados['acao'] ?? '');
if ($acao === 'registar_saida_em_falta') {
    $picagemId = positivo_inteiro($dados['picagem_id'] ?? null, 'picagem_id');
    $motivo = obrigatorio_texto($dados['motivo'] ?? null, 'motivo', 500);
    $saidaEm = interpretar_datahora_utc($dados['saida_em'] ?? null, 'saida_em');
    try {
        registar_saida_picagem_pendente($pdo, $estabelecimentoId, $gerenteId, $picagemId, $saidaEm, $motivo);
    } catch (DomainRuleException $e) {
        api_erro($e->httpEstado, $e->erroCodigo, $e->getMessage());
    }
    api_ok(['mensagem' => 'Saída em falta registada. A picagem continua pendente até aprovação.']);
}
if ($acao === 'criar_em_falta') {
    $turnoId = positivo_inteiro($dados['turno_id'] ?? null, 'turno_id');
    $motivo = obrigatorio_texto($dados['motivo'] ?? null, 'motivo', 500);
    $picagemEntrada = interpretar_datahora_utc($dados['entrada_em'] ?? null, 'entrada_em');
    $picagemSaida = null;
    if (isset($dados['saida_em']) && $dados['saida_em'] !== '') {
        $picagemSaida = interpretar_datahora_utc($dados['saida_em'], 'saida_em');
    }
    // Margem de cinco minutos, igual à interface Web, para tolerar pequenos desvios de relógio.
    $futuroLimiteUtc = gmdate('Y-m-d H:i:s', time() + 300);
    if ($picagemEntrada > $futuroLimiteUtc) {
        api_erro(422, 'entrada_invalida', 'A entrada não pode estar mais de cinco minutos no futuro.');
    }
    if ($picagemSaida !== null) {
        if ($picagemSaida < $picagemEntrada) {
            api_erro(422, 'intervalo_horas_invalido', 'A saída não pode ser anterior à entrada.');
        }
        if ($picagemSaida > $futuroLimiteUtc) {
            api_erro(422, 'saida_invalida', 'A saída não pode estar mais de cinco minutos no futuro.');
        }
        if (strtotime($picagemSaida . ' UTC') - strtotime($picagemEntrada . ' UTC') > MAX_ATTENDANCE_SECONDS) {
            api_erro(422, 'duracao_invalida', 'O registo não pode exceder 18 horas.');
        }
    }
    $preTurno = $pdo->prepare('SELECT colaborador_id FROM turnos WHERE id=:id AND estabelecimento_id=:est');
    $preTurno->execute(['id' => $turnoId, 'est' => $estabelecimentoId]);
    $colaboradorId = (int) $preTurno->fetchColumn();
    if ($colaboradorId <= 0) {
        api_erro(404, 'turno_nao_encontrado', 'Turno não encontrado.');
    }
    $pdo->beginTransaction();
    try {
        $colaboradorLock = $pdo->prepare('SELECT id FROM colaboradores
            WHERE id=:colaborador AND estabelecimento_id=:est AND ativo=1
            LIMIT 1 FOR UPDATE');
        $colaboradorLock->execute(['colaborador' => $colaboradorId, 'est' => $estabelecimentoId]);
        if (!$colaboradorLock->fetchColumn()) {
            $pdo->rollBack();
            api_erro(409, 'colaborador_indisponivel', 'O colaborador já não está ativo neste estabelecimento.');
        }
        $turnoInstrucao = $pdo->prepare("SELECT s.id, s.colaborador_id FROM turnos s
            WHERE s.id=:id AND s.estabelecimento_id=:est AND s.estado='agendado'
              AND s.inicio_em<=UTC_TIMESTAMP()
              AND NOT EXISTS (SELECT 1 FROM picagens ar WHERE ar.turno_id=s.id)
            FOR UPDATE");
        $turnoInstrucao->execute(['id' => $turnoId, 'est' => $estabelecimentoId]);
        $turno = $turnoInstrucao->fetch();
        if (!$turno) {
            $pdo->rollBack();
            api_erro(409, 'turno_nao_em_falta', 'O turno não existe, ainda não começou, foi cancelado ou já tem picagem.');
        }
        if ((int) $turno['colaborador_id'] !== $colaboradorId) {
            $pdo->rollBack();
            api_erro(409, 'turno_alterado', 'O colaborador atribuído ao turno foi alterado. Atualize a lista e tente novamente.');
        }
        $abertaPicagem = $pdo->prepare("SELECT ar.id FROM picagens ar JOIN turnos ws ON ws.id=ar.turno_id
            WHERE ws.colaborador_id=:colaborador AND ar.estabelecimento_id=:est AND " . SQL_ATTENDANCE_BLOCKING . " LIMIT 1 FOR UPDATE");
        $abertaPicagem->execute(['colaborador' => (int) $turno['colaborador_id'], 'est' => $estabelecimentoId]);
        if ($abertaPicagem->fetchColumn()) {
            $pdo->rollBack();
            api_erro(409, 'picagem_ja_aberta', 'O colaborador já tem um registo de trabalho em aberto.');
        }
        $estado = $picagemSaida !== null ? 'fechada' : 'precisa_revisao';
        $precisaRevisao = $picagemSaida === null ? 1 : 0;
        $ins = $pdo->prepare("INSERT INTO picagens
            (estabelecimento_id,turno_id,entrada_em,saida_em,estado,tipo_registo,origem_entrada,origem_saida,precisa_revisao,revisao_nota,fechado_por_gerente_id)
            VALUES (:est,:turno,:entrada,:saida,:estado,'manual','gerente',:saida_origem,:precisa_revisao,:revisao_nota,:fechado_por)");
        $ins->execute([
            'est' => $estabelecimentoId, 'turno' => $turnoId, 'entrada' => $picagemEntrada,
            'saida' => $picagemSaida, 'estado' => $estado,
            'saida_origem' => $picagemSaida !== null ? 'gerente' : null,
            'precisa_revisao' => $precisaRevisao, 'revisao_nota' => $picagemSaida === null ? $motivo : null,
            'fechado_por' => $picagemSaida !== null ? $gerenteId : null,
        ]);
        $picagemId = (int) $pdo->lastInsertId();
        registo_auditoria(
            $pdo,
            'gerente',
            $estabelecimentoId,
            $gerenteId,
            null,
            'em_falta_picagem_criado',
            'picagem',
            $picagemId,
            ['turno_id' => $turnoId, 'motivo' => $motivo, 'tem_picagem_saida' => $picagemSaida !== null]
        );
        $pdo->commit();
        api_ok(['id' => $picagemId, 'mensagem' => $picagemSaida !== null
            ? 'Picagem em falta registada e fechada.'
            : 'Entrada registada; falta validar a saída.'], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
if ($acao === 'aprovar_revisao') {
    $revisaoId = positivo_inteiro($dados['picagem_id'] ?? null, 'picagem_id');
    $motivo = obrigatorio_texto($dados['motivo'] ?? null, 'motivo', 500);
    try {
        aprovar_picagem_revisao($pdo, $estabelecimentoId, $gerenteId, $revisaoId, $motivo);
    } catch (DomainRuleException $e) {
        api_erro($e->httpEstado, $e->erroCodigo, $e->getMessage());
    }
    api_ok(['mensagem' => 'Picagem aprovada. A decisão ficou registada na auditoria.']);
}
api_erro(422, 'acao_invalida', 'A ação deve ser criar_em_falta, registar_saida_em_falta ou aprovar_revisao.');