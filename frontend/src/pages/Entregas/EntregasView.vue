<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { entregaService } from '@/services/entregaService'
import { regiaoService } from '@/services/regiaoService'

import type { Regiao } from '@/types/Regiao'
import type {
  Entrega,
  PrioridadeEntrega,
  StatusEntrega,
} from '@/types/Entrega'

const route = useRoute()
const router = useRouter()

const entregas = ref<Entrega[]>([])
const regioes = ref<Regiao[]>([])

const carregando = ref(false)
const erro = ref('')

const paginaAtual = ref(1)
const ultimaPagina = ref(1)
const total = ref(0)

const filtros = reactive({
  busca: '',
  regiao_id: null as number | null,
  status: '' as StatusEntrega | '',
  prioridade: '' as PrioridadeEntrega | '',
  alerta_prazo: '' as 'atrasadas' | 'proximas' | '',
  ordem: 'antigas' as 'antigas' | 'recentes',
})

function aplicarFiltrosDaUrl() {
  const { busca, regiao_id, status, prioridade, alerta_prazo, ordem } = route.query

  if (typeof busca === 'string') {
    filtros.busca = busca
  }

  if (typeof regiao_id === 'string' && Number(regiao_id) > 0) {
    filtros.regiao_id = Number(regiao_id)
  }

  if (typeof status === 'string') {
    filtros.status = status as StatusEntrega | ''
  }

  if (typeof prioridade === 'string') {
    filtros.prioridade = prioridade as PrioridadeEntrega | ''
  }

  if (alerta_prazo === 'atrasadas' || alerta_prazo === 'proximas') {
    filtros.alerta_prazo = alerta_prazo
  }

  if (ordem === 'recentes' || ordem === 'antigas') {
    filtros.ordem = ordem
  }
}

function sincronizarUrl() {
  const query: Record<string, string> = {}

  if (filtros.busca.trim()) query.busca = filtros.busca.trim()
  if (filtros.regiao_id) query.regiao_id = String(filtros.regiao_id)
  if (filtros.status) query.status = filtros.status
  if (filtros.prioridade) query.prioridade = filtros.prioridade
  if (filtros.alerta_prazo) query.alerta_prazo = filtros.alerta_prazo
  if (filtros.ordem !== 'antigas') query.ordem = filtros.ordem

  router.replace({ query })
}

async function carregarEntregas(page = 1) {
  carregando.value = true
  erro.value = ''

  try {
    const response = await entregaService.listar({
      busca: filtros.busca,
      regiao_id: filtros.regiao_id,
      status: filtros.status,
      prioridade: filtros.prioridade,
      alerta_prazo: filtros.alerta_prazo,
      ordem: filtros.ordem,
      page,
    })

    entregas.value = response.data
    paginaAtual.value = response.meta.current_page
    ultimaPagina.value = response.meta.last_page
    total.value = response.meta.total
  } catch {
    erro.value = 'Não foi possível carregar as entregas.'
  } finally {
    carregando.value = false
  }
}

async function carregarRegioes() {
  try {
    const response = await regiaoService.listar(1)

    regioes.value = response.data.filter(
      (regiao) => regiao.ativo,
    )
  } catch {
    erro.value = 'Não foi possível carregar as regiões.'
  }
}

async function novaEntrega() {
  await router.push({
    name: 'entrega-nova',
  })
}

async function editarEntrega(entrega: Entrega) {
  await router.push({
    name: 'entrega-editar',
    params: {
      id: entrega.id,
    },
  })
}

async function cancelarEntrega(entrega: Entrega) {
  const confirmou = window.confirm(
    `Deseja cancelar a entrega do pedido ${
      entrega.numero_pedido ?? entrega.id
    }?`,
  )

  if (!confirmou) {
    return
  }

  try {
    await entregaService.cancelar(entrega.id)
    await carregarEntregas(paginaAtual.value)
  } catch {
    erro.value = 'Não foi possível cancelar a entrega.'
  }
}

async function abrirHistorico(entrega: Entrega) {
  erro.value = ''

  await router.push({
    name: 'entrega-historico',
    params: {
      id: entrega.id,
    },
  })
}

function pesquisar() {
  sincronizarUrl()
  carregarEntregas(1)
}

function limparFiltros() {
  filtros.busca = ''
  filtros.regiao_id = null
  filtros.status = ''
  filtros.prioridade = ''
  filtros.alerta_prazo = ''
  filtros.ordem = 'antigas'

  sincronizarUrl()
  carregarEntregas(1)
}

function statusLabel(status: StatusEntrega) {
  const labels: Record<StatusEntrega, string> = {
    PENDENTE: 'Pendente',
    PROGRAMADA: 'Programada',
    EM_SAIDA: 'Em saída',
    PARCIAL: 'Parcial',
    CONCLUIDA: 'Concluída',
    NAO_ENTREGUE: 'Não entregue',
    CANCELADA: 'Cancelada',
  }

  return labels[status]
}

