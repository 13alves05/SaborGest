<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';

$gerente = painel_exigir_gerente();
$pdo = db();
$estabelecimentoId = (int)$gerente['estabelecimento_id'];
$erro = null;

$editarId = filter_input(
    INPUT_GET,
    'edit',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: null;
$emEdicao = null;

if ($editarId) {
    $instrucao = $pdo->prepare(
        'SELECT *
         FROM colaboradores
         WHERE id = :id AND estabelecimento_id = :est'
    );
    $instrucao->execute([
        'id' => $editarId,
        'est' => $estabelecimentoId,
    ]);
    $emEdicao = $instrucao->fetch();

    if (!$emEdicao) {
        painel_aviso('error', 'Colaborador não encontrado.');
        header('Location: colaboradores.php');
        exit;
    }
}

// Trata a criação, edição e desativação de colaboradores.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    painel_verificar_csrf();
    $acao = (string)($_POST['acao'] ?? '');

    try {
        if ($acao === 'criar' || $acao === 'atualizar') {
            $id = $acao === 'atualizar' ? (int)($_POST['id'] ?? 0) : 0;
            $codigo = strtoupper(trim((string)($_POST['colaborador_codigo'] ?? '')));
            $primeiroNome = trim((string)($_POST['primeiro_nome'] ?? ''));
            $ultimoNome = trim((string)($_POST['ultimo_nome'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['telefone'] ?? ''));
            $admissaoData = trim((string)($_POST['admissao_data'] ?? ''));
            $pin = (string)($_POST['pin'] ?? '');
            $contrato = trim((string)($_POST['contratados_semanais_minutos'] ?? ''));
            $podeVerHorario = isset($_POST['pode_ver_proprio_horario']) ? 1 : 0;

            if ($acao === 'criar' && !preg_match('/^\d{6}$/', $pin)) {
                throw new InvalidArgumentException('O PIN inicial tem de conter seis dígitos.');
            }

            if ($acao === 'atualizar' && $pin !== '' && !preg_match('/^\d{6}$/', $pin)) {
                throw new InvalidArgumentException('O novo PIN tem de conter seis dígitos.');
            }

            if (!preg_match('/^[A-Z0-9._-]{2,24}$/', $codigo)) {
                throw new InvalidArgumentException(
                    'O código deve ter 2 a 24 letras, números, ponto, hífen ou underscore.'
                );
            }

            if (
                $primeiroNome === ''
                || strlen($primeiroNome) > 80
                || $ultimoNome === ''
                || strlen($ultimoNome) > 100
            ) {
                throw new InvalidArgumentException('Indique o nome e apelido.');
            }

            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('O email não é válido.');
            }

            if ($admissaoData !== '') {
                $dados = DateTimeImmutable::createFromFormat('!Y-m-d', $admissaoData);

                if (!$dados || $dados->format('Y-m-d') !== $admissaoData) {
                    throw new InvalidArgumentException('Data de admissão inválida.');
                }
            } else {
                $admissaoData = null;
            }

            if ($contrato !== '') {
                if (!ctype_digit($contrato) || (int)$contrato > 10080) {
                    throw new InvalidArgumentException('Minutos semanais contratados inválidos.');
                }

                $contrato = (int)$contrato;
            } else {
                $contrato = null;
            }

            if ($acao === 'criar') {
                $duplicate = $pdo->prepare(
                    'SELECT id
                     FROM colaboradores
                     WHERE estabelecimento_id = :est AND colaborador_codigo = :codigo'
                );
                $duplicate->execute([
                    'est' => $estabelecimentoId,
                    'codigo' => $codigo,
                ]);

                if ($duplicate->fetchColumn()) {
                    throw new InvalidArgumentException(
                        'Já existe um colaborador com esse código.'
                    );
                }

                $pdo->beginTransaction();
                try {
                    $instrucao = $pdo->prepare(
                        'INSERT INTO colaboradores (
                            estabelecimento_id,
                            colaborador_codigo,
                            primeiro_nome,
                            ultimo_nome,
                            email,
                            telefone,
                            admissao_data,
                            contratados_semanais_minutos,
                            hash_pin,
                            pode_ver_proprio_horario,
                            criado_por_gerente_id
                        ) VALUES (
                            :est,
                            :codigo,
                            :first,
                            :last,
                            :email,
                            :telefone,
                            :hire,
                            :contract,
                            :pin,
                            :canview,
                            :gerente
                        )'
                    );
                    $instrucao->execute([
                        'est' => $estabelecimentoId,
                        'codigo' => $codigo,
                        'first' => $primeiroNome,
                        'last' => $ultimoNome,
                        'email' => $email ?: null,
                        'telefone' => $phone ?: null,
                        'hire' => $admissaoData,
                        'contract' => $contrato,
                        'pin' => password_hash($pin, PASSWORD_DEFAULT),
                        'canview' => $podeVerHorario,
                        'gerente' => $gerente['id'],
                    ]);

                    $id = (int)$pdo->lastInsertId();
                    registo_auditoria(
                        $pdo,
                        'gerente',
                        $estabelecimentoId,
                        $gerente['id'],
                        null,
                        'colaborador_criado',
                        'colaborador',
                        $id,
                        ['codigo' => $codigo]
                    );
                    $pdo->commit();
                } catch (Throwable $excecao) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $excecao;
                }
                painel_aviso('success', 'Colaborador criado.');
            } else {
                $pdo->beginTransaction();
                try {
                    // O bloqueio serializa alterações de perfil/PIN com o início de sessão do quiosque.
                    $verificar = $pdo->prepare(
                        'SELECT admissao_data, contratados_semanais_minutos, cessacao_data
                         FROM colaboradores
                         WHERE id = :id AND estabelecimento_id = :est
                         FOR UPDATE'
                    );
                    $verificar->execute([
                        'id' => $id,
                        'est' => $estabelecimentoId,
                    ]);
                    $anterior = $verificar->fetch();

                    if (!$anterior) {
                        throw new InvalidArgumentException('Colaborador não encontrado.');
                    }
                    if ($admissaoData !== null && $anterior['cessacao_data'] !== null && $admissaoData > $anterior['cessacao_data']) {
                        throw new InvalidArgumentException('A data de admissão não pode ser posterior à data de saída.');
                    }

                    // As alterações ficam registadas e só afetam validações futuras.
                    $contractChanges = [];
                    if ((string)$anterior['admissao_data'] !== (string)$admissaoData) {
                        $contractChanges['admissao_data'] = ['antes' => $anterior['admissao_data'], 'depois' => $admissaoData];
                    }
                    if ((string)$anterior['contratados_semanais_minutos'] !== (string)$contrato) {
                        $contractChanges['contratados_semanais_minutos'] = [
                            'antes' => $anterior['contratados_semanais_minutos'],
                            'depois' => $contrato,
                        ];
                    }

                    $instrucao = $pdo->prepare(
                        'UPDATE colaboradores
                         SET colaborador_codigo = :codigo,
                             primeiro_nome = :first,
                             ultimo_nome = :last,
                             email = :email,
                             telefone = :telefone,
                             admissao_data = :hire,
                             contratados_semanais_minutos = :contract,
                             pode_ver_proprio_horario = :canview
                         WHERE id = :id AND estabelecimento_id = :est'
                    );
                    $instrucao->execute([
                        'codigo' => $codigo,
                        'first' => $primeiroNome,
                        'last' => $ultimoNome,
                        'email' => $email ?: null,
                        'telefone' => $phone ?: null,
                        'hire' => $admissaoData,
                        'contract' => $contrato,
                        'canview' => $podeVerHorario,
                        'id' => $id,
                        'est' => $estabelecimentoId,
                    ]);

                    if ($pin !== '') {
                        $pdo->prepare(
                            'UPDATE colaboradores
                             SET hash_pin = :pin,
                                 falhadas_pin_tentativas = 0,
                                 pin_bloqueado_ate = NULL
                             WHERE id = :id AND estabelecimento_id = :est'
                        )->execute([
                            'pin' => password_hash($pin, PASSWORD_DEFAULT),
                            'id' => $id,
                            'est' => $estabelecimentoId,
                        ]);
                    }

                    registo_auditoria(
                        $pdo,
                        'gerente',
                        $estabelecimentoId,
                        $gerente['id'],
                        null,
                        'colaborador_atualizado',
                        'colaborador',
                        $id,
                        $contractChanges
                    );
                    $pdo->commit();
                } catch (Throwable $excecao) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $excecao;
                }
                painel_aviso('success', 'Dados do colaborador atualizados.');
            }

            header('Location: colaboradores.php');
            exit;
        }

        if ($acao === 'reativar') {
            try {
                reativar_colaborador($pdo, $estabelecimentoId, (int)$gerente['id'], (int)($_POST['id'] ?? 0));
                painel_aviso('success', 'Colaborador reativado.');
            } catch (DomainRuleException $e) {
                painel_aviso('error', $e->getMessage());
            }
            header('Location: colaboradores.php');
            exit;
        }

        if ($acao === 'desativar') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            try {
                // Partilha o bloqueio por colaborador com o quiosque e as picagens manuais.
                $colaborador = bloquear_colaborador_para_planeamento($pdo, $estabelecimentoId, $id);
                if (!$colaborador) {
                    throw new InvalidArgumentException('Colaborador não encontrado ou já inativo.');
                }

                $abertaPicagem = $pdo->prepare(
                    "SELECT ar.id
                     FROM picagens ar
                     JOIN turnos s ON s.id = ar.turno_id
                     WHERE s.colaborador_id = :id
                       AND ar.estabelecimento_id = :est
                       AND ar.estado IN ('aberta', 'em_pausa', 'precisa_revisao')
                     LIMIT 1 FOR UPDATE"
                );
                $abertaPicagem->execute([
                    'id' => $id,
                    'est' => $estabelecimentoId,
                ]);

                if ($abertaPicagem->fetchColumn()) {
                    throw new InvalidArgumentException(
                        'Não é possível desativar quem tem uma picagem em aberto ou por rever.'
                    );
                }

                $instrucao = $pdo->prepare(
                    'UPDATE colaboradores
                     SET ativo = 0,
                         aceita_trocas_turno = 0,
                         cessacao_data = COALESCE(cessacao_data, CURDATE())
                     WHERE id = :id AND estabelecimento_id = :est'
                );
                $instrucao->execute([
                    'id' => $id,
                    'est' => $estabelecimentoId,
                ]);

                $pdo->prepare(
                    "UPDATE turnos
                     SET estado = 'cancelado',
                         atualizado_por_gerente_id = :gerente
                     WHERE colaborador_id = :id
                       AND estabelecimento_id = :est
                       AND estado = 'agendado'
                       AND inicio_em > UTC_TIMESTAMP()"
                )->execute([
                    'gerente' => $gerente['id'],
                    'id' => $id,
                    'est' => $estabelecimentoId,
                ]);

                registo_auditoria(
                    $pdo,
                    'gerente',
                    $estabelecimentoId,
                    $gerente['id'],
                    null,
                    'colaborador_desativado',
                    'colaborador',
                    $id
                );
                $pdo->commit();
            } catch (Throwable $excecao) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $excecao;
            }
            painel_aviso('success', 'Colaborador desativado. O histórico foi preservado.');
            header('Location: colaboradores.php');
            exit;
        }

        throw new InvalidArgumentException('Ação desconhecida.');
    } catch (Throwable $excecao) {
        $isDuplicate = $excecao instanceof PDOException
            && (int)($excecao->errorInfo[1] ?? 0) === 1062;
        if ($isDuplicate) {
            http_response_code(409);
            $erro = 'Já existe um colaborador com esse código ou email.';
        } elseif ($excecao instanceof InvalidArgumentException) {
            $erro = $excecao->getMessage();
        } else {
            error_log('[SaborGest employees] ' . $excecao->getMessage());
            $erro = 'Não foi possível guardar os dados.';
        }
    }
}

