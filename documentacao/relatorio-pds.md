# Relatório de desenvolvimento e gestão do projeto SaborGest

> **Estado:** rascunho de trabalho para a Avaliação 4 de Projeto de Desenvolvimento de Software (PDS), prevista para 18/12/2026.  
> **Versão analisada:** branch `release/candidato-ua-2026-11), no repositório `16alves02/SaborGest`.  
> **Importante:** este relatório distingue implementação identificada, revisão estática e validação executada. Não declara como aprovados testes que ainda não foram realizados. Deve ser atualizado com os resultados reais e com os artefactos originais entregues ao longo do semestre antes da submissão.

## 1. Introdução

O SaborGest é um projeto académico de desenvolvimento de software orientado à gestão de colaboradores, horários, assiduidade e stock básico em pequenos estabelecimentos de padaria, pastelaria, café e restauração.

O problema abordado é a dispersão da informação de colaboradores, turnos previstos, folgas, presenças efetivas e movimentos de stock por suportes diferentes. Essa dispersão dificulta a consulta do horário atualizado, a comparação entre o planeado e o realizado e a rastreabilidade das alterações.

O objetivo geral é disponibilizar uma solução integrada, composta por:
- um painel Web para a gerência;
- uma API em PHP/JSON que concentra as regras e o acesso aos dados;
- uma aplicação Android em Kotlin para o quiosque de colaboradores e operações de stock autorizadas;
- uma base de dados relacional partilhada pelos componentes.

O desenvolvimento foi realizado pelo estudante. A utilização do ChatGPT nesta fase de revisão serviu de apoio à análise do código existente, identificação de problemas, revisão de documentação e organização de testes. As decisões e a implementação original do projeto são da autoria do estudante; as alterações de revisão devem ser avaliadas e compreendidas pelo autor antes da entrega.

## 2. Cronograma real e comparação com o plano

### 2.1. Plano inicial

O documento de planeamento disponível no repositório, `documentacao/plano-projeto.md`, está datado de 20/10/2026 e organiza o trabalho em cinco fases:
1. análise de intervenientes, problema, âmbito e requisitos;
2. desenho da arquitetura, modelo de dados, API, fluxos e permissões;
3. implementação da base de dados, API PHP, painel Web e quiosque Android;
4. testes unitários/utilitários, integração API/base de dados, fluxos Web, Android e segurança;
5. avaliação, revisão de requisitos, limitações e preparação da demonstração.

O plano define objetivos e fases, mas não contém um cronograma detalhado com durações, dependências, recursos ou caminho crítico. O cronograma abaixo é uma reconstrução baseada no histórico rastreável do repositório e nos documentos existentes. Não substitui o plano original submetido no Moodle.

### 2.2. Cronograma real rastreável

| Data/período | Trabalho identificável | Evidência disponível |
|---|---|---|
| 20/10/2026 | Registo do plano preliminar do projeto, versão 0.2 | `documentacao/plano-projeto.md` |
| 23/10/2026 | Primeiro registo de importação do projeto no repositório | Histórico Git: “Importação inicial do SaborGest” |
| 29/10/2026 | Sincronização de uma versão local validada e preparação adicional de segurança/publicação | Histórico Git |
| 01-04/11/2026 | Auditoria e reforço da segurança do quiosque; autenticação de tablets, armazenamento cifrado da chave e associação da sessão ao dispositivo | Histórico Git e documentação de segurança |
| 09-11/11/2026 | Limpeza da documentação e configuração; consolidação do instalador SQL e criação do guia de backup e recuperação | `documentacao/instalacao.md`, runbook de backup e histórico Git |
| 16/11/2026 | Integração do Bootstrap na interface Web e preparação de um protótipo académico parcial | Histórico Git |
| 17-20/11/2026 | Reforço das sessões e autenticação, tratamento de picagens tardias, melhorias de interface, logótipo, localização de identificadores e preparação da demonstração | Histórico Git, protótipo e guia de defesa |
| 21/11/2026 | Revisão do fluxo Android, atualização da lista de colaboradores e consolidação de documentação e branches | Histórico Git |
| 23/11/2026 | Correções de validação PHP, revisão de segurança, contratos da API, documentação académica e preparação de um snapshot Web separado | Histórico Git |
| 30/11/2026 | Criação da branch candidata `release/candidato-ua-2026-11`, destinada à consolidação e validação, sem substituir a `main` | `documentacao/plano-projeto.md` e histórico Git |
| 02-04/12/2026 | Revisões adicionais de stock, sessões Android, I18N, limites JSON, notificações, isolamento por estabelecimento, redirecionamentos e CSRF; atualização da auditoria e dos cenários de teste | `documentacao/testes.md`, `documentacao/auditoria-academica-paw-pm-pds.md` e histórico Git |

As datas do histórico Git representam alterações registadas no repositório, não necessariamente o início ou a duração total de cada atividade. Não permitem determinar horas de trabalho individuais.

### 2.3. Desvios face ao plano

- A implementação avançou em paralelo nas componentes Web, API, base de dados e Android, em vez de concluir integralmente cada fase antes de iniciar a seguinte.
- A validação e a segurança continuaram depois da implementação principal, o que originou correções e revisões adicionais em novembro e dezembro.
- A preparação da versão candidata e a revisão académica tornaram-se uma fase explícita de estabilização, não detalhada no plano preliminar.
- A validação funcional completa em Android, MySQL/MariaDB e alojamento Web da UA ainda não está demonstrada. Esta dependência de ambientes externos atrasou o fecho dos testes e dos pacotes finais.
- O plano disponível não contém estimativas de duração nem um registo de horas. Não é possível quantificar os desvios temporais sem recuperar o cronograma original e os registos de trabalho.

## 3. Definição dos requisitos do projeto

### 3.1. Utilizadores

- **Gerência:** gere colaboradores, turnos, folgas, assiduidade, trocas, horas e stock.
- **Colaborador:** utiliza o quiosque Android para autenticação por PIN, picagens e consultas que lhe sejam autorizadas.
- **Responsável pelo estabelecimento:** define e confirma os procedimentos e permissões aplicáveis.
- **Avaliador:** verifica os requisitos, a implementação, os testes, a documentação e a capacidade de explicar as decisões.

### 3.2. Requisitos funcionais principais

1. Autenticar a gerência e manter sessões no painel Web.
2. Criar, consultar, pesquisar, editar, desativar e reativar colaboradores.
3. Criar e consultar turnos e folgas, impedindo sobreposições incompatíveis.
4. Registar entradas e saídas através do quiosque Android.
5. Consultar o horário pessoal quando autorizado.
6. Consultar e rever picagens, registar presenças em falta e completar uma saída em falta segundo as regras definidas.
7. Registar decisões e operações relevantes em auditoria.
8. Consultar e exportar horas confirmadas.
9. Gerir pedidos de troca de turnos.
10. Gerir produtos e movimentos básicos de stock, mantendo histórico e impedindo quantidades negativas.
11. Disponibilizar uma API REST em PHP/JSON para a integração Android.
12. Separar os dados e permissões por empresa e estabelecimento.

A gestão básica de stock consta do plano do projeto como parte do MVP, embora exista uma divergência com o mapa do projeto que a classifica como opcional. A decisão deve ser confirmada através do product request aprovado ou de orientação docente arquivada. Não se deve remover a funcionalidade da versão atual sem essa confirmação.

### 3.3. Requisitos não funcionais principais

- Backend Web em PHP, com PDO e prepared statements.
- Base de dados MySQL/MariaDB com InnoDB e integridade referencial.
- Interface Web em HTML, CSS e JavaScript.
- API JSON com métodos GET e POST no ambiente académico.
- Autenticação API através de JWT.
- Hash de palavras-passe e PINs.
- Separação de permissões e dados por estabelecimento.
- Datas operacionais armazenadas em UTC e apresentadas em `Europe/Lisbon`.
- Configuração privada e credenciais fora do repositório.
- Aplicação Android em Kotlin, com layouts XML e comunicação com a API.

Os requisitos oficiais de cada unidade curricular e as tecnologias adicionais estão discriminados em `documentacao/requisitos-oficiais-uc-pm-paw.md`. Os exemplos de aula não são tratados automaticamente como requisitos obrigatórios.

## 4. Elaboração da base de dados

A solução utiliza MySQL/MariaDB com InnoDB e `utf8mb4`. O instalador completo da versão candidata declara 18 tabelas:

| Grupo | Tabelas |
|---|---|
| Organização e acessos | `empresas`, `estabelecimentos`, `gerentes`, `gerentes_estabelecimentos`, `colaboradores` |
| Horários e assiduidade | `turnos`, `folgas_colaboradores`, `picagens`, `pausas_picagem`, `correcoes_picagem`, `turno_troca_pedidos`, `registos_auditoria` |
| Stock | `stock_produtos`, `stock_movimentos` |
| Serviços auxiliares | `push_subscricoes`, `limites_tentativas_ip`, `quiosque_dispositivos`, `notificacoes_colaboradores` |

As relações entre empresas, estabelecimentos, gerentes e colaboradores delimitam os dados acessíveis. As chaves estrangeiras e índices compostos ajudam a impedir associações entre registos de estabelecimentos diferentes. As restrições de unicidade evitam, entre outros casos, mais de uma picagem por turno e duplicação de movimentos identificados pela mesma chave de idempotência.

Os dados operacionais de data/hora são guardados em UTC e apresentados no fuso `Europe/Lisbon`. O total de horas é calculado a partir das presenças fechadas e das pausas aplicáveis, em vez de manter um total redundante.

O diagrama entidade-relação encontra-se em `documentacao/diagrama-er.md`. O instalador `base_dados/instalacao_completa.sql` destina-se exclusivamente a uma base de dados nova e vazia. Não deve ser executado sobre a base de dados existente da UA. Qualquer atualização de uma instalação existente exige backup, comparação do esquema real e migração incremental ensaiada numa cópia.

**Estado de validação:** a estrutura e o diagrama foram revistos estaticamente. A importação integral numa base de dados de teste vazia e a validação de todas as chaves estrangeiras e migrações continuam por executar nesta candidata.

## 5. Elaboração da aplicação Web

A aplicação Web utiliza PHP, HTML, CSS, JavaScript e Bootstrap local, seguindo a arquitetura indicada para PAW. Não substitui o backend PHP por Laravel, Node.js, React, Vue ou Angular.

O painel está organizado por áreas funcionais:
- início e fim de sessão da gerência;
- visão geral;
- colaboradores;
- turnos e folgas;
- assiduidade e revisão de picagens;
- consulta e exportação de horas;
- pedidos de troca;
- produtos e movimentos de stock;
- dispositivos autorizados e notificações, como componentes adicionais.

O acesso à base de dados é centralizado através de PDO. As operações consultadas usam prepared statements, validação dos dados, transações quando várias gravações têm de ser atómicas e delimitação por estabelecimento. Os formulários protegidos usam POST e tokens CSRF. As sessões são regeneradas no login e o logout exige POST e CSRF.

A API, também em PHP, fornece dados JSON à aplicação Android. Os endpoints de gerência exigem JWT e autorização para o estabelecimento; os endpoints do quiosque exigem a chave do tablet e, após autenticação do colaborador, o token associado à sessão.

**Estado de validação:** os módulos e os principais fluxos estão identificados no código e foram objeto de revisão estática. Os testes completos de CRUD, pesquisa, login, sessão, permissões, API e integração com MySQL/MariaDB ainda têm de ser executados na versão candidata e no alojamento de destino.

## 6. Elaboração da aplicação móvel

O grupo académico do projeto é o **G32**. Os requisitos oficiais indicam o servidor Web `https://esan-tesp-ds-paw.web.ua.pt/` e o diretório individual `/tesp-ds-g32`. A base de dados identificada para o grupo é `esan-dsg32`; o phpMyAdmin é `https://myhosting.ua.pt/phpmyadmin/` (acesso na rede UA ou por VPN). A transferência de ficheiros segue as instruções Moodle, por partilha SMB/ARCA e/ou FTP sobre TLS explícito. Estes serviços têm funções distintas: servidor Web para executar a aplicação, phpMyAdmin para administrar a base de dados e ARCA/SMB/FTP para transferência/armazenamento.

