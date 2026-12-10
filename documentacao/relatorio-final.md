# Relatório final do SaborGest

> **Versão de trabalho:** relatório reconstruído para a candidata `release/candidato-ua-2026-11`, apresentada na PR #20. A `main` continua no commit `b672518d5021a2ec043084d30c03d1bb32784366`. Este documento ainda é um rascunho: a candidata não foi compilada nem validada integralmente e o relatório deve ser atualizado com o commit final e os resultados reais antes de exportar para PDF.

**Atualização técnica de 03/12/2026:** a candidata inclui os componentes Android de PM, recursos de internacionalização PT/EN, sessão cifrada, painel PHP, API e documentação técnica. A revisão atual é estática. Não foram executados `php -l`, testes PHP/MySQL, Gradle Sync, compilação Android ou testes na UA. Este relatório continua em rascunho e deve ser preenchido com resultados reais.


## Identificação

- Projeto: SaborGest
- Curso: CTeSP em Desenvolvimento de Software
- Instituição: Escola Superior Aveiro Norte, Universidade de Aveiro
- Ano letivo: 2026/2027
- Unidade curricular a que se destina este relatório: Programação em Ambiente Web
- Autor: Leonardo Alves
- Docente: [confirmar]
- Data: [preencher na entrega]

## Resumo

O SaborGest é um protótipo académico de gestão de horários, assiduidade e stock para pequenos estabelecimentos de padaria, pastelaria e restauração. A solução reúne um painel Web destinado à gerência, uma API em PHP e uma aplicação Android utilizada como quiosque de picagens e para algumas operações de stock.

O painel Web permite gerir colaboradores, turnos, folgas, picagens, correções, trocas de turnos e horas trabalhadas. A aplicação Android permite a identificação do colaborador por PIN, o registo de entrada e saída, a consulta do horário pessoal quando autorizada e operações de stock destinadas à gerência. Os dois clientes utilizam a mesma base de dados através das regras implementadas no servidor.

A aplicação foi desenvolvida com PHP, PDO, MySQL/MariaDB, HTML, CSS e JavaScript. A componente Android utiliza Kotlin, layouts XML, View Binding e Retrofit. A API comunica através de JSON e utiliza JWT para autenticação dos pedidos protegidos.

A versão analisada inclui testes automatizados e registos de testes de integração anteriores, mas ainda existem cenários manuais por executar, validações Android por fazer e tarefas de publicação por confirmar no alojamento da UA. O sistema não constitui uma certificação de conformidade laboral nem deve ser utilizado com dados reais sem a validação das condições legais e de proteção de dados aplicáveis.

## 1. Introdução

### 1.1. Enquadramento

Em pequenos negócios que combinam padaria, pastelaria, cozinha, fabrico, restauração e take-away, os horários podem variar entre turnos de manhã, tarde, fabrico e folgas. Também podem existir alterações durante épocas de maior atividade, como o Natal.

O SaborGest foi pensado para reunir num único sistema a informação relacionada com colaboradores, horários previstos, presenças reais e movimentos básicos de stock. O projeto considera um cenário de demonstração com funções de balcão, cozinha e fabrico, sem assumir que as regras de horário configuradas são aplicáveis a todos os estabelecimentos.

### 1.2. Problema

Quando o planeamento de turnos, as trocas, as picagens e as correções são mantidos em suportes separados, torna-se mais difícil consultar a informação atualizada e perceber o que foi planeado, o que foi efetivamente realizado e que alterações foram feitas.

O projeto procura reduzir essa dispersão, permitindo à gerência consultar e atualizar a informação num painel Web e aos colaboradores registar a presença num quiosque Android. As alterações relevantes ficam associadas a registos de auditoria.

Este enquadramento corresponde ao problema definido para o protótipo. Não representa um estudo quantitativo nem uma avaliação formal de um conjunto de empresas.

### 1.3. Objetivos

O objetivo geral consiste em desenvolver uma aplicação que apoie a gestão de colaboradores, turnos, folgas e assiduidade, complementada por gestão básica de stock.

Os objetivos específicos são:

