<script setup>
import { computed } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import EmptyState from '@/components/dashboard/EmptyState.vue'
import StatusChip from '@/components/dashboard/StatusChip.vue'
import { formatDate, formatMoney } from '@/utils/format'

const props = defineProps({
  pending: { type: Array, required: true },
  role: { type: String, required: true },
  busy: { type: Boolean, default: false },
})

const emit = defineEmits(['withdraw-now'])
const list = computed(() => props.pending)
</script>

<template>
  <DashCard
    title="Pending payments"
    :subtitle="role === 'brand' ? 'Approved work payments waiting for processing.' : 'Staged requests can be submitted; pending withdrawals are being processed.'"
  >
    <ul v-if="list.length" class="dash-list">
      <li v-for="p in list" :key="p.id" class="dash-list__item dash-list__item--wrap">
        <div class="dash-list__main">
          <p class="dash-list__title">{{ p.description }}</p>
          <p class="dash-list__meta">{{ p.counterparty }} · started {{ formatDate(p.since) }}</p>
        </div>
        <StatusChip :status="p.status" />
        <span class="dash-list__amount">{{ formatMoney(p.amount) }}</span>
        <v-btn
          v-if="role === 'creator' && p.type === 'withdraw' && p.status === 'staged'"
          color="secondary"
          rounded="lg"
          size="small"
          :disabled="busy"
          :loading="busy"
          @click="emit('withdraw-now', p.id)"
        >Withdraw now</v-btn>
      </li>
    </ul>
    <EmptyState v-else icon="mdi-check-circle-outline" title="Nothing pending" text="Pending transactions will appear here." />
  </DashCard>
</template>
