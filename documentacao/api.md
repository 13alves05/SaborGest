# API SaborGest - versão 1

Base local: `http://localhost/saborgest/api/v1`  
Base de produção: por confirmar com o docente/alojamento da UA. Não assumir o domínio nem a subpasta; usar apenas a URL HTTPS efetivamente confirmada.

As operações utilizam apenas `GET` e `POST`. Os identificadores enviados nos corpos JSON têm de ser inteiros positivos; os filtros de query string recebem a representação decimal canónica, sem zeros iniciais. Booleanos, floats, arrays, objetos, zero e strings não canónicas não são aceites como IDs. Respostas JSON:

```json
{"ok":true,"dados":{"mensagem":"..."}}
```

ou:

```json
{"ok":false,"erro":{"codigo":"erro_validacao","mensagem":"..."}}
```

## Autenticação

| Método | Endpoint | Acesso | Descrição |
|---|---|---|---|
| POST | `/autenticacao/iniciar-sessao.php` | Público | Início de sessão de gerência, devolve JWT de curta duração para testes da API |
| GET | `/quiosque/colaboradores.php` | Chave de dispositivo | Lista ID, código e nome dos colaboradores ativos do estabelecimento configurado para o quiosque |
| POST | `/quiosque/iniciar-sessao.php` | Chave de dispositivo + código de colaborador + PIN | Valida o tablet, o `colaborador_codigo` e o PIN de seis dígitos; devolve JWT limitado ao colaborador. `colaborador_id` continua aceite temporariamente para compatibilidade com clientes antigos |

Para rotas protegidas, enviar `Authorization: Bearer <token>`.

O início de sessão da gerência (`POST /autenticacao/iniciar-sessao.php`) e o login Web partilham a limitação de tentativas por IP: 20 falhas numa janela de 15 minutos ativam um bloqueio de 15 minutos. Este endpoint responde HTTP `429` enquanto o IP estiver bloqueado. O início de sessão do quiosque usa, adicionalmente, o bloqueio de tentativas por colaborador/PIN; não se deve confundir esse mecanismo com o limite por IP da gerência.

O início de sessão do quiosque recebe `colaborador_codigo` e `pin` no corpo JSON. O campo `colaborador_id` mantém-se temporariamente aceite para compatibilidade com clientes antigos.

Todos os pedidos do quiosque exigem também o cabeçalho de autenticação do dispositivo:

```http
X-Kiosk-Device-Key: <chave aleatória de 64 caracteres hexadecimais>
```

### Configurar, migrar e revogar tablets

1. Abrir **Dispositivos** no painel Web da gerência.
2. Registar o aparelho com uma identificação, por exemplo `Tablet do balcão`. Se deixares o campo de chave existente vazio, o servidor gera uma chave aleatória de 256 bits e apresenta-a uma única vez. Introduz essa chave na aplicação Android.
3. Para migrar um tablet já configurado, cola no campo de chave existente a chave que ele já utiliza. Assim, o Android não precisa de ser reconfigurado. Depois de migrares todos os tablets antigos, podes retirar os respetivos hashes da lista legada `app.quiosque_dispositivo_chave_hashes` em `configuracao.php`.
4. O servidor guarda apenas o hash SHA-256 da chave. A chave original fica guardada cifrada pelo Android Keystore no tablet e não é recuperável pelo painel.
5. Para um tablet perdido ou roubado, carregar em **Revogar** no painel. O registo passa a inativo e os pedidos seguintes são recusados, incluindo pedidos que apresentem JWT de colaboradores emitidos anteriormente nesse tablet. A chave revogada não pode ser reativada; regista um novo dispositivo com uma nova chave para o substituir.

A tabela `quiosque_dispositivos` associa cada chave a um estabelecimento e mantém o estado e a data de revogação. `push_subscricoes` continua exclusiva das subscrições Web Push e não é usada para autenticação de tablets. A lista `app.quiosque_dispositivo_chave_hashes` mantém-se apenas como compatibilidade transitória para instalações antigas. Em produção, a API e a aplicação devem comunicar sempre por HTTPS.

O JWT do colaborador inclui o hash da chave do tablet em que foi iniciado. Todas as rotas do quiosque que exigem colaborador JWT validam novamente a chave e o estado do dispositivo em cada pedido; copiar apenas o JWT para outro dispositivo não permite consultar o horário nem registar picagens. A revogação invalida também as sessões de colaboradores desse tablet.


## Quiosque

