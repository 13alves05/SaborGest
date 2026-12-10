# Plano de testes de aceitação

**Estados usados:** Aprovado, Reprovado, Pendente, Não executado, Não aplicável. Os resultados anteriores desta tabela mantêm-se como estavam; os resultados desta revisão estão registados na secção "Execuções da revisão integral".

**Não marcar um teste como aprovado antes de executar o percurso na versão instalada.** A validação sintática não substitui testes reais da base de dados, API e Android.

| ID | Cenário | Resultado esperado | Resultado real |
|---|---|---|---|
| T01 | Início de sessão gerente com credenciais corretas | Entra no painel; sessão é renovada | Pendente de execução |
| T02 | Início de sessão com palavra-passe errada | Mensagem genérica; após tentativas, bloqueio temporário | Pendente de execução |
| T03 | Criar/pesquisar/editar/desativar colaborador | Dados guardados; PIN não aparece em respostas nem tabelas apresentadas | Pendente de execução |
| T04 | Criar dois turnos sobrepostos para o mesmo colaborador | Segundo turno recusado | Pendente de execução |
| T05 | Criar turnos simultâneos para colaboradores diferentes | Permitido | Pendente de execução |
| T06 | Turno 22:00-06:00 | Duração e apresentação atravessando a meia-noite corretas | Pendente de execução |
| T07 | PIN errado | Acesso recusado; tentativa incrementada; bloqueio temporário após limite | Pendente de execução |
| T08 | Entrada e saída pelo Android | Ambos persistem na base de dados e aparecem no painel Web | Pendente de execução |
| T09 | Duplo toque/repetição de entrada | Uma entrada no máximo; pedido repetido é rejeitado | Pendente de execução |
| T10 | Saída sem entrada em aberto | Operação recusada sem criar registo falso | Pendente de execução |
| T11 | Tentar alterar uma saída já registada | API rejeita a ação obsoleta `corrigir`; horas e histórico legado permanecem inalterados | Pendente de execução |
| T12 | Pedido de troca aprovado | Dois turnos são trocados atomicamente e sem sobreposição | Pendente de execução |
| T13 | Pedido de troca após picagem | Aprovação bloqueada | Pendente de execução |
| T14 | Colaborador consulta horário próprio | Só recebe os seus próprios turnos; permissão respeitada | Pendente de execução |
| T15 | Colaborador tenta consultar outro ID | A API não aceita o ID arbitrário para dados pessoais | Pendente de execução |
| T16 | Perda de rede durante picagem | Android diz que não houve confirmação; não apresenta sucesso inventado | Pendente de execução |
| T17 | Relatório de horas | Só registos fechados contam como horas confirmadas; pausas reais concluídas, incluindo histórico legado, são descontadas quando `controla_pausas` está ativo; caso contrário usa-se a pausa não remunerada prevista no turno | Pendente de execução |
| T18 | Exportação CSV | Horas e pendências correspondem à consulta; sem PIN/hash/token | Pendente de execução |
| T19 | Token expirado ou malformado | API devolve 401, sem acesso aos dados | Pendente de execução |
| T20 | BD indisponível ou segredo JWT ausente | Resposta segura e mensagem genérica; sem detalhes SQL | Pendente de execução |
| T21 | Turno antigo sem entrada | Gerência cria picagem manual com motivo; o registo e a auditoria ficam guardados | Pendente de execução |
| T22 | Quiosque com vários estabelecimentos | A lista de colaboradores e o início de sessão PIN ficam limitados ao estabelecimento configurado | Pendente de execução |
| T23 | Pesquisa de colaboradores pela Web | Pesquisa por nome/código/email funciona com PDO em prepared statements nativos | Pendente de execução |
| T24 | Período sem turnos e turno sem picagens | O relatório não conta turnos fora do período; turnos dentro do período sem picagem aparecem como pendências | Pendente de execução |
| T25 | Criar um turno M numa segunda-feira | Preenche 07:00-14:00; pede pausa/revisão conforme as regras gerais | Pendente de execução |
| T26 | Criar turno M ao domingo | Preenche 08:00-14:00 sem alterar o código M | Pendente de execução |
| T27 | Criar M2, T e P | M2 sugere 09:00-15:00, T sugere 14:00-20:00 e P exige horas definidas manualmente | Pendente de execução |
| T28 | Registar folga F e tentar agendar turno na mesma data | Folga guardada em `folgas_colaboradores`; turno conflituoso recusado | Pendente de execução |
| T29 | Criar turno especial 04:00-14:00 com etiqueta Natal 2026 | Época aparece na consulta; sistema sinaliza trabalho noturno e mais de 8 h efetivas quando aplicável; não certifica legalidade | Pendente de execução |
| T30 | Criar turno com intervalo planeado | Início/fim da pausa guardados, duração não remunerada refletida e verificações de pausa aplicadas | Pendente de execução |
| T31 | Descanso inferior a 11 horas entre dois turnos | Horário sinalizado e gravação exige nota de revisão | Pendente de execução |
| T32 | Semana acima das horas contratuais | Sistema sinaliza a soma semanal planeada com as pausas consideradas | Pendente de execução |



| T33 | Criar produto com stock inicial | Produto, movimento inicial e auditoria são guardados; o código de barras não duplica dentro do estabelecimento | Pendente de execução manual |
| T34 | Entrada, saída e desperdício de stock | Quantidade final e histórico são coerentes no Web e no Android | Pendente de execução manual |
| T35 | Ajustar o stock final para zero | Ajuste permitido, alteração negativa registada e total final igual a zero | Pendente de execução manual |
| T36 | Saída ou desperdício superior ao stock | API rejeita o movimento e não altera produto nem histórico | Pendente de execução manual |
| T37 | Quantidade com mais de três casas decimais | Quantidade é normalizada para a precisão suportada; movimentos que arredondem a zero são rejeitados | Pendente de execução manual |
| T38 | Código de barras duplicado noutro produto do mesmo estabelecimento | Criação recusada sem afetar produtos de outro estabelecimento | Pendente de execução manual |
| T39 | Ler código de barras no Web e no Android | O produto existente é encontrado; o utilizador pode pesquisar manualmente quando a câmara não está disponível | Pendente de execução manual |
| T40 | Stock fica abaixo do mínimo | Alerta aparece no painel; push só funciona com HTTPS, VAPID e permissão concedida | Pendente de execução manual |
| T41 | Sessão de stock expirada | A sessão é limpa, os campos de palavra-passe são ocultados/limpos e é pedido novo início de sessão | Pendente de execução manual |
| T42 | Repetir clique em movimento durante pedido de rede | Controlos bloqueados enquanto o pedido está em curso, sem duplicar pedidos pela interface | Pendente de execução manual |
| T43 | Gerência é desativada ou perde acesso ao estabelecimento com JWT ainda válido | Próximo pedido administrativo recebe 401 e não devolve dados | Pendente de execução manual |
| T44 | Validar a URL da API para a versão release | A tarefa Gradle rejeita HTTP e caminhos sem /api/v1/ | Validado pela tarefa Gradle de validação da URL; a compilação Debug/Release permanece por executar |
| T45 | Pedir a lista de colaboradores sem chave de dispositivo | API devolve 401 e não devolve nomes, códigos ou IDs | Pendente de execução manual |
| T46 | Pedir a lista com chave incorreta ou revogada | API devolve 401 e não devolve dados dos colaboradores | Pendente de execução manual |
| T47 | Pedir a lista com chave válida | API devolve apenas colaboradores ativos do estabelecimento configurado | Pendente de execução manual |
| T48 | Início de sessão por PIN sem chave de dispositivo | API devolve 401 antes de validar o PIN | Pendente de execução manual |
| T49 | Início de sessão por PIN com chave e PIN válidos | API devolve JWT do colaborador e permite continuar a picagem | Pendente de execução manual |
| T50 | Remover o hash de uma chave de tablet da configuração | O tablet perde acesso à lista e ao início de sessão nos pedidos seguintes | Pendente de execução manual |
| T51 | Configuração de produção sem hashes de quiosque | Validação de configuração impede o arranque com autenticação incompleta | Automatizado em `testar_configuracao.php` |
| T52 | Usar JWT de colaborador a partir de outro tablet | API devolve 401 quando a chave do dispositivo não corresponde ao hash associado à sessão | Pendente de execução manual |

| T53 | Várias tentativas de PIN inválido em simultâneo para o mesmo colaborador | O `SELECT ... FOR UPDATE` serializa as tentativas; cada falha é contabilizada sem atualizações perdidas e, ao atingir o limite, os pedidos seguintes observam o bloqueio sem aumentar o contador | Pendente de execução |
| T54 | Validar limites inteiros e datas inválidas nos formulários Web e na API | Valores fora dos limites e datas impossíveis são rejeitados; valores válidos são aceites | Pendente de execução |
| T55 | Executar `php -l` em todos os ficheiros PHP alterados na candidata | Todos os ficheiros passam sem erros de sintaxe na versão PHP de destino | Pendente de execução |

| T56 | Recuperar sessão do quiosque depois de fechar e reabrir a aplicação | O colaborador é restaurado apenas se o token cifrado ainda estiver válido; a API confirma a sessão no primeiro pedido | Pendente de execução |
| T57 | Terminar sessão do quiosque e voltar a abrir a aplicação | O token cifrado é removido e é pedido novo PIN | Pendente de execução |
| T58 | Recuperar sessão da gerência depois de fechar e reabrir a gestão de stock | O token cifrado é restaurado dentro da validade; pedidos protegidos continuam sujeitos à validação da API | Pendente de execução |
| T59 | Terminar sessão da gerência e voltar a abrir a gestão de stock | O token cifrado é removido e é pedido novo início de sessão | Pendente de execução |
| T60 | Navegação Android, RecyclerView, detalhe, menu e idioma PT/EN | Lista, seleção, detalhe, ações de menu e recursos traduzidos funcionam sem falhas de navegação | Pendente de execução |

| T61 | Pedir por HTTP diretórios internos no Apache/XAMPP | `.htaccess` recusa acesso a `web.config`, `.git/`, `.github/`, `base_dados/`, `comum/`, `android/`, `bruno/`, `utilitarios/`, `documentacao/`, `docs/`, `tests/`, `scripts/` e `vendor/`; os includes locais PHP continuam funcionais | Pendente de execução |
| T62 | Pedir por HTTP diretórios e ficheiros privados no IIS/UA | `web.config` bloqueia `.git/`, `.github/`, `base_dados/`, `comum/`, `android/`, `bruno/`, `utilitarios/`, `documentacao/`, `docs/`, `tests/`, `scripts/`, `vendor/`, a configuração privada e extensões SQL/backup, sem bloquear os endpoints públicos da aplicação | Pendente de execução |
| T63 | Invalidar a chave AES-GCM da sessão do quiosque e voltar a autenticar | A sessão antiga é descartada, a entrada inválida do Android Keystore é recriada no novo login e a nova sessão pode ser guardada e recuperada | Pendente de execução |
| T64 | Atualizar perfil com PIN inválido no mesmo pedido | A API responde 422 e nenhum campo do perfil é alterado | Pendente de execução |
| T65 | Invalidar a chave AES-GCM da sessão da gerência e voltar a autenticar | A sessão antiga é descartada, a entrada inválida do Android Keystore é recriada no novo login e a nova sessão pode ser guardada e recuperada | Pendente de execução |
| T66 | Configurar `maximo_sessao_tentativas` acima de 255 nos logins Web e API | O limite efetivo fica restringido a 255, o contador `TINYINT UNSIGNED` não transborda e o bloqueio é ativado ao atingir o limite efetivo | Pendente de execução |
| T67 | Enviar à API datas impossíveis ou texto não ISO com offset | A API responde 422 para datas como `2026-02-31T08:00:00Z` e texto natural como `next Monday +00:00`, sem criar nem alterar registos | Pendente de execução |
| T68 | Forçar 20 tentativas de login no mesmo IP, distribuídas entre Web e API | A 20.ª autenticação rejeitada ativa o bloqueio por 15 minutos; a API devolve 429 nessa resposta e nas seguintes, o Web apresenta aviso equivalente, contas inexistentes também contam e outro IP continua independente | Pendente de execução |
| T69 | Aplicar `instalacao_completa.sql (bloco MIGRACAO_LIMITE_TENTATIVAS_IP)` numa cópia de uma BD existente e instalar numa BD vazia | A migração cria apenas `limites_tentativas_ip`, preserva os registos existentes e é compatível com a tabela criada pelo instalador completo; não executar na BD UA nesta fase | Pendente de execução |
| T70 | Criar simultaneamente dois produtos no mesmo estabelecimento com o mesmo código de barras, via Web e API | A restrição `UNIQUE` permite apenas um produto; o pedido concorrente rejeitado recebe mensagem de conflito/HTTP 409; não ficam produtos, movimentos iniciais ou auditorias duplicados | Pendente de execução |
| T71 | Simular falha ao inserir auditoria durante a desativação de um produto | A transação é revertida; o produto permanece ativo e não fica uma desativação sem registo de auditoria | Pendente de execução |

## Testes automatizados


- `php utilitarios/testar_regras.php`, `testar_configuracao.php`, `testar_seguranca_quiosque.php` e `testar_movimentos_stock.php`;
- `php -l` nos ficheiros PHP e `node --check` nos scripts JavaScript;
- importação de `base_dados/instalacao_completa.sql` numa base de dados de teste;
- compilação Android de depuração no Android Studio.

Estes testes automatizados não substituem os testes de aceitação da tabela, que têm de ser executados na instalação local e no dispositivo/servidor de destino. A compilação da APK apenas confirma que o projeto compila, não que a API está configurada para o ambiente real.

## Como registar os resultados

Antes de declarar o produto concluído, regista cada execução real com data, sistema testado, versão/commit, resultado esperado, resultado obtido e evidência. Mantém os casos manuais como pendentes até os executar no ambiente correspondente.



### Verificações estáticas da candidata - 30/11/2026

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R27 | Referências Android entre Activities, layouts, menu e recursos PT/EN | Aprovado (análise estática) | 3 Activities: nenhuma referência `binding.*` sem ID XML; 87 recursos `R.string` usados existem em PT e EN; todos os 5 IDs de menu usados existem no XML. Não substitui Gradle Sync nem compilação. |
| R28 | Presença das correções PHP críticas nos nove ficheiros revistos | Aprovado (análise estática) | Nenhuma ocorrência das opções/chaves/diretivas obsoletas nos nove ficheiros; as opções `min_range`/`max_range`, chaves `warning_count`/`error_count` e diretivas `display_errors`/`log_errors` estão presentes nos ficheiros aplicáveis. Não substitui `php -l` nem testes funcionais. |
| R29 | Revisão estática da recuperação de sessões cifradas Android | Aprovado (análise estática) | O armazenamento do quiosque elimina payloads Base64, JSON e dados autenticados inválidos; recupera de `KeyPermanentlyInvalidatedException`, recriando a chave antes de guardar uma nova sessão, e preserva a sessão perante falhas genéricas potencialmente temporárias do Keystore. Não substitui Gradle Sync, compilação nem teste num dispositivo. |
| R30 | Ordem de validação da atualização de colaborador | Aprovado (revisão de código) | O PIN é validado antes do primeiro `UPDATE`, impedindo que um pedido rejeitado por PIN inválido deixe alterações parciais no perfil. O cenário funcional T64 permanece pendente. |
| R31 | Recuperação da sessão cifrada da gerência Android | Aprovado (análise estática) | A gravação recupera de `KeyPermanentlyInvalidatedException`, elimina a entrada antiga do Keystore e cria uma nova chave; a leitura limpa payloads Base64/JSON inválidos e preserva a sessão perante falhas genéricas potencialmente temporárias. Não substitui Gradle Sync, compilação nem teste em dispositivo; T65 permanece pendente. |
| R32 | Atomicidade do contador de tentativas PIN no endpoint do quiosque (versão anterior) | Aprovado (revisão de SQL, entretanto complementada) | A versão anterior incrementava o contador e ativava o bloqueio na mesma instrução `UPDATE`. A revisão R39 acrescentou o bloqueio transacional da linha durante todo o fluxo de autenticação, incluindo a verificação e o reset após PIN válido. A concorrência real em MySQL/MariaDB continua por executar em T53/T72. |

### Verificações estáticas da candidata - 01/12/2026

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R33 | Limite configurável de tentativas de autenticação da gerência (Web e API) | Aprovado (análise estática) | Os dois caminhos de autenticação restringem o limite configurado ao intervalo 3-255, compatível com `falhadas_sessao_tentativas TINYINT UNSIGNED`. O teste com valor configurado acima de 255 permanece pendente no T66. |
| R34 | Validação estrita de data/hora ISO 8601 na API | Aprovado (revisão de código e testes adicionados) | O parser exige data/hora ISO 8601 com fuso explícito e verifica avisos/erros do PHP, rejeitando datas impossíveis que seriam normalizadas e texto natural. Foram executados casos isolados do parser em PHP 8.4.24 (offset válido, data impossível, texto natural com offset e fração de segundo), todos com resultado esperado. O script completo `testar_regras.php` e o teste integrado T67 continuam pendentes. |
| R35 | Segurança e isolamento de falhas no envio Web Push após movimentos de stock | Aprovado (análise estática) | O envio VAPID exige HTTPS e o cURL deixa de aceitar HTTP; falhas ao remover subscrições expiradas são registadas sem transformar um movimento já confirmado numa resposta HTTP de erro. A integração com serviços Push reais continua pendente. |
| R36 | Limitação independente de tentativas por IP no login Web/API | Aprovado (análise estática) | Os dois logins consultam a mesma tabela e incrementam-na com UPSERT atómico apenas quando a autenticação é rejeitada; logins válidos não contam. A política é 20 falhas numa janela de 15 minutos e bloqueio por 15 minutos. O IP é guardado apenas como HMAC-SHA-256; `X-Forwarded-For` só é aceite atrás de proxies explicitamente confiáveis. Testes de concorrência, integração, migração e expiração permanecem pendentes em T68-T69. |
| R37 | Integridade das operações de stock, códigos de barras e auditoria | Aprovado (análise estática) | Os movimentos mantêm `SELECT ... FOR UPDATE` e transação; a criação mantém produto, movimento inicial e auditoria na mesma transação; a chave `UNIQUE` por estabelecimento impede códigos de barras duplicados mesmo em pedidos concorrentes, agora mapeados para conflito/HTTP 409. A desativação Web passou a agrupar atualização e auditoria na mesma transação. O limite numérico foi alinhado com `DECIMAL(12,3)` e foram acrescentados casos de teste puros. Testes reais de concorrência e falha de BD continuam pendentes em T70-T71. |
| R38 | Consistência do instalador SQL após a inclusão da tabela de limite por IP | Aprovado (contagem estática) | O instalador completo declara 18 instruções `CREATE TABLE`, incluindo `limites_tentativas_ip`, `quiosque_dispositivos` e `notificacoes_colaboradores`; a importação real da versão atual e a aplicação incremental continuam pendentes em T69, T103 e T104. R05 mantém o resultado histórico da versão anterior, que criava 15 tabelas. |