// Aplica os filtros à lista sem alterar os dados dos colaboradores.
$consulta = trim((string)($_GET['q'] ?? ''));
$incluirInativo = isset($_GET['all']);
$sql = 'SELECT * FROM colaboradores WHERE estabelecimento_id = :est';
$parametros = ['est' => $estabelecimentoId];

if (!$incluirInativo) {
    $sql .= ' AND ativo = 1';
}

if ($consulta !== '') {
    $sql .= ' AND (
        colaborador_codigo LIKE :q1
        OR primeiro_nome LIKE :q2
        OR ultimo_nome LIKE :q3
        OR email LIKE :q4
    )';

    $escapedQuery = '%' . str_replace(
        ['%', '_'],
        ['\\%', '\\_'],
        $consulta
    ) . '%';

    $parametros['q1'] = $escapedQuery;
    $parametros['q2'] = $escapedQuery;
    $parametros['q3'] = $escapedQuery;
    $parametros['q4'] = $escapedQuery;
}

$sql .= ' ORDER BY ativo DESC, ultimo_nome, primeiro_nome';
$instrucao = $pdo->prepare($sql);
$instrucao->execute($parametros);
$colaboradores = $instrucao->fetchAll();

if ($emEdicao) {
    $formulario = $emEdicao;
} else {
    $formulario = [
        'id' => '',
        'colaborador_codigo' => '',
        'primeiro_nome' => '',
        'ultimo_nome' => '',
        'email' => '',
        'telefone' => '',
        'admissao_data' => '',
        'contratados_semanais_minutos' => '',
        'pode_ver_proprio_horario' => 1,
    ];
}

