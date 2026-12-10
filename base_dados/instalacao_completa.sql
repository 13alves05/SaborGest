-- SaborGest | Instalação completa da base de dados
-- Utilizar apenas numa base de dados NOVA e VAZIA, previamente criada no MySQL/MariaDB.
-- Importar este ficheiro uma única vez através do phpMyAdmin ou do cliente MySQL.
-- Cria 18 tabelas: 12 principais, 3 de stock/notificações, 1 de limite de tentativas por IP, 1 de dispositivos do quiosque e 1 de notificações de colaboradores.
-- Não apaga nem altera tabelas existentes; se já existirem nomes iguais, a importação falha.
-- Não cria empresas, estabelecimentos, contas de gerência, colaboradores ou dados de demonstração.
-- Esses registos são criados separadamente por utilitarios/criar_gerencia.php.
-- Para atualizar uma instalação existente, NÃO utilizar este ficheiro: seguir documentacao/instalacao.md
-- e aplicar apenas as migrações compatíveis depois de backup e validação do esquema.
-- Compatibilidade: MySQL 8+ / MariaDB recente; InnoDB; utf8mb4.
-- Os DATETIME operacionais são guardados em UTC. A aplicação apresenta Europe/Lisbon.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE empresas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(160) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_empresas_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE estabelecimentos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(160) NOT NULL,
    negocio_tipo ENUM('padaria','pastelaria','cafe','restaurante','outro') NOT NULL DEFAULT 'outro',
    fusohorario_nome VARCHAR(64) NOT NULL DEFAULT 'Europe/Lisbon',
    controla_pausas TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_estabelecimento_id_empresa (id, empresa_id),
    KEY idx_estabelecimentos_empresa (empresa_id, ativo),
    CONSTRAINT fk_estabelecimentos_empresa FOREIGN KEY (empresa_id)
        REFERENCES empresas(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gerentes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    utilizador VARCHAR(60) NOT NULL,
    email VARCHAR(190) NOT NULL,
    apresentacao_nome VARCHAR(120) NOT NULL,
    hash_palavra_passe VARCHAR(255) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    falhadas_sessao_tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_ate DATETIME NULL,
    ultimo_sessao_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_gerente_id_empresa (id, empresa_id),
    UNIQUE KEY uq_gerente_nomeutilizador (utilizador),
    UNIQUE KEY uq_gerente_email (email),
    KEY idx_gerente_empresa_ativo (empresa_id, ativo),
    CONSTRAINT fk_gerente_empresa FOREIGN KEY (empresa_id)
        REFERENCES empresas(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gerentes_estabelecimentos (
    gerente_id BIGINT UNSIGNED NOT NULL,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    empresa_id BIGINT UNSIGNED NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (gerente_id, estabelecimento_id),
    KEY idx_gerente_estabelecimentos_estabelecimento (estabelecimento_id),
    KEY idx_gerente_estabelecimentos_empresa (empresa_id),
    CONSTRAINT fk_gerente_est_empresa FOREIGN KEY (empresa_id)
        REFERENCES empresas(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_gerente_est_gerente_empresa FOREIGN KEY (gerente_id, empresa_id)
        REFERENCES gerentes(id, empresa_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_gerente_est_estabelecimento_empresa FOREIGN KEY (estabelecimento_id, empresa_id)
        REFERENCES estabelecimentos(id, empresa_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE colaboradores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    colaborador_codigo VARCHAR(24) NOT NULL,
    primeiro_nome VARCHAR(80) NOT NULL,
    ultimo_nome VARCHAR(100) NOT NULL,
    email VARCHAR(190) NULL,
    telefone VARCHAR(32) NULL,
    admissao_data DATE NULL,
    cessacao_data DATE NULL,
    contratados_semanais_minutos SMALLINT UNSIGNED NULL,
    hash_pin VARCHAR(255) NOT NULL,
    pode_ver_proprio_horario TINYINT(1) NOT NULL DEFAULT 1,
    aceita_trocas_turno TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    falhadas_pin_tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    pin_bloqueado_ate DATETIME NULL,
    criado_por_gerente_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_colaborador_id_estabelecimento (id, estabelecimento_id),
    UNIQUE KEY uq_colaborador_codigo (estabelecimento_id, colaborador_codigo),
    UNIQUE KEY uq_colaborador_email (estabelecimento_id, email),
    KEY idx_colaborador_ativo_nome (estabelecimento_id, ativo, ultimo_nome, primeiro_nome),
    CONSTRAINT fk_colaborador_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_colaborador_criado_por FOREIGN KEY (criado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE turnos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    turno_codigo ENUM('M','M2','T','P','CUSTOM') NOT NULL DEFAULT 'CUSTOM',
    inicio_em DATETIME NOT NULL COMMENT 'UTC',
    fim_em DATETIME NOT NULL COMMENT 'UTC',
    prevista_pausa_inicio_em DATETIME NULL COMMENT 'UTC; intervalo previsto',
    prevista_pausa_fim_em DATETIME NULL COMMENT 'UTC; intervalo previsto',
    naoremunerada_pausa_minutos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    epoca_etiqueta VARCHAR(100) NULL,
    legal_revisao_nota VARCHAR(500) NULL,
    estado ENUM('agendado','cancelado') NOT NULL DEFAULT 'agendado',
    notas VARCHAR(500) NULL,
    criado_por_gerente_id BIGINT UNSIGNED NULL,
    atualizado_por_gerente_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_turno_id_estabelecimento (id, estabelecimento_id),
    KEY idx_turno_estabelecimento_inicio (estabelecimento_id, inicio_em, estado),
    KEY idx_turno_colaborador_inicio (colaborador_id, inicio_em, estado),
    CONSTRAINT fk_turno_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_turno_colaborador_estabelecimento FOREIGN KEY (colaborador_id, estabelecimento_id)
        REFERENCES colaboradores(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_turno_criado_por FOREIGN KEY (criado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_turno_atualizado_por FOREIGN KEY (atualizado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE folgas_colaboradores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    data_trabalho DATE NOT NULL,
    dia_codigo ENUM('F') NOT NULL DEFAULT 'F',
    epoca_etiqueta VARCHAR(100) NULL,
    notas VARCHAR(500) NULL,
    estado ENUM('agendado','cancelado') NOT NULL DEFAULT 'agendado',
    criado_por_gerente_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dia_folga_colaborador_data (colaborador_id, data_trabalho),
    KEY idx_dia_folga_estabelecimento_data (estabelecimento_id, data_trabalho, estado),
    CONSTRAINT fk_dia_folga_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_dia_folga_colaborador_estabelecimento FOREIGN KEY (colaborador_id, estabelecimento_id)
        REFERENCES colaboradores(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_dia_folga_criado_por FOREIGN KEY (criado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE picagens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    turno_id BIGINT UNSIGNED NOT NULL,
    entrada_em DATETIME NOT NULL COMMENT 'UTC',
    saida_em DATETIME NULL COMMENT 'UTC',
    estado ENUM('aberta','em_pausa','fechada','precisa_revisao','anulada') NOT NULL DEFAULT 'aberta',
    tipo_registo ENUM('normal','manual') NOT NULL DEFAULT 'normal',
    origem_entrada ENUM('quiosque','gerente') NOT NULL DEFAULT 'quiosque',
    origem_saida ENUM('quiosque','gerente') NULL,
    precisa_revisao TINYINT(1) NOT NULL DEFAULT 0,
    revisao_nota VARCHAR(500) NULL,
    fechado_por_gerente_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_picagem_id_estabelecimento (id, estabelecimento_id),
    UNIQUE KEY uq_picagem_turno (turno_id),
    KEY idx_picagem_estabelecimento_entrada (estabelecimento_id, entrada_em, estado),
    KEY idx_picagem_aberta (estabelecimento_id, estado, entrada_em),
    CONSTRAINT fk_picagem_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_picagem_turno_estabelecimento FOREIGN KEY (turno_id, estabelecimento_id)
        REFERENCES turnos(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_picagem_fechado_por FOREIGN KEY (fechado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pausas_picagem (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    registo_picagem_id BIGINT UNSIGNED NOT NULL,
    iniciado_em DATETIME NOT NULL COMMENT 'UTC',
    terminado_em DATETIME NULL COMMENT 'UTC',
    inicio_origem ENUM('quiosque','gerente') NOT NULL DEFAULT 'quiosque',
    fim_origem ENUM('quiosque','gerente') NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pausa_registo_inicio (registo_picagem_id, iniciado_em),
    CONSTRAINT fk_pausa_picagem FOREIGN KEY (registo_picagem_id)
        REFERENCES picagens(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE correcoes_picagem (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    registo_picagem_id BIGINT UNSIGNED NOT NULL,
    gerente_id BIGINT UNSIGNED NOT NULL,
    campo_nome ENUM('entrada_em','saida_em','estado','revisao_nota') NOT NULL,
    antigo_valor VARCHAR(255) NULL,
    novo_valor VARCHAR(255) NULL,
    motivo VARCHAR(500) NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_correcao_registo_data (registo_picagem_id, criado_em),
    CONSTRAINT fk_correcao_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_correcao_picagem_estabelecimento FOREIGN KEY (registo_picagem_id, estabelecimento_id)
        REFERENCES picagens(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_correcao_gerente FOREIGN KEY (gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE turno_troca_pedidos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    requerente_colaborador_id BIGINT UNSIGNED NOT NULL,
    alvo_colaborador_id BIGINT UNSIGNED NOT NULL,
    requerente_turno_id BIGINT UNSIGNED NOT NULL,
    alvo_turno_id BIGINT UNSIGNED NOT NULL,
    estado ENUM('pendente','aprovado','rejeitado','cancelado') NOT NULL DEFAULT 'pendente',
    pedido_nota VARCHAR(500) NULL,
    decisao_nota VARCHAR(500) NULL,
    pedido_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decidido_em DATETIME NULL,
    decidido_por_gerente_id BIGINT UNSIGNED NULL,
    PRIMARY KEY (id),
    KEY idx_troca_estado_data (estabelecimento_id, estado, pedido_em),
    KEY idx_troca_requerente_data (requerente_colaborador_id, pedido_em),
    KEY idx_troca_alvo_data (alvo_colaborador_id, pedido_em),
    CONSTRAINT fk_troca_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_troca_requerente_estabelecimento FOREIGN KEY (requerente_colaborador_id, estabelecimento_id)
        REFERENCES colaboradores(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_troca_alvo_estabelecimento FOREIGN KEY (alvo_colaborador_id, estabelecimento_id)
        REFERENCES colaboradores(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_troca_requerente_turno_estabelecimento FOREIGN KEY (requerente_turno_id, estabelecimento_id)
        REFERENCES turnos(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_troca_alvo_turno_estabelecimento FOREIGN KEY (alvo_turno_id, estabelecimento_id)
        REFERENCES turnos(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_troca_decidido_por FOREIGN KEY (decidido_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE registos_auditoria (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NULL,
    autor_tipo ENUM('gerente','colaborador','sistema') NOT NULL,
    gerente_id BIGINT UNSIGNED NULL,
    colaborador_id BIGINT UNSIGNED NULL,
    acao VARCHAR(80) NOT NULL,
    entidade_tipo VARCHAR(80) NOT NULL,
    entidade_id BIGINT UNSIGNED NULL,
    detalhes_json TEXT NULL,
    ip_endereco VARCHAR(45) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_auditoria_estabelecimento_data (estabelecimento_id, criado_em),
    KEY idx_auditoria_entidade (entidade_tipo, entidade_id, criado_em),
    KEY idx_auditoria_gerente_data (gerente_id, criado_em),
    KEY idx_auditoria_colaborador_data (colaborador_id, criado_em),
    CONSTRAINT fk_auditoria_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_auditoria_gerente FOREIGN KEY (gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_auditoria_colaborador FOREIGN KEY (colaborador_id)
        REFERENCES colaboradores(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A empresa, o estabelecimento e a conta inicial são criados por utilitarios/criar_gerencia.php.

-- Gestão de stock e notificações Web Push

CREATE TABLE stock_produtos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    codigo_barras VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
    nome VARCHAR(160) NOT NULL,
    categoria VARCHAR(100) NULL,
    unidade ENUM('un','kg','g','l','ml') NOT NULL DEFAULT 'un',
    quantidade DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    minimo_quantidade DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_por_gerente_id BIGINT UNSIGNED NULL,
    atualizado_por_gerente_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stock_produto_id_estabelecimento (id, estabelecimento_id),
    UNIQUE KEY uq_stock_codigo_barras_estabelecimento (estabelecimento_id, codigo_barras),
    KEY idx_stock_produtos_ativo_nome (estabelecimento_id, ativo, nome),
    KEY idx_stock_produtos_baixo (estabelecimento_id, ativo, quantidade, minimo_quantidade),
    CONSTRAINT fk_stock_produto_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_stock_produto_criado_por FOREIGN KEY (criado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_stock_produto_atualizado_por FOREIGN KEY (atualizado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_movimentos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    produto_id BIGINT UNSIGNED NOT NULL,
    gerente_id BIGINT UNSIGNED NULL,
    movimento_tipo ENUM('entrada_stock','saida_stock','ajuste','desperdicio') NOT NULL,
    quantidade_alteracao DECIMAL(12,3) NOT NULL,
    quantidade_antes DECIMAL(12,3) NOT NULL,
    quantidade_depois DECIMAL(12,3) NOT NULL,
    nota VARCHAR(500) NULL,
    idempotencia_chave CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    idempotencia_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    stock_baixo TINYINT(1) NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stock_movimento_idempotencia (idempotencia_chave),
    KEY idx_stock_movimentos_produto_data (produto_id, criado_em),
    KEY idx_stock_movimentos_estabelecimento_data (estabelecimento_id, criado_em),
    CONSTRAINT fk_stock_movimento_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_stock_movimento_produto_estabelecimento FOREIGN KEY (produto_id, estabelecimento_id)
        REFERENCES stock_produtos(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_stock_movimento_gerente FOREIGN KEY (gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE push_subscricoes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    gerente_id BIGINT UNSIGNED NOT NULL,
    endpoint VARCHAR(2048) NOT NULL,
    endpoint_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    p256dh_chave VARCHAR(255) NOT NULL,
    auth_chave VARCHAR(255) NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_push_endpoint_hash (endpoint_hash),
    KEY idx_push_subscricoes_estabelecimento (estabelecimento_id, gerente_id),
    CONSTRAINT fk_push_subscricao_gerente_estabelecimento FOREIGN KEY (gerente_id, estabelecimento_id)
        REFERENCES gerentes_estabelecimentos(gerente_id, estabelecimento_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hash HMAC do IP: não são armazenados endereços em texto simples.
CREATE TABLE limites_tentativas_ip (
    ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    janela_inicio DATETIME NOT NULL,
    tentativas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_ate DATETIME NULL,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ip_hash),
    KEY idx_limites_ip_atualizado (atualizado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Dispositivos autorizados do quiosque Android

CREATE TABLE quiosque_dispositivos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(100) NOT NULL,
    chave_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_por_gerente_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    revogado_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_quiosque_dispositivo_chave_hash (chave_hash),
    KEY idx_quiosque_dispositivos_estabelecimento_estado (estabelecimento_id, ativo),
    CONSTRAINT fk_quiosque_dispositivo_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_quiosque_dispositivo_gerente FOREIGN KEY (criado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Notificações internas de horário para colaboradores

CREATE TABLE notificacoes_colaboradores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    turno_id BIGINT UNSIGNED NULL,
    tipo ENUM('turno_atribuido','turno_atualizado','turno_retirado','turno_cancelado','troca_aprovada','troca_rejeitada') NOT NULL,
    titulo VARCHAR(120) NOT NULL,
    mensagem VARCHAR(500) NOT NULL,
    lida_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notificacoes_colaborador (estabelecimento_id, colaborador_id, lida_em, criado_em),
    KEY idx_notificacoes_turno_estabelecimento (turno_id, estabelecimento_id),
    CONSTRAINT fk_notificacao_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_notificacao_colaborador_estabelecimento FOREIGN KEY (colaborador_id, estabelecimento_id)
        REFERENCES colaboradores(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_notificacao_turno_estabelecimento FOREIGN KEY (turno_id, estabelecimento_id)
        REFERENCES turnos(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MIGRAÇÕES PARA INSTALAÇÕES EXISTENTES (NÃO EXECUTAR AUTOMATICAMENTE)
-- ============================================================================
-- A instalação completa acima já contém o esquema final para uma BD nova.
-- Para uma BD existente, NÃO executar o ficheiro inteiro. Fazer backup, comparar
-- o esquema real e executar apenas o bloco da migração necessária, depois de
-- remover os delimitadores /* e */ desse bloco. Cada bloco pode depender de
-- nomes de índices/FKs da versão antiga e contém pré-validações específicas.
-- Não executar blocos de migração numa BD já criada pelo instalador atual.


-- MIGRAÇÃO: migracao_codigo_barras_binario.sql
/*
-- Alinha a comparação dos códigos de barras com a leitura exata do quiosque.
-- Executar uma única vez, depois de backup e validação numa cópia da base de dados.
-- A collation anterior era case-insensitive; a alteração para utf8mb4_bin
-- preserva os registos e permite distinguir códigos alfanuméricos por maiúsculas/minúsculas.

ALTER TABLE stock_produtos
    MODIFY codigo_barras VARCHAR(80)
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_bin
        NULL;
*/

-- MIGRAÇÃO: migracao_hash_endpoint_push.sql
/*
-- SaborGest | Identificação exata de endpoints Web Push
-- Aplicar uma única vez numa instalação existente, após backup e validação.
-- Substitui o índice por prefixo (500 caracteres) por SHA-256 do endpoint completo.
--
-- Pré-validação obrigatória: deve devolver zero linhas.
-- Uma colisão SHA-256 real exigiria análise manual antes da migração.
SELECT SHA2(endpoint, 256) AS endpoint_hash, COUNT(*) AS ocorrencias
FROM push_subscricoes
GROUP BY SHA2(endpoint, 256)
HAVING COUNT(*) > 1;

ALTER TABLE push_subscricoes
    ADD COLUMN endpoint_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL
        AFTER endpoint;

UPDATE push_subscricoes
SET endpoint_hash = SHA2(endpoint, 256)
WHERE endpoint_hash IS NULL;

ALTER TABLE push_subscricoes
    MODIFY endpoint_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    DROP INDEX uq_push_endpoint,
    ADD UNIQUE KEY uq_push_endpoint_hash (endpoint_hash);
*/

-- MIGRAÇÃO: migracao_idempotencia_movimentos_stock.sql
/*
-- SaborGest | Idempotência dos movimentos de stock enviados pela aplicação Android
-- Aplicar uma única vez numa instalação existente, após backup e validação do esquema.
-- A API e a aplicação Android devem ser atualizadas apenas depois desta migração.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

ALTER TABLE stock_movimentos
    ADD COLUMN idempotencia_chave CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN idempotencia_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN stock_baixo TINYINT(1) NOT NULL DEFAULT 0,
    ADD UNIQUE KEY uq_stock_movimento_idempotencia (idempotencia_chave);
*/

-- MIGRAÇÃO: migracao_integridade_notificacoes_turno.sql
/*
-- SaborGest | Integridade multi-estabelecimento das referências de turno nas notificações
-- Aplicar uma única vez numa instalação existente, após backup e validação.
-- A consulta de pré-validação deve devolver zero linhas.
-- Não elimina nem reatribui notificações. Se houver referências incoerentes, investigar manualmente.

SELECT n.id, n.estabelecimento_id, n.colaborador_id, n.turno_id
FROM notificacoes_colaboradores n
LEFT JOIN turnos t
  ON t.id = n.turno_id
 AND t.estabelecimento_id = n.estabelecimento_id
WHERE n.turno_id IS NOT NULL
  AND t.id IS NULL;

-- ON DELETE RESTRICT preserva a referência histórica; os turnos são cancelados,
-- não apagados, nos fluxos normais da aplicação.
ALTER TABLE notificacoes_colaboradores
    DROP FOREIGN KEY fk_notificacao_turno,
    DROP INDEX idx_notificacoes_turno,
    ADD KEY idx_notificacoes_turno_estabelecimento (turno_id, estabelecimento_id),
    ADD CONSTRAINT fk_notificacao_turno_estabelecimento
        FOREIGN KEY (turno_id, estabelecimento_id)
        REFERENCES turnos (id, estabelecimento_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT;
*/

-- MIGRAÇÃO: migracao_integridade_push_estabelecimento.sql
/*
-- SaborGest | Integridade multi-estabelecimento das subscrições Web Push
-- Aplicar uma única vez numa instalação existente, após backup e validação.
-- Cada subscrição tem de pertencer a um gerente explicitamente associado ao estabelecimento.
-- A remoção da associação gerente/estabelecimento revoga também a subscrição.
--
-- Pré-validação obrigatória: esta consulta deve devolver zero linhas.
-- Se devolver registos, investigar e corrigir os dados manualmente antes da migração.
SELECT ps.id, ps.gerente_id, ps.estabelecimento_id
FROM push_subscricoes ps
LEFT JOIN gerentes_estabelecimentos ae
  ON ae.gerente_id = ps.gerente_id
 AND ae.estabelecimento_id = ps.estabelecimento_id
WHERE ae.gerente_id IS NULL;

ALTER TABLE push_subscricoes
    DROP FOREIGN KEY fk_push_subscricao_estabelecimento,
    DROP FOREIGN KEY fk_push_subscricao_gerente,
    ADD CONSTRAINT fk_push_subscricao_gerente_estabelecimento
        FOREIGN KEY (gerente_id, estabelecimento_id)
        REFERENCES gerentes_estabelecimentos (gerente_id, estabelecimento_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE;
*/

-- MIGRAÇÃO: migracao_limite_tentativas_ip.sql
/*
-- SaborGest | Migração incremental: limite de tentativas de autenticação por IP
-- Aplicar uma única vez numa instalação existente, depois de backup e validação do esquema.
-- Compatível com MySQL 8+ / MariaDB recente. Não altera nem apaga dados existentes.
-- Os endereços IP não são armazenados: a aplicação guarda apenas HMAC-SHA256.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS limites_tentativas_ip (
    ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    janela_inicio DATETIME NOT NULL,
    tentativas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_ate DATETIME NULL,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ip_hash),
    KEY idx_limites_ip_atualizado (atualizado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
*/

-- MIGRAÇÃO: migracao_notificacoes_colaboradores.sql
/*
-- SaborGest | Caixa interna de notificações de horário dos colaboradores
-- Aplicar uma única vez numa instalação existente, após backup e validação do esquema.

SET NAMES utf8mb4;
SET time_zone = '+00:00';


-- Notificações internas de horário para colaboradores

CREATE TABLE notificacoes_colaboradores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    colaborador_id BIGINT UNSIGNED NOT NULL,
    turno_id BIGINT UNSIGNED NULL,
    tipo ENUM('turno_atribuido','turno_atualizado','turno_retirado','turno_cancelado','troca_aprovada','troca_rejeitada') NOT NULL,
    titulo VARCHAR(120) NOT NULL,
    mensagem VARCHAR(500) NOT NULL,
    lida_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notificacoes_colaborador (estabelecimento_id, colaborador_id, lida_em, criado_em),
    KEY idx_notificacoes_turno (turno_id),
    CONSTRAINT fk_notificacao_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_notificacao_colaborador_estabelecimento FOREIGN KEY (colaborador_id, estabelecimento_id)
        REFERENCES colaboradores(id, estabelecimento_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_notificacao_turno FOREIGN KEY (turno_id)
        REFERENCES turnos(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
*/

-- MIGRAÇÃO: migracao_preferencia_trocas_turno.sql
/*
-- SaborGest | Preferência individual de disponibilização de turnos para troca
-- Aplicar uma única vez numa instalação existente, após backup e validação do esquema.
-- Por omissão, nenhum turno de colaborador é disponibilizado a colegas.
-- Compatível com MySQL 8+ / MariaDB recente.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

ALTER TABLE colaboradores
    ADD COLUMN aceita_trocas_turno TINYINT(1) NOT NULL DEFAULT 0
    AFTER pode_ver_proprio_horario;
*/

-- MIGRAÇÃO: migracao_quiosque_dispositivos.sql
/*
-- SaborGest | Gestão centralizada de dispositivos do quiosque Android
-- Aplicar uma única vez numa instalação existente, após backup e validação do esquema.
-- As chaves são armazenadas apenas como hashes SHA-256; a chave original nunca é persistida.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE quiosque_dispositivos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    estabelecimento_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(100) NOT NULL,
    chave_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_por_gerente_id BIGINT UNSIGNED NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    revogado_em DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_quiosque_dispositivo_chave_hash (chave_hash),
    KEY idx_quiosque_dispositivos_estabelecimento_estado (estabelecimento_id, ativo),
    CONSTRAINT fk_quiosque_dispositivo_estabelecimento FOREIGN KEY (estabelecimento_id)
        REFERENCES estabelecimentos(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_quiosque_dispositivo_gerente FOREIGN KEY (criado_por_gerente_id)
        REFERENCES gerentes(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
*/

-- MIGRAÇÃO: migracao_tipo_picagem_manual.sql
/*
-- SaborGest | Classificação explícita de picagens manuais
-- Aplicar uma única vez numa instalação existente, após backup e validação do esquema.
-- Os registos existentes são classificados como normais; os novos registos manuais
-- passam a ser identificados explicitamente pela aplicação.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

ALTER TABLE picagens
    ADD COLUMN tipo_registo ENUM('normal','manual') NOT NULL DEFAULT 'normal'
    AFTER estado;
*/

-- ============================================================================
-- AUDITORIA DE STOCK (SOMENTE LEITURA)
-- Para executar, remover os delimitadores /* e */ do bloco seguinte e usar
-- uma conta SQL com permissões de leitura.
/*
-- Auditoria de consistencia do stock.
-- Todas as consultas são apenas SELECT: não alteram produtos nem movimentos.
-- Executar com uma conta SQL que tenha apenas permissões de leitura, se possível.
-- A sequência dos movimentos é determinada pelo ID crescente, que acompanha a
-- ordem de gravação serializada pelo bloqueio FOR UPDATE do produto.

-- 1. Movimentos cuja aritmética não corresponde ao tipo registado.
SELECT
    'movimento_aritmetica_invalida' AS anomalia,
    sm.id AS movimento_id,
    sm.estabelecimento_id,
    sm.produto_id,
    sm.movimento_tipo,
    sm.quantidade_antes,
    sm.quantidade_alteracao,
    sm.quantidade_depois
FROM stock_movimentos sm
WHERE
    sm.quantidade_antes < 0
    OR sm.quantidade_depois < 0
    OR (
        sm.movimento_tipo = 'entrada_stock'
        AND (
            sm.quantidade_alteracao <= 0
            OR sm.quantidade_depois <> sm.quantidade_antes + sm.quantidade_alteracao
        )
    )
    OR (
        sm.movimento_tipo IN ('saida_stock', 'desperdicio')
        AND (
            sm.quantidade_alteracao >= 0
            OR sm.quantidade_depois <> sm.quantidade_antes + sm.quantidade_alteracao
        )
    )
    OR (
        sm.movimento_tipo = 'ajuste'
        AND sm.quantidade_alteracao <> sm.quantidade_depois - sm.quantidade_antes
    )
ORDER BY sm.estabelecimento_id, sm.produto_id, sm.id;

-- 2. Quebras na cadeia: o stock final de um movimento não coincide com o
-- stock inicial do movimento seguinte do mesmo produto.
SELECT
    'cadeia_movimentos_interrompida' AS anomalia,
    atual.id AS movimento_id,
    anterior.id AS movimento_anterior_id,
    atual.estabelecimento_id,
    atual.produto_id,
    anterior.quantidade_depois AS stock_anterior,
    atual.quantidade_antes AS stock_declarado_atual
FROM stock_movimentos atual
JOIN stock_movimentos anterior
  ON anterior.id = (
      SELECT MAX(p.id)
      FROM stock_movimentos p
      WHERE p.produto_id = atual.produto_id
        AND p.estabelecimento_id = atual.estabelecimento_id
        AND p.id < atual.id
  )
WHERE anterior.quantidade_depois <> atual.quantidade_antes
ORDER BY atual.estabelecimento_id, atual.produto_id, atual.id;

-- 3. O último movimento deve terminar no stock atualmente guardado no produto.
SELECT
    'stock_atual_diverge_do_ultimo_movimento' AS anomalia,
    sp.estabelecimento_id,
    sp.id AS produto_id,
    sp.nome AS produto_nome,
    sp.quantidade AS stock_atual,
    ultimo.id AS ultimo_movimento_id,
    ultimo.quantidade_depois AS stock_final_historico
FROM stock_produtos sp
JOIN stock_movimentos ultimo
  ON ultimo.id = (
      SELECT MAX(m.id)
      FROM stock_movimentos m
      WHERE m.produto_id = sp.id
        AND m.estabelecimento_id = sp.estabelecimento_id
  )
WHERE sp.quantidade <> ultimo.quantidade_depois
ORDER BY sp.estabelecimento_id, sp.id;

-- 4. Stock positivo sem qualquer movimento. É um alerta para revisão, não uma
-- prova de corrupção: pode indicar importação ou alteração administrativa
-- anterior à existência do histórico.
SELECT
    'stock_positivo_sem_historico' AS anomalia,
    sp.estabelecimento_id,
    sp.id AS produto_id,
    sp.nome AS produto_nome,
    sp.quantidade AS stock_atual
FROM stock_produtos sp
WHERE sp.quantidade > 0
  AND NOT EXISTS (
      SELECT 1
      FROM stock_movimentos sm
      WHERE sm.produto_id = sp.id
        AND sm.estabelecimento_id = sp.estabelecimento_id
  )
ORDER BY sp.estabelecimento_id, sp.id;
*/