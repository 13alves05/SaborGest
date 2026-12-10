<?php
declare(strict_types=1);

/**
 * Devolve os horários de referência conhecidos para cada código usado na padaria.
 * São apenas predefinições: a gerência pode ajustar as horas ao dia/época concreta.
 */
function miolo_turno_modelo_predefinidos(string $codigo, string $dados): ?array
{
    $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $dados, new DateTimeZone('Europe/Lisbon'));
    if (!$dia || $dia->format('Y-m-d') !== $dados) {
        throw new InvalidArgumentException('A data indicada não é válida.');
    }

    return match ($codigo) {
        'M' => $dia->format('N') === '7'
            ? ['inicio_em' => '08:00', 'fim_em' => '14:00']
            : ['inicio_em' => '07:00', 'fim_em' => '14:00'],
        'M2' => ['inicio_em' => '09:00', 'fim_em' => '15:00'],
        'T' => ['inicio_em' => '14:00', 'fim_em' => '20:00'],
        'P', 'CUSTOM' => null,
        default => throw new InvalidArgumentException('O código de turno não é válido.'),
    };
}

/** Converte uma pausa inserida como horas locais para dois instantes UTC dentro do turno. */
function miolo_interpretar_prevista_pausa(string $turnoInicioLocal, string $turnoFimLocal, string $pausaInicioHora, string $pausaFimHora): array
{
    $fusohorario = new DateTimeZone('Europe/Lisbon');
    $inicioLocal = new DateTimeImmutable($turnoInicioLocal, $fusohorario);
    $fimLocal = new DateTimeImmutable($turnoFimLocal, $fusohorario);
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $pausaInicioHora)
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $pausaFimHora)) {
        throw new InvalidArgumentException('Indique a hora de início e fim da pausa.');
    }

    $pausaInicio = new DateTimeImmutable($inicioLocal->format('Y-m-d') . ' ' . $pausaInicioHora, $fusohorario);
    if ($pausaInicio <= $inicioLocal) {
        $pausaInicio = $pausaInicio->modify('+1 day');
    }
    $pausaFim = new DateTimeImmutable($pausaInicio->format('Y-m-d') . ' ' . $pausaFimHora, $fusohorario);
    if ($pausaFim <= $pausaInicio) {
        $pausaFim = $pausaFim->modify('+1 day');
    }
    if ($pausaInicio <= $inicioLocal || $pausaFim <= $pausaInicio || $pausaFim >= $fimLocal) {
        throw new InvalidArgumentException('A pausa tem de começar e terminar dentro do turno.');
    }

    $inicioUtc = $pausaInicio->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $fimUtc = $pausaFim->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $minutos = (int)floor((strtotime($fimUtc . ' UTC') - strtotime($inicioUtc . ' UTC')) / 60);
    if ($minutos <= 0) {
        throw new InvalidArgumentException('A duração da pausa não é válida.');
    }
    return ['inicio_em' => $inicioUtc, 'fim_em' => $fimUtc, 'minutes' => $minutos];
}

/**
 * Verifica condições do próprio turno sem consultar a base de dados.
 * As mensagens são avisos preliminares, não uma decisão jurídica.
 */
