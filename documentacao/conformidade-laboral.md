# Revisão preliminar face ao Código do Trabalho português

**Data da revisão documental:** 20/10/2026  
**Âmbito:** versão académica do SaborGest; apoio ao planeamento de turnos e registo de assiduidade.  
**Estado:** revisão preliminar; não constitui parecer jurídico nem certificação de conformidade.

## Conclusão

O SaborGest inclui avisos automáticos para algumas situações relevantes do Código do Trabalho, mas **não é correto afirmar que a aplicação garante, por si só, que todos os horários são legais**. A legalidade depende também do contrato de trabalho, da categoria profissional, do instrumento de regulamentação coletiva de trabalho (IRCT/CCT) aplicável, do regime de organização do tempo de trabalho, dos descansos e de eventuais exceções legais. A gerência deve confirmar estes elementos com a entidade competente ou profissional responsável antes de usar o sistema em produção.

A aplicação impede sobreposições de turnos e sinaliza alguns riscos. Um aviso pode ser registado com uma nota de revisão para que o sistema preserve a decisão e a justificação, mas essa nota **não transforma um horário ilegal em legal**.

## Regras gerais consideradas

| Tema | Regra geral a ter em conta | Tratamento nesta versão |
|---|---|---|
| Horário e mapa | O horário abrange início, termo, intervalo e descanso semanal; o mapa de horário tem os elementos definidos no artigo 215.º. | Guarda turnos por pessoa/data, início, fim, pausa e notas. Ainda não gera um mapa oficial completo com todos os elementos legais do artigo 215.º. |
| Registo de tempos | O artigo 202.º exige registo acessível do início, termo e interrupções, e conservação durante cinco anos. | Guarda as picagens, pausas reais, correções e auditoria. A política de conservação, acessos e cópias de segurança ainda tem de ser definida e validada para uso real. |
| Limites normais | O artigo 203.º estabelece, como regra geral, até 8 horas por dia e 40 horas por semana, sem prejuízo de regimes e exceções aplicáveis. | Sinaliza turnos com mais de 8 horas efetivas e semanas que ultrapassem as horas semanais contratuais registadas (40 h por defeito). O cálculo semanal é uma triagem do horário planeado, não um cálculo jurídico de trabalho suplementar. |
| Pausa/intervalo | O artigo 213.º estabelece, em regra, intervalo de 1 a 2 horas e limite de trabalho consecutivo; o IRCT pode prever condições diferentes nos termos legais. | Sinaliza turnos com mais de 5 horas sem pausa planeada, pausas fora da regra geral ou períodos consecutivos excessivos. Não consegue determinar sozinho se existe uma exceção coletiva válida. |
| Descanso diário | O artigo 214.º prevê, em regra, 11 horas consecutivas entre períodos diários, com exceções legalmente previstas. | Verifica o turno anterior e o seguinte e avisa quando o intervalo é inferior a 11 horas. A gerência tem de confirmar se alguma exceção é aplicável. |
| Descanso semanal | O artigo 232.º prevê pelo menos um dia de descanso por semana; o domingo pode não ser o dia obrigatório em atividades legalmente abrangidas. | Permite registar `F` como folga de calendário e impede atribuir um turno que abranja esse dia. Não calcula ainda a conformidade completa do descanso semanal e da sua articulação com o descanso diário. |
| Trabalho noturno | Na falta de definição válida em IRCT, o artigo 223.º usa o período entre as 22:00 e as 07:00. O tratamento remuneratório do artigo 266.º tem exceções, incluindo certas atividades de restauração/bebidas em período de abertura. | Sinaliza turnos que tocam no período noturno de referência. Não calcula acréscimos salariais nem decide se uma exceção de restauração/fabrico se aplica. |
| Trabalho suplementar | Os artigos 226.º a 228.º e 268.º–269.º tratam do trabalho suplementar e do seu pagamento/limites. | Não declara automaticamente horas extra legais nem calcula remuneração. Mostra tempos confirmados e permite à gerência rever situações. |

## Códigos de horário configurados para a padaria

Estes são modelos de arranque fornecidos para a demonstração, não são uma declaração de que o estabelecimento cumpre a lei:

- `M` - manhã, normalmente 07:00–14:00; ao domingo, 08:00–14:00.
- `M2` - manhã 2, normalmente 09:00–15:00.
- `T` - tarde, normalmente 14:00–20:00.
- `P` - fabrico, com início/fim definidos pela gerência para cada serviço.
- `F` - folga, guardada como um dia de calendário e não como um turno de zero horas.
- `CUSTOM` - horário personalizado, incluindo épocas de maior atividade, como o Natal.

A aplicação permite identificar uma época, por exemplo `Natal 2026`, e alterar as horas para datas individuais. O turno hipotético das 04:00 às 14:00 deve ser revisto com especial cuidado: pode conter trabalho noturno e, mesmo com pausa, exceder as 8 horas de trabalho efetivo. Não o considerar aprovado por defeito.

## Limitações e ações antes da utilização real

1. Confirmar o IRCT/CCT e a categoria profissional efetivamente aplicáveis à padaria/pastelaria/restauração.
2. Confirmar as horas semanais contratadas, os intervalos, o descanso semanal e eventuais regimes de adaptabilidade ou banco de horas legalmente instituídos.
3. Rever as regras de trabalho noturno e suplementar, incluindo as exceções remuneratórias aplicáveis ao tipo de atividade e ao período de abertura.
4. Confirmar com a gerência os registos de pausas reais e como tratar faltas, atrasos, turnos incompletos e alterações de horário.
5. Validar o mapa de horário, a conservação dos registos por cinco anos, os direitos de acesso, a proteção de dados, as cópias de segurança e a recuperação.
6. Fazer testes reais com uma base de dados de teste e rever os resultados com o docente/gerência antes de utilizar dados pessoais ou registos reais.

## Fontes oficiais consultadas

- [Código do Trabalho - versão consolidada, Diário da República](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475)
- [Artigos 200.º a 215.º - horário, limites, pausas e mapa de horário](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475-46742075)
- [Artigo 202.º - registo dos tempos de trabalho e conservação por cinco anos](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475-175393762)
- [Artigo 214.º - descanso diário](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475-46744175)
- [Artigo 223.º - trabalho noturno](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475-46745375)
- [Artigo 232.º - descanso semanal](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475-46746475)
- [Artigo 266.º - pagamento do trabalho noturno](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475-46749375)
- [Artigo 268.º - pagamento de trabalho suplementar](https://diariodarepublica.pt/dr/legislacao-consolidada/lei/2009-34546475-211441912)

A versão consolidada do Diário da República informa que não substitui a consulta dos atos legislativos que lhe deram origem. Se a lei, o IRCT ou o contrato forem alterados, esta revisão e as regras do sistema têm de ser atualizadas.
