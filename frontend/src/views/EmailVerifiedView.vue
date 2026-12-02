<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()

const status = computed(() => {
  const value = route.query.status
  return ['success', 'already', 'invalid'].includes(value) ? value : 'invalid'
})

const email = computed(() => (
  typeof route.query.email === 'string' ? route.query.email : ''
))

const result = computed(() => {
  if (status.value === 'success') {
    return {
      icon: 'mdi-check',
      title: 'Email verified!',
      message: 'Your email is confirmed and your Talanta Connect account is ready.',
      action: 'Continue to sign in',
      to: '/login',
      success: true,
    }
  }

  if (status.value === 'already') {
    return {
      icon: 'mdi-check',
      title: 'Email already verified',
      message: 'Your email address has already been confirmed. You can sign in to your account.',
      action: 'Continue to sign in',
      to: '/login',
      success: true,
    }
  }

  return {
    icon: 'mdi-email-alert-outline',
    title: "We couldn't verify your email",
    message: 'This verification link may be invalid or expired. Request a new link and try again.',
    action: 'Create an account',
    to: '/signup',
    success: false,
  }
})
</script>

<template>
  <section class="email-result" aria-labelledby="email-result-title">
    <div class="email-result__card" aria-live="polite">
      <div
        class="email-result__icon"
        :class="{ 'email-result__icon--success': result.success }"
        aria-hidden="true"
      >
        <v-icon :icon="result.icon" size="32" />
      </div>

      <p class="email-result__eyebrow">Talanta Connect account</p>
      <h1 id="email-result-title" class="email-result__title">{{ result.title }}</h1>
      <p v-if="email" class="email-result__address">{{ email }}</p>
      <p class="email-result__message">{{ result.message }}</p>

      <router-link class="email-result__action" :to="result.to">
        {{ result.action }}
      </router-link>

      <router-link v-if="!result.success" class="email-result__secondary" to="/">
        Back to home
      </router-link>
    </div>
  </section>
</template>
