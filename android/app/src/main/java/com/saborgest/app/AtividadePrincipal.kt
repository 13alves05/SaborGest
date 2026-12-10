package com.saborgest.app

import android.Manifest
import android.app.AlertDialog
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.text.InputType
import android.view.View
import android.view.WindowManager
import android.widget.EditText
import android.widget.PopupMenu
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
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
import java.time.format.FormatStyle
import java.util.Locale

/*
 * Este ecrã trata do quiosque de picagens na aplicação Android.
 * Os pedidos e as validações são feitos pela API do SaborGest.
 */
class AtividadePrincipal : AppCompatActivity()
{
    private lateinit var binding: AtividadePrincipalBinding

    private val notificacoesPermissaoLauncher =
        registerForActivityResult(ActivityResultContracts.RequestPermission()) { concedida ->
            if (concedida) {
                sincronizarNotificacoes()
                carregarEstado()
            }
        }

    private val itensColaboradores = mutableListOf<ItemColaborador>()
    private var colaboradorSelecionado: ItemColaborador? = null
    private lateinit var adaptadorColaboradores: AdaptadorColaboradores

    private val consultaStockLauncher =
        registerForActivityResult(ActivityResultContracts.StartActivityForResult()) { result ->
            if (result.data?.getBooleanExtra(AtividadeConsultaStock.EXTRA_SESSAO_INVALIDA, false) == true) {
                limparSessao(false)
                mostrarMensagem(getString(R.string.stock_colaborador_sessao_expirada), true)
            }
        }
    private val detalheColaboradorLauncher =
        registerForActivityResult(ActivityResultContracts.StartActivityForResult()) { result ->
            if (result.resultCode == RESULT_OK) {
                val id = result.data?.getIntExtra(AtividadeDetalheColaborador.EXTRA_ID, -1) ?: -1
                colaboradorSelecionado = itensColaboradores.firstOrNull { it.id == id }
                adaptadorColaboradores.atualizar(itensColaboradores, colaboradorSelecionado?.id)
                if (colaboradorSelecionado != null) {
                    binding.campoCodigoColaborador.setText(colaboradorSelecionado!!.codigoColaborador)
                }
                binding.btnEntrar.isEnabled = true
            }
        }
    private var chaveDispositivoQuiosque: String? = null
    private var tokenAcesso: String? = null
    private var colaboradorAtual: IdentidadeColaborador? = null
    private var estadoAtual: DadosEstadoQuiosque? = null

    // Cada logout invalida os callbacks associados à sessão anterior.
    private var geracaoSessao = 0L
    private val pedidosAtivosPorGeracao = mutableMapOf<Long, Int>()

