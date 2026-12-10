<?php
declare(strict_types=1);

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store');

$applicationPath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
$sessaoUrl = ($applicationPath === '' ? '' : $applicationPath) . '/painel/iniciar-sessao.php';
?>
<!doctype html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Página não encontrada | SaborGest</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; color: #292722; background: #f7f5f1; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 24px; box-sizing: border-box; }
        main { width: min(100%, 480px); padding: 36px; box-sizing: border-box; background: #fff; border: 1px solid #e7e2d9; border-radius: 16px; text-align: center; }
        h1 { margin: 0 0 12px; font-size: clamp(1.6rem, 5vw, 2.1rem); }
        p { color: #625d55; line-height: 1.6; }
        a { display: inline-block; margin-top: 12px; padding: 11px 18px; border-radius: 8px; background: #5c4634; color: #fff; text-decoration: none; }
        a:focus-visible { outline: 3px solid #b17a45; outline-offset: 3px; }
    </style>
</head>
<body>
<main>
    <p>SABORGEST</p>
    <h1>Página não encontrada</h1>
    <p>O endereço que tentou abrir não existe ou já não está disponível.</p>
    <a href="<?= htmlspecialchars($sessaoUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Voltar ao início de sessão</a>
</main>
</body>
</html>