## Execuções da revisão integral


| ID | Cenário | Estado | Resultado obtido |
|---|---|---|---|
| R01 | `php -l` em todos os ficheiros PHP (46) | Aprovado | Sem erros |
| R02 | `node --check` nos 5 scripts JavaScript | Aprovado | Sem erros |
| R03 | JWT manual: assinatura válida, payload adulterado, `alg: none`, token expirado e sem token | Aprovado | 200, 401, 401, 401 (`token_expirado`) e 401; assinatura confirmada com HMAC independente (Python) |
| R04 | `testar_regras`, `testar_configuracao`, `testar_seguranca_quiosque`, `testar_movimentos_stock` | Aprovado | 18/18, 11/11, 11/11 e 11/11 |
| R05 | Importação de `instalacao_completa.sql` numa base vazia (versão histórica anterior à migração R26) | Aprovado (resultado histórico) | 15 tabelas criadas na versão então testada. O instalador da candidata atual declara 18 tabelas (R38); a importação desta versão continua pendente em T69. |
| R06 | Validação XML de `web.config`, manifesto e `network_security_config` (xmllint) | Aprovado | Válidos |
| R07 | Saída normal no quiosque | Aprovado | Registo `fechada`, sem revisão |
| R08 | Saída com duração superior a 18 h | Aprovado (comportamento anterior) | Na versão testada, ficava `precisa_revisao`; a aprovação era recusada e a correção fechava o registo. A candidata R67 altera este fluxo: a gerência pode confirmar as horas reais sem as editar; validar em T105 |
| R09 | Saída mais de 2 h após o fim do turno | Aprovado | `precisa_revisao`; `aprovar_revisao` fecha o registo e regista motivo e auditoria |
| R10 | Turno noturno (18:30-02:30), saída repetida, estado após registo assinalado | Aprovado | Saída dentro do turno fechada; segunda saída recusada; registo assinalado com saída não bloqueia o quiosque |
| R11 | Email duplicado na criação e na edição (variação de maiúsculas) | Aprovado | HTTP 409 em PT-PT, sem detalhes da base de dados |
| R12 | 8 criações paralelas com o mesmo email | Aprovado | 1 criada (201) e 7 respostas 409; 1 linha na base de dados |
| R13 | Reativação de colaborador (API e Web), já ativo, PIN bloqueado, outro estabelecimento | Aprovado | Reativa; 409, 409 e 404 nos restantes casos |
| R14 | Edição de data de admissão e horas contratadas | Aprovado | Valores guardados; antes/depois na auditoria; valor inválido rejeitado (422) |
| R15 | Isolamento entre empresas (administrador de outra empresa) | Aprovado | 404 em colaboradores, picagens e trocas alheios; listas vazias; dados de origem intactos |
| R16 | Bloqueio por tentativas falhadas; injeção SQL no início de sessão | Aprovado | Conta bloqueada após 5 tentativas; resposta 401 genérica |
| R17 | Pedido POST Web sem token CSRF | Aprovado | 419 |
| R18 | Expiração (30 min) e renovação da sessão Web | Aprovado | Sessão renovada com atividade; após expirar, redirecionamento para o início de sessão com mensagem |
| R19 | CSP em index, colaboradores, turnos, picagens, horas, trocas e stock | Aprovado | Sem violações; confirmações, formulário de turnos e ZXing local funcionam |
| R20 | Compilação Android Debug/Release | Não executado | Sem acesso à rede para Google/Maven/Gradle neste ambiente |
| R21 | FLAG_SECURE, Keystore, configuração de rede Android num dispositivo | Não executado | Alterações escritas e revistas, mas não compiladas nem testadas |
| R22 | Cookie `Secure`, HSTS e proxy em HTTPS real (IIS) | Pendente | Só testado em HTTP local; requer o alojamento |
| R23 | Subscrição Web Push com endpoints reais | Pendente | Lista de destinos permitidos escrita mas não testada com browsers reais |
| R25 | Regressão após a passagem de formatação (98 `if`/`foreach` expandidos, `trocas.php` reescrito sem alterar a lógica) | Aprovado | `php -l` sem erros; 4 scripts de testes (18, 11, 11, 11); saída normal e tardia, aprovação de picagem, email duplicado (409), edição, desativação/reativação, trocas (recusar e aprovar, segundo pedido 404), listagens de turnos/horas/picagens e 7 páginas do painel sem violações CSP. Data: 19/11/2026 |
| R26 | Limitação de tentativas por endereço IP no início de sessão | Implementado na candidata; integração pendente | Web e API consultam o bloqueio por IP antes de autenticar e registam a tentativa apenas quando a autenticação é rejeitada (incluindo contas inexistentes e contas bloqueadas). Logins válidos não incrementam o contador. A verificação estática está em R36; T68-T69 e T123 ainda não foram executados. |


### Verificações estáticas da candidata - 02/12/2026

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R39 | Serialização do fluxo completo de autenticação PIN do quiosque | Aprovado (revisão estática) | O endpoint bloqueia a linha do colaborador com `SELECT ... FOR UPDATE` e mantém a transação durante a leitura do estado, validação do PIN e atualização/reset do contador. A transação é confirmada antes das respostas de erro e revertida perante exceções. Isto elimina a janela entre a verificação do bloqueio e o reset/incremento concorrente. A concorrência real em MySQL/MariaDB continua pendente em T53 e T72. |

| T72 | Concorrência entre PIN válido e inválido para o mesmo colaborador | Pendente de execução | Com o limite configurado para 3, intercalar pedidos válidos e inválidos em simultâneo. Se os pedidos inválidos atingirem primeiro o limite, o pedido válido que aguarda o bloqueio da linha deve observar o bloqueio e não emitir JWT. Se o pedido válido obtiver primeiro a linha, deve concluir e limpar o contador antes de os pedidos inválidos seguintes serem contabilizados. Confirmar que não há incrementos perdidos nem bloqueios ignorados. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R40 | Serialização do planeamento de turnos e folgas entre Web e API | Aprovado (revisão estática) | Foi acrescentado um bloqueio transacional por colaborador com `SELECT ... FOR UPDATE`. A Web e a API mantêm o bloqueio durante a verificação de sobreposições/folgas, gravação e auditoria. A edição também bloqueia o turno existente. A criação concorrente de horários e a concorrência turno/folga continuam pendentes em T73-T74. |

| T73 | Criar ou editar simultaneamente turnos sobrepostos para o mesmo colaborador através da Web e da API | Pendente de execução | Executar pedidos concorrentes com intervalos sobrepostos. Apenas uma operação pode ser confirmada; a outra deve ser recusada sem criar turno nem auditoria parcial. Repetir com colaboradores diferentes para confirmar que o bloqueio é por colaborador e não por estabelecimento. |
| T74 | Criar simultaneamente uma folga e um turno que abranjam o mesmo dia para o mesmo colaborador, através da Web e da API | Pendente de execução | O bloqueio transacional por colaborador serializa as operações; apenas uma pode persistir. A operação incompatível deve ser recusada e não pode deixar registos parciais. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R41 | Corrida entre cancelamento de turno e entrada pelo quiosque | Aprovado (revisão estática) | Web e API bloqueiam a linha do turno com `SELECT ... FOR UPDATE`, verificam a existência de picagens depois de obter o bloqueio e agrupam cancelamento/auditoria numa transação. Assim, o cancelamento e a entrada ficam serializados no mesmo registo. O teste concorrente real continua pendente em T75. |

| T75 | Cancelar um turno em simultâneo com a entrada do colaborador pelo quiosque | Pendente de execução | Se o cancelamento obtiver primeiro o bloqueio, a entrada deve deixar de encontrar um turno elegível. Se a entrada obtiver primeiro o bloqueio e criar a picagem, o cancelamento deve ser recusado. Nunca pode existir uma picagem associada a um turno que tenha sido cancelado por uma operação concorrente. Repetir via cancelamento Web e API. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R42 | Atomicidade do cancelamento de folgas e respetiva auditoria | Aprovado (revisão estática) | Web e API bloqueiam a linha da folga, atualizam o estado e registam a auditoria na mesma transação. Uma falha na auditoria reverte também o cancelamento. O teste de falha induzida continua pendente em T76. |

| T76 | Simular falha ao inserir auditoria durante o cancelamento de uma folga | Pendente de execução | Forçar falha em `registo_auditoria` durante cancelamento Web e API. A transação deve reverter e a folga deve permanecer agendada, sem cancelamento sem auditoria. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R43 | Granularidade dos bloqueios de picagem e sincronização das picagens manuais | Aprovado (revisão estática) | O quiosque deixou de bloquear a linha do estabelecimento inteiro e passou a bloquear a linha do colaborador durante a operação. A criação manual de picagens em falta, tanto na Web como na API, adquire o mesmo bloqueio por colaborador antes de bloquear o turno, mantendo a ordem colaborador → turno. A indisponibilidade do estabelecimento também provoca rollback explícito. Esta alteração evita serialização entre colaboradores diferentes e protege a criação de picagens manuais contra corrida com a entrada do quiosque. |

| T77 | Concorrência entre entrada no quiosque e criação manual de picagem em falta | Pendente de execução | Para o mesmo colaborador e turnos diferentes, lançar entrada pelo quiosque e criação manual em simultâneo. Apenas uma operação pode criar uma picagem ativa. Repetir a criação manual pela Web e pela API. |
| T78 | Independência de picagens simultâneas de colaboradores diferentes | Pendente de execução | Lançar picagens em simultâneo para colaboradores diferentes do mesmo estabelecimento. Confirmar que não ficam serializadas por bloqueio global e que ambas podem concluir corretamente. Repetir com entrada, saída e operações de pausa. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R44 | Paridade temporal entre Web e API na criação de picagens em falta | Aprovado (revisão estática) | Web e API aceitam agora a mesma tolerância máxima de cinco minutos no futuro para entrada e saída manuais, mantendo a validação da ordem temporal e da duração máxima. |

| T79 | Paridade Web/API para horas de picagens manuais | Pendente de execução | Submeter pela Web e API horas iguais, até cinco minutos no futuro, acima de cinco minutos no futuro, saída anterior à entrada e duração superior a 18 horas. Confirmar respostas equivalentes e ausência de gravações parciais. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R45 | Consistência da regra de picagem ativa na criação manual Web/API | Aprovado (revisão estática) | A criação manual de picagens em falta passou a reutilizar `SQL_ATTENDANCE_BLOCKING`, a mesma regra do quiosque: bloqueia registos abertos, em pausa e pendentes de revisão sem saída; uma picagem pendente de revisão que já tenha saída registada não bloqueia uma nova entrada. Web e API usam agora a mesma condição. O cenário funcional continua pendente em T80. |
| R46 | Libertação da transação ao rejeitar pausas desativadas | Aprovado (revisão estática) | Na revisão R46, o endpoint fazia rollback antes de responder HTTP 409 quando a opção de pausas estava desativada. A decisão posterior R64 alterou esse fluxo: `inicio_pausa` é agora recusada imediatamente, antes de abrir uma transação, e `fim_pausa` continua permitido apenas para concluir uma pausa legada já aberta, mesmo quando `controla_pausas=0`. O comportamento atual está pendente de validação HTTP em T81/T102. |

| T80 | Criar picagem manual com uma picagem anterior pendente de revisão | Pendente de execução | Confirmar em Web e API que uma picagem `precisa_revisao` com `saida_em` preenchida não bloqueia uma nova picagem, enquanto uma picagem `precisa_revisao` sem saída continua a bloquear. Repetir com registos `aberta` e `em_pausa`, que devem bloquear. |
| T81 | Rejeitar novas pausas e preservar o fecho de pausas legadas | Pendente de execução | Confirmar que `inicio_pausa` é recusada com HTTP 409 antes de qualquer alteração à base de dados; um pedido seguinte válido não deve herdar estado transacional. Num registo legado no estado `em_pausa`, confirmar que `fim_pausa` é aceite e fecha o intervalo mesmo quando `controla_pausas=0`; só depois deve ser permitida a saída. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R47 | Integridade temporal das pausas e conclusão de picagens | Implementado (revisão estática) | A validação impede concluir ou aprovar uma picagem quando uma pausa legada está fora do intervalo real ou continua aberta. A candidata já não permite alterar entradas/saídas existentes; apenas permite preencher uma saída nula de um registo pendente. As linhas de pausa são bloqueadas com `FOR UPDATE`. A execução funcional continua pendente em T82 e T105. |

| T82 | Completar ou aprovar picagens com pausas associadas | Pendente de execução | Testar pela Web e API: saída em falta anterior à entrada; saída com pausa ainda aberta; aprovação de revisão com pausa aberta; saída válida que mantenha todas as pausas dentro do intervalo. Os casos inválidos devem responder com erro de validação/409 sem alterar picagem, pausas, histórico legado ou auditoria. Confirmar também que não é possível alterar uma entrada ou saída já existente. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R48 | Serialização e atomicidade da desativação de colaboradores Web/API | Aprovado (revisão estática) | Web e API bloqueiam primeiro a linha ativa do colaborador, verificam picagens abertas/em pausa/por rever e agrupam desativação, cancelamento de turnos futuros e auditoria na mesma transação. A ordem do bloqueio é colaborador → picagem, compatível com o quiosque e a criação manual. A concorrência real e o rollback por falha de auditoria continuam pendentes em T83-T84. |

| T83 | Concorrência entre desativação e operações de picagem | Pendente de execução | Lançar desativação Web/API em simultâneo com entrada no quiosque e, separadamente, com criação manual Web/API. Se a picagem obtiver primeiro o bloqueio, a desativação deve ser recusada; se a desativação obtiver primeiro, a picagem deve ser recusada por colaborador inativo. Nunca pode existir uma picagem nova para um colaborador já desativado. |
| T84 | Falha de auditoria durante desativação de colaborador | Pendente de execução | Forçar falha em registo_auditoria na Web e API. Confirmar rollback do estado do colaborador e do cancelamento dos turnos futuros, sem alterações parciais. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R49 | Atomicidade da criação de colaboradores Web/API | Aprovado (revisão estática) | A inserção do colaborador e o respetivo registo de auditoria passaram a ocorrer na mesma transação. Uma falha de auditoria reverte também a criação; a restrição UNIQUE continua a proteger contra duplicados concorrentes. A execução funcional continua pendente em T86. |
| R50 | Serialização e atomicidade da atualização de perfil/PIN Web/API | Aprovado (revisão estática) | Web e API bloqueiam a linha do colaborador com `SELECT ... FOR UPDATE` antes de ler os valores anteriores e atualizar o perfil/PIN. A atualização dos campos, reset das tentativas/bloqueio PIN e auditoria ficam na mesma transação. O bloqueio é partilhado com a autenticação do quiosque, impedindo leituras/atualizações concorrentes inconsistentes. Testes de concorrência e rollback continuam pendentes em T85 e T87. |

| T85 | Concorrência entre autenticação do quiosque e alteração de PIN | Pendente de execução | Intercalar login com PIN válido/inválido e atualização de PIN pela Web/API para o mesmo colaborador. Confirmar serialização no bloqueio da linha, ausência de incrementos perdidos no contador e que o novo PIN só é aceite depois do commit da alteração. |
| T86 | Falha de auditoria durante criação de colaborador | Pendente de execução | Forçar falha em `registo_auditoria` durante criação Web/API. Confirmar que a transação reverte e não fica qualquer colaborador criado sem auditoria. |
| T87 | Falha de auditoria durante atualização de perfil/PIN | Pendente de execução | Forçar falha em `registo_auditoria` durante atualização Web/API. Confirmar rollback de todos os campos, hash PIN, contador/bloqueio e histórico, sem alterações parciais. |

### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R51 | Centralização da leitura de códigos de barras no Android | Aprovado (revisão estática) | O ecrã Android de stock já utiliza o leitor nativo de códigos de barras e envia o valor lido para a API. Foi removido do painel Web o leitor de câmara baseado em JavaScript/ZXing, incluindo os respetivos controlos e ficheiros exclusivos. O campo de código de barras continua disponível para introdução manual no painel. A validação ponta a ponta Android/API e a confirmação de que o código lido identifica o produto correto continuam pendentes em T88. |

| T88 | Leitura de código de barras no Android e consulta do produto na API | Pendente de execução | Ler no Android um código associado a um produto existente e confirmar que a aplicação envia o código à API, apresenta o produto e o stock corretos e permite registar um movimento. Testar código desconhecido, câmara sem permissão e leitura cancelada. Confirmar também que o painel Web já não apresenta nem carrega um leitor de câmara. |

### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R52 | Auditoria das chaves estrangeiras e redundância de estabelecimento no esquema SQL | Concluído (levantamento estático; sem migração) | O instalador declara chaves estrangeiras em empresas/estabelecimentos, gerentes, colaboradores, turnos, folgas, picagens, pausas, correções, trocas, auditoria e stock. A coluna `data_trabalho` de `folgas_colaboradores` não tem chave estrangeira: é uma data de calendário e está protegida por índice UNIQUE com `colaborador_id`. As chaves compostas `(id, estabelecimento_id)` e as respetivas FKs compostas garantem que turnos, picagens, trocas e movimentos não associam registos a colaboradores/produtos de outro estabelecimento. Não devem ser removidas apenas por existir um ID primário. O `estabelecimento_id` também é usado para delimitar consultas, permissões e índices; removê-lo exige uma alteração transversal ao modelo de autorização, consultas, API, Web, Android e migrações. A relação empresa → estabelecimento continua necessária enquanto uma empresa puder ter vários estabelecimentos. A tabela `pausas_picagem` tem uma FK simples para `picagens(id)`; a sua remoção exige primeiro migrar a informação temporal e de origem para um modelo alternativo e rever todos os fluxos de quiosque, correção, aprovação e cálculo de horas. Não foi alterado o esquema nesta revisão. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R53 | Apresentação dos totais de stock por unidade | Aprovado (revisão estática) | O painel Web apresenta agora a soma das quantidades dos produtos ativos, agrupada por unidade. Não soma diretamente unidades, quilogramas, gramas, litros e mililitros, porque representam grandezas incompatíveis. Os movimentos de saída e desperdício já calculam e guardam a quantidade restante; a API devolve também `quantidade_depois`. A confirmação visual e funcional permanece pendente em T89. |
| R54 | Separação entre subscrições push e autorização de dispositivos | Concluído (implementação estática; sem execução) | `push_subscricoes` continua exclusiva de Web Push. A autorização dos tablets passou para `quiosque_dispositivos`, com hash SHA-256, estabelecimento, estado e data de revogação. A validação consulta o registo em cada pedido; um dispositivo inativo deixa de conseguir usar também JWT de colaboradores já emitidos. A configuração antiga mantém-se apenas como fallback transitório durante a migração de tablets existentes. |

