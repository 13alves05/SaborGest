package com.saborgest.app

import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

/**
 * Cria o cliente HTTP usado nas chamadas à API.
 * Os tempos limite são comuns a todos os pedidos.
 */
object ClienteApi
{
    private val clienteHttp = OkHttpClient.Builder()
        .connectTimeout(12, TimeUnit.SECONDS)
        .readTimeout(15, TimeUnit.SECONDS)
        .writeTimeout(12, TimeUnit.SECONDS)
        .retryOnConnectionFailure(false)
        .build()

    // O serviço só é criado quando é usado pela primeira vez.
    val service: ServicoApi by lazy {
        Retrofit.Builder()
            .baseUrl(BuildConfig.API_BASE_URL)
            .client(clienteHttp)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(ServicoApi::class.java)
    }
}
