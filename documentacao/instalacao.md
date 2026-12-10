# Instalação e configuração

## A. Requisitos

- XAMPP com PHP 8.2 ou superior para testes locais, Apache, MySQL/MariaDB e a extensão `pdo_mysql` ativa. O alojamento previsto da UA utiliza PHP 8.3.3.
- Android Studio com JDK 17, Android SDK Platform 35 e SDK Platform Tools.
- Bruno para testar a API (opcional, mas recomendado).

## B. XAMPP

**Todos os comandos SQL estão agora reunidos em `base_dados/instalacao_completa.sql`.** A secção inicial instala uma base de dados nova e vazia; os blocos de migração e a auditoria de stock estão comentados para impedir execução acidental. Numa base existente, descomenta e executa apenas o bloco cuja pré-condição corresponda ao esquema real. Não executes o ficheiro completo numa base já utilizada.


1. Extrair a pasta `saborgest` para `C:\xampp\htdocs\saborgest`.
2. Abrir o XAMPP Control Panel e iniciar Apache e MySQL. Confirmar que o Apache tem `mod_rewrite` ativo e permite `AllowOverride` na pasta do projeto, para aplicar as regras do `.htaccess`.
3. Abrir `http://localhost/phpmyadmin/`.
4. Criar a base de dados `saborgest` com `utf8mb4_unicode_ci`.
5. Confirmar no phpMyAdmin que a base de dados está vazia. Se já tiver tabelas de uma tentativa anterior ou de uma versão do esquema diferente, não misturar versões: fazer uma exportação de segurança e criar uma nova base de dados local de teste (por exemplo `saborgest_v2`), ajustando `database.name` em `configuracao.php`.
6. Selecionar a base de dados vazia e usar **Importar** para importar o ficheiro completo `base_dados/instalacao_completa.sql`. Este ficheiro cria as 18 tabelas necessárias (12 tabelas principais, 3 de stock/notificações, 1 de limitação de tentativas por IP, 1 de dispositivos do quiosque e 1 de notificações de colaboradores), sem apagar tabelas existentes e sem criar empresas, estabelecimentos, contas de gerência ou dados de demonstração. Se encontrar tabelas com nomes já utilizados, a importação falha deliberadamente. Não é uma migração para uma base de dados criada com uma versão anterior.
7. Copiar `configuracao.exemplo.php` para `configuracao.php`. Para XAMPP padrão, a ligação é `127.0.0.1`, porta `3306`, base `saborgest`, utilizador `root` e password vazia (ajustar se a tua instalação for diferente).
8. Deixar a configuração do quiosque para depois de criar a empresa. O valor `app.quiosque_estabelecimento_id` tem de ser definido explicitamente com o ID mostrado pelo script `criar_gerencia.php`; a aplicação não escolhe um estabelecimento automaticamente.
9. Gerar uma chave JWT aleatória:

   ```bash
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Copiar o resultado para `app.jwt_segredo` em `configuracao.php`. Nunca usar o texto de exemplo como chave final.
10. A versão atual não utiliza dependências PHP externas nem inclui um `composer.json`; não é necessário executar `composer install`.

11. Criar a conta real da gerência pelo terminal (não pelo browser):

    ```bash
    php utilitarios/criar_gerencia.php
    ```

    O script pede nome da empresa, nome do estabelecimento, tipo de negócio, nome de utilizador, email, nome a apresentar e palavra-passe com pelo menos 12 caracteres. Cada execução cria um negócio independente; para outro negócio, executa novamente o script com credenciais únicas. O input da password pode aparecer no terminal, dependendo do ambiente; evita executar o comando em gravações ou partilhas de ecrã.
12. Abrir `http://localhost/saborgest/painel/iniciar-sessao.php` e entrar com a conta criada.
13. Executar `php utilitarios/verificar_ambiente.php` para verificar extensões, dependência JWT, configuração e tabelas.
14. Importar a coleção em `bruno/`, selecionar o ambiente `Local` e seguir `bruno/README.md` para testar a API.
15. Executar `php utilitarios/testar_regras.php` para validar as conversões e predefinições de turnos sem acesso à BD. Depois, executar os testes de `documentacao/testes.md` e registar os resultados reais.

