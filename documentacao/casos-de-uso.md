# SaborGest - casos de uso principais

**Versão:** 0.2 · **Data:** 20/10/2026 · **Estado:** rascunho para revisão académica.

## Atores

- **Gerente:** utilizador autenticado no painel Web.
- **Colaborador:** pessoa registada e autenticada por PIN no quiosque.
- **Base de dados:** sistema externo ao ator, responsável por persistir o estado.

## UC-01 - Gerir colaboradores

**Ator principal:** Gerente. **Prioridade:** Must.

**Pré-condições:** a gerência tem sessão válida e acesso ao estabelecimento.  
**Fluxo principal:**
1. A gerente abre a área de colaboradores.
2. Consulta ou pesquisa os colaboradores existentes.
3. Para criar um colaborador, introduz código, nome, contactos permitidos, horas semanais contratadas quando conhecidas e PIN inicial.
4. O sistema valida os campos e guarda o PIN como hash.
5. O sistema apresenta confirmação e o colaborador fica disponível para utilização no quiosque.

**Exceções:** código/email duplicado, campos inválidos, utilizador sem autorização ou falha na base de dados.  
**Pós-condições:** registo guardado ou operação recusada sem mostrar segredos.

## UC-02 - Planear turno

**Ator principal:** Gerente. **Prioridade:** Must.

**Pré-condições:** colaborador ativo; gerência autenticada.  
**Fluxo principal:**
1. A gerente abre “Horários”.
2. Seleciona um colaborador, data e código M, M2, T, P ou CUSTOM.
3. Para M/M2/T, o sistema sugere as horas de referência. Para P/CUSTOM, a gerente indica as horas necessárias.
4. Se aplicável, regista início/fim da pausa e uma etiqueta de época como “Natal 2026”.
5. O sistema verifica campos, sobreposições, folgas e alguns critérios laborais.
6. Se surgirem avisos, o sistema pede uma nota de revisão. A nota não substitui a confirmação de legalidade.
7. A gerente guarda o turno e o sistema regista a ação de auditoria.

**Exceções:** fim anterior ao início, turno excessivamente longo, pausa incompleta, sobreposição, folga no período, aviso laboral sem nota ou falha de BD.  
**Pós-condições:** turno guardado e visível no painel/horário, ou operação recusada.

## UC-03 - Registar uma folga

**Ator principal:** Gerente. **Prioridade:** Must.

**Pré-condições:** colaborador ativo; data sem turno agendado.  
**Fluxo principal:**
1. A gerente seleciona o colaborador e a opção F - Folga.
2. Indica a data e, opcionalmente, época/notas.
3. O sistema confirma que não existe turno para o colaborador nesse dia.
4. O sistema grava a folga em `folgas_colaboradores` e regista auditoria.

**Exceções:** já existe um turno nessa data ou a folga já está ativa.  
**Pós-condições:** dia aparece como folga no painel e, para colaborador autorizado, no horário mensal Android.

## UC-04 - Registar entrada/saída no quiosque

**Ator principal:** Colaborador. **Prioridade:** Must.

**Pré-condições:** colaborador ativo, PIN válido e turno elegível.  
**Fluxo principal:**
1. O colaborador seleciona o seu nome/código.
2. Introduz o PIN.
3. O sistema valida o PIN e devolve um token limitado ao colaborador.
4. O quiosque mostra a ação permitida.
5. O colaborador seleciona entrada ou saída.
6. A API valida a situação e grava a picagem.
7. A app só confirma a operação depois da resposta de sucesso do servidor.

**Exceções:** PIN inválido/bloqueado, turno não elegível, entrada duplicada, saída sem entrada aberta ou falha de rede. Se existir uma picagem legada no estado `em_pausa`, a aplicação permite concluir essa pausa antes da saída; o quiosque já não permite iniciar novas pausas.  
**Pós-condições:** picagem registada, ou mensagem clara sem inventar confirmação.

## UC-05 - Consultar horário mensal

**Ator principal:** Colaborador. **Prioridade:** Should.

**Pré-condições:** token válido e permissão `pode_ver_proprio_horario`.  
**Fluxo principal:** o colaborador abre “O meu horário”; a app pede o mês à API; a API devolve só turnos/folgas desse colaborador; a app mostra data, código, horas, época e pausa quando aplicável.  
**Exceções:** token inválido, permissão desativada, mês mal formatado ou erro de rede.  
**Pós-condições:** horário apresentado sem expor turnos de outros colaboradores.

## UC-06 - Completar e aprovar uma picagem pendente

**Ator principal:** Gerente. **Prioridade:** Must.

**Pré-condições:** gerente autenticada e picagem identificada; o registo está aberto ou pendente e ainda não tem hora de saída.

