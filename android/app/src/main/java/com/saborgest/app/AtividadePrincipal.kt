package com.saborgest.app

import android.app.AlertDialog
import android.content.Intent
import android.os.Bundle
import android.text.InputType
import android.view.View
import android.view.WindowManager
import android.widget.EditText
import android.widget.PopupMenu
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.lifecycle.lifecycleScope
import com.google.gson.JsonParser
import com.saborgest.app.databinding.AtividadePrincipalBinding
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import retrofit2.Response
import java.time.LocalDate
import java.time.OffsetDateTime
import java.time.YearMonth
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

/*
 * Este ecrã trata do quiosque de picagens na aplicação Android.
 * Os pedidos e as validações são feitos pela API do SaborGest.
 */
class AtividadePrincipal : AppCompatActivity()
{
    private lateinit var binding: AtividadePrincipalBinding

    private val itensColaboradores = mutableListOf<ItemColaborador>()
    private var colaboradorSelecionado: ItemColaborador? = null
    private lateinit var adaptadorColaboradores: AdaptadorColaboradores

    private val detalheColaboradorLauncher =
        registerForActivityResult(ActivityResultContracts.StartActivityForResult()) { result ->
            if (result.resultCode == RESULT_OK) {
                val id = result.data?.getIntExtra(AtividadeDetalheColaborador.EXTRA_ID, -1) ?: -1
                colaboradorSelecionado = itensColaboradores.firstOrNull { it.id == id }
                adaptadorColaboradores.atualizar(itensColaboradores, colaboradorSelecionado?.id)
                binding.btnEntrar.isEnabled = colaboradorSelecionado != null
            }
        }
    private var chaveDispositivoQuiosque: String? = null
    private var tokenAcesso: String? = null
    private var colaboradorAtual: IdentidadeColaborador? = null
    private var estadoAtual: DadosEstadoQuiosque? = null
    private var controlaPausas: Boolean = false

    /** Prepara o ecrã do quiosque e carrega a lista de colaboradores. */
    override fun onCreate(savedInstanceState: Bundle?)
    {
        super.onCreate(savedInstanceState)

        // Este ecrã pede o PIN e a chave do tablet: impede capturas e a miniatura nos recentes.
        window.setFlags(WindowManager.LayoutParams.FLAG_SECURE, WindowManager.LayoutParams.FLAG_SECURE)

        // O View Binding liga o Kotlin aos elementos definidos em atividade_principal.xml.
        binding = AtividadePrincipalBinding.inflate(layoutInflater)
        setContentView(binding.root)

        adaptadorColaboradores = AdaptadorColaboradores { abrirDetalheColaborador(it) }
        binding.listaColaboradores.layoutManager = LinearLayoutManager(this)
        binding.listaColaboradores.adapter = adaptadorColaboradores

        definirOuvintes()
        carregarChaveGuardada()
    }

    private var primeiraAbertura = true

    /** Volta a pedir a lista quando o ecrã regressa ao primeiro plano, para mostrar alterações feitas no painel. */
    override fun onResume()
    {
        super.onResume()
        if (primeiraAbertura) {
            primeiraAbertura = false
            return
        }
        if (!chaveDispositivoQuiosque.isNullOrBlank()) {
            carregarColaboradores()
        }
    }

    /** Lê a chave guardada no tablet e decide o passo seguinte consoante o resultado. */
    private fun carregarChaveGuardada()
    {
        when (val result = ArmazemCredencialQuiosque.load(this)) {
            is ResultadoCredencial.Encontrada -> {
                chaveDispositivoQuiosque = result.chaveDispositivo
                carregarColaboradores()
            }
            ResultadoCredencial.Ausente -> pedirChaveDispositivo()
            ResultadoCredencial.Irrecuperavel -> pedirChaveDispositivo(
                getString(R.string.chave_guardada_invalida)
            )
            ResultadoCredencial.ErroTemporario -> mostrarDialogoTentarKeystore()
        }
    }