1. Registar colaboradores e respetivos dados de acesso.
2. Criar e consultar turnos e folgas por colaborador.
3. Sugerir horários de referência para os códigos M, M2 e T e permitir horários P e CUSTOM.
4. Registar entradas e saídas, mantendo a possibilidade de concluir pausas legadas que já estejam em curso.
5. Permitir a consulta do horário mensal pelo próprio colaborador, quando autorizado.
6. Permitir à gerência completar uma saída em falta uma única vez e aprovar picagens pendentes com motivo e auditoria, sem editar arbitrariamente horas já registadas.
7. Consultar e exportar horas confirmadas.
8. Gerir pedidos de troca de turnos.
9. Registar produtos e movimentos básicos de stock.
10. Aplicar controlos de autenticação, autorização, integridade e auditoria.
11. Documentar a arquitetura, a base de dados, a API e os testes.

### 1.4. Organização do relatório

O relatório apresenta os requisitos e os principais utilizadores, descreve a arquitetura e a base de dados, explica a organização do painel Web e da API, resume a aplicação Android e os módulos implementados e termina com os testes, limitações e estado da publicação.

## 2. Análise e requisitos

### 2.1. Utilizadores e intervenientes

O sistema considera os seguintes perfis:

- **Gerente:** utiliza o painel Web para gerir colaboradores, turnos, folgas, picagens, correções, trocas, horas e stock. O acesso está limitado aos estabelecimentos associados à conta.
- **Colaborador:** utiliza o quiosque Android para se identificar por PIN, registar a entrada e saída e, quando tem autorização, consultar o próprio horário.
- **Responsável pelo estabelecimento:** confirma os horários, os procedimentos internos, as permissões e as regras de funcionamento que devem ser aplicadas.
- **Docente/avaliador:** analisa a solução, a implementação, a documentação e a capacidade de explicar as decisões técnicas.

### 2.2. Âmbito funcional

A versão analisada inclui:

- Painel Web de gestão.
- Autenticação da gerência por sessão PHP.
- Gestão de colaboradores, incluindo criação, consulta, edição, desativação e reativação.
- Planeamento de turnos e registo de folgas.
- Registo de entradas e saídas; conclusão apenas de pausas reais legadas que já estejam abertas.
- Consulta de picagens, registo de picagens manuais em falta, conclusão de saída em falta e aprovação auditável de revisões.
- Pedidos e decisões de troca de turnos.
- Relatórios de horas e exportação CSV.
- API REST em PHP/JSON.
- Quiosque Android com autenticação do tablet e PIN do colaborador.
- Consulta do horário pessoal, quando autorizada.
- Gestão básica de stock, com produtos, códigos de barras, entradas, saídas, desperdício, ajustes, histórico e alertas.

Ficam fora do âmbito do MVP o POS completo, vendas e faturação, compras e fornecedores, contabilidade, processamento salarial, receitas, consumo automático de ingredientes pela produção, gestão detalhada do fabrico e geração automática de escalas para toda a equipa.

### 2.3. Requisitos funcionais e não funcionais

Os requisitos funcionais estão organizados em `documentacao/especificacao-requisitos.md`. Entre os principais encontram-se:

- Autenticação da gerência.
- Criação, consulta, edição e desativação de colaboradores.
- Planeamento de turnos e folgas.
- Prevenção de sobreposições.
- Registo de assiduidade no quiosque.
- Consulta do horário próprio.
- Correções auditáveis.
- Relatórios de horas.
- Trocas de turnos.
- Gestão básica de stock.

Os requisitos não funcionais incluem utilização de PDO e prepared statements, armazenamento de hashes de palavras-passe e PINs, separação de permissões por empresa e estabelecimento, comunicação JSON, utilização de GET e POST, apresentação de horas no fuso `Europe/Lisbon` e separação da configuração privada do código.

Os estados da especificação devem ser lidos como estado do código, não como prova de que todos os percursos foram testados. A validação de cada requisito depende dos testes indicados em `documentacao/testes.md`.

### 2.4. Regras de negócio

As regras principais encontram-se em `documentacao/regras-negocio.md` e incluem:

