<script setup>
import { onMounted, onUnmounted, ref } from 'vue'

const CONSENT_KEY = 'talanta-cookie-choice-v1'
const visible = ref(false)
const settingsOpen = ref(false)
const analyticsAllowed = ref(false)

function saveChoice(choice) {
  localStorage.setItem(CONSENT_KEY, choice)
  visible.value = false
  settingsOpen.value = false
}

function openSettings() {
  analyticsAllowed.value = localStorage.getItem(CONSENT_KEY) === 'all'
  settingsOpen.value = true
}

function handleSettingsRequest() {
  openSettings()
}

onMounted(() => {
  visible.value = !['all', 'essential'].includes(localStorage.getItem(CONSENT_KEY))
  window.addEventListener('talanta:cookie-settings', handleSettingsRequest)
})

onUnmounted(() => {
  window.removeEventListener('talanta:cookie-settings', handleSettingsRequest)
})
</script>

<template>
  <v-sheet v-if="visible" class="cookie-banner" rounded="xl" elevation="12" role="region" aria-label="Cookie notice">
    <div class="cookie-banner__copy">
      <h2>Cookie and storage choices</h2>
      <p>
        We use essential browser storage to keep you signed in and remember this choice.
        Optional analytics cookies are not currently enabled.
        <router-link to="/cookies">Read our cookie policy</router-link>.
      </p>
    </div>
    <div class="cookie-banner__actions">
      <v-btn variant="text" @click="saveChoice('essential')">Essential only</v-btn>
      <v-btn variant="outlined" @click="openSettings">Manage</v-btn>
      <v-btn color="secondary" @click="saveChoice('all')">Allow optional cookies</v-btn>
    </div>
  </v-sheet>

  <v-dialog v-model="settingsOpen" max-width="520">
    <v-card rounded="xl">
      <v-card-title>Cookie preferences</v-card-title>
      <v-card-text>
        <p class="mb-4">
          Essential browser storage is required for sign-in and cannot be disabled here.
          Optional analytics cookies are not currently used by Talanta Connect.
        </p>
        <v-switch
          v-model="analyticsAllowed"
          label="Allow optional analytics cookies if introduced"
          color="secondary"
          hide-details
        />
      </v-card-text>
      <v-card-actions class="px-6 pb-5">
        <v-spacer />
        <v-btn variant="text" @click="settingsOpen = false">Cancel</v-btn>
        <v-btn color="secondary" @click="saveChoice(analyticsAllowed ? 'all' : 'essential')">
          Save preferences
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<style scoped>
.cookie-banner {
  position: fixed;
  z-index: 2100;
  right: max(1rem, env(safe-area-inset-right));
  bottom: max(1rem, env(safe-area-inset-bottom));
  left: max(1rem, env(safe-area-inset-left));
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem;
  max-width: 1120px;
  margin-inline: auto;
  padding: 1.25rem;
  color: var(--tc-ink);
  background: #fff;
  border: 1px solid rgba(10, 47, 56, 0.12);
}

.cookie-banner__copy h2 {
  margin: 0 0 0.35rem;
  font-size: 1rem;
}

.cookie-banner__copy p {
  margin: 0;
  line-height: 1.5;
}

.cookie-banner__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 0.35rem;
}

@media (max-width: 760px) {
  .cookie-banner {
    align-items: stretch;
    flex-direction: column;
  }

  .cookie-banner__actions {
    justify-content: flex-start;
  }
}
</style>
