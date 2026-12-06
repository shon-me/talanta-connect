<script setup>
import { ref } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import PaginationControls from '@/components/dashboard/PaginationControls.vue'
import StatCard from '@/components/dashboard/StatCard.vue'
import StatusChip from '@/components/dashboard/StatusChip.vue'
import { useAction } from '@/composables/useAction'
import { useAsyncData } from '@/composables/useAsyncData'
import { fetchSystemAnalysis, updateCampaignStatus } from '@/services/adminService'
import { useAuthStore } from '@/stores/auth'

const transactionsPage = ref(1)
const campaignsPage = ref(1)
const { data, loading, error, reload } = useAsyncData(
  () => fetchSystemAnalysis({ transactionsPage: transactionsPage.value, campaignsPage: campaignsPage.value }),
  null,
)
const auth = useAuthStore()
const { busy, run } = useAction()

async function setTransactionsPage(page) {
  transactionsPage.value = page
  await reload()
}

async function setCampaignsPage(page) {
  campaignsPage.value = page
  await reload()
}

async function changeCampaignStatus(campaign, status) {
  const { ok } = await run(() => updateCampaignStatus(campaign.id, status), `Campaign marked ${status}.`)
  if (ok) campaign.status = status
}
</script>

<template>
  <PageHeader title="Platform overview" lead="Account and transaction totals from the platform records." />
  <LoadState :loading="loading" :error="error" @retry="reload">
    <template v-if="data">
      <div class="dash-grid dash-grid--stats">
        <StatCard v-for="(item, index) in data.kpis" :key="item.key" :label="item.label" :value="item.value" :hint="item.delta" :icon="item.icon" :tone="index" />
      </div>
      <DashCard title="Recent transactions">
        <div v-if="data.recentTransactions.length" class="dash-table-wrap">
          <table class="dash-table">
            <thead><tr><th>Transaction</th><th>Type</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
              <tr v-for="transaction in data.recentTransactions" :key="transaction.id">
                <td>{{ transaction.publicId ?? transaction.id }}</td>
                <td>{{ transaction.type }}</td>
                <td>{{ transaction.currency }} {{ Number(transaction.amount).toLocaleString() }}</td>
                <td><StatusChip :status="transaction.status" /></td>
              </tr>
            </tbody>
          </table>
          <PaginationControls
            :current-page="transactionsPage"
            :total="data.transactionsTotal"
            :limit="20"
            :loading="loading"
            @update:current-page="setTransactionsPage"
          />
        </div>
        <p v-else class="dash-note">There are no transactions yet.</p>
      </DashCard>
      <DashCard title="Campaign oversight" subtitle="Review the latest campaigns. Administrators can close or reopen them.">
        <div v-if="data.campaigns.length" class="dash-table-wrap">
          <table class="dash-table">
            <thead><tr><th>Campaign</th><th>Brand</th><th>Status</th><th v-if="auth.role === 'administrator'">Actions</th></tr></thead>
            <tbody>
              <tr v-for="campaign in data.campaigns" :key="campaign.id">
                <td>{{ campaign.title }}</td>
                <td>{{ campaign.brandName }}</td>
                <td><StatusChip :status="campaign.status" /></td>
                <td v-if="auth.role === 'administrator'">
                  <v-btn v-if="campaign.status === 'active'" size="small" variant="outlined" :loading="busy" @click="changeCampaignStatus(campaign, 'closed')">Close</v-btn>
                  <v-btn v-else size="small" variant="outlined" color="secondary" :loading="busy" @click="changeCampaignStatus(campaign, 'active')">Activate</v-btn>
                </td>
              </tr>
            </tbody>
          </table>
          <PaginationControls
            :current-page="campaignsPage"
            :total="data.campaignsTotal"
            :limit="20"
            :loading="loading"
            @update:current-page="setCampaignsPage"
          />
        </div>
        <p v-else class="dash-note">There are no campaigns yet.</p>
      </DashCard>
    </template>
  </LoadState>
</template>