A aplicação Android está desenvolvida em Kotlin, com layouts XML e View Binding. A comunicação com a API é feita através de Retrofit e a conversão JSON através de Gson.

Os ecrãs principais são:
- `AtividadePrincipal`: quiosque de colaboradores, autenticação por código e PIN, consulta de estado, picagens e horário autorizado;
- `AtividadeStock`: autenticação da gerência, pesquisa de produtos e registo de movimentos autorizados;
- `AtividadeConsultaStock`: consulta de stock por colaboradores, sem permissões de alteração;
- `AtividadeDetalheColaborador`: detalhe do colaborador selecionado na lista.

A versão candidata inclui RecyclerView e adapter, menu, logótipo, recursos de idioma PT/EN e persistência cifrada das sessões através de AES-GCM e Android Keystore. Os 203 recursos de texto portugueses têm correspondência exata com os 203 recursos ingleses. A localização segue o idioma do dispositivo; não foi identificado um seletor de idioma próprio dentro da aplicação.

### 6.1. Configuração inicial e autenticação do quiosque

Na primeira utilização, a aplicação apresenta o ecrã **Set up this kiosk** (ou a respetiva tradução, conforme o idioma do dispositivo) e solicita uma chave de dispositivo com 64 caracteres hexadecimais. Esta chave identifica e autoriza o tablet como quiosque do estabelecimento; não corresponde ao PIN de um colaborador, à palavra-passe da gerência nem a uma chave genérica da API.

