package com.saborgest.app

import android.content.Context
import org.json.JSONException
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyPermanentlyInvalidatedException
import android.security.keystore.KeyProperties
import android.util.Base64
import org.json.JSONObject
import java.security.InvalidAlgorithmParameterException
import java.security.KeyStore
import javax.crypto.BadPaddingException
import javax.crypto.Cipher
import javax.crypto.IllegalBlockSizeException
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec

internal data class SessaoQuiosqueGuardada(
    val token: String,
    val expiraEm: Long,
    val colaborador: IdentidadeColaborador,
    val controlaPausas: Boolean
)

internal object ArmazemSessaoQuiosque {
    private const val PREFERENCIAS = "saborgest_sessao_quiosque"
    private const val CHAVE_DADOS = "sessao"
    private const val KEYSTORE = "AndroidKeyStore"
    private const val ALIAS = "saborgest.kiosk.session"
    private const val IV_SIZE = 12

    fun guardar(
        context: Context,
        token: String,
        validadeSegundos: Int,
        colaborador: IdentidadeColaborador,
        controlaPausas: Boolean
    ) {
        require(token.isNotBlank())
        require(validadeSegundos > 0)

        val dados = JSONObject()
            .put("token", token)
            .put("expira_em", System.currentTimeMillis() + validadeSegundos * 1000L)
            .put("colaborador_id", colaborador.id)
            .put("colaborador_nome", colaborador.nome)
            .put("pode_ver_horario", colaborador.podeVerProprioHorario)
            .put("controla_pausas", controlaPausas)
            .toString()

        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        try {
            cipher.init(Cipher.ENCRYPT_MODE, obterOuCriarChave())
        } catch (_: KeyPermanentlyInvalidatedException) {
            eliminarEntradaKeystore()
            cipher.init(Cipher.ENCRYPT_MODE, obterOuCriarChave())
        }
        val cifrado = cipher.doFinal(dados.toByteArray(Charsets.UTF_8))
        val payload = cipher.iv + cifrado

        val guardada = preferencias(context).edit()
            .putString(CHAVE_DADOS, Base64.encodeToString(payload, Base64.NO_WRAP))
            .commit()
        check(guardada) { "Não foi possível guardar a sessão neste tablet." }
    }

    fun carregar(context: Context): SessaoQuiosqueGuardada? {
        val valor = preferencias(context).getString(CHAVE_DADOS, null) ?: return null
        return try {
            val payload = Base64.decode(valor, Base64.NO_WRAP)
            if (payload.size <= IV_SIZE) {
                limpar(context)
                return null
            }

            val key = chaveExistente() ?: run {
                limpar(context)
                return null
            }
            val cipher = Cipher.getInstance("AES/GCM/NoPadding")
            cipher.init(
                Cipher.DECRYPT_MODE,
                key,
                GCMParameterSpec(128, payload.copyOfRange(0, IV_SIZE))
            )
            val texto = cipher.doFinal(payload, IV_SIZE, payload.size - IV_SIZE)
                .toString(Charsets.UTF_8)
            val dados = JSONObject(texto)
            val expiraEm = dados.getLong("expira_em")
            val token = dados.getString("token")

            if (token.isBlank() || expiraEm <= System.currentTimeMillis() + 30_000L) {
                limpar(context)
                return null
            }

            SessaoQuiosqueGuardada(
                token = token,
                expiraEm = expiraEm,
                colaborador = IdentidadeColaborador(
                    id = dados.getInt("colaborador_id"),
                    nome = dados.getString("colaborador_nome"),
                    podeVerProprioHorario = dados.getBoolean("pode_ver_horario")
                ),
                controlaPausas = dados.getBoolean("controla_pausas")
            )
        } catch (_: KeyPermanentlyInvalidatedException) {
            limpar(context)
            eliminarEntradaKeystore()
            null
        } catch (_: BadPaddingException) {
            // Inclui AEADBadTagException: os dados foram alterados ou não pertencem a esta chave.
            limpar(context)
            null
        } catch (_: IllegalBlockSizeException) {
            limpar(context)
            null
        } catch (_: InvalidAlgorithmParameterException) {
            limpar(context)
            null
        } catch (_: IllegalArgumentException) {
            limpar(context)
            null
        } catch (_: JSONException) {
            // O conteúdo foi decifrado, mas já não respeita o formato esperado.
            limpar(context)
            null
        } catch (_: Exception) {
            // Uma falha temporária do Keystore não deve apagar a sessão guardada.
            null
        }
    }

    fun limpar(context: Context) {
        preferencias(context).edit().remove(CHAVE_DADOS).apply()
    }

    private fun preferencias(context: Context) =
        context.getSharedPreferences(PREFERENCIAS, Context.MODE_PRIVATE)

    private fun chaveExistente(): SecretKey? {
        val store = KeyStore.getInstance(KEYSTORE)
        store.load(null)
        return store.getKey(ALIAS, null) as? SecretKey
    }

    private fun eliminarEntradaKeystore() {
        runCatching {
            val store = KeyStore.getInstance(KEYSTORE)
            store.load(null)
            store.deleteEntry(ALIAS)
        }
    }

    private fun obterOuCriarChave(): SecretKey {
        try {
            chaveExistente()?.let { return it }
        } catch (_: KeyPermanentlyInvalidatedException) {
            eliminarEntradaKeystore()
        }
        val generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, KEYSTORE)
        val spec = KeyGenParameterSpec.Builder(
            ALIAS,
            KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT
        )
            .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
            .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
            .setKeySize(256)
            .build()
        generator.init(spec)
        return generator.generateKey()
    }
}
