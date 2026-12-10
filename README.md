# SaborGest - Primeira entrega de Programação Mobile

Projeto Android desenvolvido em Kotlin para o quiosque SaborGest.

## Conteúdo
- Autenticação do quiosque através de chave de dispositivo.
- Autenticação do colaborador por PIN.
- Registo de entrada e saída.
- Consulta do estado e do horário autorizado.
- Interface com RecyclerView, detalhe de colaborador e menu.
- Gestão de stock reservada à gerência.
- Persistência cifrada das sessões e dos movimentos pendentes.
- Recursos de idioma português e inglês.

## Abrir e compilar
1. Abrir a pasta `android/` no Android Studio.
2. Usar JDK 17 e Android SDK Platform 35.
3. Definir a propriedade Gradle `SABORGEST_API_BASE_URL` com o endereço da API, terminado em `/api/v1/`.
4. Para uma compilação de release, usar obrigatoriamente um endereço HTTPS válido.
5. Sincronizar Gradle e executar a configuração `app`.

A configuração privada da API, chaves de dispositivo e credenciais não fazem parte do repositório.

## Validação conhecida
- Foi registada uma compilação Debug bem-sucedida no ambiente local de desenvolvimento.
- Os testes unitários Android estão sem fontes de teste (`NO-SOURCE`).
- A tarefa Lint não ficou validada no ambiente offline.
- A ligação funcional ao servidor e à base de dados da UA depende de configuração e testes no ambiente institucional.

## Submissão
O ZIP da primeira entrega deve conter a pasta `android/` sem diretórios `build/`, caches Gradle, `local.properties`, APKs ou credenciais privadas.
