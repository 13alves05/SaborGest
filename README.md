# SaborGest

O **SaborGest** é um projeto que desenvolvi no âmbito do CTeSP em Desenvolvimento de Software, na Escola Superior de Design, Gestão e Tecnologias da Produção de Aveiro (ESAN), da Universidade de Aveiro.

Consiste num sistema de gestão para padarias, pastelarias e restaurantes, composto por uma aplicação Web para a gerência e uma aplicação Android que funciona como quiosque de picagem de ponto.

O objetivo é simplificar a gestão diária dos estabelecimentos, centralizando a informação sobre colaboradores, horários, assiduidade, trocas de turno e stock.

## Funcionalidades

- **Painel Web da gerência:** gestão de colaboradores, horários, turnos, pedidos de troca, picagens, horas trabalhadas, produtos e stock.
- **Gestão de assiduidade:** registo e consulta de entradas e saídas dos colaboradores, com PIN individual.
- **Trocas de turno:** gestão dos pedidos de troca entre colaboradores.
- **Gestão de stock:** acompanhamento de produtos e movimentos de stock.
- **Gestão de dispositivos:** registo e controlo dos dispositivos Android autorizados a utilizar o quiosque.
- **Avisos e notificações:** informação relevante sobre turnos e atividade do estabelecimento.
- **API REST:** comunicação entre o painel Web e a aplicação Android, com autenticação através de JWT.
- **Quiosque Android:** permite aos colaboradores registar as entradas e saídas através do seu PIN.

## Tecnologias utilizadas

| Área | Tecnologias |
|---|---|
| Backend | PHP 8.2+ |
| Base de dados | MySQL / MariaDB |
| Acesso à base de dados | PDO |
| Frontend | HTML, CSS, Bootstrap e JavaScript |
| API | REST, JWT |
| Android | Kotlin |
| Comunicação Android | Retrofit |
| Ambiente local | XAMPP |
| Alojamento | IIS 10 e PHP 8.3.3 (Universidade de Aveiro) |

## Estrutura do projeto

```text
painel/             Páginas Web destinadas à gerência
api/v1/             Endpoints da API REST
comum/              Código partilhado, segurança e regras de negócio
base_dados/         Instalação e documentação SQL
utilitarios/        Scripts de configuração, criação e testes
android/            Código da aplicação Android
bruno/              Pedidos de teste da API
documentacao/       Requisitos, arquitetura, instalação e testes
configuracao.exemplo.php
                    Modelo de configuração da aplicação
```

A instalação inicial da base de dados está concentrada em `base_dados/instalacao_completa.sql`.

As operações destinadas a instalações existentes, incluindo migrações e auditorias de stock, encontram-se documentadas e comentadas. Devem ser avaliadas e executadas manualmente, apenas depois de confirmar a sua necessidade e efetuar uma cópia de segurança.

## Instalação local

Para executar o projeto localmente, utilizo o XAMPP como ambiente de desenvolvimento.

1. Copiar o projeto para `C:\xampp\htdocs\saborgest`.
2. Iniciar o Apache e o MySQL através do XAMPP.
3. Criar uma base de dados com o nome `saborgest`.
4. Importar o ficheiro `base_dados/instalacao_completa.sql`.
5. Copiar `configuracao.exemplo.php` para `configuracao.php`.
6. Preencher a configuração com os dados da base de dados e definir um segredo JWT seguro.
7. Criar a conta inicial da gerência através do terminal:

   ```bash
   php utilitarios/criar_gerencia.php
   ```

8. Aceder ao painel Web:

   `http://localhost/saborgest/painel/iniciar-sessao.php`

Para consultar os passos completos, ver [documentacao/instalacao.md](documentacao/instalacao.md).

Para a publicação no alojamento da Universidade de Aveiro, consultar [documentacao/checklist-publicacao-ua.md](documentacao/checklist-publicacao-ua.md).

## Testes

O projeto inclui scripts para testar diferentes componentes e regras de negócio.

Executar a partir da raiz do repositório:

```bash
php utilitarios/testar_configuracao.php
php utilitarios/testar_regras.php
php utilitarios/testar_seguranca_quiosque.php
php utilitarios/testar_movimentos_stock.php
```

## Pacotes de submissão

Para preparar os ficheiros destinados à entrega, incluí um script PowerShell que gera os pacotes da aplicação Web e Android.

Executar na raiz do repositório:

```powershell
.\utilitarios\empacotar_entregas.ps1
```

O script gera:

- `app_web.zip`
- `SaborGest-Android-1Entrega.zip`

São excluídos ficheiros de configuração privada, caches, diretórios `build/` e artefactos APK/AAB.

Antes de submeter, é importante confirmar o conteúdo dos dois pacotes e os respetivos hashes.

## Documentação

A documentação do projeto está organizada na pasta `documentacao/`:

- [Especificação de requisitos](documentacao/especificacao-requisitos.md)
- [Casos de uso](documentacao/casos-de-uso.md)
- [Arquitetura](documentacao/arquitetura.md)
- [Diagrama da base de dados](documentacao/diagrama-er.md)
- [Documentação da API](documentacao/api.md)
- [Regras de negócio](documentacao/regras-negocio.md)
- [Testes](documentacao/testes.md)
- [Mapa do projeto](documentacao/mapa-do-projeto.md)
- [Auditoria académica](documentacao/auditoria-academica-paw-pm-pds.md)
- [Relatório da primeira entrega PAW](documentacao/relatorio-primeira-entrega-paw.md)
- [Relatório final (rascunho)](documentacao/relatorio-final.md)
- [Tecnologias e apoio externo](documentacao/tecnologias-e-apoio-externo.md)
- [Funcionalidades adicionais e evidências](documentacao/funcionalidades-adicionais-e-evidencias.md)
- [Preparação para a defesa](documentacao/defesa.md)

---

Projeto académico desenvolvido no âmbito do CTeSP em Desenvolvimento de Software, na Universidade de Aveiro.