package com.saborgest.app

/*
 * Modelos usados para trocar dados entre a aplicação Android e a API.
 * Os campos SerializedName ligam os nomes do PHP às propriedades Kotlin.
 */

import com.google.gson.annotations.SerializedName

// Estrutura comum das respostas de sucesso e erro da API.
data class RespostaApi<T>(
    val ok: Boolean,
    @SerializedName("dados") val data: T? = null,
    @SerializedName("erro") val error: ErroApi? = null
)

// Código e mensagem devolvidos quando ocorre um erro.
data class ErroApi(
    @SerializedName("codigo") val code: String? = null,
    @SerializedName("mensagem") val mensagem: String? = null
)

// Lista de colaboradores disponíveis no quiosque.
data class DadosListaColaboradores(
    @SerializedName("colaboradores") val colaboradores: List<ItemColaborador> = emptyList()
)

data class ItemColaborador(
    val id: Int,
    @SerializedName("colaborador_codigo") val codigoColaborador: String,
    @SerializedName("nome") val nome: String
)

// Dados enviados para validar o PIN do colaborador.
data class PedidoInicioSessaoQuiosque(
    @SerializedName("colaborador_codigo") val colaboradorCodigo: String,
    val pin: String
)

data class IdentidadeColaborador(
    val id: Int,
    @SerializedName("nome") val nome: String,
    @SerializedName("pode_ver_proprio_horario") val podeVerProprioHorario: Boolean
)

// Dados devolvidos quando o início de sessão do quiosque é aceite.
data class DadosInicioSessaoQuiosque(
    val token: String,
    @SerializedName("token_tipo") val tipoToken: String = "Bearer",
    @SerializedName("expira_entrada") val expiraEm: Int = 900,
    @SerializedName("colaborador") val colaborador: IdentidadeColaborador,
    @SerializedName("controla_pausas") val controlaPausas: Boolean = false
)

data class EstadoPicagem(
    val id: Int? = null,
    @SerializedName("turno_id") val turnoId: Int? = null,
    @SerializedName("estado") val estado: String? = null,
    @SerializedName("entrada_em") val entradaEm: String? = null,
    @SerializedName("inicio_em") val comecaEm: String? = null,
    @SerializedName("fim_em") val terminaEm: String? = null,
    @SerializedName("controla_pausas") val controlaPausas: Boolean = false
)

data class ProximoTurno(
    val id: Int,
    @SerializedName("inicio_em") val comecaEm: String,
    @SerializedName("fim_em") val terminaEm: String,
    @SerializedName("controla_pausas") val controlaPausas: Boolean = false
)

// Estado da sessão e próxima ação disponível.
data class DadosEstadoQuiosque(
    @SerializedName("proximo_acao") val proximaAcao: String,
    @SerializedName("mensagem") val mensagem: String? = null,
    @SerializedName("picagem") val picagem: EstadoPicagem? = null,
    @SerializedName("proximo_turno") val proximoTurno: ProximoTurno? = null
)

// Ação que o colaborador quer registar.
data class PedidoPicagem(
    @SerializedName("acao") val action: String
)

// Resultado devolvido depois de registar uma picagem.
data class DadosPicagem(
    @SerializedName("acao") val action: String,
    @SerializedName("mensagem") val mensagem: String,
    @SerializedName("registado_em_utc") val registadoEmUtc: String? = null,
    @SerializedName("picagem_id") val picagemId: Int? = null,
    @SerializedName("precisa_revisao") val precisaRevisao: Boolean = false
)

// Horário mensal e dias de folga.
data class DadosHorario(
    @SerializedName("mes") val month: String,
    @SerializedName("fusohorario") val timezone: String,
    @SerializedName("turnos") val turnos: List<ItemTurno> = emptyList(),
    @SerializedName("dias_folga") val diasFolga: List<ItemFolga> = emptyList()
)

data class ItemTurno(
    val id: Int,
    @SerializedName("turno_codigo") val codigoTurno: String = "CUSTOM",
    @SerializedName("epoca_etiqueta") val etiquetaEpoca: String? = null,
    @SerializedName("inicio_em") val comecaEm: String,
    @SerializedName("fim_em") val terminaEm: String,
    @SerializedName("prevista_pausa_inicio_em") val pausaPrevistaInicioEm: String? = null,
    @SerializedName("prevista_pausa_fim_em") val pausaPrevistaFimEm: String? = null,
    @SerializedName("naoremunerada_pausa_minutos") val minutosPausaNaoRemunerada: Int,
    @SerializedName("estado") val estado: String,
    @SerializedName("notas") val notas: String? = null
)

data class ItemFolga(
    val id: Int,
    @SerializedName("data_trabalho") val dataTrabalho: String,
    @SerializedName("dia_codigo") val codigoDia: String = "F",
    @SerializedName("epoca_etiqueta") val etiquetaEpoca: String? = null,
    @SerializedName("notas") val notas: String? = null,
    @SerializedName("estado") val estado: String
)

// Credenciais enviadas para iniciar sessão na gestão.
data class PedidoInicioSessaoGerente(
    val login: String,
    @SerializedName("palavra_passe") val password: String
)

data class DadosInicioSessaoGerente(
    val token: String,
    @SerializedName("token_tipo") val tipoToken: String = "Bearer",
    @SerializedName("expira_entrada") val expiraEm: Int = 900,
    @SerializedName("gerente") val user: DadosGerente
)

