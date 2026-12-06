import { ref } from 'vue'

/**
 * @param {(args: { page: number, limit: number }) => Promise<{ items: any[], total: number }>} fetcher
 */
export function usePagination(fetcher, { limit = 20 } = {}) {
  const items       = ref([])
  const currentPage = ref(1)
  const total       = ref(0)
  const loading     = ref(false)
  const error       = ref(null)

  async function load(page = currentPage.value) {
    if (loading.value) return
    loading.value = true
    error.value = null
    try {
      const { items: rows, total: count } = await fetcher({ page, limit })
      items.value       = rows
      total.value       = count
      currentPage.value = page
    } catch (e) {
      error.value = e instanceof Error ? e : new Error(e?.message ?? 'Failed to load')
    } finally {
      loading.value = false
    }
  }

  function reset() { return load(1) }

  return { items, currentPage, total, loading, error, load, reset }
}