function prioridadeLabel(prioridade: PrioridadeEntrega) {
  const labels: Record<PrioridadeEntrega, string> = {
    BAIXA: 'Baixa',
    NORMAL: 'Normal',
    ALTA: 'Alta',
    URGENTE: 'Urgente',
  }

  return labels[prioridade]
}

function formatarDataIso(dataIso: string) {
  const [ano, mes, dia] = dataIso.split('-').map(Number)
  if (!ano || !mes || !dia) {
    return dataIso
  }

  const data = new Date(ano, mes - 1, dia)
  return new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
  }).format(data)
}

function textoAlertaPrazo(entrega: Entrega): string | null {
  if (!entrega.status_prazo) {
    return null
  }

  const dias = entrega.dias_para_prazo

  if (entrega.status_prazo === 'ATRASADA') {
    const atraso = dias !== null ? Math.abs(dias) : null
    return atraso ? `Atrasada (${atraso}d)` : 'Atrasada'
  }

  if (entrega.status_prazo === 'PROXIMA') {
    if (dias === 0) return 'Vence hoje'
    if (dias === 1) return 'Vence amanhã'
    if (dias !== null && dias > 1) return `Vence em ${dias}d`
    return 'Prazo próximo'
  }

  return null
}

function formatarDataLancamento(data: string) {
  const valor = new Date(data)

  if (Number.isNaN(valor.getTime())) {
    return data
  }

  return new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
  }).format(valor)
}

function formatarHoraLancamento(data: string) {
  const valor = new Date(data)

  if (Number.isNaN(valor.getTime())) {
    return ''
  }

  return new Intl.DateTimeFormat('pt-BR', {
    hour: '2-digit',
    minute: '2-digit',
  }).format(valor)
}

function tempoDesdeLancamento(data: string) {
  const lancamento = new Date(data)

  if (Number.isNaN(lancamento.getTime())) {
    return ''
  }

  const hoje = new Date()

  const inicioHoje = new Date(
    hoje.getFullYear(),
    hoje.getMonth(),
    hoje.getDate(),
  )

  const inicioLancamento = new Date(
    lancamento.getFullYear(),
    lancamento.getMonth(),
    lancamento.getDate(),
  )

  const diferenca = Math.max(
    0,
    Math.round(
      (inicioHoje.getTime() - inicioLancamento.getTime()) /
        86_400_000,
    ),
  )

  if (diferenca === 0) {
    return 'Hoje'
  }

  if (diferenca === 1) {
    return 'Há 1 dia'
  }

  return `Há ${diferenca} dias`
}

function entregaEmAberto(entrega: Entrega) {
  return !['CONCLUIDA', 'CANCELADA'].includes(entrega.status)
}

onMounted(async () => {
  aplicarFiltrosDaUrl()
  await carregarRegioes()
  await carregarEntregas()
})
</script>

