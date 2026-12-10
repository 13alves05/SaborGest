# SaborGest

O **SaborGest** é um projeto que estou a desenvolver no âmbito do CTeSP em Desenvolvimento de Software, na Escola Superior de Design, Gestão e Tecnologias da Produção de Aveiro (ESAN), da Universidade de Aveiro.

A ideia é reunir num só sistema algumas das tarefas de gestão diária de padarias, pastelarias e restaurantes. O projeto é composto por um painel Web, destinado à gerência, uma API REST e uma aplicação Android que funciona como quiosque para os colaboradores.

O foco está na gestão de horários, trocas de turno, assiduidade e stock, procurando manter a informação sincronizada entre a aplicação Web e o Android.

## Funcionalidades

### Painel Web da gerência
- Gestão de colaboradores e respetivos acessos.
- Criação e gestão de horários e turnos.
- Consulta de picagens, correções de assiduidade e horas trabalhadas.
- Gestão de pedidos de troca de turno.
- Gestão de produtos, códigos de barras e movimentos de stock.
- Registo, consulta e revogação de dispositivos Android autorizados.
- Avisos relacionados com turnos e notificações de stock, quando o serviço Web Push está configurado.
- Área de ajuda e FAQ.

### Aplicação Android
- Funcionamento como quiosque de picagem de ponto.
- Autenticação dos colaboradores através de PIN.
- Registo de entradas e saídas.
- Consulta de horários, avisos e pedidos de troca.
- Consulta de produtos através da leitura de códigos de barras.
- Funcionalidades de gestão e movimentação de stock disponíveis para os utilizadores autorizados.

### API REST
A API, disponível em `api/v1/`, assegura a comunicação entre o sistema Web e a aplicação Android. Utiliza respostas JSON e autenticação JWT, com validação das permissões e do estabelecimento associado a cada sessão.

## Tecnologias

| Componente | Tecnologias |
|---|---|
| Backend Web e API | PHP 8.2+ |
| Base de dados | MySQL / MariaDB |
| Acesso à base de dados | PDO |
| Interface Web | HTML, CSS, Bootstrap e JavaScript |
| Aplicação Android | Kotlin e layouts XML |
| Comunicação Android | Retrofit, Gson e OkHttp |
| Segurança Android | Android Keystore e armazenamento cifrado |
| Autenticação da API | JWT |
| Ambiente local | XAMPP |
| Alojamento previsto | IIS 10 e PHP 8.3.3, na Universidade de Aveiro |

A aplicação Android utiliza JDK 17, Android SDK 35 e tem como versão mínima o Android SDK 27.

## Organização do repositório

```text
.github/workflows/  Workflows de CI para PHP e Android
ES/                 Documentos das entregas de Engenharia de Software
android/            Projeto Android em Kotlin
api/                Inicialização comum e endpoints da API REST
base_dados/         Instalador SQL e blocos de migração documentados
bruno/              Coleção de pedidos para testar a API
comum/              Acesso à base de dados, segurança e regras partilhadas
docs/               Referência e checklist de auditoria de segurança
documentacao/       Requisitos, arquitetura, instalação, testes e defesa
evidencias/         Espaço para evidências de validação do projeto
painel/             Páginas Web da gerência e respetivos recursos
utilitarios/        Scripts de configuração, verificação, testes e entregas
configuracao.exemplo.php
                    Modelo da configuração local
web.config          Regras de configuração e proteção para IIS
.htaccess           Regras para ambientes Apache, como o XAMPP
403.php / 404.php   Páginas de erro
index.php           Entrada da aplicação
```

## Instalação local

Para desenvolver e testar a versão Web, utilizo o XAMPP com PHP e MySQL/MariaDB.

1. Copiar o repositório para `C:\xampp\htdocs\saborgest`.
2. Iniciar o Apache e o MySQL no XAMPP.
3. Criar uma base de dados vazia com o nome `saborgest`.
4. Importar `base_dados/instalacao_completa.sql`.
5. Copiar `configuracao.exemplo.php` para `configuracao.php`.
6. Preencher a configuração da base de dados e definir um segredo JWT aleatório e seguro.
7. Criar a conta inicial da gerência através do terminal:

   ```bash
   php utilitarios/criar_gerencia.php
   ```

8. Abrir o painel Web em:

   `http://localhost/saborgest/painel/iniciar-sessao.php`

**Atenção à base de dados:** `instalacao_completa.sql` destina-se a uma instalação nova, numa base de dados vazia. Não deve ser importado novamente sobre uma instalação existente. Os blocos de migração estão identificados e comentados no próprio ficheiro SQL. Antes de aplicar uma migração, é necessário confirmar o esquema atual, fazer uma cópia de segurança e testar numa cópia da base de dados.

A configuração real deve permanecer em `configuracao.php`, que não deve ser enviada para o GitHub. O ficheiro de exemplo contém apenas valores de referência.

Os passos completos estão em [documentacao/instalacao.md](documentacao/instalacao.md). Para preparar a publicação no alojamento da Universidade de Aveiro, consultar [documentacao/checklist-publicacao-ua.md](documentacao/checklist-publicacao-ua.md).

## Configuração e compilação Android

