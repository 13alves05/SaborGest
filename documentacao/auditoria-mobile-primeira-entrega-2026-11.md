# Auditoria académica complementar - primeira entrega de Mobile

**Data:** 23/11/2026  
**Repositório de referência:** `16alves02/SaborGest`  
**Versão analisada:** `main`, commit `b672518d5021a2ec043084d30c03d1bb32784366`  
**Branch desta revisão:** `audit/revisao-geral-2026-11`

## 1. Requisitos oficiais recebidos para Programação Mobile

A primeira entrega deve ser submetida até **10 de dezembro de 2026** e vale 20% da avaliação final da UC, correspondendo a um terço do projeto.

A submissão pede:

- Pasta do projeto Android comprimida em ZIP, sem a pasta `build`.
- Na caixa de texto, um utilizador de teste e a respetiva senha.
- URL do projeto no GitHub.
- Partilha do repositório com o utilizador GitHub `nveloso-ua`.

Implementações obrigatórias:

1. Login, manter o login e logout.
2. Obter JSON por GET e apresentar os dados numa `RecyclerView`.
3. Detalhe do item.
4. Menu.
5. Logótipo.
6. Internacionalização (I18N).
7. Navegação sem erros.

Estes critérios são específicos de Programação Mobile e não devem ser confundidos com a primeira entrega de PAW, cujo prazo é 21 de dezembro de 2026.

## 2. Verificação dos requisitos na versão atual

A leitura da árvore e dos ficheiros Android da `main` confirma uma aplicação Kotlin com duas Activities principais: `AtividadePrincipal` e `AtividadeStock`. A comunicação com a API é feita com Retrofit e Gson. A interface usa XML e View Binding.

| Requisito | Estado encontrado | Observação |
|---|---|---|
| Login | Parcialmente implementado | O quiosque autentica o colaborador por PIN. O ecrã de stock autentica a gerência com utilizador e palavra-passe. |
| Manter o login | Não demonstrado / em falta | Os tokens de sessão são mantidos em memória. Não encontrei persistência de sessão após fechar ou reiniciar a aplicação. |
| Logout | Implementado em código | Existem ações para terminar a sessão do colaborador e da gerência no ecrã de stock. Falta validar o percurso completo num dispositivo. |
| GET JSON | Implementado em código | O cliente Retrofit consulta a lista de colaboradores e outros recursos da API. |
| RecyclerView | Não implementado | A lista de colaboradores usa um `Spinner` com `ArrayAdapter`. Não existe dependência nem adapter de RecyclerView na versão analisada. |
| Detalhe do item | Não identificado | Não existe um ecrã de detalhe dedicado para um item selecionado. A informação do produto é apresentada no ecrã de stock. |
| Menu | Não identificado | Existem botões para navegar entre ecrãs, mas não encontrei um menu Android dedicado nem recursos de menu. |
| Logótipo | Implementado | Existem ícones Android e recursos gráficos da marca. |
| I18N | Não implementado de forma suficiente | Só existe `values/strings.xml` com o nome da aplicação. Há mensagens diretamente no Kotlin/XML e não encontrei recursos de idioma alternativo. |
| Navegação sem erros | Por validar | Existem duas Activities e navegação por Intent. Não há evidência de teste completo de navegação num dispositivo. |

A caixa de submissão pede um utilizador e uma senha. Na aplicação atual, o ecrã principal do quiosque autentica o colaborador por PIN; o login de gerência com utilizador e palavra-passe só aparece no ecrã de gestão de stock. É necessário confirmar com o docente que conta deve ser usada na demonstração e se o fluxo de PIN é aceite como o login principal exigido. Não criar credenciais fictícias no relatório nem assumir que o PIN substitui uma palavra-passe.

### Conclusão sobre Mobile

A aplicação atual foi construída sobretudo como quiosque de picagens e ecrã de gestão de stock. Isso explica a utilização de um seletor de colaboradores em vez de uma lista de navegação com detalhe.