| T89 | Totais de stock por unidade e atualização após movimentos | Pendente de execução | Criar produtos ativos em unidades diferentes e confirmar que o painel soma apenas produtos da mesma unidade. Registar entrada, saída, desperdício e ajuste; confirmar que a quantidade atual apresentada corresponde à quantidade final guardada e que os totais por unidade são recalculados. Produtos inativos não devem entrar nos totais. |
| T90 | Revogação de um tablet/dispositivo perdido | Pendente de execução | No painel, revogar um dispositivo ativo. Confirmar que os pedidos seguintes do tablet recebem 401 e que um JWT de colaborador anteriormente emitido nesse tablet também deixa de permitir operações. Confirmar que os restantes tablets ativos continuam válidos, que o registo revogado permanece visível como inativo e que a chave antiga não pode ser reativada. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R55 | Integração Android dos pedidos de troca de turno | Implementado (revisão estática; sem compilação) | O Android declara consulta, criação de pedidos e gestão voluntária da disponibilidade no menu. A API limita os dados ao colaborador autenticado, não revela nomes de terceiros na lista de opções e revalida os turnos no POST. O painel Web permite à gerência decidir os pedidos. T95, T98 e T99 aguardam execução. |
| R56 | Caixa de notificações e avisos locais Android | Implementado (revisão estática; sem compilação) | Criada a caixa interna `notificacoes_colaboradores`, com avisos de turno atribuído, atualizado, retirado, cancelado e decisões de troca. O Android apresenta o menu Notificações, permite consultar e marcar como lidas, cria o canal nativo `Avisos de turno` e apresenta notificações locais quando sincroniza com uma sessão válida. Existe também um lembrete local quando o estado consultado indica um turno a começar nos próximos 30 minutos. Não existe entrega remota em tempo real nem sincronização fiável com a aplicação fechada; isso exige FCM e credenciais próprias. |

| T91 | Pedidos de troca de turno no Android | Pendente de execução | Confirmar consulta dos pedidos próprios, criação com e sem nota, apresentação de estado e decisão da gerência no painel. Validar que as opções de terceiros não expõem nomes, que apenas titulares aderentes disponibilizam turnos e que a resposta da gerência aparece na consulta Android seguinte. |
| T92 | Avisos e notificações de turno no Android | Pendente de execução | Aplicar a migração numa cópia da BD; criar, atualizar, reatribuir e cancelar turnos pela Web e API; aprovar e rejeitar trocas; confirmar avisos no painel e na caixa Android, estados lida/por ler e isolamento por colaborador. Testar permissão Android 13+, canal `Avisos de turno`, notificação local após sincronização, lembrete nos 30 minutos anteriores, ausência de duplicados, sessão expirada, dispositivo revogado e funcionamento offline. Confirmar que não é apresentada como push instantânea quando a app está fechada. |
| T93 | Autenticação por código de colaborador e PIN | Pendente de execução | O fluxo de dois campos está implementado em R58. Executar os casos de T96: código e PIN válidos, código inexistente/de outro estabelecimento, colaborador inativo, PIN incorreto, limites de tentativas, resposta genérica e compatibilidade temporária com `colaborador_id`. |

| T94 | Gestão de dispositivos ativos/inativos no painel | Implementado (revisão estática; sem execução) | A gestão está disponível em `painel/dispositivos.php`, com identificação, associação ao estabelecimento, hash SHA-256, estado e revogação auditada. A chave original só é apresentada uma vez quando é gerada; não existe reativação de uma chave revogada. Validar o fluxo completo em T103. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R57 | Consulta Android dos pedidos de troca de turno | Implementado (revisão estática; sem compilação) | A aplicação Android consulta os pedidos em que participa, apresenta nomes, datas, estado e notas, permite criar pedidos e gerir a adesão voluntária. A API limita os resultados ao colaborador autenticado e não devolve nomes de terceiros nas opções de troca. A decisão continua no painel da gerência. |

| T95 | Consultar pedidos de troca no Android | Pendente de execução | Iniciar sessão como colaborador com pedidos pendentes, aprovados e rejeitados; confirmar que só aparecem pedidos em que participa, que nomes/datas/estado/notas correspondem ao painel Web, que a lista vazia é apresentada corretamente e que token expirado ou tablet revogado não expõem dados. Confirmar também que o painel continua a decidir os pedidos e a alteração aparece na consulta Android seguinte. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R58 | Autenticação Android com código de colaborador + PIN | Implementado (revisão estática; sem execução) | O ecrã Android permite introduzir o código (até 24 caracteres) e o PIN de seis dígitos. A API procura o colaborador pelo código dentro do estabelecimento configurado, bloqueia a linha durante a validação e mantém a mesma resposta genérica para código inexistente/inativo ou PIN incorreto. O campo `colaborador_id` continua temporariamente aceite pela API para compatibilidade com clientes antigos. A lista de colaboradores mantém-se como ajuda para preencher o código. |

| T96 | Login do quiosque por código de colaborador e PIN | Pendente de execução | Testar código e PIN válidos; código inexistente; código de colaborador de outro estabelecimento; colaborador inativo; PIN incorreto; código vazio, superior a 24 caracteres ou com caracteres de controlo; bloqueio após tentativas falhadas; compatibilidade temporária com pedido antigo por `colaborador_id`. Confirmar que erros de código/PIN não permitem enumerar colaboradores e que a chave do tablet continua obrigatória. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R59 | Preparação de notificações push Android | Concluído (levantamento estático; FCM não implementado) | A aplicação já apresenta notificações locais e uma caixa interna sincronizada enquanto existe sessão válida, mas continua sem Firebase Messaging, serviço de receção de push, registo de tokens Android ou entrega quando a app está fechada/desligada. O Web Push existente não entrega notificações nativas Android. A integração FCM exige configuração privada do fornecedor e permanece separada da caixa interna R66. |

| T97 | Push remoto Android (FCM) | Pendente de implementação e configuração externa | Configurar projeto Firebase, `google-services.json` e credenciais privadas do servidor fora do Git; implementar registo, rotação e revogação de tokens por dispositivo, associação ao colaborador e envio de eventos de horário/troca. Testar entrega com a app fechada, tokens inválidos, sessão terminada, dispositivo revogado, permissões recusadas e ausência de duplicados. A caixa interna R66 funciona sem FCM e não deve ser confundida com push remoto. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R60 | Criação de pedidos de troca no Android | Implementado (revisão estática; sem compilação) | O Android consulta `GET /quiosque/trocas.php?opcoes=1`, apresenta os turnos futuros próprios e os turnos futuros de outros colaboradores que estejam agendados, sem picagens e sem pedido pendente. A resposta não inclui nomes nem IDs dos colaboradores terceiros, apenas o ID do turno e as horas necessárias para selecionar a troca. A lista está limitada aos próximos 60 dias e a 100 turnos por lista. A API só disponibiliza opções de turnos de terceiros a titulares ativos que tenham ativado voluntariamente `aceita_trocas_turno`; a preferência começa desativada. O próprio colaborador gere-a no menu Android, e a gerência apenas consulta o estado. O Android permite selecionar os dois turnos, acrescentar uma nota opcional e enviar o pedido à gerência através do POST existente; a API volta a validar os turnos, o estado ativo dos dois colaboradores e a adesão do titular do turno de destino antes de gravar auditoria. A transação bloqueia primeiro os colaboradores por ID e depois os turnos por ID. |

| T98 | Criação de pedido de troca no Android | Pendente de execução | Testar ausência de turnos próprios/disponíveis; seleção de dois turnos elegíveis; envio com e sem nota; confirmação de que o pedido surge no painel e na consulta Android; rejeição de turno próprio de outro colaborador, turno cancelado/passado, turno com picagem, turno com pedido pendente, colaborador inativo e titular do turno de destino sem adesão às trocas; preferência ativada/desativada pelo próprio; desativação da preferência enquanto existem pedidos pendentes. Confirmar que desativar a preferência não cancela pedidos anteriores. Confirmar que a consulta de opções não devolve nomes nem outros dados pessoais e que a API revalida os IDs no POST. |


| R61 | Adesão voluntária à disponibilização de turnos | Implementado (revisão estática; sem compilação) | Nova coluna `colaboradores.aceita_trocas_turno`, com valor inicial 0. O colaborador autenticado pode ativar/desativar a preferência no menu Android; a consulta da gerência apresenta apenas o estado. A pesquisa de turnos de terceiros filtra por preferência ativa e não devolve nomes. O POST volta a validar a preferência sob bloqueio transacional. Criada migração incremental `base_dados/instalacao_completa.sql (bloco MIGRACAO_PREFERENCIA_TROCAS_TURNO)`. |

| T99 | Adesão e privacidade da troca de turnos | Pendente de execução | Confirmar valor inicial desativado; ativação e desativação pelo próprio colaborador; turnos de quem não aderiu não aparecem; nomes não são expostos; pedidos anteriores permanecem após desativação; o POST rejeita um pedido se a preferência for retirada antes do envio; validar instalação limpa e aplicação da migração numa cópia da BD existente; confirmar que desativar um colaborador limpa a preferência e que reativá-lo não volta a disponibilizar os turnos automaticamente. |


| R62 | Ordem de bloqueios na aprovação de trocas | Implementado (revisão estática; sem teste concorrente) | A aprovação no painel Web e na API de gerência identifica os colaboradores associados, bloqueia as respetivas linhas por ID crescente e só depois bloqueia os turnos por ID crescente. A associação colaborador-turno é revalidada depois dos bloqueios. A ordem fica alinhada com criação/edição de turnos, desativações e pedidos de troca. |

| T100 | Concorrência na aprovação de trocas | Pendente de execução | Executar aprovação em simultâneo com edição de turno, desativação de colaborador e criação de outro pedido que envolva os mesmos turnos; confirmar ausência de deadlocks não tratados, troca parcial ou atribuição a colaborador inativo. Repetir em MySQL e MariaDB. |

| R63 | Classificação explícita de picagens manuais | Implementado (revisão estática; sem execução) | A tabela `picagens` passa a distinguir `tipo_registo=normal` e `tipo_registo=manual`. Os registos criados pela gerência como picagens em falta são classificados como manuais na Web e na API; o painel apresenta o tipo e a API inclui-o na consulta. A instalação limpa define o valor por omissão como normal e existe migração incremental para bases existentes. A tabela `correcoes_picagem` mantém-se apenas como histórico legado; a candidata já não permite edição arbitrária nem cria novas linhas. |

| T101 | Picagens manuais e preservação do histórico | Pendente de execução | Aplicar a migração numa cópia da base existente; confirmar que registos antigos ficam como normais; criar picagem manual pela Web e API e confirmar tipo manual no painel e na resposta API; criar picagem normal no quiosque e confirmar tipo normal; tentar a ação obsoleta `corrigir` e confirmar rejeição; completar uma saída em falta e aprovar revisão, confirmando que a tabela histórica antiga não recebe novas linhas e que a auditoria fica associada à picagem. |



### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R64 | Desativação de novas pausas no quiosque e compatibilidade com registos antigos | Implementado (revisão estática; sem execução) | A API deixa de aceitar `inicio_pausa`; a ação `fim_pausa` continua disponível para picagens antigas em `em_pausa` e já não depende da flag `controla_pausas`. O Android deixa de apresentar o botão para iniciar pausas e mantém a ação de terminar uma pausa legada quando o estado recebido pela API o exigir. A tabela `pausas_picagem`, o estado `em_pausa`, o cálculo das horas históricas e a pausa planeada no turno foram preservados. |

| T102 | Remoção controlada de novas pausas e fecho de pausas legadas | Pendente de execução | Confirmar que `inicio_pausa` é recusada pela API sem alterar picagens, pausas ou auditoria; que uma picagem legada em `em_pausa` apresenta a ação de terminar pausa no Android; que `fim_pausa` fecha o intervalo mesmo com `controla_pausas=0`; que a saída só fica disponível depois de terminar a pausa; que as horas calculadas antes/depois preservam os intervalos históricos; e que a pausa planeada do turno continua a ser apresentada e descontada como previsto. Testar também uma instalação limpa e uma cópia com pausa aberta anterior à atualização. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R65 | Gestão centralizada e revogação de dispositivos Android | Implementado (revisão estática; sem execução) | Criada a tabela `quiosque_dispositivos` e a migração incremental. O painel `dispositivos.php` permite registar um tablet, gerar uma chave aleatória apresentada uma única vez ou associar a chave existente, consultar os dispositivos e revogar um aparelho. O servidor guarda apenas SHA-256. A API verifica o estado e o estabelecimento em cada pedido, pelo que a revogação bloqueia também JWT de colaboradores emitidos anteriormente. A tabela `push_subscricoes` não foi reutilizada. A lista antiga em configuração mantém-se como fallback transitório até todos os tablets serem migrados. |

| T103 | Gestão, migração e revogação de tablets | Pendente de execução | Aplicar `instalacao_completa.sql (bloco MIGRACAO_QUIOSQUE_DISPOSITIVOS)` numa cópia da BD; criar um tablet com chave gerada e confirmar que a chave é apresentada uma única vez e só o hash fica guardado; migrar um tablet antigo colando a chave atual e confirmar que continua a autenticar; remover o hash legado após migração e repetir a autenticação; revogar um tablet e confirmar HTTP 401 no pedido direto e num JWT de colaborador já emitido; confirmar que outro tablet ativo continua a funcionar; confirmar isolamento por estabelecimento, auditoria, CSRF, estado inativo persistente e impossibilidade de reativar a chave revogada. Validar também a instalação limpa. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R66 | Caixa interna de notificações de horário e avisos Android | Implementado (revisão estática; sem compilação) | Criada a tabela `notificacoes_colaboradores` e a migração incremental. A criação/alteração/reatribuição/cancelamento de turnos e a decisão de trocas geram notificações na mesma transação. O colaborador consulta apenas as suas notificações através de `GET/POST /quiosque/notificacoes.php`, marca-as como lidas e recebe avisos locais no canal Android `Avisos de turno` quando a aplicação sincroniza com uma sessão válida. O painel apresenta os últimos avisos e o estado de leitura. O lembrete local só é emitido quando o estado consultado indica um turno nos próximos 30 minutos. Não foi implementado FCM nem entrega push com a aplicação fechada. |

| T104 | Notificações de turno, leitura e lembretes Android | Pendente de execução | Aplicar `instalacao_completa.sql (bloco MIGRACAO_NOTIFICACOES_COLABORADORES)` numa cópia; criar turno pela Web e API; alterar horas; reatribuir a outro colaborador; cancelar; aprovar/rejeitar troca; confirmar uma notificação correta por destinatário e ausência de notificações para outros colaboradores. Confirmar listagem no Android, contagem de não lidas, marcação de todas como lidas na interface e marcação individual através da API, registo no painel e auditoria da operação original. Testar canal, permissão concedida/recusada, lembrete local até 30 minutos antes, ausência de duplicados, sessão expirada e tablet revogado. Registar explicitamente que a entrega em segundo plano com app fechada continua pendente de FCM. |


| R67 | Remoção da edição arbitrária de horas e preservação do histórico legado | Implementado (revisão estática; sem execução) | Removidos os formulários Web e a ação API `corrigir`. As picagens manuais continuam disponíveis; uma saída em falta pode ser preenchida apenas uma vez num registo aberto ou pendente, com motivo e auditoria, seguindo-se aprovação explícita. A aprovação confirma as horas existentes, não as altera e aceita também durações superiores a 18 horas quando a gerência as confirma. A tabela `correcoes_picagem` mantém os dados antigos, mas deixa de receber novas linhas; novas decisões ficam em `registos_auditoria`. |

| T105 | Imutabilidade das horas, conclusão e aprovação | Pendente de execução | Confirmar na Web e API que a ação `corrigir` é rejeitada e que não altera horas nem histórico. Criar uma picagem manual fechada; criar uma picagem manual sem saída, completar a saída uma única vez e confirmar que uma segunda tentativa é recusada; repetir com uma picagem antiga em estado `aberta` para confirmar que não fica bloqueada; validar motivo obrigatório, data futura, saída anterior à entrada e pausa legada aberta. Aprovar uma saída tardia e outra superior a 18 horas, confirmando que as horas não mudam, que a picagem fica fechada e que a auditoria guarda gerente, motivo, nota de revisão e duração. Confirmar que os registos existentes em `correcoes_picagem` permanecem intactos e que nenhuma nova linha é inserida. Repetir via painel e API. |