    /** Oferece repetir a leitura sem apagar a chave, que continua guardada. */
    private fun mostrarDialogoTentarKeystore()
    {
        AlertDialog.Builder(this)
            .setTitle(getString(R.string.chave_indisponivel))
            .setMessage(
                getString(R.string.erro_leitura_chave)
            )
            .setPositiveButton(getString(R.string.tentar_novamente)) { _, _ -> carregarChaveGuardada() }
            .setNeutralButton(getString(R.string.introduzir_nova_chave)) { _, _ -> confirmarReposicaoChaveDispositivo() }
            .setNegativeButton(getString(R.string.sair)) { _, _ -> finish() }
            .setCancelable(false)
            .show()
    }

    /** Só elimina a chave guardada depois de o utilizador o confirmar. */
    private fun confirmarReposicaoChaveDispositivo()
    {
        AlertDialog.Builder(this)
            .setTitle(getString(R.string.eliminar_chave_titulo))
            .setMessage(getString(R.string.eliminar_chave_mensagem))
            .setPositiveButton(getString(R.string.eliminar)) { _, _ ->
                ArmazemCredencialQuiosque.reset(this)
                pedirChaveDispositivo()
            }
            .setNegativeButton(getString(R.string.voltar)) { _, _ -> mostrarDialogoTentarKeystore() }
            .setCancelable(false)
            .show()
    }

    /** Liga os botões do ecrã às ações correspondentes. */
    private fun definirOuvintes()
    {
        binding.btnEntrar.setOnClickListener { iniciarSessaoColaborador() }
        binding.btnMenu.setOnClickListener { abrirMenu(it) }
        binding.btnAbrirStock.setOnClickListener {
            startActivity(Intent(this, AtividadeStock::class.java))
        }
        binding.btnPicar.setOnClickListener {
            val action = estadoAtual?.proximaAcao ?: return@setOnClickListener
            if (action !in setOf("entrada", "saida", "inicio_pausa", "fim_pausa"))
            {
                return@setOnClickListener
            }
            confirmarPicagem(action)
        }
        binding.btnPausa.setOnClickListener { confirmarPicagem("inicio_pausa") }
        binding.btnHorario.setOnClickListener { carregarHorario() }
        binding.btnTerminar.setOnClickListener { limparSessao(limparMensagem = false) }
    }

    /** Pede a chave do tablet quando ainda não existe uma credencial guardada. */
    private fun pedirChaveDispositivo(mensagem: String? = null)
    {
        val input = EditText(this).apply {
            hint = getString(R.string.chave_hint)
            inputType = InputType.TYPE_CLASS_TEXT or InputType.TYPE_TEXT_VARIATION_PASSWORD
            maxLines = 1
        }

        val dialog = AlertDialog.Builder(this)
            .setTitle(getString(R.string.configurar_quiosque))
            .setMessage(
                mensagem ?: getString(R.string.introduzir_chave_dispositivo)
            )
            .setView(input)
            .setNegativeButton(getString(R.string.sair)) { _, _ -> finish() }
            .setPositiveButton(getString(R.string.validar), null)
            .setCancelable(false)
            .create()

        // O diálogo é outra janela: o FLAG_SECURE do ecrã não o protege.
        dialog.window?.setFlags(WindowManager.LayoutParams.FLAG_SECURE, WindowManager.LayoutParams.FLAG_SECURE)

        dialog.setOnShowListener {
            dialog.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener {
                val candidate = input.text.toString().trim().lowercase(Locale.ROOT)
                if (!candidate.matches(Regex("^[a-f0-9]{64}$"))) {
                    input.error = getString(R.string.chave_formato_invalido)
                    return@setOnClickListener
                }

                dialog.dismiss()
                chaveDispositivoQuiosque = candidate
                carregarColaboradores()
            }
        }
        dialog.show()
    }

