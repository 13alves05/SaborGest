# Lista de verificação - alojamento da Universidade de Aveiro

Este guia prepara uma publicação controlada. Não substitui a confirmação do caminho do site, das permissões do alojamento, nem a aprovação de uma migração da base de dados existente.

## 1. Antes de enviar ficheiros

- [ ] Confirmar com o docente/alojamento a pasta física do projeto, o caminho público HTTPS e a versão/extensões PHP disponíveis (PHP 8.3.3, PDO MySQL, cURL, mbstring e OpenSSL, conforme a configuração atual).
- [ ] Fazer uma cópia de segurança do código atual e exportar a base de dados remota.
- [ ] Confirmar a estrutura real da base `esan-dsg32` antes de qualquer SQL. Não assumir que corresponde ao instalador atual: este cria 18 tabelas numa base vazia; uma base existente exige migrações incrementais compatíveis, testadas previamente numa cópia.

## 2. Configuração privada

Criar configuracao.php a partir de configuracao.exemplo.php e manter o ficheiro fora do Git.

- [ ] Definir app.ambiente como producao.
- [ ] Definir app.base_url para a URL HTTPS final confirmada, sem adivinhar se a aplicação fica na raiz ou numa subpasta.
- [ ] Gerar um segredo JWT aleatório com pelo menos 64 caracteres e diferente do usado no XAMPP.
- [ ] Usar apenas as credenciais do utilizador SQL WEB autorizadas pela UA, nunca o utilizador DBO.
- [ ] Confirmar app.quiosque_estabelecimento_id para o estabelecimento criado no esquema aprovado.
- [ ] Manter as chaves VAPID vazias se as notificações push não forem configuradas. Nunca publicar a chave privada.
- [ ] Confirmar que configuracao.php não pode ser descarregado por HTTP; web.config inclui uma regra de bloqueio, mas isso ainda tem de ser testado no alojamento IIS real.

## 3. Ficheiros e dependências

- [ ] Enviar api/, comum/, painel/, index.php, web.config, 403.php e 404.php para a pasta acordada. Os dois ficheiros PHP de erro são necessários porque o web.config encaminha respostas 403 e 404 para essas páginas. Não é necessário enviar android/, bruno/, utilitarios/, base_dados/ ou documentacao/ para a raiz pública do site.
- [ ] Enviar configuracao.php por um canal seguro para a raiz privada do projeto, sem o adicionar ao repositório.
- [ ] Garantir que os caminhos relativos continuam válidos na pasta de instalação e que o servidor IIS aplica o web.config.
- [ ] Não disponibilizar phpMyAdmin, cópias de segurança SQL, ficheiros .env, logs, dependências ou documentação através do site público.

## 4. Base de dados

- [ ] Fazer e guardar a cópia de segurança antes de qualquer alteração.
- [ ] Confirmar o esquema antes de executar qualquer SQL.
- [ ] Numa base de dados nova e vazia, aprovada pelos sTIC/docente, importar uma única vez `base_dados/instalacao_completa.sql` (18 tabelas). Este ficheiro não deve ser utilizado para substituir a base `esan-dsg32` existente.
- [ ] Numa base existente, consultar os blocos `MIGRACAO_*` comentados em `base_dados/instalacao_completa.sql` e aplicar apenas o bloco compatível, após backup e ensaio numa cópia. O ficheiro não cria as tabelas de stock numa base existente. A base `esan-dsg32` exportada apresenta diferenças e não deve receber estes blocos sem migração específica validada.
- [ ] Confirmar as 12 tabelas principais e as 6 tabelas adicionais: `stock_produtos`, `stock_movimentos`, `push_subscricoes`, `limites_tentativas_ip`, `quiosque_dispositivos` e `notificacoes_colaboradores`.
- [ ] Criar ou associar uma conta de gerência e um estabelecimento usando o procedimento aprovado. Não executar scripts CLI no servidor sem autorização explícita.

## 5. Testes mínimos no ambiente real

- [ ] O URL HTTPS responde com a aplicação PHP e não expõe diretórios ou ficheiros privados.
- [ ] Um pedido GET a api/v1/autenticacao/iniciar-sessao.php responde com 405/JSON e indica que o endpoint exige POST; um pedido sem autenticação a um endpoint reservado responde com 401, não com detalhes de PHP/MySQL.
- [ ] Início de sessão de gerência funciona; credenciais incorretas não revelam se existe um utilizador.
- [ ] Criar colaborador e turno de teste, registar entrada e saída no Android e confirmar os resultados no painel Web.
- [ ] Confirmar relatório de horas, permissões por estabelecimento e bloqueio de um JWT depois de desativar a conta ou remover o acesso.
- [ ] Testar criar produto, entrada, saída, desperdício, ajuste e atualização do stock entre Web e Android.
- [ ] Confirmar que o início de sessão continua a funcionar depois de sair e voltar a entrar; verificar logs sem expor segredos.
- [ ] Remover os dados de teste conforme o procedimento aprovado e verificar a cópia de segurança/restauro.

## 6. Release Android

A propriedade do repositório aponta por omissão para o emulador local. Não é uma URL válida para produção. A compilação de release rejeita a URL se não usar HTTPS e um caminho terminado em /api/v1/.

A partir de android/, usar a URL final após confirmação da pasta pública:

    .\gradlew.bat assembleRelease "-PSABORGEST_API_BASE_URL=https://dominio-confirmado/caminho/api/v1/"

Este comando não assina automaticamente o APK. Se for necessária uma APK assinada, configurar a assinatura de release de forma privada no ambiente de build. Nunca guardar passwords/chaves de assinatura no Git.

## Estado da publicação

Até estes passos serem executados, a instalação na UA permanece por validar. Um workflow verde confirma apenas os testes automatizados que foram executados; não confirma as permissões do IIS, a estrutura real da base remota, as credenciais, nem o funcionamento num dispositivo físico.
