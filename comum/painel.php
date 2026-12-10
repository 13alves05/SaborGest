<?php
declare(strict_types=1);

require_once __DIR__ . '/base_dados.php';
require_once __DIR__ . '/notificacoes-colaborador.php';
require_once __DIR__ . '/auxiliares.php';
require_once __DIR__ . '/dominio.php';

// Em produção, nenhuma página ou formulário pode ser processado por HTTP.
// GET/HEAD são encaminhados para a origem HTTPS configurada; métodos com corpo são rejeitados.
if (painel_ambiente() === 'producao' && !pedido_https()) {
    $metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (in_array($metodo, ['GET', 'HEAD'], true)) {
        $destino = construir_url_https_pedido(
            (string)app_configuracao()['app']['base_url'],
            (string)($_SERVER['REQUEST_URI'] ?? '/')
        );
        header('Location: ' . $destino, true, 308);
        exit;
    }

    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    exit('HTTPS obrigatório em ambiente de produção. Repita o pedido através da ligação segura.');
}

const WEB_SESSION_IDLE_SECONDS = 1800;

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Em produção o cookie é sempre Secure; em desenvolvimento (XAMPP) depende do pedido.
    $isProduction = painel_ambiente() === 'producao';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('saborgest_sessao');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isProduction || pedido_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // A sessão da gerência termina após 30 minutos sem atividade.
    if (isset($_SESSION['id_gerente'])) {
        $ultimoAtividade = (int)($_SESSION['ultimo_atividade'] ?? 0);
        if ($ultimoAtividade <= 0 || time() - $ultimoAtividade > WEB_SESSION_IDLE_SECONDS) {
            $_SESSION = [];
            session_destroy();
            session_start();
            session_regenerate_id(true);
            $_SESSION['flash'][] = ['type' => 'error', 'mensagem' => 'A sessão expirou por inatividade. Inicie sessão novamente.'];
        } else {
            $_SESSION['ultimo_atividade'] = time();
        }
    }
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
// Só recursos do próprio servidor; sem scripts nem estilos inline.
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
    . "media-src 'self' blob:; connect-src 'self'; worker-src 'self'; object-src 'none'; "
    . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
if (painel_ambiente() === 'producao' && pedido_https()) {
    header('Strict-Transport-Security: max-age=31536000');
}
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');

// Os erros completos ficam no log do PHP; a interface apresenta uma mensagem simples.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(static function (Throwable $e): void {
    error_log('[SaborGest Web] ' . get_class($e) . ': ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo '<!doctype html><html lang="pt-PT"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Erro | SaborGest</title><body><main><h1>Não foi possível concluir o pedido</h1>';
    echo '<p>Ocorreu um erro interno. Verifique a configuração ou o registo de erros do PHP.</p>';
    echo '<p><a href="iniciar-sessao.php">Voltar à página de início de sessão</a></p></main></body></html>';
});

function h(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function web_valid_ymd(mixed $valor): string
{
    if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
        throw new InvalidArgumentException('A data tem de ter o formato AAAA-MM-DD.');
    }
    $dados = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    $erros = DateTimeImmutable::getLastErrors();
    if (!$dados || ($erros !== false && ($erros['warning_count'] > 0 || $erros['error_count'] > 0)) || $dados->format('Y-m-d') !== $valor) {
        throw new InvalidArgumentException('A data indicada não é válida.');
    }
    return $valor;
}