    /** Carrega os colaboradores apenas depois de o servidor reconhecer o tablet. */
    private fun carregarColaboradores()
    {
        val chaveDispositivo = chaveDispositivoQuiosque
        if (chaveDispositivo.isNullOrBlank()) {
            pedirChaveDispositivo()
            return
        }

        executarPedido(
            request = { ClienteApi.service.colaboradores(chaveDispositivo) },
            onSuccess = { data ->
                try {
                    ArmazemCredencialQuiosque.save(this, chaveDispositivo)
                } catch (_: Exception) {
                    chaveDispositivoQuiosque = null
                    mostrarMensagem(getString(R.string.chave_nao_guardada), true)
                    return@executarPedido
                }
                preencherColaboradores(data)
            },
            aoNaoAutorizado = {
                chaveDispositivoQuiosque = null
                ArmazemCredencialQuiosque.clear(this)
                pedirChaveDispositivo(getString(R.string.chave_rejeitada))
            }
        )
    }

    /** Atualiza a lista depois de o servidor confirmar a autenticação do dispositivo. */
    private fun preencherColaboradores(data: DadosListaColaboradores)
    {
        itensColaboradores.clear()
        itensColaboradores.addAll(data.colaboradores)
        if (colaboradorSelecionado != null && itensColaboradores.none { it.id == colaboradorSelecionado!!.id }) {
            colaboradorSelecionado = null
        }

        adaptadorColaboradores.atualizar(itensColaboradores, colaboradorSelecionado?.id)
        binding.btnEntrar.isEnabled = colaboradorSelecionado != null

        if (itensColaboradores.isEmpty()) {
            mostrarMensagem(getString(R.string.sem_colaboradores), error = true)
        } else {
            mostrarMensagem(getString(R.string.escolha_colaborador))
        }

        restaurarSessaoGuardada()
    }

    private fun abrirDetalheColaborador(colaborador: ItemColaborador)
    {
        val intent = Intent(this, AtividadeDetalheColaborador::class.java).apply {
            putExtra(AtividadeDetalheColaborador.EXTRA_ID, colaborador.id)
            putExtra(AtividadeDetalheColaborador.EXTRA_NOME, colaborador.nome)
            putExtra(AtividadeDetalheColaborador.EXTRA_CODIGO, colaborador.codigoColaborador)
        }
        detalheColaboradorLauncher.launch(intent)
    }

    private fun abrirMenu(anchor: View)
    {
        PopupMenu(this, anchor).apply {
            this@AtividadePrincipal.menuInflater.inflate(R.menu.menu_quiosque, menu)
            setOnMenuItemClickListener { item ->
                when (item.itemId) {
                    R.id.acao_atualizar -> {
                        carregarColaboradores()
                        true
                    }
                    R.id.acao_stock -> {
                        startActivity(Intent(this@AtividadePrincipal, AtividadeStock::class.java))
                        true
                    }
                    R.id.acao_terminar_sessao -> {
                        if (tokenAcesso != null) {
                            AlertDialog.Builder(this@AtividadePrincipal)
                                .setMessage(getString(R.string.confirmar_terminar_sessao))
                                .setNegativeButton(getString(R.string.continuar), null)
                                .setPositiveButton(getString(R.string.terminar)) { _, _ -> limparSessao(false) }
                                .show()
                        } else {
                            limparSessao(false)
                        }
                        true
                    }
                    R.id.acao_chave_dispositivo -> {
                        confirmarReposicaoChaveDispositivo()
                        true
                    }
                    R.id.acao_sobre -> {
                        AlertDialog.Builder(this@AtividadePrincipal)
                            .setTitle(R.string.menu_sobre)
                            .setMessage(R.string.sobre_mensagem)
                            .setPositiveButton(R.string.voltar, null)
                            .show()
                        true
                    }
                    else -> false
                }
            }
            show()
        }
    }

