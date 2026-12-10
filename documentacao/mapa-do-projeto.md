# Mapa do projeto

Guia para saber o que é cada pasta e ficheiro do SaborGest e para que serve. O projeto tem três partes que falam entre si: o **painel Web da gerência**, a **API** e o **quiosque Android**, todos ligados à mesma base de dados.

```
Quiosque Android ──► API (api/v1) ──► comum/ (regras) ──► Base de dados MySQL/MariaDB
Painel Web (painel/) ──────────────────► comum/ (regras) ──►
```

O painel Web não passa pela API: usa diretamente as funções de `comum/`. A API serve o quiosque Android e, opcionalmente, ferramentas como o Bruno.

## Pastas principais

| Pasta / ficheiro | Para que serve |
|---|---|
| `painel/` | Páginas do painel da gerência (início de sessão, colaboradores, turnos, picagens, horas, trocas, stock, dispositivos e ajuda). Cada `.php` é uma página. |
| `painel/recursos/` | Logótipo (`saborgest-logo.svg`, `saborgest-marca.svg`), CSS (`estilos.css` + Bootstrap) e scripts JavaScript do painel. |
| `api/v1/autenticacao/` | Início de sessão da gerência na API (devolve um JWT). |
| `api/v1/gerencia/` | Operações da gerência (colaboradores, turnos, picagens, horas, trocas, stock). Exigem JWT de gerência. |
| `api/v1/quiosque/` | Operações do quiosque: autenticação do colaborador, estado, entrada/saída, conclusão de pausas antigas, horário, trocas e notificações próprias. Exigem a chave do dispositivo. |
| `comum/` | Código partilhado por Web e API (ver tabela abaixo). |
| `android/` | Aplicação Android do quiosque (Kotlin). |
| `utilitarios/` | Utilitários de linha de comandos: criar a conta de gerência, gerar chaves de compatibilidade do quiosque, verificar o ambiente, dados de demonstração e testes. |
| `bruno/` | Coleção de pedidos de exemplo à API (ferramenta Bruno), útil para demonstrar sem Android. |
| `documentacao/` | Documentação (requisitos, arquitetura, regras, testes, instalação). |
| `web.config` | Configuração do IIS (alojamento da UA): bloqueia ficheiros sensíveis e define páginas de erro. |
| `403.php`, `404.php` | Páginas de erro usadas pelo `web.config`. |
| `configuracao.exemplo.php` | Modelo de configuração. Copia para `configuracao.php` (que nunca vai para o Git). |

## `comum/`

| Ficheiro | Conteúdo |
|---|---|
| `base_dados.php` | Ligação à base de dados e leitura/validação da configuração. |
| `auxiliares.php` | Funções auxiliares (respostas JSON, validações, registo de auditoria). |
| `seguranca.php` | JWT, validação das chaves e do estado dos dispositivos do quiosque, tentativas falhadas de PIN/palavra-passe. |
| `dominio.php` | Regras de assiduidade (limites de 18 h e 2 h, revisão), reativação de colaboradores. |
| `regras-horario.php` | Regras de turnos (sobreposições, descanso, avisos laborais). |
| `stock.php` | Cálculo dos movimentos de stock. |
| `notificacoes-push.php` | Notificações Web Push. |
| `notificacoes-colaborador.php` | Criação de avisos internos de turnos e formatação dos intervalos para os colaboradores. |
| `painel.php` | Sessão, CSRF, cabeçalhos de segurança e estrutura das páginas do painel. |

## Fluxo típico (para explicar na defesa)

1. A gerência entra em `painel/iniciar-sessao.php`; a palavra-passe é verificada com `password_verify` e a sessão guarda o utilizador.
2. Cria colaboradores e turnos nas páginas `colaboradores.php` e `turnos.php`.
3. No quiosque, o colaborador introduz o código de colaborador e o PIN; a API valida a chave do dispositivo, o código e o PIN e devolve um JWT curto. A lista de colaboradores continua disponível como ajuda para preencher o código.
4. O colaborador regista entrada/saída (`quiosque/picar.php`). Se a saída for muito tardia ou o registo exceder 18 h, fica "por rever".
5. A gerência vê as picagens em `painel/assiduidade.php`, corrige ou aprova; tudo fica na tabela de auditoria.

A gestão de tablets está disponível em `painel/dispositivos.php`. A tabela `quiosque_dispositivos` guarda apenas hashes SHA-256, permite revogar um aparelho e invalida as sessões de colaboradores desse tablet nos pedidos seguintes. Instalações existentes necessitam da migração `base_dados/migracao_quiosque_dispositivos.sql`. Os hashes antigos em `configuracao.php` continuam temporariamente aceites para facilitar a migração; depois de registar cada chave no painel, podem ser removidos da lista legada.

A caixa de avisos de horário usa `comum/notificacoes-colaborador.php`, `api/v1/quiosque/notificacoes.php` e a tabela `notificacoes_colaboradores`. O painel `painel/turnos.php` apresenta os últimos avisos e o estado de leitura. No Android, a caixa interna e o canal local `Avisos de turno` sincronizam enquanto existe sessão válida; não há ainda FCM nem entrega com a aplicação fechada.

## Funcionalidades adicionais e prioridade por confirmar

Existe uma divergência entre documentos do projeto sobre a gestão de stock. A especificação de requisitos e os casos de uso classificam as operações básicas de stock como parte do MVP, alegando orientação dos docentes. Este mapa classificava o módulo como opcional. Os materiais oficiais PM, PAW e PDS fornecidos para a auditoria não resolvem a divergência. Até localizar o product request aprovado ou obter confirmação do docente, não apresentar stock como requisito obrigatório nem como funcionalidade dispensável.

As funcionalidades abaixo estão implementadas, mas não fazem parte do percurso principal de assiduidade: gestão de stock (`painel/stock.php`, `api/v1/gerencia/produtos-stock.php` e `api/v1/gerencia/movimentos-stock.php`, `comum/stock.php`, `AtividadeStock.kt`), incluindo idempotência dos movimentos Android com chave persistida cifrada e migração incremental `base_dados/migracao_idempotencia_movimentos_stock.sql`; leitura de códigos de barras no Android (ZXing Android) e consulta de produtos por colaboradores através de `AtividadeConsultaStock.kt` e `api/v1/quiosque/produto-stock.php` (sem permissões de alteração). Incluem-se também a consulta, criação e adesão voluntária Android a pedidos de troca de turno (`quiosque/trocas.php`, com turnos de terceiros apenas quando o titular ativa a disponibilidade, sem nomes de terceiros) e notificações Web Push (`comum/notificacoes-push.php`, `painel/subscricao-push.php`, `painel/service-worker.js`). No Android, a caixa interna e as notificações locais de turno sincronizam quando existe sessão válida; não há entrega remota FCM com a aplicação fechada. A preferência de partilha de turnos usa `colaboradores.aceita_trocas_turno`, desativada por omissão; instalações existentes necessitam da migração `base_dados/migracao_preferencia_trocas_turno.sql`.

## Picagens

A tabela `picagens` distingue o tipo `normal` de `manual`. Uma picagem manual é criada pela gerência quando regista uma presença em falta. A origem (`quiosque` ou `gerente`) continua a indicar quem registou cada entrada/saída. `correcoes_picagem` conserva apenas registos históricos de versões anteriores. A candidata já não permite editar arbitrariamente horas nem cria novos registos nessa tabela; novas operações controladas ficam em `registos_auditoria`.