Para uma instalação existente, não importar novamente o instalador completo. Primeiro exportar backup, identificar a versão/esquema real e comparar cada tabela/coluna com os scripts. Aplicar apenas as migrações em falta e compatíveis, uma única vez e após ensaio numa cópia:

- bloco MIGRACAO_TIPO_PICAGEM_MANUAL no ficheiro `base_dados/instalacao_completa.sql`: acrescenta `picagens.tipo_registo`; executar apenas se a coluna ainda não existir.
- bloco MIGRACAO_PREFERENCIA_TROCAS_TURNO no ficheiro `base_dados/instalacao_completa.sql`: acrescenta `colaboradores.aceita_trocas_turno`; executar apenas se a coluna ainda não existir.
- bloco MIGRACAO_QUIOSQUE_DISPOSITIVOS no ficheiro `base_dados/instalacao_completa.sql`: cria `quiosque_dispositivos`; executar apenas se a tabela ainda não existir. Depois, migrar cada tablet antigo em **Dispositivos**, introduzindo a chave que já utiliza; só retirar os hashes antigos de `app.quiosque_dispositivo_chave_hashes` depois de confirmar todos os aparelhos.
- bloco MIGRACAO_NOTIFICACOES_COLABORADORES no ficheiro `base_dados/instalacao_completa.sql`: cria `notificacoes_colaboradores`; executar apenas se a tabela ainda não existir.
- bloco MIGRACAO_LIMITE_TENTATIVAS_IP no ficheiro `base_dados/instalacao_completa.sql`: cria `limites_tentativas_ip`; apesar de usar `IF NOT EXISTS`, validar previamente a estrutura e executar uma única vez.
- bloco MIGRACAO_CODIGO_BARRAS_BINARIO no ficheiro `base_dados/instalacao_completa.sql`: altera apenas a collation de `stock_produtos.codigo_barras` para `utf8mb4_bin`; executar apenas depois de confirmar que as tabelas de stock existem e que a coluna ainda necessita da alteração.
- bloco MIGRACAO_IDEMPOTENCIA_MOVIMENTOS_STOCK no ficheiro `base_dados/instalacao_completa.sql`: acrescenta a chave UUID, o hash do payload, o resultado histórico `stock_baixo` e uma restrição `UNIQUE` global a `stock_movimentos`; executar apenas se a tabela existir e as três colunas/índice ainda não existirem. Fazer backup e ensaiar numa cópia. Aplicar antes de atualizar a API e o Android, porque a API passa a exigir `Idempotency-Key`.
- bloco MIGRACAO_INTEGRIDADE_PUSH_ESTABELECIMENTO no ficheiro `base_dados/instalacao_completa.sql`: substitui as duas chaves estrangeiras antigas de `push_subscricoes` por uma referência composta a `gerentes_estabelecimentos`; executar apenas quando existirem as FKs antigas `fk_push_subscricao_estabelecimento` e `fk_push_subscricao_gerente`. A pré-validação tem de devolver zero linhas.
- bloco MIGRACAO_HASH_ENDPOINT_PUSH no ficheiro `base_dados/instalacao_completa.sql`: acrescenta e preenche `endpoint_hash` com SHA-256 e substitui o índice único por prefixo; executar apenas quando existir o índice antigo `uq_push_endpoint` e ainda não existir `endpoint_hash`. A pré-validação tem de devolver zero duplicados.
- bloco MIGRACAO_INTEGRIDADE_NOTIFICACOES_TURNO no ficheiro `base_dados/instalacao_completa.sql`: substitui a FK simples das notificações por uma FK composta entre turno e estabelecimento; executar apenas quando existirem `fk_notificacao_turno` e `idx_notificacoes_turno`. A pré-validação tem de devolver zero linhas. A nova FK restringe a eliminação de turnos referenciados.


A ordem deve respeitar as dependências do esquema existente. As três migrações de integridade/índice Push e notificações são independentes entre si, mas cada uma só pode ser aplicada se a estrutura antiga indicada existir; não as repetir. Não executar migrações às cegas nem na base de dados da UA sem aprovação explícita. A instalação completa já inclui o esquema final destas alterações numa base vazia; não aplicar as migrações por cima dessa instalação.

### Erro de importação SQL semelhante a `atualizado_por_gerente_id BIGINT ...`

