<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import DashCard from '@/components/dashboard/DashCard.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import { useAction } from '@/composables/useAction'
import { fetchOwnProfile, saveOwnProfile } from '@/services/profileService'
import { useAuthStore } from '@/stores/auth'
import { rules } from '@/utils/validators'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const data = ref(null)
const loading = ref(true)
const error = ref(null)
const saveError = ref('')
const form = ref(null)
const imageFile = ref(null)
const imagePreview = ref('')
const profile = reactive({ id: null, role: '', name: '', email: '', phoneNumber: '', address: '', bio: '', categories: [], categoryIds: [] })
const { busy, run } = useAction()

async function load() {
  loading.value = true
  error.value = null
  try {
    const current = await fetchOwnProfile()
    Object.assign(profile, current)
    imagePreview.value = current.image
    data.value = current
  } catch (err) {
    error.value = err
  } finally {
    loading.value = false
  }
}

onMounted(load)

function chooseImage(files) {
  const file = Array.isArray(files) ? files[0] : files
  imageFile.value = file ?? null
  if (file) imagePreview.value = URL.createObjectURL(file)
}

async function save() {
  const { valid } = await form.value.validate()
  if (!valid) return
  if (imageFile.value && (!['image/jpeg', 'image/png'].includes(imageFile.value.type) || imageFile.value.size > 2 * 1024 * 1024)) {
    saveError.value = 'Choose a JPG or PNG image under 2 MB.'
    return
  }
  saveError.value = ''
  error.value = null
  const { ok, value } = await run(() => saveOwnProfile(profile, imageFile.value), 'Profile saved.')
  if (!ok) return
  Object.assign(profile, value)
  data.value = value
  imageFile.value = null
  imagePreview.value = value.image
  auth.setUser({
    ...auth.user,
    name: value.name,
    fullName: value.name,
    email: value.email,
    profileBio: value.bio,
    profileComplete: value.profileComplete,
  })
  if (value.profileComplete && typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')) {
    await router.replace(route.query.redirect)
  }
}
</script>

<template>
  <PageHeader title="Profile" lead="Complete your account and keep your public profile up to date." />

  <LoadState :loading="loading" :error="error" @retry="load">
    <DashCard v-if="data" title="Your profile" subtitle="Your name, profile photo and bio are shown to other members.">
      <v-form ref="form" class="dash-form" validate-on="blur" @submit.prevent="save">
        <v-alert v-if="saveError" type="error" variant="tonal" class="mb-4">{{ saveError }}</v-alert>
        <div class="dash-form__grid">
          <div class="dash-form__full d-flex align-center ga-4 mb-2">
            <v-avatar size="88" color="primary">
              <v-img v-if="imagePreview" :src="imagePreview" alt="Profile photo preview" cover />
              <v-icon v-else icon="mdi-account-outline" size="42" />
            </v-avatar>
            <v-file-input
              label="Profile photo (JPG or PNG, up to 2 MB)"
              accept="image/jpeg,image/png"
              prepend-icon="mdi-camera-outline"
              variant="outlined"
              density="comfortable"
              rounded="lg"
              show-size
              @update:model-value="chooseImage"
            />
          </div>
          <v-text-field v-model="profile.name" label="Full name" :rules="[rules.required('Full name')]" variant="outlined" density="comfortable" rounded="lg" />
          <v-text-field v-model="profile.email" label="Email" type="email" :rules="[rules.required('Email'), rules.email]" variant="outlined" density="comfortable" rounded="lg" />
          <v-text-field v-model="profile.phoneNumber" label="Phone number" :rules="[rules.required('Phone number'), (value) => String(value ?? '').length <= 10 || 'Use at most 10 characters']" variant="outlined" density="comfortable" rounded="lg" />
          <v-text-field v-model="profile.address" label="Address" :rules="[rules.required('Address')]" variant="outlined" density="comfortable" rounded="lg" />
          <v-textarea v-model="profile.bio" label="About you" rows="4" auto-grow class="dash-form__full" :rules="[rules.required('About you')]" variant="outlined" density="comfortable" rounded="lg" />
          <v-autocomplete
            v-model="profile.categoryIds"
            :items="profile.categories"
            item-title="name"
            item-value="id"
            :label="profile.role === 'brand' ? 'Brand categories' : 'Creator categories'"
            multiple
            chips
            closable-chips
            :rules="[(value) => (value?.length ?? 0) > 0 || 'Choose at least one category.']"
            variant="outlined"
            density="comfortable"
            rounded="lg"
            class="dash-form__full"
          />
        </div>
        <div class="dash-form__actions">
          <v-btn type="submit" color="secondary" size="large" rounded="lg" :loading="busy">Save profile</v-btn>
        </div>
      </v-form>
    </DashCard>
  </LoadState>
</template>