    private fun restaurarSessaoGuardada()
    {
        if (tokenAcesso != null) return
        val sessao = ArmazemSessaoQuiosque.carregar(this) ?: return

        tokenAcesso = sessao.token
        colaboradorAtual = sessao.colaborador
        controlaPausas = sessao.controlaPausas
        binding.txtNomeColaborador.text = getString(R.string.nome_colaborador, sessao.colaborador.nome)
        binding.painelInicioSessao.visibility = View.GONE
        binding.painelAcoes.visibility = View.VISIBLE
        binding.btnHorario.visibility =
            if (sessao.colaborador.podeVerProprioHorario) View.VISIBLE else View.GONE
        mostrarMensagem(getString(R.string.sessao_recuperada))
        carregarEstado()
    }

    // O PIN identifica o colaborador, mas a validação final é sempre feita pela API.
    /** Valida os dados introduzidos e inicia a sessão do colaborador. */
    private fun iniciarSessaoColaborador()
    {
        val colaborador = colaboradorSelecionado

        if (colaborador == null)
        {
            mostrarMensagem(getString(R.string.colaboradores_indisponiveis), true)
            return
        }
        val pin = binding.campoPin.text.toString().trim()
        if (!pin.matches(Regex("^\\d{6}$")))
        {
            binding.campoPin.error = getString(R.string.pin_invalido)
            return
        }
        val chaveDispositivo = chaveDispositivoQuiosque
        if (chaveDispositivo.isNullOrBlank()) {
            mostrarMensagem(getString(R.string.tablet_reautenticacao), true)
            pedirChaveDispositivo()
            return
        }
        executarPedido({ ClienteApi.service.iniciarSessaoQuiosque(chaveDispositivo, PedidoInicioSessaoQuiosque(colaborador.id, pin)) }) { data ->
            tokenAcesso = data.token
            colaboradorAtual = data.colaborador
            controlaPausas = data.controlaPausas
            runCatching {
                ArmazemSessaoQuiosque.guardar(
                    this,
                    data.token,
                    data.expiraEm,
                    data.colaborador,
                    data.controlaPausas
                )
            }.onFailure {
                mostrarMensagem(getString(R.string.sessao_nao_guardada), true)
            }
            binding.txtNomeColaborador.text = getString(R.string.nome_colaborador, data.colaborador.nome)
            binding.campoPin.setText("")
            binding.painelInicioSessao.visibility = View.GONE
            binding.painelAcoes.visibility = View.VISIBLE
            binding.btnHorario.visibility = if (data.colaborador.podeVerProprioHorario) View.VISIBLE else View.GONE
            carregarEstado()
        }
    }

    /** Consulta o estado atual da picagem do colaborador. */
    private fun carregarEstado()
    {
        val token = tokenAcesso ?: return
        val chaveDispositivo = chaveDispositivoQuiosque ?: return
        executarPedido({ ClienteApi.service.estado("Bearer $token", chaveDispositivo) }) { state ->
            estadoAtual = state
            apresentarEstado(state)
        }
    }

