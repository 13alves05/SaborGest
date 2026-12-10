# Auditoria académica do SaborGest

**Atualização:** 03/12/2026  
**Repositório:** `16alves02/SaborGest`  
**Branch analisada:** `release/candidato-ua-2026-11`  
**Pull request:** [#20](https://github.com/16alves02/SaborGest/pull/20)  
**Fontes académicas:** [Requisitos oficiais de PM, PAW e PDS](requisitos-oficiais-uc-pm-paw.md)

## 1. Objetivo e método

Esta auditoria compara os materiais oficiais fornecidos para PM, PAW e PDS com a documentação e o código disponíveis na branch candidata.

Foram consultados os requisitos oficiais, README, especificação de requisitos, mapa do projeto, arquitetura, casos de uso, plano de testes, relatório final, lista de publicação na UA, tecnologias e apoio externo, manifesto Android e configuração Gradle.

A auditoria documental e estática não substitui a execução da aplicação. Um ficheiro, ecrã ou função existente não prova que o percurso funciona num dispositivo ou no servidor final.

### Estados utilizados

| Estado | Significado |
|---|---|
| Cumprido no código | Existe implementação identificada na branch analisada. |
| Parcial | Existe parte da implementação ou a cobertura não corresponde ainda a todo o critério. |
| Por validar | A implementação existe, mas falta executar o teste adequado. |
| Em falta | Não foi encontrada evidência suficiente de implementação ou entrega. |
| A confirmar | Os materiais fornecidos não permitem decidir. |
| Adicional | Não consta como requisito explícito nos materiais oficiais fornecidos. |

Não são atribuídos estados de aprovação a testes que não tenham sido executados.

## 2. Datas e entregas oficiais

| Unidade curricular | Entrega | Data indicada nas fontes fornecidas |
|---|---|---|
| PM | Primeira entrega, 20% da UC | 10/12/2026 |
| PDS | Avaliação 4 e entrega documental, 15% | 18/12/2026 |
| PAW | Primeira entrega do projeto | 21/12/2026, 21:59 |
| PAW | Entrega final Moodle | 30/12/2026, 23:59 |
| PDS | Defesa individual pública, 60% | Janeiro/Fevereiro de 2027 |

Os slides de PAW descrevem também uma entrega final associada à defesa ou à época de exame. A data Moodle de 30/12/2026 é a referência operacional registada. A divergência deve ser confirmada com o docente.

## 3. PM - Programação Mobile

A primeira entrega pede login, manutenção de sessão, logout, obtenção de JSON e apresentação em RecyclerView, detalhe de um item, menu, logótipo, internacionalização e navegação sem erros.

| Critério oficial | Estado encontrado | Evidência e ação necessária |
|---|---|---|
| Login | Cumprido no código | O quiosque tem autenticação por código e PIN. A gestão de stock Android tem autenticação de gerência. Testar credenciais válidas e inválidas contra a API que será usada na entrega. |
| Manter login/sessão | Cumprido no código, por validar | A documentação descreve sessões persistidas com AES-GCM e Android Keystore. Testar fechar e reabrir a aplicação, expiração e recuperação num dispositivo. |
| Logout | Cumprido no código, por validar | Confirmar limpeza da sessão e regresso ao ecrã de autenticação. |
| Obter JSON e apresentar em RecyclerView | Cumprido no código, por validar | Existe lista de colaboradores alimentada pela API. Testar resposta real, lista vazia e erro de rede. |
| Detalhe de um item | Cumprido no código, por validar | Existe ecrã de detalhe do colaborador. Testar abrir, consultar e regressar. |
| Menu | Cumprido no código, por validar | Existe menu Android com atualização, gestão de stock, notificações, trocas, disponibilidade de trocas, logout, chave do tablet e informação. Confirmar as opções e os respetivos percursos no dispositivo. |
| Logótipo | Cumprido no código, por validar | O ecrã principal usa @drawable/saborgest_mark e o manifesto usa os ícones ic_launcher. Os recursos PNG existem na branch. Confirmar visualmente no dispositivo. |
| Internacionalização | Cumprido no código para PT/EN, por validar no dispositivo | Existem 203 recursos de texto em values/strings.xml e 203 em values-en/strings.xml, com correspondência exata de nomes e sem chaves em falta. Não foi identificado seletor de idioma dentro da aplicação; a localização depende do idioma configurado no Android. Testar ambos os idiomas no dispositivo e verificar textos dinâmicos e diálogos. Os cenários T148-T151, T153 e T154 foram acrescentados ao plano de testes. |
| Navegação sem erros | Por validar | Executar todos os percursos, incluindo voltar, logout, sessão expirada, falha de rede e abertura de detalhe. |

### Entrega PM ainda necessária

- Executar Gradle Sync.
- Compilar Debug e Release.
- Instalar e testar num emulador ou dispositivo Android.
- Preparar o ZIP do projeto Android sem pastas `build`.
- Preparar utilizador e palavra-passe de teste.
- Indicar o URL do GitHub.
- Confirmar a partilha do repositório com `nveloso-ua`.
- Guardar evidência real dos percursos principais.

**Conclusão PM:** a revisão dos ficheiros confirma a presença dos requisitos principais. A internacionalização tem correspondência completa de 203 recursos PT/EN. A formatação de datas, horas e quantidades Android foi ajustada para o locale do dispositivo; o teste JVM isolado passou para pt-PT, en-US e en-GB, faltando validar no Android instalado. A lista usa RecyclerView.Adapter, a sessão é guardada cifrada com Android Keystore e o logout limpa os dados locais. Não foi identificado um seletor de idioma dentro da app, apenas recursos associados ao idioma do sistema. A primeira entrega ainda não pode ser declarada validada: a compilação e os testes Android continuam por executar.

## 4. PAW - Programação em Ambiente Web

A arquitetura observada corresponde à orientação oficial: PHP, PDO, MySQL/MariaDB, HTML, CSS, Bootstrap e JavaScript. O painel não usa Laravel, Node.js, React, Vue ou Angular como substitutos da arquitetura pedida.

### Primeira entrega

| Critério oficial | Estado encontrado | Evidência e ação necessária |
|---|---|---|
| CRUD e pesquisa de entidades | Cumprido no código, por validar | Existem operações em painel/colaboradores.php, painel/turnos.php, painel/assiduidade.php, painel/trocas.php e painel/stock.php. Executar criar, consultar, pesquisar, editar e desativar na versão candidata. |
| Base de dados, modelos, diagramas e explicação | Cumprido documentalmente, por validar | Existem base_dados/instalacao_completa.sql e documentacao/diagrama-er.md. O instalador declara 18 tabelas. Falta importar numa base de dados de teste vazia e validar chaves estrangeiras, índices e compatibilidade. |
| Registo/login e sessões | Parcial, requisito de registo por confirmar | O login PHP está em painel/iniciar-sessao.php e as sessões, timeout e CSRF em comum/painel.php. A conta de gerência é criada por utilitarios/criar_gerencia.php. Os colaboradores são criados pela gerência em painel/colaboradores.php e autenticam-se por PIN no Android. Não existe uma página de auto-registo de contas de gerência. A informação de estado fornecida pelo estudante indica que o docente aceitou a criação controlada de contas através do utilitário administrativo; essa confirmação ainda não está arquivada no repositório. Para a entrega, guardar a mensagem ou registo dessa aceitação e confirmar que as credenciais de teste cobrem os perfis pedidos. |
| Interação segura e abstrata com a BD | Cumprido no código, por validar | A aplicação usa PDO e prepared statements nos fluxos consultados. A autenticação e autorização estão distribuídas por comum/painel.php e comum/seguranca.php. Repetir testes funcionais e de segurança na versão candidata. |

### Entrega final

| Critério dos slides | Estado encontrado | Trabalho restante |
|---|---|---|
| Tecnologias base | Parcial | PHP, HTML, CSS, JavaScript, sessões e estrutura existem. Uploads e mail não estão demonstrados como funcionalidades concluídas. Confirmar se são exigidos ao projeto ou apenas exemplos/itens da grelha. |
| RESTful API, JWT e integração mobile | Cumprido no código, por validar | A API PHP/JSON e o cliente Android existem. Falta integração end-to-end no ambiente final. |
| Segurança, privilégios e perfis | Parcial / por validar | Existem sessões, CSRF, autorização por estabelecimento, JWT, hashes e controlos adicionais. Faltam testes integrados e no IIS. Não assumir que 2FA/OTP é obrigatório sem confirmação do docente. |
| Funcionamento e funcionalidades | Por validar | Executar os fluxos completos e registar resultados. |
| Complexidade | A avaliar | A complexidade está refletida nos módulos existentes, mas a classificação cabe aos docentes. |
| Design e interação | Por validar | Fazer demonstração visual no navegador e rever os percursos principais. |
| Documentação | Parcial | Existem documentos técnicos e um relatório em rascunho. Falta fechar relatório com resultados reais e exportar PDF. |

### Entregáveis PAW

Primeira entrega:
- `relatorio.pdf`
- `app_web.zip`
- `db_dump.sql`, indicado como opcional na primeira entrega
- URL da aplicação
- Credenciais de teste para administrador e utilizador normal, conforme o modelo de contas aprovado

Entrega final:
- `relatorio.pdf`
- `app_web.zip`
- `db_dump.sql`
- `extras.zip`
- URL da aplicação
- Credenciais de teste

A necessidade de uma conta de utilizador normal deve ser conciliada com os perfis efetivamente definidos e com o processo de criação de contas autorizado pelo docente.

### Alojamento da UA

A publicação no IIS/UA e a utilização da base de dados remota não estão comprovadas por esta revisão. O checklist de publicação identifica passos pendentes, incluindo confirmação do caminho, cópia de segurança, estrutura da base de dados, configuração privada, permissões e testes HTTPS.

O ficheiro `base_dados/instalacao_completa.sql` cria 18 tabelas numa base vazia. Não deve ser executado sobre a base de dados existente da UA. Antes de qualquer migração é necessário confirmar o esquema real e obter autorização.

**Conclusão PAW:** a arquitetura e os componentes principais correspondem às tecnologias indicadas. A primeira entrega parece coberta no código, mas não está validada em execução. A entrega final ainda precisa de evidência funcional, confirmação de alojamento, relatório e pacotes finais.

## 5. PDS - Projeto de Desenvolvimento de Software

| Elemento indicado nos slides | Estado documental | Trabalho restante |
|---|---|---|
| Product request | Não localizado no repositório | Procurar a versão submetida no Moodle ou no histórico de ficheiros. Não substituir por uma versão reconstruída. |
| Elevator pitch | Não localizado no repositório | Guardar a apresentação/ficheiro efetivamente apresentado ou a ligação à entrega. |
| Protótipo e autoavaliação intermédia | Protótipo no repositório; autoavaliação não localizada | Identificar o commit ou gravação da versão demonstrada em 20/11 e recuperar a autoavaliação entregue. |
| Relatório final de desenvolvimento e gestão | Parcial | Existe `documentacao/relatorio-final.md` em rascunho. Falta atualizar cronograma real, desvios, resultados e conclusões. |
| Relatório de testes | Parcial | Existe plano extenso, mas muitos cenários estão pendentes. O relatório final deve apresentar resultados reais, não apenas casos previstos. |
| Pacotes finais de instalação | Em falta | Preparar os pacotes finais Web e Android, depois de compilados e testados. |
| Manuais | Parcial | Existem guias técnicos de instalação e utilização. Falta confirmar se foram entregues e completar um manual de utilizador, se necessário. |
| CD/DVD ou suporte com artefactos | A confirmar | Confirmar se o docente mantém este requisito e qual o suporte aceite atualmente. |
| Defesa individual | Por preparar | Preparar demonstração e explicação individual das decisões, arquitetura, testes, limitações e contributos. |

A estrutura do relatório deve seguir os oito pontos indicados nos slides: introdução, cronograma real e comparação com o plano, requisitos, base de dados, aplicação Web, aplicação móvel, conclusões e referências.

Os conceitos WBS, Gantt, PERT e CPM fazem parte dos materiais fornecidos. A documentação consultada nesta auditoria não prova, por si só, que todos estes artefactos estejam concluídos e entregues. É necessário associar os ficheiros efetivos do plano e do cronograma.

**Conclusão PDS:** existe documentação técnica relevante e uma versão funcional em desenvolvimento, mas não há evidência suficiente para dar como concluídos todos os artefactos formais de PDS.

## 6. Funcionalidades e tecnologias adicionais

Esta secção separa o que aparece nos materiais oficiais de PM, PAW e PDS do que foi acrescentado ao projeto. A ausência num conjunto de slides não prova que o docente nunca tenha pedido ou autorizado a funcionalidade. Quando a documentação do projeto refere orientação oral, essa confirmação deve ser guardada.

| Elemento encontrado | Relação com os materiais fornecidos | Tratamento na entrega |
|---|---|---|
| API REST e JWT | RESTful API e JWT constam dos conteúdos PAW; integração mobile é considerada na grelha final. | Pode ser apresentado como conteúdo curricular aplicado. Explicar a implementação própria em PHP. |
| Retrofit | Surge nos exemplos de aula de PM. | Não classificar como tecnologia fora da matéria. A utilização concreta continua sujeita a teste. |
| Gson, OkHttp e Coroutines | Não aparecem como requisitos explícitos nos materiais fornecidos. | Dependências auxiliares. Registar como escolhas técnicas adicionais e justificar a necessidade. |
| ZXing para leitura de códigos de barras | Não aparece como requisito explícito nos materiais fornecidos. | Funcionalidade adicional. Confirmar se pertence ao âmbito aprovado. Se for mantida, justificar a sua utilidade no projeto e demonstrar a leitura real. |
| AES-GCM e Android Keystore | Não aparecem como requisito explícito nos materiais fornecidos. | Reforço técnico adicional para proteção local da sessão. Não apresentar como exigência do professor. |
| Web Push, VAPID e Service Worker | Não aparecem como requisito explícito nos materiais fornecidos. | Funcionalidade adicional. A documentação indica que depende de HTTPS, chaves e permissões e ainda não está validada. |
| Gestão e revogação de tablets | Não aparece como requisito explícito nos materiais fornecidos. | Reforço adicional de controlo de dispositivos. Demonstrar apenas se estiver concluído e testado. |
| Limitação de tentativas por IP | Não aparece como requisito explícito nos materiais fornecidos. | Reforço de segurança adicional. Os testes de integração, concorrência, migração e expiração continuam pendentes. |
| Notificações internas de turnos | Não aparece como requisito explícito nos materiais fornecidos. | Funcionalidade adicional. A sincronização descrita depende de sessão ativa; não existe entrega FCM com a aplicação fechada. |
| Idempotência de movimentos de stock | Não aparece como requisito explícito nos materiais fornecidos. | Reforço de fiabilidade adicional. R107 está descrito como implementação estática; a validação HTTP, concorrente e Android continua pendente. |
| Gestão de stock | Não consta dos requisitos oficiais das três UCs fornecidos nesta conversa. A especificação do projeto afirma que foi incluída por orientação dos docentes, enquanto o mapa do projeto a classifica como opcional. | Não retirar nem afirmar que é obrigatória sem consultar o product request aprovado ou confirmar por escrito com o docente. Resolver a divergência entre documentos. |

### Autoria e apoio na revisão

O SaborGest foi desenvolvido e implementado pelo estudante. Nesta fase posterior, o ChatGPT está a ser utilizado como apoio à revisão do código existente, identificação de problemas, proposta de correções pontuais, simplificação da documentação e organização dos testes.

As funcionalidades já implementadas e as decisões originais do projeto não devem ser atribuídas à IA. As sugestões desta revisão só são integradas após análise e decisão do estudante. A declaração final deve respeitar as regras concretas da unidade curricular e descrever apenas o apoio efetivamente utilizado.

## 7. Vídeos e referências de apoio

Os vídeos abaixo são referências de aprendizagem para explicar tecnologias adicionais. **Não provam que o SaborGest implementa corretamente a funcionalidade.** A prova do projeto tem de ser uma gravação própria da aplicação, acompanhada do teste e do resultado observado.

| Tema | Recurso | Utilização |
|---|---|---|
| ZXing e leitor de códigos de barras em Kotlin | [QR Code Scanner App in Android Studio - Kotlin](https://www.youtube.com/watch?v=gdWqDkqu3_o) | Referência externa para explicar a integração do leitor. A aplicação deve ser demonstrada separadamente. |
| JWT numa API PHP | [Build a Secure REST API in PHP with JWT Authentication](https://www.youtube.com/watch?v=hrzzal77Ruk) | Referência complementar para explicar tokens, autenticação e rotas protegidas. JWT também consta dos conteúdos PAW. |
| Android Keystore e criptografia | [Documentação oficial Android: Cryptography](https://developer.android.com/privacy-and-security/cryptography) | Referência técnica oficial. Não foi identificado um vídeo suficientemente adequado nesta pesquisa. |
| Web Push e VAPID em PHP | [Exemplo PHP Web Push da Minishlink](https://github.com/Minishlink/web-push-php-example) | Exemplo de implementação. Não foi identificado um vídeo fiável que corresponda exatamente à implementação atual do SaborGest. |

Não usar vídeos de terceiros como se fossem demonstrações do nosso produto. Se uma funcionalidade adicional for mantida na apresentação, gravar um vídeo próprio com:
- aplicação e versão/commit visíveis;
- cenário e dados fictícios;
- passos executados;
- resultado esperado e resultado real;
- indicação clara de limitações conhecidas.

## 8. Testes e evidências

O ficheiro `documentacao/testes.md` contém 165 cenários identificados, incluindo quatro cenários PM e os cenários de validação acrescentados nesta revisão (T148-T175). Na leitura atual, 97 cenários estão explicitamente marcados como pendentes de execução (51 pendentes, 18 pendentes de execução manual e vinte e oito novos cenários). As restantes linhas incluem descrições de cenários e verificações isoladas, não podendo ser contadas automaticamente como testes aprovados. Os resultados R01-R19 são registos históricos de versões anteriores. Não devem ser apresentados como prova de aprovação da candidata atual.

A revisão das trocas de turnos identificou ainda a duplicação da lógica de aprovação entre o painel Web e a API (R115); T156 regista os testes de concorrência e paridade que continuam pendentes. A revisão de autenticação detetou e corrigiu uma corrida entre logins válidos e inválidos da mesma conta de gerência, serializando a validação e atualização do contador com bloqueio de linha nos dois percursos (R116); T157 aguarda teste concorrente real. A emissão JWT foi ainda endurecida para impedir que o chamador substitua claims reservadas geradas pelo servidor (R117); T158 aguarda teste de emissão e descodificação. Foi também corrigida a associação de movimentos de stock pendentes à identidade de gerente e estabelecimento de origem (R118); T159 aguarda compilação e teste Android/API com duas contas. As verificações estáticas R39 em diante analisam código e documentação. Não substituem testes concorrentes em MySQL/MariaDB, pedidos HTTP reais, Gradle Sync, compilação ou testes em dispositivo.

### Bloqueios principais identificados

1. Gradle Sync e compilação Android Debug/Release.
2. Testes PM completos num emulador ou dispositivo.
3. Importação do instalador atual numa base de dados de teste vazia.
4. Testes HTTP da API e dos fluxos Web.
5. Testes de concorrência e transações indicados em T68-T147.
6. Integração Web, API e Android com dados fictícios.
7. Testes de HTTPS, cookies, cabeçalhos, configuração privada e permissões no IIS/UA.
8. Backup e ensaio de restauro.
9. Teste de subscrição e entrega Web Push, apenas se a funcionalidade for mantida.
10. Evidência visual e gravações próprias dos percursos que serão demonstrados.

### Evidência mínima a guardar

| Evidência | Local sugerido |
|---|---|
| Saída de Gradle Sync e builds | `evidencias/pm/builds/` |
| Gravação de login, sessão, logout, lista, detalhe e menu Android | `evidencias/pm/demonstracao/` |
| Testes Web de CRUD, pesquisa, sessões e permissões | `evidencias/paw/testes-web/` |
| Importação SQL, estrutura e diagrama | `evidencias/paw/base-dados/` |
| Pedidos e respostas API sem segredos | `evidencias/paw/api/` |
| Testes no alojamento UA | `evidencias/paw/ua/` |
| Cronograma, WBS e autoavaliações | `evidencias/pds/planeamento/` |
| Relatório e pacotes finais | `evidencias/pds/entrega-final/` |

Não guardar palavras-passe, tokens, chaves privadas, dados pessoais reais ou ficheiros de configuração de produção nas evidências.

## 9. Plano de trabalho por prioridade

### Prioridade 1: PM, até 10/12

- [ ] Executar Gradle Sync.
- [ ] Compilar Debug e Release.
- [ ] Corrigir erros de compilação.
- [ ] Testar login, sessão, logout, JSON, RecyclerView, detalhe, menu, logótipo, idiomas e navegação.
- [ ] Preparar ZIP sem `build`.
- [ ] Preparar credenciais fictícias de teste.
- [ ] Confirmar partilha com `nveloso-ua`.
- [ ] Gravar demonstração própria.

### Prioridade 2: PDS, até 18/12

- [ ] Localizar e arquivar o product request e plano inicial entregues.
- [ ] Arquivar o elevator pitch e a autoavaliação intermédia.
- [ ] Completar WBS e cronograma real, comparando com o plano inicial.
- [ ] Atualizar relatório final de desenvolvimento e gestão.
- [ ] Executar e fechar o relatório de testes com resultados reais.
- [ ] Preparar pacotes de instalação e manuais.
- [ ] Confirmar o requisito CD/DVD ou suporte alternativo.
- [ ] Preparar a defesa individual.

### Prioridade 3: PAW, até 21/12 e 30/12

- [ ] Executar CRUD, pesquisa, login, sessão e permissões.
- [ ] Validar modelo de dados, chaves estrangeiras e importação numa base de teste.
- [ ] Testar API REST/JWT e integração Android.
- [ ] Confirmar o processo de criação de contas com o docente.
- [ ] Confirmar data final e requisitos de entrega com o docente.
- [ ] Validar a publicação no IIS/UA sem substituir ou apagar a base de dados existente.
- [ ] Preparar relatório PDF, ZIP Web, dump e extras.
- [ ] Preparar URL e credenciais fictícias de teste.
- [ ] Gravar demonstração própria.

## 10. Conclusão

O SaborGest tem uma base de implementação extensa e a arquitetura principal observada é compatível com as tecnologias indicadas para PAW. A aplicação Android contém os componentes necessários para os critérios principais de PM. Existe documentação relevante para PDS.

Ainda não é correto declarar o projeto integralmente concluído. A compilação Android, a validação funcional completa, a integração end-to-end, a publicação na UA e vários artefactos finais continuam pendentes.

As funcionalidades adicionais devem ser identificadas como adicionais, justificadas e demonstradas apenas quando estiverem efetivamente testadas. A avaliação académica deve centrar-se primeiro nos requisitos oficiais e nos artefactos pedidos.

## 11. Histórico desta auditoria

- 03/12/2026: revisão dos materiais oficiais PM, PAW e PDS e dos documentos técnicos existentes na branch candidata. Corrigida a data de entrega final PAW para a data Moodle fornecida. Registadas contradições de stock, elementos adicionais, testes pendentes e plano de evidências.


### R119 - Integridade referencial das subscrições Web Push

O esquema anterior validava separadamente a existência do gerente e do estabelecimento numa subscrição push, mas não garantia que o gerente estava associado ao estabelecimento indicado. O envio já verificava a associação, pelo que não foi identificada uma fuga de notificações; a lacuna permitia, contudo, dados incoerentes por outros percursos de escrita. A branch candidata passa a usar uma chave estrangeira composta para `gerentes_estabelecimentos(gerente_id, estabelecimento_id)`. Foi criada a migração `base_dados/migracao_integridade_push_estabelecimento.sql`, com consulta de pré-validação e sem limpeza automática de dados. T160 documenta os testes pendentes. A migração não foi aplicada nem testada numa base de dados real.


### R120 - Limite do corpo JSON na subscrição Web Push

A revisão encontrou um percurso que não usava o limite de 1 MiB aplicado aos restantes pedidos JSON: `painel/subscricao-push.php` lia diretamente todo o corpo de `php://input`. A leitura passou a ser limitada a 1 MiB + 1 byte e o endpoint responde HTTP 413 quando excede o limite, mantendo o contrato JSON de erro do painel. A autenticação, o método POST e o CSRF continuam a ser verificados antes da leitura. T161 documenta os testes pendentes. A alteração foi revista estaticamente, mas não foi executado teste HTTP real.


### R121 - Referência de turno em notificação de reatribuição

Quando um turno era transferido para outro colaborador, a notificação `turno_retirado` enviada ao colaborador anterior mantinha o ID do turno, que já pertencia ao novo colaborador. A referência foi removida apenas desta notificação, tanto no painel Web como na API. As notificações do novo destinatário e as de atualização/cancelamento mantêm o respetivo ID. Não foi identificada uma fuga de dados demonstrada; a correção elimina uma associação incoerente e reduz o risco de o cliente interpretar a referência como um turno ainda pertencente ao destinatário. T162 está pendente de validação integrada.


### R122 - Campo da ação de subscrição Web Push incompatível entre JavaScript e PHP

A revisão encontrou uma incompatibilidade no contrato entre `painel/recursos/notificacoes-push.js` e `painel/subscricao-push.php`: o JavaScript enviava `action: "subscribe"`, mas o endpoint PHP validava `acao: "subscribe"`. Assim, a ativação no browser chegava ao servidor, mas era sempre rejeitada como ação desconhecida e a subscrição não era guardada. A propriedade enviada pelo JavaScript foi corrigida para `acao`, sem alterar autenticação, CSRF, validação do endpoint ou associação ao gerente/estabelecimento. T163 documenta a validação integrada ainda pendente. A correção foi verificada por leitura estática dos dois lados; não foi executado teste real com browser ou serviço Push.


### R123 - Subscrição Web Push não era transferida ao mudar de estabelecimento no mesmo browser

O endpoint de subscrição é único na tabela. O `ON DUPLICATE KEY UPDATE` anterior só atualizava gerente e chaves quando o estabelecimento existente coincidia com o estabelecimento autenticado. Ao reutilizar o mesmo browser noutro estabelecimento, o endpoint podia responder sucesso sem transferir a subscrição, deixando-a associada à conta anterior. A atualização passa agora a substituir estabelecimento, gerente e chaves pela identidade autenticada que está a registar a subscrição. A chave estrangeira composta continua a impor uma associação gerente/estabelecimento válida. T164 documenta o teste de mudança de conta/estabelecimento ainda pendente. A alteração foi revista estaticamente; não foi executado teste integrado com browser ou MySQL/MariaDB.


### R124 - Índice por prefixo podia confundir endpoints Web Push distintos

A tabela `push_subscricoes` identificava endpoints com um índice único apenas sobre os primeiros 500 caracteres de `endpoint`. Endpoints diferentes com o mesmo prefixo podiam colidir no índice e, devido ao `ON DUPLICATE KEY UPDATE`, a subscrição de um browser podia substituir a associação de outra. A instalação completa passa a guardar `endpoint_hash` (SHA-256 do endpoint completo) com índice único integral. O endpoint original continua guardado para o envio. A nova migração `base_dados/migracao_hash_endpoint_push.sql` calcula os hashes existentes, inclui pré-validação e substitui o índice por prefixo. O endpoint PHP calcula o mesmo SHA-256 antes de inserir/atualizar a subscrição. T165 documenta a validação de instalação, migração e registo. A alteração foi verificada estaticamente; não foi executada em MySQL/MariaDB.


### R125 - Subscrição Web Push permanecia ativa após terminar sessão

O logout do painel destruía a sessão PHP, mas não revogava a subscrição Push daquele browser. Num dispositivo partilhado, o browser podia continuar a receber alertas genéricos associados ao gerente anterior. Foi acrescentada a ação autenticada `unsubscribe` a `painel/subscricao-push.php`, que remove apenas a combinação endpoint/gerente/estabelecimento da sessão atual. O novo `painel/recursos/logout-push.js`, incluído globalmente no painel, tenta revogar a subscrição local e remover o registo no servidor antes de submeter o logout. A falha de rede ou do serviço Push não bloqueia o encerramento da sessão; a remoção local é tentada primeiro. T166 cobre o percurso e os cenários de falha. A alteração foi verificada estaticamente; falta teste real de browser e MySQL/MariaDB.


### Revisão cruzada dos contratos Android/API

A revisão estática comparou os caminhos e métodos Retrofit em `ServicoApi.kt`, os DTO e nomes JSON em `ModelosApi.kt`, e os endpoints PHP correspondentes. Foram incluídos login de gerência, autenticação e operações do quiosque, horário, picagens, notificações, trocas e stock. O envelope comum `ok/dados/erro` corresponde ao modelo genérico Android `RespostaApi<T>`; os campos examinados e as propriedades opcionais/nulas também coincidem com as respostas PHP consultadas. Não foi confirmada uma incompatibilidade de contrato nesta amostra. T167 regista a validação automatizada e os testes de integração ainda necessários. Esta conclusão é estática e não prova que o Android compile ou que os pedidos funcionem no servidor real.


### R126 - Referência de turno das notificações não garantia o estabelecimento

A tabela `notificacoes_colaboradores` garantia que o colaborador pertencia ao estabelecimento da notificação, mas a chave estrangeira de `turno_id` verificava apenas a existência do turno. Uma escrita incoerente podia associar uma notificação de um estabelecimento a um turno de outro. As rotas consultadas já filtravam e construíam os dados pelo estabelecimento autenticado; não foi demonstrada uma fuga de dados em execução. A instalação completa passa a usar a chave composta `(turno_id, estabelecimento_id)` para `turnos(id, estabelecimento_id)`. Foi criada a migração `base_dados/migracao_integridade_notificacoes_turno.sql`, com pré-validação sem eliminação automática de dados. A ação de apagar turnos referenciados passa a ser restringida para preservar a referência histórica; os fluxos normais cancelam turnos em vez de os apagar. T168 documenta os testes pendentes. A migração não foi executada em MySQL/MariaDB.

### Revisão de autenticação do quiosque - tentativas de PIN

A revisão da superfície HTTP confirmou estaticamente que os 16 endpoints PHP em `api/v1/` chamam `exigir_http_metodo()` e que não introduzem cabeçalhos CORS permissivos. As regras Apache e IIS bloqueiam por configuração os diretórios internos, ficheiros de configuração e extensões de backup/desenvolvimento, mantendo a navegação de diretórios desativada. Não foi identificada uma falha concreta nesta amostra. T173 regista os testes HTTP de métodos não permitidos, `OPTIONS`, CORS, caminhos internos e instalação em subdiretório; falta executá-los em Apache/XAMPP e IIS/UA.
A revisão de configuração identificou ainda que `painel_ambiente()` assumia corretamente produção quando `configuracao.php` estava ausente ou inválido, mas não aplicava nesse percurso `display_errors=0` e `log_errors=1`. Como o carregamento normal da configuração ainda não chegara à validação de produção, o comportamento de PHP podia depender das diretivas globais do alojamento e expor diagnósticos. A função passa agora a desativar a apresentação de erros e a ativar o registo também no percurso de falha fechada. T172 documenta a verificação HTTP pendente; não foi testado no IIS/Apache.
A revisão cruzada confirmou que todos os endpoints do quiosque exigem a chave do dispositivo e que as operações autenticadas voltam a validar a sessão, o colaborador, o estabelecimento e o estado do dispositivo. A revogação de um tablet registado bloqueia também JWTs de colaborador anteriormente emitidos nesse tablet. A lista do quiosque apresenta o código e o nome dos colaboradores ativos, e o início de sessão por PIN aplica bloqueio temporário por colaborador, serializado com bloqueio de linha. Ao contrário dos logins Web/API da gerência, o início de sessão PIN não usa o limitador de tentativas por IP nem um contador por dispositivo. Um utilizador com acesso ao tablet pode, por isso, provocar bloqueios temporários de contas conhecendo os respetivos códigos. Não foi identificada uma forma de contornar a verificação do PIN; trata-se de risco de disponibilidade e de política de bloqueio. T169 regista a validação e a decisão pendentes. Não foi alterado o mecanismo de bloqueio sem definir primeiro uma política segura para tablets partilhados.

### Revisão de isolamento entre estabelecimentos na API

Foi feita uma passagem pelos 17 endpoints PHP encontrados em `api/v1/` na branch candidata. Os endpoints de gerência exigem JWT de gerente e resolvem o estabelecimento associado à sessão; os endpoints do quiosque exigem chave de dispositivo ou JWT de colaborador, consoante o percurso. Nos endpoints consultados, as leituras e escritas de colaboradores, horários, picagens, trocas, notificações e stock aplicam o estabelecimento autenticado e/ou a associação exata do colaborador. Não foi identificada uma rota sem autenticação nem uma consulta que, nesta amostra, confiasse apenas num ID enviado pelo cliente para atravessar estabelecimentos. A conclusão é estática e não prova ausência de falhas em execução. T170 regista o teste funcional com dois estabelecimentos, incluindo tokens antigos, IDs arbitrários, operações de escrita e pedidos concorrentes.


### R127 - A configuração exigia HTTPS, mas os pontos de entrada ainda processavam pedidos HTTP

- A validação de produção já exigia um `base_url` HTTPS e os cookies de sessão Web eram marcados como `Secure`, mas não existia uma barreira comum que impedisse o processamento de pedidos HTTP. A presença de HSTS apenas nas respostas HTTPS não impedia que um cliente sem política HSTS prévia enviasse um POST diretamente por HTTP.
- Correção aplicada: `comum/painel.php` encaminha GET/HEAD para a origem HTTPS definida em configuração e rejeita outros métodos com HTTP 400 antes de iniciar/usar a sessão. `api/_arranque.php` aplica o mesmo princípio: redireciona GET/HEAD e devolve erro JSON `https_obrigatorio` para métodos com corpo, antes de executar autenticação ou operações.
- O destino usa o domínio e a porta da configuração, não o cabeçalho Host, e conserva o caminho/query para instalações em subdiretórios. O ambiente de desenvolvimento mantém o comportamento HTTP local.
- T171 cobre os casos de redirecionamento, rejeição de POST, proxy confiável e preservação do ambiente de desenvolvimento.
- Estado: correção integrada na branch candidata; falta validação HTTP real em IIS/Apache e no proxy de produção. A aplicação não foi publicada nem testada na infraestrutura da UA.

A revisão estática dos redirecionamentos e do tratamento global de exceções não identificou destinos externos controláveis pelo utilizador nem exposição direta de mensagens técnicas nos handlers consultados. Os redirecionamentos HTTPS usam a origem configurada e validam o caminho recebido; os handlers registam detalhes técnicos no log e devolvem respostas genéricas. T174 acrescenta testes de regressão para URI/Host manipulados, redirecionamentos, respostas 500 e proteção dos logs. Não foram executados testes HTTP nem foi provocado um erro na infraestrutura IIS/Apache; a conclusão permanece limitada à leitura do código.

A revisão estática dos formulários e controladores Web confirmou a presença de validação CSRF nas operações consultadas, incluindo login, logout, gestão de colaboradores, turnos/folgas, assiduidade, trocas, stock, dispositivos e subscrição Push. O token é comparado com `hash_equals`; o login regenera o ID de sessão e emite novo token; o logout exige POST e CSRF. T175 regista a verificação funcional de tokens ausentes, incorretos, antigos e pertencentes a outra sessão, bem como a ausência de efeitos laterais. Não foram executados testes HTTP nem testes com base de dados.
