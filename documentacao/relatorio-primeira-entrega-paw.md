# SaborGest - Relatório da primeira entrega de Programação em Ambiente Web

**Unidade curricular:** Programação em Ambiente Web (PAW)  
**Curso:** CTeSP em Desenvolvimento de Software - Universidade de Aveiro / ESAN  
**Estudante:** Leonardo Alves  
**Data:** 10 de dezembro de 2026  
**Estado:** versão de trabalho para revisão antes da submissão.

## 1. Objetivo e âmbito

O SaborGest é um protótipo académico para apoiar a gestão de colaboradores, horários, folgas e assiduidade em pequenos estabelecimentos de padaria, pastelaria e restauração. A aplicação disponibiliza um painel Web para a gerência, uma base de dados relacional e uma API PHP/JSON que também permite a integração com a aplicação Android.

A primeira entrega de PAW incide na aplicação Web, no modelo de dados e na estrutura da aplicação/API. A aplicação Android é um cliente complementar e não substitui a implementação Web exigida pela unidade curricular.

## 2. Modelo e estrutura da base de dados

A solução utiliza MySQL/MariaDB com InnoDB, chaves primárias, chaves estrangeiras, índices e restrições de unicidade. O esquema candidato de instalação define 18 tabelas, organizadas por domínio:

| Domínio | Tabelas |
|---|---|
| Organização e acessos | `empresas`, `estabelecimentos`, `gerentes`, `gerentes_estabelecimentos` |
| Colaboradores e horários | `colaboradores`, `turnos`, `folgas_colaboradores` |
| Assiduidade e auditoria | `picagens`, `pausas_picagem`, `correcoes_picagem`, `registos_auditoria` |
| Trocas de turnos | `turno_troca_pedidos` |
| Gestão de stock | `stock_produtos`, `stock_movimentos` |
| Dispositivos e notificações | `quiosque_dispositivos`, `notificacoes_colaboradores`, `push_subscricoes` |
| Segurança operacional | `limites_tentativas_ip` |

**Relações principais:** uma empresa pode possuir vários estabelecimentos; os gerentes têm associações explícitas aos estabelecimentos; cada estabelecimento agrega colaboradores, turnos, folgas, picagens e produtos; cada colaborador pode receber turnos e registos de assiduidade; cada produto mantém um histórico de movimentos de stock. As notificações são associadas ao colaborador e ao estabelecimento, e os dispositivos Android são registados por estabelecimento.

O diagrama entidade-relação está em `documentacao/diagrama-er.md`. A descrição complementar das entidades, relações e decisões de integridade está em `documentacao/arquitetura.md`. Os horários operacionais são armazenados em UTC e apresentados no fuso `Europe/Lisbon`.

**Nota de implantação:** `base_dados/instalacao_completa.sql` cria o esquema de 18 tabelas apenas numa base de dados nova e vazia. Não deve ser importado sobre uma base existente. A exportação da base institucional `esan-dsg32` analisada para esta preparação contém 17 tabelas e apresenta diferenças de nomes e colunas face ao esquema candidato. Por esse motivo, não foi executada qualquer migração nem se declara a integração com a base institucional concluída. A atualização exige backup, comparação integral e migração incremental validada.

## 3. Estrutura da aplicação Web

A aplicação segue a arquitetura modular trabalhada na unidade curricular, sem recorrer a frameworks que substituam PHP, HTML, CSS e JavaScript.

| Caminho | Responsabilidade |
|---|---|
| `index.php` | Entrada da aplicação e encaminhamento inicial. |
| `painel/` | Interface Web da gerência: autenticação, colaboradores, turnos, assiduidade, horas, trocas, dispositivos e stock. |
| `comum/` | Código partilhado: ligação PDO, segurança, regras de negócio, validação e funções auxiliares. |
| `api/v1/` | Endpoints REST em PHP que respondem em JSON. |
| `painel/recursos/` | CSS, JavaScript, imagens e recursos locais da interface. |
| `configuracao.exemplo.php` | Modelo de configuração; a configuração real é privada e não é incluída no repositório. |

