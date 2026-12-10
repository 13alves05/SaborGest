# SaborGest - Especificação preliminar de requisitos

**Versão:** 0.2 · **Data:** 20/10/2026  
**Estado:** rascunho técnico para revisão na UC de Engenharia de Software. Deve ser adaptado ao modelo formal pedido pelo docente.

## 1. Objetivo

O SaborGest é um protótipo académico para apoiar a organização de horários, folgas e registos de assiduidade, complementado por gestão básica de stock, em pequenas padarias, pastelarias e estabelecimentos com restauração/take-away. O cenário de demonstração considerado é um estabelecimento com funções de balcão, cozinha e fabrico, como a Momentos Saborosos, em Coimbra. A utilização real depende da aceitação da gerência, de testes e da validação legal.

## 2. Utilizadores e interessados

- **Gerente/responsável:** cria colaboradores, planeia turnos e folgas, consulta picagens, trata correções e acompanha horas.
- **Colaborador:** regista a entrada/saída no quiosque e, se tiver autorização, consulta o seu horário.
- **Docente/avaliador:** avalia a análise, desenho, implementação, testes e documentação académica.
- **Responsável pelo negócio:** avalia se o sistema corresponde ao fluxo de trabalho real e define regras organizacionais/contratuais.

## 3. Âmbito e exclusões

### Incluído no MVP

- Painel Web PHP para a gerência.
- Base de dados MySQL/MariaDB.
- API REST PHP/JSON com autenticação JWT para os fluxos testados via cliente API e para o quiosque.
- Quiosque Android Kotlin/XML com autenticação do colaborador por PIN e operações de assiduidade.
- Registo de colaboradores, planeamento de turnos, folgas, pausas planeadas, compatibilidade com pausas reais legadas, consulta de horário, gestão auditável de picagens pendentes, relatório de horas, exportação CSV e pedidos de troca de turnos.
- Gestão básica de stock no Web e Android: produtos e códigos de barras, stock atual/mínimo, entradas, saídas, desperdício, ajustes, histórico e alertas de stock baixo, através da mesma API e base de dados.
- Modelos de turno: `M`, `M2`, `T`, `P` e `CUSTOM`; folga `F`; etiqueta de época, por exemplo, `Natal 2026`.
- Avisos preliminares para algumas situações laborais.

### Fora do MVP

- POS completo, compras e fornecedores, vendas/faturação, contabilidade, processamento salarial, receitas, consumo automático de ingredientes pela produção e gestão detalhada da produção.
- A versão atual desta especificação classifica a gestão básica de stock como parte do MVP e regista que essa decisão resultou de orientação dos docentes. A confirmação documental dessa orientação ainda não está associada a este ficheiro. O mapa do projeto classificava o módulo como opcional. Os materiais oficiais PM, PAW e PDS fornecidos para a auditoria não resolvem a divergência. Confirmar no product request aprovado ou junto do docente antes de fixar a prioridade. As exclusões acima referem-se aos módulos mais amplos, não ao catálogo e movimentos descritos nos RF-21 a RF-25.
- Integração automática com software de salários ou relógios físicos.
- Geração automática de escalas para toda a equipa ou aplicação de um modelo sazonal em massa.
- Certificação de conformidade com a legislação laboral.

## 4. Requisitos funcionais

Prioridade: **Must** = essencial para o MVP; **Should** = importante; **Could** = melhoria se houver tempo.

