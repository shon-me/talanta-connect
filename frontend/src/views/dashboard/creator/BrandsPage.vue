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
import { answerInvite, completeProposalWork, fetchCreatorCollaborations } from '@/services/creatorDashboardService' // BACKEND: collaborations (see service)
import { formatDate, formatMoney } from '@/utils/format'

const { data, loading, error, reload } = useAsyncData(fetchCreatorCollaborations, null)
const { busy, run } = useAction()
const working = ref(null)
const brandsPage = ref(1)
const pageSize = 20
const visibleBrands = computed(() => data.value?.brands.slice(
  (brandsPage.value - 1) * pageSize,
  brandsPage.value * pageSize,
) ?? [])

watch(() => data.value?.brands.length, () => {
  brandsPage.value = 1
})

async function answer(invite, decision) {
  working.value = `${invite.id}-${decision}`
  const message = decision === 'accept' ? 'Proposal accepted.' : 'Proposal rejected.'
  const { ok } = await run(() => answerInvite(invite.id, decision), message)
  working.value = null
  if (ok) reload()
}

async function markFinished(proposal) {
  working.value = `${proposal.id}-complete`
  const { ok } = await run(() => completeProposalWork(proposal.id), 'Work submitted for brand approval.')
  working.value = null
  if (ok) reload()
}
</script>

<template>
  <PageHeader title="Brand proposals" lead="Review brand proposals and see proposals you have accepted." />

  <LoadState :loading="loading" :error="error" @retry="reload">
    <template v-if="data">
      <DashCard title="Pending proposals" subtitle="Proposals submitted by brands.">
        <ul v-if="data.invites.length" class="dash-list">
          <li v-for="i in data.invites" :key="i.id" class="dash-list__item dash-list__item--wrap">
            <div class="dash-list__main">
              <p class="dash-list__title">
                <router-link :to="`/brand/${i.slug}`" class="dash-link">{{ i.name }}</router-link>
                <span class="dash-list__detail">{{ i.category }}</span>
              </p>
              <p class="dash-list__meta">“{{ i.task }}” · {{ formatMoney(i.amount) }} {{ i.currency }}</p>
              <p class="dash-list__quote">{{ i.message }}</p>
            </div>
            <div class="dash-list__buttons">
              <v-btn color="secondary" rounded="lg" size="small" :disabled="busy" :loading="working === `${i.id}-accept`" @click="answer(i, 'accept')">Accept proposal</v-btn>
              <v-btn variant="outlined" rounded="lg" size="small" :disabled="busy" :loading="working === `${i.id}-decline`" @click="answer(i, 'decline')">Reject</v-btn>
            </div>
          </li>
        </ul>
        <EmptyState v-else icon="mdi-email-outline" title="No pending proposals" text="New brand proposals will appear here." />
      </DashCard>

      <DashCard title="Accepted proposals">
        <div v-if="data.brands.length" class="dash-table-wrap">
          <table class="dash-table">
            <thead>
              <tr><th>Brand</th><th>Campaign</th><th>Since</th><th class="dash-table__num">Amount</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
              <tr v-for="b in visibleBrands" :key="b.id">
                <td>
                  <router-link :to="`/brand/${b.slug}`" class="dash-link">{{ b.name }}</router-link>
                  <span class="dash-table__sub">{{ b.category }}</span>
                </td>
                <td>{{ b.task }}</td>
                <td>{{ formatDate(b.since) }}</td>
                <td class="dash-table__num">{{ formatMoney(b.amount) }}</td>
                <td><StatusChip :status="b.workStatus" /></td>
                <td>
                  <v-btn
                    v-if="b.workStatus === 'in_progress'"
                    color="secondary"
                    rounded="lg"
                    size="small"
                    :disabled="busy"
                    :loading="working === `${b.id}-complete`"
                    @click="markFinished(b)"
                  >Mark finished</v-btn>
                  <span v-else-if="b.workStatus === 'submitted'">Waiting for brand approval</span>
                  <span v-else>{{ b.paymentStatus === 'completed' ? 'Payment completed' : b.paymentStatus === 'failed' ? 'Payment failed' : 'Payment pending' }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <EmptyState v-else title="No accepted proposals" text="Accepted proposals appear here." />
        <PaginationControls
          :current-page="brandsPage"
          :total="data.brands.length"
          :limit="pageSize"
          :loading="loading"
          @update:current-page="brandsPage = $event"
        />
      </DashCard>
    </template>
  </LoadState>
</template>