### Verificações estáticas da candidata - 02/12/2026 (continuação)

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R68 | Consulta de stock por colaboradores através de código de barras | Implementado (revisão estática; sem compilação) | Criado `GET /quiosque/produto-stock.php`, protegido por chave do dispositivo e JWT de colaborador. A consulta confirma o estado ativo do colaborador e limita a pesquisa exata ao estabelecimento do token, sem aceitar um estabelecimento indicado pelo cliente. O Android dispõe de um ecrã separado da gestão de stock: apresenta sempre o código lido, consulta o produto e mostra nome, categoria, quantidade, unidade e stock mínimo; quando não existe correspondência, mantém o código e informa que o produto não foi encontrado. A consulta não permite criar produtos nem alterar stock. |
| R69 | Semântica consistente de códigos de barras | Implementado (revisão estática; sem execução) | A coluna `stock_produtos.codigo_barras` passa a usar `utf8mb4_bin` no instalador e existe migração incremental para instalações existentes. A comparação binária da consulta R68 fica alinhada com a unicidade e as pesquisas da gerência, distinguindo códigos alfanuméricos por maiúsculas/minúsculas. A collation anterior `utf8mb4_unicode_ci` era case-insensitive; a migração apenas torna a comparação mais específica e não altera os valores guardados. T107 permanece pendente de execução numa cópia MySQL e MariaDB. |
| R70 | Cobertura adicional dos cálculos de stock | Implementado e executado isoladamente | `utilitarios/testar_movimentos_stock.php` inclui testes para saída e desperdício que esgotam exatamente o stock, bem como rejeição de stock inicial negativo, `NaN`, infinito e acima do limite `DECIMAL(12,3)`. A cópia isolada dos ficheiros atuais passou 21/21 testes em PHP 8.4.24; a repetição no ambiente-alvo continua necessária. |
| R71 | Evita falha aparente após movimento confirmado no painel | Implementado (revisão estática; teste de integração pendente) | O painel passa a obter `minimo_quantidade` na leitura do produto bloqueado com `FOR UPDATE`, antes de calcular e gravar o movimento. É removida a consulta adicional após `COMMIT`, evitando que uma falha secundária faça a interface reportar erro depois de o movimento já estar persistido. |
| R72 | Auditoria de consistência entre stock atual e histórico | Implementado (SQL de leitura; execução pendente) | Criado `base_dados/instalacao_completa.sql (bloco AUDITORIA DE STOCK, somente leitura)` com quatro verificações: aritmética dos movimentos, continuidade entre movimentos consecutivos, correspondência entre o último movimento e o stock atual e produtos com stock positivo sem histórico. O script contém apenas `SELECT` e não altera dados. O quarto resultado é um alerta para revisão, não prova isolada de corrupção. |
| R73 | Preservação do histórico na desativação de produtos | Confirmado por revisão estática; teste de integração pendente | A desativação atualiza `ativo` para `0`, regista auditoria na mesma transação e não elimina o produto nem os seus movimentos. O histórico continua visível; os totais, alertas e lista de compras excluem produtos inativos. A chave estrangeira `ON DELETE RESTRICT` impede a eliminação física de produtos com movimentos associados. |
| R74 | Edição dos dados de um produto | Limitação identificada; decisão funcional pendente | A revisão estática não encontrou operação de edição de nome, categoria, unidade ou `minimo_quantidade`: o painel permite criar, registar movimentos e desativar; a API permite consultar e criar. Como o código de barras permanece reservado após desativação, não é possível corrigir dados através de desativar e recriar o produto com o mesmo código. Não foi feita alteração de código por depender de decisão funcional. |
| R75 | Isolamento completo das falhas Web Push após movimentos de stock | Implementado por revisão estática; teste de falha pendente | `stock_enviar_push_alerta()` passa a proteger também a leitura da configuração VAPID com `try/catch`. Uma falha ao carregar configuração, consultar subscrições, enviar notificações ou remover subscrições expiradas é registada no log e não deve alterar o resultado de um movimento já confirmado. |
| R76 | Correspondência entre resposta de consulta de stock e modelo Android | Implementado por revisão estática; compilação pendente | Criados `ProdutoStockConsulta` e `DadosProdutosStockQuiosque` para representar apenas os campos efetivamente devolvidos por `GET /quiosque/produto-stock.php`. O modelo já não exige o ID interno do produto, que o endpoint omite intencionalmente. O modelo completo `ProdutoStock` continua reservado à gestão de stock da gerência. |
| T106 | Leitura e consulta de produto por colaborador | Pendente de execução | Iniciar sessão como colaborador num tablet autorizado; abrir Consulta de stock; ler um código existente e confirmar código, nome, categoria, quantidade, unidade e mínimo; ler um código inexistente e confirmar que o código permanece visível e que é apresentada ausência de correspondência; introduzir manualmente um código; confirmar que produto inativo não aparece; confirmar correspondência exata de códigos alfanuméricos (incluindo diferenças entre maiúsculas/minúsculas); confirmar que um produto de outro estabelecimento não é revelado; testar código vazio, superior a 80 caracteres e caracteres de controlo; testar sessão expirada, colaborador desativado e tablet revogado; confirmar que a rota não permite criar produtos nem registar movimentos e que a gestão de stock continua reservada à gerência. Repetir com sessão de outro estabelecimento e validar a interface PT/EN. |
| T107 | Migração e comparação exata de códigos alfanuméricos | Pendente de execução | Numa cópia da BD existente, aplicar `instalacao_completa.sql (bloco MIGRACAO_CODIGO_BARRAS_BINARIO)`; confirmar que os códigos atuais permanecem intactos, que `abc` e `ABC` podem coexistir no mesmo estabelecimento, que a criação duplicada do mesmo código continua bloqueada e que a pesquisa do painel, API de gerência e consulta R68 distinguem maiúsculas/minúsculas; confirmar que outros estabelecimentos continuam isolados. Repetir em MySQL e MariaDB e validar também uma instalação limpa com `instalacao_completa.sql`. |
| T108 | Executar os testes unitários de movimentos de stock | Executado em ambiente isolado; repetir no ambiente-alvo | Em PHP 8.4.24, numa cópia isolada dos ficheiros atuais `comum/stock.php` e `utilitarios/testar_movimentos_stock.php`, o comando terminou com 21 testes aprovados e 0 falhados. A execução cobre entradas, saídas, desperdícios, ajustes, esgotamento exato do stock, arredondamento a três casas decimais, valores negativos, `NaN`, infinito e limites de `DECIMAL(12,3)`. Repetir na instalação local com a versão PHP suportada pelo projeto; este teste não valida persistência nem concorrência MySQL/MariaDB.
| T109 | Confirmar atomicidade e resposta do painel após movimento | Pendente de execução | No painel, testar entrada, saída, desperdício e ajuste com transação concluída; confirmar que a quantidade atual, o movimento histórico e a auditoria são gravados em conjunto. Simular falha antes do `COMMIT` e confirmar rollback dos três registos; confirmar que não existe consulta de stock mínimo depois do `COMMIT` e que falhas no envio de Web Push não alteram o resultado persistido. Repetir na API e verificar respostas HTTP sem duplicação de movimentos. |
| T110 | Executar auditoria de consistência do stock | Pendente de execução | Executar `base_dados/instalacao_completa.sql (bloco AUDITORIA DE STOCK, somente leitura)` com permissões de leitura numa cópia da base de dados; analisar os quatro resultados. Para cada anomalia, confirmar o histórico e a origem dos dados antes de qualquer correção. Resultado vazio nas três primeiras consultas indica ausência das divergências verificadas; a quarta consulta identifica stock positivo sem movimentos e exige análise contextual. Repetir em MySQL e MariaDB suportados. |
| T111 | Ciclo de vida de produtos e preservação do histórico | Pendente de execução | Criar um produto com stock positivo e outro com stock zero; confirmar que o primeiro tem movimento inicial e o segundo não tem movimento fictício. Registar movimentos no primeiro, desativá-lo e confirmar que o produto e todos os movimentos permanecem consultáveis no histórico, que deixa de surgir nos totais/lista de compras e que não aceita novos movimentos. Confirmar que um código de barras de produto inativo continua reservado pela restrição UNIQUE e que a tentativa de o reutilizar é rejeitada. Repetir no painel e na API, numa cópia da base de dados. |
| T112 | Definir e validar a política de edição de produtos | Pendente de decisão funcional | Decidir se a gerência deve poder editar nome, categoria, unidade, código de barras e stock mínimo; definir validação de unicidade incluindo produtos inativos, auditoria das alterações e impacto de mudar a unidade quando já existe histórico. Se a edição for aprovada, especificar testes para permissões por estabelecimento, concorrência, valores inválidos, códigos duplicados e preservação integral dos movimentos existentes. Não alterar retroativamente movimentos históricos. |
| T113 | Confirmar que falhas Web Push não afetam operações de stock | Pendente de execução | Numa cópia isolada, provocar separadamente falhas na leitura da configuração VAPID, consulta de subscrições, envio HTTP e remoção de subscrição expirada. Em cada caso, confirmar que o movimento de stock, o registo histórico e a auditoria permanecem confirmados, que a resposta do painel/API continua a indicar sucesso e que o erro secundário fica registado no log. Confirmar também o comportamento normal sem chaves VAPID e sem subscrições. |
| T114 | Validar contrato Android da consulta de stock do colaborador | Pendente de execução | Executar Gradle Sync e compilação da aplicação; testar resposta com produto encontrado, produto inexistente e categoria nula. Confirmar que os campos código, nome, categoria, unidade, quantidade, mínimo e `stock_baixo` são interpretados corretamente, que a consulta não depende de ID interno e que os modelos da gestão de stock da gerência continuam a receber o ID e código de barras necessários para movimentos. |

| R77 | Validação estrita dos campos de texto na gestão de stock | Implementado por revisão estática; execução pendente | A API de gerência rejeita valores que não sejam texto nos campos de pesquisa, nome, código de barras, categoria e unidade, em vez de os converter implicitamente para a string `Array`. O painel Web aplica a mesma validação à criação de produtos e rejeita tipos inválidos no tipo de movimento e na observação. A criação de produtos na Web e na API rejeita também caracteres de controlo no código de barras, alinhando-se com a consulta do quiosque. A API de movimentos também rejeita observações que não sejam texto. A consulta de stock do quiosque rejeita códigos de barras que não sejam texto. A pesquisa Web ignora valores de query que não sejam texto. Não foram alteradas regras de negócio, permissões ou dados existentes. |
| T115 | Tipos inválidos nos campos de stock | Pendente de execução | Enviar à API JSON com arrays e números nos campos nome, código de barras, categoria e unidade e confirmar HTTP 422 sem criar produto, movimento ou auditoria; testar também códigos de barras com caracteres de controlo na Web e na API. Enviar `q` como array e confirmar HTTP 422; enviar `codigo_barras` como array à consulta do quiosque e confirmar HTTP 422. No painel, submeter campos de criação como arrays e confirmar mensagem de validação sem persistência; testar tipo de movimento e observação como arrays tanto no painel como na API; confirmar que valores textuais válidos e campos opcionais vazios continuam a funcionar. Repetir pesquisa Web com `q` não textual e confirmar que a página não gera avisos PHP. |

| R78 | Validação de tipos nos movimentos e quantidades de stock | Implementado por revisão estática; execução pendente | A API de movimentos exige `movimento_tipo` textual e rejeita quantidades que não sejam string, inteiro ou decimal. A API de criação de produtos aplica a mesma validação aos campos numéricos de quantidade inicial e mínimo, rejeitando booleanos, arrays, objetos e null. O painel valida a ação, o ID do produto e os valores numéricos recebidos nos formulários, evitando conversões implícitas de arrays. Mantém-se a aceitação de valores numéricos em formato textual nos formulários e na API. |
| T116 | Tipos inválidos em movimentos e quantidades de stock | Pendente de execução | Enviar à API de movimentos `movimento_tipo` como array, número, booleano e null; enviar `quantidade` como array, objeto, booleano e null; confirmar HTTP 422 sem iniciar transação nem alterar stock/histórico. Na criação de produtos, testar quantidade inicial e mínimo com arrays, objetos, booleanos e null (mínimo opcional), confirmando rejeição adequada e ausência de persistência. No painel, submeter `acao`, `produto_id` e campos numéricos como arrays e confirmar resposta controlada sem avisos PHP nem alterações na BD. Repetir casos válidos para garantir compatibilidade com formulários HTML e clientes Android. |

| R79 | Auditoria das rotas que alteram o stock atual | Revisão estática concluída; validação SQL pendente | Na revisão dos fluxos de stock, as únicas atualizações de `stock_produtos.quantidade` encontradas são o painel Web e a API de movimentos. Ambos bloqueiam o produto ativo do estabelecimento com `SELECT ... FOR UPDATE`, calculam o movimento pela função comum, atualizam a quantidade e inserem o histórico e a auditoria na mesma transação. A criação de produto insere a quantidade inicial e, quando positiva, o movimento inicial na mesma transação. A rota do quiosque é apenas de consulta. Não foi encontrada outra rota aplicacional de alteração direta da quantidade. Isto não impede alterações SQL externas ou manuais, que continuam fora do controlo destas rotas e podem ser detetadas parcialmente pela auditoria R72. |
| T117 | Confirmar exclusividade dos fluxos de escrita de stock | Revisão estática ampliada concluída; validação SQL pendente | Na branch candidata, foi consultada a árvore completa e pesquisadas as referências de stock nos endpoints da API, páginas do painel, módulos comuns, utilitários, scripts SQL e ficheiros Kotlin. A revisão confirma os dois fluxos de movimento já identificados (painel Web e API de gerência), a criação inicial de produto e a consulta read-only do quiosque. Os restantes endpoints, páginas e utilitários não revelaram outros pontos de escrita de `stock_produtos.quantidade`; `verificar_ambiente.php` limita-se a verificar a existência das tabelas. Esta análise estática não substitui a execução de R72 nem exclui alterações SQL manuais ou externas. Executar R72 numa cópia da BD antes e depois de entradas, saídas, desperdícios, ajustes, desativação e tentativas rejeitadas. |

| R80 | Propagação de sessão inválida na consulta Android de stock | Implementado por revisão estática; execução Android pendente | Quando a consulta de stock do colaborador recebe HTTP 401 ou 403, a atividade termina e devolve ao ecrã principal um resultado explícito de sessão inválida. O ecrã principal limpa a sessão cifrada do quiosque e regressa ao fluxo de autenticação, em vez de manter um token inválido. Os botões de consulta também só voltam a ficar ativos quando existe token local. Não foram alteradas permissões da API nem regras de negócio. |
| T118 | Validar expiração e revogação de sessão na consulta Android de stock | Pendente de execução | Com a aplicação Android, iniciar sessão de colaborador e consultar um código válido; confirmar o funcionamento normal. Repetir com token expirado (HTTP 401) e com colaborador desativado ou sessão sem autorização (HTTP 403); confirmar que a atividade de consulta fecha, que o ecrã principal limpa a sessão guardada, regressa ao início de sessão e não permite novas consultas até autenticação válida. Confirmar também que erros de rede e respostas HTTP não relacionadas com autorização não terminam a sessão. Executar Gradle Sync, compilação e testes de regressão no dispositivo de integração. |

| R81 | Distinguir sessão expirada de falta de autorização na gestão Android de stock | Implementado por revisão estática; execução Android pendente | A gestão Android de stock limpa a sessão de gerência apenas perante HTTP 401. Uma resposta HTTP 403 apresenta a mensagem devolvida pela API, mas preserva a sessão, porque pode representar falta de acesso ao estabelecimento ou à operação e não prova expiração do token. O logout continua disponível para o utilizador. |
| T119 | Validar respostas 401 e 403 na gestão Android de stock | Pendente de execução | Com uma sessão de gerência válida, provocar HTTP 401 com token expirado e confirmar limpeza da sessão cifrada, remoção do estado do produto e pedido de novo login. Provocar HTTP 403 por falta de acesso ao estabelecimento/operação e confirmar que a mensagem é apresentada sem apagar a sessão; confirmar que as operações continuam bloqueadas pelo servidor e que o logout manual funciona. Repetir com respostas 422 e 404 para confirmar que não terminam a sessão. Executar Gradle Sync, compilação e testes de regressão. |


| R82 | Tratamento de mensagens de erro nulas no Android e definição da validação SQL | Implementado por revisão estática; validação Android/SQL pendente | O parser Android da mensagem de erro de stock verifica `JsonNull` antes de aceder a `asString`, evitando uma exceção secundária quando `mensagem` é nula. Foi acrescentado T120 para registar versões MySQL/MariaDB e validar instalador, migração, índices, collation, chaves estrangeiras compostas, comparação binária e bloqueios transacionais. A compatibilidade não é considerada validada até os testes serem executados nas versões efetivamente suportadas. |
| R83 | Revisão transversal das referências e pontos de entrada de stock | Concluída por análise estática da branch candidata | A árvore Git foi consultada sem truncagem. A pesquisa abrangeu as rotas da API, páginas PHP do painel, módulos comuns, utilitários, scripts SQL, ficheiros Kotlin e documentação funcional. Não foram identificados novos pontos aplicacionais de escrita além da criação de produto e dos movimentos no painel/API já documentados; a rota do quiosque é de consulta e o utilitário de verificação apenas confirma a existência das tabelas. As referências adicionais encontradas são de apresentação, documentação, testes ou auditoria read-only. Não foram executados testes de integração, SQL ou Android nesta revisão. |
| R87 | Consistência documental entre requisitos, casos de uso, relatório, plano, esquema e testes | Concluída por revisão estática | Alinhados RF-13/RF-15/RF-23 e UC-04/UC-06 com R64/R67; corrigidas as descrições de pausas legadas e de picagens pendentes; atualizados o relatório, o plano, a preparação para defesa, o guia de estudo e a auditoria académica quanto às sessões Android cifradas, à limitação por IP e ao fluxo de picagens; sincronizada a contagem de 18 tabelas no instalador, relatório e checklist; acrescentada `limites_tentativas_ip` ao diagrama ER; atualizados T17/T81 e clarificado o resultado histórico R05; revistos os exemplos de stock da documentação API contra os campos e valores aceites pelo código. Revisão exclusivamente documental/estática, sem execução de testes funcionais ou de integração. |
| R88 | Consistência dos contratos API e dos procedimentos de migração | Concluída por revisão estática | Comparados métodos, ações, campos, validações e respostas dos endpoints com `documentacao/api.md`; detalhadas as regras de validação de stock, incluindo quantidade inicial zero sem movimento inicial, precisão mínima de movimentos e HTTP 201/409; corrigidas mensagens de ação inválida em turnos e trocas; documentados os limites HTTP 405/429 e distinguido o limite por IP do login de gerência do bloqueio por PIN no quiosque. `documentacao/instalacao.md` passa a enumerar as seis migrações incrementais existentes e a distinguir a migração de collation da criação das tabelas de stock. Checklist UA alinhada; removido de `documentacao/api.md` o caminho de produção da UA que ainda não foi confirmado pelo alojamento. Sem execução de pedidos Bruno, testes HTTP ou SQL. |
| T121 | Contrato HTTP e validação dos endpoints de gerência de stock e assiduidade | Pendente de execução | Executar pedidos Bruno/HTTP contra uma BD descartável: métodos não permitidos devolvem 405 JSON; criação de produto com quantidade inicial zero não cria movimento; quantidade inicial positiva cria movimento `entrada_stock`; código de barras duplicado devolve 409; tipos inválidos e quantidades inválidas devolvem 422; movimento normal exige pelo menos 0,001 após arredondamento; ajuste aceita zero; saída/desperdício que tornem o stock negativo devolvem 409; movimento bem-sucedido devolve 201 e stock final; verificar isolamento por estabelecimento e ausência de ID interno na consulta do colaborador. Confirmar também as ações de assiduidade e as mensagens de ação inválida de turnos/trocas. |
| R89 | Validação estrita dos identificadores positivos recebidos pela API | Implementado por correção técnica; verificação isolada da regra PHP | `positivo_inteiro()` rejeita booleanos, floats, arrays e outros tipos antes de chamar `FILTER_VALIDATE_INT`, que em PHP converteria `true` em `1`. Os endpoints que usam o helper foram rastreados na candidata. Foi executada uma verificação PHP isolada da expressão de validação, não uma bateria de testes da aplicação. |
| T122 | Rejeitar tipos ambíguos nos identificadores da API | Pendente de execução | Nos endpoints que usam `positivo_inteiro()`, confirmar que inteiros positivos JSON e strings decimais positivas aceites continuam a funcionar; `true`, `false`, floats como `1.0`, arrays, objetos, `null`, zero, negativos e strings não canónicas como `01`, `+1` ou ` 1` devolvem HTTP 422. Repetir para IDs de produto, turno, colaborador, picagem, notificação e pedido de troca. |
| R90 | Corrigir a contagem do limite de autenticação por IP | Implementado por revisão estática | A API e o painel Web incrementavam o contador por IP antes de validar as credenciais, pelo que logins válidos também consumiam tentativas e podiam bloquear utilizadores atrás de NAT. A contagem foi movida para o ramo de autenticação rejeitada nos dois fluxos. O limite mantém-se em 20 falhas numa janela de 15 minutos, com bloqueio de 15 minutos. Não foram executados testes HTTP, concorrentes ou de integração. |
| T123 | Limite por IP conta apenas autenticações rejeitadas | Pendente de execução | No painel Web e na API, executar pelo menos 20 logins válidos a partir do mesmo IP e confirmar que não é ativado o bloqueio; executar 19 falhas e confirmar que a tentativa seguinte ainda é processada; executar a 20.ª falha e confirmar bloqueio por 15 minutos; confirmar HTTP 429 e `Retry-After: 900` na API, aviso equivalente no Web, que contas inexistentes contam, que o contador é partilhado entre Web/API e que outro IP permanece independente. Confirmar também que um login válido não apaga falhas anteriores nem o bloqueio de outro IP. |
| R91 | Auditoria estática dos controlos de autenticação e autorização da API | Concluída por revisão estática | Revistos os 7 endpoints de gerência e 8 endpoints do quiosque: as rotas de gerência exigem papel `gerente` e confirmam a associação ativa a empresa/estabelecimento; as rotas de colaborador exigem papel `colaborador`, chave de dispositivo correspondente ao JWT e colaborador/empresa/estabelecimento ativos; as rotas de listagem e início de sessão do quiosque exigem chave de dispositivo e estabelecimento configurado. A revogação de dispositivo é verificada em cada pedido, incluindo sessões já emitidas. Não foi identificada uma rota de escrita sem o controlo de perfil esperado. Revisão estática, sem testes HTTP ou de isolamento multiempresa. |
| T124 | Autorização por perfil, empresa, estabelecimento e dispositivo | Pendente de execução | Para cada endpoint de gerência, testar token ausente, expirado, de colaborador, gerente desativado, empresa/estabelecimento desativado e gerente sem associação ao estabelecimento; confirmar 401/403/503 conforme o caso e ausência de alterações. Para cada endpoint de colaborador, testar token de gerente, colaborador desativado, empresa/estabelecimento desativado, chave de outro tablet, dispositivo revogado e dispositivo de outro estabelecimento; confirmar que apenas o próprio colaborador e estabelecimento são acessíveis. Testar também a listagem de colaboradores e o login com dispositivo não registado/revogado. Repetir tentativas de escrita e confirmar que nenhuma rota de consulta altera dados. |
| R92 | Consistência da configuração obrigatória do estabelecimento do quiosque | Corrigida documentalmente | O código `configurado_quiosque_estabelecimento_id()` rejeita `null` ou ID inválido com HTTP 503; a documentação API ainda dizia que era escolhido o primeiro estabelecimento ativo. A descrição foi corrigida para exigir configuração explícita, alinhada com `configuracao.exemplo.php` e `documentacao/instalacao.md`. |
| T125 | Configuração explícita do estabelecimento do quiosque | Pendente de execução | Com `app.quiosque_estabelecimento_id = null`, confirmar HTTP 503 e `quiosque_nao_configurado` nos endpoints de listagem e início de sessão; com ID inexistente/inativo ou empresa inativa, confirmar a mesma rejeição; com ID válido, confirmar que a lista e o login só incluem colaboradores desse estabelecimento. Repetir com dispositivos registados noutro estabelecimento e confirmar rejeição. |
| T120 | Compatibilidade do esquema e das consultas de stock com MySQL/MariaDB | Pendente de execução | Registar o resultado de `SELECT VERSION(), @@version_comment, @@sql_mode, @@default_storage_engine` no ambiente de integração. Numa base de dados descartável, importar o instalador completo e executar a migração de código de barras apenas numa cópia preparada para migrações; validar criação das chaves estrangeiras compostas, índice único por estabelecimento/código, collation `utf8mb4_bin`, comparação exata com maiúsculas/minúsculas, consultas `CAST(... AS BINARY)` e movimentos concorrentes com `SELECT ... FOR UPDATE`. Repetir em cada versão MySQL/MariaDB que venha a ser oficialmente suportada e registar a versão exata. Não executar na base de dados da UA sem autorização. |


