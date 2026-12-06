<script setup>
import { computed } from 'vue'

const props = defineProps({
  currentPage: { type: Number, required: true },
  total:       { type: Number, required: true },
  limit:       { type: Number, default: 20 },
  loading:     { type: Boolean, default: false },
})

const emit = defineEmits(['update:currentPage'])

const totalPages = computed(() => Math.max(1, Math.ceil(props.total / props.limit)))
const hasPrev    = computed(() => props.currentPage > 1)
const hasNext    = computed(() => props.currentPage < totalPages.value)
const visible    = computed(() => props.total > props.limit) // hide when only 1 page

function go(page) {
  if (props.loading) return
  if (page < 1 || page > totalPages.value || page === props.currentPage) return
  emit('update:currentPage', page)
}
</script>

<template>
  <nav v-if="visible" class="dash-pagination" aria-label="Pagination">
    <button :disabled="!hasPrev || loading" @click="go(currentPage - 1)">
      Previous
    </button>

    <span class="page-info">
      Page {{ currentPage }} of {{ totalPages }}
    </span>

    <button :disabled="!hasNext || loading" @click="go(currentPage + 1)">
      Next
    </button>
  </nav>
</template>