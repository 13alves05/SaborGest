# Tecnologias, bibliotecas e apoio externo

**Versão analisada:** `release/candidato-ua-2026-11`  
**Atualização:** 03/12/2026

Este documento distingue tecnologias principais, bibliotecas auxiliares, conteúdos ensinados, escolhas adicionais e apoio de ferramentas externas. A presença de uma dependência no projeto não significa que tenha sido exigida pelo docente nem que esteja validada em execução.

## 1. Tecnologias principais do projeto

| Tecnologia | Utilização identificada | Relação com os materiais oficiais |
|---|---|---|
| PHP | Painel Web, regras de negócio e API | Tecnologia indicada para PAW |
| PDO | Acesso à base de dados | Tecnologia indicada para PAW |
| MySQL/MariaDB | Persistência relacional | Tecnologia indicada para PAW |
| HTML e CSS | Interface Web | Tecnologias indicadas para PAW |
| Bootstrap | Componentes e estilos Web | Opção permitida nos materiais PAW |
| JavaScript | Interação no painel e Service Worker | JavaScript puro é indicado nos materiais PAW |
| Kotlin e XML Views | Aplicação Android | Tecnologias usadas nas aulas de PM |
| RecyclerView | Lista de colaboradores | Componente explicitamente demonstrado nos materiais PM |
| Retrofit | Comunicação Android com a API | Surge nos exemplos de aula de PM |
| JSON e API REST | Comunicação entre Android e backend | JSON é requisito PM; REST aparece nos conteúdos PAW |

## 2. Dependências Android identificadas

As versões abaixo foram lidas em `android/app/build.gradle.kts`. A configuração ainda precisa de Gradle Sync e compilação.

| Dependência | Versão declarada | Utilização | Classificação |
|---|---:|---|---|
| AndroidX Core KTX | 1.15.0 | Compatibilidade e extensões Android | Auxiliar |
| AndroidX AppCompat | 1.7.0 | Componentes Android | Auxiliar |
| AndroidX RecyclerView | 1.4.0 | Lista de colaboradores | Componente alinhado com PM |
| AndroidX Lifecycle Runtime KTX | 2.8.7 | Ciclo de vida | Auxiliar |
| Kotlin Coroutines Android | 1.9.0 | Operações assíncronas | Dependência auxiliar não indicada como requisito nos materiais fornecidos |
| Retrofit | 2.11.0 | Pedidos HTTP à API | Surge nos exemplos de aula PM |
| Retrofit Gson Converter | 2.11.0 | Conversão JSON | Dependência auxiliar não indicada como requisito |
| OkHttp | 4.12.0 | Transporte HTTP | Dependência auxiliar não indicada como requisito |
| ZXing Android Embedded | 4.3.0 | Leitura de códigos de barras | Funcionalidade e biblioteca adicionais, não indicadas como requisito PM |

Configuração declarada: Android Gradle Plugin 8.7.3, Kotlin 2.0.21, Gradle 8.9, Java 17, compileSdk 35 e minSdk 27. A compilação desta candidata não foi executada.

## 3. Segurança e funcionalidades adicionais

| Elemento | Utilização | Relação com os materiais fornecidos |
|---|---|---|
| JWT com HMAC-SHA256 | Autenticação da API | JWT consta dos conteúdos PAW |
| Sessões PHP e CSRF | Sessão do painel e proteção dos formulários | Sessões constam dos conteúdos PAW; CSRF é reforço de implementação |
| AES-GCM e Android Keystore | Proteção local das sessões Android | Não consta como requisito explícito dos materiais PM |
| Gestão e revogação de dispositivos | Autorizar e desativar tablets | Não consta como requisito explícito |
| Limitação de tentativas por IP | Reduzir tentativas de autenticação | Não consta como requisito explícito |
| Notificações internas | Avisos de turnos e decisões | Não consta como requisito explícito |
| Web Push e VAPID | Notificações no navegador | Não consta como requisito explícito |
| Idempotência de movimentos de stock | Evitar duplicação em repetições após timeout | Não consta como requisito explícito |
| Stock e leitura de códigos de barras | Catálogo, movimentos e consulta | Não consta nos requisitos oficiais PM/PAW/PDS fornecidos nesta conversa. A especificação do projeto refere orientação dos docentes, mas existe divergência interna sobre a prioridade. Confirmar no product request aprovado. |

Estas funcionalidades não devem ser descritas como exigências dos professores sem referência ao enunciado, ao product request ou a uma confirmação documentada.

## 4. Autoria e apoio na revisão

O SaborGest foi desenvolvido e implementado pelo estudante. Nesta fase de revisão, o ChatGPT é utilizado como ferramenta auxiliar para analisar o código existente, identificar problemas, propor correções pontuais, rever documentação e organizar a validação.

A implementação original e as decisões do projeto são do estudante. As sugestões desta revisão não são integradas automaticamente: cada alteração deve ser analisada, aceite e compreendida pelo estudante antes de entrar na branch candidata.

As dependências e funcionalidades adicionais listadas neste documento são escolhas da implementação do projeto. A sua classificação como adicionais significa apenas que não aparecem como requisitos explícitos nos materiais oficiais consultados, não que tenham sido criadas por uma ferramenta de IA.
 
## 5. Referências externas de aprendizagem

Estas referências ajudam a compreender bibliotecas e mecanismos adicionais. Não são provas de que o SaborGest os implementa corretamente.

| Tema | Referência |
|---|---|
| Leitura de códigos de barras com ZXing | [Vídeo: Creating a Barcode Scanner in Android Studio](https://www.youtube.com/watch?v=17bZY6uclSE) |
| ZXing Android Embedded | [Repositório oficial da biblioteca JourneyApps](https://github.com/journeyapps/zxing-android-embedded) |
| JWT em PHP | [Vídeo: Build a Secure REST API in PHP with JWT Authentication](https://www.youtube.com/watch?v=hrzzal77Ruk). O vídeo apresenta uma API em PHP sem frameworks, com login, geração/validação JWT e rotas protegidas. |
| Criptografia Android | [Documentação oficial Android: Cryptography](https://developer.android.com/privacy-and-security/cryptography) |
| Web Push em PHP | [Exemplo PHP Web Push da Minishlink](https://github.com/Minishlink/web-push-php-example) |

O vídeo de ZXing é uma referência geral à leitura de códigos de barras e não demonstra o código do SaborGest nem garante compatibilidade integral com a versão usada. Não foi identificada nesta revisão uma demonstração em vídeo suficientemente adequada para Android Keystore/AES-GCM ou para a implementação Web Push PHP específica. Não preencher essa lacuna com vídeos que não correspondam à tecnologia usada.

## 6. Evidência do próprio SaborGest

Para demonstrar uma funcionalidade, gravar a própria aplicação. O vídeo externo é apenas material de apoio.

Cada gravação deve identificar:
1. versão ou commit testado;
2. ambiente utilizado;
3. dados fictícios;
4. passos executados;
5. resultado observado;
6. limitações ou falhas conhecidas.

A compilação, os testes funcionais e a demonstração devem ser registados separadamente. Não usar uma gravação de terceiros como prova de funcionamento do projeto.
