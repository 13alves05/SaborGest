<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/_arranque.php';
exigir_http_metodo(['POST']);
$dispositivoChaveHash = exigir_quiosque_dispositivo();
$dados = json_entrada();
$codigoColaborador = $dados['colaborador_codigo'] ?? null;
$colaboradorId = null;

if ($codigoColaborador !== null) {
    if (!is_string($codigoColaborador)) {
        api_erro(422, 'erro_validacao', 'O código de colaborador é inválido.');
    }
    $codigoColaborador = trim($codigoColaborador);
    if ($codigoColaborador === '' || strlen($codigoColaborador) > 24 || preg_match('/[\\x00-\\x1F\\x7F]/', $codigoColaborador)) {
        api_erro(422, 'erro_validacao', 'O código de colaborador é inválido.');
    }
} else {
    // Compatibilidade com clientes antigos que ainda enviem o ID.
    $colaboradorId = positivo_inteiro($dados['colaborador_id'] ?? null, 'colaborador_id');
}
$pin = $dados['pin'] ?? '';
if (!is_string($pin) || !preg_match('/^\d{6}$/', $pin)) {
    api_erro(422, 'erro_validacao', 'O PIN deve conter exatamente seis dígitos.');
}

$pdo = api_database();
$quiosqueEstabelecimentoId = configurado_quiosque_estabelecimento_id($pdo);

/*
 * Serializa a leitura do estado, a validação do PIN e a atualização do contador
 * para este colaborador. Sem este bloqueio, um login válido que já estivesse em
 * curso poderia limpar um bloqueio acabado de ativar por pedidos inválidos.
 */
$pdo->beginTransaction();
try {
    if ($codigoColaborador !== null) {
        $instrucao = $pdo->prepare('SELECT e.*
            FROM colaboradores e
            WHERE e.colaborador_codigo = :codigo AND e.estabelecimento_id = :estabelecimento
            LIMIT 1
            FOR UPDATE');
        $instrucao->execute(['codigo' => $codigoColaborador, 'estabelecimento' => $quiosqueEstabelecimentoId]);
    } else {
        $instrucao = $pdo->prepare('SELECT e.*
            FROM colaboradores e
            WHERE e.id = :id AND e.estabelecimento_id = :estabelecimento
            LIMIT 1
            FOR UPDATE');
        $instrucao->execute(['id' => $colaboradorId, 'estabelecimento' => $quiosqueEstabelecimentoId]);
    }
    $colaborador = $instrucao->fetch();

    if (!$colaborador || !(int)$colaborador['ativo']) {
        $pdo->commit();
        api_erro(401, 'pin_invalido', 'Colaborador ou PIN inválido.');
    }

    $colaboradorId = (int)$colaborador['id'];

    $estabelecimentoInstrucao = $pdo->prepare('SELECT ativo, controla_pausas, fusohorario_nome
        FROM estabelecimentos WHERE id = :id LIMIT 1');
    $estabelecimentoInstrucao->execute(['id' => (int)$colaborador['estabelecimento_id']]);
    $estabelecimento = $estabelecimentoInstrucao->fetch();

    if (!$estabelecimento || !(int)$estabelecimento['ativo']) {
        $pdo->commit();
        api_erro(401, 'pin_invalido', 'Colaborador ou PIN inválido.');
    }

    if ($colaborador['pin_bloqueado_ate'] !== null && strtotime((string)$colaborador['pin_bloqueado_ate'] . ' UTC') > time()) {
        $pdo->commit();
        api_erro(423, 'pin_bloqueado', 'Demasiadas tentativas. Aguarde alguns minutos e tente novamente.');
    }

    if (!password_verify($pin, (string)$colaborador['hash_pin'])) {
        $configuracaoApp = app_configuracao()['app'];
        // O contador é TINYINT UNSIGNED; o limite configurado não pode exceder 255.
        $limite = min(255, max(3, (int)($configuracaoApp['maximo_sessao_tentativas'] ?? 5)));
        $bloqueioMinutos = max(5, (int)($configuracaoApp['bloqueio_minutos'] ?? 10));
        $bloqueadoAte = gmdate('Y-m-d H:i:s', time() + $bloqueioMinutos * 60);

        $upd = $pdo->prepare('UPDATE colaboradores
            SET pin_bloqueado_ate = CASE
                    WHEN falhadas_pin_tentativas + 1 >= :limite_bloqueio THEN :bloqueado_ate
                    ELSE pin_bloqueado_ate
                END,
                falhadas_pin_tentativas = LEAST(falhadas_pin_tentativas + 1, 255)
            WHERE id = :id
              AND (pin_bloqueado_ate IS NULL OR pin_bloqueado_ate <= UTC_TIMESTAMP())');
        $upd->execute([
            'limite_bloqueio' => $limite,
            'bloqueado_ate' => $bloqueadoAte,
            'id' => $colaboradorId,
        ]);
        $pdo->commit();
        api_erro(401, 'pin_invalido', 'Colaborador ou PIN inválido.');
    }

    $pdo->prepare('UPDATE colaboradores
        SET falhadas_pin_tentativas = 0, pin_bloqueado_ate = NULL
        WHERE id = :id')->execute(['id' => $colaboradorId]);
    $pdo->commit();
} catch (Throwable $excecao) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $excecao;
}

$token = jwt_emitir([
    'sub' => $colaboradorId,
    'papel' => 'colaborador',
    'colaborador_id' => $colaboradorId,
    'estabelecimento_id' => (int)$colaborador['estabelecimento_id'],
    'quiosque_dispositivo_chave_hash' => $dispositivoChaveHash,
]);
api_ok([
    'token' => $token,
    'token_tipo' => 'Bearer',
    'expira_entrada' => jwt_validade_segundos_efetiva(app_configuracao()['app']),
    'colaborador' => ['id' => $colaboradorId, 'nome' => trim($colaborador['primeiro_nome'] . ' ' . $colaborador['ultimo_nome']),
        'pode_ver_proprio_horario' => (bool)$colaborador['pode_ver_proprio_horario']],
    'controla_pausas' => (bool)$estabelecimento['controla_pausas'],
]);
