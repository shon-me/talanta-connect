import { computed, ref, watch } from 'vue'

export function useStableDashboardPanel(element, sources) {
  const minHeight = ref(0)

  watch(sources, () => {
    if (typeof window === 'undefined' || !element.value) return

    const panel = element.value
    const bounds = panel.getBoundingClientRect()
    const heightToKeepCurrentView = window.innerHeight - bounds.top + 32
    minHeight.value = Math.max(minHeight.value, heightToKeepCurrentView)
  }, { flush: 'sync' })

  return computed(() => (minHeight.value ? { minHeight: `${minHeight.value}px` } : undefined))
}