| R93 | Normalização e confiança dos proxies na deteção de HTTPS | Corrigido por revisão estática; verificação isolada executada | A deteção de HTTPS encaminhado comparava literalmente o endereço remoto com a lista de proxies, embora a validação de configuração aceitasse espaços exteriores e o resolvedor de IP já normalizasse endereços. Foi extraída a verificação para `pedido_https_atraves_proxy()`, que normaliza IPv4/IPv6, remove espaços exteriores e só aceita o valor isolado `https` quando `REMOTE_ADDR` corresponde a um proxy configurado. A ligação direta HTTPS continua a ter prioridade. Uma verificação isolada em PHP 8.4.24 passou os quatro cenários: espaços na configuração, equivalência IPv6, origem não confiável e cadeia de protocolos. Não foi executada a aplicação completa nem validado um proxy/IIS real. |
| T126 | HTTPS encaminhado e confiança dos proxies | Pendente de execução | Executar `php utilitarios/testar_configuracao.php` e confirmar os quatro cenários automatizados. Num ambiente de integração com proxy real, confirmar que HTTPS encaminhado por IP configurado ativa o cookie Secure em desenvolvimento e o HSTS em produção; confirmar que HTTP encaminhado não ativa esses sinais, que um IP não configurado não pode forçar HTTPS através de `X-Forwarded-Proto`, que IPv4/IPv6 equivalentes são reconhecidos e que a ligação HTTPS direta continua funcional. Repetir no IIS/UA apenas com configuração aprovada, sem alterar a base de dados. |


| R94 | Aplicação consistente de HSTS no painel e na API | Corrigido por revisão estática; teste HTTP pendente | O painel já enviava `Strict-Transport-Security: max-age=31536000` quando a aplicação está em produção e reconhece o pedido como HTTPS. O arranque comum da API não enviava o cabeçalho, pelo que a política dependia de o cliente visitar primeiro uma página do painel. O arranque da API foi alinhado: todas as rotas que o utilizam passam a emitir o mesmo HSTS apenas em produção e quando HTTPS é confirmado diretamente ou através de proxy confiável. Não foi testado num servidor HTTP/IIS real. |
| T127 | Cabeçalho HSTS em respostas Web e API | Pendente de execução | Em produção com HTTPS direto, confirmar `Strict-Transport-Security: max-age=31536000` nas páginas do painel e nos endpoints API, incluindo respostas 200, 401, 405 e 503. Repetir atrás de proxy confiável com `X-Forwarded-Proto: https`. Em HTTP ou com proxy não confiável, confirmar que a aplicação não anuncia HSTS. Validar no IIS real e confirmar que o cabeçalho não é duplicado por configuração do servidor. |


| R95 | Proteção do ficheiro de configuração IIS em alojamento Apache | Corrigido por revisão estática; teste HTTP pendente | O ficheiro `web.config` contém regras de filtragem e cabeçalhos do IIS. Num alojamento Apache, esse ficheiro não é automaticamente tratado como configuração e poderia ser servido como XML. Foi acrescentado à regra `FilesMatch` que bloqueia ficheiros privados no `.htaccess`. No IIS, continua a ser interpretado pelo servidor. |
| T128 | Bloqueio HTTP de web.config no Apache | Pendente de execução | Num ambiente Apache/XAMPP, pedir `/web.config` e confirmar resposta 403, sem conteúdo XML. Confirmar que os restantes ficheiros PHP públicos continuam acessíveis e que os includes locais de `comum/` continuam a funcionar. Repetir com comparação de maiúsculas/minúsculas no nome do ficheiro. |


| R96 | Proteção explícita do web.config no IIS | Corrigido por revisão estática; teste HTTP pendente | O `web.config` é o próprio ficheiro de configuração do IIS e normalmente não deve ser exposto como conteúdo estático. Para não depender apenas do comportamento predefinido do servidor, foi acrescentada a sequência `web.config` a `requestFiltering.denyUrlSequences`, além do bloqueio Apache já registado em R95. |
| T129 | Bloqueio HTTP de web.config no IIS | Pendente de execução | No alojamento IIS de integração, pedir `/web.config` e confirmar que o conteúdo XML nunca é devolvido. Confirmar que o IIS continua a carregar normalmente a configuração e que os restantes recursos públicos e a aplicação funcionam. Registar o código HTTP efetivo e eventuais substatus. |


| R97 | Coerência dos ficheiros necessários para erros personalizados IIS | Corrigido por revisão documental; teste IIS pendente | O `web.config` configura `ExecuteURL` para `403.php` e `404.php`. O guia de instalação já indicava o envio desses ficheiros, mas a checklist de publicação não os enumerava. A checklist foi corrigida para exigir os dois ficheiros, evitando uma publicação com referências IIS sem os respetivos destinos. |
| T130 | Páginas de erro personalizadas no IIS | Pendente de execução | Numa publicação IIS de integração, provocar uma resposta 403 e uma 404 e confirmar que o IIS executa respetivamente `403.php` e `404.php`, preserva o código HTTP original, não revela caminhos físicos nem mensagens PHP/SQL e apresenta uma ligação de regresso válida à aplicação quando esta está instalada numa subpasta. |


### Verificações estáticas da candidata - 03/12/2026

| ID | Verificação | Estado | Resultado obtido |
|---|---|---|---|
| R98 | Limite de revogação das sessões JWT de gerência | Limitação identificada; decisão de segurança pendente | A API emite JWT de gerência com validade configurada (900 segundos no exemplo) e inclui um `jti` aleatório de 128 bits no payload. Em cada pedido valida assinatura, emissor, audiência, expiração e estado ativo da gerência, empresa e associação ao estabelecimento, mas não consulta uma lista server-side de `jti` revogados. Não existe endpoint API de logout/revogação individual; o logout Android elimina a cópia local, mas um token já copiado continua utilizável até expirar, salvo desativação da conta/empresa ou remoção do acesso ao estabelecimento. A revogação centralizada de tablets aplica-se aos colaboradores, não às sessões da gerência. Não foi alterado o código: a escolha entre manter esta janela curta ou introduzir revogação imediata exige definir o impacto de armazenamento/estado de sessão e compatibilidade Android. |

| T131 | Expiração, logout local e revogação efetiva de JWT de gerência | Pendente de execução e decisão | Confirmar em API e Android que o token expira no prazo efetivo devolvido pelo servidor; que o logout elimina a sessão cifrada local e impede a aplicação de reutilizar o token; que um token previamente copiado continua a ser aceite até expirar na ausência de revogação central; que desativar a gerência, empresa ou associação ao estabelecimento bloqueia imediatamente pedidos subsequentes; e que uma falha da BD devolve erro controlado sem conceder acesso. Decidir formalmente se a janela máxima de 15 minutos é aceitável ou se é necessária revogação imediata por sessão. Não usar tokens reais em registos de teste. |

| R99 | Alinhar a validade comunicada ao prazo efetivo do JWT | Corrigido por revisão estática; teste unitário automatizado acrescentado | A emissão do JWT aplicava um mínimo de 60 segundos, mas os endpoints de login da gerência e do quiosque devolviam diretamente o valor configurado em `jwt_validade_segundos`. O Android usa `expira_entrada` para definir a expiração local, pelo que uma configuração inferior a 60 segundos podia fazer a sessão local expirar antes do token ou impedir a sua persistência quando o valor fosse zero/negativo. Foi centralizada a regra em `jwt_validade_segundos_efetiva()`; a emissão e ambas as respostas passam agora a usar o mesmo valor efetivo. Acrescentado `utilitarios/testar_seguranca_jwt.php` com oito cenários de normalização. Não foi executado PHP nesta revisão remota; a execução local e os testes Android continuam pendentes. |

| T132 | Validade efetiva do JWT igual ao prazo comunicado ao Android | Pendente de execução | Executar `php utilitarios/testar_seguranca_jwt.php` e confirmar os oito cenários: configuração ausente/nula, zero, negativa, abaixo do mínimo, igual ao mínimo, acima do mínimo e valor numérico em texto. Em integração, iniciar sessão de gerência e de colaborador com validade configurada abaixo de 60 segundos e confirmar que `expira_entrada` corresponde ao prazo do claim `exp` (60 segundos); repetir com 900 segundos e confirmar 900. No Android, confirmar que a sessão cifrada é guardada e que a expiração local corresponde ao prazo recebido, sem substituir a validação do servidor. Não usar tokens reais em registos de teste. |
| R100 | Margem local de segurança na recuperação de sessões Android | Comportamento identificado por revisão estática; decisão funcional/teste pendentes | Os armazéns cifrados da gerência e do quiosque guardam a expiração local a partir de expira_entrada, mas recusam recuperar uma sessão quando faltam 30 segundos ou menos para essa expiração. Assim, a aplicação pode exigir novo login até 30 segundos antes de o JWT expirar no servidor. Esta margem não prolonga a validade do token nem substitui a validação da API. Não foi alterada porque a remoção da margem ou a sua justificação como política de UX/segurança exige confirmar o comportamento pretendido. |

| T133 | Margem de 30 segundos na recuperação de sessões Android | Pendente de execução/decisão | Nos dois fluxos Android, guardar uma sessão com validade de 60 segundos e testar a recuperação com mais de 30 segundos restantes, exatamente 30 segundos e menos de 30 segundos. Repetir com validade de 900 segundos. Confirmar que a sessão é recuperada apenas acima do limiar atual, que uma sessão rejeitada regressa ao login e que o servidor continua a rejeitar o JWT após o claim exp, independentemente do estado local. Confirmar também o comportamento quando a hora do dispositivo está adiantada/atrasada relativamente ao servidor. Decidir se a margem fixa de 30 segundos é requisito ou se deve ser parametrizada/alterada; não ajustar sem essa decisão. |
| R101 | Persistência confirmada da credencial cifrada do quiosque | Corrigido por revisão estática; teste Android pendente | `ArmazemCredencialQuiosque.save()` usava `SharedPreferences.apply()`, que atualiza a cópia em memória e agenda a escrita em disco sem comunicar o resultado ao chamador. A atividade tratava o retorno normal como confirmação de que a chave do dispositivo ficara guardada. O método usa agora `commit()` e lança erro se a gravação não for confirmada, permitindo que o fluxo existente apresente `chave_nao_guardada` e não avance como se a persistência estivesse garantida. Foi também removida de `ArmazemSessaoGerencia` a associação incorreta entre a invalidação permanente do Keystore e uma alteração do bloqueio seguro: a chave atual não exige autenticação do utilizador. Não foi alterada a política criptográfica nem a gestão de sessões. |

| T134 | Persistência e recuperação da credencial do quiosque | Pendente de execução | Num dispositivo/emulador Android, validar uma chave de dispositivo aceite pela API, fechar a aplicação imediatamente após a gravação e reabri-la; confirmar que a chave é recuperada e que não é solicitada novamente. Simular/forçar falha de `commit()` através de teste isolado do armazenamento e confirmar que `save()` lança erro, a atividade mostra `chave_nao_guardada` e não trata a chave como persistida. Confirmar também que um erro temporário de leitura Keystore preserva os dados cifrados e oferece nova tentativa, enquanto dados corrompidos/incompatíveis são descartados. Não utilizar credenciais reais em logs. |

| R102 | Corrida entre logout do quiosque e pedidos Android em curso | Mitigado no cliente por geração de sessão; validação Android pendente | `AtividadePrincipal` passou a associar os pedidos autenticados e o login a uma geração de sessão. `limparSessao()` incrementa a geração antes de apagar o token e os dados locais; quando uma resposta de uma geração anterior regressa, o callback de sucesso/erro é ignorado. O `finally` de um pedido antigo também não pode desbloquear os controlos de uma sessão mais recente. A sincronização de notificações, que usa uma coroutine própria em vez de `executarPedido()`, valida igualmente a geração, o token e o colaborador antes de publicar avisos. A consulta de colaboradores continua independente da sessão do colaborador, para não ser interrompida por logout. Esta proteção é local: não cancela necessariamente o pedido HTTP nem desfaz uma operação que o servidor já tenha recebido ou confirmado; operações de escrita exigem reconciliação/idempotência própria. `AtividadeConsultaStock` continua a receber token e chave por extras de `Intent` e mantém cópias em memória enquanto a atividade está ativa, pelo que o ciclo de vida desse ecrã permanece incluído nos testes. Alteração revista estaticamente; compilação e reprodução em Android ainda não executadas.
| R103 | Limite de memória na leitura dos pedidos JSON da API | Corrigido por revisão estática; verificação isolada do limite executada | `json_entrada()` lia o corpo completo de `php://input` antes de descodificar JSON, sem limite aplicado pela própria função. A leitura passou a limitar-se a 1 MiB + 1 byte e a devolver HTTP 413 quando o corpo excede 1 MiB, mesmo sem depender de `Content-Length`. Corpos vazios continuam a produzir array vazio e JSON inválido mantém HTTP 400. Foram acrescentados dois cenários de fronteira a `utilitarios/testar_regras.php` e o teste T154. Uma verificação PHP isolada confirmou o limite exato e a rejeição do byte excedente; a execução do utilitário completo e testes HTTP dos endpoints permanecem pendentes. |
| R104 | Indicador correto de repetição após conflito concorrente de idempotência | Corrigido por revisão estática; teste de concorrência pendente | No tratamento de uma colisão da restrição UNIQUE em `stock_movimentos`, a API recuperava o movimento vencedor e validava o hash do pedido, mas chamava o formatador de resposta sem o argumento `repetido=true`. A segunda resposta podia, assim, indicar incorretamente que era um movimento novo, apesar de não duplicar a gravação. A chamada passou a assinalar o movimento como repetido. A correção não altera transações, quantidades ou a chave única. O teste T155 cobre duas requisições simultâneas, reutilização da chave com payload diferente e rollback; não foi executado contra MySQL/MariaDB nesta revisão. |

| T135 | Logout durante pedidos Android e limpeza de dados transitórios | Pendente de execução Android | Num tablet/emulador, iniciar sessão de colaborador e provocar pedidos lentos de estado, horário, notificações e trocas; durante cada pedido, terminar sessão antes da resposta. Confirmar que callbacks antigos não repõem dados nem notificações, que o `finally` antigo não desbloqueia/bloqueia incorretamente os controlos da sessão seguinte e que a sessão cifrada foi removida. Repetir com um login ainda em curso e terminar sessão antes da resposta, confirmando que o login tardio não reabre a sessão. Manter um pedido de lista de colaboradores em curso durante o logout e confirmar que continua a atualizar a lista sem restaurar a sessão terminada. Repetir com erro HTTP, timeout, vários pedidos concorrentes, logout e novo login rápido, rotação/recriação da atividade e encerramento do processo. Na consulta de stock, validar os extras de token/chave, 401/403, fim da atividade e ausência de dados do produto ao regressar ao quiosque. Para pedidos de escrita, verificar separadamente o resultado no servidor: ignorar uma resposta antiga no cliente não prova que a operação remota foi cancelada ou revertida. Não usar credenciais reais em logs.


| R103 | Cancelamento dos avisos locais no logout do quiosque | Corrigido estaticamente; teste Android pendente | `NotificadorTurno` cancela os IDs das notificações de novas mensagens e do lembrete de turno pertencentes ao colaborador. `limparSessao()` chama o cancelamento antes de eliminar a identidade. A proteção R102 complementa esta limpeza: a sincronização de notificações valida geração, token e colaborador após a resposta, impedindo que uma sincronização antiga volte a publicar avisos depois do logout. As preferências de último ID/lembrete são preservadas para evitar repetir avisos já processados. A validação em Android continua pendente.