O acesso à base de dados é centralizado em `comum/base_dados.php`, através de PDO. As operações utilizam prepared statements. O painel usa sessões PHP, formulários POST e tokens CSRF; as saídas apresentadas são escapadas. A autorização da gerência é delimitada aos estabelecimentos associados à conta.

A interface utiliza HTML, CSS, JavaScript e Bootstrap local. A aplicação não depende de frameworks PHP como Laravel nem de uma substituição do backend por Node.js ou outra stack.

## 4. Estrutura da API

A API encontra-se em `api/v1/` e utiliza pedidos GET e POST, com respostas JSON estruturadas. Os endpoints estão divididos em três áreas:

| Área | Exemplos | Finalidade |
|---|---|---|
| Autenticação | `POST /autenticacao/iniciar-sessao.php` | Autenticação da gerência e emissão de JWT de curta duração. |
| Gerência | `/gerencia/colaboradores.php`, `/gerencia/turnos.php`, `/gerencia/assiduidade.php`, `/gerencia/horas.php`, `/gerencia/trocas.php`, `/gerencia/produtos-stock.php`, `/gerencia/movimentos-stock.php` | Operações administrativas autorizadas por JWT e limitadas ao estabelecimento. |
| Quiosque | `/quiosque/colaboradores.php`, `/quiosque/iniciar-sessao.php`, `/quiosque/estado.php`, `/quiosque/picar.php`, `/quiosque/horario.php`, `/quiosque/trocas.php`, `/quiosque/notificacoes.php` | Autenticação do dispositivo e do colaborador, picagens e consultas autorizadas. |

Os pedidos protegidos usam `Authorization: Bearer`. Os pedidos do quiosque exigem também `X-Kiosk-Device-Key`. A API valida o dispositivo e a sessão do colaborador, e aplica autorização por estabelecimento. A documentação dos contratos, métodos, parâmetros e respostas está em `documentacao/api.md`.

## 5. Segurança e validação

As medidas implementadas no código incluem passwords e PINs armazenados por hash, sessões PHP, tokens CSRF, prepared statements PDO, JWT HMAC-SHA256, validação de permissões por estabelecimento, limitação de tentativas de autenticação por IP e registos de auditoria. As chaves de dispositivo são guardadas no servidor apenas como hashes; a configuração privada e os segredos não são incluídos no repositório.

Na revisão local da versão candidata foram registadas verificações de sintaxe PHP em 52 ficheiros, verificações de sintaxe em cinco ficheiros JavaScript e 86 verificações através de cinco scripts locais. Estes resultados não equivalem a testes de integração no alojamento da UA.

## 6. Limitações e estado da entrega

- A estrutura de código e a documentação técnica estão organizadas no repositório académico, na branch `entrega-final`.
- A instalação no IIS da UA, o caminho público definitivo e o funcionamento com a base `esan-dsg32` ainda carecem de validação.
- A base institucional não deve receber o instalador completo nem migrações sem backup e validação do esquema.
- Os testes de integração Web/API com a base institucional e a demonstração ponta a ponta ainda não estão concluídos.
- O ficheiro `configuracao.php`, passwords, tokens, chaves de dispositivo e outros segredos são fornecidos/configurados fora do Git.

## 7. Artefactos da primeira entrega

- `relatorio.pdf`: exportação deste relatório após revisão final.
- `app_web.zip`: pacote da aplicação Web, contendo os ficheiros necessários para a instalação, sem configurações privadas, backups, logs ou ficheiros de desenvolvimento.
- `db_dump.sql`: opcional nesta primeira entrega, conforme os requisitos da unidade curricular. A exportação institucional não deve ser apresentada como esquema atualizado enquanto persistirem as diferenças identificadas.
- URL da aplicação e credenciais de teste: devem ser indicados na plataforma de submissão apenas depois de a publicação e a conta de demonstração serem confirmadas.

**Prazo indicado no Moodle para a primeira entrega de PAW:** 21 de dezembro de 2026, às 21:59.

---

Este relatório descreve o estado técnico conhecido da versão candidata. Qualquer teste, publicação ou migração só deve ser dado como concluído depois de executado e verificado no respetivo ambiente.