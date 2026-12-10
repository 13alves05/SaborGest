package com.saborgest.app

import android.content.Context
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyPermanentlyInvalidatedException
import android.security.keystore.KeyProperties
import android.util.Base64
import org.json.JSONException
import org.json.JSONObject
import java.security.InvalidAlgorithmParameterException
import java.security.KeyStore
import javax.crypto.BadPaddingException
import javax.crypto.Cipher
import javax.crypto.IllegalBlockSizeException
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec

/** Guarda a sessão da gerência cifrada, limitada à validade do JWT recebido da API. */
internal object ArmazemSessaoGerencia {
    private const val PREFERENCIAS = "saborgest_sessao_gerencia"
    private const val CHAVE_DADOS = "sessao"
    private const val CHAVE_MOVIMENTO_PENDENTE = "movimento_stock_pendente"
    private const val KEYSTORE = "AndroidKeyStore"
    private const val ALIAS = "saborgest.management.session"
    private const val ALIAS_MOVIMENTO_PENDENTE = "saborgest.stock.pending"
    private const val IV_SIZE = 12

    data class Sessao(val token: String, val expiraEm: Long, val gerenteId: Int, val estabelecimentoId: Int)

    data class MovimentoPendente(
        val chave: String,
        val gerenteId: Int,
        val estabelecimentoId: Int,
        val produtoId: Long,
        val codigoBarras: String,
        val nomeProduto: String,
        val unidade: String,
        val tipo: String,
        val quantidade: Double,
        val nota: String?
    )

    fun guardarMovimentoPendente(context: Context, movimento: MovimentoPendente) {
        require(movimento.chave.isNotBlank())
        require(movimento.gerenteId > 0 && movimento.estabelecimentoId > 0)
        require(movimento.produtoId > 0)
        require(movimento.tipo in setOf("entrada_stock", "saida_stock", "desperdicio", "ajuste"))
        require(movimento.quantidade.isFinite() && movimento.quantidade >= 0.0)

        val dados = JSONObject()
            .put("chave", movimento.chave)
            .put("gerente_id", movimento.gerenteId)
            .put("estabelecimento_id", movimento.estabelecimentoId)
            .put("produto_id", movimento.produtoId)
            .put("codigo_barras", movimento.codigoBarras)
            .put("nome_produto", movimento.nomeProduto)
            .put("unidade", movimento.unidade)
            .put("tipo", movimento.tipo)
            .put("quantidade", movimento.quantidade)
            .put("nota", movimento.nota)
            .toString()

        val cifrado = cifrar(dados, ALIAS_MOVIMENTO_PENDENTE)
        val guardado = preferencias(context).edit()
            .putString(CHAVE_MOVIMENTO_PENDENTE, cifrado)
            .commit()
        check(guardado) { "Não foi possível guardar o movimento pendente de forma segura." }
    }

    fun carregarMovimentoPendente(context: Context): MovimentoPendente? {
        val valor = preferencias(context).getString(CHAVE_MOVIMENTO_PENDENTE, null) ?: return null
        return try {
            val dados = JSONObject(decifrar(valor, ALIAS_MOVIMENTO_PENDENTE))
            MovimentoPendente(
                chave = dados.getString("chave"),
                gerenteId = dados.getInt("gerente_id"),
                estabelecimentoId = dados.getInt("estabelecimento_id"),
                produtoId = dados.getLong("produto_id"),
                codigoBarras = dados.getString("codigo_barras"),
                nomeProduto = dados.getString("nome_produto"),
                unidade = dados.getString("unidade"),
                tipo = dados.getString("tipo"),
                quantidade = dados.getDouble("quantidade"),
                nota = dados.optString("nota").takeIf { !dados.isNull("nota") }
            ).also {
                require(it.chave.isNotBlank() && it.gerenteId > 0 && it.estabelecimentoId > 0)
                require(it.produtoId > 0)
                require(it.tipo in setOf("entrada_stock", "saida_stock", "desperdicio", "ajuste"))
                require(it.quantidade.isFinite() && it.quantidade >= 0.0)
            }
        } catch (excecao: Exception) {
            // Nunca substituir/apagar silenciosamente uma operação cujo resultado remoto pode ser ambíguo.
            throw IllegalStateException(
                "Não foi possível recuperar a operação de stock cifrada. Consulte o histórico antes de a limpar.",
                excecao
            )
        }
    }

