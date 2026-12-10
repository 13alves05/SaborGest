<?php
declare(strict_types=1);

// Este utilitário só deve ser executado a partir da linha de comandos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$falhadas = false;

function verificar_linha(string $etiqueta, bool $ok, string $detail): void
{
    global $falhadas;
    echo ($ok ? '[OK]   ' : '[FALTA] ') . $etiqueta . ' - ' . $detail . PHP_EOL;
    if (!$ok) {
        $falhadas = true;
    }
}

verificar_linha('PHP', PHP_VERSION_ID >= 80200, PHP_VERSION . ' (requerido: PHP 8.2 ou superior)');
verificar_linha('PDO', extension_loaded('pdo'), extension_loaded('pdo') ? 'extensão ativa' : 'ativar extensão PDO');
verificar_linha('PDO MySQL', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'driver ativo' : 'ativar pdo_mysql no php.ini do XAMPP');
verificar_linha('OpenSSL', extension_loaded('openssl'), extension_loaded('openssl') ? 'extensão ativa' : 'ativar ext-openssl');
verificar_linha('cURL', extension_loaded('curl'), extension_loaded('curl') ? 'extensão ativa' : 'ativar ext-curl');
verificar_linha('mbstring', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'extensão ativa' : 'ativar ext-mbstring');
verificar_linha('JSON', extension_loaded('json'), extension_loaded('json') ? 'extensão ativa' : 'ativar ext-json');
verificar_linha('Configuração privada', is_file($root . '/configuracao.php'), is_file($root . '/configuracao.php') ? 'configuracao.php existe; os valores não serão apresentados' : 'copiar configuracao.exemplo.php para configuracao.php e configurar a base de dados e o segredo JWT');

verificar_linha('Extensão openssl (JWT e notificações)', extension_loaded('openssl'), 'necessária para assinar as notificações push');

$sqlFile = $root . '/base_dados/instalacao_completa.sql';
verificar_linha('Instalador SQL completo', is_file($sqlFile) && filesize($sqlFile) > 1000, 'base_dados/instalacao_completa.sql presente');

if (is_file($root . '/configuracao.php') && extension_loaded('pdo_mysql')) {
    require_once $root . '/comum/base_dados.php';
    try {
        $pdo = db();
        $requiredTables = ['empresas','estabelecimentos','gerentes','gerentes_estabelecimentos','colaboradores','turnos','folgas_colaboradores','picagens','pausas_picagem','correcoes_picagem','turno_troca_pedidos','registos_auditoria','quiosque_dispositivos','notificacoes_colaboradores'];
        $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $emFalta = array_values(array_diff($requiredTables, $existingTables));
        verificar_linha('Ligação à base de dados', true, 'ligação estabelecida');
        verificar_linha('Tabelas base do MVP', count($emFalta) === 0, count($emFalta) === 0 ? count($requiredTables) . ' tabelas encontradas' : 'tabelas em falta: ' . implode(', ', $emFalta));
        if (in_array('quiosque_dispositivos', $existingTables, true)) {
            $dispositivosAtivos = (int)$pdo->query('SELECT COUNT(*) FROM quiosque_dispositivos WHERE ativo = 1')->fetchColumn();
            $hashesLegados = app_configuracao()['app']['quiosque_dispositivo_chave_hashes'] ?? [];
            $legados = is_array($hashesLegados) ? count($hashesLegados) : 0;
            $temDispositivo = $dispositivosAtivos > 0 || $legados > 0;
            verificar_linha('Autenticação do quiosque', $temDispositivo,
                $temDispositivo ? $dispositivosAtivos . ' dispositivo(s) ativo(s) na BD; ' . $legados . ' hash(es) legado(s)' : 'registar um tablet em painel/dispositivos.php');
        }

        $requiredStockTables = ['stock_produtos', 'stock_movimentos', 'push_subscricoes'];
        $emFaltaStock = array_values(array_diff($requiredStockTables, $existingTables));
        verificar_linha(
            'Tabelas de stock e notificações',
            count($emFaltaStock) === 0,
            count($emFaltaStock) === 0
                ? count($requiredStockTables) . ' tabelas encontradas'
                : 'tabelas em falta: ' . implode(', ', $emFaltaStock)
                    . '; criar uma nova base de dados de teste vazia e importar base_dados/instalacao_completa.sql; nunca importar por cima da base de dados existente'
        );
    } catch (Throwable $e) {
        error_log('[SaborGest environment check] ' . $e->getMessage());
        verificar_linha('Ligação/base de dados', false, 'não foi possível ligar ou verificar as tabelas; consultar configuracao.php e o log PHP');
    }
} else {
    verificar_linha('Ligação/base de dados', false, 'será verificada quando existir configuracao.php e a extensão pdo_mysql estiver ativa');
}

if ($falhadas) {
    echo PHP_EOL . 'Existem pré-requisitos por resolver. Corrige os itens [FALTA] e volta a executar este comando.' . PHP_EOL;
    exit(1);
}

echo PHP_EOL . 'Verificação básica concluída. Isto não substitui os testes funcionais em documentacao/testes.md.' . PHP_EOL;
