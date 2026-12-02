<script setup>
import { reactive, ref } from 'vue'
import FeedCard from '@/components/feed/FeedCard.vue'
import { submitProposal } from '@/services/profileService'
import { useAction } from '@/composables/useAction'
import { useAuthStore } from '@/stores/auth'

// The creator's header: the same card as in the feed, always open.
const props = defineProps({
  creator: { type: Object, required: true },
})
const auth = useAuthStore()
const proposalOpen = ref(false)
const proposalForm = ref(null)
const { busy, run } = useAction()
const date = new Date()
date.setDate(date.getDate() + 14)
const today = new Date().toISOString().slice(0, 10)
const proposal = reactive({ description: '', amount: '', currency: 'KSH', dueDate: date.toISOString().slice(0, 10) })

async function sendProposal() {
  const { valid } = await proposalForm.value.validate()
  if (!valid) return
  const { ok } = await run(() => submitProposal({ creatorId: props.creator.id, ...proposal }), 'Proposal sent to the creator.')
  if (ok) {
    proposalOpen.value = false
    proposal.description = ''
    proposal.amount = ''
  }
}
</script>

<template>
  <FeedCard
    pinned
    heading="h1"
    kind="creator"
    :name="creator.name"
    :image="creator.image"
    :tone="creator.tone"
    :label="creator.craft"
    :subline="creator.location"
  >
    <template #details>
      <div class="feed-detail">
        <div>
          <p class="feed-detail__eyebrow">Creator</p>
          <!-- written by the creator in their dashboard -->
          <p class="feed-detail__text">{{ creator.bio }}</p>
        </div>

        <div v-if="creator.skills?.length">
          <h2 class="feed-detail__label">Skills</h2>
          <div class="feed-detail__tags">
            <v-chip v-for="skill in creator.skills" :key="skill" size="small" variant="tonal" color="primary">{{ skill }}</v-chip>
          </div>
        </div>
        <v-btn v-if="auth.role === 'brand'" color="secondary" rounded="lg" @click="proposalOpen = true">
          Send proposal
        </v-btn>
      </div>
    </template>
  </FeedCard>

  <v-dialog v-model="proposalOpen" max-width="560">
    <v-card rounded="xl">
      <v-card-title>Propose a collaboration with {{ creator.name }}</v-card-title>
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
