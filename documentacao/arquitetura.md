# Arquitetura do SaborGest

## Componentes

```text
Gestor/Gerente ── navegador ── HTTPS/sessão PHP ─┐
                                                ├── regras comuns PHP ── PDO ── MySQL/MariaDB
Quiosque Android ─ Retrofit ─ HTTPS/JSON/JWT ───┘
```

### Painel Web

O painel em `painel/` trata do acesso da gerência através de sessões PHP. Cada página verifica a sessão do lado do servidor. Os formulários POST usam token CSRF, as saídas são escapadas com `htmlspecialchars`, e os pedidos à base de dados utilizam PDO/prepared statements. Módulos: visão geral, colaboradores, turnos, picagens/correções, relatório de horas, trocas, gestão de dispositivos do quiosque, caixa de notificações de horário e gestão básica de stock (produtos, movimentos e alertas).

### API REST

A API fica em `api/v1/`, utiliza JSON, respostas consistentes (`ok`, `dados` ou `erro`) e suporta `GET`/`POST`. Os endpoints do quiosque usam JWT de curta duração por colaborador. Os endpoints administrativos usam JWT de gerência para permitir testes de integração com Bruno. O stock mantém operações de criação e movimentação reservadas à gerência, no painel Web e no ecrã Android de gestão. O quiosque Android dos colaboradores dispõe apenas de consulta por código de barras, através de um endpoint próprio que exige a chave do tablet e o JWT do colaborador e limita os resultados ao estabelecimento da sessão.

O JWT é criado e validado em `comum/seguranca.php` com HMAC-SHA256 (`hash_hmac`), sem bibliotecas externas, tal como nas aulas. A chave do tablet é validada contra `quiosque_dispositivos` em cada pedido, pelo que a revogação bloqueia também JWT de colaboradores já emitidos. A app Android não contém o segredo JWT; envia apenas o token emitido após autenticação.

### Dados

- `empresas` e `estabelecimentos` preparam o sistema para separar negócios e lojas.
- `gerentes` e `gerentes_estabelecimentos` definem contas de gerência e lojas autorizadas.
- `colaboradores` mantém o registo e o hash do PIN.
- `turnos` contém o horário previsto, código (M/M2/T/P/CUSTOM), pausa planeada, etiqueta de época e nota de revisão.
- `folgas_colaboradores` guarda as folgas por colaborador/data e impede conflito com um turno agendado.
- `picagens` e `pausas_picagem` contêm a presença e o histórico de pausas reais; o quiosque já não permite iniciar novas pausas, mas mantém a conclusão de pausas antigas e o cálculo histórico.
- `correcoes_picagem` é preservada apenas como histórico legado de alterações antigas; as operações atuais não inserem linhas nesta tabela e usam `registos_auditoria`.
- `turno_troca_pedidos` guarda o pedido e a decisão.
- `registos_auditoria` regista ações importantes sem incluir segredos.
- `stock_produtos` guarda produtos, códigos de barras, unidades, quantidade atual, stock mínimo e estado.
- `stock_movimentos` guarda entradas, saídas, desperdício e ajustes; os movimentos enviados pelo Android também guardam uma chave/hash de idempotência e o indicador histórico de stock baixo, permitindo repetir pedidos sem duplicar alterações.
- `push_subscricoes` guarda subscrições Web Push, se as notificações opcionais forem configuradas.
- `quiosque_dispositivos` guarda o nome, o hash SHA-256 da chave, o estabelecimento, o estado ativo/inativo e a data de revogação de cada tablet. Não guarda a chave original.
- `notificacoes_colaboradores` guarda avisos individuais de turnos e decisões de trocas, com estado de leitura e associação ao estabelecimento/colaborador.

Todos os `DATETIME` operacionais são guardados em UTC. O painel, a API e o Android convertem para o fuso `Europe/Lisbon` ao apresentar as horas. A duração trabalhada é derivada dos registos fechados menos pausas finalizadas; não é armazenado um total redundante que possa ficar desatualizado.

## Decisões deliberadas

1. Sem frameworks no painel Web, conforme a restrição da UC PAW.
2. O MVP inclui gestão básica de stock, por orientação dos docentes. Ficam fora do âmbito os módulos completos de POS/vendas, compras/fornecedores, receitas, consumo automático de ingredientes pela produção, salários e contabilidade.
3. Desativar colaboradores em vez de apagar registos ligados ao histórico.
4. Rejeitar sobreposições na camada de serviço; uma FK ou `UNIQUE` não garante que intervalos temporais não se cruzam.
5. Não confirmar uma picagem no Android até receber uma resposta de sucesso do servidor.
6. Não repetir automaticamente pedidos POST no cliente HTTP, para não duplicar uma picagem após timeout.
7. As correções administrativas exigem motivo e registam auditoria.
8. A validação laboral incluída é deliberadamente baseada em avisos e cobre apenas algumas regras gerais; não substitui IRCT/CCT, contrato, parecer jurídico nem gera ainda o mapa oficial completo referido no artigo 215.º. Ver `conformidade-laboral.md`.


A caixa interna de notificações é consultada pela API do quiosque e apresentada no Android com o canal local `Avisos de turno`. A sincronização depende de uma sessão de colaborador válida; não existe ainda FCM nem entrega push com a aplicação fechada. O lembrete local de 30 minutos só é emitido quando o estado do próximo turno é consultado durante uma sessão ativa.