| T136 | Cancelamento de notificações locais ao terminar sessão | Pendente de execução | Num tablet partilhado, iniciar sessão de um colaborador e provocar uma notificação de nova mensagem e um lembrete de turno. Confirmar que os avisos aparecem com conteúdo genérico; terminar sessão e confirmar que ambos desaparecem da área de notificações. Repetir com outro colaborador e confirmar que o logout de um não cancela os avisos pertencentes a outra identidade. Confirmar que os marcadores de último ID/lembrete persistem e que a sincronização seguinte não volta a notificar itens já processados. Repetir logout enquanto sincronização está em curso para verificar a interação com R102. Teste Android real/emulador pendente.


| R104 | Evitar persistência do PIN no estado da interface Android | Corrigido estaticamente; teste de ciclo de vida pendente | O campo `campoPin` era um `EditText` com `inputType="numberPassword"`, mas não desativava a gravação do estado da vista. O Android pode guardar o texto de campos editáveis para restaurar a interface após recriação da atividade. Foi definido `android:saveEnabled="false"` no campo PIN para impedir que o valor seja incluído nesse estado. A alteração não afeta o envio do PIN à API nem a limpeza já feita após autenticação bem-sucedida. A revisão não encontrou outro campo de PIN no layout principal. Não foi possível confirmar o comportamento em dispositivo/emulador nesta sessão.

| T137 | Não recuperação do PIN após recriação da atividade | Pendente de execução | No Android, introduzir um PIN de teste e provocar rotação/recriação da atividade antes de submeter. Confirmar que o campo PIN fica vazio e que o valor não reaparece após encerramento e restauração do processo. Repetir durante pedido de login, após resposta inválida e depois de autenticação bem-sucedida. Confirmar que código do colaborador pode continuar preenchido conforme a UX, mas que o PIN nunca é restaurado. Verificar também que o PIN não surge em logs, notificações, capturas ou ecrã de aplicações recentes. Teste Android real/emulador pendente.


### R105 - Evitar persistência da palavra-passe da gerência no estado da interface
- A revisão do ecrã Android de gestão de stock encontrou `campoPalavraPasse` como `EditText` com `inputType="textPassword"`, mas sem desativar a gravação do estado da vista. Uma palavra-passe introduzida e ainda não submetida ou rejeitada poderia ser incluída no estado restaurável durante uma recriação da atividade.
- Definido `android:saveEnabled="false"` no campo da palavra-passe, seguindo a mesma proteção aplicada ao PIN do quiosque em R104. O campo continua editável e utilizável no pedido de autenticação; a limpeza após login bem-sucedido e logout mantém-se.
- R105 implementado por alteração estática. Não foi feita compilação nem teste em dispositivo.

### T138 - Não recuperar palavra-passe da gerência após recriação
- Introduzir palavra-passe de teste no ecrã de gestão de stock e provocar rotação/recriação antes de submeter, após falha de autenticação e durante pedido em curso. Confirmar que o campo fica vazio após recriação e que a palavra-passe não reaparece ao restaurar o processo. Confirmar que o login válido continua a funcionar e que a palavra-passe é limpa após sucesso e logout. Testar em dispositivo/emulador Android; pendente.


### R106 - Invalidar produto selecionado quando o código de barras muda
- A revisão do ecrã Android de gestão de stock identificou que a seleção em memória permanecia válida depois de o utilizador editar manualmente o código de barras. O campo podia mostrar um artigo diferente daquele cujo ID seria enviado num movimento.
- O campo passa a invalidar imediatamente o produto selecionado e a quantidade introduzida quando o código muda. Cada nova pesquisa também limpa a seleção e a quantidade antes do pedido, pelo que uma resposta sem resultados ou uma falha de rede não deixa o artigo anterior disponível para movimentos.
- Quando a API devolve HTTP 401, a atividade limpa também o código e a quantidade, além da sessão e da palavra-passe. O HTTP 403 continua a preservar a sessão, conforme R81.
- Alteração implementada por revisão estática; não foram executados Gradle Sync, compilação ou testes Android.

### T139 - Correspondência entre código apresentado e produto movimentado
- Iniciar sessão de gerência, pesquisar um produto A e confirmar os respetivos dados. Alterar manualmente o código para B sem pesquisar; confirmar que a seleção de A é invalidada, a quantidade é limpa e qualquer tentativa de movimento exige nova pesquisa.
- Repetir alterando o código através do leitor de barras. Pesquisar um código inexistente e confirmar que o produto anterior não pode ser movimentado. Simular falha de rede numa nova pesquisa e confirmar o mesmo comportamento.
- Pesquisar A, alterar o código para B e voltar a introduzir A; confirmar que é necessária nova pesquisa antes de movimentar. Confirmar também que um HTTP 401 limpa sessão, código e quantidade, enquanto um HTTP 403 mantém a sessão mas não permite usar uma seleção que tenha sido invalidada.
- Testes Android real/emulador pendentes; não usar dados de stock de produção.


### R107 - Idempotência de movimentos Android após timeout
- A API `POST /api/v1/gerencia/movimentos-stock.php` exige agora `Idempotency-Key` em formato UUID. O hash semântico inclui estabelecimento e gerente autenticados, produto, tipo, quantidade normalizada a três casas decimais e nota.
- A tabela `stock_movimentos` guarda a chave, o hash do pedido e o valor histórico de `stock_baixo`; uma restrição única global impede reutilizar a mesma chave noutro estabelecimento. O resultado original é devolvido em repetições com payload igual (HTTP 200, `repetido: true`); a primeira resposta usa `repetido: false`. O Android distingue o valor histórico da quantidade atual e exige nova pesquisa após replay. A mesma chave com payload diferente é rejeitada com HTTP 409. A repetição não volta a atualizar o produto, a auditoria ou o envio Push.
- A aplicação Android guarda a chave e o payload exato cifrados com Android Keystore antes do primeiro envio. Em timeout, perda de ligação ou resposta 5xx, oferece repetir a mesma operação com a mesma chave. O registo pendente sobrevive a reinício e logout; uma nova operação fica bloqueada enquanto o resultado anterior não for confirmado. A aplicação só limpa o pendente quando recebe um código conhecido de rejeição anterior à gravação; códigos desconhecidos, conflito de chave, falhas de autenticação/autorização e respostas ambíguas preservam a operação.
- A migração incremental `base_dados/instalacao_completa.sql (bloco MIGRACAO_IDEMPOTENCIA_MOVIMENTOS_STOCK)` foi criada e o instalador completo atualizado. A migração ainda não foi aplicada a qualquer base de dados; a ordem de implantação é backup, migração, atualização da API e atualização do Android.
- Implementação revista estaticamente. Não foram executados pedidos HTTP, testes MySQL/MariaDB concorrentes, Gradle Sync, compilação ou testes em dispositivo. R107 está implementado no código candidato, mas a validação integrada permanece pendente.

### T140 - Idempotência de movimentos de stock perante timeout e repetição
- Confirmar que a API rejeita chave ausente/malformada com HTTP 400; aceita UUID válido; devolve o resultado original em repetição sequencial com payload igual e `repetido: true`; mantém `repetido: false` na criação; rejeita payload diferente com HTTP 409; e não cria uma segunda auditoria nem envia Push novamente.
- Com MySQL e MariaDB, executar duas requisições concorrentes com a mesma chave e payload para o mesmo produto e para produtos diferentes. Confirmar exatamente uma linha em `stock_movimentos`, uma alteração de stock e uma resposta lógica reproduzível. Testar colisão concorrente em que uma das requisições recebe erro transitório e repete a mesma chave; verificar que nunca há duplicação.
- Testar chaves diferentes para movimentos intencionais distintos, mesma chave em estabelecimentos diferentes, mesma chave com gerente diferente, alterações de nota/tipo/produto/quantidade, falha/rollback antes do insert, perda de ligação após `COMMIT`, falha do envio Push e preservação do valor histórico de `stock_baixo` mesmo depois de o mínimo do produto mudar.
- No Android, testar persistência cifrada antes do envio, timeout antes e depois do `COMMIT`, repetição manual, reinício forçado, logout/login, token expirado, Keystore indisponível/corrompido, erro 4xx determinístico, bloqueio de nova operação enquanto existe resultado por confirmar e confirmação manual no histórico antes de limpar uma pendência cifrada inacessível. Confirmar que o payload repetido é byte/semanticamente igual e mantém a mesma chave.
- A migração incremental ainda não foi aplicada. Executar primeiro em cópia de base de dados, validar instalador completo e migração, depois testes HTTP, concorrência MySQL/MariaDB e testes Android em emulador/dispositivo. Estado: pendente de execução; a implementação está apenas revista estaticamente.


### R108 - Contrato decimal entre painel Web e API
- A revisão comparativa confirmou que o painel Web usa `stock_numero()`: remove espaços exteriores, aceita vírgula ou ponto decimal, valida finitude e o limite `0..999999999.999`, e só depois arredonda para três casas decimais.
- As rotas API de movimentos e criação de produtos usam `FILTER_VALIDATE_FLOAT`, não convertem vírgula decimal e também verificam o limite máximo antes de arredondar para três casas.
- A diferença de formato é intencional: os formulários HTML do painel aceitam a vírgula decimal habitual na localização portuguesa; o contrato JSON da API usa ponto decimal, conforme a sintaxe JSON. A API também aceita strings numéricas com ponto por compatibilidade, mas não strings com vírgula.
- As rotas afetadas são `POST /api/v1/gerencia/movimentos-stock.php` e `POST /api/v1/gerencia/produtos-stock.php`. Os movimentos Web/API chamam `stock_calcular_movimento()` para o cálculo final; a criação inicial normaliza a quantidade para três casas antes de persistir produto e movimento inicial.
- Decisão documental: manter os dois formatos de entrada distintos e explícitos; não converter vírgulas dentro da API nem remover a aceitação de strings numéricas com ponto nesta revisão. O contrato ficou documentado em `documentacao/api.md`.
- R108 resolvido por decisão/documentação; a validação funcional Web/API continua pendente em T141.

### T141 - Contrato decimal e equivalência de resultados entre Web e API
- No painel Web, testar inteiros, vírgula e ponto decimal, espaços exteriores, notação científica, vazio, texto, negativo, zero, `0.0004`, `0.001`, `999999999.999`, valor acima do limite e valores que arredondem para três casas. Confirmar que a vírgula é normalizada para ponto antes da validação.
- Na API JSON, testar números inteiros/decimais com ponto e strings numéricas com ponto; confirmar HTTP 422 para string com vírgula, texto, vazio, booleano, array, objeto e null. Não exigir que a API aceite a vírgula: o contrato JSON usa ponto.
- Para o mesmo valor representável nos dois canais, confirmar arredondamento a três casas e stock final/histórico equivalentes. Confirmar que ambos verificam o limite antes do arredondamento e que rejeições não alteram produto, movimento ou auditoria.
- Na criação inicial, confirmar atomicidade de produto, movimento inicial (quando positivo) e auditoria. Nos movimentos, confirmar atomicidade de atualização, histórico e auditoria. Testes Web/API com MySQL e MariaDB pendentes.

### R109 - Concorrência e atomicidade dos movimentos de stock
- A revisão estática confirmou que os dois fluxos de escrita de movimentos (painel Web e API) iniciam transação e bloqueiam a linha do produto ativo com `SELECT ... FOR UPDATE` antes de ler a quantidade. A atualização de `stock_produtos`, a inserção em `stock_movimentos` e o registo em `registos_auditoria` usam a mesma ligação PDO e ocorrem antes do `COMMIT`.
- O instalador define `stock_produtos`, `stock_movimentos` e `registos_auditoria` como `InnoDB`. A chave estrangeira composta impede associar um movimento a produto de outro estabelecimento. Para movimentos concorrentes sobre o mesmo produto, o bloqueio de linha serializa a leitura e a atualização, evitando lost updates, desde que a instalação mantenha estes motores e o isolamento transacional esperado.
- A criação de produto também insere produto, movimento inicial (quando a quantidade é positiva) e auditoria na mesma transação. A verificação prévia do código de barras ocorre antes da transação, mas a chave `UNIQUE (estabelecimento_id, codigo_barras)` é a proteção final contra duas criações concorrentes; a segunda inserção deve falhar sem criar registo parcial.
- A condição de stock baixo é avaliada com os valores lidos sob bloqueio e o push é enviado apenas depois do `COMMIT`. Assim, uma única passagem concorrente de acima para abaixo do mínimo não deve originar dois envios pela mesma transição. Como já documentado em R75, falhas do serviço push são secundárias e podem deixar o aviso por entregar; não existe outbox/repetição durável.
- Não foi identificada uma correção de código necessária nesta revisão estática. A confirmação depende de testes reais nas versões MySQL/MariaDB suportadas e da verificação dos motores nas instalações existentes.

### T142 - Concorrência, atomicidade e alertas de stock
- Com duas ligações independentes, iniciar simultaneamente movimentos de entrada/saída/ajuste no mesmo produto. Confirmar que os movimentos ficam serializados, que cada linha tem `quantidade_antes` igual ao stock confirmado pelo movimento anterior, que a cadeia termina no stock atual e que não há lost updates.
- Repetir com movimentos de produtos diferentes e com gerentes distintos do mesmo estabelecimento. Confirmar isolamento por estabelecimento e ausência de bloqueios desnecessários entre produtos diferentes.
- Forçar falha após inserir/atualizar produto mas antes de inserir movimento, e após inserir movimento mas antes da auditoria/COMMIT. Confirmar rollback integral de stock, movimento e auditoria.
- Criar simultaneamente dois produtos com o mesmo código de barras no mesmo estabelecimento. Confirmar que apenas um é criado e que não fica produto sem o respetivo movimento inicial/auditoria. Repetir com códigos iguais em estabelecimentos diferentes, que devem continuar isolados.
- Concorrer a um movimento com a desativação do mesmo produto. Confirmar que a ordem serializada produz um resultado coerente: movimento concluído antes da desativação, ou movimento recusado depois de o produto ficar inativo.
- Testar a passagem simultânea de stock suficiente para stock baixo e confirmar um único disparo lógico da transição. Simular falha/timeout do serviço push depois do `COMMIT`: o movimento deve permanecer confirmado e a falha deve ficar registada, reconhecendo que não existe entrega durável garantida.
- Executar em MySQL e MariaDB nas versões efetivamente suportadas, com duas ou mais sessões concorrentes. Estado: pendente; nesta revisão foi feita apenas análise estática, sem testes SQL ou de integração.


### R110 - Prioridade da correspondência exata na pesquisa de produtos
- A consulta GET de `api/v1/gerencia/produtos-stock.php` combinava código de barras exato e nome parcial, mas aplicava `ORDER BY nome LIMIT 100`. Em estabelecimentos com mais de 100 nomes que contivessem o termo pesquisado, o produto com o código de barras exato podia ficar fora da resposta.
- A consulta passa a ordenar primeiro por `codigo_barras = :codigo_barras_exato` em pesquisas não vazias e só depois por nome. A pesquisa por nome mantém a ordenação alfabética; a pesquisa sem termo continua limitada a 100 produtos.
- R110 implementado por alteração estática. Não foram executados pedidos HTTP nem testes MySQL/MariaDB.

### T143 - Código de barras exato não excluído pelo limite da pesquisa
- Criar numa base de teste mais de 100 produtos cujos nomes contenham o mesmo termo de pesquisa e um produto cujo código de barras seja exatamente esse termo. Chamar o GET de produtos com esse termo e confirmar que o produto de código exato aparece na resposta e é selecionável pelo Android.
- Confirmar que os restantes resultados continuam limitados a 100, que a pesquisa por nome permanece alfabética e que a pesquisa sem termo mantém o limite/ordenação atuais. Repetir com código alfanumérico, maiúsculas/minúsculas e código inexistente.
- Executar testes HTTP e MySQL/MariaDB; teste Android de pesquisa real pendente.


### R111 - Revalidar a atribuição do turno ao criar picagem manual
- Nos fluxos Web e API de criação de picagem em falta, a aplicação lia inicialmente o colaborador do turno, bloqueava a linha desse colaborador e só depois bloqueava/relia o turno. Uma edição concorrente podia reatribuir o turno entre a primeira leitura e o bloqueio, deixando a transação a bloquear o colaborador antigo enquanto prosseguia com o novo.
- Ambos os fluxos comparam agora o colaborador encontrado na leitura bloqueada do turno com o ID usado para adquirir o bloqueio do colaborador. Se a atribuição tiver mudado, fazem rollback e rejeitam a operação com conflito, obrigando a atualizar a lista e repetir. Isto preserva a ordem de bloqueios colaborador -> turno sem continuar com um bloqueio obsoleto.
- R111 implementado por revisão estática nos fluxos Web e API. Não foram executados testes concorrentes ou de integração.

### T144 - Concorrência entre reatribuição de turnos e picagem manual em falta
- Com duas sessões de BD, iniciar a criação de picagem manual para um turno enquanto outra sessão altera a atribuição desse turno para outro colaborador. Forçar a reatribuição entre a leitura inicial do colaborador e a aquisição do bloqueio do turno.
- Confirmar que os fluxos Web e API detetam a diferença entre o colaborador inicialmente lido e o colaborador da linha bloqueada, fazem rollback e não inserem picagem nem auditoria parcial. A resposta deve indicar conflito/necessidade de atualizar a lista.
- Repetir quando a criação da picagem obtém primeiro os bloqueios: a edição do turno deve aguardar e, depois do commit da picagem, ser recusada por já existir picagem. Confirmar que não são criadas duas picagens abertas para o mesmo colaborador e que não há deadlocks persistentes.
- Executar com MySQL e MariaDB nas versões suportadas, através de pedidos Web/API concorrentes. Estado: pendente; nesta revisão foi feita apenas análise estática e alteração do controlo.


### R112 - Precisão do cálculo de horas com pausas
- Os cálculos de horas confirmadas convertiam cada intervalo de pausa em minutos inteiros antes de somar, podendo perder segundos repetidamente e sobrestimar o tempo trabalhado.
- A função comum, o relatório Web e o endpoint API passam agora a somar a duração em segundos, subtrair a pausa real (ou a pausa planeada convertida para segundos) e só depois converter o total líquido para minutos inteiros por truncagem final. Mantém-se o limite mínimo de zero minutos e a distinção definida por `controla_pausas`.
- R112 implementado por alteração estática nos três cálculos. Não foram executados testes PHP, SQL, HTTP ou de integração.

### T145 - Arredondamento único das horas confirmadas
- Criar uma picagem fechada de duração conhecida com duas pausas concluídas de 14 minutos e 30 segundos cada. Confirmar que o desconto corresponde a 29 minutos completos no total, e não 28 minutos por truncagem individual, e que o total líquido é truncado apenas uma vez no fim.
- Repetir com uma pausa de segundos, sem pausas, pausas que totalizem mais de uma hora e com `controla_pausas=0`, confirmando que a pausa planeada em minutos é convertida para segundos sem alteração do resultado esperado.
- Comparar o resultado do painel Web, CSV, API e função `trabalhados_minutos()` para a mesma picagem. Confirmar que os totais nunca ficam negativos e que os registos pendentes continuam excluídos. Executar em MySQL e MariaDB; estado: pendente.


