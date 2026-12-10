# Auditoria geral do SaborGest

**Data:** 23/11/2026  
**Repositório:** `16alves02/SaborGest`  
**Base analisada:** `main` - `b672518d5021a2ec043084d30c03d1bb32784366`  
**Branch desta revisão:** `audit/revisao-geral-2026-11`

## Âmbito e método

Foi analisada a árvore do repositório (162 entradas), com leitura dos módulos centrais em PHP, endpoints REST, autenticação, quiosque, gestão de colaboradores, assiduidade, sessões Web, configuração IIS, aplicação Android, scripts utilitários, SQL e documentação.

A revisão inclui análise estática do código e comparação de branches. Não substitui a execução integral do projeto no XAMPP, num dispositivo Android ou no alojamento IIS da UA.

## Correções efetuadas nesta branch

1. **Diretivas PHP de erros:** substituídos nomes traduzidos que o PHP não reconhece por `display_errors` e `log_errors`. A configuração anterior não estava a aplicar a intenção de ocultar os erros em produção e os registar no servidor.
2. **Validação de números inteiros:** corrigidas as opções de `FILTER_VALIDATE_INT` para `min_range` e `max_range`. Os nomes anteriores eram ignorados pelo PHP e não garantiam os limites pretendidos.
3. **Validação de datas:** corrigidas as chaves devolvidas por `DateTimeImmutable::getLastErrors()` para `warning_count` e `error_count`. As chaves anteriores não correspondiam à API nativa do PHP.
4. **Utilitários apenas CLI:** acrescentada proteção contra execução por HTTP aos geradores VAPID, à verificação do ambiente e aos scripts de testes. Os restantes utilitários já tinham essa proteção.
5. **Mensagem da API de colaboradores:** corrigida a mensagem de ação inválida para apresentar as ações disponíveis em PT-PT: criar, atualizar, desativar e reativar.
6. **Documentação de testes:** corrigido o estado textual da picagem para `fechada`, clarificado que o teste T44 valida a tarefa Gradle de URL e não uma compilação Android, e registada a ausência de limitação por IP como pendência R26.
7. **Documentação de defesa:** atualizadas as tarefas ainda por concluir e registada a limitação por IP como melhoria pendente.
8. **Versões PHP:** distinguidos os requisitos do ambiente local (PHP 8.2 ou superior) e do ambiente previsto da UA (PHP 8.3.3).

## Funcionalidades e controlos confirmados por leitura do código

- A saída do quiosque calcula a duração e o atraso em relação ao fim do turno. Os limites de 18 horas e de duas horas após o fim do turno colocam a picagem em `precisa_revisao`, com nota e auditoria.
- Uma picagem tardia com saída registada deixa de bloquear a próxima entrada. A aprovação da gerência não permite validar uma duração superior a 18 horas; nesse caso, é necessária correção.
- O início de sessão usa um hash fictício para contas inexistentes e uma resposta genérica. O contador de falhas por conta é atualizado na base de dados.
- A sessão Web tem expiração após 30 minutos de inatividade, regeneração do identificador no início de sessão, token CSRF e validação do estado da conta e do estabelecimento.
- O painel define CSP, proteção contra enquadramento, política de referência, política de permissões e cabeçalhos para impedir a colocação em cache.
- A biblioteca ZXing está guardada localmente em `painel/recursos/`; o painel já não depende de carregar a biblioteca a partir de unpkg.
- As subscrições Web Push validam o esquema HTTPS e limitam os anfitriões aos fornecedores previstos no código. A utilização com browsers reais continua por testar.
- As operações de troca de turnos consultadas incluem o estabelecimento nas condições dos `UPDATE`.
- A configuração IIS em `web.config` desativa a listagem de diretórios e bloqueia diretórios e extensões privadas.
- O Android inclui `FLAG_SECURE` nos ecrãs que tratam PIN e palavra-passe, configuração de rede separada para Debug e Release e tratamento distinto de erros temporários e credenciais irrecuperáveis no Keystore.
- A gestão de colaboradores inclui reativação e edição da data de admissão e das horas contratadas.

Os resultados R01-R25 que já constam de `documentacao/testes.md` são registos de execuções anteriores. Não foram repetidos nesta revisão.

## Lacunas que permanecem

### Segurança e autenticação

- **Limitação por endereço IP:** não existe um limite independente por IP no início de sessão Web/API. O bloqueio atual é feito por conta; alguém que conheça o identificador de uma conta pode provocar bloqueios repetidos. Registado como R26 - pendente.
- O bloqueio por conta não substitui uma estratégia de limitação por IP. Esta deve ser implementada com armazenamento partilhado e testes de concorrência, não com um contador apenas em memória.

### Android

- A compilação Debug e Release não foi executada nesta revisão. O registo R20 continua como não executado.
- `isMinifyEnabled` continua a `false` na Release. A ativação de R8/ProGuard deve ser acompanhada por compilação e testes reais; não foi alterada sem essa validação.
- Os testes num dispositivo físico para `FLAG_SECURE`, Keystore, rede e funcionamento da câmara continuam pendentes.

