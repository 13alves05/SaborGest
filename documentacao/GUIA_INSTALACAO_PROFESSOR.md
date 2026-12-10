# SaborGest - Guia de instalação para o professor

## 1. O que é necessário instalar?

Antes de começar, instale:

1. **XAMPP**, com PHP 8.2 ou superior, Apache e MySQL/MariaDB.
2. **Android Studio**, com JDK 17 e Android SDK 35.
3. **Git**, para descarregar o projeto do GitHub.

Não é necessário instalar Composer nem executar `composer install`.

## 2. Descarregar o projeto

1. Abrir o repositório SaborGest no GitHub.
2. Selecionar a opção **Code**.
3. Escolher **Download ZIP**.
4. Extrair o conteúdo do ZIP.
5. Copiar a pasta do projeto para:

   `C:\xampp\htdocs\saborgest`

A estrutura deve ficar semelhante a:

```text
C:\xampp\htdocs\saborgest\
    android\
    api\
    base_dados\
    bruno\
    comum\
    documentacao\
    painel\
    utilitarios\
    configuracao.exemplo.php
```

## 3. Iniciar o XAMPP

1. Abrir o XAMPP Control Panel.
2. Carregar em **Start** no Apache.
3. Carregar em **Start** no MySQL.
4. Confirmar que ambos ficam em execução.

Se algum serviço não arrancar, verificar se outra aplicação já está a utilizar a respetiva porta.

## 4. Criar a base de dados

1. Abrir o navegador.
2. Aceder a `http://localhost/phpmyadmin`.
3. Selecionar **Nova**.
4. Criar uma base de dados com o nome:

   `saborgest`

5. Selecionar a collation:

   `utf8mb4_unicode_ci`

6. Confirmar a criação.

A base de dados deve estar vazia antes da importação.

## 5. Importar as tabelas

1. Selecionar a base de dados `saborgest`.
2. Abrir o separador **Importar**.
3. Selecionar o ficheiro:

   `C:\xampp\htdocs\saborgest\base_dados\instalacao_completa.sql`

4. Carregar em **Importar** ou **Executar**.
5. Aguardar pela conclusão.

Não importar este ficheiro sobre uma base de dados já utilizada. O script destina-se a uma instalação nova.

## 6. Configurar a ligação à base de dados

Na pasta principal do projeto existe o ficheiro:

`configuracao.exemplo.php`

1. Fazer uma cópia.
2. Dar à cópia o nome `configuracao.php`.
3. Abrir o ficheiro num editor de texto.
4. Configurar os dados da base de dados.

Configuração habitual de uma instalação XAMPP:

- Servidor: `127.0.0.1`
- Porta: `3306`
- Base de dados: `saborgest`
- Utilizador: `root`
- Palavra-passe: vazia, se não tiver sido definida outra no XAMPP.

Ajustar estes valores se a instalação local utilizar credenciais diferentes.

## 7. Configurar o segredo JWT

O SaborGest utiliza um segredo JWT para a autenticação.

Abrir o terminal na pasta do projeto e executar:

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copiar o valor gerado e colocá-lo na configuração correspondente a `app.jwt_segredo`, dentro de `configuracao.php`.

Não partilhar este segredo nem o colocar no GitHub.

## 8. Criar a conta inicial de gerência

Abrir o PowerShell ou terminal na pasta:

`C:\xampp\htdocs\saborgest`

Executar:

```powershell
php utilitarios/criar_gerencia.php
```

O programa irá pedir os dados necessários para criar a instalação inicial:

- Nome da empresa.
- Nome do estabelecimento.
- Tipo de estabelecimento.
- Nome de utilizador.
- Email.
- Nome de apresentação.
- Palavra-passe.

A palavra-passe deve ter pelo menos 12 caracteres.

No final, guardar o identificador do estabelecimento apresentado pelo programa e configurá-lo em `app.quiosque_estabelecimento_id`, no ficheiro `configuracao.php`.

## 9. Verificar a instalação

Executar:

```powershell
php utilitarios/verificar_ambiente.php
```

Este comando verifica o ambiente, as extensões PHP, a configuração e as tabelas necessárias.

Se existirem erros, corrigi-los antes de avançar.

## 10. Abrir o painel Web

Abrir o navegador e aceder a:

`http://localhost/saborgest/painel/iniciar-sessao.php`

Introduzir as credenciais da conta de gerência criada anteriormente.

Confirmar que o painel abre corretamente.

## 11. Abrir a aplicação Android

1. Abrir o Android Studio.
2. Selecionar **Open**.
3. Escolher a pasta:

   `C:\xampp\htdocs\saborgest\android`

4. Aguardar pela sincronização do Gradle.
5. Confirmar que o Android Studio reconhece o projeto.
6. Selecionar um emulador ou ligar um dispositivo Android.

Requisitos do projeto:

- JDK 17.
- Android SDK 35.
- Android mínimo: API 27.

## 12. Configurar a ligação Android à API

A aplicação Android precisa de comunicar com a API PHP.

A URL deve terminar em:

`/api/v1/`

Para o emulador Android, a configuração habitual é:

`http://10.0.2.2/saborgest/api/v1/`

Para um tablet físico ligado à mesma rede Wi-Fi do computador, utilizar o endereço IP local do computador:

`http://IP-DO-COMPUTADOR/saborgest/api/v1/`

A configuração é feita através da propriedade Gradle:

`SABORGEST_API_BASE_URL`

A utilização de HTTP local destina-se a testes de desenvolvimento. Uma versão de lançamento deve utilizar HTTPS.

## 13. Registar o tablet como dispositivo

1. Entrar no painel Web com a conta de gerência.
2. Abrir a área **Dispositivos**.
3. Registar um novo dispositivo.
4. Gerar uma nova chave.
5. Introduzir a chave na aplicação Android quando solicitada.

Se a instalação utilizar uma base de dados local diferente da instalação original, é obrigatório registar um dispositivo nessa nova instalação e utilizar a chave correspondente.

A chave original não deve ser reutilizada nem publicada no GitHub. Deve ser entregue ao professor através de um canal privado.

## 14. Testes finais

Antes de considerar a instalação concluída, confirmar:

- O painel Web inicia sessão.
- A gestão de colaboradores funciona.
- A gestão de horários e turnos funciona.
- As picagens são registadas.
- A API responde corretamente.
- A aplicação Android autentica o dispositivo.
- O tablet consegue comunicar com a API.
- As picagens efetuadas no tablet aparecem corretamente no painel.

## 15. Segurança

- Não publicar `configuracao.php`.
- Não publicar palavras-passe, tokens ou chaves de dispositivos.
- Não reutilizar segredos de outras instalações.
- Não importar o SQL de instalação sobre uma base de dados existente.
- Utilizar HTTPS numa instalação de produção.

**Nota:** esta instalação é independente do ambiente de desenvolvimento original. O professor terá a sua própria base de dados, configuração e registo de dispositivos.