- O horário previsto e a presença real são mantidos separadamente.
- O sistema rejeita sobreposições de turnos do mesmo colaborador.
- A entrada só é aceite quando existe um turno elegível e ainda não existe uma picagem associada.
- Existe um registo de picagem por turno.
- A saída exige uma presença em aberto e não pode ser registada enquanto existir uma pausa legada por terminar.
- O quiosque já não permite iniciar novas pausas; `fim_pausa` existe apenas para concluir pausas abertas em versões anteriores, mesmo que a opção de pausas tenha sido entretanto desativada.
- As horas confirmadas são calculadas a partir das entradas e saídas reais, descontando pausas reais concluídas quando aplicável ou a pausa planeada não remunerada do turno.
- As trocas revalidam os turnos e são efetuadas numa transação.
- A gerência não pode editar arbitrariamente horas já registadas: pode completar uma saída em falta uma única vez, com motivo, e aprovar expressamente a revisão; a decisão é guardada em `registos_auditoria`. `correcoes_picagem` mantém apenas o histórico legado.
- O colaborador é identificado através do JWT; a API não deve confiar num identificador de colaborador enviado livremente pelo cliente.
- As datas operacionais são guardadas em UTC e apresentadas em `Europe/Lisbon`.
- Os avisos laborais são preliminares e não substituem a análise do contrato ou do instrumento de regulamentação coletiva aplicável.

Os códigos de turno configurados são M, M2, T, P e CUSTOM. A folga F é guardada numa tabela própria e não como um turno fictício.

## 3. Arquitetura e tecnologias

### 3.1. Arquitetura geral

A solução está organizada em quatro componentes: painel Web, API, aplicação Android e base de dados.

```mermaid
flowchart TD
    G[Gerência] --> W[Painel Web PHP]
    C[Colaborador] --> A[Aplicação Android Kotlin]
    W --> D[Regras comuns PHP]
    A --> R[API REST PHP / JSON]
    R --> D
    D --> DB[(MySQL / MariaDB)]
```

O painel Web utiliza diretamente as funções partilhadas em `comum/`. A aplicação Android comunica com o servidor através da API. As duas componentes utilizam a mesma base de dados, evitando manter cópias independentes dos horários, picagens ou quantidades de stock.

### 3.2. Tecnologias utilizadas

| Componente | Tecnologias identificadas no projeto |
|---|---|
| Backend | PHP 8.3+, PDO |
| Base de dados | MySQL/MariaDB, InnoDB, utf8mb4 |
| Painel Web | PHP, HTML, CSS, JavaScript e Bootstrap local |
| API | PHP, JSON, métodos GET e POST |
| Autenticação API | JWT assinado com HMAC-SHA256 |
| Android | Kotlin, XML Views, View Binding, Retrofit e Gson |
| Ambiente Android | JDK 17, Android SDK Platform 35, min SDK 27 |
| Servidor académico previsto | IIS com PHP e MySQL/MariaDB |

As versões efetivamente utilizadas devem ser confirmadas no ambiente de desenvolvimento e na compilação final. A lista acima não substitui essa confirmação.

### 3.3. Base de dados

A base de dados utiliza um modelo relacional e está preparada para separar empresas e estabelecimentos. As relações são implementadas através de chaves primárias, chaves estrangeiras, índices e restrições de unicidade.

O instalador completo da versão candidata cria 18 tabelas: 

| Tabela | Finalidade |
|---|---|
| `empresas` | Registo das empresas |
| `estabelecimentos` | Estabelecimentos associados a cada empresa |
| `gerentes` | Contas de gerência |
| `gerentes_estabelecimentos` | Permissões de gerência por estabelecimento |
| `colaboradores` | Dados dos colaboradores e hash do PIN |
| `turnos` | Horários previstos |
| `folgas_colaboradores` | Folgas por colaborador e data |
| `picagens` | Entradas e saídas reais |
| `pausas_picagem` | Histórico de pausas reais; nesta candidata só é possível concluir pausas abertas de versões anteriores |
| `correcoes_picagem` | Histórico legado de alterações antigas; a candidata já não permite edição arbitrária nem grava novas linhas nesta tabela |
| `turno_troca_pedidos` | Pedidos e decisões de troca |
| `registos_auditoria` | Registo de ações relevantes |
| `stock_produtos` | Produtos e quantidades atuais |
| `stock_movimentos` | Histórico de entradas, saídas, desperdícios e ajustes; inclui chave/hash de idempotência para movimentos Android |
| `push_subscricoes` | Subscrições de notificações Web Push |
| `limites_tentativas_ip` | Controlo de tentativas de autenticação por IP, guardando apenas HMAC-SHA-256 do endereço |
| `quiosque_dispositivos` | Tablets autorizados, com hash da chave, estabelecimento e estado de revogação |
| `notificacoes_colaboradores` | Avisos individuais de turnos e decisões de trocas |