| Método | Endpoint | Acesso | Exemplo de corpo/query |
|---|---|---|---|
| GET | `/quiosque/estado.php` | Chave de dispositivo + colaborador JWT | Estado e ação seguinte do próprio registo |
| GET | `/quiosque/horario.php?mes=2026-10` | Chave de dispositivo + colaborador JWT | Horário mensal próprio, se autorizado |
| POST | `/quiosque/picar.php` | Chave de dispositivo + colaborador JWT | `{"acao":"entrada"}` ou `saida`; `fim_pausa` apenas para concluir uma pausa iniciada numa versão anterior. Novos inícios de pausa são recusados. |
| GET | `/quiosque/trocas.php` | Chave de dispositivo + colaborador JWT | Pedidos em que participa; `?opcoes=1` devolve turnos próprios e turnos futuros de colegas ativos que tenham ativado voluntariamente `aceita_trocas_turno` (sem nomes de terceiros), além do estado da preferência do próprio colaborador |
| POST | `/quiosque/trocas.php` | Chave de dispositivo + colaborador JWT | Criar pedido: `{"acao":"request","requerente_turno_id":1,"alvo_turno_id":2,"pedido_nota":"..."}`; preferência individual: `{"acao":"definir_disponibilidade","aceita_trocas_turno":true}` |
| GET/POST | `/quiosque/notificacoes.php` | Chave de dispositivo + colaborador JWT | GET lista até 50 notificações próprias e devolve `nao_lidas`; POST `marcar_lida` com `id` ou `marcar_todas_lidas` |
| GET | `/quiosque/produto-stock.php?codigo_barras=5601234567890` | Chave de dispositivo + colaborador JWT | Consulta um produto ativo pelo código exato, limitado ao estabelecimento do colaborador; devolve o código lido mesmo sem correspondência. Quando encontrado, devolve apenas nome, categoria, unidade, quantidade, mínimo e indicador de stock baixo, sem expor o ID interno do produto |

A ação de entrada só é aceite com turno elegível. A app não deve mostrar sucesso até a API confirmar a gravação.

### Notificações internas

A tabela `notificacoes_colaboradores` guarda avisos de turnos atribuídos, atualizados, retirados ou cancelados e decisões de trocas. Cada colaborador só pode consultar e marcar as suas próprias notificações. A gerência vê os últimos avisos e o respetivo estado de leitura em `painel/turnos.php`. A caixa interna não depende de FCM: a aplicação sincroniza quando existe uma sessão válida e pode apresentar notificações locais. Não existe ainda entrega remota em tempo real com a aplicação fechada. Para instalações existentes, aplicar uma única vez `base_dados/instalacao_completa.sql (bloco de notificações)`, após backup.

## Gestão (JWT de gerência, utilizado nos testes Bruno)

| Método | Endpoint | Acesso | Operações POST |
|---|---|---|---|
| GET/POST | `/gerencia/colaboradores.php` | Gerência | `criar`, `atualizar`, `desativar`, `reativar`; GET lista e pesquisa. Email duplicado devolve 409 (`email_colaborador_existe`); `atualizar` aceita opcionalmente `admissao_data` e `contratados_semanais_minutos`, com registo de valores anteriores na auditoria. `reativar` recusa colaboradores já ativos e com o PIN bloqueado por segurança |
| GET/POST | `/gerencia/turnos.php` | Gerência | GET lista turnos e `dias_folga`; POST `criar`, `atualizar`, `cancelar`, `dia_folga_criar`, `dia_folga_cancelar` |
| GET/POST | `/gerencia/assiduidade.php` | Gerência | GET lista incluindo `tipo_registo` (`normal` ou `manual`); POST `criar_em_falta` cria uma picagem manual; POST `registar_saida_em_falta` completa apenas uma saída inexistente num registo aberto ou pendente; POST `aprovar_revisao` (`picagem_id`, `motivo`) confirma as horas reais e fecha o registo. A edição arbitrária de entradas/saídas deixou de estar disponível |
| GET | `/gerencia/horas.php?de=2026-10-01&ate=2026-10-31` | Gerência | Relatório de minutos e horas confirmados por colaborador |
| GET/POST | `/gerencia/trocas.php` | Gerência | GET pedidos; POST `{"acao":"aprovar","id":1}` ou `rejeitar` |

Exemplo de `criar_em_falta`:

```json
{
  "acao": "criar_em_falta",
  "turno_id": 12,
  "entrada_em": "2026-10-19T08:03:00+01:00",
  "saida_em": "2026-10-19T14:01:00+01:00",
  "motivo": "Picagem esquecida, confirmada pela gerência"
}
``` `saida_em` é opcional; sem saída, o registo fica marcado como pendente. A gerência pode depois completar apenas a saída em falta através de `registar_saida_em_falta`; as horas de entrada e uma saída já existente nunca podem ser editadas.



