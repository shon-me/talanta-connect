<script setup>
import { computed, ref, watch } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import EmptyState from '@/components/dashboard/EmptyState.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import PaginationControls from '@/components/dashboard/PaginationControls.vue'
import StatusChip from '@/components/dashboard/StatusChip.vue'
import { useAction } from '@/composables/useAction'
import { useAsyncData } from '@/composables/useAsyncData'
import { answerRequest, approveProposalCompletion, fetchBrandCollaborations } from '@/services/brandDashboardService' // BACKEND: collaborations (see service)
import { formatDate, formatMoney, formatRelative } from '@/utils/format'

const { data, loading, error, reload } = useAsyncData(fetchBrandCollaborations, null)
const { busy, run } = useAction()
const working = ref(null)
const creatorsPage = ref(1)
const pageSize = 20
const visibleCreators = computed(() => data.value?.creators.slice(
  (creatorsPage.value - 1) * pageSize,
  creatorsPage.value * pageSize,
) ?? [])

watch(() => data.value?.creators.length, () => {
  creatorsPage.value = 1
})

async function answer(request, decision) {
  working.value = `${request.id}-${decision}`
  const message = decision === 'accept' ? 'Proposal accepted.' : 'Proposal rejected.'
  const { ok } = await run(() => answerRequest(request.id, decision), message)
  working.value = null
  if (ok) reload()
}

async function approveCompletion(proposal) {
  working.value = `${proposal.id}-approve`
  const { ok } = await run(
    () => approveProposalCompletion(proposal.id),
    'Work approved and pending payment created.',
  )
  working.value = null
  if (ok) reload()
}
</script>

<template>
  <PageHeader title="Creator proposals" lead="Review creator proposals and see proposals you have accepted." />

  <LoadState :loading="loading" :error="error" @retry="reload">
    <template v-if="data">
      <DashCard title="Pending proposals" subtitle="Proposals submitted by creators.">
        <ul v-if="data.requests.length" class="dash-list">
          <li v-for="r in data.requests" :key="r.id" class="dash-list__item dash-list__item--wrap">
            <div class="dash-list__main">
              <p class="dash-list__title">
                <router-link :to="`/creator/${r.slug}`" class="dash-link">{{ r.name }}</router-link>
                <span class="dash-list__detail">{{ r.craft }}</span>
              </p>
              <p class="dash-list__meta">“{{ r.task }}” · {{ formatRelative(r.appliedAt) }} · {{ formatMoney(r.amount) }} {{ r.currency }}</p>
              <p class="dash-list__quote">{{ r.message }}</p>
            </div>
            <div class="dash-list__buttons">
              <v-btn color="secondary" rounded="lg" size="small" :disabled="busy" :loading="working === `${r.id}-accept`" @click="answer(r, 'accept')">Accept proposal</v-btn>
              <v-btn variant="outlined" rounded="lg" size="small" :disabled="busy" :loading="working === `${r.id}-decline`" @click="answer(r, 'decline')">Reject</v-btn>
            </div>
          </li>
        </ul>
        <EmptyState v-else icon="mdi-account-clock-outline" title="No pending proposals" text="New creator proposals will appear here." />
      </DashCard>

      <DashCard title="Accepted proposals">
        <div v-if="data.creators.length" class="dash-table-wrap">
          <table class="dash-table">
            <thead>
              <tr><th>Creator</th><th>Campaign</th><th>Since</th><th class="dash-table__num">Amount</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
              <tr v-for="c in visibleCreators" :key="c.id">
                <td>
                  <router-link :to="`/creator/${c.slug}`" class="dash-link">{{ c.name }}</router-link>
                  <span class="dash-table__sub">{{ c.craft }}</span>
                </td>
                <td>{{ c.task }}</td>
                <td>{{ formatDate(c.since) }}</td>
                <td class="dash-table__num">{{ c.amount ? formatMoney(c.amount) : 'Not set' }}</td>
                <td><StatusChip :status="c.workStatus" /></td>
                <td>
                  <v-btn
                    v-if="c.workStatus === 'submitted'"
                    color="secondary"
                    rounded="lg"
                    size="small"
                    :disabled="busy"
                    :loading="working === `${c.id}-approve`"
                    @click="approveCompletion(c)"
                  >Approve work</v-btn>
                  <span v-else-if="c.workStatus === 'approved'">{{ c.paymentStatus === 'completed' ? 'Payment completed' : c.paymentStatus === 'failed' ? 'Payment failed' : 'Payment pending' }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <EmptyState v-else title="No accepted proposals" text="Accepted proposals appear here." />
        <PaginationControls
          :current-page="creatorsPage"
          :total="data.creators.length"
          :limit="pageSize"
          :loading="loading"
          @update:current-page="creatorsPage = $event"
        />
      </DashCard>
    </template>
  </LoadState>
</template>
