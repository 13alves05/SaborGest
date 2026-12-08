package com.saborgest.app

import android.app.Activity
import android.os.Bundle
import androidx.appcompat.app.AppCompatActivity
import com.saborgest.app.databinding.AtividadeDetalheColaboradorBinding

class AtividadeDetalheColaborador : AppCompatActivity() {

    private lateinit var binding: AtividadeDetalheColaboradorBinding
    private var colaboradorId: Int = -1

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = AtividadeDetalheColaboradorBinding.inflate(layoutInflater)
        setContentView(binding.root)

        colaboradorId = intent.getIntExtra(EXTRA_ID, -1)
        val nome = intent.getStringExtra(EXTRA_NOME).orEmpty()
        val codigo = intent.getStringExtra(EXTRA_CODIGO).orEmpty()

        if (colaboradorId <= 0 || nome.isBlank()) {
            setResult(Activity.RESULT_CANCELED)
            finish()
            return
        }

        binding.txtNomeColaborador.text = nome
        binding.txtCodigoColaborador.text = getString(R.string.codigo_colaborador, codigo)
        binding.btnSelecionar.setOnClickListener {
            setResult(
                Activity.RESULT_OK,
                intent.putExtra(EXTRA_ID, colaboradorId)
            )
            finish()
        }
        binding.btnVoltar.setOnClickListener { finish() }
    }

    companion object {
        const val EXTRA_ID = "colaborador_id"
        const val EXTRA_NOME = "colaborador_nome"
        const val EXTRA_CODIGO = "colaborador_codigo"
    }
}
