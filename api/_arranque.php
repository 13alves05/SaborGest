<?php
declare(strict_types=1);

/*
 * Preparação comum dos endpoints da API.
 * Carrega o código comum e configura os cabeçalhos usados nas respostas.
 */

require_once dirname(__DIR__) . '/comum/seguranca.php';
require_once dirname(__DIR__) . '/comum/dominio.php';
require_once dirname(__DIR__) . '/comum/notificacoes-colaborador.php';

// Não processar autenticação nem operações da API através de HTTP em produção.
// GET/HEAD podem seguir para a origem HTTPS; métodos com corpo são rejeitados sem executar a operação.
if (painel_ambiente() === 'producao' && !pedido_https()) {
    $metodo = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (in_array($metodo, ['GET', 'HEAD'], true)) {
        $destino = construir_url_https_pedido(
            (string)app_configuracao()['app']['base_url'],
            (string)($_SERVER['REQUEST_URI'] ?? '/')
        );
        header('Location: ' . $destino, true, 308);
        exit;
    }

    api_erro(400, 'https_obrigatorio', 'A API só aceita pedidos através de HTTPS em ambiente de produção.');
}

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
// A política HSTS também tem de abranger respostas API, não apenas páginas do painel.
if (painel_ambiente() === 'producao' && pedido_https()) {
    header('Strict-Transport-Security: max-age=31536000');
}
seguro_api_arranque();

/**
 * Devolve a ligação à base de dados ou uma resposta de erro controlada.
 */
function api_database(): PDO
{
    try {
        return db();
    } catch (Throwable $e) {
        error_log('[SaborGest DB] ' . $e->getMessage());
        api_erro(503, 'base_dados_indisponivel', 'Não foi possível aceder à base de dados. Verifique a configuração do servidor.');
    }
}

/**
 * Confirma que o administrador tem acesso ao estabelecimento escolhido.
 */
function gerente_estabelecimento(PDO $pdo, array $reivindicacoes): int
{
    $estabelecimentoId = selecionado_estabelecimento_id($reivindicacoes);
    garantir_gerente_estabelecimento($pdo, (int)$reivindicacoes['sub'], $estabelecimentoId);

    return $estabelecimentoId;
}
