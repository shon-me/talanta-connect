<script setup>
import { computed, ref, watch } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import { useAction } from '@/composables/useAction'
import { useAsyncData } from '@/composables/useAsyncData'
import { useAuthStore } from '@/stores/auth'
import {
  downloadLegalDocument,
  fetchLegalDocument,
  fetchLegalDocuments,
  updateLegalDocument,
} from '@/services/legalDocumentService'

const auth = useAuthStore()
const canEdit = computed(() => auth.role === 'administrator')
const { data: documents, loading, error, reload } = useAsyncData(fetchLegalDocuments, [])
const selectedSlug = ref('')
const currentDocument = ref(null)
const title = ref('')
const content = ref('')
const documentLoading = ref(false)
const documentError = ref(null)
const { busy, run } = useAction()
const selectedDocumentLabel = computed(
  () => documents.value.find((item) => item.slug === selectedSlug.value)?.title ?? '',
)

watch(documents, (items) => {
  if (!selectedSlug.value && items.length) selectedSlug.value = items[0].slug
})

watch(selectedSlug, loadSelectedDocument)

async function loadSelectedDocument(slug) {
  if (!slug) return
  documentLoading.value = true
  documentError.value = null
  currentDocument.value = null
  try {
    currentDocument.value = await fetchLegalDocument(slug)
    title.value = currentDocument.value.title
    content.value = currentDocument.value.content
  } catch (requestError) {
    documentError.value = requestError
  } finally {
    documentLoading.value = false
  }
}

async function saveDocument() {
  const { ok } = await run(
    () => updateLegalDocument(selectedSlug.value, { title: title.value.trim(), content: content.value }),
    'Document updated.',
  )
  if (ok) await loadSelectedDocument(selectedSlug.value)
}

async function downloadDocument() {
  await run(() => downloadLegalDocument(selectedSlug.value), 'Document downloaded.')
}
</script>

<template>
  <PageHeader
    title="Legal documents"
    lead="Review and download the current public policies. Administrators can edit documents; staff access is read-only."
  />

  <LoadState :loading="loading" :error="error" @retry="reload">
    <DashCard title="Published documents">
      <div v-if="documents.length" class="legal-admin">
        <v-select
          v-model="selectedSlug"
          :items="documents"
          item-title="title"
          item-value="slug"
          label="Select a document"
          variant="outlined"
          density="comfortable"
          rounded="lg"
          max-width="420"
        />

        <v-alert v-if="documentError" type="error" variant="tonal" class="mb-4">
          {{ documentError.message }}
        </v-alert>
        <v-progress-linear v-if="documentLoading" indeterminate color="secondary" class="mb-4" />

        <template v-if="currentDocument">
          <p class="legal-admin__updated">
            Last updated {{ new Date(currentDocument.updatedAt).toLocaleString() }}
          </p>
          <v-text-field
            v-if="canEdit"
            v-model="title"
            label="Document title"
            maxlength="255"
            variant="outlined"
            density="comfortable"
            rounded="lg"
          />
          <v-textarea
            v-if="canEdit"
            v-model="content"
            label="Document content (Markdown)"
            rows="18"
            auto-grow
            variant="outlined"
            density="comfortable"
            rounded="lg"
            class="legal-admin__editor"
          />
          <div class="legal-admin__actions">
            <v-btn
              color="primary"
              variant="outlined"
              prepend-icon="mdi-download-outline"
              :loading="busy"
              @click="downloadDocument"
            >
              Download .md
            </v-btn>
            <v-btn
              v-if="canEdit"
              color="secondary"
              prepend-icon="mdi-content-save-outline"
              :loading="busy"
              :disabled="!title.trim() || !content.trim()"
              @click="saveDocument"
            >
              Save changes
            </v-btn>
          </div>
          <p v-if="!canEdit" class="legal-admin__readonly">
            Staff access is read-only. Download the current version for your records.
          </p>
        </template>
      </div>
      <p v-else>No legal documents are available yet.</p>
    </DashCard>
  </LoadState>
</template>

<style scoped>
.legal-admin__updated,
.legal-admin__readonly {
  margin: 0 0 1rem;
  color: rgba(10, 47, 56, 0.68);
}

.legal-admin__editor {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
}

.legal-admin__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
}
</style>