### R113 - Proteção contra fórmulas em células CSV com prefixos de controlo
- A exportação CSV do relatório de horas já prefixava com apóstrofo os valores iniciados diretamente por `=`, `+`, `-` ou `@`. A verificação não abrangia tabulações, mudanças de linha, outros caracteres de controlo ASCII ou espaços de controlo antes do carácter de fórmula.
- A deteção passa a considerar qualquer sequência inicial de caracteres entre U+0000 e U+0020 antes dos indicadores `=`, `+`, `-` e `@`, prefixando esses valores com apóstrofo. A proteção aplica-se aos campos exportados sem alterar os valores numéricos legítimos do relatório.
- R113 implementado estaticamente em `painel/horas.php`. Não foram executados testes de exportação nem testes com Excel/LibreOffice.

### T146 - Neutralização de fórmulas e preservação dos valores CSV
- Preparar colaboradores de teste com código e/ou nome iniciados por `=`, `+`, `-` e `@`; repetir com tabulação, CR, LF, espaço, espaço seguido de indicador de fórmula e combinações de caracteres de controlo antes do indicador.
- Exportar o relatório CSV e confirmar que cada campo textual potencialmente executável é prefixado por apóstrofo, que o separador `;`, o BOM UTF-8 e o escape de campos permanecem válidos e que não há fórmulas executáveis ao abrir/importar no Excel e LibreOffice.
- Confirmar que horas, minutos, contagens e datas mantêm os valores esperados e não são convertidos em texto por esta proteção. Repetir com nomes normais, acentos, aspas, vírgulas, ponto e vírgula e quebras de linha internas.
- Teste de exportação HTTP e validação em Excel/LibreOffice pendentes.


### R114 - Rejeitar filtros de estado inválidos na API de assiduidade
- O GET de `api/v1/gerencia/assiduidade.php` aplicava o filtro `estado` apenas quando o valor pertencia à lista permitida. Um valor inválido era ignorado silenciosamente, devolvendo resultados sem o filtro solicitado.
- Quando o parâmetro `estado` é fornecido e não está vazio, a API valida-o contra os estados suportados e devolve HTTP 422 (`estado_invalido`) se não for válido. Parâmetro omitido ou vazio mantém a consulta sem filtro de estado.
- R114 implementado estaticamente. Não foram executados pedidos HTTP nem testes de integração.

### T147 - Validação do filtro de estado na API de assiduidade
- Consultar a assiduidade sem parâmetro `estado` e confirmar que são devolvidos os registos do período, sem filtro de estado.
- Repetir com cada estado permitido: `aberta`, `em_pausa`, `fechada`, `precisa_revisao` e `anulada`; confirmar que só são devolvidos registos desse estado.
- Enviar `estado` vazio e confirmar que equivale à ausência do filtro.
- Enviar valores desconhecidos, diferenças de maiúsculas/minúsculas, espaços e valores de tipos inesperados; confirmar HTTP 422 e código `estado_invalido`, sem devolver resultados não filtrados.
- Repetir em estabelecimentos distintos e combinar com `colaborador_id` e intervalo de datas. Teste HTTP/MySQL/MariaDB pendente.


### T148 - Internacionalização Android PT/EN
- Configurar o idioma do dispositivo Android para português e abrir a aplicação. Confirmar títulos, campos, botões, mensagens, menus, diálogos e notificações locais em português.
- Alterar o idioma do dispositivo para inglês e repetir os percursos. Confirmar que os recursos de values-en são utilizados sem reiniciar incorretamente o estado da sessão.
- Percorrer todos os ecrãs, incluindo detalhe de colaborador, gestão/consulta de stock, horário, notificações e trocas. Verificar textos dinâmicos, plurais, datas e mensagens de erro.
- A revisão estática encontrou 202 chaves em PT e 202 em EN, sem diferenças entre os conjuntos de nomes. O teste de execução em dispositivo continua pendente.

### T149 - Logótipo, ícone e menu Android
- Instalar a aplicação e confirmar o ícone no launcher e o logótipo no ecrã principal.
- Abrir o menu e confirmar a apresentação das opções de atualização, stock, notificações, trocas, disponibilidade de trocas, logout, chave do tablet e informação.
- Executar cada opção e confirmar que abre o ecrã ou ação correta, respeitando a sessão e as permissões.
- Confirmar que os textos do menu mudam corretamente entre português e inglês. Teste visual e funcional pendente.

### T150 - Detalhe de colaborador
- Carregar a lista de colaboradores a partir da API e selecionar um colaborador.
- Confirmar que o detalhe apresenta o nome e o código correspondentes ao item selecionado.
- Selecionar o colaborador e confirmar o regresso ao ecrã principal com o código correto preenchido.
- Usar Voltar e confirmar que regressa sem alterar a seleção nem iniciar uma sessão. Repetir com lista vazia e resposta de erro. Teste Android/API pendente.

### T151 - Lista JSON, RecyclerView e navegação Android
- Com a chave de tablet válida, obter a lista JSON de colaboradores ativos e confirmar que cada item é apresentado uma única vez na RecyclerView.
- Testar lista vazia, erro HTTP, token/chave inválidos, timeout e ausência de rede. A interface deve apresentar o estado correto e permitir recuperar sem bloquear.
- Atualizar a lista depois de regressar do painel ou do detalhe e confirmar que os dados refletem o servidor.
- Percorrer entrada, saída, consulta de horário, consulta de stock, notificações, trocas, detalhe, menu e logout. Confirmar que o botão Voltar e o regresso do primeiro plano não deixam ecrãs ou sessões inconsistentes.
- Testes de integração e dispositivo pendentes.


### T152 - Registo e autenticação de utilizadores para PAW
- A informação fornecida pelo estudante indica que o docente aceitou o provisionamento administrativo da conta de gerência através de utilitarios/criar_gerencia.php. Arquivar a confirmação existente junto dos documentos de entrega.
- Confirmar se o utilizador normal de teste pedido em PAW deve ser uma conta de gerência com permissões limitadas ou um perfil distinto. Não criar um formulário público de auto-registo sem necessidade confirmada.
- Com as contas de teste autorizadas, validar login, sessão, expiração, logout e permissões.
- Estado: aceitação do provisionamento reportada pelo estudante; falta arquivar a confirmação e validar as contas de teste.


### T153 - Formatação localizada de datas, horas e quantidades no Android
- Configurar o Android em português e confirmar que o horário mensal, as datas de folga, as horas e as quantidades de stock são apresentados no formato esperado para pt-PT.
- Alterar o idioma do dispositivo para inglês e repetir os mesmos percursos. Confirmar que os meses, datas, horas e separadores decimais acompanham o idioma configurado.
- Confirmar que a mudança de formato não altera os valores enviados ou recebidos pela API nem a ordenação cronológica dos turnos.
- A revisão do código substituiu formatos fixos de pt-PT por formatos dependentes do locale do dispositivo. A formatação foi verificada num teste JVM isolado para pt-PT, en-US e en-GB; falta validar na aplicação Android instalada.

### T154 - Limite do corpo JSON da API

Confirmar que pedidos JSON até 1 MiB continuam a ser aceites e que pedidos acima de 1 MiB recebem HTTP 413, incluindo pedidos sem cabeçalho `Content-Length`. Verificar que o servidor lê no máximo 1 MiB + 1 byte antes de rejeitar o pedido e que os restantes erros JSON continuam a devolver respostas controladas. Executar `php utilitarios/testar_regras.php` e validar os dois cenários de fronteira. Testar os endpoints Android principais com os payloads habituais para confirmar que não são afetados.

### T155 - Idempotência concorrente de movimentos de stock

Num ambiente de integração com base de dados descartável, enviar simultaneamente dois pedidos de movimento com a mesma chave UUID e exatamente o mesmo payload. Confirmar que só existe um registo em `stock_movimentos`, que a quantidade do produto é alterada uma única vez e que ambas as respostas representam o mesmo movimento, com `repetido=false` na resposta original e `repetido=true` na resposta recuperada após conflito de chave única. Repetir com a mesma chave e payload diferente, confirmando HTTP 409 e ausência de uma segunda alteração. Verificar ainda que uma falha antes do commit não deixa stock atualizado sem o respetivo movimento. Não executar na base de dados da UA.


### T156 - Concorrência e consistência das trocas de turnos

- Criar dois colaboradores ativos e dois turnos futuros, agendados e sem picagens. Submeter um pedido de troca e enviar duas decisões de aprovação simultâneas para o mesmo pedido, incluindo uma pelo painel Web e outra pela API, quando ambos os percursos estiverem disponíveis. Confirmar que apenas uma decisão é aceite, que os dois turnos são trocados uma única vez e que existe apenas um registo de auditoria/notificações para a decisão vencedora.
- Criar pedidos distintos que envolvam turnos diferentes dos mesmos colaboradores e que, se aprovados em conjunto, provoquem sobreposição. Aprovar em simultâneo e confirmar que o bloqueio dos colaboradores serializa as operações: a segunda decisão reavalia o horário já atualizado e é recusada se criar conflito.
- Tentar criar dois pedidos pendentes que envolvam o mesmo turno, em simultâneo. Confirmar que só um pedido fica pendente e que o segundo recebe conflito, sem duplicar pedidos.
- Executar em paralelo uma aprovação e uma operação de gestão de horário, desativação de colaborador ou picagem para um dos turnos envolvidos. Confirmar que a ordem de bloqueios colaborador -> turno é respeitada, que a aprovação revalida o estado depois de obter os bloqueios e que não há atribuições inconsistentes.
- Repetir com turno iniciado, turno cancelado, colaborador inativo, picagem existente, folga e sobreposição. Confirmar os códigos HTTP/mensagens esperados, rollback integral, ausência de notificações de aprovação e preservação do pedido pendente quando a decisão não pode ser concluída.
- Comparar os percursos painel/trocas.php e api/v1/gerencia/trocas.php para garantir paridade das regras. A lógica de aprovação está atualmente duplicada nos dois percursos; qualquer alteração futura deve ser aplicada e testada em ambos, ou a lógica deverá ser centralizada numa função comum.
- Estado: pendente. A revisão atual foi estática; não foram executados testes concorrentes em MySQL/MariaDB nem testes HTTP.

### R115 - Duplicação da lógica de aprovação de trocas

- A aprovação de pedidos de troca está implementada separadamente em painel/trocas.php e api/v1/gerencia/trocas.php. Os dois percursos incluem bloqueio do pedido, colaboradores e turnos, revalidação dos estados, verificação de picagens, sobreposições e folgas, atualização dos turnos, notificações e auditoria.
- A duplicação aumenta o risco de divergência em futuras correções. Não foi identificada nesta revisão uma diferença funcional que justifique alterar já o comportamento; não centralizar sem primeiro preservar os contratos de resposta da API e o fluxo de formulários/CSRF do painel.
- Mitigação: manter T156 como teste de paridade e, numa refatoração própria, extrair apenas a operação de domínio/transação para uma função comum, deixando cada controlador responsável pela autenticação, validação de entrada e resposta.
- Estado: risco de manutenção identificado; refatoração não iniciada.


### T157 - Concorrência no bloqueio de autenticação da gerência

- Num ambiente de teste isolado, preparar uma conta de gerência ativa com limite de tentativas conhecido. Enviar pedidos de autenticação válidos e inválidos em simultâneo pelo painel Web e pela API, sincronizando-os para que a validação da palavra-passe ocorra em concorrência.
- Confirmar que os dois percursos bloqueiam a linha da conta com `SELECT ... FOR UPDATE`, que cada tentativa inválida é contabilizada sequencialmente e que um login válido não limpa um bloqueio ativado por uma tentativa inválida que já obteve o bloqueio da linha.
- Confirmar que um login válido posterior ao fim do bloqueio repõe o contador e `bloqueado_ate`, atualiza `ultimo_sessao_em` e permite entrar normalmente.
- Repetir com conta inexistente, palavra-passe incorreta, conta já bloqueada, conta sem estabelecimento ativo e limite por IP. Confirmar respostas e auditoria sem revelar se a conta existe.
- Estado: pendente. A correção foi revista estaticamente; não foram executados testes concorrentes em MySQL/MariaDB nem testes HTTP.

### R116 - Corrida entre logins válidos e inválidos da mesma conta

- Antes da correção, o painel Web e a API liam o estado da conta e atualizavam o contador sem manter um bloqueio de linha durante a validação. Um login válido concorrente podia repor `falhadas_sessao_tentativas` e limpar `bloqueado_ate` depois de uma tentativa inválida ter ativado o bloqueio.
- Correção aplicada em `comum/painel.php` e `api/v1/autenticacao/iniciar-sessao.php`: a leitura, verificação da palavra-passe e atualização do contador decorrem numa transação com `SELECT ... FOR UPDATE` sobre a conta, serializando as tentativas para o mesmo gerente.
- Estado: correção integrada na branch candidata; T157 continua pendente de execução concorrente real.


### T158 - Integridade das claims reservadas do JWT

- Num ambiente de teste com configuração válida, emitir um JWT através de `jwt_emitir` passando deliberadamente claims com nomes reservados (`iss`, `aud`, `iat`, `nbf`, `exp` e `jti`) com valores diferentes dos configurados/gerados pelo servidor.
- Decodificar o token com `jwt_descodificar_verificado` e confirmar que os valores efetivos são sempre os definidos pelo servidor: emissor e audiência da configuração, instante de emissão, validade configurada, `nbf` com a tolerância prevista e identificador aleatório gerado pelo servidor.
- Confirmar que claims funcionais não reservadas, como `papel`, `sub`, `empresa_id` e `estabelecimento_id`, continuam presentes e com os valores fornecidos pelo chamador.
- Estado: pendente. A alteração foi revista estaticamente; não foi executado teste automatizado de emissão/descodificação com configuração real.

### R117 - Claims reservadas do JWT podiam ser substituídas pelo chamador

- A emissão construía as claims padrão antes das claims recebidas; como `array_merge` dá prioridade aos últimos valores, uma utilização futura de `jwt_emitir` poderia substituir `iss`, `aud`, `iat`, `nbf`, `exp` ou `jti`.
- Os dois pontos de emissão atualmente identificados fornecem claims internas fixas e não foi encontrada uma entrada HTTP que permita controlar diretamente estes valores. A correção é defesa preventiva e elimina a dependência dessa suposição.
- Correção aplicada em `comum/seguranca.php`: as claims funcionais são combinadas primeiro e as claims reservadas geradas/configuradas pelo servidor são aplicadas no fim.
- Estado: correção integrada na branch candidata; T158 pendente.

### T159 - Movimento de stock pendente associado à identidade de origem

- Iniciar sessão com o gerente A no Android e provocar uma falha de rede depois de enviar um movimento, deixando a operação pendente.
- Terminar a sessão e iniciar sessão com o gerente B no mesmo dispositivo. Confirmar que a aplicação não permite reenviar nem limpar a pendência de A usando a sessão de B.
- Repetir com dois estabelecimentos da mesma empresa, quando existirem contas de teste com esse acesso. A pendência só pode ser retomada pela combinação exata de gerente e estabelecimento que a criou.
- Confirmar que o gerente A consegue retomar a mesma chave de idempotência e que o servidor mantém o registo original sem duplicar a alteração de stock.
- Confirmar que uma pendência antiga, sem identidade de origem, fica bloqueada para reenvio automático e só pode ser limpa depois de consulta explícita do histórico.
- Estado: correção integrada na branch candidata; pendente de compilação Android e teste funcional com duas contas e uma API de teste.

### R118 - Movimento de stock pendente podia ser retomado por outra conta

- A operação pendente era guardada cifrada no dispositivo, mas não incluía a identidade do gerente nem o estabelecimento que a iniciou. Depois de terminar a sessão, outra conta podia ser autenticada e o movimento pendente podia ser reenviado com o novo JWT, alterando a autoria registada no servidor.
- Correção aplicada: a resposta de início de sessão da gerência inclui o estabelecimento; o Android guarda gerente e estabelecimento na sessão cifrada e em cada movimento pendente. O reenvio e a limpeza após confirmação exigem correspondência das duas identidades. Pendências antigas sem estes dados não são reenviadas automaticamente.
- Estado: correção integrada na branch candidata; T159 pendente de compilação e teste Android/API. Não foram executados pedidos reais nem alterada qualquer base de dados da UA.


### T160 - Integridade das subscrições Web Push por estabelecimento

- Numa cópia isolada da base de dados, executar a consulta de pré-validação incluída em `base_dados/instalacao_completa.sql (bloco MIGRACAO_INTEGRIDADE_PUSH_ESTABELECIMENTO)`. Confirmar que todas as subscrições existentes correspondem a uma associação real em `gerentes_estabelecimentos`; se existirem órfãos/incompatibilidades, investigar antes de aplicar a migração, sem apagar ou reassociar dados automaticamente.
- Aplicar a migração e confirmar que uma subscrição só pode ser criada para a combinação gerente/estabelecimento existente em `gerentes_estabelecimentos`.
- Tentar inserir uma subscrição com gerente válido mas estabelecimento ao qual não está associado. Confirmar rejeição pela chave estrangeira.
- Remover uma associação gerente/estabelecimento num ambiente de teste e confirmar que a subscrição correspondente é eliminada por cascata, sem afetar subscrições de outras associações.
- Repetir a subscrição normal através de `painel/subscricao-push.php` e confirmar que o envio de alerta continua restrito ao gerente autorizado para o estabelecimento.
- Estado: pendente. A alteração de esquema foi integrada na branch candidata; não foi aplicada nem testada numa base de dados MySQL/MariaDB.

### R119 - Subscrições Web Push não tinham integridade composta com a associação gerente/estabelecimento

- O esquema anterior tinha duas chaves estrangeiras independentes: uma para o estabelecimento e outra para o gerente. Isso garantia que ambos existiam, mas não garantia ao nível da base de dados que o gerente estava associado àquele estabelecimento.
- O envio de notificações já fazia a validação da associação através de `gerentes_estabelecimentos`, pelo que não foi identificada uma fuga de notificações causada por esta lacuna. O problema era de integridade referencial e permitia guardar combinações incoerentes por outros percursos de escrita.
- Correção aplicada: o esquema completo e a nova migração `base_dados/instalacao_completa.sql (bloco 9)` substituem as duas referências independentes por uma chave estrangeira composta para `gerentes_estabelecimentos(gerente_id, estabelecimento_id)`, com eliminação em cascata quando a associação é revogada. A migração inclui uma consulta de pré-validação e não apaga dados automaticamente.
- Estado: correção integrada na branch candidata; T160 pendente de validação e execução numa cópia isolada da base de dados.


