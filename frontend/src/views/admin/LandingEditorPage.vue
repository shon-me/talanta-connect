<script setup>
import { computed, reactive, ref, watch } from 'vue'
import DashCard from '@/components/dashboard/DashCard.vue'
import LoadState from '@/components/dashboard/LoadState.vue'
import PageHeader from '@/components/dashboard/PageHeader.vue'
import { useAction } from '@/composables/useAction'
import { useAsyncData } from '@/composables/useAsyncData'
import { fetchLandingContent, saveLandingContent } from '@/services/adminService' // BACKEND: landing content (see service)
import { rules } from '@/utils/validators'

const { data, loading, error, reload } = useAsyncData(fetchLandingContent, null)
const { busy, run } = useAction()

const formRef = ref(null)
const form = reactive({ hero: [], cta: { id: null, title: '', lead: '' }, featuredBrandIds: [], featuredCreatorIds: [] })
const saved = ref('')

const fileValue = (value) => {
  const file = Array.isArray(value) ? value[0] : value
  return file ? [file.name, file.size, file.lastModified] : null
}
const snapshot = () => JSON.stringify({
  hero: form.hero.map((slide) => ({
    id: slide.id,
    title: slide.title,
    subtitle: slide.subtitle,
    sortOrder: slide.sortOrder,
    isActive: slide.isActive,
    removed: slide.removed,
    videoFile: fileValue(slide.videoFile),
    posterFile: fileValue(slide.posterFile),
  })),
  cta: form.cta,
  b: form.featuredBrandIds,
  c: form.featuredCreatorIds,
})
watch(data, (d) => {
  if (!d) return
  Object.assign(form, {
    hero: d.hero.map((slide) => ({ ...slide, removed: false })),
    cta: { ...d.cta },
    featuredBrandIds: [...d.featuredBrandIds],
    featuredCreatorIds: [...d.featuredCreatorIds],
  })
  saved.value = snapshot()
})
const changed = computed(() => !!data.value && snapshot() !== saved.value)

async function save() {
  const { valid } = await formRef.value.validate()
  if (!valid) return
  const { ok } = await run(
    () => saveLandingContent({
      hero: form.hero.filter((slide) => !slide.removed),
      removedHeroIds: form.hero.filter((slide) => slide.removed && slide.id).map((slide) => slide.id),
      cta: form.cta,
      featuredBrandIds: form.featuredBrandIds,
      featuredCreatorIds: form.featuredCreatorIds,
      featuredBrandEntries: data.value.featuredBrandEntries,
      featuredCreatorEntries: data.value.featuredCreatorEntries,
    }),
    'Landing page updated.',
  )
  if (ok) await reload()
}

function addSlide() {
  form.hero.push({
    id: null,
    title: '',
    subtitle: '',
    sortOrder: form.hero.length,
    isActive: true,
    videoPath: '',
    posterPath: '',
    videoUrl: '',
    posterUrl: '',
    videoFile: null,
    posterFile: null,
    removed: false,
  })
}

function removeSlide(slide) {
  if (slide.id) slide.removed = true
  else form.hero = form.hero.filter((item) => item !== slide)
}

function fileRules(slide, label, maxBytes, types) {
  return [(value) => {
    const file = Array.isArray(value) ? value[0] : value
    if (!file && slide.id) return true
    if (!file) return `${label} is required.`
    if (!types.includes(file.type)) return `Choose a supported ${label.toLowerCase()} file.`
    if (file.size > maxBytes) return `${label} must be no larger than ${maxBytes / 1024 / 1024} MB.`
    return true
  }]
}

const visibleHero = computed(() => form.hero.filter((slide) => !slide.removed))
</script>

