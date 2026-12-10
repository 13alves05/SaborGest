<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/_arranque.php';
exigir_http_metodo(['GET']);
$reivindicacoes = exigir_colaborador();
$colaboradorId = (int)($reivindicacoes['colaborador_id'] ?? $reivindicacoes['sub'] ?? 0);
$pdo = api_database();
$colaboradorInstrucao = $pdo->prepare('SELECT pode_ver_proprio_horario, estabelecimento_id FROM colaboradores WHERE id = :id AND ativo = 1');
$colaboradorInstrucao->execute(['id' => $colaboradorId]);
$colaborador = $colaboradorInstrucao->fetch();
if (!$colaborador || !(int)$colaborador['pode_ver_proprio_horario']) {
    api_erro(403, 'horario_proibido', 'A consulta do horário não está autorizada para este colaborador.');
}
$tzName = 'Europe/Lisbon';
$mes = (string)($_GET['mes'] ?? (new DateTimeImmutable('now', new DateTimeZone($tzName)))->format('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
    api_erro(422, 'erro_validacao', 'O mês deve ter o formato AAAA-MM.');
}
$tz = new DateTimeZone($tzName);
$inicioLocal = new DateTimeImmutable($mes . '-01 00:00:00', $tz);
$fimLocal = $inicioLocal->modify('+1 month');
$inicio = $inicioLocal->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
$fim = $fimLocal->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
$instrucao = $pdo->prepare("SELECT id, turno_codigo, inicio_em, fim_em, prevista_pausa_inicio_em, prevista_pausa_fim_em, naoremunerada_pausa_minutos, epoca_etiqueta, estado, notas FROM turnos
    WHERE colaborador_id = :colaborador AND estabelecimento_id = :est AND inicio_em < :end AND fim_em > :start
    ORDER BY inicio_em");
$instrucao->execute(['colaborador' => $colaboradorId, 'est' => (int)$colaborador['estabelecimento_id'], 'start' => $inicio, 'end' => $fim]);
$linhas = [];
foreach ($instrucao->fetchAll() as $linha) {
    $linhas[] = [
        'id' => (int)$linha['id'],
        'turno_codigo' => $linha['turno_codigo'],
        'epoca_etiqueta' => $linha['epoca_etiqueta'],
        'inicio_em' => (new DateTimeImmutable($linha['inicio_em'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tzName))->format(DateTimeInterface::ATOM),
        'fim_em' => (new DateTimeImmutable($linha['fim_em'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tzName))->format(DateTimeInterface::ATOM),
        'prevista_pausa_inicio_em' => utc_datahora_ate_iso($linha['prevista_pausa_inicio_em'], $tzName),
        'prevista_pausa_fim_em' => utc_datahora_ate_iso($linha['prevista_pausa_fim_em'], $tzName),
        'naoremunerada_pausa_minutos' => (int)$linha['naoremunerada_pausa_minutos'], 'estado' => $linha['estado'], 'notas' => $linha['notas'],
    ];
}
$folga = $pdo->prepare("SELECT id, data_trabalho, dia_codigo, epoca_etiqueta, notas, estado FROM folgas_colaboradores
    WHERE estabelecimento_id=:est AND colaborador_id=:colaborador AND data_trabalho>=:de_data AND data_trabalho<:ate_data
    ORDER BY data_trabalho");
$folga->execute(['est' => (int)$colaborador['estabelecimento_id'], 'colaborador' => $colaboradorId, 'de_data' => $inicioLocal->format('Y-m-d'), 'ate_data' => $fimLocal->format('Y-m-d')]);
$diasFolga = [];
foreach ($folga->fetchAll() as $diaFolga) {
    $diasFolga[] = [
        'id' => (int)$diaFolga['id'],
        'data_trabalho' => $diaFolga['data_trabalho'],
        'dia_codigo' => $diaFolga['dia_codigo'],
        'epoca_etiqueta' => $diaFolga['epoca_etiqueta'],
        'notas' => $diaFolga['notas'],
        'estado' => $diaFolga['estado'],
    ];
}
api_ok(['mes' => $mes, 'fusohorario' => $tzName, 'turnos' => $linhas, 'dias_folga' => $diasFolga]);