As tabelas de colaboradores, turnos, folgas e picagens estão associadas ao estabelecimento. As tabelas de gerência permitem associar uma conta a um ou mais estabelecimentos da mesma empresa. Os movimentos de stock mantêm a relação com o produto e o estabelecimento.

A tabela `picagens` tem uma restrição de unicidade sobre `turno_id`, pelo que o modelo atual prevê um registo de presença por turno. Se o modelo de utilização vier a exigir vários períodos de trabalho no mesmo turno, esta decisão terá de ser revista.

Os campos DATETIME operacionais são guardados em UTC. A apresentação dos horários utiliza o fuso `Europe/Lisbon`. O total de horas é calculado a partir dos registos fechados e das pausas aplicáveis, em vez de manter um total redundante que possa ficar desatualizado.

O diagrama entidade-relação encontra-se em `documentacao/diagrama-er.md` e representa as 18 tabelas do instalador, incluindo stock, notificações, dispositivos do quiosque e controlo de tentativas por IP.

### 3.4. Estrutura da aplicação Web

A aplicação Web está organizada principalmente nas seguintes pastas:

| Pasta/ficheiro | Responsabilidade |
|---|---|
| `painel/` | Páginas de gestão e autenticação da gerência |
| `painel/recursos/` | CSS, JavaScript, logótipos, favicon e bibliotecas locais |
| `api/` | Arranque comum dos endpoints |
| `api/v1/` | Endpoints REST organizados por autenticação, gerência e quiosque |
| `comum/` | Acesso à base de dados, segurança, regras de negócio e funções partilhadas |
| `base_dados/` | Instalador SQL completo |
| `utilitarios/` | Scripts de configuração, criação de gerência, geração de chaves e testes |
| `android/` | Projeto Android |
| `documentacao/` | Requisitos, arquitetura, API, testes, instalação e defesa |
| `bruno/` | Coleção de pedidos para testar a API |
| `configuracao.exemplo.php` | Modelo da configuração local |

O painel utiliza uma página PHP por área funcional. A autenticação é feita através de sessões PHP. As operações de formulário utilizam POST e token CSRF, e as saídas apresentadas ao utilizador são escapadas.

### 3.5. Estrutura da API

A API está disponível sob o caminho `api/v1/` e utiliza JSON. Na versão destinada ao alojamento académico, as operações utilizam GET e POST.

Os endpoints principais são:

| Método | Endpoint | Acesso | Finalidade |
|---|---|---|---|
| POST | `/autenticacao/iniciar-sessao.php` | Público | Autenticação da gerência para utilização da API |
| GET | `/quiosque/colaboradores.php` | Chave do dispositivo | Lista colaboradores ativos do estabelecimento do quiosque |
| POST | `/quiosque/iniciar-sessao.php` | Chave do dispositivo e PIN | Autentica o colaborador |
| GET | `/quiosque/estado.php` | Chave e JWT do colaborador | Consulta o estado da picagem |
| GET | `/quiosque/horario.php` | Chave e JWT do colaborador | Consulta o horário pessoal autorizado |
| POST | `/quiosque/picar.php` | Chave e JWT do colaborador | Regista entrada/saída e permite concluir uma pausa legada já aberta; novos inícios de pausa são recusados |
| GET/POST | `/gerencia/colaboradores.php` | JWT de gerência | Consulta e gere colaboradores |
| GET/POST | `/gerencia/turnos.php` | JWT de gerência | Consulta e gere turnos e folgas |
| GET/POST | `/gerencia/assiduidade.php` | JWT de gerência | Consulta, corrige e revê picagens |
| GET | `/gerencia/horas.php` | JWT de gerência | Consulta horas confirmadas |
| GET/POST | `/gerencia/trocas.php` | JWT de gerência | Consulta e decide trocas |
| GET/POST | `/gerencia/produtos-stock.php` | JWT de gerência | Pesquisa e cria produtos |
| POST | `/gerencia/movimentos-stock.php` | JWT de gerência | Regista movimentos de stock |

Os pedidos protegidos utilizam o cabeçalho `Authorization: Bearer <token>`. Os pedidos do quiosque exigem também a chave do dispositivo no cabeçalho `X-Kiosk-Device-Key`.

A API devolve respostas JSON com indicação de sucesso ou erro. Os códigos HTTP utilizados incluem 200, 201, 400, 401, 403, 404, 405, 409, 422, 423 e 503, conforme o tipo de operação e falha.

## 4. Implementação

