# Registo de funcionalidades adicionais e evidências

**Projeto:** SaborGest  
**Branch de referência:** `release/candidato-ua-2026-11`  
**Atualização:** 03/12/2026

## Objetivo

Manter uma lista clara das funcionalidades e tecnologias que não aparecem como requisitos explícitos nos materiais oficiais PM, PAW e PDS fornecidos para esta auditoria. O objetivo é evitar apresentá-las como exigências dos docentes, distinguir a implementação original do estudante das ferramentas usadas na revisão e identificar corretamente as referências externas.

## Regras de registo

1. Um requisito oficial tem de ter referência a um enunciado, Moodle, slide ou confirmação do docente.
2. Uma funcionalidade adicional não passa a requisito oficial por estar implementada.
3. Uma referência externa explica uma tecnologia, mas não prova o funcionamento do SaborGest.
4. A prova de funcionamento é uma gravação própria e um teste registado na versão identificada.
5. Não atribuir funcionalidades, decisões ou código a ferramentas de IA sem correspondência com o trabalho efetivamente realizado.
6. As alterações propostas durante a revisão devem ser avaliadas pelo estudante antes de serem integradas.
7. Não incluir credenciais, tokens, chaves, dados reais ou configurações privadas em vídeos e capturas.

## Registo inicial

| ID | Elemento | Consta nos materiais oficiais fornecidos? | Estado no projeto | Declaração e prova necessária |
|---|---|---|---|---|
| ADD-01 | JWT na API | Sim, como conteúdo PAW | Implementado no código, testes históricos e estáticos; integração atual por validar | Explicar como aplicação dos conteúdos PAW. Gravar login e acesso autorizado à API. |
| ADD-02 | Retrofit | Sim, como exemplo de aula PM | Declarado no Gradle | Explicar como biblioteca apresentada nos materiais PM. Compilar e demonstrar pedidos reais. |
| ADD-03 | Gson Converter | Não explicitamente | Declarado no Gradle | Dependência auxiliar. Manter apenas se for necessária à conversão JSON usada pelo Retrofit. Demonstrar parsing JSON. |
| ADD-04 | OkHttp | Não explicitamente | Declarado no Gradle | Dependência auxiliar. Justificar a utilização e demonstrar apenas se necessário. |
| ADD-05 | Kotlin Coroutines | Não explicitamente | Declarado no Gradle | Dependência auxiliar. Justificar a utilização e demonstrar apenas se necessário. |
| ADD-06 | ZXing e leitura de códigos de barras | Não explicitamente | Implementado no Android; teste integrado pendente | Funcionalidade adicional. Vídeo de apoio externo disponível; falta gravação própria da leitura e resposta da API. |
| ADD-07 | AES-GCM e Android Keystore | Não explicitamente | Implementado segundo a documentação; sem validação em dispositivo | Reforço adicional de proteção local, integrado pelo estudante. Falta teste e gravação próprios. |
| ADD-08 | Web Push e VAPID | Não explicitamente | Código existente; configuração e entrega real pendentes | Funcionalidade adicional. Falta teste HTTPS com subscrição real e gravação própria. |
| ADD-09 | Gestão e revogação de tablets | Não explicitamente | Implementado segundo a documentação; teste real pendente | Reforço adicional. Demonstrar registo, revogação e rejeição de pedido do dispositivo revogado. |
| ADD-10 | Limitação de tentativas por IP | Não explicitamente | Implementada estaticamente; integração e concorrência pendentes | Reforço adicional. Demonstrar bloqueio, expiração e ausência de falsos bloqueios. |
| ADD-11 | Notificações internas de turnos | Não explicitamente | Implementadas segundo a documentação; Android pendente | Funcionalidade adicional. Demonstrar sincronização e logout. Explicar que não existe FCM com a aplicação fechada. |
| ADD-12 | Idempotência dos movimentos de stock | Não explicitamente | R107 implementado estaticamente; migração não aplicada e testes integrados pendentes | Reforço adicional. Demonstrar primeira operação, repetição com a mesma chave e conflito com payload diferente. |
| ADD-13 | Gestão de stock | Não consta dos materiais oficiais das três UCs fornecidos nesta conversa | Incluída na especificação do projeto; prioridade contraditória entre documentos | Confirmar no product request aprovado ou junto do docente. A funcionalidade faz parte da implementação do estudante; a dúvida atual é apenas a sua prioridade no âmbito académico. |

## Referências de apoio

| ID | Tema | Recurso |
|---|---|---|
| REF-01 | Leitura de códigos de barras com ZXing | [Vídeo: Creating a Barcode Scanner in Android Studio](https://www.youtube.com/watch?v=17bZY6uclSE) |
| REF-02 | JWT em PHP | [Vídeo: Build a Secure REST API in PHP with JWT Authentication](https://www.youtube.com/watch?v=hrzzal77Ruk) |
| REF-03 | ZXing Android Embedded | [Repositório JourneyApps](https://github.com/journeyapps/zxing-android-embedded) e [tutorial Kotlin/Android Studio](https://scanbot.io/techblog/zxing-android-embedded-tutorial/) |
| REF-04 | Android Keystore e criptografia | [Documentação oficial Android](https://developer.android.com/privacy-and-security/cryptography) |
| REF-05 | Web Push em PHP | [Exemplo Minishlink](https://github.com/Minishlink/web-push-php-example) |

As referências externas são material de estudo. Não substituem testes ou vídeos da aplicação.

## Gravações próprias por produzir

- [ ] PM: login, manutenção de sessão, logout, lista JSON/RecyclerView, detalhe, menu, idioma e navegação.
- [ ] PAW: login, CRUD, pesquisa, sessões, permissões, relatório e exportação.
- [ ] API: autenticação JWT e pedidos autorizados/não autorizados.
- [ ] Android: leitura de código de barras e consulta do produto.
- [ ] Segurança Android: demonstrar o comportamento de sessão após fechar e reabrir a aplicação.
- [ ] Dispositivos: revogar um tablet e demonstrar a rejeição seguinte.
- [ ] Web Push: subscrição e entrega real, apenas se for mantido no âmbito da demonstração.
- [ ] Stock: criar produto, entrada, saída, desperdício, ajuste e coerência Web/Android.
- [ ] PDS: apresentação do protótipo e dos artefactos de gestão/testes.

## Nota sobre autoria e apoio na revisão

O SaborGest foi desenvolvido e implementado pelo estudante. Nesta fase posterior, o ChatGPT está a ser utilizado como apoio à revisão do código existente, identificação de problemas, análise de possíveis correções, simplificação da documentação e organização dos testes.

A utilização nesta fase não altera a autoria do projeto nem atribui à IA a criação das funcionalidades já implementadas. As sugestões de correção são avaliadas pelo estudante e só são integradas depois da sua decisão. O estudante mantém a responsabilidade pela implementação, pelos testes e pela explicação das decisões técnicas.

Esta nota descreve o apoio utilizado nesta fase de revisão. Deve ser ajustada caso o regulamento da unidade curricular exija um formato específico de declaração.
