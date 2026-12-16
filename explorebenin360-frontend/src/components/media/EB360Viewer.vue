<script setup lang="ts">
import { ref, onBeforeUnmount } from 'vue'
import { useI18n } from 'vue-i18n'

const props = defineProps<{ src: string; alt: string; autoRotate?: boolean }>()
const { locale } = useI18n()
const container = ref<HTMLDivElement | null>(null)
const state = ref<'ready' | 'loading' | 'active' | 'error'>('ready')
let viewer: any
let disposed = false

async function start() {
  if (state.value === 'loading') return
  state.value = 'loading'
  try {
    await Promise.all([import('pannellum/build/pannellum.js'), import('pannellum/build/pannellum.css')])
    if (disposed || !container.value) return
    viewer = (window as any).pannellum.viewer(container.value, {
      type: 'equirectangular',
      panorama: props.src,
      autoLoad: true,
      autoRotate: props.autoRotate && !matchMedia('(prefers-reduced-motion: reduce)').matches ? 2 : 0,
      showControls: true,
      compass: false,
      escapeHTML: true,
    })
    viewer.on('load', () => { state.value = 'active' })
    viewer.on('error', () => { state.value = 'error' })
  } catch {
    state.value = 'error'
  }
}

onBeforeUnmount(() => {
  disposed = true
  viewer?.destroy()
})
</script>

<template>
  <div class="relative h-72 md:h-96 rounded-xl overflow-hidden bg-black" role="region" :aria-label="alt">
    <div ref="container" class="h-full w-full"></div>
    <div v-if="state === 'ready' || state === 'error'" class="absolute inset-0 grid place-items-center">
      <img :src="src" :alt="alt" loading="lazy" class="absolute inset-0 w-full h-full object-cover opacity-70" />
      <button v-if="state === 'ready'" type="button" @click="start" class="relative focus-ring rounded-full px-5 py-3 bg-white text-black font-semibold">
        {{ locale === 'fr' ? 'Explorer à 360°' : 'Explore in 360°' }}
      </button>
      <a v-else :href="src" target="_blank" rel="noopener" class="relative rounded-full px-5 py-3 bg-white text-black">
        {{ locale === 'fr' ? 'Ouvrir la photo panoramique' : 'Open panoramic photo' }}
      </a>
    </div>
  </div>
</template>
