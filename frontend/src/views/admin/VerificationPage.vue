<script setup>
import { computed, onMounted, ref } from 'vue'
import ConfirmDialog from '@/components/dashboard/ConfirmDialog.vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import EmptyState from '@/components/dashboard/EmptyState.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import PaginationControls from '@/components/dashboard/PaginationControls.vue'
import StatusChip from '@/components/dashboard/StatusChip.vue'
import { useAction } from '@/composables/useAction'
import { usePagination } from '@/composables/usePagination'
import { deactivateUser, fetchUsers } from '@/services/adminService'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const search = ref('')
const {
  items: users,
  currentPage,
  total,
  loading,
  error,
  load,
} = usePagination(({ page }) => fetchUsers({ page }), { limit: 20 })
const { busy, run } = useAction()
const target = ref(null)
const confirmOpen = ref(false)
const shown = computed(() => users.value.filter((user) =>
  `${user.name} ${user.email} ${user.roleName}`.toLowerCase().includes(search.value.trim().toLowerCase()),
))

onMounted(() => load())

async function confirmDeactivate() {
  const user = target.value
  const { ok } = await run(() => deactivateUser(user.id), `${user.name}'s account was deactivated.`)
  if (ok) {
    user.active = false
    confirmOpen.value = false
  }
}

function reload() {
  return load(currentPage.value)
}
</script>

<template>
  <PageHeader title="User accounts" :lead="`${total} accounts on the platform. Staff can review accounts; Administrators can deactivate them.`" />
  <LoadState :loading="loading" :error="error" @retry="reload">
    <DashCard>
      <div class="dash-toolbar">
        <v-text-field v-model="search" class="dash-toolbar__search" placeholder="Search accounts" aria-label="Search accounts" prepend-inner-icon="mdi-magnify" variant="outlined" density="comfortable" rounded="lg" hide-details clearable />
        <v-btn variant="outlined" color="primary" rounded="lg" @click="reload">Refresh</v-btn>
      </div>
      <div v-if="shown.length" class="dash-table-wrap">
        <table class="dash-table">
          <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th v-if="auth.role === 'administrator'">Actions</th></tr></thead>
          <tbody>
            <tr v-for="user in shown" :key="user.id">
              <td>{{ user.name }}</td>
              <td>{{ user.email }}</td>
              <td>{{ user.roleName }}</td>
              <td><StatusChip :status="user.active ? 'active' : 'denied'" :label="user.active ? 'Active' : 'Inactive'" /></td>
              <td v-if="auth.role === 'administrator'">
                <v-btn v-if="user.active && user.id !== auth.user?.id" size="small" variant="outlined" color="error" @click="target = user; confirmOpen = true">Deactivate</v-btn>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <EmptyState v-else icon="mdi-account-search-outline" title="No accounts found" />
      <PaginationControls
        :current-page="currentPage"
        :total="total"
        :limit="20"
        :loading="loading"
        @update:current-page="load"
      />
    </DashCard>
  </LoadState>
  <ConfirmDialog
    v-model="confirmOpen"
    title="Deactivate this account?"
    :text="target ? `${target.name} will no longer be able to access the platform.` : ''"
    confirm-label="Deactivate"
    danger
    :busy="busy"
    @confirm="confirmDeactivate"
  />
</template>