    /** Prepara o ecrã do quiosque e carrega a lista de colaboradores. */
    override fun onCreate(savedInstanceState: Bundle?)
    {
        super.onCreate(savedInstanceState)

        // Este ecrã pede o PIN e a chave do tablet: impede capturas e a miniatura nos recentes.
        window.setFlags(WindowManager.LayoutParams.FLAG_SECURE, WindowManager.LayoutParams.FLAG_SECURE)

        // O View Binding liga o Kotlin aos elementos definidos em atividade_principal.xml.
        binding = AtividadePrincipalBinding.inflate(layoutInflater)
        setContentView(binding.root)
        NotificadorTurno.criarCanal(this)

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
        if (tokenAcesso != null) {
            sincronizarNotificacoes()
            carregarEstado()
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
            if (action !in setOf("entrada", "saida", "fim_pausa"))
            {
                return@setOnClickListener
            }
            confirmarPicagem(action)
        }
        binding.btnHorario.setOnClickListener { carregarHorario() }
        binding.btnConsultarStock.setOnClickListener {
            val token = tokenAcesso
            val chave = chaveDispositivoQuiosque
            if (token.isNullOrBlank() || chave.isNullOrBlank()) {
                mostrarMensagem(getString(R.string.stock_colaborador_sessao_necessaria), true)
            } else {
                consultaStockLauncher.launch(Intent(this, AtividadeConsultaStock::class.java).apply {
                    putExtra(AtividadeConsultaStock.EXTRA_TOKEN, token)
                    putExtra(AtividadeConsultaStock.EXTRA_CHAVE_DISPOSITIVO, chave)
                })
            }
        }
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
        // A janela só existe depois de show(); aplicar a proteção em onShow evita
        // que a chave do dispositivo apareça em capturas ou na miniatura do diálogo.
        dialog.setOnShowListener {
            dialog.window?.setFlags(
                WindowManager.LayoutParams.FLAG_SECURE,
                WindowManager.LayoutParams.FLAG_SECURE
            )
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
            validarGeracaoSessao = false,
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
            binding.campoCodigoColaborador.setText("")
        }

        adaptadorColaboradores.atualizar(itensColaboradores, colaboradorSelecionado?.id)
        // O código pode ser escrito manualmente; a lista é apenas uma ajuda para preencher o campo.
        binding.btnEntrar.isEnabled = true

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
                    R.id.acao_notificacoes -> {
                        carregarNotificacoes()
                        true
                    }
                    R.id.acao_trocas -> {
                        carregarPedidosTroca()
                        true
                    }
                    R.id.acao_disponibilidade_trocas -> {
                        gerirDisponibilidadeTrocas()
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
        binding.txtNomeColaborador.text = getString(R.string.nome_colaborador, sessao.colaborador.nome)
        binding.painelInicioSessao.visibility = View.GONE
        binding.painelAcoes.visibility = View.VISIBLE
        binding.btnHorario.visibility =
            if (sessao.colaborador.podeVerProprioHorario) View.VISIBLE else View.GONE
        mostrarMensagem(getString(R.string.sessao_recuperada))
        carregarEstado()
        sincronizarNotificacoes()
    }

    // O código identifica o colaborador; o PIN e a chave do tablet são validados pela API.
    /** Valida os dados introduzidos e inicia a sessão do colaborador. */
    private fun iniciarSessaoColaborador()
    {
        val colaborador = colaboradorSelecionado

        val codigoColaborador = binding.campoCodigoColaborador.text.toString().trim()
            .ifBlank { colaborador?.codigoColaborador.orEmpty() }
        if (codigoColaborador.isBlank() || codigoColaborador.length > 24)
        {
            binding.campoCodigoColaborador.error = getString(R.string.codigo_colaborador_obrigatorio)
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
        executarPedido({ ClienteApi.service.iniciarSessaoQuiosque(chaveDispositivo, PedidoInicioSessaoQuiosque(codigoColaborador, pin)) }) { data ->
            tokenAcesso = data.token
            colaboradorAtual = data.colaborador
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
            colaboradorSelecionado = null
            adaptadorColaboradores.atualizar(itensColaboradores, null)
            binding.campoCodigoColaborador.setText("")
            binding.campoPin.setText("")
            binding.painelInicioSessao.visibility = View.GONE
            binding.painelAcoes.visibility = View.VISIBLE
            binding.btnHorario.visibility = if (data.colaborador.podeVerProprioHorario) View.VISIBLE else View.GONE
            pedirPermissaoNotificacoes()
            carregarEstado()
            sincronizarNotificacoes()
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
            colaboradorAtual?.id?.let { NotificadorTurno.lembrarProximoTurno(this, it, state.proximoTurno) }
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
    }

    /** Pede confirmação antes de registar uma picagem. */
    private fun confirmarPicagem(action: String)
    {
        val (title, mensagem) = when (action) {
            "entrada" -> getString(R.string.confirmar_entrada) to getString(R.string.confirmar_entrada_mensagem)
            "saida" -> getString(R.string.confirmar_saida) to getString(R.string.confirmar_saida_mensagem)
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
            val formatter = DateTimeFormatter.ofLocalizedDateTime(FormatStyle.SHORT).withLocale(Locale.getDefault())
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
                        DateTimeFormatter.ofLocalizedDate(FormatStyle.SHORT)
                            .withLocale(Locale.getDefault())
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
                .setTitle(getString(
                    R.string.titulo_horario,
                    YearMonth.parse(month).format(DateTimeFormatter.ofPattern("MMMM yyyy", Locale.getDefault()))
                ))
                .setMessage(text)
                .setPositiveButton(getString(R.string.fechar), null)
                .show()
        }
    }

    private fun pedirPermissaoNotificacoes()
    {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU
            && ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) {
            AlertDialog.Builder(this)
                .setTitle(R.string.notificacao_permissao_titulo)
                .setMessage(R.string.notificacao_permissao_mensagem)
                .setNegativeButton(R.string.voltar, null)
                .setPositiveButton(R.string.continuar) { _, _ ->
                    notificacoesPermissaoLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
                }
                .show()
        }
    }

    /** Sincroniza avisos quando a sessão está ativa; a sessão curta impede polling fiável em segundo plano. */
    private fun sincronizarNotificacoes()
    {
        val token = tokenAcesso ?: return
        val chave = chaveDispositivoQuiosque ?: return
        val colaboradorId = colaboradorAtual?.id ?: return
        val geracaoPedido = geracaoSessao
        lifecycleScope.launch {
            try {
                val resposta = withContext(Dispatchers.IO) {
                    ClienteApi.service.notificacoes("Bearer $token", chave, 1)
                }
                // Uma resposta tardia nunca pode publicar avisos para uma sessão terminada.
                if (geracaoPedido != geracaoSessao || tokenAcesso != token || colaboradorAtual?.id != colaboradorId) {
                    return@launch
                }
                if (resposta.isSuccessful) {
                    resposta.body()?.data?.let { dados ->
                        NotificadorTurno.notificarNovas(this@AtividadePrincipal, colaboradorId, dados)
                    }
                }
            } catch (_: Exception) {
                // A caixa continua disponível no menu; uma falha de rede não altera a sessão nem a picagem.
            }
        }
    }

    /** Consulta as notificações do próprio colaborador e permite marcá-las como lidas. */
    private fun carregarNotificacoes()
    {
        val token = tokenAcesso
        val chaveDispositivo = chaveDispositivoQuiosque
        if (token.isNullOrBlank() || chaveDispositivo.isNullOrBlank()) {
            mostrarMensagem(getString(R.string.notificacoes_login_necessario), true)
            return
        }

        executarPedido(request = {
            ClienteApi.service.notificacoes("Bearer $token", chaveDispositivo)
        }) { result ->
            val mensagem = if (result.notificacoes.isEmpty()) {
                getString(R.string.notificacoes_vazias)
            } else {
                result.notificacoes.joinToString("\n\n") { aviso ->
                    val estado = if (aviso.lidaEm == null) getString(R.string.notificacao_nao_lida)
                        else getString(R.string.notificacao_lida)
                    "${aviso.titulo}\n${aviso.mensagem}\n${formatarDataHora(aviso.criadoEm)} · $estado"
                }
            }
            val dialogo = AlertDialog.Builder(this@AtividadePrincipal)
                .setTitle(R.string.notificacoes_titulo)
                .setMessage(mensagem)
                .setPositiveButton(R.string.fechar, null)
            if (result.naoLidas > 0) {
                dialogo.setNeutralButton(R.string.notificacoes_marcar_lidas) { _, _ ->
                    executarPedido(request = {
                        ClienteApi.service.atualizarNotificacoes(
                            "Bearer $token", chaveDispositivo, PedidoAtualizarNotificacoes("marcar_todas_lidas")
                        )
                    }) {
                        mostrarMensagem(getString(R.string.notificacoes_marcadas))
                        carregarNotificacoes()
                    }
                }
            }
            dialogo.show()
        }
    }

    /**
     * Consulta apenas os pedidos em que participa o colaborador autenticado.
     * A API aplica a restrição ao colaborador da sessão, sem aceitar IDs arbitrários.
     */
    private fun carregarPedidosTroca()
    {
        val token = tokenAcesso
        val chaveDispositivo = chaveDispositivoQuiosque
        if (token.isNullOrBlank() || chaveDispositivo.isNullOrBlank()) {
            mostrarMensagem(getString(R.string.trocas_login_necessario), true)
            return
        }

        executarPedido(
            request = { ClienteApi.service.pedidosTroca("Bearer $token", chaveDispositivo) }
        ) { result ->
            val pedidos = result.pedidos
            val mensagem = if (pedidos.isEmpty()) {
                getString(R.string.trocas_vazias)
            } else {
                pedidos.joinToString("\n\n") { pedido ->
                    val estado = when (pedido.estado.lowercase(Locale.ROOT)) {
                        "pendente" -> getString(R.string.troca_pendente)
                        "aprovado", "aprovada" -> getString(R.string.troca_aprovada)
                        "rejeitado", "rejeitada" -> getString(R.string.troca_rejeitada)
                        "cancelado", "cancelada" -> getString(R.string.troca_cancelada)
                        else -> getString(R.string.troca_estado_desconhecido, pedido.estado)
                    }
                    buildString {
                        append(
                            getString(
                                R.string.troca_linha,
                                "${pedido.requerentePrimeiroNome} ${pedido.requerenteUltimoNome}".trim(),
                                "${pedido.alvoPrimeiroNome} ${pedido.alvoUltimoNome}".trim(),
                                formatarDataHora(pedido.requerenteInicioEm),
                                formatarDataHora(pedido.alvoInicioEm),
                                estado
                            )
                        )
                        if (!pedido.notaPedido.isNullOrBlank()) {
                            append("\n")
                            append(getString(R.string.troca_nota_pedido, pedido.notaPedido))
                        }
                        if (!pedido.notaDecisao.isNullOrBlank()) {
                            append("\n")
                            append(getString(R.string.troca_nota_decisao, pedido.notaDecisao))
                        }
                    }
                }
            }

            AlertDialog.Builder(this@AtividadePrincipal)
                .setTitle(R.string.trocas_titulo)
                .setMessage(mensagem)
                .setPositiveButton(R.string.fechar, null)
                .setNeutralButton(R.string.novo_pedido_troca) { _, _ -> carregarOpcoesTroca() }
                .show()
        }
    }

    /** Permite ao próprio colaborador ativar ou retirar a partilha dos seus turnos elegíveis. */
    private fun gerirDisponibilidadeTrocas()
    {
        val token = tokenAcesso
        val chaveDispositivo = chaveDispositivoQuiosque
        if (token.isNullOrBlank() || chaveDispositivo.isNullOrBlank()) {
            mostrarMensagem(getString(R.string.trocas_login_necessario), true)
            return
        }

        executarPedido(
            request = { ClienteApi.service.pedidosTroca("Bearer $token", chaveDispositivo, 1) }
        ) { estado ->
            val novoEstado = !estado.aceitaTrocasTurno
            AlertDialog.Builder(this@AtividadePrincipal)
                .setTitle(R.string.menu_disponibilidade_trocas)
                .setMessage(
                    if (novoEstado) getString(R.string.troca_ativar_confirmacao)
                    else getString(R.string.troca_desativar_confirmacao)
                )
                .setNegativeButton(R.string.voltar, null)
                .setPositiveButton(
                    if (novoEstado) R.string.troca_ativar else R.string.troca_desativar
                ) { _, _ ->
                    val tokenAtual = tokenAcesso
                    val chaveAtual = chaveDispositivoQuiosque
                    if (tokenAtual.isNullOrBlank() || chaveAtual.isNullOrBlank()) {
                        limparSessao(false)
                        return@setPositiveButton
                    }
                    executarPedido(
                        request = {
                            ClienteApi.service.definirDisponibilidadeTrocas(
                                "Bearer $tokenAtual",
                                chaveAtual,
                                PedidoDisponibilidadeTroca(aceita = novoEstado)
                            )
                        }
                    ) {
                        mostrarMensagem(
                            if (novoEstado) getString(R.string.troca_ativada)
                            else getString(R.string.troca_desativada)
                        )
                    }
                }
                .show()
        }
    }

    /** Carrega apenas turnos futuros elegíveis, sem nomes ou dados pessoais de outros colaboradores. */
    private fun carregarOpcoesTroca()
    {
        val token = tokenAcesso
        val chaveDispositivo = chaveDispositivoQuiosque
        if (token.isNullOrBlank() || chaveDispositivo.isNullOrBlank()) {
            mostrarMensagem(getString(R.string.trocas_login_necessario), true)
            return
        }

        executarPedido(
            request = { ClienteApi.service.pedidosTroca("Bearer $token", chaveDispositivo, 1) }
        ) { opcoes ->
            if (opcoes.turnosProprios.isEmpty()) {
                AlertDialog.Builder(this@AtividadePrincipal)
                    .setTitle(R.string.novo_pedido_troca)
                    .setMessage(R.string.troca_sem_turnos_proprios)
                    .setPositiveButton(R.string.fechar, null)
                    .show()
                return@executarPedido
            }
            if (opcoes.turnosDisponiveis.isEmpty()) {
                AlertDialog.Builder(this@AtividadePrincipal)
                    .setTitle(R.string.novo_pedido_troca)
                    .setMessage(R.string.troca_sem_turnos_disponiveis)
                    .setPositiveButton(R.string.fechar, null)
                    .show()
                return@executarPedido
            }

            val proprios = opcoes.turnosProprios
            val propriosLabels = proprios.map {
                getString(R.string.troca_turno_opcao, formatarDataHora(it.inicioEm), formatarHora(it.fimEm))
            }.toTypedArray()

            AlertDialog.Builder(this@AtividadePrincipal)
                .setTitle(R.string.troca_escolher_turno_proprio)
                .setItems(propriosLabels) { _, proprioIndex ->
                    val proprio = proprios[proprioIndex]
                    val disponiveis = opcoes.turnosDisponiveis
                    val disponiveisLabels = disponiveis.map {
                        getString(R.string.troca_turno_opcao, formatarDataHora(it.inicioEm), formatarHora(it.fimEm))
                    }.toTypedArray()

                    AlertDialog.Builder(this@AtividadePrincipal)
                        .setTitle(R.string.troca_escolher_outro_turno)
                        .setItems(disponiveisLabels) { _, alvoIndex ->
                            val alvo = disponiveis[alvoIndex]
                            val nota = EditText(this@AtividadePrincipal).apply {
                                hint = getString(R.string.troca_nota_hint)
                                inputType = android.text.InputType.TYPE_CLASS_TEXT or
                                    android.text.InputType.TYPE_TEXT_FLAG_CAP_SENTENCES or
                                    android.text.InputType.TYPE_TEXT_FLAG_MULTI_LINE
                                minLines = 2
                                maxLines = 4
                                filters = arrayOf(android.text.InputFilter.LengthFilter(500))
                            }

                            AlertDialog.Builder(this@AtividadePrincipal)
                                .setTitle(R.string.troca_confirmar_pedido)
                                .setMessage(
                                    getString(
                                        R.string.troca_confirmar_mensagem,
                                        formatarDataHora(proprio.inicioEm),
                                        formatarDataHora(alvo.inicioEm)
                                    )
                                )
                                .setView(nota)
                                .setNegativeButton(R.string.voltar, null)
                                .setPositiveButton(R.string.enviar_pedido) { _, _ ->
                                    val tokenAtual = tokenAcesso
                                    val chaveAtual = chaveDispositivoQuiosque
                                    if (tokenAtual.isNullOrBlank() || chaveAtual.isNullOrBlank()) {
                                        limparSessao(false)
                                        return@setPositiveButton
                                    }
                                    executarPedido(
                                        request = {
                                            ClienteApi.service.criarPedidoTroca(
                                                "Bearer $tokenAtual",
                                                chaveAtual,
                                                PedidoCriarTroca(
                                                    requerenteTurnoId = proprio.id,
                                                    alvoTurnoId = alvo.id,
                                                    nota = nota.text.toString().trim().takeIf { it.isNotEmpty() }
                                                )
                                            )
                                        }
                                    ) {
                                        mostrarMensagem(getString(R.string.troca_pedido_enviado))
                                        carregarPedidosTroca()
                                    }
                                }
                                .show()
                        }
                        .setNegativeButton(R.string.voltar, null)
                        .show()
                }
                .setNegativeButton(R.string.fechar, null)
                .show()
        }
    }

    /** Limpa os dados da sessão atual do quiosque. */
    private fun limparSessao(limparMensagem: Boolean)
    {
        // Invalida primeiro os pedidos e callbacks da sessão anterior, incluindo um login ainda pendente.
        geracaoSessao++
        colaboradorAtual?.id?.let { NotificadorTurno.cancelarDoColaborador(this, it) }
        tokenAcesso = null
        ArmazemSessaoQuiosque.limpar(this)
        colaboradorAtual = null
        estadoAtual = null
        binding.painelAcoes.visibility = View.GONE
        binding.painelInicioSessao.visibility = View.VISIBLE
        colaboradorSelecionado = null
        adaptadorColaboradores.atualizar(itensColaboradores, null)
        binding.campoCodigoColaborador.setText("")
        binding.campoPin.setText("")
        definirOcupado(false)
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
        binding.btnEntrar.isEnabled = !busy
        val picagemPermitida = estadoAtual?.proximaAcao?.let { action ->
            action == "entrada" ||
                action == "saida" ||
                action == "fim_pausa"
        } == true
        binding.btnPicar.isEnabled = !busy && picagemPermitida
        binding.btnHorario.isEnabled = !busy && colaboradorAtual?.podeVerProprioHorario == true
        binding.btnConsultarStock.isEnabled = !busy && tokenAcesso != null && chaveDispositivoQuiosque != null
        binding.listaColaboradores.isEnabled = !busy
        binding.campoCodigoColaborador.isEnabled = !busy
        binding.campoPin.isEnabled = !busy
    }

    // Todas as chamadas de rede correm fora da thread da interface.
    private fun <T> executarPedido(
        request: suspend () -> Response<RespostaApi<T>>,
        aoNaoAutorizado: (() -> Unit)? = null,
        validarGeracaoSessao: Boolean = true,
        onSuccess: (T) -> Unit
    ) {
        lifecycleScope.launch {
            val geracaoPedido = geracaoSessao
            pedidosAtivosPorGeracao[geracaoPedido] = (pedidosAtivosPorGeracao[geracaoPedido] ?: 0) + 1
            definirOcupado(true)
            // O token do colaborador dura poucos minutos; um 401 com sessão ativa significa que expirou.
            val tinhaSessao = tokenAcesso != null
            try
            {
                val envelope = withContext(Dispatchers.IO) { request() }
                if (validarGeracaoSessao && geracaoPedido != geracaoSessao) return@launch
                if (!envelope.isSuccessful)
                {
                    val corpoErro = envelope.errorBody()?.string()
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
                if (!validarGeracaoSessao || geracaoPedido == geracaoSessao) {
                    mostrarMensagem(mensagemErroRede(e), true)
                }
            } finally {
                val ativos = (pedidosAtivosPorGeracao[geracaoPedido] ?: 1) - 1
                if (ativos <= 0) pedidosAtivosPorGeracao.remove(geracaoPedido)
                else pedidosAtivosPorGeracao[geracaoPedido] = ativos
                // Um finally antigo não pode desbloquear os controlos de uma sessão mais recente.
                if (geracaoPedido == geracaoSessao) {
                    definirOcupado((pedidosAtivosPorGeracao[geracaoSessao] ?: 0) > 0)
                }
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
        return interpretarIso(value)?.format(DateTimeFormatter.ofLocalizedDateTime(FormatStyle.SHORT).withLocale(Locale.getDefault())) ?: "—"
    }

    private fun formatarHora(value: String?): String
    {
        return interpretarIso(value)?.format(DateTimeFormatter.ofLocalizedTime(FormatStyle.SHORT).withLocale(Locale.getDefault())) ?: "—"
    }
}
