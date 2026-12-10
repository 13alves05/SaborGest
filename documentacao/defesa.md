# Preparação para a defesa

## Demonstração

A sequência deve ser ajustada ao tempo disponível e à versão que estiver instalada no dia.

1. Iniciar sessão no painel Web com uma conta de demonstração.
2. Abrir a área de colaboradores e mostrar a consulta, pesquisa e criação de um colaborador fictício.
3. Abrir os horários e mostrar a criação de um turno e o registo de uma folga.
4. Mostrar uma validação de sobreposição ou um aviso de revisão de horário, se o cenário estiver preparado.
5. Abrir as picagens e explicar a diferença entre horário previsto e presença real.
6. Demonstrar uma entrada e saída no quiosque Android, se o dispositivo e a API estiverem disponíveis. Confirmar o resultado no painel Web.
7. Mostrar uma picagem manual em falta, completar uma saída inexistente e aprovar a revisão, confirmando que as horas existentes não são editadas e que a decisão fica na auditoria.
8. Consultar o relatório de horas e explicar porque só os registos fechados entram nas horas confirmadas.
9. Mostrar uma troca de turno e a validação feita antes da aprovação.
10. Na versão final, demonstrar primeiro a consulta de um produto por código de barras com uma sessão de colaborador, confirmando que não permite alterar stock; depois iniciar sessão de gerência, registar um movimento e confirmar a quantidade atualizada no Web e no Android.

Se o Android ou o servidor não estiverem disponíveis, não simular uma operação como se tivesse sido executada. Nesse caso, explicar o fluxo com o código, a API e os resultados documentados.

## Perguntas prováveis

| Pergunta | Resposta |
|---|---|
| Porque é que a API usa GET e POST? | O alojamento académico indicado para o projeto limita os métodos disponíveis. As ações de alteração são identificadas no corpo do pedido ou na operação do endpoint. |
| Como evitas SQL injection? | As consultas usam PDO com prepared statements. Os valores enviados pelo utilizador são passados como parâmetros e não concatenados diretamente na query. |
| Como guardas as palavras-passe e os PINs? | São guardados hashes. A validação é feita com `password_verify`; os valores originais não ficam guardados na base de dados. |
| Como funciona o JWT? | O token tem cabeçalho, payload e assinatura. A aplicação usa HS256 com HMAC-SHA256 e valida a assinatura, a validade, o emissor e a audiência. |
| Como proteges os formulários Web? | Os formulários POST incluem um token CSRF, que é validado no servidor antes de executar a operação. |
| Como é autenticado o quiosque? | Cada tablet tem uma chave própria, registada em `quiosque_dispositivos`; o servidor guarda apenas o hash SHA-256 e verifica o estado em cada pedido. O colaborador também introduz o código e o PIN. A gerência pode revogar um tablet e invalidar as sessões já emitidas. |
| O colaborador pode alterar o stock? | Não. A sessão de colaborador permite apenas consultar produtos pelo código de barras no estabelecimento associado ao JWT. Criar produtos e registar movimentos continuam reservados à gerência. |
| Porque é que as datas são guardadas em UTC? | Evita ambiguidades quando muda o horário de verão. A aplicação converte as datas para `Europe/Lisbon` ao apresentá-las. |
| Porque usaste transações? | Em operações que alteram várias tabelas, a transação permite confirmar todas as alterações em conjunto ou anulá-las em caso de erro. |
| O sistema garante que os horários cumprem a lei? | Não. Existem avisos preliminares para algumas regras, mas a legalidade depende também do contrato e do IRCT/CCT aplicável. A aplicação não substitui essa validação. |
| O que falta validar? | Ainda existem testes manuais, testes Android em dispositivo, validação de HTTPS/IIS e notificações push reais por executar. A lista completa está em `documentacao/testes.md`. |

## Ficheiros que devo saber explicar

- `painel/`: páginas Web da gerência.
- `api/v1/`: endpoints de autenticação, gerência e quiosque.
- `comum/base_dados.php`: configuração e ligação PDO.
- `comum/seguranca.php`: sessões da API, JWT e autenticação do quiosque.
- `comum/dominio.php`: regras relacionadas com assiduidade.
- `comum/regras-horario.php`: validações de turnos e avisos laborais.
- `comum/stock.php`: cálculo dos movimentos de stock.
- `base_dados/instalacao_completa.sql`: esquema completo da base de dados.
- `android/`: aplicação Kotlin, Activities, cliente Retrofit e modelos JSON.
- `web.config`: configuração do IIS.

## Limitações que devo apresentar com clareza

- A versão candidata inclui uma lista de colaboradores com `RecyclerView`, ecrã de detalhe, menu Android e recursos de idioma PT/EN.
- A sessão do colaborador no quiosque é guardada cifrada com AES-GCM e uma chave protegida pelo Android Keystore. A validade local é limitada pelo prazo do token e o servidor volta a validar a sessão nos pedidos seguintes.
- A sessão de gerência na gestão de stock também é guardada cifrada com AES-GCM e Android Keystore, com validade limitada pelo prazo do JWT; é limpa perante HTTP 401, mas preservada perante HTTP 403, que pode indicar falta de autorização sem expiração do token. Na consulta de stock do colaborador, HTTP 401/403 termina a atividade e o ecrã principal limpa a sessão do quiosque. Ambos os fluxos precisam de validação num dispositivo.
- As alterações Android estão na PR #20 e ainda precisam de Gradle Sync, compilação Debug/Release, testes de navegação e validação num dispositivo.
- A publicação no IIS e a migração da base de dados existente só devem ser consideradas concluídas depois de testes no ambiente real.
- O bloqueio por conta e a limitação independente por endereço IP estão implementados na candidata. A política atual é de 20 autenticações rejeitadas por janela de 15 minutos e bloqueio por 15 minutos; os logins válidos não incrementam o contador; o endereço IP é guardado apenas como HMAC-SHA-256 e `X-Forwarded-For` só é aceite atrás de proxies explicitamente confiáveis. Os testes de integração, concorrência, migração e expiração continuam pendentes (T68-T69).
- A conformidade laboral é preliminar e não constitui certificação.

Não declarar como executado um teste que não tenha sido feito na versão e no ambiente apresentados.

| Como recebe avisos de horário? | A API guarda avisos individuais de turnos e trocas em `notificacoes_colaboradores`. O Android apresenta uma caixa de notificações e notificações locais no canal `Avisos de turno` quando sincroniza com uma sessão válida. A entrega push com a aplicação fechada continua dependente de FCM, ainda não configurado. |
