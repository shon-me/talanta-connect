<script setup>
import { computed, ref, watch } from 'vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import { fetchLegalDocument, parseDocument } from '@/services/legalDocumentService'

const props = defineProps({
  slug: { type: String, required: true },
})

const document = ref(null)
const loading = ref(false)
const error = ref(null)
const blocks = computed(() => parseDocument(document.value?.content))

async function loadDocument(slug) {
  loading.value = true
  error.value = null
  document.value = null
  try {
    document.value = await fetchLegalDocument(slug)
  } catch (requestError) {
    error.value = requestError
  } finally {
    loading.value = false
  }
}

watch(() => props.slug, loadDocument, { immediate: true })
</script>

<template>
  <main class="legal-page">
    <LoadState :loading="loading" :error="error" @retry="loadDocument(props.slug)">
      <article v-if="document" class="legal-page__article">
        <PageHeader :title="document.title" />
        <p class="legal-page__updated">
          Last updated {{ new Date(document.updatedAt).toLocaleDateString() }}
        </p>

        <template v-for="(block, index) in blocks" :key="index">
          <component
            :is="`h${block.level}`"
            v-if="block.type === 'heading'"
            class="legal-page__heading"
          >
            {{ block.text }}
          </component>
          <p v-else-if="block.type === 'paragraph'" class="legal-page__paragraph">
            <template v-for="(segment, segmentIndex) in block.segments" :key="segmentIndex">
              <strong v-if="segment.bold">{{ segment.text }}</strong>
              <a v-else-if="segment.href" :href="segment.href">{{ segment.text }}</a>
              <template v-else>{{ segment.text }}</template>
            </template>
          </p>
          <ul v-else-if="block.type === 'list'" class="legal-page__list">
            <li v-for="(item, itemIndex) in block.items" :key="itemIndex">
              <template v-for="(segment, segmentIndex) in item" :key="segmentIndex">
                <strong v-if="segment.bold">{{ segment.text }}</strong>
                <a v-else-if="segment.href" :href="segment.href">{{ segment.text }}</a>
                <template v-else>{{ segment.text }}</template>
              </template>
            </li>
          </ul>
        </template>
      </article>
    </LoadState>
  </main>
</template>

<style scoped>
.legal-page {
  width: min(100% - 2rem, 920px);
  min-height: 55svh;
  margin: clamp(2.5rem, 7svh, 5rem) auto;
}

.legal-page__updated {
  margin: -1rem 0 2rem;
  color: rgba(10, 47, 56, 0.68);
  font-size: 0.9rem;
}

.legal-page__heading {
  margin: 2rem 0 0.75rem;
  color: var(--tc-ink);
  font-family: var(--font-display);
  font-size: clamp(1.05rem, 2vw, 1.35rem);
  line-height: 1.45;
}

.legal-page__paragraph,
.legal-page__list {
  color: rgba(10, 47, 56, 0.86);
  font-size: 1.025rem;
  line-height: 1.8;
}

.legal-page__list {
  padding-left: 1.5rem;
}

.legal-page__list li + li {
  margin-top: 0.35rem;
}
</style>
