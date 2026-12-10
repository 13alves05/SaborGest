# Revisão da sessão cifrada da gerência Android

**Data:** 01/12/2026  
**Branch:** `release/candidato-ua-2026-11`  
**Ficheiro revisto:** `android/app/src/main/java/com/saborgest/app/ArmazemSessaoGerencia.kt`

## Alterações

- A gravação da sessão passa a tratar `KeyPermanentlyInvalidatedException`: elimina a entrada antiga do Android Keystore, cria uma nova chave AES-GCM e repete a inicialização da cifra.
- A leitura elimina payloads Base64 inválidos e conteúdo JSON que já não respeita o formato esperado.
- A leitura continua a preservar os dados em falhas genéricas potencialmente temporárias do Keystore, evitando apagar uma sessão apenas por uma indisponibilidade transitória.
- A validade local continua limitada ao prazo recebido da API; a autorização efetiva continua dependente da validação do JWT pelo servidor.

## Verificação estática

**R31 - Revisão da recuperação da sessão de gerência:** concluída por inspeção do código. A rotina de gravação tem recuperação explícita de chave invalidada; a rotina de leitura elimina payloads inválidos e JSON malformado; falhas genéricas continuam a não destruir a sessão.

Este resultado é exclusivamente uma revisão estática. Não foi executado Gradle Sync, compilação Android, teste unitário instrumentado ou teste num dispositivo físico.

## Teste de aceitação a executar

**T65 - Recuperação da sessão de gerência após invalidação da chave AES-GCM**

1. Iniciar sessão de gerência e confirmar que a sessão fica guardada.
2. Invalidar a entrada correspondente no Android Keystore através de um cenário de teste controlado.
3. Voltar a autenticar a gerência e guardar a nova sessão.
4. Fechar e reabrir a aplicação.
5. Confirmar que a nova sessão é recuperada dentro da validade e que a API continua a validar o JWT.
6. Confirmar que uma sessão antiga/corrompida não é restaurada.

**Estado:** Pendente de execução em Android Studio e dispositivo/emulador.

## Limitações que permanecem

- A aplicação Android ainda precisa de Gradle Sync e compilação Debug/Release.
- A recuperação tem de ser exercitada em Android real/emulador com Keystore.
- A sessão restaurada localmente não substitui a autorização do servidor; respostas 401/403 devem continuar a limpar a sessão conforme a implementação da Activity.
