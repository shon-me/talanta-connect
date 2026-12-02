<script setup>
import { reactive, ref } from 'vue'
import FeedCard from '@/components/feed/FeedCard.vue'
import { submitProposal } from '@/services/profileService'
import { useAction } from '@/composables/useAction'
import { useAuthStore } from '@/stores/auth'
import { formatMoney } from '@/utils/format'

const props = defineProps({
  item: { type: Object, required: true },
  expanded: { type: Boolean, default: false },
  locked: { type: Boolean, default: false }, // true for visitors who are not signed in
  dataFlipId: { type: String, default: '' },
})

const emit = defineEmits(['toggle', 'open'])
const auth = useAuthStore()
const proposalOpen = ref(false)
const proposalForm = ref(null)
const { busy, run } = useAction()
const date = new Date()
date.setDate(date.getDate() + 14)
const today = new Date().toISOString().slice(0, 10)
const proposal = reactive({
  description: '',
  amount: '',
  currency: 'KSH',
  dueDate: date.toISOString().slice(0, 10),
})

async function sendProposal() {
  const { valid } = await proposalForm.value.validate()
  if (!valid) return
  const { ok } = await run(() => submitProposal({
    brandId: props.item.brandId,
    campaignId: props.item.task.id,
    ...proposal,
  }), 'Proposal sent to the brand.')
  if (ok) {
    proposalOpen.value = false
    proposal.description = ''
    proposal.amount = ''
  }
}
</script>

<template>
  <FeedCard :data-flip-id="dataFlipId || undefined" :name="item.name" :image="item.image" :tone="item.tone" kind="brand" :label="item.category" :subline="item.tagline" :expanded="expanded" @toggle="emit('toggle')">
    <template #details>
      <div class="feed-detail">
        <div>
          <p class="feed-detail__eyebrow">Brand</p>
          <h3 class="feed-detail__title">{{ item.name }}</h3>
        </div>

        <p class="feed-detail__text">{{ item.about }}</p>

        <section v-if="item.task">
          <h4 class="feed-detail__label">Current task</h4>
          <p class="feed-detail__strong">{{ item.task.title }}</p>
          <p class="feed-detail__text">{{ item.task.description }}</p>
          <p v-if="item.task.budget != null" class="feed-detail__strong">Campaign budget: {{ formatMoney(item.task.budget) }}</p>
        </section>

        <div v-if="item.lookingFor?.length">
          <h4 class="feed-detail__label">Looking for</h4>
          <div class="feed-detail__tags">
            <v-chip v-for="tag in item.lookingFor" :key="tag" size="small" variant="tonal" color="primary">{{ tag
              }}</v-chip>
          </div>
        </div>

        <div class="feed-detail__actions">
          <v-btn
            v-if="item.task && auth.role === 'creator'"
            color="secondary"
            size="large"
            rounded="lg"
            @click="proposalOpen = true"
          >
            Send proposal
          </v-btn>
          <v-btn color="secondary" size="large" rounded="lg" :to="locked ? undefined : `/brand/${item.slug}`"
            :prepend-icon="locked ? 'mdi-lock-outline' : undefined" @click="locked && emit('open', item)">
            {{ locked ? 'Sign up to view brand page' : 'View brand page' }}
          </v-btn>
          <v-btn variant="text" @click="emit('toggle')">Close</v-btn>
        </div>
      </div>
    </template>
  </FeedCard>

  <v-dialog v-model="proposalOpen" max-width="560">
    <v-card rounded="xl">
      <v-card-title>Propose for {{ item.task?.title }}</v-card-title>
      <v-card-text>
        <v-form ref="proposalForm" class="dash-form" validate-on="blur" @submit.prevent="sendProposal">
          <v-textarea v-model="proposal.description" label="Proposal" rows="4" auto-grow :rules="[(value) => !!value?.trim() || 'Write a short proposal']" variant="outlined" rounded="lg" />
          <v-text-field v-model="proposal.amount" label="Proposed amount (KSH)" type="number" min="1" step="1" :rules="[(value) => Number.isInteger(Number(value)) && Number(value) > 0 || 'Enter a whole amount above zero']" variant="outlined" rounded="lg" />
          <v-text-field v-model="proposal.dueDate" label="Delivery date" type="date" :min="today" :rules="[(value) => !!value || 'Choose a delivery date']" variant="outlined" rounded="lg" />
        </v-form>
      </v-card-text>
      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" @click="proposalOpen = false">Cancel</v-btn>
        <v-btn color="secondary" :loading="busy" @click="sendProposal">Send proposal</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