A propriedade `tipo_registo` distingue `normal` de `manual`. Os registos criados pelo quiosque são normais; os criados pela gerência através de `criar_em_falta` são manuais. Para bases de dados existentes, aplicar uma única vez `base_dados/instalacao_completa.sql (bloco de tipo de picagem)` após backup. A tabela `correcoes_picagem` é preservada apenas como histórico legado; as novas operações são registadas em `registos_auditoria`. Não existe endpoint para alterar horas já registadas. Para completar uma saída em falta, usar `registar_saida_em_falta`, que só aceita registos abertos ou pendentes sem saída e mantém a aprovação obrigatória.

### Horários, folgas e épocas

Os turnos aceitam `turno_codigo` (`M`, `M2`, `T`, `P`, `CUSTOM`), `inicio_em` e `fim_em` com offset ISO 8601. Podem incluir `prevista_pausa_inicio_em`, `prevista_pausa_fim_em`, `epoca_etiqueta` (por exemplo `Natal 2026`), `legal_revisao_nota` e `notas`. O campo `naoremunerada_pausa_minutos` é calculado a partir da pausa planeada. Os avisos de `horario_precisa_revisao` são verificações preliminares; não constituem parecer legal.

Para registar uma folga, enviar `POST /gerencia/turnos.php` com o token da gerência:

```json
{
  "acao": "dia_folga_criar",
  "colaborador_id": 12,
  "data_trabalho": "2026-10-25",
  "epoca_etiqueta": "Natal 2026",
  "notas": "Folga semanal"
}
```

Para cancelar: `{"acao":"dia_folga_cancelar","id":3}`. Uma folga agendada impede a criação de um turno que toque nessa data. A consulta `GET /gerencia/turnos.php?de=2026-10-01&ate=2026-10-31` devolve `turnos` e `dias_folga`. A API do quiosque também devolve as folgas do próprio colaborador em `dias_folga`.

### Formato de datas

Datas de filtros: `AAAA-MM-DD`, interpretadas como datas do calendário `Europe/Lisbon`. Datas/hora no corpo de pedidos: ISO 8601 com offset. Exemplo de hora local no fim de outubro: `2026-10-19T08:00:00+01:00`. A API converte para UTC antes de guardar.

### Consulta de stock pelo colaborador

O endpoint `GET /quiosque/produto-stock.php?codigo_barras=...` exige simultaneamente a chave do tablet e o JWT do colaborador. Confirma que o colaborador continua ativo e pesquisa apenas produtos ativos do estabelecimento associado ao token. Não aceita um ID de estabelecimento enviado pelo Android e não permite criar produtos nem registar movimentos. A resposta inclui o código consultado e uma lista vazia quando não existe correspondência. A aplicação apresenta sempre o código lido e, quando existe produto, o nome, categoria, unidade, quantidade atual e stock mínimo.

### Gestão de stock

Os endpoints de stock usam JWT de gerência e limitam cada operação ao estabelecimento associado ao token. Enviar o cabeçalho `Authorization: Bearer <token>`.

| Método | Endpoint | Operação |
|---|---|---|
| GET | `/gerencia/produtos-stock.php?q=...` | Lista até 100 produtos ativos; pesquisa por código de barras exato ou nome |
| POST | `/gerencia/produtos-stock.php` | Cria um produto e regista o stock inicial |
| POST | `/gerencia/movimentos-stock.php` | Regista uma entrada, saída, desperdício ou ajuste |

Exemplo de criação de produto:

```json
{
  "codigo_barras": "5601234567890",
  "nome": "Farinha",
  "categoria": "Ingredientes",
  "unidade": "kg",
  "quantidade": 5,
  "minimo_quantidade": 1
}
```

As unidades aceites são `un`, `kg`, `g`, `l` e `ml`. `codigo_barras` é opcional (máximo de 80 caracteres, sem caracteres de controlo) e, quando preenchido, não pode repetir-se no mesmo estabelecimento, incluindo em produtos desativados. `nome` é obrigatório (máximo de 160 caracteres); `categoria` é opcional (máximo de 100 caracteres). `quantidade` e `minimo_quantidade` têm de ser numéricos, não negativos e não superiores a `999999999.999`; são normalizados para três casas decimais. No contrato JSON da API, os decimais usam ponto (`1.25`); strings numéricas também têm de usar ponto. A vírgula decimal é aceite nos formulários localizados do painel Web, mas não é convertida pela API. Se a quantidade inicial for superior a zero, é criado também um movimento `entrada_stock` na mesma transação; se for zero, o produto é criado sem movimento inicial.

Exemplo de movimento:

```json
{
  "produto_id": 1,
  "movimento_tipo": "saida_stock",
  "quantidade": 0.5,
  "nota": "Consumo na preparação"
}
```