Esse erro normalmente acontece ao executar apenas um fragmento de `CREATE TABLE`. Repetir o processo através do separador **Importar** com `base_dados/instalacao_completa.sql` inteiro, em vez de colar uma linha intermédia no separador SQL. Se as tabelas já foram parcialmente criadas, primeiro verificar o estado e fazer uma cópia de segurança. Não executar `DROP DATABASE` ou apagar tabelas com dados sem confirmação.

## C. Android Studio

O projeto Android já está preparado na pasta `android/`, com Gradle Wrapper, Kotlin, layouts XML e View Binding. **Não precisas de criar outro projeto nem de copiar ficheiros manualmente.**

1. Abre o Android Studio e escolhe **Open**.
2. Seleciona a pasta `android` deste repositório, não a pasta `app` nem a raiz do projeto PHP.
3. Aguarda a sincronização do Gradle. Se o Android Studio pedir para instalar componentes em falta, instala o Android SDK Platform 35 e mantém o JDK 17.
4. O View Binding já está ativo em `app/build.gradle.kts`. O ecrã principal usa `AtividadePrincipalBinding`, gerado a partir de `app/src/main/res/layout/atividade_principal.xml`; a gestão de stock da gerência usa `AtividadeStockBinding`, gerado a partir de `app/src/main/res/layout/atividade_stock.xml`; a consulta dos colaboradores usa `AtividadeConsultaStockBinding`, gerado a partir de `app/src/main/res/layout/atividade_consulta_stock.xml`. Ao alterar os ecrãs, atualiza os XML e usa `binding.nomeDoElemento` no Kotlin. A versão candidata inclui ainda `RecyclerView` para a lista de colaboradores, `AtividadeDetalheColaborador`, menu de quiosque e recursos de idioma em `values/` e `values-en/`.
5. Para o emulador Android ligado ao XAMPP no mesmo computador, a URL predefinida é `http://10.0.2.2/saborgest/api/v1/`. A propriedade está em `android/gradle.properties`.
6. Num telemóvel físico, `10.0.2.2` não funciona. Altera temporariamente `SABORGEST_API_BASE_URL` em `android/gradle.properties` para o IP local do computador, por exemplo `http://192.168.1.100/saborgest/api/v1/`, e confirma que o firewall permite a ligação. **Não publiques o teu IP local nem uses HTTP numa rede pública.** Não faças commit dessa alteração local.
7. Para gerar uma release, passa a URL HTTPS final confirmada por -PSABORGEST_API_BASE_URL=https://dominio-confirmado/caminho/api/v1/. Não uses a URL HTTP do emulador num APK release; a compilação rejeita essa configuração.
8. Seleciona um emulador ou dispositivo no Android Studio e carrega em **Run**. Testa a lista de colaboradores, detalhe, menu, mudança PT/EN, recuperação da sessão do quiosque após fechar/reabrir a aplicação, logout e picagens. Com uma sessão de colaborador, testa também **Consultar stock** por leitura e introdução manual do código; confirma que a consulta não permite movimentos. Por fim, inicia sessão de gerência e testa a gestão de stock e os movimentos.
9. Se mudares a URL da API, volta a sincronizar o Gradle e recompila a aplicação. A sessão do colaborador no quiosque e a sessão de gerência na gestão de stock são guardadas cifradas com AES-GCM e chaves separadas no Android Keystore. A aplicação verifica a validade local do token e remove a sessão após rejeição do servidor; confirma estes percursos com os testes T56-T60.

O repositório inclui `gradlew`, `gradlew.bat` e `gradle/wrapper/gradle-wrapper.jar`. Não é necessário criar um projeto Android novo nem gerar um wrapper manualmente.

## D. Servidor da Universidade de Aveiro

