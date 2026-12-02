<script setup>
import { reactive, ref } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import { useAction } from '@/composables/useAction'
import { useAsyncData } from '@/composables/useAsyncData'
import { createRole, fetchRoles, updateRole } from '@/services/adminService'
import { useAuthStore } from '@/stores/auth'
import { rules } from '@/utils/validators'

const auth = useAuthStore()
const { data: roles, loading, error, reload } = useAsyncData(fetchRoles, [])
const { busy, run } = useAction()
const formRef = ref(null)
const form = reactive({ name: '', description: '', permision: '' })
const editing = ref(null)

function edit(role) {
  editing.value = role.id
  Object.assign(form, { name: role.name, description: role.description ?? '', permision: role.permision })
}

function reset() {
  editing.value = null
  Object.assign(form, { name: '', description: '', permision: '' })
}

async function save() {
  const { valid } = await formRef.value.validate()
  if (!valid) return
  const task = editing.value
    ? updateRole(editing.value, { ...form })
    : createRole({ ...form })
  const { ok } = await run(task, editing.value ? 'Role updated.' : 'Role created.')
  if (ok) {
    reset()
    await reload()
  }
}
</script>

<template>
  <PageHeader title="Roles and permissions" lead="Review the roles currently recognized by the backend." />
  <LoadState :loading="loading" :error="error" @retry="reload">
    <div class="dash-stack">
      <DashCard v-for="role in roles" :key="role.id">
        <div class="dash-item">
          <div class="dash-item__head">
            <div>
              <h2 class="dash-item__title">{{ role.name }}</h2>
              <p class="dash-item__sub">{{ role.description || 'No description' }}</p>
            </div>
            <v-btn v-if="auth.role === 'administrator'" variant="outlined" color="primary" rounded="lg" @click="edit(role)">Edit</v-btn>
          </div>
          <p class="dash-item__text">Permission: {{ role.permision }}</p>
        </div>
      </DashCard>

      <DashCard v-if="auth.role === 'administrator'" :title="editing ? 'Edit role' : 'Create role'">
        <v-form ref="formRef" class="dash-form" validate-on="blur" @submit.prevent="save">
          <div class="dash-form__grid">
            <v-text-field v-model="form.name" label="Role name" :rules="[rules.required('Role name')]" variant="outlined" density="comfortable" rounded="lg" />
            <v-text-field v-model="form.permision" label="Permission key" :rules="[rules.required('Permission key')]" variant="outlined" density="comfortable" rounded="lg" />
            <v-textarea v-model="form.description" label="Description" rows="2" auto-grow class="dash-form__full" variant="outlined" density="comfortable" rounded="lg" />
          </div>
          <div class="dash-form__actions">
            <v-btn v-if="editing" variant="text" @click="reset">Cancel</v-btn>
            <v-btn type="submit" color="secondary" :loading="busy">{{ editing ? 'Save role' : 'Create role' }}</v-btn>
          </div>
        </v-form>
      </DashCard>
    </div>
  </LoadState>
</template>
