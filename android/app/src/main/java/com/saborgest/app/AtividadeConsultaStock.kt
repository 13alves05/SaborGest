package com.saborgest.app

import android.os.Bundle
import android.view.WindowManager
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.google.gson.JsonParser
import com.journeyapps.barcodescanner.ScanContract
import com.journeyapps.barcodescanner.ScanOptions
import com.saborgest.app.databinding.AtividadeConsultaStockBinding
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.util.Locale

/**
 * Permite ao colaborador ler um código de barras e consultar o produto
 * no stock do estabelecimento associado à sua sessão autenticada.
 */
class AtividadeConsultaStock : AppCompatActivity() {
    private lateinit var binding: AtividadeConsultaStockBinding
    private var token: String? = null
    private var chaveDispositivo: String? = null
    private var pedidoEmCurso = false

    private val scanner = registerForActivityResult(ScanContract()) { result ->
        result.contents?.let { codigo ->
            binding.campoCodigoBarras.setText(codigo)
            consultarProduto(codigo)
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        window.setFlags(WindowManager.LayoutParams.FLAG_SECURE, WindowManager.LayoutParams.FLAG_SECURE)
        binding = AtividadeConsultaStockBinding.inflate(layoutInflater)
        setContentView(binding.root)

        token = intent.getStringExtra(EXTRA_TOKEN)
        chaveDispositivo = intent.getStringExtra(EXTRA_CHAVE_DISPOSITIVO)
        if (token.isNullOrBlank() || chaveDispositivo.isNullOrBlank()) {
            mostrarEstado(getString(R.string.stock_colaborador_sessao_necessaria), true)
            finish()
            return
        }

        binding.btnLer.setOnClickListener {
            scanner.launch(
                ScanOptions().apply {
                    setPrompt(getString(R.string.prompt_codigo_barras))
                    setBeepEnabled(false)
                    setDesiredBarcodeFormats(ScanOptions.ONE_D_CODE_TYPES)
                }
            )
        }
        binding.btnProcurar.setOnClickListener {
            consultarProduto(binding.campoCodigoBarras.text.toString().trim())
        }
    }

    private fun consultarProduto(codigo: String) {
        if (codigo.isBlank()) {
            mostrarEstado(getString(R.string.codigo_barras_obrigatorio), true)
            return
        }
        val tokenAtual = token
        val chaveAtual = chaveDispositivo
        if (tokenAtual.isNullOrBlank() || chaveAtual.isNullOrBlank()) {
            mostrarEstado(getString(R.string.stock_colaborador_sessao_necessaria), true)
            return
        }
        if (pedidoEmCurso) return

        pedidoEmCurso = true
        binding.btnLer.isEnabled = false
        binding.btnProcurar.isEnabled = false
        binding.txtCodigoLido.text = getString(R.string.stock_codigo_lido, codigo)
        binding.txtDetalheProduto.text = ""

        lifecycleScope.launch {
            try {
                val response = withContext(Dispatchers.IO) {
                    ClienteApi.service.produtoStockQuiosque(
                        "Bearer $tokenAtual",
                        chaveAtual,
                        codigo
                    )
                }
                val body = response.body()
                val dados = body?.data
                if (!response.isSuccessful || body?.ok != true || dados == null) {
                    val mensagem = try {
                        JsonParser.parseString(response.errorBody()?.string() ?: "")
                            .asJsonObject.getAsJsonObject("erro")?.get("mensagem")?.asString
                    } catch (_: Exception) { null }
                    mostrarEstado(
                        mensagem ?: body?.error?.mensagem ?: getString(R.string.erro_consulta_produto),
                        true
                    )
                    if (response.code() == 401 || response.code() == 403) {
                        token = null
                        setResult(
                            RESULT_OK,
                            android.content.Intent().putExtra(EXTRA_SESSAO_INVALIDA, true)
                        )
                        finish()
                        return@launch
                    }
                    return@launch
                }

                val produto = dados.produtos.firstOrNull()
                if (produto == null) {
                    binding.txtDetalheProduto.text = getString(R.string.stock_produto_nao_encontrado)
                    mostrarEstado(getString(R.string.stock_consulta_concluida))
                } else {
                    val categoria = produto.category?.takeIf { it.isNotBlank() }
                        ?.let { "\n" + getString(R.string.stock_categoria) + ": " + it } ?: ""
                    val aviso = if (produto.stockBaixo || produto.quantity <= produto.quantidadeMinima) {
                        "\n" + getString(R.string.aviso_stock_baixo)
                    } else ""
                    binding.txtDetalheProduto.text = buildString {
                        append(produto.nome)
                        append(categoria)
                        append("\n" + getString(R.string.stock_atual) + ": ")
                        append(formatarQuantidade(produto.quantity))
                        append(' ')
                        append(produto.unit)
                        append("\n" + getString(R.string.stock_minimo) + ": ")
                        append(formatarQuantidade(produto.quantidadeMinima))
                        append(' ')
                        append(produto.unit)
                        append(aviso)
                    }
                    mostrarEstado(getString(R.string.stock_consulta_concluida))
                }
            } catch (_: Exception) {
                mostrarEstado(getString(R.string.erro_consulta_produto), true)
            } finally {
                pedidoEmCurso = false
                val sessaoDisponivel = !token.isNullOrBlank()
                binding.btnLer.isEnabled = sessaoDisponivel
                binding.btnProcurar.isEnabled = sessaoDisponivel
            }
        }
    }

    private fun formatarQuantidade(valor: Double): String =
        String.format(Locale.getDefault(), "%.3f", valor)

    private fun mostrarEstado(mensagem: String, erro: Boolean = false) {
        binding.txtEstado.text = mensagem
        binding.txtEstado.setTextColor(
            getColor(if (erro) android.R.color.holo_red_dark else android.R.color.holo_green_dark)
        )
    }

    companion object {
        const val EXTRA_TOKEN = "com.saborgest.app.EXTRA_STOCK_TOKEN"
        const val EXTRA_CHAVE_DISPOSITIVO = "com.saborgest.app.EXTRA_STOCK_DEVICE_KEY"
        const val EXTRA_SESSAO_INVALIDA = "com.saborgest.app.EXTRA_STOCK_SESSION_INVALID"
    }
}
