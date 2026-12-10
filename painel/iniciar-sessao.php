<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/comum/painel.php';
if (painel_gerente()) { header('Location: index.php'); exit; }
$erro = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    painel_verificar_csrf();
    $sessao = trim((string)($_POST['login'] ?? ''));
    $palavrapasse = (string)($_POST['palavra_passe'] ?? '');
    try {
        $pdo = db();
        if (ip_autenticacao_bloqueado($pdo)) {
            $erro = 'Demasiadas tentativas falhadas a partir desta ligação. Aguarde 15 minutos antes de tentar novamente.';
        } else {
            $utilizador = painel_gerente_sessao($sessao, $palavrapasse);
            if (!$utilizador) {
                registar_tentativa_autenticacao_ip($pdo);
                if (ip_autenticacao_bloqueado($pdo)) {
                    $erro = 'Demasiadas tentativas falhadas a partir desta ligação. Aguarde 15 minutos antes de tentar novamente.';
                }
            }
        }
        if (isset($utilizador) && $utilizador) {
            session_regenerate_id(true);
            $_SESSION['id_gerente'] = $utilizador['id'];
            $_SESSION['gerente_nome'] = $utilizador['nome'];
            $_SESSION['empresa_id'] = $utilizador['empresa_id'];
            $_SESSION['estabelecimento_id'] = $utilizador['estabelecimento_id'];
            $_SESSION['ultimo_atividade'] = time();
            $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
            header('Location: index.php'); exit;
        }
        if ($erro === null) { $erro = 'Credenciais inválidas ou conta temporariamente bloqueada.'; }
    } catch (Throwable $e) {
        error_log('[SaborGest Web Login] ' . $e->getMessage());
        $erro = 'Não foi possível iniciar sessão. Verifique a configuração da aplicação.';
    }
}
painel_estrutura_inicio('Iniciar sessão', true);
?>
<section class="login-card">
  <img class="login-logo" src="recursos/saborgest-logo.svg" alt="SaborGest">
  <p class="muted">Área reservada à gerência. Os colaboradores utilizam o quiosque Android para as picagens.</p>
  <?php if ($erro): ?><div class="notice error"><?= h($erro) ?></div><?php endif; ?>
  <form method="post" action="iniciar-sessao.php" autocomplete="on">
    <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
    <div class="field"><label class="form-label" for="login">Utilizador ou email</label><input class="form-control" id="login" name="login" required maxlength="190" autocomplete="username"></div>
    <div class="field"><label class="form-label" for="palavra_passe">Palavra-passe</label><input class="form-control" id="palavra_passe" name="palavra_passe" type="password" required autocomplete="current-password"></div>
    <button class="button" type="submit">Entrar na gestão</button>
  </form>
  <p class="hint">A primeira conta da gerência é criada no terminal com <code>php utilitarios/criar_gerencia.php</code>. Não existem credenciais predefinidas.</p>
</section>
<?php painel_estrutura_fim(true); ?>
