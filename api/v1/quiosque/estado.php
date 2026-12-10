<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/_arranque.php';
exigir_http_metodo(['GET']);
$reivindicacoes = exigir_colaborador();
$colaboradorId = (int)($reivindicacoes['colaborador_id'] ?? $reivindicacoes['sub'] ?? 0);
$estabelecimentoId = selecionado_estabelecimento_id($reivindicacoes);
$pdo = api_database();
$aberta = $pdo->prepare("SELECT ar.id, ar.estado, ar.entrada_em, ar.saida_em, s.id AS turno_id,
    s.inicio_em, s.fim_em, e.controla_pausas
    FROM picagens ar JOIN turnos s ON s.id = ar.turno_id
    JOIN estabelecimentos e ON e.id = ar.estabelecimento_id
    WHERE s.colaborador_id = :colaborador AND ar.estabelecimento_id = :est
      AND " . SQL_ATTENDANCE_BLOCKING . " ORDER BY ar.entrada_em DESC LIMIT 1");
$aberta->execute(['colaborador' => $colaboradorId, 'est' => $estabelecimentoId]);
$atual = $aberta->fetch();
if ($atual) {
    $proximoAcao = match ($atual['estado']) {
        'em_pausa' => 'fim_pausa',
        'precisa_revisao' => 'contactar_gerente',
        default => 'saida',
    };
    api_ok(['fusohorario' => 'Europe/Lisbon', 'proximo_acao' => $proximoAcao, 'picagem' => [
        'id' => (int)$atual['id'], 'turno_id' => (int)$atual['turno_id'], 'estado' => $atual['estado'],
        'entrada_em' => utc_datahora_ate_iso($atual['entrada_em']),
        'inicio_em' => utc_datahora_ate_iso($atual['inicio_em']),
        'fim_em' => utc_datahora_ate_iso($atual['fim_em']),
        'controla_pausas' => (bool)$atual['controla_pausas']
    ]]);
}
$agora = gmdate('Y-m-d H:i:s');
$futuroLimite = gmdate('Y-m-d H:i:s', time() + 2 * 3600);
$turno = $pdo->prepare("SELECT s.id, s.inicio_em, s.fim_em, e.controla_pausas FROM turnos s
    JOIN estabelecimentos e ON e.id = s.estabelecimento_id
    LEFT JOIN picagens ar ON ar.turno_id = s.id
    WHERE s.colaborador_id = :colaborador AND s.estabelecimento_id = :est AND s.estado = 'agendado'
      AND s.inicio_em <= :futuro_limite AND s.fim_em > :now AND ar.id IS NULL
    ORDER BY s.inicio_em LIMIT 1");
$turno->execute(['colaborador' => $colaboradorId, 'est' => $estabelecimentoId, 'futuro_limite' => $futuroLimite, 'now' => $agora]);
$proximo = $turno->fetch();
if (!$proximo) {
    api_ok(['fusohorario' => 'Europe/Lisbon', 'proximo_acao' => 'nenhuma', 'mensagem' => 'Não existe um turno elegível para picagem neste momento.', 'picagem' => null]);
}
api_ok(['fusohorario' => 'Europe/Lisbon', 'proximo_acao' => 'entrada', 'picagem' => null, 'proximo_turno' => [
    'id' => (int)$proximo['id'], 'inicio_em' => utc_datahora_ate_iso($proximo['inicio_em']), 'fim_em' => utc_datahora_ate_iso($proximo['fim_em']),
    'controla_pausas' => (bool)$proximo['controla_pausas']
]]);