### 4.1. Painel Web

O painel Web disponibiliza as áreas de início de sessão, visão geral, colaboradores, turnos, assiduidade, horas, trocas e stock.

A gerência pode criar colaboradores, consultar e editar os seus dados, desativar ou reativar registos e definir os turnos e folgas. A área de assiduidade permite consultar picagens, registar presenças manuais em falta, completar uma saída inexistente uma única vez e aprovar revisões com motivo e auditoria. As horas já registadas não podem ser editadas arbitrariamente; as decisões ficam em `registos_auditoria` e `correcoes_picagem` permanece como histórico legado. O relatório de horas considera os registos fechados e permite exportação CSV.

O painel utiliza código PHP partilhado para as regras de acesso, validação e ligação à base de dados. Os pedidos de formulário utilizam CSRF e as consultas são feitas através de PDO com prepared statements.

### 4.2. API

A API separa as operações de gerência das operações do quiosque. Os endpoints de gerência exigem um JWT com o papel adequado e confirmam o acesso ao estabelecimento. Os endpoints do quiosque exigem a chave autorizada do tablet e, depois do início de sessão, um JWT associado ao colaborador e ao dispositivo.

As operações que alteram dados sensíveis, como picagens em falta, aprovações de revisão, trocas e movimentos de stock, validam os dados no servidor. As operações que precisam de atualizar várias tabelas utilizam transações para evitar gravações incompletas.

### 4.3. Aplicação Android

A aplicação Android está desenvolvida em Kotlin e utiliza layouts XML e View Binding. A comunicação com a API é feita através de Retrofit, com conversão JSON através de Gson.

A aplicação tem três ecrãs funcionais principais:
- `AtividadePrincipal`: quiosque de picagens, identificação do colaborador, autenticação por PIN, estado da presença, registo de entrada/saída e consulta do horário.
- `AtividadeStock`: autenticação da gerência, pesquisa de produtos por código de barras ou texto e registo de entradas, saídas e desperdício.
- `AtividadeConsultaStock`: consulta de stock por colaboradores, através de leitura de código de barras ou introdução manual. O endpoint exige a chave do tablet e o JWT do colaborador, limita os resultados ao estabelecimento da sessão e não permite criar produtos nem alterar movimentos.

A chave do tablet é guardada de forma cifrada através do Android Keystore. Os ecrãs que tratam PIN ou palavra-passe utilizam `FLAG_SECURE` para impedir capturas de ecrã e a apresentação de miniaturas nos recentes.

A versão candidata `release/candidato-ua-2026-11` integra RecyclerView e adapter, ecrã de detalhe do colaborador, menu Android, recursos de idioma em português e inglês e persistência cifrada das sessões do quiosque e da gerência com AES-GCM e Android Keystore. Estas alterações estão presentes no código da candidata, mas ainda não foram submetidas a Gradle Sync, compilação Debug/Release nem testes num emulador ou dispositivo. A sua implementação não deve ser apresentada como validação funcional até esses testes serem executados.

### 4.4. Gestão de stock

A gestão básica de stock permite criar produtos, associar códigos de barras, definir unidade, quantidade atual e quantidade mínima. Os movimentos disponíveis são entrada, saída, desperdício e ajuste.

Os movimentos são validados no servidor. Uma saída ou desperdício que torne o stock negativo é recusado. As quantidades são normalizadas para três casas decimais, de acordo com a precisão da coluna DECIMAL utilizada na base de dados. O produto, o movimento e o registo de auditoria são atualizados na mesma transação.

A gerência pode pesquisar produtos e registar entradas, saídas e desperdício na aplicação Android; a criação inicial de produtos e os ajustes à quantidade final são realizados no painel Web. Os colaboradores dispõem de um ecrã separado, exclusivamente de consulta por código de barras, sem permissões para criar produtos ou alterar stock. O painel Web e as duas experiências Android utilizam a mesma API e base de dados, respeitando permissões distintas.

As notificações Web Push são opcionais e dependem de HTTPS, configuração VAPID e autorização do utilizador. A utilização com browsers reais ainda não está validada.

### 4.5. Segurança

As principais medidas implementadas são:

