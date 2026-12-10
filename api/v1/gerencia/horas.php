<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';

exigir_http_metodo(['GET']);

$pdo = api_database();
$reivindicacoes = exigir_gerente();
$estabelecimentoId = gerente_estabelecimento($pdo, $reivindicacoes);

$de = valid_ymd((string)($_GET['de'] ?? date('Y-m-01')), 'de');
$ate = valid_ymd((string)($_GET['ate'] ?? date('Y-m-d')), 'ate');

if ($ate < $de) {
    api_erro(422, 'erro_validacao', 'A data final tem de ser igual ou posterior à inicial.');
}

$inicio = (new DateTimeImmutable(
    $de . ' 00:00:00',
    new DateTimeZone('Europe/Lisbon')
))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

$fim = (new DateTimeImmutable(
    $ate . ' 00:00:00',
    new DateTimeZone('Europe/Lisbon')
))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

$sql = "SELECT
            e.id AS colaborador_id,
            e.colaborador_codigo,
            e.primeiro_nome,
            e.ultimo_nome,
            COUNT(
                CASE
                    WHEN ar.estado = 'fechada' AND ar.saida_em IS NOT NULL THEN 1
                END
            ) AS concluidos_turnos,
            COUNT(
                CASE
                    WHEN s.id IS NOT NULL
                        AND (
                            ar.id IS NULL
                            OR ar.estado IN ('aberta', 'em_pausa', 'precisa_revisao')
                            OR ar.saida_em IS NULL
                        )
                    THEN 1
                END
            ) AS pendentes_turnos,
            COALESCE(
                SUM(
                    CASE
                        WHEN ar.estado = 'fechada' AND ar.saida_em IS NOT NULL THEN
                            FLOOR(
                                GREATEST(
                                    0,
                                    TIMESTAMPDIFF(SECOND, ar.entrada_em, ar.saida_em)
                                    - CASE
                                        WHEN est.controla_pausas = 1 THEN COALESCE(
                                            (
                                                SELECT SUM(TIMESTAMPDIFF(SECOND, b.iniciado_em, b.terminado_em))
                                                FROM pausas_picagem b
                                                WHERE b.registo_picagem_id = ar.id
                                                    AND b.terminado_em IS NOT NULL
                                            ),
                                            0
                                        )
                                        ELSE COALESCE(s.naoremunerada_pausa_minutos, 0) * 60
                                    END
                                ) / 60
                            )
                        ELSE 0
                    END
                ),
                0
            ) AS trabalhados_minutos
        FROM colaboradores e
        JOIN estabelecimentos est ON est.id = e.estabelecimento_id
        LEFT JOIN turnos s
            ON s.colaborador_id = e.id
            AND s.estabelecimento_id = :est_turno
            AND s.estado = 'agendado'
            AND s.inicio_em >= :de_data
            AND s.inicio_em < :ate_data
        LEFT JOIN picagens ar
            ON ar.turno_id = s.id
            AND ar.estabelecimento_id = :est_registo
        WHERE e.estabelecimento_id = :est_colaborador
            AND (e.ativo = 1 OR s.id IS NOT NULL)";

$parametros = [
    'est_turno' => $estabelecimentoId,
    'est_registo' => $estabelecimentoId,
    'de_data' => $inicio,
    'ate_data' => $fim,
    'est_colaborador' => $estabelecimentoId,
];

if (isset($_GET['colaborador_id']) && $_GET['colaborador_id'] !== '') {
    $parametros['colaborador'] = positivo_inteiro($_GET['colaborador_id'], 'colaborador_id');
    $sql .= ' AND e.id = :colaborador';
}

$sql .= ' GROUP BY e.id, e.colaborador_codigo, e.primeiro_nome, e.ultimo_nome';
$sql .= ' ORDER BY e.ultimo_nome, e.primeiro_nome';

$instrucao = $pdo->prepare($sql);
$instrucao->execute($parametros);
$linhas = $instrucao->fetchAll();

foreach ($linhas as &$linha) {
    $linha['colaborador_id'] = (int)$linha['colaborador_id'];
    $linha['concluidos_turnos'] = (int)$linha['concluidos_turnos'];
    $linha['pendentes_turnos'] = (int)$linha['pendentes_turnos'];
    $linha['trabalhados_minutos'] = (int)$linha['trabalhados_minutos'];
    $linha['trabalhados_horas'] = number_format($linha['trabalhados_minutos'] / 60, 2, '.', '');
}
unset($linha);

api_ok([
    'de' => $de,
    'ate' => $ate,
    'fusohorario' => 'Europe/Lisbon',
    'hours' => $linhas,
    'nota' => 'Só os registos fechados entram no total de horas confirmadas; pendências devem ser revistas pela gerência.',
]);
