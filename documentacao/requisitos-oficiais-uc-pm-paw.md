# Requisitos oficiais das unidades curriculares — SaborGest

> Fonte: conteúdos do Moodle e materiais das aulas transcritos pelo estudante nesta conversa em 03-12-2026.
> Objetivo: referência persistente para orientar futuras análises e alterações ao SaborGest.
> Regra de trabalho: distinguir requisitos explicitamente avaliados de exemplos, tecnologias demonstradas e melhorias opcionais. Não acrescentar tecnologias, frameworks ou funcionalidades sem suporte nos materiais oficiais ou confirmação do docente.
> Este documento regista os materiais fornecidos; não substitui os enunciados completos nem confirma, por si só, que o código atual cumpre os requisitos.

## 1. Programação Mobile (PM) — UC 18076

### 1.1 Primeira entrega

- Prazo indicado no Moodle: **10 de dezembro de 2026**.
- Peso: **20% da avaliação final da UC**, correspondente a **1/3 do projeto**.
- Entrega: pasta do projeto Android em ZIP, sem a pasta `build`.
- Na submissão, indicar um utilizador de teste e respetiva palavra-passe e o URL do projeto no GitHub.
- Partilhar o repositório GitHub com o utilizador `nveloso-ua`.

### 1.2 Implementações obrigatórias indicadas no enunciado

1. Login, manter login/sessão e logout.
2. Obter JSON e apresentar os dados com `RecyclerView`.
3. Detalhe de um item.
4. Menu.
5. Logótipo.
6. Internacionalização (I18N).
7. Navegação sem erros.

### 1.3 Materiais e referências de aula fornecidos

- Android Studio.
- Android Asset Studio.
- Android resources overview.
- Material Design 3.
- Google Fonts.
- Exemplos de aulas: layouts, `FrameLayout`, menus inferiores, fragmentos, `TabLayout`, `LayoutInflater`, `RecyclerView`, modelo de dados, adapters (`RecyclerView.Adapter` e `ListAdapter`), Retrofit para acesso remoto, Glide para imagens.
- Exercícios de JSON Reader: leitura de ficheiro local em `raw` e acesso remoto com Retrofit; o exemplo remoto prevê descarregar e guardar localmente o ficheiro quando não existe Internet.
- Exercícios de Login incluem exemplos com Volley e Retrofit.
- Outros exercícios demonstram WebView, alarmes, gestão de dados, BottomNavigation e Toolbar.

**Nota de interpretação:** as bibliotecas e técnicas acima aparecem nos materiais/exemplos de aula, mas não são todas requisitos explícitos da primeira entrega. Não introduzir Retrofit, Glide, Volley, WebView ou outras dependências apenas por aparecerem nos exemplos; confirmar a necessidade no projeto e o enquadramento dado pelo docente.

## 2. Programação em Ambiente Web (PAW) — UC 18075

### 2.1 Arquitetura e tecnologias obrigatórias

O Moodle e os slides indicam:

- Aplicação Web modular, conforme trabalhado nas aulas.
- Servidor indicado para o projeto: `https://esan-tesp-ds-paw.web.ua.pt/`.
- Tecnologias no servidor: **PHP e MySQL (MariaDB com PDO)**.
- Interface UI/UX: **HTML e CSS**, com Bootstrap, Tailwind CSS ou DaisyUI; JavaScript puro ou jQuery.
- É expressamente proibido utilizar frameworks ou stacks que substituam a arquitetura PHP/HTML/CSS/JavaScript trabalhada nas aulas.
- IA condicionada: pode apoiar a programação, mas o estudante assume a autoria do projeto; em caso de dúvida, questionar o docente.

Não substituir a arquitetura por Laravel, Node.js, React, Vue, Angular ou outra stack/framework equivalente. Bibliotecas auxiliares só devem ser usadas quando compatíveis com a arquitetura ensinada e justificadas pelos requisitos.

### 2.2 Ambiente disponibilizado pela UA

Conforme a página Moodle “Ambiente de Desenvolvimento”:

- Webserver: IIS 10.
- PHP: 8.3.3.
- Métodos HTTP suportados: GET e POST.
- Servidor Web: `https://esan-tesp-ds-paw.web.ua.pt/`.
- Diretório de projeto individual: `/tesp-ds-g?` (substituir `?` pelo número de grupo).
- Servidor MySQL: `mysql-sa.mgmt.ua.pt`.
- Base de dados: `esan-dsg??` (substituir `??` pelo número de grupo).
- Utilizadores de BD indicados: `esan-dsg??-dbo` e `esan-dsg??-web`.
- phpMyAdmin: `https://myhosting.ua.pt/phpmyadmin` (acesso apenas na rede UA ou por VPN).
- Transferência de ficheiros: partilha SMB/ARCA e FTP sobre TLS explícito, segundo as instruções Moodle.
- O envio de email no servidor requer o utilizador dos projetos.

