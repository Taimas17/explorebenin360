<template>
  <div class="space-y-2">
    <img v-if="previewUrl" :src="previewUrl" alt="Aperçu" class="w-48 h-32 object-cover rounded-md border" />
    <input type="file" :disabled="busy" :aria-label="placeId ? 'Panorama 360°' : 'Image'"
      accept="image/jpeg,image/png,image/webp,image/avif" @change="onFile" />
    <p v-if="error" role="alert" class="text-red-600">{{ error }}</p>
    <p v-else role="status">{{ busy ? 'Envoi en cours…' : previewUrl ? 'Envoi terminé' : '' }}</p>
  </div>
</template>
<script setup lang="ts">
import { ref } from 'vue'
import api from '@/lib/api'

const props = defineProps<{ placeId?: number; alt?: string }>()
const emit = defineEmits<{ (e: 'uploaded', url: string): void }>()
const previewUrl = ref('')
const busy = ref(false)
const error = ref('')

async function onFile(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file || busy.value) return
  busy.value = true
  error.value = ''
  const fd = new FormData()
  fd.append('file', file)
  if (props.placeId) {
    fd.append('type', 'panorama')
    fd.append('model_id', String(props.placeId))
    if (props.alt) fd.append('alt', props.alt)
  }
  try {
    const { data } = await api.post('/media', fd)
    const uploaded = Array.isArray(data) ? data[0] : data
    if (!uploaded?.url) throw new Error()
    previewUrl.value = uploaded.url
    emit('uploaded', uploaded.url)
  } catch (err: any) {
    error.value = err.response?.data?.errors?.file?.[0] || 'Envoi impossible. Vérifiez la taille et le format du fichier.'
  } finally {
    input.value = ''
    busy.value = false
  }
}
</script>