Os tipos permitidos são `entrada_stock`, `saida_stock`, `desperdicio` e `ajuste`. `produto_id` tem de ser um inteiro positivo e o produto tem de estar ativo no estabelecimento do token. Num `ajuste`, `quantidade` representa o stock total final e pode ser `0`; nos restantes tipos representa uma alteração positiva, com mínimo efetivo de `0.001` após arredondamento a três casas decimais. A quantidade não pode exceder `999999999.999`. Uma saída ou desperdício que torne o stock negativo é rejeitado com HTTP 409. `nota` é opcional e pode ter até 500 caracteres. A atualização do produto, o histórico e a auditoria são gravados na mesma transação; a API responde com HTTP 201 e devolve `produto_id`, `quantidade_antes`, `quantidade_depois` e `stock_baixo`.

#### Idempotência dos movimentos Android

Todos os pedidos a `POST /gerencia/movimentos-stock.php` têm de incluir `Idempotency-Key` com um UUID. A aplicação gera uma chave por operação lógica e guarda, cifrados pelo Android Keystore, a chave e o payload exato antes de enviar o pedido.

```http
Authorization: Bearer <token>
Idempotency-Key: 7f3b2e8a-0f47-4a0e-9f2d-2f4d0d6b7c81
Content-Type: application/json
```

- Se a mesma chave for repetida pelo mesmo gerente com o mesmo conteúdo, a API devolve o resultado original sem voltar a atualizar o stock ou inserir auditoria; a repetição responde HTTP 200 e inclui `repetido: true`. O primeiro pedido responde HTTP 201 com `repetido: false`. Em qualquer resposta, `quantidade_depois` é a fotografia do stock imediatamente após esse movimento, não necessariamente o stock atual se ocorrerem movimentos posteriores. O Android identifica o replay e pede nova pesquisa antes de voltar a apresentar a quantidade atual.
- Se a chave for reutilizada com conteúdo diferente, a API responde HTTP 409 (`chave_idempotencia_reutilizada`) e não cria outro movimento.
- Uma chave ausente ou fora do formato UUID responde HTTP 400.
- Depois de timeout, perda de ligação ou erro 5xx, o Android mantém a operação cifrada e oferece a repetição com a mesma chave e o mesmo payload. Não deve gerar uma chave nova enquanto o resultado anterior não estiver confirmado.
- A chave é única em toda a instalação, evitando que uma pendência reenviada com outro estabelecimento crie um segundo movimento. O hash do pedido inclui estabelecimento e gerente autenticados, produto, tipo, quantidade normalizada e nota.

Para bases de dados existentes, aplicar uma única vez `base_dados/instalacao_completa.sql (bloco de idempotência)` após backup e antes de atualizar a API/aplicação. O instalador completo já inclui as colunas e a restrição única. Os movimentos históricos mantêm as colunas de idempotência a `NULL`.

A aplicação Android atual permite registar entradas, saídas e desperdício. A criação inicial de produtos e os ajustes ao total são feitos no painel Web.

### Códigos HTTP usados

- `200`: operação concluída.
- `201`: registo criado.
- `400`: JSON inválido.
- `405`: método HTTP não permitido para o endpoint.
- `429`: limite de tentativas por IP atingido; aguardar o fim do bloqueio. No login da gerência, a resposta inclui `Retry-After: 900`.
- `401`: falta autenticação ou credenciais inválidas.
- `403`: autenticação válida sem permissão.
- `404`: recurso inexistente.
- `409`: conflito de estado, sobreposição ou duplicação lógica.
- `422`: validação de dados.
- `423`: conta/PIN temporariamente bloqueado.
- `503`: dependência JWT ou base de dados indisponível.

Erros internos são registados no log do servidor, não devolvidos à app.


**Quiosque e estabelecimento:** o MVP configura um estabelecimento por instalação através de `app.quiosque_estabelecimento_id` em `configuracao.php`. A lista de colaboradores e o início de sessão por PIN exigem uma chave de dispositivo autorizada e ficam limitados a esse estabelecimento. Se o ID for `null`, a API rejeita o acesso ao quiosque com HTTP `503` (`quiosque_nao_configurado`). O estabelecimento tem de ser definido explicitamente; a aplicação não escolhe automaticamente o primeiro estabelecimento.

A preferência `aceita_trocas_turno` é controlada pelo próprio colaborador autenticado no Android e começa desativada. Para instalações existentes, aplicar uma única vez `base_dados/instalacao_completa.sql (bloco de preferência de trocas)` após backup; o instalador completo já inclui a coluna. Desativar a preferência impede novos pedidos, mas não cancela pedidos que já tenham sido enviados. A desativação do colaborador limpa esta preferência; uma reativação não volta a disponibilizar os turnos sem nova adesão do próprio.
