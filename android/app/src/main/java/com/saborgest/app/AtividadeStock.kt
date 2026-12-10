package com.saborgest.app

import android.os.Bundle
import android.text.Editable
import android.text.TextWatcher
import android.view.View
import android.view.WindowManager
import androidx.appcompat.app.AlertDialog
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
import java.util.UUID

/*
 * Este ecrã trata da gestão de stock na aplicação Android.
 * Os pedidos e as validações são feitos pela API do SaborGest.
 */
class AtividadeStock : AppCompatActivity()
{
    private lateinit var binding: AtividadeStockBinding

    private var token: String? = null
    private var gerenteId: Int? = null
    private var estabelecimentoId: Int? = null
    private var product: ProdutoStock? = null
    private var pedidoEmCurso = false
    private var movimentoPendente: ArmazemSessaoGerencia.MovimentoPendente? = null
    private var movimentoPendenteIndisponivel = false
    private var dialogoMovimentoPendenteVisivel = false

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
        try {
            movimentoPendente = ArmazemSessaoGerencia.carregarMovimentoPendente(this)
        } catch (_: Exception) {
            movimentoPendenteIndisponivel = true
        }
        restaurarSessaoGuardada()
        definirOcupado(false)
        perguntarRetomarMovimentoPendente()
    }

    /** Liga os botões do ecrã às ações de stock. */
    private fun definirOuvintes()
    {
        binding.campoCodigoBarras.addTextChangedListener(object : TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) = Unit

            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int)
            {
                val produtoSelecionado = product ?: return
                if (produtoSelecionado.barcode != s?.toString()?.trim())
                {
                    product = null
                    binding.campoQuantidade.text.clear()
                    mostrarMensagem(getString(R.string.pesquise_produto_primeiro), error = true)
                }
            }

            override fun afterTextChanged(s: Editable?) = Unit
        })

        binding.btnEntrar.setOnClickListener {
            login()
        }

        binding.btnVoltarMenu.setOnClickListener {
            finish()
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

    // A sessão de gerência é guardada cifrada no Keystore e validada pelo servidor.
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
            gerenteId = result.user.id
            estabelecimentoId = result.user.estabelecimentoId
            binding.campoPalavraPasse.setText("")
            val guardada = runCatching {
                ArmazemSessaoGerencia.guardar(this, result.token, result.expiraEm, result.user.id, result.user.estabelecimentoId)
            }.isSuccess

            mostrarMensagem(
                getString(if (guardada) R.string.sessao_stock_iniciada else R.string.sessao_gerencia_nao_guardada),
                error = !guardada
            )
            perguntarRetomarMovimentoPendente()
        }
    }

    /** Recupera a sessão cifrada da gerência se o token ainda estiver dentro da validade local. */
    private fun restaurarSessaoGuardada()
    {
        val sessao = ArmazemSessaoGerencia.carregar(this) ?: return
        token = sessao.token
        gerenteId = sessao.gerenteId
        estabelecimentoId = sessao.estabelecimentoId
        mostrarMensagem(getString(R.string.sessao_gerencia_recuperada))
    }

    // O código de barras identifica um artigo já criado no painel Web.
    /** Procura um produto pelo código de barras indicado. */
    private fun procurarProduto(barcode: String)
    {
        // Uma nova pesquisa invalida sempre a seleção anterior, mesmo que a rede falhe.
        product = null
        binding.campoQuantidade.text.clear()
        mostrarMensagem(getString(R.string.pesquise_produto_primeiro), error = true)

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
        if (movimentoPendenteIndisponivel) {
            perguntarRetomarMovimentoPendente()
            return
        }
        if (movimentoPendente != null) {
            perguntarRetomarMovimentoPendente()
            return
        }
        if (authorization() == null) return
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

        val identidadeGerente = gerenteId
        val identidadeEstabelecimento = estabelecimentoId
        if (identidadeGerente == null || identidadeEstabelecimento == null) {
            mostrarMensagem(getString(R.string.login_necessario_stock), error = true)
            return
        }

        val pendente = ArmazemSessaoGerencia.MovimentoPendente(
            chave = UUID.randomUUID().toString(),
            gerenteId = identidadeGerente,
            estabelecimentoId = identidadeEstabelecimento,
            produtoId = produtoAtual.id,
            codigoBarras = produtoAtual.barcode.orEmpty(),
            nomeProduto = produtoAtual.nome,
            unidade = produtoAtual.unit,
            tipo = type,
            quantidade = quantity,
            nota = "Registado na aplicação Android"
        )

        try {
            // A chave e o payload ficam cifrados no dispositivo antes de qualquer pedido HTTP.
            ArmazemSessaoGerencia.guardarMovimentoPendente(this, pendente)
            movimentoPendente = pendente
        } catch (_: Exception) {
            mostrarMensagem(
                getString(R.string.stock_pendente_guardar_falhou),
                error = true
            )
            return
        }

        enviarMovimentoPendente()
    }

    // Reenvia exatamente o mesmo payload e a mesma chave até existir uma resposta confirmada.
    private fun enviarMovimentoPendente()
    {
        val authorization = authorization() ?: return
        val pendente = movimentoPendente ?: return
        if (pendente.gerenteId != gerenteId || pendente.estabelecimentoId != estabelecimentoId) {
            mostrarMensagem(getString(R.string.stock_pendente_outra_conta), error = true)
            return
        }

        request(
            call = {
                ClienteApi.service.movimentoStock(
                    authorization,
                    pendente.chave,
                    PedidoMovimentoStock(
                        produtoId = pendente.produtoId,
                        tipoMovimento = pendente.tipo,
                        quantity = pendente.quantidade,
                        note = pendente.nota
                    )
                )
            },
            mensagemErroRede = getString(R.string.erro_movimento_stock),
            onHttpFailure = { _, codigo ->
                // Só descartamos a chave quando a API identifica uma rejeição anterior à gravação.
                // Códigos desconhecidos, conflito de chave, 401/403 e respostas ambíguas preservam-na.
                val rejeicaoSemGravacao = codigo in setOf(
                    "tipo_movimento_invalido",
                    "quantidade_invalida",
                    "nota_invalida",
                    "precisao_quantidade_invalida",
                    "chave_idempotencia_obrigatoria",
                    "chave_idempotencia_invalida",
                    "produto_nao_encontrado",
                    "quantidade_stock_invalida",
                    "stock_ficaria_negativo",
                    "limite_stock_excedido"
                )
                if (rejeicaoSemGravacao) {
                    ArmazemSessaoGerencia.limparMovimentoPendente(this)
                    movimentoPendente = null
                }
            },
            onNetworkFailure = {
                perguntarRetomarMovimentoPendente()
            }
        ) { result ->
            val mensagem = if (result.repetido) {
                getString(R.string.stock_movimento_ja_registado) +
                    " " + formatarQuantidade(result.quantidadeDepois) +
                    " " + pendente.unidade + ". " +
                    getString(R.string.stock_repesquisar_atual)
            } else {
                result.mensagem +
                    " " + getString(R.string.stock_depois_movimento) + " " +
                    formatarQuantidade(result.quantidadeDepois) +
                    " " + pendente.unidade +
                    if (result.stockBaixo) "\n" + getString(R.string.aviso_stock_baixo) else ""
            }

            // Mostra primeiro o resultado; só depois remove a chave persistida.
            mostrarMensagem(mensagem)
            ArmazemSessaoGerencia.limparMovimentoPendente(this)
            movimentoPendente = null
            product = null
            binding.campoQuantidade.text.clear()
            binding.campoCodigoBarras.setText(pendente.codigoBarras)
        }
    }

    private fun perguntarRetomarMovimentoPendente()
    {
        if (movimentoPendenteIndisponivel) {
            perguntarReconciliacaoManual()
            return
        }
        val pendente = movimentoPendente ?: return
        if (token.isNullOrBlank()) {
            mostrarMensagem(
                getString(R.string.stock_pendente_login),
                error = true
            )
            return
        }
        if (pendente.gerenteId != gerenteId || pendente.estabelecimentoId != estabelecimentoId) {
            mostrarMensagem(getString(R.string.stock_pendente_outra_conta), error = true)
            return
        }
        if (dialogoMovimentoPendenteVisivel || isFinishing || isDestroyed) return

        dialogoMovimentoPendenteVisivel = true
        AlertDialog.Builder(this)
            .setTitle(R.string.stock_pendente_dialog_titulo)
            .setMessage(
                getString(R.string.stock_pendente_dialog_mensagem, pendente.nomeProduto)
            )
            .setPositiveButton(R.string.stock_pendente_verificar) { _, _ ->
                enviarMovimentoPendente()
            }
            .setNeutralButton(R.string.stock_pendente_confirmado_historico) { _, _ ->
                confirmarPendenciaNoHistorico()
            }
            .setNegativeButton(R.string.stock_pendente_mais_tarde, null)
            .setOnDismissListener {
                dialogoMovimentoPendenteVisivel = false
            }
            .show()
    }

    private fun perguntarReconciliacaoManual()
    {
        if (dialogoMovimentoPendenteVisivel || isFinishing || isDestroyed) return
        dialogoMovimentoPendenteVisivel = true

        AlertDialog.Builder(this)
            .setTitle(R.string.stock_pendente_inacessivel_titulo)
            .setMessage(
                getString(R.string.stock_pendente_inacessivel_mensagem)
            )
            .setPositiveButton(R.string.stock_pendente_tentar_recuperar) { _, _ ->
                try {
                    movimentoPendente = ArmazemSessaoGerencia.carregarMovimentoPendente(this)
                    movimentoPendenteIndisponivel = false
                    mostrarMensagem(
                        if (movimentoPendente == null) getString(R.string.stock_pendente_sem_registo)
                        else getString(R.string.stock_pendente_recuperado)
                    )
                    binding.root.post { perguntarRetomarMovimentoPendente() }
                } catch (_: Exception) {
                    mostrarMensagem(
                        getString(R.string.stock_pendente_recuperacao_falhou),
                        error = true
                    )
                }
            }
            .setNeutralButton(R.string.stock_pendente_confirmado_historico) { _, _ ->
                confirmarPendenciaNoHistorico()
            }
            .setNegativeButton(R.string.stock_pendente_mais_tarde, null)
            .setOnDismissListener {
                dialogoMovimentoPendenteVisivel = false
            }
            .show()
    }

    private fun confirmarPendenciaNoHistorico()
    {
        val pendente = movimentoPendente
        if (!movimentoPendenteIndisponivel &&
            (pendente == null || pendente.gerenteId != gerenteId || pendente.estabelecimentoId != estabelecimentoId)
        ) {
            mostrarMensagem(getString(R.string.stock_pendente_outra_conta), error = true)
            return
        }
        if (token.isNullOrBlank()) {
            mostrarMensagem(getString(R.string.stock_pendente_login_limpar), error = true)
            return
        }
        try {
            ArmazemSessaoGerencia.limparMovimentoPendente(this)
            movimentoPendente = null
            movimentoPendenteIndisponivel = false
            mostrarMensagem(getString(R.string.stock_pendente_limpa))
        } catch (_: Exception) {
            mostrarMensagem(getString(R.string.stock_pendente_limpeza_falhou), error = true)
        }
    }

    // Termina a sessão da gerência e limpa os dados que ficaram no ecrã.
    /** Termina a sessão de gestão de stock. */
    private fun logout()
    {
        token = null
        gerenteId = null
        estabelecimentoId = null
        ArmazemSessaoGerencia.limpar(this)
        product = null

        binding.campoUtilizador.text.clear()
        binding.campoPalavraPasse.text.clear()
        binding.campoCodigoBarras.text.clear()
        binding.campoQuantidade.text.clear()

        mostrarMensagem(
            when {
                movimentoPendenteIndisponivel -> getString(R.string.stock_pendente_inacessivel_logout)
                movimentoPendente != null -> getString(R.string.stock_pendente_logout)
                else -> getString(R.string.sessao_terminada)
            }
        )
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
        return String.format(Locale.getDefault(), "%.3f", value)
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
        onHttpFailure: ((Int, String?) -> Unit)? = null,
        onNetworkFailure: (() -> Unit)? = null,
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
                    val erroServidor = try
                    {
                        JsonParser.parseString(
                            response.errorBody()?.string() ?: ""
                        ).asJsonObject.getAsJsonObject("erro")
                    }
                    catch (_: Exception)
                    {
                        null
                    }
                    val codigoErro = erroServidor?.get("codigo")
                        ?.takeUnless { it.isJsonNull }
                        ?.asString
                    val mensagemErro = erroServidor?.get("mensagem")
                        ?.takeUnless { it.isJsonNull }
                        ?.asString
                        ?: body?.error?.mensagem
                        ?: getString(R.string.erro_pedido_stock)

                    onHttpFailure?.invoke(response.code(), codigoErro)
                    if (response.code() >= 500 || response.isSuccessful) {
                        onNetworkFailure?.invoke()
                    }

                    if (tinhaSessao && response.code() == 401)
                    {
                        token = null
                        gerenteId = null
                        estabelecimentoId = null
                        ArmazemSessaoGerencia.limpar(this@AtividadeStock)
                        product = null
                        binding.campoPalavraPasse.setText("")
                        binding.campoCodigoBarras.text.clear()
                        binding.campoQuantidade.text.clear()
                        mostrarMensagem(getString(R.string.sessao_expirada_stock), error = true)
                    }
                    else
                    {
                        // HTTP 403 indica falta de autorização para esta operação/estabelecimento;
                        // não prova que o token expirou, por isso preservamos a sessão para logout explícito.
                        mostrarMensagem(mensagemErro, error = true)
                    }

                    return@launch
                }

                onSuccess(body.data)
            }
            catch (_: Exception)
            {
                mostrarMensagem(mensagemErroRede, error = true)
                onNetworkFailure?.invoke()
            }
            finally
            {
                definirOcupado(false)
            }
        }
    }
}
