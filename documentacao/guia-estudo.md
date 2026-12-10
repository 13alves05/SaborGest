# Guia de estudo: como o sistema funciona

## 1. JWT (`comum/seguranca.php`)
Um JWT tem três partes separadas por ponto: `cabeçalho.corpo.assinatura`, todas em base64url.

- **Emitir** (`jwt_emitir`): monta o corpo com emissor (`iss`), audiência (`aud`), emitido em (`iat`), válido a partir de (`nbf`), expira em (`exp`) e um identificador único (`jti`), mais o que o chamador acrescenta (por exemplo `papel`). Assina `cabeçalho.corpo` com `hash_hmac('sha256', ..., segredo)`.
- **Validar** (`jwt_descodificar_verificado`): confirma que há 3 partes, que o algoritmo é HS256 (para o token não escolher outro), recalcula a assinatura e compara com `hash_equals` (comparação em tempo constante), e só depois lê o corpo e verifica `exp` e `nbf`.
- **Usar** (`exigir_api`): lê o cabeçalho `Authorization: Bearer ...`, valida o token, confirma emissor e audiência, aceita só os papéis `gerente` e `colaborador` e devolve 401 ou 403 se algo falhar.

Porque é seguro: sem o segredo, ninguém consegue produzir uma assinatura válida; se alguém alterar o corpo, a assinatura deixa de bater.

## 2. Picagem no quiosque (`api/v1/quiosque/picar.php`)
As ações normais são `entrada` e `saida`. `fim_pausa` mantém-se apenas para concluir uma pausa antiga ainda aberta; `inicio_pausa` é recusada antes de abrir uma transação. As operações de entrada, saída e conclusão de pausa legada usam uma **transação** (`beginTransaction`, `commit`, `rollBack`) para não ficarem parcialmente gravadas.

- **Entrada**: procura um turno agendado do colaborador que comece no máximo daqui a 2 horas e ainda não tenha picagem; recusa se já houver outra picagem em aberto; insere em `picagens`.
- **Saída**: procura a picagem aberta; se durou mais de 18 horas ou a saída é mais de 2 horas depois do fim do turno, guarda as horas reais e fica `precisa_revisao` para confirmação expressa da gerência. A gerência não pode alterar arbitrariamente a entrada ou saída já registadas. Se faltar a saída, pode preenchê-la uma única vez, com motivo, e depois aprovar a revisão.
- **Pausas legadas**: a versão atual não inicia novas pausas. Se existir uma picagem antiga em `em_pausa`, a aplicação permite terminá-la e fecha o intervalo em `pausas_picagem`, mesmo que a configuração de pausas tenha sido desligada. O histórico e a pausa planeada do turno são preservados.
- **`FOR UPDATE`** bloqueia as linhas durante a transação, para dois pedidos ao mesmo tempo não criarem duas picagens.
- **`registo_auditoria`** guarda quem fez o quê.
- As datas ficam em **UTC** na base de dados.

## 3. Perguntas para testares a ti próprio
1. Porque se compara a assinatura com `hash_equals` e não com `===`?
2. O que acontece se alguém trocar `"papel":"colaborador"` por `"gerente"` no corpo do token?
3. Porque a picagem usa transação e `FOR UPDATE`?
4. O que faz a gerência com uma picagem em `precisa_revisao`?
5. Porque as datas ficam em UTC?