Apesar de a comunicação GET/JSON, a autenticação, o logout e o logótipo já existirem, **a versão main analisada não cumpre todos os requisitos obrigatórios da primeira entrega de Programação Mobile**. Foi criada a branch mobile/primeira-entrega-2026-12, onde foram implementados RecyclerView, detalhe do colaborador, menu, persistência cifrada da sessão, logótipo visível e recursos PT/EN. A branch está 37 commits à frente da main, sem commits atrás, mas ainda não foi compilada nem testada num dispositivo ou emulador. Por isso, os requisitos estão implementados em código nessa branch, mas continuam por validar.

Não se deve substituir nem simplificar o quiosque para cumprir estes critérios sem preservar os fluxos atuais de picagem, autenticação do tablet e stock.

## 3. Branches e snapshots Android

- `main`: contém o Android atual, mas ainda não cumpre todos os requisitos obrigatórios acima.
- `demo/prototipo-academico-parcial`: continua preservada. Tem uma versão Android anterior, mas a leitura de `MainActivity.kt` também mostra `Spinner` e `ArrayAdapter`; não resolve as lacunas de RecyclerView, menu, detalhe e I18N.
- `entrega-1-web`: não contém a pasta `android/`; é um snapshot destinado à componente Web de PAW e não pode ser usado para a submissão de Mobile.
- `entrega-1-web`: também não contém Android e não é um snapshot de Mobile.

A branch mobile/primeira-entrega-2026-12 é agora a branch de preparação separada para Mobile. Não é um snapshot de entrega final: ainda depende de compilação, testes de navegação e validação com a API do ambiente de demonstração.

## 4. Preparação da submissão de Mobile

Na branch mobile/primeira-entrega-2026-12 já foram acrescentados:
- Lista de colaboradores com RecyclerView e adapter.
- Ecrã de detalhe do colaborador.
- Menu Android com ações do quiosque.
- Persistência da sessão do colaborador com armazenamento cifrado apoiado no Android Keystore.
- Logótipo visível no ecrã principal e ícones da aplicação associados no manifesto.
- Recursos de idioma em português e inglês para os ecrãs do quiosque e de stock.

A verificação estática encontrou 118 referências de recursos de idioma, todas presentes em PT e EN, sem chaves duplicadas e sem textos android:text ou android:hint escritos diretamente nos layouts. Isto não substitui a compilação nem confirma que a navegação funciona.

Ainda falta:
- Compilar Debug e Release no Android Studio.
- Testar login, recuperação de sessão, logout, GET JSON, seleção, detalhe e menu num emulador ou dispositivo físico.
- Testar a navegação e os fluxos com a API do ambiente de demonstração.
- Confirmar uma conta de teste própria, com dados fictícios, e verificar o login na versão submetida.
- Gerar o ZIP da pasta Android sem qualquer diretório build/.
- Preparar o repositório académico e partilhar com nveloso-ua apenas depois de o utilizador autorizar.

Não existem credenciais de teste confirmadas neste documento. Não devem ser inventadas nem incluídas no Git. A conta de teste deve ser criada no ambiente de demonstração e as credenciais devem ser colocadas apenas na caixa de texto da submissão.

## 5. Relação com a primeira entrega de PAW

A primeira entrega de PAW tem prazo diferente: **21 de dezembro de 2026**.

O snapshot `entrega-1-web`, commit `650dda6e811334181d2e2d9f8d7fd34664579b9b`, foi criado com a intenção de representar a entrega Web sem stock, notificações e Android. A comparação com a `main` confirma que não contém a pasta Android e que está divergente da versão atual.

Para PAW, a submissão pede:

- `relatorio.pdf`, com Base de Dados, Estrutura da Aplicação e Estrutura da API.
- `app_web.zip`.
- `db_dump.sql`, opcional na primeira entrega.
- URL da aplicação Web e credenciais de teste na caixa de texto.

O snapshot Git não substitui estes ficheiros de submissão. O relatório PDF e o ZIP da aplicação Web ainda têm de ser preparados a partir da versão aprovada para a primeira entrega. O relatório Markdown na branch `docs/relatorio-final-saborGest` já tem uma versão de trabalho extensa, com arquitetura, base de dados, API, implementação, testes e publicação, mas ainda não foi exportado para PDF nem validado como versão final.

