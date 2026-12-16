<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/lib/api'
import EB360Viewer from './EB360Viewer.vue'

const props = defineProps<{ placeId?: number }>()
const { locale } = useI18n()
const panorama = ref<{ url: string; slug: string; title: string; alt: string }>()
const loading = ref(true)
const failed = ref(false)
onMounted(async () => {
  try {
    const { data } = await api.get('/panorama', { params: { place_id: props.placeId } })
    if (data.data?.url) panorama.value = data.data
  } catch { failed.value = true }
  finally { loading.value = false }
})
</script>

<template>
  <section v-if="!placeId || panorama" class="space-y-3">
    <h2 class="section-title">Panorama 360°</h2>
    <template v-if="panorama">
      <EB360Viewer :src="panorama.url" :alt="panorama.alt" />
      <RouterLink v-if="!placeId" class="inline-block underline focus-ring" :to="'/destinations/' + panorama.slug">{{ panorama.title }}</RouterLink>
    </template>
    <p v-else-if="!loading" class="text-sm">
      {{ failed ? (locale === 'fr' ? 'Panorama indisponible.' : 'Panorama unavailable.')
        : (locale === 'fr' ? 'Aucun panorama publié pour le moment.' : 'No panoramas published yet.') }}
      <RouterLink to="/destinations" class="underline focus-ring">{{ locale === 'fr' ? 'Voir les destinations' : 'Browse destinations' }}</RouterLink>
    </p>
  </section>
</template>
