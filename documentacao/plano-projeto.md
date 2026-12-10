# SaborGest - plano preliminar do projeto

**Data:** 20/10/2026 · **Versão:** 0.2 · **Estado:** documento-base para adaptar ao template da UC.

## 1. Problema

Em negócios pequenos que combinam padaria, pastelaria, cozinha, fabrico, restauração e take-away, os horários podem variar entre manhã, tarde, trabalho de fabrico e folgas. A época de Natal ou outras épocas de maior atividade podem exigir turnos fora do padrão. Se o planeamento, as trocas e as picagens forem mantidos em suportes diferentes, torna-se mais difícil consultar o horário, comparar o planeado com o realizado e corrigir erros de forma rastreável.

## 2. Objetivo geral

Desenvolver um protótipo que centralize a gestão de colaboradores, turnos, folgas e registos de assiduidade, complementado por gestão básica de stock, com painel Web para a gerência e quiosque Android para picagens e operações de stock autorizadas.

## 3. Objetivos específicos

1. Manter um registo de colaboradores e permissões.
2. Planear turnos e folgas por colaborador e data.
3. Permitir turnos padrão M/M2/T e horários manuais P/CUSTOM.
4. Identificar épocas especiais, sem obrigar o negócio a usar o mesmo horário durante todo o ano.
5. Registar entradas e saídas, mantendo compatibilidade com pausas reais legadas e pausas planeadas nos turnos.
6. Disponibilizar consultas de horários e relatórios de horas confirmadas.
7. Guardar picagens manuais em falta, conclusões de saída e decisões de revisão em auditoria, sem editar arbitrariamente horas já registadas.
8. Aplicar validações técnicas e avisos laborais preliminares.
9. Implementar catálogo e movimentos básicos de stock com histórico e alertas de stock mínimo.
10. Produzir documentação de requisitos, casos de uso, arquitetura, testes e limitações.

## 4. Metodologia e fases propostas

| Fase | Atividades | Evidência/entregável |
|---|---|---|
| 1 - Análise | Identificar intervenientes, problema, âmbito, pressupostos e requisitos. | Especificação de requisitos e casos de uso |
| 2 - Desenho | Definir arquitetura, modelo entidade-relação, API, fluxos e permissões. | Diagrama ER, arquitetura e contratos da API |
| 3 - Implementação | Implementar base de dados, API PHP, painel Web e quiosque Android. | Código e esquema SQL |
| 4 - Testes | Executar testes unitários/utilitários, integração API/BD, fluxos Web, Android e segurança. | Plano de testes preenchido com evidências reais |
| 5 - Avaliação | Rever requisitos, limitações, feedback da gerência/docente e melhorias. | Relatório final e demonstração |

## 5. Tecnologias e arquitetura

- **Backend/API:** PHP 8.3+, PDO e endpoints REST que usam GET/POST.
- **Base de dados:** MySQL/MariaDB, InnoDB, `utf8mb4`.
- **Painel Web:** PHP, HTML, CSS e JavaScript sem frameworks.
- **Quiosque:** Kotlin/XML, Retrofit, Android min SDK 27.
- **Autenticação:** sessão PHP no painel, JWT na API e PIN para identificar o colaborador no quiosque.
- **Ambiente académico previsto:** desenvolvimento local com XAMPP e publicação posterior no IIS/PHP disponibilizado pela Universidade de Aveiro, após validação.

## 6. Critérios de sucesso

- A gerência consegue criar colaboradores, atribuir turnos e folgas sem sobreposição.
- Um colaborador autorizado consegue autenticar-se no quiosque e efetuar uma picagem confirmada pela API.
- As horas são calculadas a partir dos registos reais fechados e as pendências não são misturadas com horas confirmadas.
- Correções administrativas e decisões relevantes são auditáveis.
- A gerência consegue registar movimentos de stock no Web e Android, e os dois clientes mostram a mesma quantidade atualizada.
- Saídas/desperdícios que produzam stock negativo são recusados e os movimentos válidos têm histórico.
- A documentação liga requisitos a casos de uso e testes.
- Os resultados dos testes são registados sem declarar aprovação de cenários que não foram executados.

## 7. Riscos e medidas

| Risco | Impacto | Mitigação/estado |
|---|---|---|
| O IRCT/CCT aplicável não é conhecido | Os avisos laborais podem não refletir todas as regras relevantes. | Tratar a conformidade como pendente; confirmar com gerência/profissional competente. |
| Projeto Android ainda não foi compilado neste ambiente | Podem surgir problemas de dependências ou integração. | Fazer Gradle Sync, compilar e corrigir em Android Studio; manter este estado como pendente até executar. |
| Base de dados/API não testadas end-to-end neste ambiente | O esquema ou os endpoints podem falhar em execução. | Importar em BD de teste, executar a coleção Bruno e preencher o plano de testes. |
| Mudança de horários no Natal | Pode afetar limites, pausas, descanso e trabalho noturno. | Registar cada turno com horas concretas e etiqueta de época; rever os avisos e o regime aplicável. |
| Exposição de dados pessoais | Risco de acesso indevido. | Usar dados fictícios no protótipo, limitar permissões, não partilhar credenciais e validar política de proteção de dados. |
| Nome/marca não confirmado | Risco de conflito de marca ou domínio. | Usar SaborGest apenas como nome de trabalho académico; há empresas com nome igual ou próximo, pelo que a disponibilidade comercial deve ser verificada formalmente antes da divulgação. |