1. Confirmar com o docente/alojamento a pasta Web efetiva do projeto e a URL HTTPS pública correspondente. Não assumir que o caminho inclui uma subpasta chamada projeto; a URL Android e app.base_url têm de corresponder exatamente à pasta publicada.
2. Criar configuracao.php fora do Git com app.ambiente = producao, app.base_url igual à URL HTTPS efetiva do projeto, um segredo JWT aleatório com pelo menos 64 caracteres e as credenciais do utilizador WEB fornecidas pela UA. Nunca usar o utilizador DBO, credenciais partilhadas no chat, nem o segredo local.
3. Confirmar que app.quiosque_estabelecimento_id corresponde ao ID do estabelecimento pretendido. Se ainda não houver uma conta/estabelecimento criado no esquema aprovado, criar primeiro uma conta com o procedimento acordado; não executar o script CLI diretamente no alojamento sem autorização.
4. Enviar por FTP ou SMB as pastas `api/`, `comum/`, `painel/` e os ficheiros `index.php`, `web.config`, `403.php` e `404.php` para a pasta acordada. Os dois últimos são usados pelas páginas de erro personalizadas configuradas no IIS. Não enviar `android/`, `bruno/`, `base_dados/`, `utilitarios/`, `documentacao/` nem `configuracao.exemplo.php`. Não há Composer nem pasta `vendor/`. Colocar `configuracao.php` no caminho privado esperado pela aplicação, através de um canal seguro, e confirmar que a proteção IIS impede o seu acesso por HTTP.
5. Importar/aplicar apenas o SQL aprovado para o esquema real, por phpMyAdmin ou ferramenta autorizada via rede/VPN da UA. Fazer uma cópia de segurança antes e não reaplicar migrações que já tenham sido executadas.
6. Executar php utilitarios/verificar_ambiente.php onde for permitido. Se não for possível executar PHP CLI no alojamento, executar a verificação localmente com uma cópia segura da configuração e validar os endpoints na URL publicada.
7. Testar em HTTPS: abrir a página de início de sessão, autenticar a gerência, criar um colaborador de teste, criar um turno, registar entrada/saída e conferir relatório e stock. Remover os dados fictícios no fim, conforme procedimento aprovado.
8. Gerar a release Android com a URL final confirmada, por exemplo, a partir da pasta android:

    .\gradlew.bat assembleRelease "-PSABORGEST_API_BASE_URL=https://dominio-confirmado/caminho/api/v1/"

    A compilação recusa URLs HTTP para release. Este comando gera uma build não assinada, a menos que seja configurada a assinatura de release.
9. Só considerar a publicação concluída depois de confirmar o funcionamento no IIS e num dispositivo Android real, verificar os logs e testar o restauro da cópia de segurança.

## E. Notificações push

O envio de notificações push está escrito em `comum/notificacoes-push.php`, sem bibliotecas externas: assina o pedido com VAPID (extensão `openssl`) e envia-o com `curl`. A notificação não leva texto; o service worker mostra a mensagem fixa "stock baixo". Gera um par de chaves VAPID (ver `utilitarios/gerar_chaves_vapid.php`) e configura `push_vapid_publica_chave`, `push_vapid_privada_chave` e `push_vapid_assunto` em `configuracao.php`. Nunca publiques a chave privada. O site tem de usar HTTPS e o utilizador tem de autorizar notificações. No iPhone, as notificações web dependem da versão do iOS e podem exigir que o site seja adicionado ao ecrã principal.

## F. Migração da gestão de stock

Numa instalação nova e vazia, as três tabelas de stock e notificações já são criadas por `base_dados/instalacao_completa.sql`. Este instalador não deve ser utilizado numa base de dados existente.

A versão candidata `release/candidato-ua-2026-11` não contém uma migração incremental que crie as tabelas de stock (`stock_produtos`, `stock_movimentos` e `push_subscricoes`) numa base de dados existente. Existem, contudo, migrações incrementais para alterações sobre tabelas de stock já existentes: bloco MIGRACAO_CODIGO_BARRAS_BINARIO no ficheiro `base_dados/instalacao_completa.sql` altera a collation do código de barras e bloco MIGRACAO_IDEMPOTENCIA_MOVIMENTOS_STOCK no ficheiro `base_dados/instalacao_completa.sql` acrescenta a persistência de idempotência a `stock_movimentos`. Ambas pressupõem que as tabelas de stock já existem. As migrações da branch antiga `maintenance/instalador-sql-unico` usam outro esquema, com tabelas em inglês, e não devem ser executadas nesta versão.

Antes de atualizar uma base existente, exportar um backup, confirmar as tabelas e colunas atuais e preparar uma migração específica. Testar essa migração numa cópia da base de dados antes de qualquer execução no alojamento da UA. Não executar o instalador completo nem scripts de outra branch sobre a base remota.