A chave é introduzida no processo de configuração do dispositivo e armazenada localmente de forma cifrada, recorrendo ao Android Keystore e a AES-GCM. A aplicação utiliza-a na comunicação com a API para autenticar o quiosque. A configuração funcional depende, por isso, de um estabelecimento preparado no servidor, da configuração privada do backend (incluindo os parâmetros de ligação à base de dados) e de uma chave válida disponibilizada pela gerência.

O pedido inicial da chave é o comportamento previsto para um dispositivo ainda não configurado. Não representa, por si só, um erro da aplicação. No entanto, enquanto o backend e o estabelecimento não estiverem configurados e não existir uma chave válida, o fluxo completo de ativação não pode ser considerado testado.

A interface apresentada em inglês durante o primeiro arranque resulta da seleção de idioma do emulador Android. Para testar a localização portuguesa, o idioma do sistema deve ser definido como Português (Portugal) e a aplicação deve ser reiniciada. Esta alteração configura o ambiente de teste; não exige uma alteração ao código da aplicação.

**Evidência a recolher:** capturas do ecrã inicial de configuração do quiosque, da mesma interface em Português (Portugal), e do ecrã após uma ativação bem-sucedida com uma chave válida. A chave real deve ficar ocultada nas capturas e nunca deve ser incluída no relatório, no repositório ou em material público.

