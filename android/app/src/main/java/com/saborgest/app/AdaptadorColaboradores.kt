package com.saborgest.app

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.RecyclerView

class AdaptadorColaboradores(
    private val aoSelecionar: (ItemColaborador) -> Unit
) : RecyclerView.Adapter<AdaptadorColaboradores.ColaboradorViewHolder>() {

    private val colaboradores = mutableListOf<ItemColaborador>()
    private var selecionadoId: Int? = null

    fun atualizar(lista: List<ItemColaborador>, selecionado: Int? = selecionadoId) {
        colaboradores.clear()
        colaboradores.addAll(lista)
        selecionadoId = selecionado
        notifyDataSetChanged()
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ColaboradorViewHolder {
        val view = LayoutInflater.from(parent.context)
            .inflate(R.layout.item_colaborador, parent, false)
        return ColaboradorViewHolder(view)
    }

    override fun onBindViewHolder(holder: ColaboradorViewHolder, position: Int) {
        val colaborador = colaboradores[position]
        holder.apresentar(colaborador, colaborador.id == selecionadoId)
        holder.itemView.setOnClickListener { aoSelecionar(colaborador) }
    }

    override fun getItemCount(): Int = colaboradores.size

    class ColaboradorViewHolder(view: View) : RecyclerView.ViewHolder(view) {
        private val nome: TextView = view.findViewById(R.id.txtNome)
        private val codigo: TextView = view.findViewById(R.id.txtCodigo)

        fun apresentar(item: ItemColaborador, selecionado: Boolean) {
            nome.text = item.nome
            codigo.text = item.codigoColaborador
            itemView.isSelected = selecionado
            itemView.alpha = if (selecionado) 1f else 0.88f
        }
    }
}