- Palavras-passe e PINs guardados através de funções de hash.
- Sessões PHP para a gerência, com expiração por inatividade e regeneração do identificador no início de sessão.
- Token CSRF nos formulários do painel.
- Consultas à base de dados através de PDO e prepared statements.
- JWT assinado com HMAC-SHA256 para os pedidos protegidos da API.
- Verificação do papel e do estabelecimento associado ao token.
- Chave própria por tablet, guardando apenas o hash SHA-256 na configuração do servidor.
- Associação do JWT do colaborador ao hash do dispositivo em que foi emitido.
- Registo de ações importantes em `registos_auditoria`.
- Configuração IIS para bloquear o acesso HTTP a ficheiros e diretórios privados.

O bloqueio por tentativas falhadas existe ao nível da conta e a candidata inclui também limitação independente por endereço IP, com HMAC-SHA-256 e confiança explícita em proxies (R26/R36). Apenas autenticações rejeitadas incrementam o contador por IP; logins válidos não consomem tentativas (R90). A integração, concorrência, migração e expiração desta proteção continuam pendentes de validação (T68-T69/T123).

A conta inicial da gerência é criada por um utilitário de linha de comandos. Não existe um formulário público de registo de contas de gerência. O docente aceitou a criação controlada de contas, pelo que não é necessário abrir um registo público.

### 4.6. Interface e interação

O painel utiliza HTML, CSS e JavaScript, com Bootstrap guardado localmente e estilos próprios. A interface está organizada por áreas funcionais e utiliza formulários e mensagens de estado para orientar a gerência.

A aplicação Android utiliza layouts XML e View Binding. A navegação entre o quiosque e o ecrã de stock é feita através de Activities e Intents.

A responsividade, a acessibilidade e a utilização em diferentes dispositivos devem ser confirmadas através de testes manuais. A existência de breakpoints ou de layouts XML não substitui essa validação.

## 5. Testes e validação

### 5.1. Estratégia de testes

O projeto contém um plano de testes em `documentacao/testes.md`. O plano inclui testes de autenticação, colaboradores, turnos, folgas, picagens, pausas, correções, trocas, relatórios, stock, autenticação do tablet e comportamento perante falhas.

A estratégia documentada inclui:
- Testes utilitários das regras de negócio.
- Testes de configuração e segurança do quiosque.
- Testes de movimentos de stock.
- Validação sintática de PHP e JavaScript.
- Importação do esquema SQL numa base de dados de teste vazia.
- Validação de ficheiros XML.
- Testes manuais de aceitação na instalação local, no alojamento e num dispositivo Android.

### 5.2. Resultados registados

O ficheiro de testes regista os seguintes resultados de execuções anteriores:

| Registo | Resultado documentado |
|---|---|
| R01 | 46 ficheiros PHP passaram `php -l` |
| R02 | 5 scripts JavaScript passaram `node --check` |
| R03 | Testes de assinatura, adulteração, algoritmo e expiração de JWT aprovados |
| R04 | Testes utilitários: 18/18 regras, 11/11 configuração, 11/11 segurança do quiosque e 11/11 movimentos de stock |
| R05 | Importação histórica do instalador numa base vazia (versão anterior, 15 tabelas) |
| R06 | Validação XML de `web.config`, manifesto e configuração de rede Android |
| R07-R19 | Resultados de cenários de picagem, correções, concorrência, isolamento, CSRF, sessão e CSP registados como aprovados |
| R25 | Regressão após revisão de formatação, com testes PHP e percursos de Web registados como aprovados |
| R27 | Verificação estática Android: IDs de binding/layout, 87 referências de strings em PT/EN e IDs do menu sem referências em falta (30/11/2026); não substitui compilação |
| R28 | Verificação estática de nove ficheiros PHP: sem nomes obsoletos nas validações/diretivas e com as APIs nativas corretas (30/11/2026); não substitui `php -l` nem testes funcionais |

Estes registos são os resultados que constam da documentação do projeto. Não foram todos repetidos na presente revisão e não estão associados, em todos os casos, a um commit e evidência individual. Não devem ser apresentados como uma execução integral do commit final sem repetir os testes.

### 5.3. Testes pendentes

Continuam identificados como não executados ou pendentes:

- R20: compilação Android Debug/Release na revisão documentada.
- R21: validação de FLAG_SECURE, Keystore e configuração de rede num dispositivo.
- R22: cookies Secure, HSTS e proxy em HTTPS real no IIS.
- R23: subscrição Web Push com endpoints reais.
- Testes manuais de aceitação T01-T43 e T45-T62, conforme o estado registado no plano. T53-T62 foram acrescentados na candidata e continuam pendentes.
- T52: utilização de JWT de colaborador a partir de outro tablet.
- Testes no alojamento da UA e confirmação da base de dados real.