    fun limparMovimentoPendente(context: Context) {
        val removido = preferencias(context).edit().remove(CHAVE_MOVIMENTO_PENDENTE).commit()
        check(removido) { "Não foi possível limpar o movimento já confirmado." }
    }

    private fun cifrar(texto: String, alias: String): String {
        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        try {
            cipher.init(Cipher.ENCRYPT_MODE, obterOuCriarChave(alias))
        } catch (_: KeyPermanentlyInvalidatedException) {
            eliminarEntradaKeystore(alias)
            cipher.init(Cipher.ENCRYPT_MODE, obterOuCriarChave(alias))
        }
        val payload = cipher.iv + cipher.doFinal(texto.toByteArray(Charsets.UTF_8))
        return Base64.encodeToString(payload, Base64.NO_WRAP)
    }

    private fun decifrar(valor: String, alias: String): String {
        val payload = Base64.decode(valor, Base64.NO_WRAP)
        require(payload.size > IV_SIZE)
        val key = chaveExistente(alias) ?: throw IllegalStateException("Chave de cifragem indisponível.")
        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        cipher.init(
            Cipher.DECRYPT_MODE,
            key,
            GCMParameterSpec(128, payload.copyOfRange(0, IV_SIZE))
        )
        return cipher.doFinal(payload, IV_SIZE, payload.size - IV_SIZE)
            .toString(Charsets.UTF_8)
    }

    fun guardar(context: Context, token: String, validadeSegundos: Int, gerenteId: Int, estabelecimentoId: Int) {
        require(token.isNotBlank())
        require(validadeSegundos > 0)
        require(gerenteId > 0 && estabelecimentoId > 0)

        val dados = JSONObject()
            .put("token", token)
            .put("expira_em", System.currentTimeMillis() + validadeSegundos * 1000L)
            .put("gerente_id", gerenteId)
            .put("estabelecimento_id", estabelecimentoId)
            .toString()

        val cipher = Cipher.getInstance("AES/GCM/NoPadding")
        try {
            cipher.init(Cipher.ENCRYPT_MODE, obterOuCriarChave())
        } catch (_: KeyPermanentlyInvalidatedException) {
            // A chave deixou de ser utilizável. Descarta-se a entrada antiga e cria-se uma nova.
            eliminarEntradaKeystore()
            cipher.init(Cipher.ENCRYPT_MODE, obterOuCriarChave())
        }
        val cifrado = cipher.doFinal(dados.toByteArray(Charsets.UTF_8))
        val payload = cipher.iv + cifrado
        val guardada = preferencias(context).edit()
            .putString(CHAVE_DADOS, Base64.encodeToString(payload, Base64.NO_WRAP))
            .commit()
        check(guardada) { "Não foi possível guardar a sessão da gerência neste dispositivo." }
    }

    fun carregar(context: Context): Sessao? {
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
            val gerenteId = dados.getInt("gerente_id")
            val estabelecimentoId = dados.getInt("estabelecimento_id")
            if (token.isBlank() || gerenteId <= 0 || estabelecimentoId <= 0 || expiraEm <= System.currentTimeMillis() + 30_000L) {
                limpar(context)
                return null
            }
            Sessao(token, expiraEm, gerenteId, estabelecimentoId)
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
            // Base64 inválido ou payload com formato impossível.
            limpar(context)
            null
        } catch (_: JSONException) {
            // Conteúdo cifrado que já não corresponde ao formato esperado.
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

    private fun chaveExistente(alias: String = ALIAS): SecretKey? {
        val store = KeyStore.getInstance(KEYSTORE)
        store.load(null)
        return store.getKey(alias, null) as? SecretKey
    }

    private fun eliminarEntradaKeystore(alias: String = ALIAS) {
        runCatching {
            val store = KeyStore.getInstance(KEYSTORE)
            store.load(null)
            store.deleteEntry(alias)
        }
    }

    private fun obterOuCriarChave(alias: String = ALIAS): SecretKey {
        try {
            chaveExistente(alias)?.let { return it }
        } catch (_: KeyPermanentlyInvalidatedException) {
            eliminarEntradaKeystore(alias)
        }
        val generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, KEYSTORE)
        val spec = KeyGenParameterSpec.Builder(
            alias,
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
