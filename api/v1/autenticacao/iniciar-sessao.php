<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/_arranque.php';
exigir_http_metodo(['POST']);
$dados = json_entrada();
$sessao = strtolower(trim((string)($dados['login'] ?? $dados['utilizador'] ?? $dados['email'] ?? '')));
$palavrapasse = $dados['palavra_passe'] ?? '';

if ($sessao === '' || !is_string($palavrapasse) || $palavrapasse === '') {
    api_erro(422, 'erro_validacao', 'Indique o utilizador/email e a palavra-passe.');
}

$pdo = api_database();

if (ip_autenticacao_bloqueado($pdo)) {
    header('Retry-After: 900');
    api_erro(429, 'demasiadas_tentativas_ip', 'Demasiadas tentativas falhadas a partir desta ligação. Aguarde 15 minutos antes de tentar novamente.');
}

/*
 * Serializa a leitura das credenciais e a alteração do contador por conta.
 * Sem o bloqueio da linha, um login válido concorrente poderia limpar um
 * bloqueio acabado de ativar por tentativas inválidas.
 */
$pdo->beginTransaction();
try {
    $instrucao = $pdo->prepare('SELECT au.* FROM gerentes au JOIN empresas c ON c.id = au.empresa_id
        WHERE (au.utilizador = :sessao_nomeutilizador OR au.email = :sessao_email)
          AND au.ativo = 1 AND c.ativo = 1
        LIMIT 1
        FOR UPDATE');
    $instrucao->execute(['sessao_nomeutilizador' => $sessao, 'sessao_email' => $sessao]);
    $utilizador = $instrucao->fetch();

    // Verifico sempre um hash válido para reduzir diferenças de tempo entre contas existentes e inexistentes.
    $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.unziYV7A2';
    $hashToVerify = $utilizador ? (string)$utilizador['hash_palavra_passe'] : $dummyHash;
    $palavrapasseCorresponde = password_verify($palavrapasse, $hashToVerify);
    $bloqueado = $utilizador
        && $utilizador['bloqueado_ate'] !== null
        && strtotime((string)$utilizador['bloqueado_ate'] . ' UTC') > time();

    if (!$utilizador || !$palavrapasseCorresponde || $bloqueado) {
        if ($utilizador && !$bloqueado && !$palavrapasseCorresponde) {
            $configuracaoApp = app_configuracao()['app'];
            // O contador SQL é TINYINT UNSIGNED; limitar o valor configurado ao intervalo suportado.
            $limite = min(255, max(3, (int)($configuracaoApp['maximo_sessao_tentativas'] ?? 5)));
            $bloqueioMinutos = max(5, (int)($configuracaoApp['bloqueio_minutos'] ?? 10));
            $bloqueadoAte = gmdate('Y-m-d H:i:s', time() + $bloqueioMinutos * 60);
            $upd = $pdo->prepare('UPDATE gerentes
                SET bloqueado_ate = CASE
                        WHEN falhadas_sessao_tentativas + 1 >= :tentativa_limite THEN :bloqueado_ate
                        ELSE bloqueado_ate
                    END,
                    falhadas_sessao_tentativas = LEAST(falhadas_sessao_tentativas + 1, 255)
                WHERE id = :id
                  AND (bloqueado_ate IS NULL OR bloqueado_ate <= UTC_TIMESTAMP())');
            $upd->execute([
                'tentativa_limite' => $limite,
                'bloqueado_ate' => $bloqueadoAte,
                'id' => (int)$utilizador['id'],
            ]);
        }
        $pdo->commit();

        // Só uma autenticação rejeitada conta para o limite por IP.
        registar_tentativa_autenticacao_ip($pdo);
        if (ip_autenticacao_bloqueado($pdo)) {
            header('Retry-After: 900');
            api_erro(429, 'demasiadas_tentativas_ip', 'Demasiadas tentativas falhadas a partir desta ligação. Aguarde 15 minutos antes de tentar novamente.');
        }
        api_erro(401, 'credenciais_invalidas', 'Credenciais inválidas.');
    }

    $est = $pdo->prepare('SELECT ae.estabelecimento_id
        FROM gerentes_estabelecimentos ae
        JOIN gerentes au ON au.id = ae.gerente_id AND au.empresa_id = ae.empresa_id
        JOIN estabelecimentos e ON e.id = ae.estabelecimento_id AND e.empresa_id = ae.empresa_id
        JOIN empresas c ON c.id = ae.empresa_id
        WHERE ae.gerente_id = :id
          AND au.ativo = 1
          AND e.ativo = 1
          AND c.ativo = 1
        ORDER BY ae.estabelecimento_id
        LIMIT 1');
    $est->execute(['id' => (int)$utilizador['id']]);

    $estabelecimentoId = (int)$est->fetchColumn();

    if ($estabelecimentoId <= 0) {
        $pdo->commit();
        api_erro(403, 'sem_estabelecimento', 'A conta não tem acesso a um estabelecimento ativo.');
    }

    $upd = $pdo->prepare('UPDATE gerentes
        SET falhadas_sessao_tentativas = 0, bloqueado_ate = NULL, ultimo_sessao_em = UTC_TIMESTAMP()
        WHERE id = :id');
    $upd->execute(['id' => (int)$utilizador['id']]);
    $pdo->commit();
} catch (Throwable $excecao) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $excecao;
}

$token = jwt_emitir([
    'sub' => (int)$utilizador['id'],
    'papel' => 'gerente',
    'empresa_id' => (int)$utilizador['empresa_id'],
    'estabelecimento_id' => $estabelecimentoId,
    'utilizador' => (string)$utilizador['utilizador'],
]);

registo_auditoria($pdo, 'gerente', $estabelecimentoId, (int)$utilizador['id'], null, 'api_sessao', 'gerente', (int)$utilizador['id']);
api_ok([
    'token' => $token,
    'token_tipo' => 'Bearer',
    'expira_entrada' => jwt_validade_segundos_efetiva(app_configuracao()['app']),
    'gerente' => [
        'id' => (int)$utilizador['id'],
        'utilizador' => $utilizador['utilizador'],
        'nome' => $utilizador['apresentacao_nome'],
        'papel' => 'gerente',
        'estabelecimento_id' => $estabelecimentoId,
    ],
]);