    // Os botões disponíveis dependem do estado real devolvido pelo servidor.
    private fun apresentarEstado(state: DadosEstadoQuiosque)
    {
        val action = state.proximaAcao
        when (action)
        {
            "entrada" ->
            {
                val turno = state.proximoTurno
                binding.txtEstado.text = if (turno != null) {
                    getString(R.string.turno_previsto, formatarDataHora(turno.comecaEm), formatarHora(turno.terminaEm))
                } else getString(R.string.turno_elegivel)
                binding.btnPicar.text = getString(R.string.registar_entrada)
                binding.btnPicar.isEnabled = true
            }
            "saida" ->
            {
                binding.txtEstado.text =
                    getString(R.string.entrada_registada, formatarHora(state.picagem?.entradaEm))
                binding.btnPicar.text = getString(R.string.registar_saida)
                binding.btnPicar.isEnabled = true
            }
            "fim_pausa" ->
            {
                binding.txtEstado.text = getString(R.string.pausa_em_curso)
                binding.btnPicar.text = getString(R.string.terminar_pausa)
                binding.btnPicar.isEnabled = true
            }
            "contactar_gerente" ->
            {
                binding.txtEstado.text = getString(R.string.registo_requer_verificacao)
                binding.btnPicar.text = getString(R.string.contactar_gerencia_acao)
                binding.btnPicar.isEnabled = false
            }
            else ->
            {
                binding.txtEstado.text = state.mensagem
                    ?: getString(R.string.sem_turno_elegivel)
                binding.btnPicar.text = getString(R.string.sem_picagem_disponivel)
                binding.btnPicar.isEnabled = false
            }
        }
        val mostrarPausa = controlaPausas && state.picagem?.estado == "aberta" && action == "saida"
        binding.btnPausa.visibility = if (mostrarPausa) View.VISIBLE else View.GONE
        binding.btnPausa.isEnabled = mostrarPausa
    }

    /** Pede confirmação antes de registar uma picagem. */
    private fun confirmarPicagem(action: String)
    {
        val (title, mensagem) = when (action) {
            "entrada" -> getString(R.string.confirmar_entrada) to getString(R.string.confirmar_entrada_mensagem)
            "saida" -> getString(R.string.confirmar_saida) to getString(R.string.confirmar_saida_mensagem)
            "inicio_pausa" -> getString(R.string.iniciar_pausa) to getString(R.string.confirmar_inicio_pausa)
            else -> getString(R.string.terminar_pausa) to getString(R.string.confirmar_fim_pausa)
        }
        AlertDialog.Builder(this)
            .setTitle(title)
            .setMessage(mensagem)
            .setNegativeButton(getString(R.string.voltar), null)
            .setPositiveButton(getString(R.string.confirmar)) { _, _ -> enviarPicagem(action) }
            .show()
    }

    private fun enviarPicagem(action: String)
    {
        val token = tokenAcesso
        val chaveDispositivo = chaveDispositivoQuiosque

        if (token == null)
        {
            mostrarMensagem(getString(R.string.sessao_expirada), true)
            limparSessao(false)
            return
        }
        if (chaveDispositivo == null)
        {
            mostrarMensagem(getString(R.string.tablet_reautenticacao), true)
            limparSessao(false)
            pedirChaveDispositivo()
            return
        }
        executarPedido({ ClienteApi.service.picar("Bearer $token", chaveDispositivo, PedidoPicagem(action)) }) { result ->
            // Só mostramos sucesso depois de a API confirmar e persistir a operação.
            // Uma saída pendente de revisão é apresentada como aviso, não como sucesso.
            mostrarMensagem(result.mensagem, error = result.precisaRevisao)
            carregarEstado()
        }
    }