### Alojamento e notificações

- O comportamento real dos cookies `Secure`, HSTS e proxy só pode ser confirmado no IIS/UA com HTTPS. R22 permanece pendente.
- As notificações Web Push ainda não foram validadas com subscrições reais de browsers. R23 permanece pendente.
- A publicação e os testes de integração na infraestrutura IIS/UA continuam por executar.

### CI e testes

- A árvore atual da `main` não contém `.github/workflows`; não existe workflow de CI versionado nesta versão.
- Não foram executados workflows GitHub Actions, respeitando o orçamento disponível de 0 $.
- Os cenários manuais de `documentacao/testes.md` continuam pendentes até existir evidência de execução no ambiente correspondente.
- A validação local desta branch ainda não foi executada. Ficam por correr `php -l`, os scripts de teste do projeto, a importação SQL e as compilações Android. Por esse motivo, não se considera esta branch validada integralmente nem pronta para integração.

### Apache/XAMPP

- O repositório não contém `.htaccess`. A proteção de diretórios está configurada em `web.config`, destinada ao IIS da UA.
- O Apache ignora `web.config`. Se a aplicação for exposta num servidor Apache, será necessário configurar regras equivalentes de bloqueio. O XAMPP deve permanecer num ambiente local de desenvolvimento.

### Normalização e formatação

- A interface e a documentação estão maioritariamente em PT-PT, e os nomes de domínio e tabelas são, em grande parte, portugueses.
- Ainda existem identificadores internos em inglês e nomenclatura mista, por exemplo, constantes e classes de domínio. Não foram renomeados em massa porque isso pode afetar referências, testes e contratos da API.
- A formatação melhorou em vários ficheiros, mas ainda não é totalmente uniforme em todo o repositório. Uma reformatação global deve ser feita em alterações isoladas e seguida de testes de regressão.
- Os nomes oficiais das APIs nativas do PHP, opções de configuração e contratos técnicos devem permanecer exatamente como a plataforma os define. Traduzir esses nomes causa erros funcionais.

## Estado das branches e Pull Requests

- A branch `review/revisao-integral-pt-pt` está 24 commits atrás da `main`.
- A branch `fix/seguranca-integridade-assiduidade` está 35 commits atrás.
- A branch `demo/prototipo-academico-parcial` está 42 commits atrás. Deve ser mantida para preservar o protótipo académico.
- A branch `revisao/portugues-europeu` está 8 commits atrás.
- A branch `style/reformatacao-integral-ptpt` diverge da `main`: tem 16 commits próprios e está 52 commits atrás. Não deve ser integrada sem uma revisão individual das diferenças.
- A branch `mobile/primeira-entrega-2026-12` está 37 commits à frente da `main`, sem commits atrás; contém as alterações da primeira entrega Mobile, ainda sem compilação ou testes em dispositivo.
- A branch `docs/relatorio-final-saborGest` está 7 commits à frente da `main` e contém o relatório em Markdown, ainda sem PDF final.
- A PR #15 continua aberta, mas está divergente da `main` (17 commits exclusivos da PR e 43 commits posteriores da `main` em relação ao ponto comum). Não deve ser integrada sem atualização ou recriação a partir da `main`.

Não foram eliminadas branches nem fechadas Pull Requests nesta revisão.

## Estado desta revisão

- As correções acima foram submetidas na branch `audit/revisao-geral-2026-11`.
- A `main` não foi alterada.
- Não foi feito merge nem deploy.
- Não foram executados workflows pagos.
- A branch de auditoria continua a precisar de validação local antes de poder ser integrada.

## Auditoria académica complementar

Foi acrescentada uma revisão específica da primeira entrega de Programação Mobile, com os critérios oficiais recebidos para 10/12/2026 e a comparação com o Android existente:

- [Auditoria da primeira entrega de Mobile e separação das entregas PAW/PM](auditoria-mobile-primeira-entrega-2026-11.md)

A revisão compara os requisitos de Mobile com a `main` e acompanha a branch `mobile/primeira-entrega-2026-12`. Esta branch já contém RecyclerView, detalhe, menu, sessão cifrada, logótipo e recursos PT/EN, mas ainda não foi compilada nem testada num dispositivo ou emulador. A revisão também regista os problemas de documentação da versão `main` e as correções existentes nesta branch de auditoria, ainda não integradas na `main`.

A branch `mobile/primeira-entrega-2026-12` está 37 commits à frente da `main`, sem commits atrás, e continua sem validação Android. A branch `docs/relatorio-final-saborGest` está 7 commits à frente e contém uma versão Markdown extensa do relatório, ainda sem PDF final. A branch `audit/revisao-geral-2026-11` está à frente da `main`, sem commits atrás, sem commits atrás. Continua sem validação local integral, merge ou publicação.
