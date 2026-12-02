<script setup>
import FeedCard from '@/components/feed/FeedCard.vue'

const props = defineProps({
  task: { type: Object, required: true },
  expanded: { type: Boolean, default: false },
})

const emit = defineEmits(['toggle'])
</script>

<template>
  <FeedCard
    :name="task.title"
    :image="task.image"
    :tone="task.tone"
    kind="task"
    :label="task.budget == null ? 'Campaign' : `Budget ${task.budget}`"
    :subline="task.description"
    :expanded="expanded"
    @toggle="emit('toggle')"
  >
    <template #details>
      <div class="feed-detail">
        <div>
          <p class="feed-detail__eyebrow">Task</p>
          <h3 class="feed-detail__title">{{ task.title }}</h3>
        </div>

        <p class="feed-detail__text">{{ task.description }}</p>

        <div class="feed-detail__actions">
          <v-btn variant="text" @click="emit('toggle')">Close</v-btn>
        </div>
      </div>
    </template>
  </FeedCard>
</template>