<template>
  <main class="pagina">
    <header class="cabecalho">
      <div>
        <h1>Entregas</h1>

        <p>
          Controle as entregas e os produtos enviados aos clientes.
        </p>
      </div>

      <div class="cabecalho-acoes">
        <button
          class="botao primario"
          type="button"
          @click="novaEntrega"
        >
          + Nova entrega
        </button>
      </div>
    </header>

    <section class="card filtros">
      <form
        class="grid-filtros"
        @submit.prevent="pesquisar"
      >
        <input
          v-model="filtros.busca"
          type="text"
          placeholder="Pedido, cliente, telefone ou endereço..."
        />

        <select v-model="filtros.regiao_id">
          <option :value="null">
            Todas as regiões
          </option>

          <option
            v-for="regiao in regioes"
            :key="regiao.id"
            :value="regiao.id"
          >
            {{ regiao.nome }}
          </option>
        </select>

        <select v-model="filtros.status">
          <option value="">Todos os status</option>
          <option value="PENDENTE">Pendente</option>
          <option value="PROGRAMADA">Programada</option>
          <option value="EM_SAIDA">Em saída</option>
          <option value="PARCIAL">Parcial</option>
          <option value="CONCLUIDA">Concluída</option>
          <option value="NAO_ENTREGUE">Não entregue</option>
          <option value="CANCELADA">Cancelada</option>
        </select>

        <select v-model="filtros.prioridade">
          <option value="">Todas as prioridades</option>
          <option value="BAIXA">Baixa</option>
          <option value="NORMAL">Normal</option>
          <option value="ALTA">Alta</option>
          <option value="URGENTE">Urgente</option>
        </select>

        <select v-model="filtros.alerta_prazo">
          <option value="">Todos os prazos</option>
          <option value="atrasadas">Atrasadas</option>
          <option value="proximas">Prazo próximo (até 2d)</option>
        </select>

        <button
          class="botao primario"
          type="submit"
        >
          Filtrar
        </button>

        <button
          class="botao secundario"
          type="button"
          @click="limparFiltros"
        >
          Limpar
        </button>
      </form>
    </section>

    <p
      v-if="erro"
      class="erro"
    >
      {{ erro }}
    </p>

    <section class="card">
      <div class="topo-tabela">
        <strong>
          {{ total }} entrega(s)
        </strong>

        <label class="ordenacao-entregas">
          <span>Ordenar:</span>

          <select
            v-model="filtros.ordem"
            @change="pesquisar"
          >
            <option value="antigas">
              Mais antigas primeiro
            </option>

            <option value="recentes">
              Mais recentes primeiro
            </option>
          </select>
        </label>
      </div>

      <div
        v-if="carregando"
        class="estado"
      >
        Carregando entregas...
      </div>

      <div
        v-else-if="entregas.length === 0"
        class="estado"
      >
        Nenhuma entrega encontrada.
      </div>

      <div
        v-else
        class="tabela-container"
      >
        <table>
          <thead>
            <tr>
              <th>Pedido</th>
              <th>Lançada em</th>
              <th>Previsão</th>
              <th>Cliente</th>
              <th>Região</th>
              <th>Endereço</th>
              <th>Produtos</th>
              <th>Prioridade</th>
              <th>Status</th>
              <th class="acoes-coluna">Ações</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="entrega in entregas"
              :key="entrega.id"
              class="linha-entrega"
              title="Clique para ver o histórico da entrega"
              @click="abrirHistorico(entrega)"
            >
              <td>
                <strong>
                  {{ entrega.numero_pedido || `#${entrega.id}` }}
                </strong>
              </td>

              <td class="data-lancamento">
                <strong>
                  {{ formatarDataLancamento(entrega.created_at) }}
                </strong>

                <small>
                  {{ formatarHoraLancamento(entrega.created_at) }}
                </small>

                <span
                  v-if="entregaEmAberto(entrega)"
                  class="tempo-lancamento"
                >
                  {{ tempoDesdeLancamento(entrega.created_at) }}
                </span>
              </td>

              <td class="data-lancamento">
                <strong v-if="entrega.data_prevista">
                  {{ formatarDataIso(entrega.data_prevista) }}
                </strong>
                <small
                  v-else
                  class="secundario-texto"
                >
                  Sem previsão
                </small>

                <span
                  v-if="textoAlertaPrazo(entrega)"
                  class="badge-prazo"
                  :class="entrega.status_prazo?.toLowerCase()"
                >
                  {{ textoAlertaPrazo(entrega) }}
                </span>
              </td>

              <td>
                <strong>{{ entrega.cliente_nome }}</strong>

                <small
                  v-if="entrega.cliente_apelido"
                  class="secundario-texto"
                >
                  {{ entrega.cliente_apelido }}
                </small>
              </td>

              <td>
                {{ entrega.regiao.nome }}
              </td>

              <td class="endereco">
                {{ entrega.endereco }}
              </td>

              <td>
                {{ entrega.itens.length }}
              </td>

              <td>
                <span
                  class="prioridade"
                  :class="entrega.prioridade.toLowerCase()"
                >
                  {{ prioridadeLabel(entrega.prioridade) }}
                </span>
              </td>

              <td>
                <span
                  class="status"
                  :class="entrega.status.toLowerCase()"
                >
                  {{ statusLabel(entrega.status) }}
                </span>
              </td>

              <td class="acoes">
                <button
                  v-if="
                    entrega.status !== 'CONCLUIDA' &&
                    entrega.status !== 'CANCELADA'
                  "
                  class="acao"
                  type="button"
                  @click.stop="editarEntrega(entrega)"
                >
                  Editar
                </button>

                <button
                  v-if="
                    entrega.status !== 'CONCLUIDA' &&
                    entrega.status !== 'CANCELADA'
                  "
                  class="acao perigo"
                  type="button"
                  @click.stop="cancelarEntrega(entrega)"
                >
                  Cancelar
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer
        v-if="ultimaPagina > 1"
        class="paginacao"
      >
        <button
          class="botao secundario"
          :disabled="paginaAtual <= 1"
          @click="carregarEntregas(paginaAtual - 1)"
        >
          Anterior
        </button>

        <span>
          Página {{ paginaAtual }} de {{ ultimaPagina }}
        </span>

        <button
          class="botao secundario"
          :disabled="paginaAtual >= ultimaPagina"
          @click="carregarEntregas(paginaAtual + 1)"
        >
          Próxima
        </button>
      </footer>
    </section>
  </main>
</template>

<style scoped src="../../styles/pages/entrega/entregas.css"></style>

<style scoped>
.badge-prazo {
  display: inline-block;
  margin-top: 0.25rem;
  padding: 0.15rem 0.45rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 600;
}

.badge-prazo.atrasada {
  background: #fef2f2;
  color: #b91c1c;
  border: 1px solid #fecaca;
}

.badge-prazo.proxima {
  background: #fffbeb;
  color: #b45309;
  border: 1px solid #fde68a;
}
</style>