Não guardar neste documento passwords, tokens ou credenciais privadas.

### 2.3 Conteúdos lecionados / materiais de referência

1. Internet, Webservers e HTTP.
2. PHP base: introdução, URLs, formulários, funções, passagem de informação por URL, cookies e sessões.
3. Base de dados e CRUD: DDL, ligação à BD e operações CRUD.
4. Aplicações Web e autenticação: registo, autenticação e aplicação Web.
5. Web Services e API, ficheiros e email: RESTful Web Services, JWT, serviços externos, Files e Mail.
6. MVC / modelo de três camadas e ASP.NET.

A existência de conteúdos sobre MVC e ASP.NET no programa não altera a instrução específica do projeto: a aplicação a entregar deve seguir a arquitetura PHP/HTML/CSS/JavaScript indicada no enunciado.

### 2.4 Primeira entrega do Projeto Web

- Prazo Moodle: **21 de dezembro de 2026, às 21:59**.
- Cotação indicada nos slides: **6 valores**.
- Critérios:
  - CRUD/pesquisa de entidades: **2 valores**.
  - Base de dados (modelos, diagramas e explicação): **1 valor**.
  - Registo/login de utilizadores e sessões: **2 valores**.
  - Interação segura e abstrata com a BD: **1 valor**.

Materiais a submeter no Moodle:
- `relatorio.pdf` — relatório.
- `app_web.zip` — ficheiros da aplicação Web.
- `db_dump.sql` — dump da BD, indicado como **opcional** na primeira entrega.
- URL da aplicação Web.
- Informações de login para testes (por exemplo, administrador e utilizador normal).

### 2.5 Entrega final do Projeto Web

A página Moodle “Projeto - Época Normal - Entrega Final” indica prazo de **30 de dezembro de 2026, às 23:59**.

Materiais a submeter:
- `relatorio.pdf` — relatório final.
- `app_web.zip`.
- `db_dump.sql`.
- `extras.zip`.
- URL da aplicação Web.
- Informações de login para testes.

Os slides descrevem a avaliação final (14 valores) com os seguintes critérios:
- Tecnologias base (estrutura, cookies, uploads, mail, etc.): **2 valores**.
- Tecnologias avançadas (RESTful API, JWT, interação mobile/outras apps): **3 valores**.
- Segurança (privilégios, perfis, vistas, 2FA, OTP, etc.): **2 valores**.
- Funcionamento e funcionalidades: **1 valor**.
- Complexidade da solução: **2 valores**.
- Design e interação: **2 valores**.
- Documentação: **2 valores**.

**Discrepância de calendário a confirmar:** a página Moodle indica 30-12-2026 às 23:59, enquanto os slides descrevem a entrega final como 7 dias antes da defesa / na data de exame normal. Até confirmação do docente, tratar o prazo Moodle como a data operacional publicada, sem apagar a discrepância.

### 2.6 Avaliação e condições gerais de PAW

- Avaliação discreta indicada nos slides: Teste 01 (20%, sem IA), Teste 02 (20%, sem IA) e Projeto Web (60%, IA condicionada).
- Os slides indicam como requisitos de avaliação a realização/entrega dos elementos, entrega e defesa da primeira entrega, entrega e defesa do projeto final, e pelo menos 7 valores em cada elemento de avaliação.
- Os testes são explicitamente **sem IA**. A IA condicionada aplica-se ao projeto, não aos testes.



## 3. Projeto de Desenvolvimento de Software (PDS) — materiais fornecidos

### 3.1 Objetivos e natureza da UC

Os slides indicam como objetivos:
- Aplicar metodologias e ferramentas de trabalho em equipa e gestão de projetos.
- Propor soluções criativas para problemas abstratos no âmbito do projeto de desenvolvimento de software, integrando conhecimentos de desenvolvimento de software, análise, bases de dados, servidores, programação, ferramentas de autor, interfaces e projeto.

Conteúdo programático:
1. Introdução à metodologia de projeto: conceito de metodologia de projeto e noções de gestão e planeamento.
2. Projeto de desenvolvimento de software: realização de um projeto de software de complexidade intermédia, integrador de conhecimentos.

### 3.2 Avaliação e presença

- Avaliação contínua.
- O material indica presença obrigatória em pelo menos **70% das aulas previstas**, exceto regimes especiais.
- A avaliação considera artefactos (entregáveis e código), presenças e participação.
- O documento refere que o método de avaliação era provisório, pelo que eventuais atualizações do Moodle/docente devem prevalecer.

### 3.3 Roteiro e entregáveis indicados nos slides