A primeira entrega de Mobile e a primeira entrega de PAW devem continuar a ser tratadas como snapshots independentes, porque têm prazos, critérios e conteúdo diferentes.

## 6. Correspondência com os critérios de PAW

### Primeira entrega de PAW - 21/12/2026

| Critério | Estado encontrado | O que falta demonstrar |
|---|---|---|
| CRUD e pesquisa de entidades - 2 valores | O painel tem operações sobre colaboradores, turnos, folgas e outros registos. | Demonstrar criação, consulta, pesquisa, edição/desativação e persistência de pelo menos duas entidades. |
| Base de dados, modelos e diagramas - 1 valor | O SQL cria 15 tabelas e existe documentação do modelo relacional. | O diagrama ER da main não inclui stock e notificações; a branch de auditoria já o completa. Explicar as relações e restrições. |
| Registo, login e sessões - 2 valores | Existe login Web e sessão PHP. A conta inicial da gerência é criada por utilitário de linha de comandos. | Não existe registo público de contas de gerência. É necessário confirmar com o docente se o provisionamento controlado por CLI satisfaz o critério de registo. Não abrir registo público apenas para obter a cotação. |
| Interação segura e abstrata com a BD - 1 valor | O acesso utiliza PDO e prepared statements. | Demonstrar validação, permissões e rejeição de entradas inválidas. |

A submissão de PAW pede relatorio.pdf com Base de Dados, Estrutura da Aplicação e Estrutura da API, app_web.zip, db_dump.sql opcional, URL da aplicação e credenciais de teste. O relatório Markdown na branch docs/relatorio-final-saborGest já tem uma versão de trabalho extensa, mas ainda não foi exportado nem validado como PDF. O ZIP Web também não foi criado. As credenciais de teste não estão preparadas neste registo.

### Entrega final de PAW

A grelha final atribui 14 valores a tecnologias base, tecnologias avançadas, segurança, funcionamento, complexidade, design/interação e documentação.

A versão atual tem boa cobertura de código para PHP modular, PDO, sessões, API REST, JWT, integração Android, perfis e separação por estabelecimento. Isso não equivale a aprovação automática: é necessário demonstrar os fluxos, validar a interface e completar o relatório e os testes. Não existe 2FA/OTP na versão analisada, mas esses exemplos não devem ser tratados como obrigatórios sem indicação expressa do docente.

A entrega final pede ainda relatorio.pdf, app_web.zip, db_dump.sql, extras.zip, URL e credenciais de teste. O conteúdo de extras.zip não está especificado no material recebido e não deve ser inventado.

## 7. Outras lacunas documentais e técnicas confirmadas na `main`

### Diagrama entidade-relação

O ficheiro `documentacao/diagrama-er.md` não inclui as três tabelas de stock/notificações presentes no SQL: `stock_produtos`, `stock_movimentos` e `push_subscricoes`. O diagrama precisa de ser atualizado a partir do esquema SQL atual antes de integrar a documentação final.

### Documentação da API

A secção de movimentos de stock em `documentacao/api.md` descreve valores como `in`, `out`, `waste` e `adjustment`. O endpoint atual `api/v1/gerencia/movimentos-stock.php` aceita `entrada_stock`, `saida_stock`, `desperdicio` e `ajuste`. Os exemplos da documentação não devem ser usados como pedidos de teste sem esta correção.

Na main analisada, documentacao/instalacao.md tinha um bloco de comandos vazio, numeração descontínua na secção do servidor UA e uma secção de migração de stock vazia. A branch audit/revisao-geral-2026-11 já corrigiu esses pontos, explicou que não há dependências Composer, documentou que não existe migração incremental aprovada para uma base existente e acrescentou os ficheiros 403.php e 404.php à lista de publicação. Estas correções continuam fora da main.
### Requisitos e testes

- `documentacao/especificacao-requisitos.md` continua identificada como versão 0.2, datada de 20/10/2026, e como rascunho.
- O documento ainda diz que o Gradle Sync e a compilação Android estão por fazer, mas não distingue claramente a versão e a data a que essa afirmação se refere.
- `documentacao/testes.md` mantém os cenários manuais de aceitação como pendentes. R20 indica que a compilação Debug/Release não foi executada; R21 não foi executado num dispositivo; R22 e R23 continuam pendentes.
- O teste T44 valida a tarefa Gradle que rejeita uma URL de release inválida; não prova, por si só, que a aplicação Android compila.
- O documento não contém R26, apesar de a auditoria geral da branch de revisão mencionar essa pendência.