<template>
  <PageHeader title="Landing page editor" lead="Change the words and the featured brands and creators visitors see on the landing page.">
    <v-btn variant="outlined" color="primary" rounded="lg" :disabled="!changed || busy" @click="reload">Discard changes</v-btn>
    <v-btn color="secondary" rounded="lg" size="large" :disabled="!changed" :loading="busy" @click="save">Publish changes</v-btn>
  </PageHeader>

  <LoadState :loading="loading" :error="error" @retry="reload">
    <v-form v-if="data" ref="formRef" class="dash-stack" validate-on="blur" @submit.prevent="save">
      <DashCard title="Hero slides" subtitle="Upload MP4, WebM, or MOV videos (up to 50 MB) and JPG/PNG posters (up to 2 MB), then enter the title and supporting text shown over each video.">
        <template #actions>
          <v-btn color="secondary" rounded="lg" prepend-icon="mdi-plus" @click="addSlide">Add slide</v-btn>
        </template>

        <div v-for="(slide, i) in visibleHero" :key="slide.id ?? `new-${i}`" class="dash-form dash-form--block">
          <div class="d-flex align-center justify-space-between">
            <p class="dash-form__label mb-0">Slide {{ i + 1 }}</p>
            <v-btn variant="text" color="error" prepend-icon="mdi-delete-outline" @click="removeSlide(slide)">Remove</v-btn>
          </div>
          <div v-if="slide.videoUrl || slide.posterUrl" class="dash-grid dash-grid--cards">
            <video v-if="slide.videoUrl" :src="slide.videoUrl" :poster="slide.posterUrl" controls muted playsinline class="landing-editor__video" />
            <img v-if="slide.posterUrl" :src="slide.posterUrl" alt="Current carousel poster" class="landing-editor__poster">
          </div>
          <v-file-input
            v-model="slide.videoFile"
            :label="slide.id ? 'Replace video (optional)' : 'Video (required)'"
            accept="video/mp4,video/webm,video/quicktime"
            :rules="fileRules(slide, 'Video', 50 * 1024 * 1024, ['video/mp4', 'video/webm', 'video/quicktime'])"
            prepend-icon="mdi-video-outline"
            variant="outlined"
            density="comfortable"
            rounded="lg"
            show-size
          />
          <v-file-input
            v-model="slide.posterFile"
            :label="slide.id ? 'Replace poster image (optional)' : 'Poster image (required)'"
            accept="image/jpeg,image/png"
            :rules="fileRules(slide, 'Poster image', 2 * 1024 * 1024, ['image/jpeg', 'image/png'])"
            prepend-icon="mdi-image-outline"
            variant="outlined"
            density="comfortable"
            rounded="lg"
            show-size
          />
          <v-text-field v-model="slide.title" label="Title" :rules="[rules.required('Title')]" variant="outlined" density="comfortable" rounded="lg" />
          <v-textarea v-model="slide.subtitle" label="Supporting text" rows="2" auto-grow :rules="[rules.required('Supporting text')]" variant="outlined" density="comfortable" rounded="lg" />
          <v-switch v-model="slide.isActive" label="Show slide" color="secondary" hide-details />
        </div>
        <p v-if="!visibleHero.length" class="dash-note">No slides yet. Add one to start building the hero carousel.</p>
      </DashCard>

      <DashCard title="Featured brands" subtitle="Shown in the carousel. The first one you pick comes first.">
        <v-autocomplete v-model="form.featuredBrandIds" :items="data.brands" item-title="name" item-value="id" label="Brands" multiple chips closable-chips variant="outlined" density="comfortable" rounded="lg" />
      </DashCard>

      <DashCard title="Featured creators" subtitle="Shown in the 2 by 2 grid. Four fit best.">
        <v-autocomplete v-model="form.featuredCreatorIds" :items="data.creators" item-title="name" item-value="id" label="Creators" multiple chips closable-chips variant="outlined" density="comfortable" rounded="lg" />
      </DashCard>

      <DashCard title="Call to action" subtitle="The closing section that asks people to join.">
        <div class="dash-form">
          <v-text-field v-model="form.cta.title" label="Heading" :rules="[rules.required('Heading')]" variant="outlined" density="comfortable" rounded="lg" />
          <v-textarea v-model="form.cta.lead" label="Text" rows="2" auto-grow :rules="[rules.required('Text')]" variant="outlined" density="comfortable" rounded="lg" />
        </div>
      </DashCard>
    </v-form>
  </LoadState>
</template>

<style scoped>
.landing-editor__video,
.landing-editor__poster {
  display: block;
  width: 100%;
  max-height: 16rem;
  border-radius: 0.75rem;
  object-fit: cover;
}
</style>
