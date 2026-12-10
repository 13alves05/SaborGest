<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';

exigir_http_metodo(['GET', 'POST']);

$pdo = api_database();
$reivindicacoes = exigir_gerente();
$estabelecimentoId = gerente_estabelecimento($pdo, $reivindicacoes);
$gerenteId = (int) $reivindicacoes['sub'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $q = trim((string)($_GET['q'] ?? ''));
    $incluirInativo = (($_GET['incluir_inativo'] ?? '0') === '1');
    $sql = 'SELECT id, colaborador_codigo, primeiro_nome, ultimo_nome, email, telefone, admissao_data, cessacao_data,
        contratados_semanais_minutos, pode_ver_proprio_horario, aceita_trocas_turno, ativo, criado_em, atualizado_em
        FROM colaboradores WHERE estabelecimento_id = :est';
    $parametros = ['est' => $estabelecimentoId];
    if (!$incluirInativo) {
        $sql .= ' AND ativo = 1';
    }
    if ($q !== '') {
        $sql .= ' AND (colaborador_codigo LIKE :q1 OR primeiro_nome LIKE :q2 OR ultimo_nome LIKE :q3 OR email LIKE :q4)';
        $escapedQ = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $parametros['q1'] = $escapedQ;
        $parametros['q2'] = $escapedQ;
        $parametros['q3'] = $escapedQ;
        $parametros['q4'] = $escapedQ;
    }
    $sql .= ' ORDER BY ativo DESC, ultimo_nome, primeiro_nome';
    $instrucao = $pdo->prepare($sql);
    $instrucao->execute($parametros);
    $linhas = $instrucao->fetchAll();
    foreach ($linhas as &$linha) {
        $linha['id'] = (int) $linha['id'];
        $linha['pode_ver_proprio_horario'] = (bool) $linha['pode_ver_proprio_horario'];
        $linha['aceita_trocas_turno'] = (bool) $linha['aceita_trocas_turno'];
        $linha['ativo'] = (bool) $linha['ativo'];
        $linha['contratados_semanais_minutos'] = $linha['contratados_semanais_minutos'] === null
            ? null
            : (int) $linha['contratados_semanais_minutos'];
        // Os campos DATETIME são guardados em UTC; o offset ajuda os clientes a interpretar a hora corretamente.
        foreach (['criado_em', 'atualizado_em'] as $campo) {
            if ($linha[$campo] !== null) {
                $linha[$campo] = utc_datahora_ate_iso($linha[$campo]);
            }
        }
    }
    unset($linha);
    api_ok(['colaboradores' => $linhas]);
}

$dados = json_entrada();
$acao = (string)($dados['acao'] ?? '');
if ($acao === 'criar') {
    $codigo = strtoupper(obrigatorio_texto($dados['colaborador_codigo'] ?? null, 'colaborador_codigo', 24));
    $primeiro = obrigatorio_texto($dados['primeiro_nome'] ?? null, 'primeiro_nome', 80);
    $ultimo = obrigatorio_texto($dados['ultimo_nome'] ?? null, 'ultimo_nome', 100);
    $pin = $dados['pin'] ?? '';
    if (!is_string($pin) || !preg_match('/^\d{6}$/', $pin)) {
        api_erro(422, 'erro_validacao', 'O PIN deve ter seis dígitos.');
    }
    $email = opcional_texto($dados['email'] ?? null, 190);
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_erro(422, 'erro_validacao', 'O email não é válido.');
    }
    $phone = opcional_texto($dados['telefone'] ?? null, 32);
    $admissaoData = $dados['admissao_data'] ?? null;
    if ($admissaoData !== null && $admissaoData !== '') {
        $admissaoData = valid_ymd($admissaoData, 'admissao_data');
    } else {
        $admissaoData = null;
    }
    $contratados = $dados['contratados_semanais_minutos'] ?? null;
    if ($contratados !== null && $contratados !== '') {
        $contratados = filter_var($contratados, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10080]]);
        if ($contratados === false) {
            api_erro(422, 'erro_validacao', 'As horas semanais contratadas não são válidas.');
        }
    } else {
        $contratados = null;
    }
    $dup = $pdo->prepare('SELECT id FROM colaboradores WHERE estabelecimento_id = :est AND colaborador_codigo = :codigo LIMIT 1');
    $dup->execute(['est' => $estabelecimentoId, 'codigo' => $codigo]);
    if ($dup->fetchColumn()) {
        api_erro(409, 'codigo_colaborador_existe', 'Já existe um colaborador com esse código.');
    }
    if ($email !== null) {
        $dupEmail = $pdo->prepare('SELECT id FROM colaboradores WHERE estabelecimento_id = :est AND email = :email LIMIT 1');
        $dupEmail->execute(['est' => $estabelecimentoId, 'email' => $email]);
        if ($dupEmail->fetchColumn()) {
            api_erro(409, 'email_colaborador_existe', 'Já existe um colaborador com esse email.');
        }
    }
    $instrucao = $pdo->prepare('INSERT INTO colaboradores
        (estabelecimento_id, colaborador_codigo, primeiro_nome, ultimo_nome, email, telefone, admissao_data, contratados_semanais_minutos,
         hash_pin, pode_ver_proprio_horario, criado_por_gerente_id)
        VALUES (:est, :codigo, :first, :last, :email, :telefone, :hire, :contracted, :pin, :pode_ver, :gerente)');
    $pdo->beginTransaction();
    try {
        $instrucao->execute(['est' => $estabelecimentoId, 'codigo' => $codigo, 'first' => $primeiro, 'last' => $ultimo,
            'email' => $email, 'telefone' => $phone, 'hire' => $admissaoData, 'contracted' => $contratados,
            'pin' => password_hash($pin, PASSWORD_DEFAULT), 'pode_ver' => !empty($dados['pode_ver_proprio_horario']) ? 1 : 0, 'gerente' => $gerenteId]);
        $id = (int) $pdo->lastInsertId();
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'colaborador_criado', 'colaborador', $id, ['colaborador_codigo' => $codigo]);
        $pdo->commit();
    } catch (PDOException $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($excecao->getCode() === '23000' && (int)($excecao->errorInfo[1] ?? 0) === 1062) {
            api_erro(409, 'colaborador_ja_existe', 'Já existe um colaborador com os mesmos dados únicos.');
        }
        throw $excecao;
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $excecao;
    }
    api_ok(['id' => $id, 'mensagem' => 'Colaborador criado.'], 201);
}

