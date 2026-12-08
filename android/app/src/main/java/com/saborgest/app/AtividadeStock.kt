package com.saborgest.app

import android.os.Bundle
import android.view.View
import android.view.WindowManager
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.google.gson.JsonParser
import com.journeyapps.barcodescanner.ScanContract
import com.journeyapps.barcodescanner.ScanOptions
import com.saborgest.app.databinding.AtividadeStockBinding
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import retrofit2.Response
import java.util.Locale

/*
 * Este ecrã trata da gestão de stock na aplicação Android.
 * Os pedidos e as validações são feitos pela API do SaborGest.
 */
class AtividadeStock : AppCompatActivity()
{
    private lateinit var binding: AtividadeStockBinding

    private var token: String? = null
    private var product: ProdutoStock? = null
    private var pedidoEmCurso = false

    // A leitura do código de barras usa a câmara do dispositivo.
    private val scanner = registerForActivityResult(ScanContract()) { result ->
        result.contents?.let { barcode ->
            binding.campoCodigoBarras.setText(barcode)
            procurarProduto(barcode)
        }
    }

    /** Prepara o ecrã de gestão de stock. */
    override fun onCreate(savedInstanceState: Bundle?)
    {
        super.onCreate(savedInstanceState)

        // Este ecrã pede a palavra-passe da gerência: impede capturas e a miniatura nos recentes.
        window.setFlags(WindowManager.LayoutParams.FLAG_SECURE, WindowManager.LayoutParams.FLAG_SECURE)

        binding = AtividadeStockBinding.inflate(layoutInflater)
        setContentView(binding.root)

        definirOuvintes()
        definirOcupado(false)
    }

    /** Liga os botões do ecrã às ações de stock. */
    private fun definirOuvintes()
    {
        binding.btnEntrar.setOnClickListener {
            login()
        }

        binding.btnTerminarSessao.setOnClickListener {
            logout()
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
            procurarProduto(binding.campoCodigoBarras.text.toString().trim())
        }

        binding.btnEntradaStock.setOnClickListener {
            guardarMovimento("entrada_stock")
        }

        binding.btnSaidaStock.setOnClickListener {
            guardarMovimento("saida_stock")
        }

        binding.btnDesperdicio.setOnClickListener {
            guardarMovimento("desperdicio")
        }
    }

    // A sessão de gerência fica apenas em memória e é validada pelo servidor.
    /** Valida as credenciais da gerência e inicia a sessão. */
    private fun login()
    {
        val login = binding.campoUtilizador.text.toString().trim()
        val password = binding.campoPalavraPasse.text.toString()

        if (login.isBlank() || password.isBlank())
        {
            mostrarMensagem(getString(R.string.credenciais_obrigatorias), error = true)
            return
        }

        request(
            call = {
                ClienteApi.service.iniciarSessaoGerente(
                    PedidoInicioSessaoGerente(login, password)
                )
            },
            mensagemErroRede = getString(R.string.erro_login_rede)
        ) { result ->
            token = result.token
            binding.campoPalavraPasse.setText("")

            mostrarMensagem(getString(R.string.sessao_stock_iniciada))
        }
    }

    // O código de barras identifica um artigo já criado no painel Web.
    /** Procura um produto pelo código de barras indicado. */
    private fun procurarProduto(barcode: String)
    {
        if (barcode.isBlank())
        {
            mostrarMensagem(getString(R.string.codigo_barras_obrigatorio), error = true)
            return
        }

        val authorization = authorization() ?: return

        request(
            call = {
                ClienteApi.service.produtosStock(
                    authorization,
                    barcode
                )
            },
            mensagemErroRede = getString(R.string.erro_consulta_produto)
        ) { result ->
            product = result.produtos.firstOrNull {
                it.barcode == barcode
            }

            val found = product

            if (found == null)
            {
                mostrarMensagem(
                    getString(R.string.produto_nao_encontrado)
                )
                return@request
            }

            val mensagemStockBaixo = if (
                found.quantity <= found.quantidadeMinima
            )
            {
                "\n" + getString(R.string.aviso_stock_baixo)
            }
            else
            {
                ""
            }

            val mensagem = buildString {
                append(found.nome)
                append("\n" + getString(R.string.stock_atual) + ": ")
                append(formatarQuantidade(found.quantity))
                append(' ')
                append(found.unit)
                append("\n" + getString(R.string.stock_minimo) + ": ")
                append(formatarQuantidade(found.quantidadeMinima))
                append(' ')
                append(found.unit)
                append(mensagemStockBaixo)
            }

            mostrarMensagem(mensagem)
        }
    }

    // A API valida o movimento e devolve a quantidade atualizada.
    /** Envia à API um movimento de entrada, saída ou desperdício. */
    private fun guardarMovimento(type: String)
    {
        val authorization = authorization() ?: return
        val produtoAtual = product

        if (produtoAtual == null)
        {
            mostrarMensagem(getString(R.string.pesquise_produto_primeiro), error = true)
            return
        }

        val quantity = binding.campoQuantidade.text.toString()
            .replace(',', '.')
            .toDoubleOrNull()

        if (quantity == null || !quantity.isFinite() || quantity <= 0)
        {
            mostrarMensagem(getString(R.string.quantidade_positiva), error = true)
            return
        }

        request(
            call = {
                ClienteApi.service.movimentoStock(
                    authorization,
                    PedidoMovimentoStock(
                        produtoId = produtoAtual.id,
                        tipoMovimento = type,
                        quantity = quantity,
                        note = "Registado na aplicação Android"
                    )
                )
            },
            mensagemErroRede =
                getString(R.string.erro_movimento_stock)
        ) { result ->
            binding.campoQuantidade.setText("")

            // A resposta já contém o stock final; não é necessário repetir o pedido.
            product = produtoAtual.copy(
                quantity = result.quantidadeDepois,
                stockBaixo = result.stockBaixo
            )

            mostrarMensagem(
                result.mensagem +
                    " " + getString(R.string.stock_atual) + ": " +
                    formatarQuantidade(result.quantidadeDepois) +
                    " " +
                    produtoAtual.unit +
                    if (result.stockBaixo) "\n" + getString(R.string.aviso_stock_baixo) else ""
            )
        }
    }