A primeira entrega de PM pede login, manutenção de sessão, logout, JSON em RecyclerView, detalhe, menu, logótipo, I18N e navegação sem erros. A revisão estática identificou a implementação destes componentes. O estudante executou o build Android sem erros e confirmou que conseguiu abrir a aplicação. Este resultado confirma a compilação e o arranque inicial, mas não substitui a execução dos cenários funcionais de aceitação, que continuam registados no plano de testes.

## 7. Conclusões

### 7.1. Trabalho realizado

A versão candidata contém uma solução integrada com painel Web, API PHP/JSON, base de dados relacional e aplicação Android. Os módulos principais abrangem colaboradores, turnos, folgas, assiduidade, trocas, relatórios de horas e stock básico. Foram também implementados controlos de autenticação, autorização, CSRF, JWT, integridade referencial e auditoria.

A documentação disponível inclui requisitos, casos de uso, arquitetura, diagrama ER, regras de negócio, instalação, API, plano de testes e guia de preparação da defesa.

### 7.2. Trabalho por concluir e justificação

- Testes de integração Web/API/base de dados e validação concorrente em MySQL/MariaDB.
- Importação do esquema numa base de dados de teste vazia.
- Testes de publicação, HTTPS, cookies, cabeçalhos e permissões no IIS/UA.
- Confirmação do esquema remoto e preparação de migração compatível, sem executar o instalador completo na base existente.
- Ensaio de backup e restauro.
- Fecho do relatório de testes com resultados efetivamente observados.
- Preparação e verificação dos pacotes de instalação finais.
- Recuperação dos artefactos formais submetidos anteriormente (product request, elevator pitch e autoavaliação intermédia), que não estão localizados no repositório consultado.
- Confirmação do formato de suporte digital pedido nos slides e dos manuais a entregar.