| Data | Fase / avaliação | Entregáveis e indicação |
|---|---|---|
| 18-09-2026 | Lançamento | Apresentação e escolha dos projetos |
| 09-10-2026 | Avaliação 1 — 5% | Documento de apresentação do produto (*product request*) e plano do projeto |
| 23-10-2026 | Avaliação 2 — 5% | *Elevator pitch*: apresentação/promoção breve da ideia/projeto a um painel externo |
| 20-11-2026 | Avaliação 3 — 15% | Protótipo e autoavaliação intermédia |
| 18-12-2026 | Avaliação 4 — 15% | Autoavaliação; relatório final de desenvolvimento/gestão; relatório de testes; pacotes de instalação finais; manuais; CD/DVD com todos os artefactos |
| Jan/Fev 2027 | Avaliação 5 — 60% | Defesa individual pública |

O roteiro apresentado organiza o projeto em arranque, conceção, desenvolvimento, apresentação final e fecho.

### 3.4 Gestão e planeamento de projetos — conceitos lecionados

Os materiais de Gestão de Projetos definem projeto como uma série de tarefas relacionadas para atingir um objetivo final, com duração delimitada. São abordadas as fases:
1. **Planear:** definir projeto, equipa e objetivos; decompor o trabalho em componentes através de WBS (*Work Breakdown Structure*); estimar recursos e quantidades; identificar limitações e tarefas que podem decorrer em paralelo.
2. **Agendar:** relacionar recursos e atividades; definir sequência, dependências e precedências; estimar custos e duração para cumprir objetivos de custo, tempo e qualidade.
3. **Controlar:** acompanhar recursos, custos, qualidade e orçamento; comparar planeado com realizado; analisar desvios e ajustar o agendamento/recursos.

Estrutura WBS apresentada:
- Nível 1: projeto.
- Nível 2: tarefas principais.
- Nível 3: subtarefas das tarefas principais.
- Nível 4: atividades ou conjuntos de atividades necessários para completar a tarefa.

Ferramentas de controlo referidas:
- Gráfico de Gantt: representação gráfica das atividades, durações e relações de precedência; ajuda a verificar planeamento, ordem, precedências e duração total.
- Redes de atividades: PERT (*Program Evaluation and Review Technique*) e CPM (*Critical Path Method*).

### 3.5 Estrutura indicada para o relatório de desenvolvimento/gestão

Os slides fornecem esta estrutura de referência:
1. **Introdução:** explicação do sistema e motivo da escolha do tema.
2. **Cronograma:** cronograma real (pode diferir do plano inicial) e análise das diferenças face ao plano inicial.
3. **Definição dos requisitos do projeto:** descrição dos requisitos.
4. **Elaboração da base de dados:** principais entidades e relações, diagrama e tecnologias.
5. **Elaboração da aplicação Web:** tecnologias, dificuldades e tempo.
6. **Elaboração da aplicação móvel:** tecnologias, dificuldades e tempo.
7. **Conclusões:** trabalho realizado, trabalho por fazer e respetiva justificação, dificuldades, trabalho futuro e recomendações para continuar o sistema.
8. **Referências.**

**Nota de interpretação:** os materiais fornecidos descrevem a metodologia, os momentos de avaliação e os artefactos esperados, mas não contêm uma especificação funcional detalhada do produto SaborGest nem critérios técnicos obrigatórios adicionais para a implementação. Não inferir novas funcionalidades ou tecnologias a partir destes slides.

## 4. Regras permanentes para decisões técnicas no SaborGest

1. Os requisitos explícitos de cada enunciado têm prioridade sobre sugestões de engenharia ou preferências do assistente.
2. Não adicionar funcionalidades, bibliotecas, frameworks, serviços, padrões ou mecanismos de segurança só por serem considerados “melhores” ou “mais profissionais”.
3. Distinguir sempre: (a) obrigatório e avaliado; (b) tecnologia/conteúdo ensinado; (c) exemplo de aula; (d) opcional; (e) melhoria proposta não pedida.
4. Antes de recomendar uma tecnologia, confirmar que é permitida pela arquitetura e que foi ensinada ou autorizada pelo docente.
5. Não remover funcionalidades existentes sem confirmar que não são necessárias ao enunciado, ao projeto aprovado ou à integração entre disciplinas.
6. Quando os materiais forem ambíguos ou contraditórios, registar a dúvida e pedir confirmação ao docente; não inventar uma interpretação.
7. Antes de declarar um requisito cumprido, verificar o código e, quando aplicável, executar testes reais. Não confundir implementação com validação.
8. Usar este documento como referência persistente nas futuras sessões de trabalho do SaborGest e atualizá-lo apenas quando forem fornecidos novos materiais oficiais ou esclarecimentos do docente.

## 5. Estado das fontes

- [x] Materiais Moodle e referências fornecidos para PM.
- [x] Materiais Moodle, slides e páginas de avaliação fornecidos para PAW.
- [x] Slides de PDS, gestão de projetos, roteiro de avaliação e estrutura do relatório fornecidos.
- [ ] Auditoria requisito-a-requisito contra o código atual — por realizar com base nas fontes das três UCs.
