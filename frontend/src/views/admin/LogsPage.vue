<script setup>
import { ref } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import EmptyState from '@/components/dashboard/EmptyState.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import StatusChip from '@/components/dashboard/StatusChip.vue'
import { useAction } from '@/composables/useAction'
import { useAsyncData } from '@/composables/useAsyncData'
import { fetchTransactions, updateTransactionStatus } from '@/services/adminService'

const page = ref(1)
const { data, loading, error, reload } = useAsyncData(() => fetchTransactions({ page: page.value }), { items: [], total: 0 })
const { busy, run } = useAction()

async function setStatus(transaction, status) {
  const { ok, value } = await run(() => updateTransactionStatus(transaction.routeId, status), `Transaction marked ${status}.`)
  if (ok) transaction.status = value.status
}

async function nextPage(direction) {
  page.value += direction
  await reload()
}
</script>

<template>
  <PageHeader title="Transactions" :lead="`${data.total} platform transactions. Update pending records to completed or failed after review.`" />
  <LoadState :loading="loading" :error="error" @retry="reload">
    <DashCard>
      <div v-if="data.items.length" class="dash-table-wrap">
        <table class="dash-table">
          <thead><tr><th>Transaction</th><th>Type</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <tr v-for="transaction in data.items" :key="transaction.routeId">
              <td>{{ transaction.publicId ?? transaction.id }}</td>
              <td>{{ transaction.type }}</td>
              <td>{{ transaction.currency }} {{ Number(transaction.amount).toLocaleString() }}</td>
              <td><StatusChip :status="transaction.status" /></td>
              <td>
                <div v-if="transaction.status === 'pending'" class="d-flex ga-2">
                  <v-btn size="small" color="secondary" :loading="busy" @click="setStatus(transaction, 'completed')">Complete</v-btn>
                  <v-btn size="small" variant="outlined" color="error" :loading="busy" @click="setStatus(transaction, 'failed')">Fail</v-btn>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <EmptyState v-else icon="mdi-cash-remove" title="No transactions found" />
      <div class="dash-more">
        <v-btn v-if="page > 1" variant="outlined" rounded="lg" :disabled="loading" @click="nextPage(-1)">Previous</v-btn>
        <v-btn v-if="page < data.lastPage" variant="outlined" rounded="lg" :disabled="loading" @click="nextPage(1)">Next</v-btn>
      </div>
    </DashCard>
  </LoadState>
</template>