O teste T44 valida a tarefa Gradle que rejeita uma URL de release inválida. Não constitui, por si só, prova de compilação completa da aplicação.

### 5.4. Limitações da validação

A validação estática e os testes utilitários não substituem os testes de integração com a base de dados, os testes num dispositivo Android real ou a validação no IIS da UA. A publicação e a recuperação de uma cópia de segurança também não podem ser consideradas concluídas sem evidência no ambiente de destino.

## 6. Instalação e publicação

### 6.1. Ambiente de desenvolvimento

A instalação local está documentada para XAMPP, com PHP 8.3.x, Apache, MySQL/MariaDB e a extensão PDO MySQL. O projeto deve ser colocado em `C:\xampp\htdocs\saborgest`.

A configuração local é criada a partir de `configuracao.exemplo.php`. O ficheiro real `configuracao.php` contém credenciais e segredos e não deve ser enviado para o Git. O ficheiro `web.config` protege a instalação no IIS e o `.htaccess` aplica regras equivalentes de proteção HTTP no Apache/XAMPP. O comportamento de ambos os ficheiros ainda tem de ser testado nos respetivos servidores.

### 6.2. Base de dados e configuração

O ficheiro `base_dados/instalacao_completa.sql` da candidata cria 18 tabelas numa base de dados nova e vazia. Não deve ser importado por cima de uma instalação existente.

A conta inicial da gerência é criada pelo utilitário `utilitarios/criar_gerencia.php`. A configuração do quiosque exige um identificador de estabelecimento e hashes de chaves de dispositivos autorizados.

A configuração de produção deve utilizar um segredo JWT próprio e credenciais de base de dados autorizadas. Não devem ser incluídas palavras-passe, PINs, tokens ou chaves neste relatório.

### 6.3. Alojamento da Universidade de Aveiro

O projeto foi preparado para o ambiente académico com IIS e PHP. A URL prevista da aplicação e o caminho da API devem ser confirmados no servidor antes da publicação final.

A publicação exige:
- Confirmar a pasta física e a URL HTTPS efetivas.
- Fazer backup do código e da base de dados.
- Confirmar a estrutura real da base de dados remota.
- Preparar uma migração compatível com o esquema existente, se necessária.
- Criar a configuração privada de produção.
- Enviar apenas os ficheiros necessários para a pasta pública.
- Testar autenticação, permissões, API, picagens, relatórios e stock em HTTPS.

A versão candidata contém um instalador para bases vazias, mas não inclui uma migração incremental aprovada para atualizar a base de dados existente da UA. As migrações antigas identificadas noutra branch utilizam estruturas diferentes e não devem ser executadas na base de dados atual. A estrutura remota deve ser verificada e qualquer migração específica testada numa cópia antes de qualquer alteração.

O endereço de referência indicado para a aplicação é:

- Aplicação Web: https://esan-tesp-ds-paw.web.ua.pt/tesp-ds-g32/projeto/
- API: https://esan-tesp-ds-paw.web.ua.pt/tesp-ds-g32/projeto/api/v1/

Estes são os endereços fornecidos para o projeto. A sua disponibilidade e o funcionamento dos endpoints não foram verificados nesta revisão. O ARCA da UA é um serviço de armazenamento de ficheiros e não deve ser confundido com o alojamento que executa o PHP.

A publicação no IIS e a validação de todos os endpoints no ambiente real permanecem pendentes de evidência.

### 6.4. Aplicação Android

O projeto Android encontra-se na pasta `android/`. A URL de desenvolvimento predefinida aponta para o emulador Android ligado ao XAMPP. Para uma release, a compilação exige uma URL HTTPS com o caminho correto da API.

A compilação de release não configura automaticamente a assinatura da aplicação. A assinatura deve ser preparada fora do repositório e sem guardar chaves ou palavras-passe no Git.

## 7. Limitações e trabalho futuro

A 02/12/2026, a revisão estática sincronizou o diagrama ER com as 18 tabelas do instalador e comparou os exemplos de stock da documentação da API com os campos e valores aceites pelos endpoints. Esta verificação documental não substitui a importação SQL nem os testes de integração.

As limitações identificadas na versão analisada são:

1. Completar e registar os testes manuais de aceitação.
2. Compilar e testar a aplicação Android no Android Studio e num dispositivo.
3. Executar e registar os testes dos requisitos Mobile já implementados na candidata, incluindo compilação, login, persistência, logout, RecyclerView, detalhe, menu, idioma e navegação.
4. Validar cookies Secure, HSTS, proxy e permissões no IIS real.
5. Testar as notificações Web Push com browsers e subscrições reais.
6. Executar os testes de integração, concorrência, migração e expiração da limitação de tentativas por IP já implementada (R26; T68-T69).
7. Preparar uma migração incremental compatível com o esquema atual da base de dados da UA.
8. Confirmar com o docente/sTIC os procedimentos da checklist de instalação e as permissões efetivas do alojamento, sem assumir que a base de dados remota corresponde ao instalador atual.
9. Definir a política de conservação, acessos, backups e proteção de dados com a entidade responsável.
10. Rever as regras de horário à luz do contrato e do IRCT/CCT aplicável.

O sistema apresenta avisos preliminares para algumas situações laborais, mas não calcula automaticamente todas as obrigações legais nem substitui a validação do enquadramento contratual. Também não inclui um POS completo, processamento salarial ou contabilidade.

Na `main` de referência foram identificados problemas em opções de validação e configuração PHP: nomes traduzidos em `FILTER_VALIDATE_INT`, chaves incorretas de `DateTimeImmutable::getLastErrors()` e diretivas `ini_set()` não reconhecidas. As correções foram integradas na candidata #20, mas ainda não foram executadas verificações sintáticas nem testes funcionais nesta versão. O relatório deve ser atualizado para o commit final depois dessas validações.

## 8. Conclusão

O SaborGest reúne num único projeto uma aplicação Web, uma API e uma aplicação Android para apoiar a gestão de colaboradores, horários, assiduidade e stock. A arquitetura separa a interface da gerência, as operações do quiosque e as regras comuns do servidor, utilizando uma base de dados relacional partilhada.

A versão candidata reúne os módulos Web, API e Android, incluindo os reforços de autenticação, autorização, proteção de formulários, acesso à base de dados e utilização do quiosque. A documentação descreve a arquitetura, os requisitos, os casos de uso e os testes previstos. A candidata continua pendente de validação de execução.

No entanto, a existência de código e de testes anteriores não significa que todos os cenários estejam validados na versão final. Continuam pendentes testes Android, validação no IIS, confirmação da base de dados remota e atualização de alguns documentos. Por esse motivo, o projeto deve ser considerado uma implementação académica avançada, mas ainda não validada integralmente para publicação ou utilização real.

## Referências

- Documentação técnica do próprio projeto: `documentacao/arquitetura.md`, `documentacao/api.md`, `documentacao/diagrama-er.md`, `documentacao/regras-negocio.md`, `documentacao/especificacao-requisitos.md` e `documentacao/testes.md`.
- Documentação oficial do PHP: [PHP Manual](https://www.php.net/manual/).
- Documentação oficial Android: [Android Developers](https://developer.android.com/).
- Documentação oficial MySQL: [MySQL Reference Manual](https://dev.mysql.com/doc/).
- Código do Trabalho, versão consolidada, Diário da República: [Legislação consolidada](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475). A análise laboral do projeto é preliminar e não constitui parecer jurídico.

## Anexos

- Diagrama entidade-relação.
- Casos de uso.
- Especificação de requisitos.
- Plano de testes e evidências.
- Capturas de ecrã da versão efetivamente demonstrada.
- Instruções de instalação e utilização, se exigidas pelo docente.

## Informação ainda necessária antes de exportar o PDF

- [ ] Confirmar a identificação do autor e os dados que devem aparecer no relatório.
- [ ] Confirmar o docente e a data de entrega.
- [ ] Confirmar se o relatório final de PAW deve mencionar apenas PAW ou também as outras unidades curriculares.
- [ ] Atualizar o relatório para o commit exato da versão final entregue.
- [ ] Repetir e registar os testes que forem executados na versão final.
- [ ] Atualizar o diagrama ER.
- [ ] Corrigir a documentação da API e da instalação.
- [ ] Confirmar a publicação e os testes no IIS da UA.
- [ ] Confirmar compilação, assinatura e testes Android.
- [ ] Adaptar o documento se o docente disponibilizar um template.
- [ ] Exportar para PDF e verificar paginação, índice, imagens e referências.
