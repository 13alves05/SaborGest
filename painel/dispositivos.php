<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';

$gerente = painel_exigir_gerente();
$pdo = db();
$estabelecimentoId = (int)$gerente['estabelecimento_id'];
$gerenteId = (int)$gerente['id'];
$erro = null;
$chaveGerada = null;
$mensagemChave = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    painel_verificar_csrf();
    $acao = (string)($_POST['acao'] ?? '');

    try {
        if ($acao === 'criar') {
            $nome = trim((string)($_POST['nome'] ?? ''));
            $chaveExistente = strtolower(trim((string)($_POST['chave_existente'] ?? '')));
            if ($nome === '' || strlen($nome) > 100 || preg_match('/[\\x00-\\x1F\\x7F]/', $nome)) {
                throw new InvalidArgumentException('Indica uma identificação válida, até 100 caracteres.');
            }

            $gerarNova = $chaveExistente === '';
            if ($gerarNova) {
                $chave = bin2hex(random_bytes(32));
            } elseif (preg_match('/^[a-f0-9]{64}$/D', $chaveExistente)) {
                $chave = $chaveExistente;
            } else {
                throw new InvalidArgumentException('A chave existente tem de conter 64 caracteres hexadecimais.');
            }
            $hash = hash('sha256', $chave);

            $pdo->beginTransaction();
            $existente = $pdo->prepare('SELECT id FROM quiosque_dispositivos WHERE chave_hash = :hash LIMIT 1 FOR UPDATE');
            $existente->execute(['hash' => $hash]);
            if ($existente->fetchColumn()) {
                throw new InvalidArgumentException('Esta chave já está registada. Não é necessário adicioná-la novamente.');
            }

            $inserir = $pdo->prepare('INSERT INTO quiosque_dispositivos
                (estabelecimento_id, nome, chave_hash, ativo, criado_por_gerente_id)
                VALUES (:estabelecimento, :nome, :hash, 1, :gerente)');
            $inserir->execute([
                'estabelecimento' => $estabelecimentoId,
                'nome' => $nome,
                'hash' => $hash,
                'gerente' => $gerenteId,
            ]);
            $dispositivoId = (int)$pdo->lastInsertId();
            registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null,
                'quiosque_dispositivo_criado', 'quiosque_dispositivo', $dispositivoId, ['nome' => $nome]);
            $pdo->commit();

            if ($gerarNova) {
                $chaveGerada = $chave;
                $mensagemChave = 'Dispositivo registado. Copia agora a chave para a aplicação Android; não voltará a ser apresentada.';
            } else {
                painel_aviso('success', 'Dispositivo registado com a chave existente. O tablet pode continuar a utilizar a mesma chave.');
                header('Location: dispositivos.php');
                exit;
            }
        } elseif ($acao === 'revogar') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) {
                throw new InvalidArgumentException('Dispositivo inválido.');
            }

            $pdo->beginTransaction();
            $consulta = $pdo->prepare('SELECT id, nome, ativo FROM quiosque_dispositivos
                WHERE id = :id AND estabelecimento_id = :estabelecimento LIMIT 1 FOR UPDATE');
            $consulta->execute(['id' => $id, 'estabelecimento' => $estabelecimentoId]);
            $dispositivo = $consulta->fetch();
            if (!$dispositivo) {
                throw new InvalidArgumentException('Dispositivo não encontrado.');
            }
            if ((int)$dispositivo['ativo'] === 1) {
                $atualizar = $pdo->prepare('UPDATE quiosque_dispositivos
                    SET ativo = 0, revogado_em = UTC_TIMESTAMP()
                    WHERE id = :id AND estabelecimento_id = :estabelecimento AND ativo = 1');
                $atualizar->execute(['id' => $id, 'estabelecimento' => $estabelecimentoId]);
                registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null,
                    'quiosque_dispositivo_revogado', 'quiosque_dispositivo', (int)$id,
                    ['nome' => (string)$dispositivo['nome']]);
            }
            $pdo->commit();
            painel_aviso('success', 'Dispositivo revogado. Os pedidos seguintes e as sessões iniciadas nesse tablet deixam de ser aceites.');
            header('Location: dispositivos.php');
            exit;
        } else {
            throw new InvalidArgumentException('A operação pedida não é válida.');
        }
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($excecao instanceof PDOException && (string)($excecao->errorInfo[0] ?? '') === '23000') {
            $erro = 'Esta chave já está associada a um dispositivo.';
        } else {
            $erro = $excecao instanceof InvalidArgumentException
                ? $excecao->getMessage()
                : 'Não foi possível guardar a alteração. Confirma a migração da tabela de dispositivos e tenta novamente.';
        }
    }
}

