# Coleção Bruno - SaborGest

## Preparação

1. Abra a pasta `bruno/` como coleção no Bruno.
2. Configure `baseUrl` e os dados de início de sessão da gerência no ambiente `Local`, sem guardar uma password real no repositório.
3. Inicie sessão no painel Web, abra **Dispositivos** e registe um tablet. Para usar a coleção Bruno, copie a chave gerada para `kioskDeviceKey` no ambiente privado. Em instalações antigas, pode migrar a chave existente através do mesmo painel.
4. Duplique `environments/Local.bru` para `environments/Local.private.bru`. Este segundo ficheiro é ignorado pelo Git.
5. Em `Local.private.bru`, substitua `kioskDeviceKey` pela chave original gerada e selecione esse ambiente no Bruno.
6. Nunca coloque a chave original em `Local.bru`, nos pedidos guardados ou no Git.
7. Corra `01 - Início de sessão gerência`; se estiver correto, o token será guardado como `adminToken`.
8. Corra `03 - Criar colaborador de teste`; o ID devolvido será guardado como `employeeId`.
9. Corra `04 - Criar turno de teste`; o ID devolvido será guardado como `shiftId`.
10. Corra `05 - Início de sessão quiosque por PIN`; o JWT do colaborador será guardado como `employeeToken`.
11. Consulte o estado/horário. A entrada só será aceite se o turno já tiver começado ou começar nas próximas duas horas, e ainda não tiver terminado. A saída só pode ser registada depois de existir uma entrada em aberto.

Os pedidos usam o campo `acao` nos corpos POST e a API devolve os dados em `dados`. A coleção foi alinhada com os nomes dos campos e parâmetros dos endpoints atuais.

## Atenção

- Os valores no ambiente são placeholders de desenvolvimento; substitua-os pelos valores locais que criar. `testBarcode` deve corresponder a um produto ativo do estabelecimento de teste.
- O código de colaborador `TESTE001` deve ser alterado se já existir.
- Confirme `testShiftStart` e `testShiftEnd` antes de executar o teste: o início pode estar no passado, desde que o turno ainda esteja a decorrer, ou até duas horas no futuro. O fim tem de continuar no futuro. O servidor guarda os instantes em UTC e a interface apresenta-os em `Europe/Lisbon`.
- `07 - Registar entrada` e `08 - Registar saída` alteram dados. Execute a entrada primeiro, e execute a saída apenas depois de a entrada estar aberta. Não repita pedidos de picagem sem consultar o estado.
- A coleção foi revista estaticamente e inclui validações básicas de resposta. A execução ponta a ponta ainda tem de ser feita com o servidor PHP e uma base de dados MySQL/MariaDB local configurada. Não marques os testes como aprovados antes de executar os pedidos no Bruno.


### Repetir a sequência de testes

O pedido `03-criar-colaborador.bru` usa o código `TESTE001`. O código é único por estabelecimento e o MVP preserva colaboradores desativados; por isso, não repitas a criação com o mesmo código. Para uma nova execução, altera `testEmployeeCode` no ambiente `Local` para um código ainda não utilizado (por exemplo, `TESTE002`) antes de executar o pedido 03. Depois confirma que os pedidos 04–12 usam o novo `employeeId` guardado pelo pedido 03. Usa apenas dados locais fictícios.


## Datas dos pedidos de teste

Antes de executar os pedidos `04`, `07` e `08`, confirma `testShiftStart` e `testShiftEnd` no ambiente `Local`. A entrada só pode ser registada para um turno já iniciado ou que comece dentro das próximas duas horas, e o fim tem de estar no futuro. Usa horas locais com offset explícito (por exemplo `+00:00` ou `+01:00`, conforme a data em Portugal) e uma duração máxima de 18 horas. Se as datas do exemplo já tiverem passado, atualiza-as antes de testar.