## 8. Segurança e correções ainda não integradas

Na `main`, encontrei três problemas de utilização da API nativa do PHP:

- Chamadas a `FILTER_VALIDATE_INT` usam opções traduzidas como `minimo_intervalo`; o PHP espera `min_range` e `max_range`. Isto afeta validações em `comum/seguranca.php`, `comum/auxiliares.php`, `api/v1/gerencia/colaboradores.php` e páginas do painel.
- A leitura de `DateTimeImmutable::getLastErrors()` usa chaves traduzidas (`aviso_total` e `erro_total`), em vez de `warning_count` e `error_count`.
- Algumas chamadas a `ini_set()` usam nomes traduzidos para `display_errors` e `log_errors`, pelo que não aplicam as diretivas pretendidas.

A branch `audit/revisao-geral-2026-11` já contém estas correções, bem como proteção CLI nos utilitários e ajustes documentais. Esta branch está à frente da `main`, sem commits atrás, mas não foi integrada nem validada localmente.

A PR #17 contém um conjunto mais pequeno de correções PHP, está aberta em rascunho e ainda declara a validação local como pendente. Não fazer merge antes de executar os testes previstos e rever as diferenças para evitar duplicar alterações já existentes na branch de auditoria.

### Migração da base de dados existente

A árvore atual da `main` contém apenas `base_dados/instalacao_completa.sql` como instalador de esquema. O próprio SQL destina-se a uma base vazia e cria as 15 tabelas. Não encontrei na `main` uma migração incremental de stock para atualizar uma instalação existente.

A branch antiga `maintenance/instalador-sql-unico` contém migrações, mas usa nomes de tabelas e colunas em inglês, por exemplo `stock_products`, `stock_movements`, `push_subscriptions`, `admin_users` e `establishments`. A `main` atual usa `stock_produtos`, `stock_movimentos`, `push_subscricoes`, `gerentes` e `estabelecimentos`. A branch também está divergente da `main` (10 commits próprios e 45 commits posteriores da `main` em relação ao ponto comum).

Por isso, os scripts dessa branch **não devem ser executados na base de dados atual**. É necessário criar uma migração específica para o esquema português da `main`, depois de confirmar a estrutura real da base `esan-dsg32` e testar numa cópia. Não importar o instalador completo por cima da base remota.

### Segurança do quiosque, sessões e servidores

A leitura do código atual confirma que:
- A listagem de colaboradores do quiosque exige uma chave de dispositivo válida.
- O início de sessão do colaborador exige a mesma chave e um PIN de seis dígitos.
- O JWT do colaborador inclui o hash da chave do tablet; os pedidos seguintes voltam a validar a chave e a associação da sessão ao dispositivo.
- A API confirma que o colaborador e o estabelecimento continuam ativos.
- A chave do tablet é guardada na aplicação Android cifrada com AES/GCM, usando uma chave protegida pelo Android Keystore.
- O painel Web usa sessão PHP, cookie HttpOnly, SameSite=Lax, Secure quando o pedido está em HTTPS/produção, expiração por inatividade e token CSRF nos formulários.
- O IIS está configurado em web.config para bloquear diretórios privados e ficheiros SQL, ZIP, logs e configuração.

A limitação identificada mantém-se: o bloqueio de tentativas é feito por conta/colaborador, mas não existe um limite independente por endereço IP.

Também não existe .htaccess na main. O ficheiro web.config só é aplicado pelo IIS; não protege o XAMPP/Apache local. Como a pasta base_dados contém SQL e existem diretórios de documentação, Bruno e utilitários, o XAMPP deve permanecer limitado a localhost e não deve ser exposto à rede pública. Se for necessário acesso local por outros dispositivos, é preciso acrescentar regras Apache equivalentes e testá-las.

Esta é uma revisão estática dos ficheiros. Não foram executados pedidos HTTP para testar os bloqueios IIS/Apache nem os fluxos de autenticação nesta revisão.

