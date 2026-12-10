# Aplicação Android SaborGest

- Linguagem: Kotlin.
- Interface: layouts XML e View Binding.
- Rede: Retrofit e Gson.
- Segurança local: Android Keystore e armazenamento cifrado.
- Min SDK: 27.
- Compile SDK: 35.
- JDK: 17.

## Configuração da API

Definir `SABORGEST_API_BASE_URL` nas propriedades Gradle ou no ambiente de compilação. O endereço tem de terminar em `/api/v1/`. A compilação de release rejeita endereços HTTP.

Não colocar tokens, passwords, chaves de dispositivo ou ficheiros de configuração privada no repositório.