painel_estrutura_inicio('Colaboradores');
?>

<?php if ($erro): ?>
    <div class="notice error"><?= h($erro) ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <h2><?= $emEdicao ? 'Editar colaborador' : 'Adicionar colaborador' ?></h2>
        <?php if ($emEdicao): ?>
            <a class="button button-quiet button-small" href="colaboradores.php">Cancelar edição</a>
        <?php endif; ?>
    </div>

    <form
        method="post"
        action="colaboradores.php<?= $emEdicao ? '?edit=' . (int)$emEdicao['id'] : '' ?>"
    >
        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
        <input type="hidden" name="acao" value="<?= $emEdicao ? 'atualizar' : 'criar' ?>">
        <?php if ($emEdicao): ?>
            <input type="hidden" name="id" value="<?= h($emEdicao['id']) ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <label for="colaborador_codigo">Código interno</label>
                <input
                    id="colaborador_codigo"
                    name="colaborador_codigo"
                    required
                    maxlength="24"
                    value="<?= h($formulario['colaborador_codigo']) ?>"
                    <?= $emEdicao ? 'readonly' : '' ?>
                >
            </div>

            <div class="field">
                <label for="pin">
                    PIN de 6 dígitos
                    <?= $emEdicao ? '(deixar vazio para manter)' : 'inicial' ?>
                </label>
                <input
                    id="pin"
                    name="pin"
                    type="password"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    <?= $emEdicao ? '' : 'required' ?>
                    autocomplete="new-password"
                >
            </div>

            <div class="field">
                <label for="primeiro_nome">Nome</label>
                <input
                    id="primeiro_nome"
                    name="primeiro_nome"
                    required
                    maxlength="80"
                    value="<?= h($formulario['primeiro_nome']) ?>"
                >
            </div>

            <div class="field">
                <label for="ultimo_nome">Apelido</label>
                <input
                    id="ultimo_nome"
                    name="ultimo_nome"
                    required
                    maxlength="100"
                    value="<?= h($formulario['ultimo_nome']) ?>"
                >
            </div>

            <div class="field">
                <label for="email">Email (opcional)</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    maxlength="190"
                    value="<?= h($formulario['email']) ?>"
                >
            </div>

            <div class="field">
                <label for="telefone">Telefone (opcional)</label>
                <input
                    id="telefone"
                    name="telefone"
                    maxlength="32"
                    value="<?= h($formulario['telefone']) ?>"
                >
            </div>

            <div class="field">
                <label for="admissao_data">Data de admissão</label>
                <input
                    id="admissao_data"
                    name="admissao_data"
                    type="date"
                    value="<?= h($formulario['admissao_data']) ?>"
                >
            </div>

            <div class="field">
                <label for="contratados_semanais_minutos">Minutos contratados por semana</label>
                <input
                    id="contratados_semanais_minutos"
                    name="contratados_semanais_minutos"
                    type="number"
                    min="0"
                    max="10080"
                    value="<?= h($formulario['contratados_semanais_minutos']) ?>"
                >
                <span class="muted small">
                    Opcional; não é usado para declarar horas extra legais.
                </span>
            </div>

            <div class="field full">
                <label>
                    <input
                        type="checkbox"
                        name="pode_ver_proprio_horario"
                        value="1"
                        <?= !empty($formulario['pode_ver_proprio_horario']) ? 'checked' : '' ?>
                    >
                    Pode consultar o próprio horário no quiosque
                </label>
            </div>
        </div>

        <div class="form-actions">
            <button class="button" type="submit">
                <?= $emEdicao ? 'Guardar alterações' : 'Criar colaborador' ?>
            </button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Equipa</h2>
        <span class="muted small"><?= count($colaboradores) ?> registos</span>
    </div>

    <form method="get" class="toolbar">
        <div class="field">
            <label for="q">Pesquisar</label>
            <input
                id="q"
                name="q"
                value="<?= h($consulta) ?>"
                placeholder="Nome, código ou email"
            >
        </div>
        <label class="small">
            <input
                type="checkbox"
                name="all"
                value="1"
                <?= $incluirInativo ? 'checked' : '' ?>
            >
            Incluir inativos
        </label>
        <button class="button button-quiet" type="submit">Filtrar</button>
    </form>

    <?php if (!$colaboradores): ?>
        <div class="empty">Não foram encontrados colaboradores.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Colaborador</th>
                        <th>Contacto</th>
                        <th>Estado</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($colaboradores as $colaborador): ?>
                        <tr>
                            <td><?= h($colaborador['colaborador_codigo']) ?></td>
                            <td>
                                <strong>
                                    <?= h($colaborador['primeiro_nome'] . ' ' . $colaborador['ultimo_nome']) ?>
                                </strong>
                                <div class="muted small">
                                    Admissão:
                                    <?= h(
                                        $colaborador['admissao_data']
                                            ? date('d/m/Y', strtotime($colaborador['admissao_data']))
                                            : '-'
                                    ) ?>
                                    <div class="muted small">
                                        Trocas: <?= (!empty($colaborador['ativo']) && !empty($colaborador['aceita_trocas_turno'])) ? 'aceita pedidos' : 'não disponibiliza turnos' ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?= h($colaborador['email'] ?: '-') ?>
                                <div class="muted small"><?= h($colaborador['telefone'] ?: '') ?></div>
                            </td>
                            <td>
                                <span class="estado <?= $colaborador['ativo'] ? 'aprovado' : 'cancelado' ?>">
                                    <?= $colaborador['ativo'] ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td>
                                <div class="list-actions">
                                    <a
                                        class="button button-quiet button-small"
                                        href="colaboradores.php?edit=<?= (int)$colaborador['id'] ?>"
                                    >
                                        Editar
                                    </a>

                                    <?php if ($colaborador['ativo']): ?>
                                        <form
                                            method="post"
                                            class="inline-form"
                                            data-confirm="Desativar este colaborador? O histórico será preservado."
                                        >
                                            <input
                                                type="hidden"
                                                name="token_csrf"
                                                value="<?= h(painel_csrf_token()) ?>"
                                            >
                                            <input type="hidden" name="acao" value="desativar">
                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$colaborador['id'] ?>"
                                            >
                                            <button class="button button-danger button-small" type="submit">
                                                Desativar
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" class="inline-form" data-confirm="Reativar este colaborador?">
                                            <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
                                            <input type="hidden" name="acao" value="reativar">
                                            <input type="hidden" name="id" value="<?= (int)$colaborador['id'] ?>">
                                            <button class="button button-small" type="submit">Reativar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php painel_estrutura_fim(); ?>