data class DadosGerente(
    val id: Int,
    @SerializedName("utilizador") val username: String,
    @SerializedName("nome") val nome: String,
    @SerializedName("papel") val role: String,
    @SerializedName("estabelecimento_id") val estabelecimentoId: Int = 0
)

// Dados de um produto e respetivo estado de stock.
data class ProdutoStock(
    val id: Long,
    @SerializedName("codigo_barras") val barcode: String?,
    @SerializedName("nome") val nome: String,
    @SerializedName("categoria") val category: String?,
    @SerializedName("unidade") val unit: String,
    @SerializedName("quantidade") val quantity: Double,
    @SerializedName("minimo_quantidade") val quantidadeMinima: Double,
    @SerializedName("stock_baixo") val stockBaixo: Boolean = false
)

data class DadosProdutosStock(
    @SerializedName("produtos") val produtos: List<ProdutoStock> = emptyList()
)

// Resposta limitada da consulta de stock do colaborador.
// A API não expõe o ID interno do produto neste endpoint.
data class ProdutoStockConsulta(
    @SerializedName("codigo_barras") val barcode: String?,
    @SerializedName("nome") val nome: String,
    @SerializedName("categoria") val category: String?,
    @SerializedName("unidade") val unit: String,
    @SerializedName("quantidade") val quantity: Double,
    @SerializedName("minimo_quantidade") val quantidadeMinima: Double,
    @SerializedName("stock_baixo") val stockBaixo: Boolean = false
)

data class DadosProdutosStockQuiosque(
    @SerializedName("produtos") val produtos: List<ProdutoStockConsulta> = emptyList()
)

// Dados necessários para criar um produto.
data class PedidoCriarProdutoStock(
    @SerializedName("codigo_barras") val barcode: String,
    @SerializedName("nome") val nome: String,
    @SerializedName("categoria") val category: String?,
    @SerializedName("unidade") val unit: String,
    @SerializedName("quantidade") val quantity: Double,
    @SerializedName("minimo_quantidade") val quantidadeMinima: Double
)

// Dados enviados para registar um movimento de stock.
data class PedidoMovimentoStock(
    @SerializedName("produto_id") val produtoId: Long,
    @SerializedName("movimento_tipo") val tipoMovimento: String,
    @SerializedName("quantidade") val quantity: Double,
    @SerializedName("nota") val note: String? = null
)

data class DadosMovimentoStock(
    @SerializedName("produto_id") val produtoId: Long,
    @SerializedName("quantidade_antes") val quantidadeAntes: Double,
    @SerializedName("quantidade_depois") val quantidadeDepois: Double,
    @SerializedName("stock_baixo") val stockBaixo: Boolean,
    @SerializedName("repetido") val repetido: Boolean = false,
    @SerializedName("mensagem") val mensagem: String
)


// Pedido de troca em que o colaborador autenticado participa.
data class DadosPedidosTroca(
    @SerializedName("pedidos") val pedidos: List<ItemPedidoTroca> = emptyList(),
    @SerializedName("turnos_proprios") val turnosProprios: List<ItemTurnoTroca> = emptyList(),
    @SerializedName("turnos_disponiveis") val turnosDisponiveis: List<ItemTurnoTroca> = emptyList(),
    @SerializedName("aceita_trocas_turno") val aceitaTrocasTurno: Boolean = false
)

data class ItemTurnoTroca(
    val id: Int,
    @SerializedName("inicio_em") val inicioEm: String,
    @SerializedName("fim_em") val fimEm: String
)

data class PedidoCriarTroca(
    val acao: String = "request",
    @SerializedName("requerente_turno_id") val requerenteTurnoId: Int,
    @SerializedName("alvo_turno_id") val alvoTurnoId: Int,
    @SerializedName("pedido_nota") val nota: String? = null
)

data class PedidoDisponibilidadeTroca(
    val acao: String = "definir_disponibilidade",
    @SerializedName("aceita_trocas_turno") val aceita: Boolean
)

data class ItemPedidoTroca(
    val id: Int,
    @SerializedName("requerente_primeiro_nome") val requerentePrimeiroNome: String,
    @SerializedName("requerente_ultimo_nome") val requerenteUltimoNome: String,
    @SerializedName("alvo_primeiro_nome") val alvoPrimeiroNome: String,
    @SerializedName("alvo_ultimo_nome") val alvoUltimoNome: String,
    @SerializedName("requerente_inicio_em") val requerenteInicioEm: String,
    @SerializedName("alvo_inicio_em") val alvoInicioEm: String,
    val estado: String,
    @SerializedName("pedido_nota") val notaPedido: String? = null,
    @SerializedName("decisao_nota") val notaDecisao: String? = null,
    @SerializedName("pedido_em") val pedidoEm: String? = null,
    @SerializedName("decidido_em") val decididoEm: String? = null
)


// Caixa de notificações do colaborador autenticado.
data class DadosNotificacoes(
    @SerializedName("notificacoes") val notificacoes: List<ItemNotificacao> = emptyList(),
    @SerializedName("nao_lidas") val naoLidas: Int = 0
)

data class ItemNotificacao(
    val id: Int,
    val tipo: String,
    val titulo: String,
    val mensagem: String,
    @SerializedName("turno_id") val turnoId: Int? = null,
    @SerializedName("criado_em") val criadoEm: String,
    @SerializedName("lida_em") val lidaEm: String? = null
)

data class PedidoAtualizarNotificacoes(
    val acao: String,
    val id: Int? = null
)
