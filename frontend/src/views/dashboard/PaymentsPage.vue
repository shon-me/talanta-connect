<script setup>
import { computed, ref } from 'vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import StatCard from '@/components/dashboard/StatCard.vue'
import { useAction } from '@/composables/useAction'
import { useAsyncData } from '@/composables/useAsyncData'
import { useStableDashboardPanel } from '@/composables/useStableDashboardPanel'
import { fetchPayments, stageWithdrawal, submitStagedWithdrawal } from '@/services/dashboardService' // BACKEND: payments (see service)
import { useAuthStore } from '@/stores/auth'
import MethodsPanel from './payments/MethodsPanel.vue'
import PendingList from './payments/PendingList.vue'
import TransactionsTable from './payments/TransactionsTable.vue'

const auth = useAuthStore()
const isBrand = computed(() => auth.role === 'brand')
const isCreator = computed(() => auth.role === 'creator')
const tab = ref(auth.role === 'creator' ? 'pending' : 'history')
const { data, loading, error, reload } = useAsyncData(() => fetchPayments(auth.role), null)
const { busy, run } = useAction()
const panel = ref(null)
const panelStyle = useStableDashboardPanel(panel, [tab, data])
const withdrawOpen = ref(false)
const withdrawForm = ref(null)
const walletId = ref(null)
const methodId = ref(null)
const amount = ref('')

const methodsTitle = computed(() => (isBrand.value ? 'Payment methods' : 'Withdrawal methods'))
const selectedWallet = computed(() => data.value?.wallets.find((wallet) => wallet.id === walletId.value))
const amountRules = [
  (value) => Number.isInteger(Number(value)) && Number(value) > 0 || 'Enter a whole amount greater than zero.',
  (value) => !selectedWallet.value || Number(value) <= selectedWallet.value.availableBalance || 'Amount exceeds the available balance.',
]

function openWithdrawal() {
  walletId.value = data.value?.wallets[0]?.id ?? null
  methodId.value = data.value?.methods.find((method) => method.isDefault)?.id ?? data.value?.methods[0]?.id ?? null
  amount.value = ''
  withdrawOpen.value = true
}

async function stage() {
  const { valid } = await withdrawForm.value.validate()
  if (!valid) return
  const { ok } = await run(() => stageWithdrawal({
    walletId: walletId.value,
    withdrawMethodId: methodId.value,
    amount: amount.value,
  }), 'Withdrawal staged. Submit it with Withdraw now when you are ready.')
  if (ok) {
    withdrawOpen.value = false
    tab.value = 'pending'
    await reload()
  }
}

async function withdrawNow(id) {
  const { ok } = await run(() => submitStagedWithdrawal(id), 'Withdrawal submitted to staff for processing.')
  if (ok) await reload()
}
</script>

<template>
  <PageHeader
    title="Payments"
    :lead="isBrand ? 'What you have paid, what is waiting to be paid, and how you pay creators.' : 'What you have earned, what is on its way, and where your money goes.'"
  >
    <v-btn v-if="isCreator" color="secondary" rounded="lg" size="large" prepend-icon="mdi-cash-minus" @click="openWithdrawal">
      Stage withdrawal
    </v-btn>
  </PageHeader>

  <LoadState :loading="loading" :error="error" @retry="reload">
    <template v-if="data">
      <div class="dash-grid dash-grid--stats">
        <StatCard v-for="(item, i) in data.summary" :key="item.key" :label="item.label" :value="item.value" :hint="item.hint" icon="mdi-wallet-outline" :tone="i" />
      </div>

      <v-tabs v-model="tab" class="dash-tabs" color="primary" show-arrows>
        <v-tab value="history">History</v-tab>
        <v-tab value="pending">
          Pending
          <v-chip v-if="data.pending.length" size="x-small" class="ml-2" color="warning" variant="flat">{{ data.pending.length }}</v-chip>
        </v-tab>
        <v-tab value="methods">{{ methodsTitle }}</v-tab>
      </v-tabs>

      <div ref="panel" :style="panelStyle">
        <v-window v-model="tab" class="dash-window">
          <v-window-item value="history"><TransactionsTable :transactions="data.transactions" /></v-window-item>
          <v-window-item value="pending"><PendingList :pending="data.pending" :role="auth.role" :busy="busy" @withdraw-now="withdrawNow" /></v-window-item>
          <v-window-item value="methods"><MethodsPanel :methods="data.methods" :role="auth.role" /></v-window-item>
        </v-window>
      </div>
    </template>
  </LoadState>

  <v-dialog v-model="withdrawOpen" max-width="480">
    <v-card class="dash-dialog" rounded="xl">
      <h2 class="dash-dialog__title">Stage a withdrawal</h2>
      <p class="dash-dialog__text">Staging reserves the amount in your wallet. Use Withdraw now to submit it to staff for processing.</p>
      <v-form ref="withdrawForm" class="dash-form" validate-on="blur" @submit.prevent="stage">
        <v-select
          v-model="walletId"
          :items="data?.wallets ?? []"
          :item-title="(wallet) => `${wallet.currency} · available ${wallet.availableBalance}`"
          item-value="id"
          label="Wallet"
          :rules="[(value) => Boolean(value) || 'Choose a wallet.']"
          variant="outlined"
          density="comfortable"
          rounded="lg"
        />
        <v-select
          v-model="methodId"
          :items="data?.methods ?? []"
          :item-title="(method) => `${method.label} ${method.detail}`"
          item-value="id"
          label="Withdrawal method"
          :rules="[(value) => Boolean(value) || 'Choose a withdrawal method.']"
          variant="outlined"
          density="comfortable"
          rounded="lg"
        />
        <v-text-field
          v-model="amount"
          label="Amount"
          type="number"
          min="1"
          step="1"
          inputmode="numeric"
          :rules="amountRules"
          variant="outlined"
          density="comfortable"
          rounded="lg"
        />
        <p v-if="!data?.wallets.length" class="dash-note">There is no funded wallet available to withdraw from yet.</p>
        <p v-if="!data?.methods.length" class="dash-note">Add a withdrawal method before staging a request.</p>
        <div class="dash-form__actions">
          <v-btn variant="text" @click="withdrawOpen = false">Cancel</v-btn>
          <v-btn type="submit" color="secondary" size="large" rounded="lg" :loading="busy" :disabled="!data?.wallets.length || !data?.methods.length">
            Stage withdrawal
          </v-btn>
        </div>
      </v-form>
    </v-card>
  </v-dialog>
</template>