if ($acao === 'atualizar') {
    $id = positivo_inteiro($dados['id'] ?? null, 'id');
    $primeiro = obrigatorio_texto($dados['primeiro_nome'] ?? null, 'primeiro_nome', 80);
    $ultimo = obrigatorio_texto($dados['ultimo_nome'] ?? null, 'ultimo_nome', 100);
    $email = opcional_texto($dados['email'] ?? null, 190);
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_erro(422, 'erro_validacao', 'O email não é válido.');
    }
    $phone = opcional_texto($dados['telefone'] ?? null, 32);
    $podeVer = !empty($dados['pode_ver_proprio_horario']) ? 1 : 0;
    $admissaoEnviada = array_key_exists('admissao_data', $dados);
    $admissaoNova = null;
    if ($admissaoEnviada && $dados['admissao_data'] !== null && $dados['admissao_data'] !== '') {
        $admissaoNova = valid_ymd($dados['admissao_data'], 'admissao_data');
    }
    $contratoEnviado = array_key_exists('contratados_semanais_minutos', $dados);
    $contratoNovo = null;
    if ($contratoEnviado && $dados['contratados_semanais_minutos'] !== null && $dados['contratados_semanais_minutos'] !== '') {
        $contratoNovo = filter_var($dados['contratados_semanais_minutos'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10080]]);
        if ($contratoNovo === false) {
            api_erro(422, 'erro_validacao', 'As horas semanais contratadas não são válidas.');
        }
    }
    $alterarPin = isset($dados['pin']) && $dados['pin'] !== '';
    if ($alterarPin && (!is_string($dados['pin']) || !preg_match('/^\\d{6}$/', $dados['pin']))) {
        api_erro(422, 'erro_validacao', 'O PIN deve ter seis dígitos.');
    }

    $pdo->beginTransaction();
    try {
        // O mesmo bloqueio usado no início de sessão serializa a alteração do PIN com a autenticação.
        $atual = $pdo->prepare('SELECT admissao_data, contratados_semanais_minutos, cessacao_data
            FROM colaboradores WHERE id=:id AND estabelecimento_id=:est FOR UPDATE');
        $atual->execute(['id' => $id, 'est' => $estabelecimentoId]);
        $anterior = $atual->fetch();
        if (!$anterior) {
            throw new DomainRuleException('Colaborador não encontrado.', 'colaborador_nao_encontrado', 404);
        }

        $admissaoData = $admissaoEnviada ? $admissaoNova : $anterior['admissao_data'];
        $contratados = $contratoEnviado ? $contratoNovo : $anterior['contratados_semanais_minutos'];
        if ($admissaoData !== null && $anterior['cessacao_data'] !== null && $admissaoData > $anterior['cessacao_data']) {
            throw new DomainRuleException('A data de admissão não pode ser posterior à data de saída.', 'erro_validacao');
        }

        if ($email !== null) {
            $dupEmail = $pdo->prepare('SELECT id FROM colaboradores WHERE estabelecimento_id = :est AND email = :email AND id <> :id LIMIT 1');
            $dupEmail->execute(['est' => $estabelecimentoId, 'email' => $email, 'id' => $id]);
            if ($dupEmail->fetchColumn()) {
                throw new DomainRuleException('Já existe outro colaborador com esse email.', 'email_colaborador_existe', 409);
            }
        }

        $changes = [];
        if ((string)$anterior['admissao_data'] !== (string)$admissaoData) {
            $changes['admissao_data'] = ['antes' => $anterior['admissao_data'], 'depois' => $admissaoData];
        }
        if ((string)$anterior['contratados_semanais_minutos'] !== (string)$contratados) {
            $changes['contratados_semanais_minutos'] = ['antes' => $anterior['contratados_semanais_minutos'], 'depois' => $contratados];
        }

        $instrucao = $pdo->prepare('UPDATE colaboradores SET primeiro_nome=:first, ultimo_nome=:last, email=:email, telefone=:telefone,
            pode_ver_proprio_horario=:pode_ver, admissao_data=:hire, contratados_semanais_minutos=:contracted WHERE id=:id AND estabelecimento_id=:est');
        $instrucao->execute(['first' => $primeiro, 'last' => $ultimo, 'email' => $email, 'telefone' => $phone, 'pode_ver' => $podeVer,
            'hire' => $admissaoData, 'contracted' => $contratados, 'id' => $id, 'est' => $estabelecimentoId]);
        if ($alterarPin) {
            $pdo->prepare('UPDATE colaboradores SET hash_pin=:hash, falhadas_pin_tentativas=0, pin_bloqueado_ate=NULL WHERE id=:id AND estabelecimento_id=:est')
                ->execute(['hash' => password_hash($dados['pin'], PASSWORD_DEFAULT), 'id' => $id, 'est' => $estabelecimentoId]);
        }
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'colaborador_atualizado', 'colaborador', $id, $changes);
        $pdo->commit();
    } catch (DomainRuleException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        api_erro($e->httpEstado, $e->erroCodigo, $e->getMessage());
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000' && (int)($e->errorInfo[1] ?? 0) === 1062) {
            api_erro(409, 'email_colaborador_existe', 'Já existe outro colaborador com esse email.');
        }
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    api_ok(['mensagem' => 'Colaborador atualizado.']);
}
if ($acao === 'desativar') {
    $id = positivo_inteiro($dados['id'] ?? null, 'id');
    $pdo->beginTransaction();
    try {
        // Usa o mesmo bloqueio do quiosque e das picagens manuais para impedir
        // que uma entrada seja criada enquanto o colaborador é desativado.
        $colaborador = bloquear_colaborador_para_planeamento($pdo, $estabelecimentoId, $id);
        if (!$colaborador) {
            throw new DomainRuleException('Colaborador não encontrado ou já inativo.', 'colaborador_nao_encontrado', 404);
        }
        $ativoPicagem = $pdo->prepare("SELECT ar.id FROM picagens ar JOIN turnos s ON s.id=ar.turno_id
            WHERE s.colaborador_id=:id AND ar.estabelecimento_id=:est AND ar.estado IN ('aberta','em_pausa','precisa_revisao')
            LIMIT 1 FOR UPDATE");
        $ativoPicagem->execute(['id' => $id, 'est' => $estabelecimentoId]);
        if ($ativoPicagem->fetchColumn()) {
            throw new DomainRuleException(
                'Não é possível desativar um colaborador com registo de trabalho em aberto ou por rever.',
                'picagem_aberta',
                409
            );
        }
        $pdo->prepare('UPDATE colaboradores SET ativo=0, aceita_trocas_turno=0, cessacao_data=COALESCE(cessacao_data, CURDATE()) WHERE id=:id AND estabelecimento_id=:est')
            ->execute(['id' => $id, 'est' => $estabelecimentoId]);
        $pdo->prepare("UPDATE turnos
            SET estado = 'cancelado', atualizado_por_gerente_id = :gerente
            WHERE colaborador_id = :id
                AND estabelecimento_id = :est
                AND estado = 'agendado'
                AND inicio_em > UTC_TIMESTAMP()")
            ->execute(['gerente' => $gerenteId, 'id' => $id, 'est' => $estabelecimentoId]);
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'colaborador_desativado', 'colaborador', $id);
        $pdo->commit();
    } catch (DomainRuleException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        api_erro($e->httpEstado, $e->erroCodigo, $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    api_ok(['mensagem' => 'Colaborador desativado; o histórico foi preservado.']);
}
if ($acao === 'reativar') {
    $id = positivo_inteiro($dados['id'] ?? null, 'id');
    try {
        reativar_colaborador($pdo, $estabelecimentoId, $gerenteId, $id);
    } catch (DomainRuleException $e) {
        api_erro($e->httpEstado, $e->erroCodigo, $e->getMessage());
    }
    api_ok(['mensagem' => 'Colaborador reativado.']);
}
api_erro(422, 'acao_invalida', 'A ação deve ser criar, atualizar, desativar ou reativar.');