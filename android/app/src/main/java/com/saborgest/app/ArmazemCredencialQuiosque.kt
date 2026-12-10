package com.saborgest.app

import android.content.Context
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyPermanentlyInvalidatedException
import android.security.keystore.KeyProperties
import android.util.Base64
import java.nio.ByteBuffer
import java.security.InvalidAlgorithmParameterException
import java.security.KeyStore
import javax.crypto.BadPaddingException
import javax.crypto.Cipher
import javax.crypto.IllegalBlockSizeException
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec

/** Resultado da leitura da chave do tablet. */
internal sealed interface ResultadoCredencial
{
    /** A chave foi lida e validada. */
    data class Encontrada(val chaveDispositivo: String) : ResultadoCredencial

    /** Ainda não existe nenhuma chave guardada neste tablet. */
    data object Ausente : ResultadoCredencial

    /** A chave guardada não pode ser recuperada. Os dados inválidos já foram removidos. */
    data object Irrecuperavel : ResultadoCredencial

    /** Falha temporária do Keystore. A chave guardada foi preservada. */
    data object ErroTemporario : ResultadoCredencial
}

/**
 * Guarda a chave do tablet cifrada com uma chave protegida pelo Android Keystore.
 * A chave original não fica armazenada em texto simples nas preferências da app.
 *
 * Só se apaga a credencial quando se prova que não pode ser recuperada. Um erro
 * temporário do Keystore não elimina nada, para o tablet não perder a chave.
 */
internal object ArmazemCredencialQuiosque
{
    private const val NOME_PREFERENCIAS = "saborgest_quiosque_credenciais"
    private const val PREFERENCIA_CHAVE_DISPOSITIVO = "dispositivo_chave"
    private const val FORNECEDOR_KEYSTORE = "AndroidKeyStore"
    private const val ALIAS_CHAVE = "saborgest.kiosk.device"
    private const val TAMANHO_IV = 12
    private val PADRAO_CHAVE_DISPOSITIVO = Regex("^[a-f0-9]{64}$")

    fun load(context: Context): ResultadoCredencial
    {
        val encoded = preferences(context).getString(PREFERENCIA_CHAVE_DISPOSITIVO, null)
            ?: return ResultadoCredencial.Ausente

        val payload = try {
            Base64.decode(encoded, Base64.NO_WRAP)
        } catch (_: IllegalArgumentException) {
            return descartarDadosInvalidos(context)
        }
        if (payload.size <= TAMANHO_IV) return descartarDadosInvalidos(context)

        return try {
            // Se a chave do Keystore desapareceu, os dados guardados nunca mais se decifram.
            val key = chaveExistente() ?: return descartarDadosInvalidos(context)
            val cipher = Cipher.getInstance("AES/GCM/NoPadding")
            val iv = payload.copyOfRange(0, TAMANHO_IV)
            cipher.init(Cipher.DECRYPT_MODE, key, GCMParameterSpec(128, iv))
            val chaveDispositivo = String(
                cipher.doFinal(payload, TAMANHO_IV, payload.size - TAMANHO_IV),
                Charsets.UTF_8
            )

            if (chaveDispositivo.matches(PADRAO_CHAVE_DISPOSITIVO)) {
                ResultadoCredencial.Encontrada(chaveDispositivo)
            } else {
                descartarDadosInvalidos(context)
            }
        } catch (_: KeyPermanentlyInvalidatedException) {
            // A chave do Keystore foi invalidada pelo sistema e já não serve.
            descartarDadosInvalidos(context, eliminarEntradaKeystore = true)
        } catch (_: BadPaddingException) {
            // Inclui AEADBadTagException: a chave existe, mas os dados não correspondem.
            descartarDadosInvalidos(context)
        } catch (_: IllegalBlockSizeException) {
            descartarDadosInvalidos(context)
        } catch (_: InvalidAlgorithmParameterException) {
            descartarDadosInvalidos(context)
        } catch (_: Exception) {
            // Qualquer outra falha pode ser passageira (Keystore ocupado, ecrã bloqueado, etc.).
            ResultadoCredencial.ErroTemporario
        }
    }

    fun save(context: Context, chaveDispositivo: String)
    {
        require(chaveDispositivo.matches(PADRAO_CHAVE_DISPOSITIVO)) {
            "A chave do tablet tem de conter 64 caracteres hexadecimais."
        }

        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        try {
            cipher.init(Cipher.ENCRYPT_MODE, obterOuCriarChave())
        } catch (_: KeyPermanentlyInvalidatedException) {
            // Uma chave invalidada só pode ser substituída por uma nova.
            eliminarEntradaKeystore()
            cipher.init(Cipher.ENCRYPT_MODE, obterOuCriarChave())
        }
        val encrypted = cipher.doFinal(chaveDispositivo.toByteArray(Charsets.UTF_8))
        val payload = ByteBuffer.allocate(cipher.iv.size + encrypted.size)
            .put(cipher.iv)
            .put(encrypted)
            .array()

        val guardada = preferences(context).edit()
            .putString(PREFERENCIA_CHAVE_DISPOSITIVO, Base64.encodeToString(payload, Base64.NO_WRAP))
            .commit()
        check(guardada) { "Não foi possível guardar a chave deste tablet neste dispositivo." }
    }

    /** Remove a chave guardada, mas mantém a chave do Keystore para uma nova utilização. */
    fun clear(context: Context)
    {
        preferences(context).edit().remove(PREFERENCIA_CHAVE_DISPOSITIVO).apply()
    }

    /** Remove a chave guardada e a entrada do Keystore. Só deve ser usado por decisão do utilizador. */
    fun reset(context: Context)
    {
        clear(context)
        eliminarEntradaKeystore()
    }

    private fun descartarDadosInvalidos(
        context: Context,
        eliminarEntradaKeystore: Boolean = false
    ): ResultadoCredencial
    {
        clear(context)
        if (eliminarEntradaKeystore) eliminarEntradaKeystore()
        return ResultadoCredencial.Irrecuperavel
    }

    private fun preferences(context: Context) =
        context.getSharedPreferences(NOME_PREFERENCIAS, Context.MODE_PRIVATE)

    private fun chaveExistente(): SecretKey?
    {
        val keyStore = KeyStore.getInstance(FORNECEDOR_KEYSTORE)
        keyStore.load(null)
        return keyStore.getKey(ALIAS_CHAVE, null) as? SecretKey
    }

    private fun obterOuCriarChave(): SecretKey
    {
        chaveExistente()?.let { return it }

        val generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, FORNECEDOR_KEYSTORE)
        val specification = KeyGenParameterSpec.Builder(
            ALIAS_CHAVE,
            KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT
        )
            .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
            .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
            .setKeySize(256)
            .build()

        generator.init(specification)
        return generator.generateKey()
    }

    private fun eliminarEntradaKeystore()
    {
        runCatching {
            val keyStore = KeyStore.getInstance(FORNECEDOR_KEYSTORE)
            keyStore.load(null)
            keyStore.deleteEntry(ALIAS_CHAVE)
        }
    }
}
