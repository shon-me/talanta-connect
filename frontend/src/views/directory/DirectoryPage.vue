<script setup>
import { computed, ref, watch } from 'vue'
import FeedGrid from '@/components/feed/FeedGrid.vue'
import { useAsyncData } from '@/composables/useAsyncData'
import { useFeed } from '@/composables/useFeed'
import { fetchDirectory, fetchDirectoryCategories } from '@/services/directoryService'
import BrandCard from '@/views/home/BrandCard.vue'
import CreatorCard from '@/views/home/CreatorCard.vue'

const props = defineProps({ kind: { type: String, required: true } })
const query = ref('')
const categoryIds = ref([])
const { data: categories, loading: categoriesLoading, error: categoriesError, reload: reloadCategories } =
  useAsyncData(() => fetchDirectoryCategories(props.kind), [])
const copy = computed(() => props.kind === 'brand'
  ? { title: 'Brands', lead: 'Discover brands on Talanta Connect.' }
  : { title: 'Creators', lead: 'Discover creators on Talanta Connect.' })
const { items, loading, error, done, loadMore, reload } = useFeed((args) =>
  fetchDirectory(props.kind, { ...args, search: query.value, categoryIds: categoryIds.value }),
)
const visible = computed(() => {
  const value = query.value.trim().toLowerCase()
  if (!value) return items.value
  return items.value.filter((item) =>
    [item.name, item.slug, item.category, item.bio, ...(item.skills ?? [])]
      .some((field) => String(field ?? '').toLowerCase().includes(value)),
  )
})
watch([query, () => categoryIds.value.join(',')], reload)
</script>

<template>
  <section class="feed" aria-labelledby="directory-title">
    <div class="feed__inner">
      <header class="feed__head">
        <div>
          <h1 id="directory-title" class="section-title">{{ copy.title }}</h1>
          <p class="section-lead">{{ copy.lead }}</p>
        </div>
        <v-text-field
          v-model="query"
          class="feed__search"
          :label="`Search ${kind}s`"
          prepend-inner-icon="mdi-magnify"
          variant="outlined"
          density="comfortable"
          rounded="lg"
          hide-details
          clearable
        />
        <v-autocomplete
          v-model="categoryIds"
          class="feed__category-filter"
          :items="categories"
          item-title="name"
          item-value="id"
          label="Filter by category"
          variant="outlined"
          density="comfortable"
          rounded="lg"
          multiple
          chips
          closable-chips
          clearable
          :loading="categoriesLoading"
          :error-messages="categoriesError ? 'Could not load categories.' : undefined"
          hide-details="auto"
        >
          <template #append-item>
            <v-btn v-if="categoriesError" variant="text" color="primary" @click="reloadCategories">Retry loading categories</v-btn>
          </template>
        </v-autocomplete>
      </header>

      <FeedGrid :busy="loading" :reset-on="`${query}:${categoryIds.join(',')}`" v-slot="{ expandedKey, toggle }">
        <component
          :is="kind === 'brand' ? BrandCard : CreatorCard"
          v-for="item in visible"
          :key="`${kind}-${item.id}`"
          :data-flip-id="`${kind}-${item.id}`"
          :item="item"
          :expanded="expandedKey === `${kind}-${item.id}`"
          @toggle="toggle(`${kind}-${item.id}`)"
        />
      </FeedGrid>
      <div v-if="loading && !items.length" class="feed__grid" aria-hidden="true">
        <div v-for="n in 4" :key="n" class="feed-card feed-card--skeleton" />
      </div>

      <p v-if="error" class="feed__status" role="alert">
        Couldn't load {{ kind }}s.
        <v-btn variant="text" size="small" color="primary" @click="reload">Try again</v-btn>
      </p>
      <p v-else-if="!loading && !visible.length" class="feed__status">No {{ kind }}s found.</p>
      <div v-if="!done" class="feed__more">
        <v-progress-circular v-if="loading" indeterminate color="primary" size="28" />
        <v-btn v-else variant="outlined" color="primary" rounded="lg" @click="loadMore">Load more</v-btn>
      </div>
      <p v-else-if="items.length" class="feed__status">You're all caught up.</p>
    </div>
  </section>
</template>
