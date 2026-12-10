<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/base_dados.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found');
}

function cli_prompt(string $etiqueta): string
{
    if (function_exists('readline')) {
        return trim((string)readline($etiqueta));
    }
    fwrite(STDOUT, $etiqueta);
    $linha = fgets(STDIN);
    return $linha === false ? '' : trim($linha);
}

function texto_obrigatorio(string $etiqueta, int $maximoTamanho): string
{
    $valor = cli_prompt($etiqueta);
    if ($valor === '' || (function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor)) > $maximoTamanho) {
        throw new InvalidArgumentException('O campo é obrigatório e não pode exceder ' . $maximoTamanho . ' caracteres.');
    }
    return $valor;
}

try {
    $pdo = db();
    $empresaNome = texto_obrigatorio('Nome da empresa/negócio (ex.: Padaria Central, Lda.): ', 160);
    $estabelecimentoNome = texto_obrigatorio('Nome do estabelecimento (ex.: Padaria Central - Centro): ', 160);
    fwrite(STDOUT, "Tipo de estabelecimento:\n  1 - Padaria\n  2 - Pastelaria\n  3 - Café\n  4 - Restaurante\n  5 - Outro\n");
    $types = ['1' => 'padaria', '2' => 'pastelaria', '3' => 'cafe', '4' => 'restaurante', '5' => 'outro'];
    $typeChoice = cli_prompt('Escolhe 1-5: ');
    if (!isset($types[$typeChoice])) {
        throw new InvalidArgumentException('Escolhe um tipo entre 1 e 5.');
    }

    $nomeutilizador = strtolower(texto_obrigatorio('Nome de utilizador da gerência: ', 60));
    $email = strtolower(texto_obrigatorio('Email: ', 190));
    $apresentacaoNome = texto_obrigatorio('Nome a apresentar: ', 120);
    $palavrapasse = cli_prompt('Palavra-passe (mínimo 12 caracteres): ');

    if (!preg_match('/^[a-z0-9._-]{3,60}$/', $nomeutilizador)) {
        throw new InvalidArgumentException('O utilizador deve ter 3-60 caracteres: letras minúsculas, números, ponto, hífen ou underscore.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Email inválido.');
    }
    if (strlen($palavrapasse) < 12) {
        throw new InvalidArgumentException('A palavra-passe deve ter pelo menos 12 caracteres.');
    }

    $pdo->beginTransaction();
    $verificar = $pdo->prepare('SELECT 1 FROM gerentes WHERE utilizador = :utilizador OR email = :email LIMIT 1');
    $verificar->execute(['utilizador' => $nomeutilizador, 'email' => $email]);
    if ($verificar->fetchColumn()) {
        throw new InvalidArgumentException('Esse nome de utilizador ou email já está registado. Usa outro.');
    }

    $empresaInstrucao = $pdo->prepare('INSERT INTO empresas (nome, ativo) VALUES (:nome, 1)');
    $empresaInstrucao->execute(['nome' => $empresaNome]);
    $empresaId = (int)$pdo->lastInsertId();

    $estInstrucao = $pdo->prepare("INSERT INTO estabelecimentos (empresa_id, nome, negocio_tipo, fusohorario_nome, controla_pausas, ativo) VALUES (:empresa, :nome, :type, 'Europe/Lisbon', 0, 1)");
    $estInstrucao->execute(['empresa' => $empresaId, 'nome' => $estabelecimentoNome, 'type' => $types[$typeChoice]]);
    $estabelecimentoId = (int)$pdo->lastInsertId();

    $gerenteInstrucao = $pdo->prepare('INSERT INTO gerentes (empresa_id, utilizador, email, apresentacao_nome, hash_palavra_passe) VALUES (:empresa, :utilizador, :email, :nome, :hash_palavra_passe)');
    $gerenteInstrucao->execute([
        'empresa' => $empresaId,
        'utilizador' => $nomeutilizador,
        'email' => $email,
        'nome' => $apresentacaoNome,
        'hash_palavra_passe' => password_hash($palavrapasse, PASSWORD_DEFAULT),
    ]);
    $gerenteId = (int)$pdo->lastInsertId();

    $link = $pdo->prepare('INSERT INTO gerentes_estabelecimentos (gerente_id, estabelecimento_id, empresa_id) VALUES (:gerente, :est, :empresa)');
    $link->execute(['gerente' => $gerenteId, 'est' => $estabelecimentoId, 'empresa' => $empresaId]);
    $pdo->commit();

    fwrite(STDOUT, "\nConta criada com sucesso.\n");
    fwrite(STDOUT, "Empresa ID: {$empresaId}\nEstabelecimento ID: {$estabelecimentoId}\nGerência ID: {$gerenteId}\n");
    fwrite(STDOUT, "Agora define app.quiosque_estabelecimento_id = {$estabelecimentoId} em configuracao.php para associar este quiosque a este estabelecimento.\n");
    fwrite(STDOUT, "Para registar outro negócio independente, executa novamente este script com outro nome de utilizador e email.\n");
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . "\n");
    exit(1);
}
