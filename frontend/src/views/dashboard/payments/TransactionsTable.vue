<script setup>
import { computed, ref, watch } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import EmptyState from '@/components/dashboard/EmptyState.vue'
import PaginationControls from '@/components/dashboard/PaginationControls.vue'
import StatusChip from '@/components/dashboard/StatusChip.vue'
import { useStableDashboardPanel } from '@/composables/useStableDashboardPanel'
import { formatDate, formatMoney } from '@/utils/format'

const props = defineProps({
  transactions: { type: Array, required: true },
})

const query = ref('')
const status = ref('all')
const currentPage = ref(1)
const pageSize = 20
const resultsPanel = ref(null)

const rows = computed(() => {
  const word = query.value.trim().toLowerCase()
  return props.transactions.filter(
    (t) =>
      (status.value === 'all' || t.status === status.value) &&
      (!word || `${t.description} ${t.counterparty} ${t.reference}`.toLowerCase().includes(word)),
  )
})
const pageRows = computed(() => rows.value.slice(
  (currentPage.value - 1) * pageSize,
  currentPage.value * pageSize,
))
const resultsStyle = useStableDashboardPanel(resultsPanel, rows)

watch([query, status], () => {
  currentPage.value = 1
})

</script>

<template>
  <DashCard title="History and receipts">
    <div class="dash-toolbar">
      <v-text-field v-model="query" class="dash-toolbar__search" placeholder="Search payments" aria-label="Search payments" prepend-inner-icon="mdi-magnify" variant="outlined" density="comfortable" rounded="lg" hide-details clearable />
      <v-btn-toggle v-model="status" mandatory divided variant="outlined" color="primary" density="comfortable" rounded="lg">
        <v-btn value="all">All</v-btn>
        <v-btn value="pending">Pending</v-btn>
        <v-btn value="completed">Completed</v-btn>
        <v-btn value="failed">Failed</v-btn>
      </v-btn-toggle>
    </div>

    <div ref="resultsPanel" :style="resultsStyle">
      <div v-if="rows.length" class="dash-table-wrap">
        <table class="dash-table">
          <thead>
            <tr>
              <th>Date</th><th>For</th><th>With</th><th>Type</th><th class="dash-table__num">Amount</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="t in pageRows" :key="t.id">
              <td>{{ formatDate(t.date) }}</td>
              <td>
                {{ t.description }}
                <span class="dash-table__sub">{{ t.reference }}</span>
              </td>
              <td>{{ t.counterparty }}</td>
              <td>{{ t.method }}</td>
              <td class="dash-table__num" :class="t.amount > 0 ? 'dash-money--in' : 'dash-money--out'">{{ formatMoney(t.amount) }} {{ t.currency }}</td>
              <td><StatusChip :status="t.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <EmptyState v-else title="No payments match" text="Try another search or filter." />
      <PaginationControls
        :current-page="currentPage"
        :total="rows.length"
        :limit="pageSize"
        @update:current-page="currentPage = $event"
      />
    </div>
  </DashCard>
</template>
