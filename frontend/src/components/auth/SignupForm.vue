<script setup>
import { useSignupForm } from '@/composables/useSignupForm'

// Reusable: used in the homepage hero now, and can be dropped into a /signup page later.
defineProps({
  dark: { type: Boolean, default: false }, // use on dark or glass backgrounds
})

const emit = defineEmits(['success'])

const {
  form,
  formRef,
  loading,
  error,
  success,
  showPassword,
  submittedEmail,
  resendCooldown,
  resendCountdown,
  resendLoading,
  resendError,
  resendSuccess,
  fieldRules,
  submit,
  resend,
} = useSignupForm({
  onSuccess: (user) => emit('success', user),
})
</script>

<template>
  <v-form ref="formRef" class="auth-form" :class="{ 'auth-form--dark': dark }" validate-on="blur"
    @submit.prevent="submit">
    <v-text-field v-model="form.name" label="Full name" autocomplete="name" prepend-inner-icon="mdi-account-outline"
      :rules="fieldRules.name" variant="solo" flat rounded="lg" density="comfortable" :disabled="Boolean(success)" />

    <v-text-field v-model="form.email" label="Email" type="email" autocomplete="email"
      prepend-inner-icon="mdi-email-outline" :rules="fieldRules.email" variant="solo" flat rounded="lg"
      density="comfortable" :disabled="Boolean(success)" />

    <v-text-field v-model="form.password" label="Password" autocomplete="new-password"
      prepend-inner-icon="mdi-lock-outline" :type="showPassword ? 'text' : 'password'"
      :append-inner-icon="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'" :rules="fieldRules.password"
      variant="solo" flat rounded="lg" density="comfortable" :disabled="Boolean(success)"
      @click:append-inner="showPassword = !showPassword" />

    <v-text-field v-if="form.password" v-model="form.password_confirmation" label="Confirm Password"
      prepend-inner-icon="mdi-lock-outline" :type="showPassword ? 'text' : 'password'"
      :append-inner-icon="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'" :rules="fieldRules.password_confirmation"
      variant="solo" flat rounded="lg" density="comfortable" :disabled="Boolean(success)"
      @click:append-inner="showPassword = !showPassword" />

    <div class="auth-form__role">
      <span id="auth-role-label" class="auth-form__role-label">I want to join as</span>
      <v-btn-toggle v-model="form.role_id" class="auth-form__role-toggle" aria-labelledby="auth-role-label" mandatory
        divided variant="outlined" density="comfortable" rounded="lg" :disabled="Boolean(success)">
        <v-btn :value="1" class="flex-grow-1" prepend-icon="mdi-palette-outline">Creator</v-btn>
        <v-btn :value="2" class="flex-grow-1" prepend-icon="mdi-storefront-outline">Brand</v-btn>
      </v-btn-toggle>
    </div>

    <div v-if="success" class="auth-form__verification">
      <v-alert type="success" variant="tonal" density="compact">
        {{ success }}
        <strong class="auth-form__verification-email">{{ submittedEmail }}</strong>
        <span class="auth-form__verification-help">If it doesn't arrive, you can request another email when the timer ends.</span>
      </v-alert>

      <v-btn
        class="auth-form__resend"
        color="secondary"
        variant="outlined"
        rounded="lg"
        block
        :disabled="resendCooldown > 0 || resendLoading"
        :loading="resendLoading"
        @click="resend"
      >
        {{ resendCooldown > 0 ? `Resend email in ${resendCountdown}` : 'Resend verification email' }}
      </v-btn>

      <v-alert v-if="resendError" class="auth-form__error" type="error" variant="flat" density="compact">
        {{ resendError }}
      </v-alert>
      <v-alert v-if="resendSuccess" class="auth-form__resend-success" type="success" variant="tonal" density="compact">
        {{ resendSuccess }}
      </v-alert>
    </div>

    <v-alert v-if="error" class="auth-form__error" type="error" variant="flat" density="compact">
      {{ error }}
    </v-alert>

    <v-btn type="submit" color="secondary" size="large" rounded="lg" block :loading="loading" :disabled="Boolean(success)">
      Create account
    </v-btn>

    <p class="auth-form__footer">
      Already have an account?
      <router-link to="/login">Log in</router-link>
    </p>
  </v-form>
</template>
