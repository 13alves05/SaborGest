<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';
exigir_http_metodo(['GET', 'POST']);
$reivindicacoes = exigir_colaborador();
$colaboradorId = (int)($reivindicacoes['colaborador_id'] ?? $reivindicacoes['sub'] ?? 0);
$estabelecimentoId = selecionado_estabelecimento_id($reivindicacoes);
$pdo = api_database();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $soNaoLidas = (string)($_GET['nao_lidas'] ?? '') === '1';
    $sql = 'SELECT id, tipo, titulo, mensagem, turno_id, criado_em, lida_em
        FROM notificacoes_colaboradores
        WHERE estabelecimento_id = :estabelecimento AND colaborador_id = :colaborador';
    if ($soNaoLidas) {
        $sql .= ' AND lida_em IS NULL';
    }
    $sql .= ' ORDER BY criado_em DESC, id DESC LIMIT 50';
    $instrucao = $pdo->prepare($sql);
    $instrucao->execute(['estabelecimento' => $estabelecimentoId, 'colaborador' => $colaboradorId]);
    $linhas = $instrucao->fetchAll();
    foreach ($linhas as &$linha) {
        $linha['id'] = (int)$linha['id'];
        $linha['turno_id'] = $linha['turno_id'] !== null ? (int)$linha['turno_id'] : null;
        $linha['criado_em'] = utc_datahora_ate_iso($linha['criado_em']);
        $linha['lida_em'] = $linha['lida_em'] !== null ? utc_datahora_ate_iso($linha['lida_em']) : null;
    }
    unset($linha);
    $contagem = $pdo->prepare('SELECT COUNT(*) FROM notificacoes_colaboradores
        WHERE estabelecimento_id = :estabelecimento AND colaborador_id = :colaborador AND lida_em IS NULL');
    $contagem->execute(['estabelecimento' => $estabelecimentoId, 'colaborador' => $colaboradorId]);
    api_ok(['notificacoes' => $linhas, 'nao_lidas' => (int)$contagem->fetchColumn()]);
}

$dados = json_entrada();
$acao = (string)($dados['acao'] ?? '');
if ($acao === 'marcar_lida') {
    $id = positivo_inteiro($dados['id'] ?? null, 'id');
    $instrucao = $pdo->prepare('UPDATE notificacoes_colaboradores
        SET lida_em = UTC_TIMESTAMP()
        WHERE id = :id AND estabelecimento_id = :estabelecimento
          AND colaborador_id = :colaborador AND lida_em IS NULL');
    $instrucao->execute(['id' => $id, 'estabelecimento' => $estabelecimentoId, 'colaborador' => $colaboradorId]);
    api_ok(['mensagem' => 'Notificação atualizada.', 'alterada' => $instrucao->rowCount() === 1]);
}
if ($acao === 'marcar_todas_lidas') {
    $instrucao = $pdo->prepare('UPDATE notificacoes_colaboradores
        SET lida_em = UTC_TIMESTAMP()
        WHERE estabelecimento_id = :estabelecimento AND colaborador_id = :colaborador AND lida_em IS NULL');
    $instrucao->execute(['estabelecimento' => $estabelecimentoId, 'colaborador' => $colaboradorId]);
    api_ok(['mensagem' => 'Notificações atualizadas.', 'alteradas' => $instrucao->rowCount()]);
}
api_erro(422, 'acao_invalida', 'A ação deve ser marcar_lida ou marcar_todas_lidas.');
