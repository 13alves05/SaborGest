package com.saborgest.app

import android.Manifest
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import java.time.Duration
import java.time.Instant
import java.time.OffsetDateTime

/**
 * Apresenta notificações locais apenas quando a aplicação consegue sincronizar com uma sessão válida.
 * A entrega remota em tempo real exige um serviço push externo e credenciais próprias.
 */
internal object NotificadorTurno {
    private const val CANAL_ID = "saborgest_avisos_turno"
    private const val PREFERENCIAS = "saborgest_avisos_turno"

    fun criarCanal(context: Context) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val canal = NotificationChannel(
                CANAL_ID,
                context.getString(R.string.canal_avisos_turno),
                NotificationManager.IMPORTANCE_DEFAULT
            ).apply {
                description = context.getString(R.string.canal_avisos_turno_descricao)
            }
            context.getSystemService(NotificationManager::class.java).createNotificationChannel(canal)
        }
    }

    fun notificarNovas(context: Context, colaboradorId: Int, dados: DadosNotificacoes) {
        if (!notificacoesPermitidas(context)) return
        val preferencias = context.getSharedPreferences(PREFERENCIAS, Context.MODE_PRIVATE)
        val chaveUltimoId = "ultima_notificacao_id_$colaboradorId"
        val ultimoId = preferencias.getInt(chaveUltimoId, 0)
        val novas = dados.notificacoes.filter { it.id > ultimoId }.sortedBy { it.id }
        if (novas.isEmpty()) return

        val idMaisRecente = novas.last().id
        apresentar(context, 5001 + (colaboradorId % 10000),
            context.getString(R.string.notificacao_titulo_privado),
            context.getString(R.string.notificacao_corpo_privado))
        preferencias.edit().putInt(chaveUltimoId, idMaisRecente).apply()
    }

    /** Remove avisos ainda visíveis do colaborador que terminou sessão. */
    fun cancelarDoColaborador(context: Context, colaboradorId: Int) {
        val gestor = NotificationManagerCompat.from(context)
        gestor.cancel(5001 + (colaboradorId % 10000))
        gestor.cancel(20000 + (colaboradorId % 10000))
    }

    /** Lembrete local quando a sessão consulta um turno que começa nos próximos 30 minutos. */
    fun lembrarProximoTurno(context: Context, colaboradorId: Int, proximo: ProximoTurno?) {
        if (proximo == null || !notificacoesPermitidas(context)) return
        val inicio = runCatching { OffsetDateTime.parse(proximo.comecaEm).toInstant() }.getOrNull() ?: return
        val minutos = Duration.between(Instant.now(), inicio).toMinutes()
        if (minutos !in 0..30) return

        val preferencias = context.getSharedPreferences(PREFERENCIAS, Context.MODE_PRIVATE)
        val chavePreferencia = "ultimo_lembrete_turno_$colaboradorId"
        val chaveLembrete = "${proximo.id}:${proximo.comecaEm}"
        if (preferencias.getString(chavePreferencia, null) == chaveLembrete) return

        apresentar(
            context,
            20000 + (colaboradorId % 10000),
            context.getString(R.string.notificacao_titulo_privado),
            context.getString(R.string.notificacao_lembrete_privado)
        )
        preferencias.edit().putString(chavePreferencia, chaveLembrete).apply()
    }

    private fun notificacoesPermitidas(context: Context): Boolean {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU
            && ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS)
            != PackageManager.PERMISSION_GRANTED) {
            return false
        }
        return NotificationManagerCompat.from(context).areNotificationsEnabled()
    }

    private fun apresentar(context: Context, id: Int, titulo: String, texto: String) {
        // A verificação tem de estar junto da chamada: a permissão pode ser revogada
        // depois da verificação feita pelo fluxo que pediu a notificação.
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU
            && ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS)
            != PackageManager.PERMISSION_GRANTED) {
            return
        }

        val gestor = NotificationManagerCompat.from(context)
        if (!gestor.areNotificationsEnabled()) return

        criarCanal(context)
        val intent = Intent(context, AtividadePrincipal::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP
        }
        val pendente = PendingIntent.getActivity(
            context,
            id,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
        val notificacao = NotificationCompat.Builder(context, CANAL_ID)
            .setSmallIcon(R.drawable.ic_notificacao)
            .setContentTitle(titulo)
            .setContentText(texto)
            .setStyle(NotificationCompat.BigTextStyle().bigText(texto))
            .setContentIntent(pendente)
            .setAutoCancel(true)
            .setPriority(NotificationCompat.PRIORITY_DEFAULT)
            .build()

        // A permissão pode mudar entre a verificação e a chamada.
        try {
            gestor.notify(id, notificacao)
        } catch (_: SecurityException) {
            return
        }
    }
}