function painel_csrf_token(): string
{
    if (empty($_SESSION['token_csrf'])) {
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['token_csrf'];
}

function painel_verificar_csrf(): void
{
    // Impede que um formulário externo envie ações em nome de uma sessão já autenticada.
    $given = (string) ($_POST['token_csrf'] ?? '');
    if ($given === '' || !hash_equals((string) ($_SESSION['token_csrf'] ?? ''), $given)) {
        http_response_code(419);
        exit('O formulário expirou. Atualize a página e tente novamente.');
    }
}

function painel_aviso(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['type' => $tipo, 'mensagem' => $mensagem];
}

function painel_obter_aviso(): array
{
    $itens = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($itens) ? $itens : [];
}

function painel_gerente(): ?array
{
    return isset($_SESSION['id_gerente'], $_SESSION['estabelecimento_id'])
        ? [
            'id' => (int) $_SESSION['id_gerente'],
            'nome' => (string) ($_SESSION['gerente_nome'] ?? 'Gerência'),
            'estabelecimento_id' => (int) $_SESSION['estabelecimento_id'],
            'empresa_id' => (int) ($_SESSION['empresa_id'] ?? 0),
        ]
        : null;
}

function painel_exigir_gerente(): array
{
    // Confirmo as permissões na base de dados em cada página, não apenas no início de sessão.
    $gerente = painel_gerente();
    if (!$gerente) {
        header('Location: iniciar-sessao.php');
        exit;
    }
    $instrucao = db()->prepare('SELECT 1 FROM gerentes au JOIN empresas c ON c.id=au.empresa_id WHERE au.id=:id AND au.ativo=1 AND c.ativo=1');
    $instrucao->execute(['id' => $gerente['id']]);
    if (!$instrucao->fetchColumn()) {
        $_SESSION = [];
        session_destroy();
        header('Location: iniciar-sessao.php');
        exit;
    }
    $access = db()->prepare('SELECT 1 FROM gerentes_estabelecimentos ae JOIN gerentes au ON au.id=ae.gerente_id AND au.empresa_id=ae.empresa_id JOIN estabelecimentos e ON e.id=ae.estabelecimento_id AND e.empresa_id=ae.empresa_id JOIN empresas c ON c.id=ae.empresa_id WHERE ae.gerente_id=:gerente AND ae.estabelecimento_id=:est AND au.ativo=1 AND e.ativo=1 AND c.ativo=1 LIMIT 1');
    $access->execute(['gerente' => $gerente['id'], 'est' => $gerente['estabelecimento_id']]);
    if (!$access->fetchColumn()) {
        $_SESSION = [];
        session_destroy();
        header('Location: iniciar-sessao.php');
        exit;
    }
    return $gerente;
}

function painel_estrutura_inicio(string $titulo, bool $sessaoPagina = false): void
{
    $gerente = painel_gerente();
    echo '<!doctype html><html lang="pt-PT"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($titulo) . ' - SaborGest</title><link rel="icon" type="image/svg+xml" href="recursos/favicon.svg">';
    echo '<link rel="stylesheet" href="recursos/bootstrap.min.css">';
    echo '<link rel="stylesheet" href="recursos/estilos.css"><script src="recursos/confirmar.js" defer></script><script src="recursos/logout-push.js" defer></script></head><body>';
    if (!$sessaoPagina) {
        echo '<header class="topbar"><a class="brand" href="index.php"><img src="recursos/saborgest-logo.svg" alt="SaborGest - Horários e assiduidade"></a>';
        echo '<div class="topbar-user d-flex align-items-center gap-3"><span>' . h($gerente['nome'] ?? 'Gerência') . '</span><form method="post" action="terminar-sessao.php" class="inline-form"><input type="hidden" name="token_csrf" value="' . h(painel_csrf_token()) . '"><button class="button button-quiet" type="submit">Terminar sessão</button></form></div></header>';
        echo '<div class="app-shell"><aside class="sidebar"><nav>';
        $nav = ['index.php'=>'Visão geral','colaboradores.php'=>'Colaboradores','turnos.php'=>'Horários e turnos','assiduidade.php'=>'Picagens','horas.php'=>'Relatório de horas','trocas.php'=>'Trocas de turnos','stock.php'=>'Stock e produtos','dispositivos.php'=>'Dispositivos','ajuda.php'=>'Ajuda'];
        $atual = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
        foreach ($nav as $href => $etiqueta) {
            echo '<a class="nav-link ' . ($atual === $href ? 'active' : '') . '" href="' . h($href) . '"' . ($atual === $href ? ' aria-current="page"' : '') . '>' . h($etiqueta) . '</a>';
        }
        echo '</nav><p class="sidebar-note">Projeto académico · Ambiente de demonstração</p></aside><main class="main-content">';
    } else {
        echo '<main class="login-shell">';
    }
    // Texto de ajuda em linguagem simples, mostrado por baixo do título de cada página.
    $dicas = [
        'colaboradores.php' => 'Aqui regista as pessoas da equipa. Cada colaborador recebe um PIN para picar o ponto no quiosque.',
        'turnos.php' => 'Aqui planeia quem trabalha e a que horas. Escolha o colaborador, o tipo de horário e o dia.',
        'assiduidade.php' => 'Aqui consulta as picagens e pode registar presenças em falta. As horas já registadas não podem ser alteradas; uma saída em falta pode ser completada e depois aprovada.',
        'horas.php' => 'Aqui vê quantas horas cada colaborador trabalhou no período escolhido.',
        'trocas.php' => 'Aqui decide os pedidos de troca de turno feitos pelos colaboradores.',
        'stock.php' => 'Aqui controla as quantidades dos produtos e regista entradas, saídas e desperdício.',
        'dispositivos.php' => 'Aqui autoriza tablets, consulta o estado e revoga aparelhos perdidos ou roubados.',
    ];
    $dica = $dicas[basename((string)($_SERVER['SCRIPT_NAME'] ?? ''))] ?? '';
    $dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    $agora = new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon'));
    $dataHoje = $dias[(int) $agora->format('w')]
        . ', '
        . $agora->format('j')
        . ' de '
        . $meses[(int) $agora->format('n') - 1];
    echo '<div class="page-heading"><div><p class="eyebrow">' . h($sessaoPagina ? 'SaborGest' : $dataHoje) . '</p><h1>' . h($titulo) . '</h1>';
    if ($dica !== '' && !$sessaoPagina) {
        echo '<p class="dica">' . h($dica) . '</p>';
    }
    echo '</div></div>';
    foreach (painel_obter_aviso() as $aviso) {
        $class = ($aviso['type'] ?? '') === 'success' ? 'notice success' : 'notice error';
        echo '<div class="' . $class . '">' . h($aviso['mensagem'] ?? '') . '</div>';
    }
}

function painel_estrutura_fim(bool $sessaoPagina = false): void
{
    echo $sessaoPagina ? '</main><footer class="footer">SaborGest · CTeSP em Desenvolvimento de Software · 2026/2027</footer></body></html>' : '</main></div><footer class="footer">SaborGest · CTeSP em Desenvolvimento de Software · 2026/2027</footer></body></html>';
}

function painel_exigir_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
}