function miolo_turno_basica_conformidade_avisos(
    string $inicioEmUtc,
    string $fimEmUtc,
    int $pausaMinutos,
    ?string $pausaInicioEmUtc = null,
    ?string $pausaFimEmUtc = null
): array {
    $inicioSegundos = strtotime($inicioEmUtc . ' UTC');
    $fimSegundos = strtotime($fimEmUtc . ' UTC');
    if ($inicioSegundos === false || $fimSegundos === false || $fimSegundos <= $inicioSegundos) {
        return ['O intervalo de início e fim do turno não é válido.'];
    }

    $avisos = [];
    $elapsedMinutes = (int)floor(($fimSegundos - $inicioSegundos) / 60);
    $workingMinutes = max(0, $elapsedMinutes - $pausaMinutos);

    if ($elapsedMinutes > 5 * 60 && ($pausaInicioEmUtc === null || $pausaFimEmUtc === null)) {
        $avisos[] = 'O turno ultrapassa cinco horas e não tem intervalo planeado. Confirme o intervalo aplicável (artigo 213.º).';
    }

    if (($pausaInicioEmUtc === null) !== ($pausaFimEmUtc === null)) {
        $avisos[] = 'A pausa planeada precisa de ter início e fim.';
    } elseif ($pausaInicioEmUtc !== null && $pausaFimEmUtc !== null) {
        $pausaInicioSegundos = strtotime($pausaInicioEmUtc . ' UTC');
        $pausaFimSegundos = strtotime($pausaFimEmUtc . ' UTC');
        if ($pausaInicioSegundos === false || $pausaFimSegundos === false
            || $pausaInicioSegundos <= $inicioSegundos || $pausaFimSegundos <= $pausaInicioSegundos
            || $pausaFimSegundos >= $fimSegundos) {
            $avisos[] = 'A pausa planeada tem de começar e terminar dentro do turno.';
        } else {
            $antesPausa = (int)floor(($pausaInicioSegundos - $inicioSegundos) / 60);
            $depoisPausa = (int)floor(($fimSegundos - $pausaFimSegundos) / 60);
            if ($pausaMinutos < 60 || $pausaMinutos > 120) {
                $avisos[] = 'A pausa prevista está fora do intervalo de uma a duas horas da regra geral. Confirme se existe regime coletivo aplicável (artigo 213.º).';
            }
            $maxContinuous = $elapsedMinutes > 10 * 60 ? 360 : 300;
            if ($antesPausa > $maxContinuous || $depoisPausa > $maxContinuous) {
                $avisos[] = 'O intervalo não evita um período de trabalho consecutivo superior ao limite geral do artigo 213.º.';
            }
        }
    }

    if ($workingMinutes > 8 * 60) {
        $avisos[] = 'O turno prevê mais de oito horas de trabalho efetivo. Confirme o período normal, o eventual trabalho suplementar e os limites aplicáveis (artigos 203.º e 227.º–228.º).';
    }

    // O período noturno predefinido é 22:00–07:00, mas pode variar por IRCT.
    $fusohorario = new DateTimeZone('Europe/Lisbon');
    $inicioLocal = (new DateTimeImmutable('@' . $inicioSegundos))->setTimezone($fusohorario);
    $cursor = $inicioLocal->setTime((int)$inicioLocal->format('G'), 0, 0);
    $fimLocal = (new DateTimeImmutable('@' . $fimSegundos))->setTimezone($fusohorario);
    $nightFound = false;
    for ($i = 0; $i < 36 && $cursor < $fimLocal; $i++) {
        $hora = (int)$cursor->format('G');
        if ($hora >= 22 || $hora < 7) {
            $nightFound = true;
            break;
        }
        $cursor = $cursor->modify('+1 hour');
    }
    if ($nightFound) {
        $avisos[] = 'O turno inclui trabalho noturno. Confirme o período definido pelo instrumento coletivo e os acréscimos aplicáveis (artigos 223.º e 266.º).';
    }

    return array_values(array_unique($avisos));
}

/**
 * Identifica situações que precisam de revisão antes de confirmar um horário.
 * Não substitui a análise do contrato, do instrumento de regulamentação coletiva
 * nem das exceções legais aplicáveis ao estabelecimento.
 */