## 8. Fora do âmbito

Na sequência da orientação dos docentes, a gestão básica de stock faz parte do MVP. Ficam fora do âmbito o POS completo, compras/fornecedores, receitas, consumo automático de ingredientes pela produção, gestão detalhada do fabrico, vendas/faturação, contabilidade, processamento salarial, cálculo jurídico automático de horas extra, geração automática de escalas de equipa ou certificação legal.

## 9. Situação real à data deste documento

A 23/11/2026, a implementação principal está integrada na `main`, commit `b672518d5021a2ec043084d30c03d1bb32784366`. O painel Web, a API, a base de dados e a aplicação Android estão desenvolvidos. A gestão básica de stock faz parte do MVP e utiliza a mesma API/base de dados no Web e no Android.

A documentação de testes regista execuções anteriores dos testes utilitários, validações sintáticas e vários cenários de integração. Continuam por executar testes Android em dispositivo, testes de HTTPS e proxy no IIS, notificações push reais e vários cenários manuais de aceitação.

A primeira entrega de Programação Mobile tem prazo de 10/12/2026. A revisão estática da candidata confirmou RecyclerView, detalhe de colaborador, menu, logótipo, recursos PT/EN e persistência cifrada da sessão. A correspondência entre os 203 recursos de texto PT e EN foi verificada. Continuam por executar Gradle Sync, compilação e testes num dispositivo. A primeira entrega de PAW tem prazo de 21/12/2026 e utiliza um snapshot Web separado.

A publicação na UA não deve avançar antes de confirmar a estrutura da base de dados remota e preparar uma migração compatível. O instalador completo destina-se apenas a uma base de dados vazia.


## 10. Consolidação para validação na UA

A 30/11/2026 foi criada a branch candidata `release/candidato-ua-2026-11`, apresentada na PR #20. Parte da auditoria geral e inclui as correções PHP críticas, a correção atómica do contador de tentativas PIN do quiosque e as alterações Android da primeira entrega de Mobile.

A versão candidata inclui RecyclerView, detalhe de colaborador, menu, recursos PT/EN e persistência cifrada das sessões do quiosque e da gerência de stock através de AES-GCM e Android Keystore. A sessão de gerência de stock não fica apenas em memória. A candidata inclui ainda consulta de stock por colaboradores e distinção entre HTTP 401 e 403 nos fluxos Android. Estas alterações continuam sem Gradle Sync, compilação ou testes num dispositivo.

A revisão documental e estática foi atualizada em 03/12/2026. A auditoria académica PM/PAW/PDS e o registo de funcionalidades adicionais foram acrescentados. A revisão Android confirmou os componentes da primeira entrega e acrescentou os testes T148-T151. A `main` permanece no commit `b672518d5021a2ec043084d30c03d1bb32784366`; não houve merge nem publicação na UA. Permanecem pendentes a validação sintática PHP da candidata, os testes PHP/MySQL e concorrência do PIN, a compilação Android, os testes end-to-end, a validação de HTTPS/IIS e o ensaio de backup/restauro. O instalador completo cria 18 tabelas e destina-se apenas a uma base vazia; não deve ser importado na base de dados remota existente.

## 11. Separação dos repositórios e preparação das entregas académicas

A organização dos repositórios é deliberadamente separada:

- **`16alves02/SaborGest`** é o repositório principal de desenvolvimento. Mantém o projeto completo, código-fonte, Web, API, Android, base de dados, documentação técnica, auditorias, testes, correções e histórico de desenvolvimento.
- **`13alves05/SaborGest`** é o repositório académico. Recebe apenas versões e artefactos selecionados para apresentação e avaliação: `demo`, `entrega-1` e `main` (entrega final), mantendo cada estado identificável e rastreável.

A ordem de trabalho é:

1. Concluir e estabilizar o projeto completo no repositório pessoal, trabalhando na branch candidata e validando as funcionalidades e os critérios de avaliação.
2. Identificar, para cada entrega curricular, os requisitos e artefactos efetivamente pedidos.
3. Preparar um snapshot académico limpo, contendo apenas os ficheiros, módulos, código e documentação necessários àquela entrega. Não incluir histórico de desenvolvimento, auditorias internas, rascunhos, ficheiros temporários, segredos ou componentes que não façam parte do âmbito avaliado.
4. Preservar todos os componentes necessários para cumprir os critérios: por exemplo, a entrega Mobile exige o projeto Android; a avaliação final de PAW inclui Web, API REST/JWT e integração Android. "Limpo" não significa remover código ou APIs exigidos pela avaliação.
5. Rever o conteúdo do snapshot, confirmar que é reproduzível e só então publicar no branch académico correspondente. A `main` académica representa a entrega final.

Não copiar automaticamente a branch candidata completa para o repositório académico. Não alterar nem publicar no repositório `13alves05/SaborGest` antes de o projeto completo estar concluído e a entrega específica estar preparada e validada.