O projeto Android encontra-se em `android/` e pode ser aberto no Android Studio.

A URL da API é configurada através da propriedade Gradle `SABORGEST_API_BASE_URL`. O endereço deve terminar em `/api/v1/`. A variante Release exige HTTPS e a validação Gradle impede a compilação com uma URL HTTP local.

Exemplo de compilação de depuração em PowerShell, a partir da pasta `android/`:

```powershell
.\gradlew.bat --no-daemon :app:testDebugUnitTest :app:lintDebug :app:assembleDebug
```

Para compilar a Release, indicar a URL HTTPS efetiva da API:

```powershell
.\gradlew.bat --no-daemon -PSABORGEST_API_BASE_URL=https://servidor.exemplo/api/v1/ :app:assembleRelease
```

Substituir o endereço de exemplo pelo endereço real do ambiente de destino. Não colocar chaves de dispositivos, tokens ou outras credenciais nos ficheiros Gradle nem no repositório.

Mais detalhes em [android/README.md](android/README.md).

## Testes e integração contínua

O repositório inclui testes automatizados para as regras de negócio, configuração, autenticação do quiosque e movimentos de stock.

A partir da raiz do projeto, executar:

```bash
php utilitarios/testar_regras.php
php utilitarios/testar_seguranca_jwt.php
php utilitarios/testar_seguranca_quiosque.php
php utilitarios/testar_movimentos_stock.php
php utilitarios/testar_configuracao.php
```

A integração contínua está configurada em `.github/workflows/`:
- **PHP CI:** verifica a sintaxe dos ficheiros PHP e executa os testes isolados.
- **Android CI:** executa os testes unitários, o lint e a compilação Debug.

Estes testes automatizados não substituem a validação funcional no servidor IIS, numa base de dados MySQL/MariaDB e num dispositivo Android real. Os cenários e o estado das validações estão registados em [documentacao/testes.md](documentacao/testes.md).

## Pacotes de entrega

Incluí um script PowerShell para preparar os pacotes da aplicação Web e Android. Executar na raiz do repositório:

```powershell
.\utilitarios\empacotar_entregas.ps1
```

O script gera:
- `app_web.zip`
- `SaborGest-Android-1Entrega.zip`

O pacote Web inclui os ficheiros de entrada, a configuração de exemplo, a API, o código comum e o painel. O pacote Android inclui o projeto necessário à compilação, excluindo caches, diretórios de build, configurações locais e artefactos APK/AAB ou chaves de assinatura.

Antes de submeter, confirmar o conteúdo dos dois ficheiros e guardar os hashes SHA-256 apresentados pelo script. Os pacotes gerados são artefactos locais e não devem ser adicionados ao repositório.

## Documentação

A documentação está distribuída pelas pastas `documentacao/`, `docs/` e `ES/`.

- [Especificação de requisitos](documentacao/especificacao-requisitos.md)
- [Casos de uso](documentacao/casos-de-uso.md)
- [Arquitetura](documentacao/arquitetura.md)
- [Diagrama da base de dados](documentacao/diagrama-er.md)
- [Documentação da API](documentacao/api.md)
- [Regras de negócio](documentacao/regras-negocio.md)
- [Plano e resultados dos testes](documentacao/testes.md)
- [Instalação local](documentacao/instalacao.md)
- [Checklist de publicação na UA](documentacao/checklist-publicacao-ua.md)
- [Mapa do projeto](documentacao/mapa-do-projeto.md)
- [Auditoria académica](documentacao/auditoria-academica-paw-pm-pds.md)
- [Auditoria geral](documentacao/auditoria-geral-2026-11.md)
- [Funcionalidades adicionais e evidências](documentacao/funcionalidades-adicionais-e-evidencias.md)
- [Preparação para a defesa](documentacao/defesa.md)
- [Guia de estudo](documentacao/guia-estudo.md)
- [Checklist de auditoria de segurança](docs/SECURITY_AUDIT.md)
- [Documentação da aplicação Android](android/README.md)
- [Coleção de testes da API no Bruno](bruno/README.md)
- [Organização das evidências](evidencias/README.md)
- [Documentos de Engenharia de Software](ES/README.md)

---

Projeto académico desenvolvido no âmbito do CTeSP em Desenvolvimento de Software, na Universidade de Aveiro.

## Engenharia de Software (ES)

Este repositório inclui também as atividades académicas da unidade curricular de Engenharia de Software.

A documentação encontra-se na pasta [ES](./ES/):

| Atividade | Tema |
|---|---|
| [A03 - Product Request](./ES/ES_A03_LeonardoAlves.md) | Problema, utilizadores, requisitos iniciais e prioridades |
| [A05 - Processo de Desenvolvimento](./ES/ES_A05_LeonardoAlves.md) | Processo, organização do desenvolvimento, tarefas e validação |
| [A07 - Princípios Agile](./ES/ES_A07_LeonardoAlves.md) | Valores e princípios Agile aplicados ao SaborGest |
| [A08 - Metodologias Agile](./ES/ES_A08_LeonardoAlves.md) | XP, Scrum e Kanban aplicados ao projeto |

O README académico original foi preservado em [README-ACADEMICO.md](./README-ACADEMICO.md).
