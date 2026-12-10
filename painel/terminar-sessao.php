<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/comum/painel.php';
painel_exigir_post();
painel_verificar_csrf();
if (painel_gerente()) {
    registo_auditoria(db(), 'gerente', painel_gerente()['estabelecimento_id'], painel_gerente()['id'], null, 'painel_terminar_sessao', 'gerente', painel_gerente()['id']);
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $parametros = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $parametros['path'], $parametros['domain'] ?? '', (bool)$parametros['secure'], (bool)$parametros['httponly']);
}
session_destroy();
header('Location: iniciar-sessao.php');
exit;