### T161 - Limite do corpo JSON na subscrição Web Push do painel

- Com uma sessão de gerência válida e token CSRF correto, enviar um pedido POST válido para `painel/subscricao-push.php` com corpo inferior a 1 MiB. Confirmar que o registo da subscrição continua funcional e que a resposta mantém o contrato JSON atual.
- Enviar um corpo JSON com exatamente 1 MiB e confirmar que o endpoint não o rejeita por tamanho, desde que o conteúdo seja válido para o endpoint.
- Enviar um corpo com 1 MiB + 1 byte, incluindo quando não existe um cabeçalho Content-Length fiável. Confirmar HTTP 413, mensagem de erro JSON e que o endpoint não tenta descodificar nem guardar a subscrição.
- Enviar corpo inválido abaixo do limite e confirmar HTTP 400. Repetir sem sessão e com CSRF inválido para confirmar que a autenticação e a proteção CSRF continuam a ser verificadas antes da leitura do corpo.
- Estado: pendente. A leitura limitada foi integrada; falta teste HTTP real.

### R120 - Endpoint Web Push lia o corpo JSON sem limite

- `painel/subscricao-push.php` usava diretamente `file_get_contents('php://input')`, ao contrário dos endpoints da API que usam `json_entrada()` e limitam a leitura a 1 MiB + 1 byte. Um pedido autenticado podia, por isso, provocar consumo de memória proporcional ao corpo enviado.
- Correção aplicada: o endpoint lê no máximo `SABORGEST_LIMITE_JSON_ENTRADA_BYTES + 1`, devolve HTTP 413 acima de 1 MiB e mantém o formato JSON de erro esperado pelo JavaScript do painel. A verificação de sessão, método POST e CSRF mantém-se antes da leitura.
- Estado: correção integrada na branch candidata; T161 pendente de teste HTTP.


### T162 - Notificação de turno retirado após reatribuição

- Criar um turno para o colaborador A e confirmar a notificação inicial.
- Alterar o mesmo turno para o colaborador B através do painel Web. Confirmar que A recebe a notificação `turno_retirado` com `turno_id = null`, e que B recebe `turno_atribuido` com o ID do turno.
- Repetir a alteração através de `api/v1/gerencia/turnos.php` e confirmar o mesmo comportamento.
- Confirmar que as notificações de atualização/cancelamento para o colaborador que continua atribuído mantêm a referência do turno.
- Confirmar que a alteração do turno e a criação das notificações continuam na mesma transação.
- Estado: pendente de teste integrado com MySQL/MariaDB e cliente Android.

### R121 - Notificação de turno retirado mantinha referência para turno já reatribuído

- Ao mudar a atribuição de um turno, as duas implementações (painel Web e API) notificavam o colaborador anterior, mas mantinham o `turno_id` do registo que já estava atribuído ao novo colaborador. A notificação antiga ficava assim ligada a um turno que já não pertencia ao destinatário.
- Correção aplicada: as notificações `turno_retirado` deixam de transportar `turno_id`; as notificações do novo colaborador continuam ligadas ao turno. As mensagens e a transação de reatribuição não foram alteradas.
- Estado: correção integrada na branch candidata; T162 pendente de teste integrado.


### T163 - Subscrição Web Push envia a ação esperada pelo endpoint PHP

- Com uma sessão de gerência válida, abrir o painel num browser que suporte Web Push e autorizar notificações.
- Confirmar que o JavaScript envia `acao: "subscribe"`, conforme o contrato de `painel/subscricao-push.php`, e que o servidor responde com sucesso.
- Confirmar que a subscrição fica associada ao gerente e estabelecimento autenticados e que uma segunda ativação não cria duplicados.
- Confirmar que pedidos com a propriedade antiga `action` são rejeitados sem criar ou alterar subscrições.
- Confirmar que a notificação push recebida abre `stock.php` e apresenta a mensagem de stock baixo.
- Estado: correção do nome do campo integrada na branch candidata; falta teste real com browser, serviço Push e MySQL/MariaDB.


### T164 - Transferência de uma subscrição Web Push entre estabelecimentos no mesmo browser

- Registar uma subscrição com o gerente A do estabelecimento A.
- No mesmo browser, terminar a sessão e iniciar sessão com o gerente B do estabelecimento B.
- Ativar novamente as notificações. Confirmar que o mesmo endpoint passa a estar associado ao gerente B e ao estabelecimento B, com as chaves atuais.
- Confirmar que um alerta do estabelecimento A já não envia notificações para esse endpoint e que um alerta do estabelecimento B envia.
- Repetir a mudança entre dois gerentes do mesmo estabelecimento e confirmar que a subscrição fica associada ao gerente autenticado mais recente.
- Confirmar que a chave estrangeira composta continua a rejeitar uma associação gerente/estabelecimento inválida.
- Estado: correção integrada na branch candidata; falta teste integrado com dois estabelecimentos, browser e MySQL/MariaDB.


### T165 - Identificador SHA-256 do endpoint Web Push

- Numa instalação nova, confirmar que `push_subscricoes.endpoint_hash` é obrigatório, ASCII/binário e tem índice único integral.
- Numa cópia da base de dados anterior, executar a pré-validação da migração e confirmar zero duplicados.
- Aplicar a migração e confirmar que cada hash corresponde a `SHA2(endpoint, 256)`.
- Registar uma subscrição e confirmar que o PHP envia `hash('sha256', $endpoint)`, compatível com o hash SQL.
- Confirmar que a mesma subscrição atualiza a associação e as chaves, e que endpoints distintos não colidem apenas por partilharem os primeiros 500 caracteres.
- Estado: código e migração integrados na branch candidata; falta executar em MySQL/MariaDB isolado e validar o fluxo Web Push.


### T166 - Revogação da subscrição Web Push ao terminar sessão

- Num browser com subscrição ativa, terminar sessão e confirmar que o service worker deixa de ter uma subscrição ativa.
- Confirmar que o endpoint é removido do servidor apenas para o gerente e estabelecimento da sessão terminada.
- Confirmar que subscrições do mesmo gerente noutros browsers e de outros gerentes não são removidas.
- Simular falha de rede, falha da API PushManager e endpoint já removido; confirmar que o formulário de logout continua a ser submetido.
- Confirmar que o pedido de remoção exige POST, sessão autenticada e token CSRF válido.
- Estado: integração de logout e remoção seletiva implementadas na branch candidata; falta teste real em browser e MySQL/MariaDB.


### T167 - Contratos entre cliente Android e API PHP

- Confirmar que todos os caminhos declarados em `android/app/src/main/java/com/saborgest/app/ServicoApi.kt` existem na API PHP da branch candidata e que os métodos HTTP coincidem.
- Para cada endpoint usado pelo Android, comparar os campos serializados dos DTO em `ModelosApi.kt` com as propriedades de sucesso/erro produzidas pelo PHP, incluindo nomes JSON, nulabilidade, tipos numéricos, listas vazias e campos opcionais.
- Cobrir login de gerência, login e estado do quiosque, picagens, horário, notificações, trocas, consulta de stock, pesquisa/criação de produto e movimentos idempotentes.
- Confirmar que o envelope comum `ok/dados/erro.codigo/erro.mensagem` é compatível com `RespostaApi<T>` e com a leitura de erros HTTP no Android.
- Testar datas ISO com offset e UTC, valores decimais com três casas, respostas sem turno/picagem, ausência de resultados, token expirado e erros 401/403/409/422/429.
- Estado: revisão estática dos caminhos, métodos, DTO e respostas PHP concluída sem incompatibilidade confirmada nesta amostra. Falta teste automatizado de contratos com respostas reais/fixtures e integração HTTP Android/API.


### T168 - Integridade do estabelecimento nas referências de turno das notificações

- Numa cópia isolada da base de dados, executar a pré-validação de `base_dados/instalacao_completa.sql (bloco MIGRACAO_INTEGRIDADE_NOTIFICACOES_TURNO)`; confirmar zero linhas antes de alterar o esquema.
- Aplicar a migração e confirmar que uma notificação do estabelecimento A não pode referenciar um turno do estabelecimento B.
- Confirmar que uma notificação com `turno_id = NULL` continua a ser aceite, incluindo `turno_retirado`.
- Confirmar que notificações com turno do mesmo estabelecimento continuam a ser criadas e consultadas normalmente.
- Confirmar que um turno referenciado por notificações não pode ser apagado acidentalmente; o fluxo normal deve continuar a cancelar/atualizar o turno sem o eliminar.
- Repetir os testes numa instalação nova criada por `instalacao_completa.sql`.
- Estado: correção integrada no esquema e migração; falta executar em MySQL/MariaDB isolado e testar os fluxos reais de notificação.

### T169 - Resistência do PIN do quiosque a bloqueio abusivo de contas

- Num tablet autorizado, consultar a lista de colaboradores e confirmar que os códigos apresentados permitem identificar as contas disponíveis no quiosque.
- Para uma conta de teste, enviar PINs incorretos até atingir o limite; confirmar o bloqueio temporário e que um PIN correto não o contorna.
- Repetir com várias contas a partir do mesmo tablet e confirmar o comportamento do bloqueio por conta.
- Confirmar se existe limitação adicional por dispositivo/IP no percurso de login do quiosque. A implementação atual aplica o contador e bloqueio por colaborador, mas não chama o limitador partilhado por IP usado no login da gerência.
- Avaliar o risco de um utilizador do tablet provocar bloqueios temporários de outros colaboradores conhecendo os respetivos códigos. Decidir se é necessário um limite independente por dispositivo, sem bloquear inadvertidamente todos os colaboradores de um estabelecimento.
- Estado: revisão estática identificou a ausência de limitação por IP/dispositivo no login PIN; teste de abuso controlado e decisão de política pendentes. Não alterar o limite sem validar o efeito num quiosque partilhado.

### T170 - Isolamento entre estabelecimentos em todos os endpoints da API

- Preparar dois estabelecimentos com gerentes, colaboradores, turnos, picagens, notificações, pedidos de troca e produtos independentes.
- Autenticar gerente e colaborador do estabelecimento A e tentar consultar, alterar, marcar como lidos, aprovar ou movimentar registos do estabelecimento B, incluindo IDs válidos conhecidos e IDs inexistentes.
- Repetir com tokens emitidos antes de desativar o gerente, colaborador, estabelecimento ou associação gerente/estabelecimento; confirmar a rejeição imediata nos endpoints protegidos.
- Confirmar que listas, relatórios, horários, notificações, stock e respostas de erro não revelam nomes, IDs, contagens ou existência de registos do outro estabelecimento.
- Repetir as operações por painel Web e API, incluindo pedidos concorrentes e registos históricos com relações legadas.
- Estado: revisão estática dos 17 endpoints PHP encontrados na branch não identificou uma rota sem autenticação adequada; os filtros por estabelecimento estão presentes nos fluxos consultados. Falta teste de intrusão funcional com duas bases de dados/estabelecimentos e tokens reais.


### T171 - HTTPS obrigatório nos pontos de entrada Web e API em produção

- Configurar uma instalação de teste com ambiente `producao`, `base_url` HTTPS e certificado TLS válido.
- Aceder às páginas Web por HTTP com GET/HEAD e confirmar resposta 308 para o mesmo caminho/query na origem HTTPS definida em configuração, sem confiar no cabeçalho Host do cliente.
- Enviar POST HTTP para o login Web e para os endpoints de autenticação/API. Confirmar resposta 400, sem iniciar sessão, validar credenciais, alterar dados ou consumir o corpo como operação funcional.
- Repetir por HTTPS direto e por proxy confiável com `X-Forwarded-Proto: https`; confirmar funcionamento normal e cabeçalho HSTS.
- Enviar `X-Forwarded-Proto: https` a partir de uma origem não confiável e confirmar que o pedido continua a ser tratado como HTTP.
- Confirmar que o ambiente de desenvolvimento continua a aceitar HTTP local e que os redirecionamentos preservam subdiretórios e query strings.
- Estado: bloqueio de pedidos HTTP em produção integrado nos pontos comuns Web/API e testes unitários de construção do destino acrescentados; falta validação HTTP real no IIS/Apache e através do proxy efetivo.

### T172 - Configuração ausente ou inválida não expõe diagnósticos PHP

- Em ambiente IIS/Apache de teste, remover temporariamente `configuracao.php` e aceder às entradas Web e API. Confirmar que o ambiente assume produção, não apresenta caminhos, stack traces, SQL, segredos ou detalhes internos na resposta e regista os erros apenas no log do servidor.
- Repetir com uma configuração presente mas inválida (por exemplo, segredo JWT insuficiente ou URL HTTP em produção). Confirmar o mesmo comportamento de falha fechada.
- Confirmar que uma configuração válida de desenvolvimento mantém o comportamento local previsto e que uma configuração válida de produção continua a desativar `display_errors` e a ativar `log_errors`.
- Estado: correção integrada em `painel_ambiente()`; falta teste HTTP real com configuração ausente/inválida no IIS/Apache e confirmação dos logs.

### T173 - Métodos HTTP, CORS e proteção dos caminhos internos

- Percorrer os 16 endpoints PHP atualmente existentes em `api/v1/` e confirmar que cada um aceita apenas os métodos declarados pelo respetivo percurso funcional. Para cada método não permitido, confirmar HTTP 405 e cabeçalho `Allow` correto, sem alteração de dados.
- Enviar pedidos `OPTIONS` e pedidos com métodos inesperados aos endpoints da API. Confirmar que não existe negociação CORS permissiva nem cabeçalho `Access-Control-Allow-Origin` que autorize origens externas.
- Em Apache/XAMPP, testar acesso HTTP direto a `/comum/`, `/base_dados/`, `/utilitarios/`, `/documentacao/`, `/configuracao.php`, `/configuracao.exemplo.php`, `.git` e ficheiros com extensões SQL, logs e backups. Confirmar bloqueio sem revelar conteúdo.
- Repetir os testes no IIS/UA e confirmar que `hiddenSegments`, `denyUrlSequences`, `fileExtensions` e os erros 403/404 personalizados são aplicados também quando a aplicação está instalada num subdiretório.
- Confirmar que os includes PHP locais continuam a funcionar apesar do bloqueio de pedidos HTTP às pastas internas.
- Estado: revisão estática dos 16 endpoints e das regras Apache/IIS sem falha confirmada; teste HTTP real nos dois servidores pendente.


### T174 - Redirecionamentos HTTPS, destinos externos e respostas de erro

- Em Apache/XAMPP e IIS, confirmar que os redirecionamentos normais do painel usam apenas destinos internos fixos e que um utilizador não consegue fornecer um parâmetro `return`, `next`, `redirect` ou equivalente para encaminhar a sessão para um domínio externo.
- Testar a função de construção do destino HTTPS com `REQUEST_URI` normal, caminho em subdiretório, query string, valor vazio, caminho sem barra inicial, prefixo `//`, várias barras iniciais e caracteres CR/LF. Confirmar que o domínio/porta vêm exclusivamente de `app.base_url`, que formas ambíguas são reduzidas a `/` e que nunca é emitido um cabeçalho `Location` para outra origem.
- Enviar um cabeçalho `Host` manipulado e valores de `X-Forwarded-Host`/URI manipulados; confirmar que não alteram a origem HTTPS de destino. Repetir com proxy confiável e não confiável.
- Provocar exceções controladas no painel e na API, incluindo falha PDO, e confirmar que a resposta contém apenas mensagem genérica e código HTTP adequado, sem stack trace, caminho físico, SQL, credenciais, tokens ou mensagens internas. Confirmar que os detalhes técnicos ficam apenas nos logs do servidor e que estes não são servidos por HTTP.
- Confirmar que os erros 403, 404, 405, 419, 429 e 500 mantêm o respetivo estado HTTP e não revelam informação interna; verificar também que o conteúdo HTML/JSON corresponde ao tipo de endpoint.
- Estado: revisão estática dos redirecionamentos e handlers de exceção sem falha confirmada; testes unitários de entradas host/URI e testes HTTP de erro continuam pendentes.


### T175 - Proteção CSRF de todos os formulários e operações Web

- Percorrer todos os formulários Web que alteram dados: colaboradores, turnos, folgas, assiduidade/revisões, trocas, stock, dispositivos, logout e início de sessão. Confirmar que cada formulário inclui um token CSRF aleatório da sessão e que o servidor o valida antes de executar qualquer operação.
- Repetir cada operação sem token, com token vazio, token incorreto, token de outra sessão e token antigo após novo login/regeneração da sessão. Confirmar HTTP 419 e ausência total de alterações na base de dados, auditoria, notificações e Push.
- Confirmar que pedidos GET/HEAD não executam ações de escrita e que endpoints de escrita rejeitam métodos diferentes de POST com HTTP 405.
- Para `painel/subscricao-push.php`, testar o cabeçalho `X-CSRF-Token` em falta, incorreto, expirado e válido; confirmar que subscribe/unsubscribe só afetam a subscrição do gerente e estabelecimento autenticados.
- Confirmar que o login cria/regenera o identificador de sessão após autenticação bem-sucedida e emite um novo token CSRF; que um token pré-login não é reutilizável depois da regeneração; e que o logout exige POST + CSRF antes de destruir a sessão e remover o cookie.
- Estado: revisão estática dos controladores Web e formulários consultados não identificou uma operação de escrita sem verificação CSRF; faltam testes HTTP e confirmação de ausência de efeitos na base de dados.

### T176 - Configuração Android, API por ambiente e proteção do diálogo da chave do quiosque

- Compilar a variante Debug com a configuração local e confirmar que o emulador Android chega ao servidor de desenvolvimento através de `10.0.2.2`; confirmar que a configuração de rede só permite HTTP para `10.0.2.2` e `localhost`.
- Instalar a variante Debug num dispositivo físico. Confirmar que `10.0.2.2` não é tratado como endereço do computador anfitrião e que a ligação só funciona depois de configurar um endereço acessível ao dispositivo, com HTTPS ou uma exceção HTTP restrita ao IP de teste.
- Compilar `assembleRelease` e `bundleRelease` sem substituir `SABORGEST_API_BASE_URL`; confirmar que a validação bloqueia a URL HTTP local. Repetir com a URL HTTPS definitiva da API UA, terminada em `/api/v1/`, e confirmar a compilação.
- Com a aplicação instalada, abrir o diálogo de configuração do quiosque e confirmar que a janela do diálogo recebe `FLAG_SECURE` depois de ser apresentada. Tentar captura de ecrã e consultar a miniatura em aplicações recentes; a chave introduzida não pode ser exposta.
- Repetir os testes de login, sessão, logout, picagens, horários, trocas, notificações, consulta e movimentos de stock nas variantes Debug e Release, com a API de teste e depois com o ambiente UA autorizado.
- Estado: corrigida a aplicação tardia de `FLAG_SECURE` ao diálogo (a janela só existe após `show()`). Configuração Gradle e restrições HTTP/HTTPS revistas estaticamente; compilação, rede, captura de ecrã e testes funcionais Android continuam pendentes.