**Fluxo principal:**
1. A gerente consulta as picagens e identifica um registo cuja saída esteja em falta.
2. Indica a hora real de saída e o motivo.
3. O sistema valida a sequência temporal e as pausas legadas associadas e permite preencher a saída apenas uma vez.
4. A picagem fica pendente de revisão quando aplicável; a gerente confirma expressamente as horas reais através da ação de aprovação e indica o motivo.
5. O sistema fecha a picagem sem alterar a entrada ou saída já registadas e guarda a decisão em `registos_auditoria`.

**Exceções:** motivo em falta, registo inexistente, picagem já fechada, saída já preenchida, saída anterior à entrada, pausa legada ainda aberta ou falha de base de dados.

**Pós-condições:** a picagem fica concluída e a decisão é auditável. `correcoes_picagem` permanece apenas como histórico legado e não recebe novas linhas.

## UC-07 - Consultar e exportar horas

**Ator principal:** Gerente. **Prioridade:** Must.

**Pré-condições:** gerente autenticada e período válido.  
**Fluxo principal:** a gerente escolhe o intervalo de datas; o sistema calcula horas confirmadas de registos fechados e identifica pendências; a gerente consulta os resultados ou exporta CSV.  
**Exceções:** intervalo inválido, registos em aberto ou erro de base de dados.  
**Pós-condições:** relatório disponível; não é cálculo salarial nem declaração automática de horas extraordinárias legais.

## UC-08 - Pedir e decidir troca de turno

**Atores principais:** Colaborador e Gerente. **Prioridade:** Should.

**Pré-condições:** turnos existentes e sem picagens incompatíveis com a troca.  
**Fluxo principal:** um colaborador solicita uma troca entre turnos; o pedido fica pendente; a gerente revê e aprova ou rejeita; na aprovação, o sistema revalida sobreposições e altera os dois turnos numa transação.  
**Exceções:** pedido inválido, turnos já picados, sobreposição após troca ou pedido já decidido.  
**Pós-condições:** decisão guardada com auditoria e turnos alterados apenas se a troca for válida.


## UC-09 - Gerir stock

**Ator principal:** Gerente. **Prioridade:** Must para operações básicas de stock; Should para leitura por câmara e alertas push.

**Pré-condições:** gerente autenticada; produto associado ao estabelecimento autorizado; base de dados disponível.

**Fluxo principal:**
1. A gerente abre a área de stock no painel Web ou o ecrã de gestão de stock Android.
2. Pesquisa um produto pelo nome/código ou lê o código de barras, quando a câmara estiver disponível.
3. Para criar um produto, indica designação, unidade, stock inicial, stock mínimo e, se aplicável, código de barras.
4. Seleciona entrada, saída, desperdício ou ajuste da quantidade final e indica a quantidade/motivo aplicável.
5. A API valida autorização, tipo de movimento, precisão decimal e quantidade disponível; grava o movimento e atualiza o stock no servidor.
6. A interface apresenta a quantidade devolvida pela API e permite consultar o histórico atualizado.
7. O painel identifica produtos abaixo do mínimo; as notificações push só funcionam se HTTPS, VAPID e permissões estiverem configurados.

**Exceções:** utilizador sem autorização, código de barras duplicado, dados inválidos, saída/desperdício que torne o stock negativo, quantidade fora da precisão suportada ou falha de rede. Em caso de falha de rede, o utilizador deve confirmar o estado no servidor antes de repetir a operação.

**Pós-condições:** o movimento fica associado ao produto e ao estabelecimento, o histórico é mantido e o stock mostrado no Web e Android converge para o mesmo valor. Testes de aceitação relacionados: T33–T42.

## UC-10 - Consultar stock por colaborador

**Ator principal:** Colaborador. **Prioridade:** Should.

**Pré-condições:** colaborador autenticado no quiosque; tablet autorizado e ativo; sessão associada ao estabelecimento do colaborador.

**Fluxo principal:**
1. O colaborador abre a consulta de stock no ecrã principal do Android.
2. Lê o código de barras com a câmara ou introduz o código manualmente.
3. A aplicação envia o código à API juntamente com a chave do tablet e o JWT do colaborador.
4. A API confirma a autorização atual do dispositivo e do colaborador e procura uma correspondência exata entre os produtos ativos do estabelecimento associado à sessão.
5. A aplicação apresenta o código consultado e, se existir correspondência, o nome, categoria, unidade, quantidade atual e stock mínimo; caso contrário, informa que o produto não foi encontrado.

**Exceções:** código vazio ou inválido, produto inexistente/inativo, colaborador desativado, sessão expirada, tablet revogado, falta de autorização ou falha de rede. A consulta não permite criar produtos, registar movimentos ou alterar quantidades.

**Pós-condições:** nenhuma informação é alterada; o colaborador apenas consulta os dados do produto pertencente ao seu estabelecimento. Testes de aceitação relacionados: T106 e T118.