A principal dificuldade de validação é a dependência de ambientes externos à revisão do repositório: dispositivo Android, servidor MySQL/MariaDB de teste e alojamento Web da UA. A ausência destes testes não significa que a funcionalidade esteja em falta; significa que ainda não existe evidência suficiente para a declarar validada.

### 7.3. Trabalho futuro e recomendações

1. Fechar primeiro a entrega PM, por ser a data mais próxima.
2. Executar os testes pendentes e registar resultados, versões e evidências.
3. Validar o esquema e a API em ambiente isolado antes de qualquer publicação.
4. Preparar a publicação na UA apenas após confirmar caminho, permissões, configuração privada e backup.
5. Manter as funcionalidades adicionais identificadas como adicionais, sem as confundir com critérios obrigatórios.
6. Preparar uma demonstração que percorra os fluxos principais e explique as decisões técnicas, limitações e contributos do estudante.

O plano de testes contém 165 cenários identificados; a auditoria de 04/12/2026 assinala 97 pendentes de execução. O estudante confirmou que executou o build Android sem erros e abriu a aplicação. Este resultado é registado como validação inicial comunicada pelo estudante; os testes funcionais completos e a integração com a API/servidor continuam por demonstrar. Os resultados históricos de versões anteriores não devem ser apresentados como aprovação automática da candidata atual.

### 7.4. Estado dos artefactos PDS

| Artefacto indicado nos materiais da UC | Estado na documentação consultada |
|---|---|
| Product request e plano inicial | Plano preliminar localizado; versão efetivamente submetida do product request por recuperar |
| Elevator pitch | Não localizado no repositório |
| Protótipo e autoavaliação intermédia | Protótipo identificado; autoavaliação submetida por recuperar |
| Relatório final de desenvolvimento/gestão | Este documento é um rascunho em preparação |
| Relatório de testes | Plano de testes existente; resultados finais pendentes |
| Pacotes finais de instalação | Por preparar após compilação e validação |
| Manuais | Guias técnicos existentes; confirmar manual de utilizador e formato exigido |
| CD/DVD ou suporte equivalente | Requisito e suporte aceite por confirmar com o docente |
| Defesa individual | Guia de preparação existente; demonstração final por preparar |

## 8. Referências

- Materiais de PDS e Gestão de Projetos fornecidos nas aulas, incluindo roteiro de avaliação e estrutura indicada para o relatório final.
- `documentacao/requisitos-oficiais-uc-pm-paw.md`.
- `documentacao/plano-projeto.md`.
- `documentacao/especificacao-requisitos.md`.
- `documentacao/casos-de-uso.md`.
- `documentacao/arquitetura.md`.
- `documentacao/diagrama-er.md`.
- `documentacao/regras-negocio.md`.
- `documentacao/api.md`.
- `documentacao/testes.md`.
- Histórico Git do repositório `16alves02/SaborGest`, branch `release/candidato-ua-2026-11`.

---

## Informação a confirmar antes da submissão

- Recuperar e anexar a versão efetivamente submetida do product request, plano e cronograma inicial.
- Recuperar a apresentação do elevator pitch e a autoavaliação intermédia.
- Confirmar o nome do docente, data e template oficial, se existir.
- Confirmar o URL público final após publicação: `https://esan-tesp-ds-paw.web.ua.pt/tesp-ds-g32/` (ou o caminho exato atribuído nas instruções Moodle).
- Confirmar se o CD/DVD é obrigatório ou se é aceite outro suporte digital.
- Atualizar este relatório com o commit final e os resultados reais dos testes.
- Exportar para PDF e verificar índice, paginação, diagramas, tabelas e referências.
