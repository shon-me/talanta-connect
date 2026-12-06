<script setup>
import { onMounted } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import EmptyState from '@/components/dashboard/EmptyState.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import PaginationControls from '@/components/dashboard/PaginationControls.vue'
import StatusChip from '@/components/dashboard/StatusChip.vue'
import { useAction } from '@/composables/useAction'
import { usePagination } from '@/composables/usePagination'
import { fetchTransactions, updateTransactionStatus } from '@/services/adminService'

const {
  items: transactions,
  currentPage,
  total,
  loading,
  error,
  load,
} = usePagination(({ page }) => fetchTransactions({ page }), { limit: 20 })
const { busy, run } = useAction()

onMounted(() => load())

async function setStatus(transaction, status) {
  const { ok, value } = await run(() => updateTransactionStatus(transaction.routeId, status), `Transaction marked ${status}.`)
  if (ok) transaction.status = value.status
}

function reload() {
  return load(currentPage.value)
}
</script>

<template>
  <PageHeader title="Transactions" :lead="`${total} platform transactions. Update pending records to completed or failed after review.`" />
  <LoadState :loading="loading" :error="error" @retry="reload">
    <DashCard>
      <div v-if="transactions.length" class="dash-table-wrap">
        <table class="dash-table">
          <thead><tr><th>Transaction</th><th>Type</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <tr v-for="transaction in transactions" :key="transaction.routeId">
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
      <PaginationControls
        :current-page="currentPage"
        :total="total"
        :limit="20"
        :loading="loading"
        @update:current-page="load"
      />
    </DashCard>
  </LoadState>
</template>
