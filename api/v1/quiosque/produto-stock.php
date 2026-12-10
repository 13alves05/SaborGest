<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';

exigir_http_metodo(['GET']);

$reivindicacoes = exigir_colaborador();
$colaboradorId = (int) ($reivindicacoes['colaborador_id'] ?? $reivindicacoes['sub'] ?? 0);
$estabelecimentoId = selecionado_estabelecimento_id($reivindicacoes);
$pdo = api_database();

$valorCodigoBarras = $_GET['codigo_barras'] ?? '';
if (!is_string($valorCodigoBarras)) {
    api_erro(422, 'codigo_barras_invalido', 'O código de barras tem de ser texto.');
}
$codigoBarras = trim($valorCodigoBarras);

if (
    $codigoBarras === ''
    || mb_strlen($codigoBarras) > 80
    || preg_match('/[\x00-\x1F\x7F]/', $codigoBarras)
) {
    api_erro(422, 'codigo_barras_invalido', 'Indique um código de barras válido (máximo de 80 caracteres).');
}

// Confirma que a sessão continua associada a um colaborador ativo no estabelecimento do JWT.
$colaboradorInstrucao = $pdo->prepare(
    'SELECT id FROM colaboradores
     WHERE id = :colaborador
       AND estabelecimento_id = :estabelecimento
       AND ativo = 1
     LIMIT 1'
);
$colaboradorInstrucao->execute([
    'colaborador' => $colaboradorId,
    'estabelecimento' => $estabelecimentoId,
]);

if (!$colaboradorInstrucao->fetchColumn()) {
    api_erro(403, 'colaborador_nao_autorizado', 'A sessão já não está autorizada para consultar o stock.');
}

$instrucao = $pdo->prepare(
    'SELECT codigo_barras, nome, categoria, unidade, quantidade, minimo_quantidade
     FROM stock_produtos
     WHERE estabelecimento_id = :estabelecimento
       AND CAST(codigo_barras AS BINARY) = CAST(:codigo_barras AS BINARY)
       AND ativo = 1
     LIMIT 1'
);
$instrucao->execute([
    'estabelecimento' => $estabelecimentoId,
    'codigo_barras' => $codigoBarras,
]);

$produto = $instrucao->fetch();

if ($produto) {
    $produto['quantidade'] = (float) $produto['quantidade'];
    $produto['minimo_quantidade'] = (float) $produto['minimo_quantidade'];
    $produto['stock_baixo'] = $produto['quantidade'] <= $produto['minimo_quantidade'];
}

api_ok([
    'codigo_barras' => $codigoBarras,
    'encontrado' => $produto !== false,
    'produtos' => $produto ? [$produto] : [],
]);
