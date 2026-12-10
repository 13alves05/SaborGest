# Diagrama entidade–relação

```mermaid
erDiagram
    empresas ||--o{ estabelecimentos : possui
    empresas ||--o{ gerentes : agrega
    gerentes ||--o{ gerentes_estabelecimentos : autoriza
    estabelecimentos ||--o{ gerentes_estabelecimentos : disponibiliza
    estabelecimentos ||--o{ colaboradores : emprega
    estabelecimentos ||--o{ turnos : planeia
    colaboradores ||--o{ turnos : recebe
    estabelecimentos ||--o{ folgas_colaboradores : regista
    colaboradores ||--o{ folgas_colaboradores : tem
    gerentes ||--o{ folgas_colaboradores : cria
    turnos ||--o| picagens : origina
    picagens ||--o{ pausas_picagem : inclui
    picagens ||--o{ correcoes_picagem : audita
    gerentes ||--o{ correcoes_picagem : efetua
    colaboradores ||--o{ turno_troca_pedidos : solicita
    turnos ||--o{ turno_troca_pedidos : participa
    gerentes ||--o{ turno_troca_pedidos : decide
    estabelecimentos ||--o{ registos_auditoria : regista
    gerentes ||--o{ registos_auditoria : executa
    colaboradores ||--o{ registos_auditoria : executa
    estabelecimentos ||--o{ stock_produtos : gere
    gerentes ||--o{ stock_produtos : cria_ou_atualiza
    stock_produtos ||--o{ stock_movimentos : tem
    estabelecimentos ||--o{ stock_movimentos : regista
    gerentes ||--o{ stock_movimentos : efetua
    estabelecimentos ||--o{ push_subscricoes : recebe
    gerentes ||--o{ push_subscricoes : subscreve
    estabelecimentos ||--o{ quiosque_dispositivos : autoriza
    gerentes ||--o{ quiosque_dispositivos : regista
    estabelecimentos ||--o{ notificacoes_colaboradores : contém
    colaboradores ||--o{ notificacoes_colaboradores : recebe
    turnos ||--o{ notificacoes_colaboradores : referencia
    limites_tentativas_ip {
        char ip_hash PK
        datetime janela_inicio
        smallint tentativas
        datetime bloqueado_ate
        datetime atualizado_em
    }
```

`limites_tentativas_ip` é uma tabela autónoma de controlo de tentativas por endereço de origem. A chave primária contém apenas o HMAC-SHA-256 do IP, não o endereço em texto simples; por isso, não tem relação por chave estrangeira com as entidades de negócio.

`turnos` regista `turno_codigo`, pausa planeada, etiqueta de época e nota de revisão. `folgas_colaboradores` regista as folgas por pessoa/data. `stock_produtos` guarda o catálogo e as quantidades atuais; `stock_movimentos` mantém o histórico das alterações; `push_subscricoes` guarda as subscrições Web Push da gerência. `quiosque_dispositivos` guarda a identificação, o hash SHA-256, o estado e a data de revogação de cada tablet, sem persistir a chave original. `notificacoes_colaboradores` guarda avisos individuais de turnos e decisões de trocas, com estado de leitura.

`picagens.turno_id` é único: no MVP existe um registo de presença por turno. Se o modelo de negócio exigir vários segmentos de trabalho por turno ou múltiplas entradas/saídas no mesmo turno, este pressuposto deve ser revisto antes de produção.