function miolo_horario_conformidade_avisos(
    PDO $pdo,
    int $estabelecimentoId,
    int $colaboradorId,
    string $inicioEmUtc,
    string $fimEmUtc,
    int $pausaMinutos,
    ?string $pausaInicioEmUtc = null,
    ?string $pausaFimEmUtc = null,
    ?int $excluirTurnoId = null
): array {
    $inicioSegundos = strtotime($inicioEmUtc . ' UTC');
    $fimSegundos = strtotime($fimEmUtc . ' UTC');
    if ($inicioSegundos === false || $fimSegundos === false || $fimSegundos <= $inicioSegundos) {
        return ['O intervalo de início e fim do turno não é válido.'];
    }
    $workingMinutes = max(0, (int)floor(($fimSegundos - $inicioSegundos) / 60) - $pausaMinutos);
    $avisos = miolo_turno_basica_conformidade_avisos(
        $inicioEmUtc,
        $fimEmUtc,
        $pausaMinutos,
        $pausaInicioEmUtc,
        $pausaFimEmUtc
    );

    // Verifico os turnos adjacentes para sinalizar menos de 11 horas de descanso.
    $previousSql = "SELECT id, fim_em FROM turnos WHERE estabelecimento_id=:est AND colaborador_id=:colaborador AND estado='agendado' AND fim_em<=:starts";
    $previousParams = ['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'starts' => $inicioEmUtc];
    if ($excluirTurnoId !== null) {
        $previousSql .= ' AND id<>:excluir_id';
        $previousParams['excluir_id'] = $excluirTurnoId;
    }
    $previousSql .= ' ORDER BY fim_em DESC LIMIT 1';
    $anterior = $pdo->prepare($previousSql);
    $anterior->execute($previousParams);
    $previousEnd = $anterior->fetchColumn(1);
    if (is_string($previousEnd)) {
        $rest = (int)floor(($inicioSegundos - strtotime($previousEnd . ' UTC')) / 60);
        if ($rest >= 0 && $rest < 11 * 60) {
            $avisos[] = 'O descanso entre este turno e o anterior será inferior a 11 horas. Confirme se existe uma exceção legal aplicável (artigo 214.º).';
        }
    }

    $proximoSql = "SELECT id, inicio_em FROM turnos WHERE estabelecimento_id=:est AND colaborador_id=:colaborador AND estado='agendado' AND inicio_em>=:ends";
    $proximoParametros = ['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'ends' => $fimEmUtc];
    if ($excluirTurnoId !== null) {
        $proximoSql .= ' AND id<>:excluir_id';
        $proximoParametros['excluir_id'] = $excluirTurnoId;
    }
    $proximoSql .= ' ORDER BY inicio_em ASC LIMIT 1';
    $proximo = $pdo->prepare($proximoSql);
    $proximo->execute($proximoParametros);
    $proximoInicio = $proximo->fetchColumn(1);
    if (is_string($proximoInicio)) {
        $rest = (int)floor((strtotime($proximoInicio . ' UTC') - $fimSegundos) / 60);
        if ($rest >= 0 && $rest < 11 * 60) {
            $avisos[] = 'O descanso entre este turno e o seguinte será inferior a 11 horas. Confirme se existe uma exceção legal aplicável (artigo 214.º).';
        }
    }

    // A semana é calculada de segunda-feira a domingo no fuso de Lisboa.
    $fusohorario = new DateTimeZone('Europe/Lisbon');
    $localInicio = (new DateTimeImmutable('@' . $inicioSegundos))->setTimezone($fusohorario);
    $semanaInicioLocal = $localInicio->modify('monday this week')->setTime(0, 0, 0);
    $semanaFimLocal = $semanaInicioLocal->modify('+1 week');
    $semanaInicioUtc = $semanaInicioLocal->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $semanaFimUtc = $semanaFimLocal->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $semanaInicioSegundos = strtotime($semanaInicioUtc . ' UTC');
    $semanaFimSegundos = strtotime($semanaFimUtc . ' UTC');

    // Conto apenas a parte de cada turno que cai nesta semana. Isto evita
    // somar horas de outra semana quando um turno atravessa domingo/meia-noite.
    $candidateWeekStart = max($inicioSegundos, $semanaInicioSegundos);
    $candidateWeekEnd = min($fimSegundos, $semanaFimSegundos);
    $semanaisMinutos = max(0, (int)floor(($candidateWeekEnd - $candidateWeekStart) / 60));
    if ($pausaInicioEmUtc !== null && $pausaFimEmUtc !== null && $candidateWeekEnd > $candidateWeekStart) {
        $candidateBreakStart = max(strtotime($pausaInicioEmUtc . ' UTC'), $candidateWeekStart);
        $candidateBreakEnd = min(strtotime($pausaFimEmUtc . ' UTC'), $candidateWeekEnd);
        if ($candidateBreakEnd > $candidateBreakStart) {
            $semanaisMinutos -= (int)floor(($candidateBreakEnd - $candidateBreakStart) / 60);
        }
    }

    $semanais = $pdo->prepare("SELECT id, inicio_em, fim_em, naoremunerada_pausa_minutos,
            prevista_pausa_inicio_em, prevista_pausa_fim_em
        FROM turnos
        WHERE estabelecimento_id=:est AND colaborador_id=:colaborador AND estado='agendado'
          AND inicio_em<:semana_fim AND fim_em>:semana_inicio");
    $semanais->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'semana_fim' => $semanaFimUtc, 'semana_inicio' => $semanaInicioUtc]);
    foreach ($semanais->fetchAll() as $linha) {
        if ($excluirTurnoId !== null && (int)$linha['id'] === $excluirTurnoId) {
            continue;
        }
        $linhaInicioSegundos = strtotime($linha['inicio_em'] . ' UTC');
        $linhaFimSegundos = strtotime($linha['fim_em'] . ' UTC');
        $linhaSemanaInicio = max($linhaInicioSegundos, $semanaInicioSegundos);
        $linhaSemanaFim = min($linhaFimSegundos, $semanaFimSegundos);
        if ($linhaSemanaFim <= $linhaSemanaInicio) {
            continue;
        }
        $linhaMinutos = (int)floor(($linhaSemanaFim - $linhaSemanaInicio) / 60);
        if ($linha['prevista_pausa_inicio_em'] !== null && $linha['prevista_pausa_fim_em'] !== null) {
            $linhaPausaInicio = max(strtotime($linha['prevista_pausa_inicio_em'] . ' UTC'), $linhaSemanaInicio);
            $linhaPausaFim = min(strtotime($linha['prevista_pausa_fim_em'] . ' UTC'), $linhaSemanaFim);
            if ($linhaPausaFim > $linhaPausaInicio) {
                $linhaMinutos -= (int)floor(($linhaPausaFim - $linhaPausaInicio) / 60);
            }
        } else {
            // Compatibilidade com turnos sem hora de pausa guardada: a duração
            // exata da pausa dentro da semana não é conhecida, pelo que sinalizamos
            // apenas o total aproximado usando os minutos não remunerados registados.
            $linhaMinutos -= min($linhaMinutos, (int)$linha['naoremunerada_pausa_minutos']);
        }
        $semanaisMinutos += max(0, $linhaMinutos);
    }
    $contractStmt = $pdo->prepare('SELECT contratados_semanais_minutos FROM colaboradores WHERE id=:colaborador AND estabelecimento_id=:est');
    $contractStmt->execute(['colaborador' => $colaboradorId, 'est' => $estabelecimentoId]);
    $contratados = $contractStmt->fetchColumn();
    $semanaisLimite = ($contratados !== false && $contratados !== null) ? (int)$contratados : 2400;
    if ($semanaisMinutos > $semanaisLimite) {
        $avisos[] = 'O horário ultrapassa as horas semanais de referência registadas (' . number_format($semanaisLimite / 60, 2, ',', '') . ' h). Confirme o contrato, o período de referência e o eventual trabalho suplementar.';
    }

    return array_values(array_unique($avisos));
}

function miolo_tem_agendado_dia_folga(PDO $pdo, int $estabelecimentoId, int $colaboradorId, string $dados): bool
{
    $instrucao = $pdo->prepare("SELECT id FROM folgas_colaboradores WHERE estabelecimento_id=:est AND colaborador_id=:colaborador AND data_trabalho=:data_trabalho AND estado='agendado' LIMIT 1");
    $instrucao->execute(['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'data_trabalho' => $dados]);
    return (bool)$instrucao->fetchColumn();
}

function miolo_turno_abrange_dia_folga(PDO $pdo, int $estabelecimentoId, int $colaboradorId, string $inicioEmUtc, string $fimEmUtc): bool
{
    $fusohorario = new DateTimeZone('Europe/Lisbon');
    $inicio = (new DateTimeImmutable($inicioEmUtc, new DateTimeZone('UTC')))->setTimezone($fusohorario)->setTime(0, 0, 0);
    $fim = (new DateTimeImmutable($fimEmUtc, new DateTimeZone('UTC')))->setTimezone($fusohorario)->modify('-1 second')->setTime(0, 0, 0);
    for ($dados = $inicio; $dados <= $fim; $dados = $dados->modify('+1 day')) {
        if (miolo_tem_agendado_dia_folga($pdo, $estabelecimentoId, $colaboradorId, $dados->format('Y-m-d'))) {
            return true;
        }
    }
    return false;
}