## 9. Revisão adicional da documentação, alojamento e repositório

### Documentação por corrigir

- Na `main` analisada, `documentacao/mapa-do-projeto.md` indicava caminhos genéricos `stock-*.php`; a branch de auditoria já aponta para `produtos-stock.php` e `movimentos-stock.php`.
- Na `main`, `documentacao/plano-projeto.md` terminava com a secção 9 vazia; a branch de auditoria já inclui o estado do projeto a 23/11/2026.
- Na `main`, `documentacao/defesa.md` ainda apresentava um problema antigo de parâmetro PDO e um estado de Android/publicação que precisava de revisão. A branch de auditoria já atualiza o guião e mantém explícitas as limitações atuais.
- `documentacao/especificacao-requisitos.md` e `documentacao/casos-de-uso.md` continuam identificadas como versão 0.2 e rascunho de 20/10/2026; ainda precisam de revisão global.
- Na `main`, a documentação da API, o diagrama ER e a instalação tinham as divergências descritas nas secções anteriores. A branch de auditoria já corrige os valores dos movimentos de stock, completa o diagrama ER e documenta a ausência de uma migração incremental compatível. Também corrige o bloco de dependências vazio e a numeração dos passos de publicação.
- O README é relativamente curto e corresponde à estrutura atual, mas não apresenta o estado de validação nem os critérios de cada entrega académica. Isso deve ficar num documento académico separado, não transformar o README num relatório.

### Comentários e formatação do código

Na leitura dos ficheiros Kotlin e PHP:
- Os comentários consultados estão maioritariamente em PT-PT e não encontrei referências textuais a Claude, Anthropic ou código gerado por IA nos ficheiros analisados.
- Em `AtividadePrincipal.kt` e `AtividadeStock.kt` há comentários KDoc antes de quase todos os métodos e comentários inline que, por vezes, repetem o que o nome do método já indica. Alguns explicam decisões importantes, como não confirmar uma picagem antes da resposta da API; esses devem manter-se.
- Há identificadores internos em português e inglês. Não é aconselhável fazer uma tradução global de nomes de classes, métodos, variáveis ou contratos sem uma revisão de referências e testes.
- A formatação não é totalmente uniforme entre os módulos. As branches antigas de reformatação estão muito divergentes; não devem ser integradas em bloco.

A leitura do estilo não permite determinar quem escreveu o código. A autoria deve ser tratada pelos registos de trabalho e pela explicação técnica do estudante, não por inferências sobre a linguagem dos comentários.

### Alojamento da Universidade de Aveiro

