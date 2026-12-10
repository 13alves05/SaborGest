<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/_arranque.php';

exigir_http_metodo(['GET']);
exigir_quiosque_dispositivo();

$pdo = api_database();
$estabelecimentoId = configurado_quiosque_estabelecimento_id($pdo);

$instrucao = $pdo->prepare(
    "SELECT e.id, e.colaborador_codigo, e.primeiro_nome, e.ultimo_nome
     FROM colaboradores e JOIN estabelecimentos s ON s.id = e.estabelecimento_id
     WHERE e.estabelecimento_id = :estabelecimento AND e.ativo = 1 AND s.ativo = 1
     ORDER BY e.primeiro_nome, e.ultimo_nome"
);
$instrucao->execute(['estabelecimento' => $estabelecimentoId]);

$colaboradores = array_map(static fn(array $e): array => [
    'id' => (int) $e['id'],
    'colaborador_codigo' => $e['colaborador_codigo'],
    'nome' => trim($e['primeiro_nome'] . ' ' . $e['ultimo_nome']),
], $instrucao->fetchAll());

api_ok(['colaboradores' => $colaboradores]);