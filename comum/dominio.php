<?php
declare(strict_types=1);

require_once __DIR__ . '/auxiliares.php';

// Limites das picagens. A janela de entrada (2 h antes do turno) está em documentacao/regras-negocio.md;
// a tolerância da saída usa o mesmo valor, para as duas pontas do turno serem tratadas da mesma forma.
const MAX_ATTENDANCE_SECONDS = 18 * 3600;
const CLOCK_OUT_TOLERANCE_SECONDS = 2 * 3600;

// Condição SQL dos registos que impedem uma nova entrada: abertos, em pausa, ou
// pendentes de revisão por falta de saída. Uma saída tardia já tem hora de saída e não bloqueia.
const SQL_ATTENDANCE_BLOCKING = "(ar.estado IN ('aberta','em_pausa') OR (ar.estado = 'precisa_revisao' AND ar.saida_em IS NULL))";

/** Bloqueia a linha do colaborador ativo para serializar operações que dependem do seu estado. */
function bloquear_colaborador_para_planeamento(PDO $pdo, int $estabelecimentoId, int $colaboradorId): ?array
{
    $instrucao = $pdo->prepare('SELECT * FROM colaboradores
        WHERE id = :colaborador AND estabelecimento_id = :estabelecimento AND ativo = 1
        LIMIT 1 FOR UPDATE');
    $instrucao->execute(['colaborador' => $colaboradorId, 'estabelecimento' => $estabelecimentoId]);
    $colaborador = $instrucao->fetch();
    return $colaborador ?: null;
}

function turno_tem_sobreposicao(PDO $pdo, int $estabelecimentoId, int $colaboradorId, string $inicioEm, string $fimEm, ?int $excluirTurnoId = null): bool
{
    // Dois intervalos sobrepõem-se se um começar antes de o outro terminar e acabar depois de o outro começar.
    $sql = "SELECT id FROM turnos
            WHERE estabelecimento_id = :est AND colaborador_id = :colaborador AND estado = 'agendado'
              AND inicio_em < :ends AND fim_em > :starts";
    $parametros = ['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'ends' => $fimEm, 'starts' => $inicioEm];
    if ($excluirTurnoId !== null) {
        $sql .= ' AND id <> :excluir_id';
        $parametros['excluir_id'] = $excluirTurnoId;
    }
    $sql .= ' LIMIT 1';
    $instrucao = $pdo->prepare($sql);
    $instrucao->execute($parametros);
    return (bool)$instrucao->fetchColumn();
}

function tem_picagem(PDO $pdo, int $turnoId): bool
{
    // Mesmo um registo anulado fica no histórico; não reutilizo o turno para não perder a ligação ao registo antigo.
    $instrucao = $pdo->prepare('SELECT id FROM picagens WHERE turno_id = :turno LIMIT 1');
    $instrucao->execute(['turno' => $turnoId]);
    return (bool)$instrucao->fetchColumn();
}

function trabalhados_minutos(PDO $pdo, int $picagemId): ?int
{
    // Só conto registos fechados. Os que ainda precisam de revisão aparecem como pendências no relatório.
    $instrucao = $pdo->prepare("SELECT ar.entrada_em, ar.saida_em, ar.estado, s.naoremunerada_pausa_minutos, e.controla_pausas
        FROM picagens ar JOIN turnos s ON s.id=ar.turno_id
        JOIN estabelecimentos e ON e.id=ar.estabelecimento_id WHERE ar.id=:id");
    $instrucao->execute(['id' => $picagemId]);
    $registo = $instrucao->fetch();
    if (!$registo || $registo['estado'] !== 'fechada' || !$registo['saida_em']) {
        return null;
    }
    $grossSegundos = strtotime($registo['saida_em'] . ' UTC') - strtotime($registo['entrada_em'] . ' UTC');
    // Somar segundos antes de converter para minutos evita truncar cada pausa isoladamente.
    if ((int)$registo['controla_pausas'] === 1) {
        $pausaInstrucao = $pdo->prepare('SELECT COALESCE(SUM(TIMESTAMPDIFF(SECOND, iniciado_em, terminado_em)), 0)
            FROM pausas_picagem WHERE registo_picagem_id = :id AND terminado_em IS NOT NULL');
        $pausaInstrucao->execute(['id' => $picagemId]);
        $pausaSegundos = (int)$pausaInstrucao->fetchColumn();
    } else {
        $pausaSegundos = (int)$registo['naoremunerada_pausa_minutos'] * 60;
    }
    return (int)floor(max(0, $grossSegundos - $pausaSegundos) / 60);
}

/**
 * Valida que os intervalos de pausas legadas permanecem dentro das horas reais da picagem.
 * Uma saída não pode fechar a picagem enquanto existir uma pausa sem hora de fim.
 */
function validar_intervalo_picagem_pausas(PDO $pdo, int $picagemId, string $entradaEm, ?string $saidaEm): void
{
    $instrucao = $pdo->prepare('SELECT iniciado_em, terminado_em
        FROM pausas_picagem
        WHERE registo_picagem_id = :picagem
        ORDER BY iniciado_em
        FOR UPDATE');
    $instrucao->execute(['picagem' => $picagemId]);
    $entradaTimestamp = strtotime($entradaEm . ' UTC');
    $saidaTimestamp = $saidaEm !== null ? strtotime($saidaEm . ' UTC') : null;

    foreach ($instrucao->fetchAll() as $pausa) {
        $inicioTimestamp = strtotime((string)$pausa['iniciado_em'] . ' UTC');
        $fimTimestamp = $pausa['terminado_em'] !== null
            ? strtotime((string)$pausa['terminado_em'] . ' UTC')
            : null;

        if ($inicioTimestamp < $entradaTimestamp) {
            throw new DomainRuleException(
                'A entrada não pode ficar depois do início de uma pausa já registada.',
                'intervalo_pausa_invalido'
            );
        }
        if ($fimTimestamp !== null && $fimTimestamp < $inicioTimestamp) {
            throw new DomainRuleException(
                'O fim de uma pausa não pode ser anterior ao seu início.',
                'intervalo_pausa_invalido'
            );
        }
        if ($saidaTimestamp !== null) {
            if ($fimTimestamp === null) {
                throw new DomainRuleException(
                    'Termine a pausa antes de registar a saída.',
                    'pausa_ainda_aberta',
                    409
                );
            }
            if ($inicioTimestamp > $saidaTimestamp || $fimTimestamp > $saidaTimestamp) {
                throw new DomainRuleException(
                    'A saída não pode ficar antes do fim de uma pausa registada.',
                    'intervalo_pausa_invalido'
                );
            }
        }
    }
}

function garantir_colaborador_pertence(PDO $pdo, int $colaboradorId, int $estabelecimentoId): array
{
    $instrucao = $pdo->prepare('SELECT * FROM colaboradores WHERE id = :id AND estabelecimento_id = :est LIMIT 1');
    $instrucao->execute(['id' => $colaboradorId, 'est' => $estabelecimentoId]);
    $colaborador = $instrucao->fetch();
    if (!$colaborador) {
        api_erro(404, 'colaborador_nao_encontrado', 'Colaborador não encontrado.');
    }
    return $colaborador;
}

function garantir_gerente_estabelecimento(PDO $pdo, int $gerenteId, int $estabelecimentoId): void
{
    $instrucao = $pdo->prepare('SELECT 1 FROM gerentes_estabelecimentos ae
        JOIN gerentes au ON au.id = ae.gerente_id AND au.empresa_id = ae.empresa_id
        JOIN estabelecimentos e ON e.id = ae.estabelecimento_id AND e.empresa_id = ae.empresa_id
        JOIN empresas c ON c.id = ae.empresa_id
        WHERE ae.gerente_id = :gerente AND ae.estabelecimento_id = :est
          AND au.ativo = 1 AND e.ativo = 1 AND c.ativo = 1 LIMIT 1');
    $instrucao->execute(['gerente' => $gerenteId, 'est' => $estabelecimentoId]);
    if (!$instrucao->fetchColumn()) {
        api_erro(403, 'estabelecimento_proibido', 'Não tem acesso a este estabelecimento.');
    }
}


function configurado_quiosque_estabelecimento_id(PDO $pdo): int
{
    // O tablet pertence a um único estabelecimento para não misturar listas de colaboradores.
    $configurado = app_configuracao()['app']['quiosque_estabelecimento_id'] ?? null;
    if ($configurado !== null && (int)$configurado > 0) {
        $instrucao = $pdo->prepare('SELECT e.id FROM estabelecimentos e JOIN empresas c ON c.id = e.empresa_id WHERE e.id = :id AND e.ativo = 1 AND c.ativo = 1 LIMIT 1');
        $instrucao->execute(['id' => (int)$configurado]);
    } else {
        api_erro(503, 'quiosque_nao_configurado', 'Define app.quiosque_estabelecimento_id em configuracao.php. O quiosque tem de estar associado explicitamente a um estabelecimento.');
    }
    $id = (int)$instrucao->fetchColumn();
    if ($id <= 0) {
        api_erro(503, 'quiosque_nao_configurado', 'O quiosque ainda não está associado a um estabelecimento ativo.');
    }
    return $id;
}


function turno_tem_sobreposicao_excluindo(PDO $pdo, int $estabelecimentoId, int $colaboradorId, string $inicioEm, string $fimEm, array $excludeShiftIds): bool
{
    $excludeShiftIds = array_values(array_unique(array_filter(array_map('intval', $excludeShiftIds), static fn(int $id): bool => $id > 0)));
    $sql = "SELECT id FROM turnos
            WHERE estabelecimento_id = :est AND colaborador_id = :colaborador AND estado = 'agendado'
              AND inicio_em < :ends AND fim_em > :starts";
    $parametros = ['est' => $estabelecimentoId, 'colaborador' => $colaboradorId, 'ends' => $fimEm, 'starts' => $inicioEm];
    if ($excludeShiftIds) {
        $holders = [];
        foreach ($excludeShiftIds as $i => $id) {
            $chave = 'exclude_' . $i;
            $holders[] = ':' . $chave;
            $parametros[$chave] = $id;
        }
        $sql .= ' AND id NOT IN (' . implode(', ', $holders) . ')';
    }
    $sql .= ' LIMIT 1';
    $instrucao = $pdo->prepare($sql);
    $instrucao->execute($parametros);
    return (bool)$instrucao->fetchColumn();
}
/** Erro de regra de negócio da assiduidade, com o código e o estado HTTP usados pela API. */
final class DomainRuleException extends InvalidArgumentException
{
    public function __construct(string $mensagem, public readonly string $erroCodigo, public readonly int $httpEstado = 422)
    {
        parent::__construct($mensagem);
    }
}

/**
 * Regista a saída que faltava numa picagem pendente, sem permitir alterar a entrada
 * ou uma saída já registada. A decisão final continua a exigir aprovação da gerência.
 */
function registar_saida_picagem_pendente(PDO $pdo, int $estabelecimentoId, int $gerenteId, int $picagemId, string $saidaEm, string $motivo): void
{
    $pdo->beginTransaction();
    try {
        $instrucao = $pdo->prepare('SELECT * FROM picagens
            WHERE id = :id AND estabelecimento_id = :est FOR UPDATE');
        $instrucao->execute(['id' => $picagemId, 'est' => $estabelecimentoId]);
        $registo = $instrucao->fetch();
        if (!$registo) {
            throw new DomainRuleException('Registo de presença não encontrado.', 'picagem_nao_encontrada', 404);
        }
        if (!in_array($registo['estado'], ['aberta', 'precisa_revisao'], true) || $registo['saida_em'] !== null) {
            throw new DomainRuleException('Só é possível registar a saída em falta numa picagem aberta ou pendente sem saída.', 'picagem_sem_saida_nao_pendente', 409);
        }
        if ($saidaEm > gmdate('Y-m-d H:i:s', time() + 300)) {
            throw new DomainRuleException('A saída não pode estar mais de cinco minutos no futuro.', 'saida_invalida');
        }
        if ($saidaEm < (string)$registo['entrada_em']) {
            throw new DomainRuleException('A saída não pode ser anterior à entrada.', 'intervalo_horas_invalido');
        }
        validar_intervalo_picagem_pausas($pdo, $picagemId, (string)$registo['entrada_em'], $saidaEm);

        $pdo->prepare("UPDATE picagens
            SET saida_em = :saida, origem_saida = 'gerente', estado = 'precisa_revisao',
                precisa_revisao = 1,
                revisao_nota = COALESCE(revisao_nota, 'Saída em falta registada pela gerência; aguarda aprovação.')
            WHERE id = :id AND estabelecimento_id = :est AND estado IN ('aberta', 'precisa_revisao') AND saida_em IS NULL")
            ->execute(['saida' => $saidaEm, 'id' => $picagemId, 'est' => $estabelecimentoId]);

        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'picagem_saida_em_falta_registada',
            'picagem', $picagemId, ['saida_em' => $saidaEm, 'motivo' => $motivo]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Aprova uma picagem pendente que já tem entrada e saída.
 * As horas reais nunca são alteradas nesta operação; a gerência confirma-as expressamente.
 */
function aprovar_picagem_revisao(PDO $pdo, int $estabelecimentoId, int $gerenteId, int $picagemId, string $motivo): void
{
    $pdo->beginTransaction();
    try {
        $instrucao = $pdo->prepare('SELECT * FROM picagens WHERE id = :id AND estabelecimento_id = :est FOR UPDATE');
        $instrucao->execute(['id' => $picagemId, 'est' => $estabelecimentoId]);
        $registo = $instrucao->fetch();
        if (!$registo) {
            throw new DomainRuleException('Registo de presença não encontrado.', 'picagem_nao_encontrada', 404);
        }
        if ($registo['estado'] !== 'precisa_revisao' || $registo['saida_em'] === null) {
            throw new DomainRuleException('Só é possível aprovar uma picagem pendente que já tenha entrada e saída.', 'revisao_nao_aprovavel', 409);
        }
        validar_intervalo_picagem_pausas(
            $pdo,
            $picagemId,
            (string)$registo['entrada_em'],
            (string)$registo['saida_em']
        );

        $duracaoSegundos = strtotime($registo['saida_em'] . ' UTC') - strtotime($registo['entrada_em'] . ' UTC');
        $pdo->prepare("UPDATE picagens
            SET estado = 'fechada', precisa_revisao = 0, revisao_nota = NULL, fechado_por_gerente_id = :gerente
            WHERE id = :id AND estabelecimento_id = :est AND estado = 'precisa_revisao' AND saida_em IS NOT NULL")
            ->execute(['gerente' => $gerenteId, 'id' => $picagemId, 'est' => $estabelecimentoId]);

        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'picagem_revisao_aprovada', 'picagem',
            $picagemId, [
                'motivo' => $motivo,
                'revisao_nota' => $registo['revisao_nota'],
                'duracao_minutos' => (int)floor($duracaoSegundos / 60),
                'duracao_superior_18h' => $duracaoSegundos > MAX_ATTENDANCE_SECONDS,
            ]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Reativa um colaborador do estabelecimento. Não reativa contas com o PIN bloqueado
 * por segurança; o bloqueio tem de terminar ou ser removido ao redefinir o PIN.
 */
function reativar_colaborador(PDO $pdo, int $estabelecimentoId, int $gerenteId, int $colaboradorId): void
{
    $pdo->beginTransaction();
    try {
        $instrucao = $pdo->prepare('SELECT ativo, pin_bloqueado_ate FROM colaboradores
            WHERE id = :id AND estabelecimento_id = :est FOR UPDATE');
        $instrucao->execute(['id' => $colaboradorId, 'est' => $estabelecimentoId]);
        $colaborador = $instrucao->fetch();

        if (!$colaborador) {
            throw new DomainRuleException('Colaborador não encontrado.', 'colaborador_nao_encontrado', 404);
        }
        if ((int)$colaborador['ativo'] === 1) {
            throw new DomainRuleException('O colaborador já está ativo.', 'colaborador_ja_ativo', 409);
        }
        if ($colaborador['pin_bloqueado_ate'] !== null
            && strtotime((string)$colaborador['pin_bloqueado_ate'] . ' UTC') > time()) {
            throw new DomainRuleException(
                'O PIN deste colaborador está bloqueado por segurança. Defina um novo PIN antes de reativar.',
                'colaborador_seguranca_bloqueado',
                409
            );
        }

        $pdo->prepare('UPDATE colaboradores SET ativo = 1, cessacao_data = NULL
            WHERE id = :id AND estabelecimento_id = :est')
            ->execute(['id' => $colaboradorId, 'est' => $estabelecimentoId]);
        registo_auditoria($pdo, 'gerente', $estabelecimentoId, $gerenteId, null, 'colaborador_reativado', 'colaborador', $colaboradorId);
        $pdo->commit();
    } catch (Throwable $excecao) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $excecao;
    }
}