$consulta = $pdo->prepare('SELECT id, nome, ativo, criado_em, revogado_em
    FROM quiosque_dispositivos
    WHERE estabelecimento_id = :estabelecimento
    ORDER BY ativo DESC, nome ASC, id ASC');
$consulta->execute(['estabelecimento' => $estabelecimentoId]);
$dispositivos = $consulta->fetchAll();

function dispositivo_data_local(?string $valor): string
{
    if (!$valor) {
        return '—';
    }
    return (new DateTimeImmutable($valor, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Europe/Lisbon'))
        ->format('d/m/Y H:i');
}

painel_estrutura_inicio('Dispositivos');
?>

<?php if ($erro !== null): ?>
    <div class="notice error"><?= h($erro) ?></div>
<?php endif; ?>

<?php if ($chaveGerada !== null): ?>
    <section class="panel">
        <h2>Chave do novo dispositivo</h2>
        <p class="notice success"><?= h($mensagemChave) ?></p>
        <div class="field"><label for="chave_gerada">Chave do dispositivo (apresentada uma única vez)</label><input id="chave_gerada" type="text" value="<?= h($chaveGerada) ?>" readonly autocomplete="off" spellcheck="false"></div>
        <p class="muted small">Introduz esta chave na aplicação Android. O servidor guardou apenas o respetivo hash SHA-256. Se perderes esta chave, revoga o dispositivo e cria outro.</p>
    </section>
<?php endif; ?>

<section class="panel">
    <h2>Registar tablet ou telemóvel</h2>
    <p class="muted small">Cada aparelho deve ter uma chave própria. Deixa a chave existente vazia para gerar uma nova. Para migrar um tablet já configurado, cola a chave que ele utiliza atualmente, mantendo o acesso sem reconfigurar a aplicação.</p>
    <form method="post" action="dispositivos.php">
        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
        <input type="hidden" name="acao" value="criar">
        <div class="form-grid">
            <div class="field">
                <label for="nome">Identificação do dispositivo</label>
                <input id="nome" name="nome" maxlength="100" required placeholder="Ex.: Tablet do balcão">
            </div>
            <div class="field">
                <label for="chave_existente">Chave existente (opcional)</label>
                <input id="chave_existente" name="chave_existente" maxlength="64" autocomplete="off" spellcheck="false" placeholder="Vazia para gerar uma chave nova">
            </div>
        </div>
        <button class="button" type="submit">Registar dispositivo</button>
    </form>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Dispositivos registados</h2>
        <span class="muted small"><?= count($dispositivos) ?> registos</span>
    </div>
    <?php if (!$dispositivos): ?>
        <div class="empty">Ainda não existem dispositivos registados. Os tablets antigos podem continuar a funcionar através da configuração legada até serem migrados.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Dispositivo</th><th>Estado</th><th>Registado em</th><th>Revogado em</th><th>Ação</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dispositivos as $dispositivo): ?>
                        <tr>
                            <td><strong><?= h($dispositivo['nome']) ?></strong></td>
                            <td>
                                <?php if ((int)$dispositivo['ativo'] === 1): ?>
                                    <span class="estado fechada">Ativo</span>
                                <?php else: ?>
                                    <span class="estado anulada">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td><?= h(dispositivo_data_local($dispositivo['criado_em'])) ?></td>
                            <td><?= h(dispositivo_data_local($dispositivo['revogado_em'])) ?></td>
                            <td>
                                <?php if ((int)$dispositivo['ativo'] === 1): ?>
                                    <form method="post" class="inline-form" data-confirm="Revogar este dispositivo? Os pedidos seguintes e as sessões ativas deixarão de funcionar.">
                                        <input type="hidden" name="token_csrf" value="<?= h(painel_csrf_token()) ?>">
                                        <input type="hidden" name="acao" value="revogar">
                                        <input type="hidden" name="id" value="<?= (int)$dispositivo['id'] ?>">
                                        <button class="button button-danger button-small" type="submit">Revogar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted small">Chave revogada</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php painel_estrutura_fim(); ?>
