<?php
declare(strict_types=1);

/** Cria uma notificação interna para um colaborador dentro da transação da operação de horário. */
function criar_notificacao_colaborador(
    PDO $pdo,
    int $estabelecimentoId,
    int $colaboradorId,
    string $tipo,
    string $titulo,
    string $mensagem,
    ?int $turnoId = null
): void {
    $tiposPermitidos = [
        'turno_atribuido',
        'turno_atualizado',
        'turno_retirado',
        'turno_cancelado',
        'troca_aprovada',
        'troca_rejeitada',
    ];
    if (!in_array($tipo, $tiposPermitidos, true)) {
        throw new InvalidArgumentException('Tipo de notificação inválido.');
    }
    if ($estabelecimentoId < 1 || $colaboradorId < 1 || trim($titulo) === '' || trim($mensagem) === '') {
        throw new InvalidArgumentException('Os dados da notificação são inválidos.');
    }

    $instrucao = $pdo->prepare('INSERT INTO notificacoes_colaboradores
        (estabelecimento_id, colaborador_id, turno_id, tipo, titulo, mensagem)
        VALUES (:estabelecimento, :colaborador, :turno, :tipo, :titulo, :mensagem)');
    $instrucao->execute([
        'estabelecimento' => $estabelecimentoId,
        'colaborador' => $colaboradorId,
        'turno' => $turnoId,
        'tipo' => $tipo,
        'titulo' => mb_substr(trim($titulo), 0, 120),
        'mensagem' => mb_substr(trim($mensagem), 0, 500),
    ]);
}

/** Formata um intervalo UTC para a mensagem apresentada ao colaborador. */
function intervalo_turno_notificacao(string $inicioUtc, string $fimUtc): string
{
    $utc = new DateTimeZone('UTC');
    $local = new DateTimeZone('Europe/Lisbon');
    $inicio = (new DateTimeImmutable($inicioUtc, $utc))->setTimezone($local);
    $fim = (new DateTimeImmutable($fimUtc, $utc))->setTimezone($local);
    return $inicio->format('d/m/Y') . ', ' . $inicio->format('H:i') . '–' . $fim->format('H:i');
}
