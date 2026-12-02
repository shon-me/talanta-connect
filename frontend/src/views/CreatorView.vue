<script setup>
import BackButton from '@/components/ui/BackButton.vue'
import { useProfile } from '@/composables/useProfile'
import { fetchCreatorProfile } from '@/services/profileService' // BACKEND: creator profile (see service)
import CreatorProfileCard from './profile/CreatorProfileCard.vue'

const { profile, loading, error, reload } = useProfile(fetchCreatorProfile)
</script>

<template>
  <section class="profile">
    <div class="profile__inner">
      <BackButton class="profile__back" fallback="/home" />

      <div v-if="loading" class="feed-card feed-card--skeleton profile__head-skeleton" aria-hidden="true" />

      <div v-else-if="error" class="profile__status" role="alert">
        <h1 class="profile__status-title">
          {{ error.status === 404 ? "We couldn't find that creator" : "Couldn't load this creator" }}
        </h1>
        <p class="profile__status-text">
          {{ error.status === 404 ? 'They may have removed their profile, or the link is wrong.' : 'Check your connection and try again.' }}
        </p>
        <v-btn v-if="error.status !== 404" color="secondary" rounded="lg" @click="reload">Try again</v-btn>
        <v-btn to="/home" variant="text" color="primary">Back to the feed</v-btn>
      </div>

      <template v-else-if="profile">
        <div class="profile__head">
          <CreatorProfileCard :creator="profile" />
        </div>

      </template>
    </div>
  </section>
</template>
