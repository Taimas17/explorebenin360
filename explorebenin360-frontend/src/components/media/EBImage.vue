<script setup lang="ts">
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import fallback from '@/assets/brand/images/placeholders/error-default.webp'
import { buildCloudinaryUrl, buildWidthSrcset, buildDprSrcset, buildCloudinaryLqip } from '@/utils/media'

defineOptions({ inheritAttrs: false })

interface Props {
  src: string
  alt: string
  provider?: 'cloudinary' | 's3' | 'local'
  width?: number
  height?: number
  maxWidth?: number
  sizes?: string
  aspectRatio?: string
  class?: string
  lqip?: boolean
  priority?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  provider: 'local',
  maxWidth: Number(import.meta.env.VITE_MEDIA_MAX_WIDTH || 1600),
  sizes: '(max-width: 768px) 100vw, 50vw',
  lqip: true,
  priority: false,
})

const isVisible = ref(props.priority)
const failed = ref(false)
const provider = computed(() => props.src?.startsWith('https://res.cloudinary.com/') ? 'cloudinary' : props.provider)
watch(() => props.src, () => { failed.value = false })
let io: IntersectionObserver | undefined
onBeforeUnmount(() => io?.disconnect())
const el = ref<HTMLElement | null>(null)

onMounted(() => {
  if (isVisible.value || typeof IntersectionObserver === 'undefined') { isVisible.value = true; return }
  io = new IntersectionObserver((entries) => {
    if (entries.some(e => e.isIntersecting)) {
      isVisible.value = true
      io?.disconnect()
    }
  }, { rootMargin: '200px' })
  if (el.value) io.observe(el.value)
})

const widthBasedSrcset = computed(() => {
  if (!isVisible.value) return undefined
  return buildWidthSrcset(props.src, provider.value)
})

const dprSrcset = computed(() => {
  if (!props.width) return undefined
  if (!isVisible.value) return undefined
  return buildDprSrcset(props.src, props.width, provider.value)
})

const baseSrc = computed(() => {
  if (!isVisible.value && props.lqip && provider.value === 'cloudinary') {
    return buildCloudinaryLqip(props.src)
  }
  if (provider.value === 'cloudinary') {
    return buildCloudinaryUrl(props.src, { width: Math.min(800, props.maxWidth || 800), quality: 'auto', format: 'auto' })
  }
  return props.src
})
</script>

<template>
  <figure :style="aspectRatio ? { aspectRatio } : undefined" ref="el">
    <img
      :src="failed ? fallback : baseSrc"
      :alt="alt"
      :width="width"
      :height="height"
      :srcset="failed ? undefined : dprSrcset || widthBasedSrcset"
      :sizes="sizes"
      :loading="priority ? 'eager' : 'lazy'"
      :fetchpriority="priority ? 'high' : undefined"
      decoding="async"
      @error="failed = true"
      v-bind="$attrs"
      :class="[$props.class, 'rounded-md bg-[#0b0f16] object-cover']"
    />
    <figcaption v-if="$slots.default" class="mt-2 text-sm text-gray-500 dark:text-gray-400">
      <slot />
    </figcaption>
  </figure>
</template>

<style scoped>
figure { display: block; }
</style>