| ID | Prioridade | Requisito funcional | Estado nesta versão |
|---|---|---|---|
| RF-01 | Must | O sistema deve permitir autenticação da gerência no painel Web. | Implementado; teste integrado pendente |
| RF-02 | Must | O sistema deve permitir criar, consultar, editar e desativar colaboradores. | Implementado; teste integrado pendente |
| RF-03 | Must | O sistema deve guardar hashes de PINs/passwords e nunca devolvê-los nas respostas de consulta. | Implementado no código; teste de segurança pendente |
| RF-04 | Must | A gerência deve poder atribuir turnos a um colaborador numa data e indicar horas de início e fim. | Implementado; teste integrado pendente |
| RF-05 | Must | O sistema deve sugerir M (07:00–14:00 em dias úteis/sábado; 08:00–14:00 ao domingo), M2 (09:00–15:00) e T (14:00–20:00). | Predefinições implementadas na interface e regras comuns; teste visual pendente |
| RF-06 | Must | A gerência deve poder criar turnos P de fabrico e turnos CUSTOM com horas definidas manualmente. | Implementado; teste integrado pendente |
| RF-07 | Must | A gerência deve poder registar F como dia de folga por colaborador/data. | Implementado com tabela própria; teste integrado pendente |
| RF-08 | Must | O sistema deve impedir sobreposição de turnos do mesmo colaborador e conflitos entre turno e folga registada. | Implementado no código; teste de integração pendente |
| RF-09 | Must | Cada turno deve poder ter pausa planeada e notas. | Implementado; teste integrado pendente |
| RF-10 | Should | A gerência deve poder etiquetar turnos por época ou motivo, por exemplo Natal 2026, e indicar horários especiais. | Implementado por turno; não existe planeamento sazonal em massa |
| RF-11 | Must | O colaborador deve ser selecionável no quiosque e autenticar-se com PIN. | Implementado; teste Android/API pendente |
| RF-12 | Must | O quiosque deve permitir registar entrada e saída associadas a um turno elegível. | Implementado no código; teste Android/API pendente |
| RF-13 | Should | O quiosque deve recusar o início de novas pausas e permitir concluir apenas pausas reais legadas que já estejam abertas; as pausas planeadas no turno mantêm-se. | Implementado por R64; teste de regressão pendente (T102) |
| RF-14 | Should | O colaborador autorizado deve consultar o seu próprio horário mensal, incluindo folgas. | Implementado no código; teste Android/API pendente |
| RF-15 | Must | A gerência deve consultar presenças, registar uma saída em falta uma única vez e aprovar picagens pendentes com motivo e auditoria, sem editar arbitrariamente horas já registadas. | Implementado por R67; teste integrado pendente (T105) |
| RF-16 | Must | A gerência deve consultar horas confirmadas e exportar relatório CSV. | Implementado; teste integrado pendente |
| RF-17 | Should | O colaborador deve poder solicitar troca e a gerência aprovar/rejeitar. | Implementado; teste integrado pendente |
| RF-18 | Must | As operações importantes devem gerar registo de auditoria. | Implementado em operações principais; auditoria completa a rever |
| RF-19 | Should | O sistema deve sinalizar algumas situações de risco laboral antes de confirmar um horário. | Implementado como verificação preliminar; cobertura limitada |
| RF-20 | Could | O sistema deve gerar um mapa formal de horário com todos os elementos exigidos legalmente. | Não implementado |
| RF-21 | Must | A gerência deve criar, consultar, pesquisar e desativar produtos de stock, com unidade, código de barras, stock inicial e mínimo. | Código presente; teste integrado manual pendente (T33, T38) |
| RF-22 | Must | O sistema deve registar entradas, saídas, desperdício e ajustes, manter histórico e impedir stock negativo. | Regras utilitárias testadas; integração Web/Android pendente (T34–T37) |
| RF-23 | Should | A gerência deve pesquisar produtos manualmente ou por código de barras no Web/Android; o colaborador autenticado pode consultar produtos ativos do seu estabelecimento por código de barras no Android. | Código presente; testes de pesquisa e dispositivo pendentes (T39, T106, T114) |
| RF-24 | Must | Web e Android devem partilhar a mesma API/base de dados e apresentar quantidades coerentes após os movimentos. | Código presente; teste integrado pendente (T34, T39, T42) |
| RF-25 | Could | O painel deve sinalizar stock abaixo do mínimo; as notificações push são opcionais e dependem de HTTPS/VAPID/permissões. | Alerta no painel previsto; push requer configuração e teste manual (T40) |

## 5. Requisitos não funcionais

| ID | Categoria | Requisito |
|---|---|---|
| RNF-01 | Segurança | Consultas à base de dados devem usar PDO e prepared statements. |
| RNF-02 | Segurança | Passwords e PINs devem ser armazenados através de hash seguro; os segredos JWT não podem ser incluídos no repositório ou APK. |
| RNF-03 | Autorização | Um colaborador só pode consultar os próprios dados autorizados; a gerência só pode atuar nos estabelecimentos a que tem acesso. |
| RNF-04 | Integridade | O sistema deve rejeitar sobreposição de turnos e alterações a turnos que já tenham picagens associadas, salvo fluxo de correção explicitamente permitido. |
| RNF-05 | Auditoria | Correções administrativas e alterações relevantes devem registar autor, data/hora e motivo quando aplicável. |
| RNF-06 | Interoperabilidade | O backend deve comunicar por JSON e usar apenas HTTP GET/POST, de acordo com a restrição do alojamento académico. |
| RNF-07 | Usabilidade | Os códigos de turno devem ser apresentados com a respetiva designação e horas, sem obrigar o utilizador a decorar o significado. |
| RNF-08 | Compatibilidade | O backend deve funcionar em PHP 8.3+ com MySQL/MariaDB; o quiosque Android tem min SDK 27. |
| RNF-09 | Fuso horário | Os horários devem ser apresentados em `Europe/Lisbon` e os `DATETIME` operacionais guardados em UTC. |
| RNF-10 | Privacidade | A versão de demonstração deve usar dados fictícios. Dados reais só depois de definir finalidade, acessos, conservação e medidas adequadas de proteção de dados. |
| RNF-11 | Manutenção | A configuração privada deve estar separada do código, usando `configuracao.exemplo.php` como modelo. |
| RNF-12 | Fiabilidade | O quiosque só deve indicar sucesso depois da API confirmar a operação. Falhas de rede não podem ser apresentadas como picagens efetuadas. |

## 6. Pressupostos e dependências

- As definições de M/M2/T/P/F foram fornecidas para construir um protótipo, mas têm de ser confirmadas pela gerência.
- O significado de turno, pausa, descanso semanal, trabalho noturno e trabalho suplementar depende também do contrato e do IRCT/CCT aplicável.
- As contas de demonstração e os colaboradores devem ser fictícios.
- O servidor académico disponibilizado utiliza IIS 10/PHP 8.3.3 e indica suporte apenas para GET/POST; a publicação real continua pendente.
- A aplicação Android ainda precisa de Gradle Sync e compilação no Android Studio.

## 7. Critérios gerais de aceitação

1. Os testes T01–T24 cobrem os fluxos gerais de autenticação, colaboradores, picagens, horas, correções e trocas; T25–T32 cobrem os códigos de turno, folgas, pausas e avisos preliminares.
2. Cada teste deve ser executado na versão instalada e preenchido com o resultado real em `testes.md`; não assumir aprovação com base apenas na validação sintática.
3. O utilizador deve conseguir explicar o fluxo Web → API/BD e Android → API/BD, incluindo a consistência dos movimentos de stock.
4. Os cenários de stock T33–T42 devem ser executados e registados antes de serem considerados validados.
5. Não existe conformidade laboral certificada nesta versão. A gerência/docente deve rever os avisos e o enquadramento contratual antes de qualquer utilização real.