    // A API devolve apenas o horário do colaborador autenticado e verifica a respetiva permissão.
    /** Carrega o horário mensal quando o colaborador tem essa permissão. */
    private fun carregarHorario()
    {
        val token = tokenAcesso ?: return
        val chaveDispositivo = chaveDispositivoQuiosque ?: return
        if (colaboradorAtual?.podeVerProprioHorario != true)
        {
            mostrarMensagem(getString(R.string.horario_nao_autorizado), true)
            return
        }
        val month = YearMonth.now(ZoneId.of("Europe/Lisbon")).toString()
        executarPedido({ ClienteApi.service.horario("Bearer $token", chaveDispositivo, month) }) { result ->
            val formatter = DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm", Locale("pt", "PT"))
            val entries = mutableListOf<Pair<String, String>>()
            result.turnos.filter { it.estado == "agendado" }.forEach { turno ->
                val startValue = interpretarIso(turno.comecaEm)
                val endValue = interpretarIso(turno.terminaEm)
                val start = startValue?.format(formatter) ?: turno.comecaEm
                val end = endValue?.format(formatter) ?: turno.terminaEm
                val etiquetaCodigo = when (turno.codigoTurno) {
                    "M" -> getString(R.string.turno_manha)
                    "M2" -> getString(R.string.turno_manha_2)
                    "T" -> getString(R.string.turno_tarde)
                    "P" -> getString(R.string.turno_fabrico)
                    else -> getString(R.string.turno_personalizado)
                }
                val details = buildString {
                    append(etiquetaCodigo)
                    append("\n$start – $end")
                    if (!turno.etiquetaEpoca.isNullOrBlank()) append("\n" + getString(R.string.epoca, turno.etiquetaEpoca))
                    if (turno.pausaPrevistaInicioEm != null && turno.pausaPrevistaFimEm != null)
                    {
                        append(
                            getString(R.string.pausa_prevista, formatarHora(turno.pausaPrevistaInicioEm), formatarHora(turno.pausaPrevistaFimEm))
                        )
                    }
                    if (!turno.notas.isNullOrBlank()) append("\n${turno.notas}")
                }
                entries.add((startValue?.toLocalDate()?.toString() ?: turno.comecaEm) to details)
            }
            result.diasFolga.filter { it.estado == "agendado" }.forEach { folga ->
                val etiquetaData = try {
                    LocalDate.parse(folga.dataTrabalho).format(
                        DateTimeFormatter.ofPattern(
                            "dd/MM/yyyy",
                            Locale("pt", "PT")
                        )
                    )
                } catch (_: Exception) { folga.dataTrabalho }
                val details = buildString {
                    append(getString(R.string.folga_data, etiquetaData))
                    if (!folga.etiquetaEpoca.isNullOrBlank()) append("\n" + getString(R.string.epoca, folga.etiquetaEpoca))
                    if (!folga.notas.isNullOrBlank()) append("\n${folga.notas}")
                }
                entries.add(folga.dataTrabalho to details)
            }
            val lines = entries.sortedBy { it.first }.map { it.second }
            val text = if (lines.isEmpty())
            {
                getString(R.string.sem_horario_mes)
            }
            else
            {
                lines.joinToString("\n\n")
            }
            AlertDialog.Builder(this)
                .setTitle(getString(R.string.titulo_horario, month))
                .setMessage(text)
                .setPositiveButton(getString(R.string.fechar), null)
                .show()
        }
    }

    /** Limpa os dados da sessão atual do quiosque. */
    private fun limparSessao(limparMensagem: Boolean)
    {
        tokenAcesso = null
        ArmazemSessaoQuiosque.limpar(this)
        colaboradorAtual = null
        estadoAtual = null
        controlaPausas = false
        binding.painelAcoes.visibility = View.GONE
        binding.painelInicioSessao.visibility = View.VISIBLE
        binding.campoPin.setText("")
        binding.btnPausa.visibility = View.GONE
        if (limparMensagem) binding.txtMensagem.text = ""
    }

    /** Apresenta uma mensagem no ecrã do quiosque. */
    private fun mostrarMensagem(mensagem: String, error: Boolean = false)
    {
        binding.txtMensagem.text = mensagem
        val color = if (error) android.R.color.holo_red_dark else android.R.color.holo_green_dark
        binding.txtMensagem.setTextColor(getColor(color))
    }

    // Desativa os controlos durante os pedidos para evitar toques repetidos.
    private fun definirOcupado(busy: Boolean)
    {
        binding.progresso.visibility = if (busy) View.VISIBLE else View.GONE
        binding.btnEntrar.isEnabled = !busy && colaboradorSelecionado != null
        val picagemPermitida = estadoAtual?.proximaAcao?.let { action ->
            action == "entrada" ||
                action == "saida" ||
                action == "fim_pausa"
        } == true
        binding.btnPicar.isEnabled = !busy && picagemPermitida
        binding.btnPausa.isEnabled = !busy && controlaPausas
        binding.btnHorario.isEnabled = !busy && colaboradorAtual?.podeVerProprioHorario == true
        binding.listaColaboradores.isEnabled = !busy
        binding.campoPin.isEnabled = !busy
    }

