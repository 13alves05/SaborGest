package com.saborgest.app

import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.POST
import retrofit2.http.Query

/*
 * Endpoints usados pela aplicação Android.
 * Cada método corresponde a um pedido feito à API do SaborGest.
 */
interface ServicoApi
{
    // Inicia sessão na área de gestão e devolve os dados do administrador.
    @POST("autenticacao/iniciar-sessao.php")
    suspend fun iniciarSessaoGerente(
        @Body body: PedidoInicioSessaoGerente
    ): Response<RespostaApi<DadosInicioSessaoGerente>>

    // Pesquisa os produtos de stock pelo texto indicado.
    @GET("gerencia/produtos-stock.php")
    suspend fun produtosStock(
        @Header("Authorization") authorization: String,
        @Query("q") query: String
    ): Response<RespostaApi<DadosProdutosStock>>

    // Consulta um produto pelo código de barras na sessão autenticada do colaborador.
    @GET("quiosque/produto-stock.php")
    suspend fun produtoStockQuiosque(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Query("codigo_barras") codigoBarras: String
    ): Response<RespostaApi<DadosProdutosStockQuiosque>>

    // Cria um produto novo na lista de stock.
    @POST("gerencia/produtos-stock.php")
    suspend fun criarProdutoStock(
        @Header("Authorization") authorization: String,
        @Body body: PedidoCriarProdutoStock
    ): Response<RespostaApi<Map<String, Any>>>

    // Regista uma entrada ou saída de stock.
    @POST("gerencia/movimentos-stock.php")
    suspend fun movimentoStock(
        @Header("Authorization") authorization: String,
        @Header("Idempotency-Key") chaveIdempotencia: String,
        @Body body: PedidoMovimentoStock
    ): Response<RespostaApi<DadosMovimentoStock>>

    // Obtém a lista de colaboradores disponível no quiosque.
    @GET("quiosque/colaboradores.php")
    suspend fun colaboradores(
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String
    ): Response<RespostaApi<DadosListaColaboradores>>

    // Valida o PIN do colaborador para entrar no quiosque.
    @POST("quiosque/iniciar-sessao.php")
    suspend fun iniciarSessaoQuiosque(
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Body body: PedidoInicioSessaoQuiosque
    ): Response<RespostaApi<DadosInicioSessaoQuiosque>>

    // Consulta o estado atual da sessão do colaborador.
    @GET("quiosque/estado.php")
    suspend fun estado(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String
    ): Response<RespostaApi<DadosEstadoQuiosque>>

    // Regista a picagem enviada pelo quiosque.
    @POST("quiosque/picar.php")
    suspend fun picar(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Body body: PedidoPicagem
    ): Response<RespostaApi<DadosPicagem>>

    // Consulta os pedidos de troca em que o colaborador autenticado participa.
    @GET("quiosque/trocas.php")
    suspend fun pedidosTroca(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Query("opcoes") opcoes: Int? = null
    ): Response<RespostaApi<DadosPedidosTroca>>

    // Cria um pedido de troca; a API volta a validar os dois turnos antes de gravar.
    @POST("quiosque/trocas.php")
    suspend fun criarPedidoTroca(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Body body: PedidoCriarTroca
    ): Response<RespostaApi<Map<String, Any>>>

    // Atualiza a preferência de partilha de turnos do próprio colaborador autenticado.
    @POST("quiosque/trocas.php")
    suspend fun definirDisponibilidadeTrocas(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Body body: PedidoDisponibilidadeTroca
    ): Response<RespostaApi<Map<String, Any>>>

    // Consulta a caixa de notificações do próprio colaborador.
    @GET("quiosque/notificacoes.php")
    suspend fun notificacoes(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Query("nao_lidas") apenasNaoLidas: Int? = null
    ): Response<RespostaApi<DadosNotificacoes>>

    // Marca uma notificação ou todas as notificações como lidas.
    @POST("quiosque/notificacoes.php")
    suspend fun atualizarNotificacoes(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Body body: PedidoAtualizarNotificacoes
    ): Response<RespostaApi<Map<String, Any>>>

    // Devolve o horário do colaborador para o mês indicado.
    @GET("quiosque/horario.php")
    suspend fun horario(
        @Header("Authorization") authorization: String,
        @Header("X-Kiosk-Device-Key") chaveDispositivo: String,
        @Query("mes") month: String
    ): Response<RespostaApi<DadosHorario>>
}