A migração específica bloco MIGRACAO_CODIGO_BARRAS_BINARIO no ficheiro `base_dados/instalacao_completa.sql` não cria as tabelas de stock: apenas altera `stock_produtos.codigo_barras` para `utf8mb4_bin`. A collation anterior `utf8mb4_unicode_ci` tratava diferenças de maiúsculas/minúsculas como equivalentes, enquanto a consulta R68 exige correspondência exata. A alteração alinha a pesquisa e a chave `UNIQUE` com esse comportamento. Aplicar uma única vez, após backup e validação numa cópia; não executar na UA sem aprovação.

A migração bloco MIGRACAO_IDEMPOTENCIA_MOVIMENTOS_STOCK no ficheiro `base_dados/instalacao_completa.sql` também não cria tabelas de stock. Acrescenta três colunas a `stock_movimentos` e uma chave `UNIQUE` global para impedir que a mesma operação lógica seja aplicada duas vezes. A aplicação Android guarda a chave e o payload cifrados antes do envio; a API passa a exigir o cabeçalho `Idempotency-Key`. Aplicar a migração após backup e ensaio numa cópia, antes de publicar a nova API/aplicação. Não executar na UA sem aprovação.


## G. Segredos e cópia de segurança

- `configuracao.php`, tokens JWT, passwords e PINs nunca devem entrar no Git.
- Não guardar PIN nem password em texto simples; usar os formulários/script previstos.
- Antes de uma migração: exportar a BD. Depois, testar o restauro numa BD de teste.
- A pasta `uploads/`, se for usada futuramente, deve respeitar as regras da UA; o MVP atual não precisa de upload.

## H. Sessão, cookies e proxy

- Em `app.ambiente = 'producao'` o cookie de sessão é sempre `Secure`; em desenvolvimento (XAMPP em HTTP) depende do pedido.
- O IIS deve receber os pedidos por HTTPS. Se existir um proxy/balanceador à frente, listar o IP em `app.confiaveis_proxies` (ver `configuracao.exemplo.php`); o cabeçalho `X-Forwarded-Proto` só é aceite desses IPs.
- A política CSP não permite scripts nem estilos inline. A biblioteca ZXing (leitura de códigos de barras) é servida localmente em `painel/recursos/zxing-library-0.21.3.min.js` (versão 0.21.3, licença em `painel/recursos/ZXING-LICENSE.txt`).
- Web Push só aceita subscrições de FCM, Mozilla, Windows e Apple; se o browser usar outro serviço, a subscrição é recusada.

## I. Limitação de tentativas por IP

- O login Web e o login da API partilham um limite independente por IP: 20 falhas numa janela de 15 minutos ativam um bloqueio de 15 minutos. O bloqueio por conta mantém-se como segunda camada.
- A aplicação guarda apenas HMAC-SHA-256 do endereço IP, usando o segredo da aplicação; não guarda o IP em texto simples. A limpeza oportunista remove até 500 registos sem atividade há mais de 30 dias. A rotação do segredo altera os identificadores e deixa os registos antigos sem correspondência.
- Se o IIS receber pedidos diretamente, mantém `app.confiaveis_proxies` vazio. Se existir proxy/balanceador, configura apenas os IPs exatos desses proxies e garante que o proxy acrescenta o endereço observado à direita de `X-Forwarded-For`. A aplicação valida os IPs configurados e percorre a cadeia da direita para a esquerda, ignorando proxies conhecidos. O cabeçalho só é lido quando `REMOTE_ADDR` é um proxy configurado; cabeçalhos enviados diretamente por clientes são ignorados.
- Numa instalação nova, `base_dados/instalacao_completa.sql` cria automaticamente `limites_tentativas_ip`.
- Numa instalação existente, depois de backup e confirmação do esquema, aplicar uma única vez bloco MIGRACAO_LIMITE_TENTATIVAS_IP no ficheiro `base_dados/instalacao_completa.sql`. Não importar novamente o instalador completo, não executar a migração na UA sem aprovação e não aplicar o ficheiro se a tabela já existir.
- A validação funcional deve confirmar 20 falhas entre Web/API a partir do mesmo IP, resposta HTTP 429 na API após bloqueio, bloqueio no formulário Web, isolamento de outro IP e expiração da janela/bloqueio. Ver T68-T69 em `documentacao/testes.md`.