function painel_gerente_sessao(string $sessao, string $palavrapasse): ?array
{
    $pdo = db();
    $normalSessao = strtolower(trim($sessao));

    /*
     * O bloqueio da linha serializa logins válidos e inválidos para a mesma
     * conta. Assim, um login válido não pode limpar um bloqueio acabado de
     * ativar por tentativas inválidas concorrentes.
     */
    $pdo->beginTransaction();
    try {
        $instrucao = $pdo->prepare('SELECT au.* FROM gerentes au JOIN empresas c ON c.id=au.empresa_id
            WHERE (au.utilizador=:sessao_nomeutilizador OR au.email=:sessao_email)
              AND au.ativo=1 AND c.ativo=1
            LIMIT 1 FOR UPDATE');
        $instrucao->execute(['sessao_nomeutilizador' => $normalSessao, 'sessao_email' => $normalSessao]);
        $utilizador = $instrucao->fetch();

        // Uso um hash de referência para aproximar o custo de contas inexistentes.
        $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.unziYV7A2';
        $palavrapasseCorresponde = password_verify(
            $palavrapasse,
            $utilizador ? (string) $utilizador['hash_palavra_passe'] : $dummyHash
        );
        $bloqueado = $utilizador
            && $utilizador['bloqueado_ate'] !== null
            && strtotime((string)$utilizador['bloqueado_ate'] . ' UTC') > time();

        if (!$utilizador || !$palavrapasseCorresponde || $bloqueado) {
            if ($utilizador && !$bloqueado && !$palavrapasseCorresponde) {
                $configuracaoApp = app_configuracao()['app'];
                // O contador SQL é TINYINT UNSIGNED; limitar o valor configurado ao intervalo suportado.
                $limite = min(255, max(3, (int) ($configuracaoApp['maximo_sessao_tentativas'] ?? 5)));
                $bloqueioMinutos = max(5, (int) ($configuracaoApp['bloqueio_minutos'] ?? 10));
                $bloqueadoAte = gmdate('Y-m-d H:i:s', time() + $bloqueioMinutos * 60);
                $pdo->prepare('UPDATE gerentes
                    SET bloqueado_ate = CASE
                            WHEN falhadas_sessao_tentativas + 1 >= :tentativa_limite THEN :bloqueado_ate
                            ELSE bloqueado_ate
                        END,
                        falhadas_sessao_tentativas = LEAST(falhadas_sessao_tentativas + 1, 255)
                    WHERE id = :id AND (bloqueado_ate IS NULL OR bloqueado_ate <= UTC_TIMESTAMP())')
                    ->execute([
                        'tentativa_limite' => $limite,
                        'bloqueado_ate' => $bloqueadoAte,
                        'id' => (int) $utilizador['id'],
                    ]);
            }
            $pdo->commit();
            return null;
        }

        $est = $pdo->prepare('SELECT ae.estabelecimento_id
            FROM gerentes_estabelecimentos ae
            JOIN gerentes au ON au.id=ae.gerente_id AND au.empresa_id=ae.empresa_id
            JOIN estabelecimentos e ON e.id=ae.estabelecimento_id AND e.empresa_id=ae.empresa_id
            JOIN empresas c ON c.id=ae.empresa_id
            WHERE ae.gerente_id=:id AND au.ativo=1 AND e.ativo=1 AND c.ativo=1
            ORDER BY ae.estabelecimento_id LIMIT 1');
        $est->execute(['id' => (int) $utilizador['id']]);
        $estabelecimentoId = (int) $est->fetchColumn();
        if (!$estabelecimentoId) {
            $pdo->commit();
            return null;
        }

        $pdo->prepare('UPDATE gerentes
            SET falhadas_sessao_tentativas=0, bloqueado_ate=NULL, ultimo_sessao_em=UTC_TIMESTAMP()
            WHERE id=:id')->execute(['id' => (int) $utilizador['id']]);
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, (int)$utilizador['id'], null,
            'painel_sessao', 'gerente', (int) $utilizador['id']);
        $resultado = [
            'id' => (int) $utilizador['id'],
            'nome' => $utilizador['apresentacao_nome'],
            'empresa_id' => (int) $utilizador['empresa_id'],
            'estabelecimento_id' => $estabelecimentoId,
        ];
        $pdo->commit();
        return $resultado;
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $excecao;
    }
}