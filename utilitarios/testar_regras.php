<?php
declare(strict_types=1);

// Este utilitário só deve ser executado a partir da linha de comandos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/comum/auxiliares.php';
require_once dirname(__DIR__) . '/comum/regras-horario.php';

$passou = 0;
$falhadas = 0;

function testar(string $nome, bool $condicao, string $detalhe = ''): void
{
    global $passou, $falhadas;
    if ($condicao) {
        $passou++;
        echo "[OK]    {$nome}" . PHP_EOL;
        return;
    }
    $falhadas++;
    echo "[FALHOU] {$nome}" . ($detalhe !== '' ? " - {$detalhe}" : '') . PHP_EOL;
}

// Estes testes não precisam da base de dados. Servem para validar conversões usadas pela API e pela Web.
try {
    testar(
        'Aceitar corpo JSON no limite de 1 MiB',
        !json_entrada_excede_limite(SABORGEST_LIMITE_JSON_ENTRADA_BYTES)
    );
    testar(
        'Rejeitar corpo JSON acima de 1 MiB',
        json_entrada_excede_limite(SABORGEST_LIMITE_JSON_ENTRADA_BYTES + 1)
    );

    testar(
        'Ignorar X-Forwarded-For quando o pedido não vem de proxy confiável',
        resolver_ip_cliente_para_limite([
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.77',
        ], ['10.0.0.5']) === '203.0.113.10'
    );
    testar(
        'Usar o IP do cliente através de um proxy explicitamente confiável',
        resolver_ip_cliente_para_limite([
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.77',
        ], ['10.0.0.5']) === '198.51.100.77'
    );
    testar(
        'Percorrer a cadeia de proxies confiáveis da direita para a esquerda',
        resolver_ip_cliente_para_limite([
            'REMOTE_ADDR' => '10.0.0.6',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.77, 10.0.0.5',
        ], ['10.0.0.5', '10.0.0.6']) === '198.51.100.77'
    );
    testar(
        'Gerar HMAC do IP sem armazenar o endereço original',
        hash_ip_autenticacao('203.0.113.10', 'segredo-de-teste') === hash_hmac('sha256', '203.0.113.10', 'segredo-de-teste')
            && hash_ip_autenticacao('203.0.113.10', 'segredo-de-teste') !== '203.0.113.10'
    );
    $ipInvalidoRejeitado = false;
    try {
        resolver_ip_cliente_para_limite(['REMOTE_ADDR' => 'ip-invalido'], []);
    } catch (RuntimeException) {
        $ipInvalidoRejeitado = true;
    }
    testar('Rejeitar IP de origem inválido em vez de desativar a proteção', $ipInvalidoRejeitado);

    testar(
        'Converter uma data ISO com offset para UTC',
        interpretar_datahora_utc('2026-10-19T08:00:00+01:00', 'dados') === '2026-10-19 07:00:00'
    );
    $dataImpossivelRejeitada = false;
    try {
        datahora_iso_com_fuso('2026-02-31T08:00:00Z');
    } catch (InvalidArgumentException) {
        $dataImpossivelRejeitada = true;
    }
    testar('Rejeitar uma data ISO impossível em vez de a normalizar', $dataImpossivelRejeitada);

    $textoNaturalRejeitado = false;
    try {
        datahora_iso_com_fuso('next Monday +00:00');
    } catch (InvalidArgumentException) {
        $textoNaturalRejeitado = true;
    }
    testar('Rejeitar texto de data não ISO mesmo que tenha offset', $textoNaturalRejeitado);

    testar(
        'Converter uma data local de Lisboa para UTC',
        local_datahora_ate_utc('2026-10-19T08:00') === '2026-10-19 07:00:00'
    );
    testar(
        'Converter UTC para ISO 8601 de Lisboa',
        utc_datahora_ate_iso('2026-10-19 07:00:00') === '2026-10-19T08:00:00+01:00'
    );
    testar(
        'Converter UTC para ISO 8601 com Z',
        utc_datahora_ate_iso_z('2026-10-19 07:00:00') === '2026-10-19T07:00:00Z'
    );
    testar(
        'Validar uma data de calendário',
        valid_ymd('2026-10-19', 'dados') === '2026-10-19'
    );
    testar(
        'Aceitar um texto opcional vazio como nulo',
        opcional_texto('   ') === null
    );
    testar(
        'Limpar espaços de um texto obrigatório',
        obrigatorio_texto('  SaborGest  ', 'nome', 30) === 'SaborGest'
    );
    testar(
        'Predefinição M num dia de semana',
        miolo_turno_modelo_predefinidos('M', '2026-10-19') === ['inicio_em' => '07:00', 'fim_em' => '14:00']
    );
    testar(
        'Predefinição M ao domingo',
        miolo_turno_modelo_predefinidos('M', '2026-10-25') === ['inicio_em' => '08:00', 'fim_em' => '14:00']
    );
    testar(
        'Predefinição M2 da cozinheira',
        miolo_turno_modelo_predefinidos('M2', '2026-10-19') === ['inicio_em' => '09:00', 'fim_em' => '15:00']
    );
    testar(
        'Predefinição de turno T',
        miolo_turno_modelo_predefinidos('T', '2026-10-19') === ['inicio_em' => '14:00', 'fim_em' => '20:00']
    );
    testar(
        'Fabrico P permite horas definidas manualmente',
        miolo_turno_modelo_predefinidos('P', '2026-10-19') === null
    );
    $pausaNoturna = miolo_interpretar_prevista_pausa('2026-10-19T22:00', '2026-10-20T06:00', '02:00', '03:00');
    testar(
        'Pausa noturna atravessa corretamente a meia-noite',
        $pausaNoturna['minutes'] === 60
            && $pausaNoturna['inicio_em'] === '2026-10-20 01:00:00'
            && $pausaNoturna['fim_em'] === '2026-10-20 02:00:00'
    );
    $avisoTurnoNormal = miolo_turno_basica_conformidade_avisos('2026-10-19 06:00:00', '2026-10-19 13:00:00', 0);
    testar(
        'Turno M sem pausa planeada gera aviso',
        count(array_filter($avisoTurnoNormal, static fn(string $aviso): bool => str_contains($aviso, 'não tem intervalo planeado'))) === 1
    );
    $avisoNatal = miolo_turno_basica_conformidade_avisos(
        '2026-12-25 04:00:00', '2026-12-25 14:00:00', 60,
        '2026-12-25 08:00:00', '2026-12-25 09:00:00'
    );
    testar(
        'Turno natalício 04:00–14:00 sinaliza excesso de 8 h efetivas',
        count(array_filter($avisoNatal, static fn(string $aviso): bool => str_contains($aviso, 'mais de oito horas'))) === 1
    );
    testar(
        'Turno natalício sinaliza trabalho noturno',
        count(array_filter($avisoNatal, static fn(string $aviso): bool => str_contains($aviso, 'trabalho noturno'))) === 1
    );
    $avisoPausaCurta = miolo_turno_basica_conformidade_avisos(
        '2026-10-19 06:00:00', '2026-10-19 13:00:00', 30,
        '2026-10-19 09:00:00', '2026-10-19 09:30:00'
    );
    testar(
        'Pausa inferior a uma hora gera aviso',
        count(array_filter($avisoPausaCurta, static fn(string $aviso): bool => str_contains($aviso, 'fora do intervalo de uma a duas horas'))) === 1
    );

    // Estas classes simulam uma BD vazia para verificar a função semanal sem MySQL instalado.
    // Não substituem testes de integração com uma base de dados verdadeira.
    $pdoTeste = new class extends PDO {
        public function __construct() {}
        public function prepare(string $consulta, array $options = []): PDOStatement|false {
            return new class extends PDOStatement {
                public function __construct() {}
                public function execute(?array $parametros = null): bool { return true; }
                public function fetchColumn(int $column = 0): mixed { return false; }
                public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return []; }
            };
        }
    };
    $avisosSemana = miolo_horario_conformidade_avisos(
        $pdoTeste, 1, 1,
        '2026-10-19 06:00:00', '2026-10-19 13:00:00', 60,
        '2026-10-19 08:00:00', '2026-10-19 09:00:00'
    );
    testar(
        'Validação semanal funciona com um turno normal e uma pausa válida',
        $avisosSemana === [],
        implode('; ', $avisosSemana)
    );
} catch (Throwable $e) {
    $falhadas++;
    echo '[FALHOU] Exceção inesperada - ' . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . "Resultado: {$passou} passaram; {$falhadas} falharam." . PHP_EOL;
exit($falhadas === 0 ? 0 : 1);