    // Todas as chamadas de rede correm fora da thread da interface.
    private fun <T> executarPedido(
        request: suspend () -> Response<RespostaApi<T>>,
        aoNaoAutorizado: (() -> Unit)? = null,
        onSuccess: (T) -> Unit
    ) {
        lifecycleScope.launch {
            // O token do colaborador dura poucos minutos; um 401 com sessão ativa significa que expirou.
            val tinhaSessao = tokenAcesso != null
            definirOcupado(true)
            try
            {
                val envelope = withContext(Dispatchers.IO) { request() }
                if (!envelope.isSuccessful)
                {
                    val corpoErro = envelope.corpoErro()?.string()
                    val codigoErro = lerCodigoErroServidor(corpoErro)
                    val sessaoExpirada = tinhaSessao && envelope.code() == 401 &&
                        codigoErro != "quiosque_dispositivo_nao_autorizado"
                    mostrarMensagem(
                        if (sessaoExpirada) getString(R.string.sessao_expirada)
                        else lerErroServidor(corpoErro),
                        true
                    )

                    if (codigoErro == "quiosque_dispositivo_nao_autorizado") {
                        chaveDispositivoQuiosque = null
                        ArmazemCredencialQuiosque.clear(this@AtividadePrincipal)
                        limparSessao(false)
                        pedirChaveDispositivo(getString(R.string.chave_rejeitada))
                    } else if (envelope.code() == 401 || envelope.code() == 423) {
                        if (aoNaoAutorizado != null) aoNaoAutorizado() else limparSessao(false)
                    }
                    return@launch
                }
                val body = envelope.body()
                if (body == null || !body.ok || body.data == null)
                {
                    mostrarMensagem(body?.error?.mensagem ?: getString(R.string.resposta_invalida), true)
                    return@launch
                }
                onSuccess(body.data)
            } catch (e: Exception) {
                mostrarMensagem(mensagemErroRede(e), true)
            } finally {
                definirOcupado(false)
            }
        }
    }

    private fun lerCodigoErroServidor(raw: String?): String?
    {
        if (raw.isNullOrBlank()) return null
        return try {
            JsonParser.parseString(raw).asJsonObject
                .getAsJsonObject("erro")?.get("codigo")?.asString
        } catch (_: Exception) { null }
    }

    // Tenta apresentar a mensagem enviada pela API em vez de um erro genérico.
    private fun lerErroServidor(raw: String?): String
    {
        if (raw.isNullOrBlank()) return getString(R.string.pedido_nao_aceite)
        return try {
            val root = JsonParser.parseString(raw).asJsonObject
            root.getAsJsonObject("erro")?.get("mensagem")?.asString ?: getString(R.string.pedido_nao_aceite)
        } catch (_: Exception) { getString(R.string.pedido_nao_aceite) }
    }

    // Um timeout não confirma se a picagem chegou a ser guardada pelo servidor.
    private fun mensagemErroRede(error: Exception): String
    {
        return if (error is java.net.SocketTimeoutException) {
            getString(R.string.timeout_picagem)
        } else {
            getString(R.string.erro_rede_picagem)
        }
    }

    private fun interpretarIso(value: String?): java.time.ZonedDateTime? = try {
        value?.let { OffsetDateTime.parse(it).atZoneSameInstant(ZoneId.of("Europe/Lisbon")) }
    } catch (_: Exception) { null }

    private fun formatarDataHora(value: String?): String
    {
        return interpretarIso(value)?.format(DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm", Locale("pt", "PT"))) ?: "—"
    }

    private fun formatarHora(value: String?): String
    {
        return interpretarIso(value)?.format(DateTimeFormatter.ofPattern("HH:mm", Locale("pt", "PT"))) ?: "—"
    }
}