É importante não confundir dois serviços diferentes:
- A página oficial do [ARCA](https://arcaweb.ua.pt/Default.aspx?lg=en) descreve-o como espaço pessoal online para armazenamento de ficheiros, acessível através do browser.
- O manual da UA para o serviço de alojamento de páginas identifica `myhosting.ua.pt` como servidor de transferência de ficheiros, com FTP sobre TLS explícito. O manual disponível é antigo (2013), pelo que o protocolo e as instruções atuais devem ser confirmados com o STIC/docente.

O endereço do projeto em `web.ua.pt` não deve ser descrito como se fosse o próprio ARCA. O código PHP tem de ficar no serviço de alojamento Web indicado para a UC; o ARCA pode servir para guardar uma cópia de ficheiros, mas não deve ser assumido como servidor de execução PHP.

Fontes institucionais consultadas:
- Universidade de Aveiro, [ARCA - espaço pessoal de armazenamento](https://arcaweb.ua.pt/Default.aspx?lg=en).
- Universidade de Aveiro, [manual FTP do serviço de alojamento Web](https://api-portal.ua.pt/api/v1/file/40888).

### GitHub, acesso académico e autoria

- A cópia de segurança `archive/pre-revisao-autoria-2026-11` continua a apontar para o commit original da `main`, `b672518d`.
- A branch de auditoria está à frente da `main`, sem commits atrás e não tem commits atrás. Contém correções PHP e documentos de auditoria, mas continua sem validação local e sem merge.
- A PR #17 está aberta em rascunho, com 9 commits e 8 ficheiros alterados. Inclui as correções de validação PHP, a ocorrência adicional em `painel/colaboradores.php` e a mensagem de ação inválida em PT-PT. Está marcada como mergeable, mas `php -l` e os testes funcionais continuam pendentes.
- A PR #15 está divergente (17 commits exclusivos e 43 commits posteriores da `main`); a PR #12 está divergente (4 exclusivos e 45 posteriores); a PR #2 está em rascunho e muito divergente (162 exclusivos e 79 posteriores); a PR #1 também está divergente (20 exclusivos e 79 posteriores). Não integrar estas PRs sem rebase/recriação e revisão das diferenças.
- `demo/prototipo-academico-parcial` continua 42 commits atrás e deve ser preservada.
- `limpeza-essencial` está idêntica à `main`. Algumas branches antigas estão apenas atrás da `main`; outras têm trabalho exclusivo. Não foram apagadas.
- Não consegui localizar um repositório `13alves05/SaborGest` acessível na conta académica ligada.
- Confirmei que o repositório pessoal `16alves02/SaborGest` não dá atualmente acesso ao utilizador `nveloso-ua` (permissão `none`). O repositório pessoal é privado.
- A partilha exigida para Mobile ainda não está feita. Quando o repositório académico estiver criado, é necessário adicionar `nveloso-ua` e confirmar que consegue abrir o código e a branch/snapshot submetidos.
- Os commits atribuídos a Claude e os respetivos trailers continuam no histórico original. A branch de arquivo preserva esse histórico. Não foi feita qualquer reescrita de autores/committer, force-push ou alteração de assinaturas.

### Arquivo de documentação e Bruno

As pastas `documentacao/` e `bruno/` continuam na `main`. O ZIP de arquivo pedido anteriormente ainda não foi criado e entregue. Não remover estas pastas antes de existir uma cópia verificável e de o utilizador confirmar a remoção. A coleção Bruno contém pedidos de teste e placeholders de credenciais; não deve ser confundida com credenciais reais de produção.

## 10. Estado da revisão

- A `main` analisada é o commit `b672518d5021a2ec043084d30c03d1bb32784366`.
- A branch `demo/prototipo-academico-parcial` foi preservada.
- A branch `archive/pre-revisao-autoria-2026-11` continua a preservar o estado original da `main`.
- A branch de relatório continua separada e não foi integrada.
- Não foi feito merge, force-push, deploy, alteração à base de dados da UA ou eliminação de branches.
- Não foram executadas compilações Android nem testes num dispositivo durante esta revisão.

**Conclusão:** a branch mobile/primeira-entrega-2026-12 já contém em código os requisitos de RecyclerView, detalhe, menu, I18N, logótipo e persistência da sessão. Ainda não está pronta para entrega porque falta compilação, testes num dispositivo ou emulador, confirmação da conta de teste e criação do ZIP sem build/. A entrega Web de PAW deve permanecer independente. A main não foi alterada e o professor ainda não recebeu acesso ao repositório.


## 8. Estado posterior da consolidação

A auditoria acima descreve deliberadamente a `main` no commit `b672518`, analisada em 23/11/2026. Depois dessa análise, as alterações da branch `mobile/primeira-entrega-2026-12` foram incorporadas na branch candidata `release/candidato-ua-2026-11`, que alimenta a PR #20.

Na versão candidata estão agora presentes:

- Lista de colaboradores com `RecyclerView` e adapter.
- Ecrã de detalhe do colaborador e seleção de registo.
- Menu Android com atualização, gestão de stock, logout, configuração do tablet e informação da aplicação.
- Recursos de idioma em português e inglês.
- Persistência cifrada das sessões do colaborador do quiosque e da gerência de stock, com AES-GCM e Android Keystore, incluindo limpeza no logout e verificação local da validade dos tokens.

Esta integração é uma alteração de código, não uma validação de execução. A compilação Debug/Release, a navegação, a mudança de idioma, a recuperação da sessão após reinício e o logout continuam pendentes de teste num emulador/dispositivo. A sessão de gerência no ecrã de stock também foi integrada no armazenamento cifrado; ambas as sessões continuam pendentes de validação num dispositivo.
