<script setup>
import { reactive } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import EmptyState from '@/components/dashboard/EmptyState.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import { useAction } from '@/composables/useAction'
import { useAsyncData } from '@/composables/useAsyncData'
import { createCategory, fetchCategories, updateCategory } from '@/services/adminService'
import { rules } from '@/utils/validators'

const groups = [
  { key: 'brand', label: 'Brand categories', categoryLabel: 'Brand category', endpoint: 'brand' },
  { key: 'creator', label: 'Creator categories', categoryLabel: 'Creator category', endpoint: 'creator' },
]
const forms = reactive({
  brand: { name: '', editingId: null },
  creator: { name: '', editingId: null },
})
const formRefs = {}
const { data, loading, error, reload } = useAsyncData(fetchCategories, { brands: [], creators: [] })
const { busy, run } = useAction()

function categoriesFor(group) {
  return data.value[group.key === 'brand' ? 'brands' : 'creators']
}

function edit(group, category) {
  Object.assign(forms[group.key], { name: category.name, editingId: category.id })
}

function cancel(group) {
  Object.assign(forms[group.key], { name: '', editingId: null })
}

async function save(group) {
  const { valid } = await formRefs[group.key].validate()
  if (!valid) return

  const form = forms[group.key]
  const editing = form.editingId !== null
  const { ok } = await run(
    () => editing
      ? updateCategory(group.endpoint, form.editingId, { name: form.name.trim() })
      : createCategory(group.endpoint, { name: form.name.trim() }),
    editing ? 'Category updated.' : 'Category added.',
  )

  if (ok) {
    cancel(group)
    await reload()
  }
}
</script>

<template>
  <PageHeader
    title="Categories"
    lead="Add and update the categories brands and creators use to describe their profiles."
  />

  <LoadState :loading="loading" :error="error" @retry="reload">
    <div class="dash-stack">
      <DashCard
        v-for="group in groups"
        :key="group.key"
        :title="group.label"
        subtitle="Changes are available immediately wherever categories are used."
      >
        <v-form
          :ref="(element) => { formRefs[group.key] = element }"
          class="dash-form"
          validate-on="blur"
          @submit.prevent="save(group)"
        >
          <div class="dash-form__grid">
            <v-text-field
              v-model="forms[group.key].name"
              :label="group.categoryLabel"
              :rules="[rules.required('Category name')]"
              maxlength="100"
              variant="outlined"
              density="comfortable"
              rounded="lg"
            />
            <div class="dash-form__actions">
              <v-btn
                v-if="forms[group.key].editingId !== null"
                variant="text"
                :disabled="busy"
                @click="cancel(group)"
              >
                Cancel
              </v-btn>
              <v-btn type="submit" color="secondary" :loading="busy">
                {{ forms[group.key].editingId !== null ? 'Save changes' : 'Add category' }}
              </v-btn>
            </div>
          </div>
        </v-form>

        <div v-if="categoriesFor(group).length" class="categories-list">
          <div
            v-for="category in categoriesFor(group)"
            :key="category.id"
            class="categories-list__item"
          >
            <span class="categories-list__name">{{ category.name }}</span>
            <v-btn
              variant="outlined"
              color="primary"
              size="small"
              rounded="lg"
              prepend-icon="mdi-pencil-outline"
              :disabled="busy"
              @click="edit(group, category)"
            >
              Edit
            </v-btn>
          </div>
        </div>
        <EmptyState
          v-else
          icon="mdi-shape-outline"
          title="No categories yet"
          description="Add a category above to make it available to users."
        />
      </DashCard>
    </div>
  </LoadState>
</template>

<style scoped>
.categories-list {
  display: grid;
  gap: 0.5rem;
  margin-top: 1.25rem;
}

.categories-list__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.75rem 0;
  border-top: 1px solid rgba(10, 47, 56, 0.08);
}

.categories-list__name {
  min-width: 0;
  overflow-wrap: anywhere;
  font-weight: 600;
}
</style>
