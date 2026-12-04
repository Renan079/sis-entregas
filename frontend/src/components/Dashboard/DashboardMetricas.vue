<script setup lang="ts">
import type { DashboardData } from '@/types/Dashboard'

type DashboardResumo = DashboardData['resumo']

defineProps<{
  resumo: DashboardResumo
  mesLabel: string
}>()

const emit = defineEmits<{
  entregas: [query?: Record<string, string>]
  saidas: []
  pendencias: []
}>()
</script>

<template>
  <section class="metricas-grid" aria-label="Indicadores operacionais">
    <button
      class="metrica-card destaque-azul"
      type="button"
      title="Conta tentativas registradas no mês atual que tiveram ao menos 1 item entregue."
      @click="emit('entregas')"
    >
      <span class="metrica-icone">✓</span>
      <span class="metrica-conteudo">
        <span>Entregas realizadas no mês</span>
        <strong>{{ resumo.entregas_realizadas_mes }}</strong>
        <small>{{ mesLabel }} · Tentativas com entrega</small>
      </span>
    </button>

    <button
      class="metrica-card"
      type="button"
      title="Entregas pendentes, parciais ou não entregues que ainda não estão em carrada planejada ou em andamento."
      @click="emit('entregas')"
    >
      <span class="metrica-icone">→</span>
      <span class="metrica-conteudo">
        <span>Aguardando carrada</span>
        <strong>{{ resumo.aguardando_programacao }}</strong>
        <small>
          Sem carrada ativa
          <template v-if="resumo.prazo_critico_entregas > 0">
            · {{ resumo.prazo_critico_entregas }} c/ prazo crítico
          </template>
        </small>
      </span>
    </button>

    <button
      class="metrica-card"
      type="button"
      title="Saídas/carradas agendadas para hoje (exclui canceladas)."
      @click="emit('saidas')"
    >
      <span class="metrica-icone">▦</span>
      <span class="metrica-conteudo">
        <span>Carradas de hoje</span>
        <strong>{{ resumo.carradas_hoje }}</strong>
        <small>
          {{ resumo.carradas_planejadas_hoje }} planejada(s) ·
          {{ resumo.carradas_em_andamento_hoje }} em rota ·
          {{ resumo.carradas_finalizadas_hoje }} concl.
        </small>
      </span>
    </button>

    <button
      class="metrica-card destaque-laranja"
      type="button"
      title="Quantidade de itens com saldo pendente em aberto aguardando nova programação de entrega."
      @click="emit('pendencias')"
    >
      <span class="metrica-icone">↻</span>
      <span class="metrica-conteudo">
        <span>Itens com pendência</span>
        <strong>{{ resumo.reentregas_abertas }}</strong>
        <small>Saldos de itens abertos p/ reenviar</small>
      </span>
    </button>

    <button
      class="metrica-card destaque-vermelho"
      type="button"
      title="Entregas que retornaram com status Parcial ou Não entregue e exigem acompanhamento."
      @click="emit('entregas', { status: 'PARCIAL' })"
    >
      <span class="metrica-icone">!</span>
      <span class="metrica-conteudo">
        <span>Entregas com ocorrência</span>
        <strong>{{ resumo.pedidos_com_problema }}</strong>
        <small>Status Parcial ou Não entregue</small>
      </span>
    </button>
  </section>
</template>