    // Termina a sessão da gerência e limpa os dados que ficaram no ecrã.
    /** Termina a sessão de gestão de stock. */
    private fun logout()
    {
        token = null
        product = null

        binding.campoUtilizador.text.clear()
        binding.campoPalavraPasse.text.clear()
        binding.campoCodigoBarras.text.clear()
        binding.campoQuantidade.text.clear()

        mostrarMensagem(getString(R.string.sessao_terminada))
        definirOcupado(false)
    }

    // Os pedidos de stock só são enviados depois de iniciar sessão.
    /** Devolve o cabeçalho de autorização se existir uma sessão válida. */
    private fun authorization(): String?
    {
        val tokenAtual = token

        if (tokenAtual == null)
        {
            mostrarMensagem(getString(R.string.login_necessario_stock), error = true)
            return null
        }

        return "Bearer $tokenAtual"
    }

    /** Formata uma quantidade para apresentar no ecrã. */
    private fun formatarQuantidade(value: Double): String
    {
        return String.format(Locale("pt", "PT"), "%.3f", value)
    }

    // Ativa os controlos adequados ao estado da sessão e dos pedidos.
    /** Ativa ou desativa os controlos enquanto decorre um pedido. */
    private fun definirOcupado(busy: Boolean)
    {
        pedidoEmCurso = busy

        val sessaoIniciada = !token.isNullOrBlank()

        binding.btnEntrar.isEnabled = !busy && !sessaoIniciada
        binding.btnTerminarSessao.isEnabled = !busy && sessaoIniciada

        binding.campoUtilizador.visibility = if (sessaoIniciada) View.GONE else View.VISIBLE
        binding.campoPalavraPasse.visibility = if (sessaoIniciada) View.GONE else View.VISIBLE
        binding.btnEntrar.visibility = if (sessaoIniciada) View.GONE else View.VISIBLE
        binding.btnTerminarSessao.visibility = if (sessaoIniciada) View.VISIBLE else View.GONE
        binding.campoUtilizador.isEnabled = !busy && !sessaoIniciada
        binding.campoPalavraPasse.isEnabled = !busy && !sessaoIniciada
        binding.btnLer.isEnabled = !busy && sessaoIniciada
        binding.btnProcurar.isEnabled = !busy && sessaoIniciada
        binding.campoCodigoBarras.isEnabled = !busy && sessaoIniciada
        binding.campoQuantidade.isEnabled = !busy && sessaoIniciada
        binding.btnEntradaStock.isEnabled = !busy && sessaoIniciada
        binding.btnSaidaStock.isEnabled = !busy && sessaoIniciada
        binding.btnDesperdicio.isEnabled = !busy && sessaoIniciada
    }

    /** Apresenta uma mensagem ao utilizador. */
    private fun mostrarMensagem(
        mensagem: String,
        error: Boolean = false
    )
    {
        binding.txtEstado.text = mensagem

        binding.txtEstado.setTextColor(
            getColor(
                if (error)
                {
                    android.R.color.holo_red_dark
                }
                else
                {
                    android.R.color.holo_green_dark
                }
            )
        )
    }

    // Centraliza os pedidos à API, incluindo erros HTTP e falhas de ligação.
    // Impede pedidos simultâneos para evitar movimentos duplicados por toques repetidos.
    private fun <T> request(
        call: suspend () -> Response<RespostaApi<T>>,
        mensagemErroRede: String = getString(R.string.erro_contacto_servidor),
        onSuccess: (T) -> Unit
    )
    {
        if (pedidoEmCurso)
        {
            return
        }

        val tinhaSessao = !token.isNullOrBlank()

        definirOcupado(true)

        lifecycleScope.launch {
            try
            {
                val response = withContext(Dispatchers.IO) {
                    call()
                }

                val body = response.body()

                if (!response.isSuccessful || body?.ok != true || body.data == null)
                {
                    val mensagem = try
                    {
                        JsonParser.parseString(
                            response.corpoErro()?.string() ?: ""
                        )
                            .asJsonObject
                            .getAsJsonObject("erro")
                            ?.get("mensagem")
                            ?.asString
                    }
                    catch (_: Exception)
                    {
                        null
                    }

                    val mensagemErro = mensagem
                        ?: body?.error?.mensagem
                        ?: getString(R.string.erro_pedido_stock)

                    if (tinhaSessao && (response.code() == 401 || response.code() == 403))
                    {
                        token = null
                        product = null
                        binding.campoPalavraPasse.setText("")
                        mostrarMensagem(getString(R.string.sessao_expirada_stock), error = true)
                    }
                    else
                    {
                        mostrarMensagem(mensagemErro, error = true)
                    }

                    return@launch
                }

                onSuccess(body.data)
            }
            catch (_: Exception)
            {
                mostrarMensagem(mensagemErroRede, error = true)
            }
            finally
            {
                definirOcupado(false)
            }
        }
    }
}
