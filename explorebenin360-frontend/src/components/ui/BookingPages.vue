<template>
  <nav v-if="last > 1" aria-label="Pages de réservations" class="flex justify-center items-center gap-4 pt-6">
    <button class="btn-base focus-ring px-3 py-2 border rounded-md disabled:opacity-40" :disabled="page <= 1" @click="emit('go', page - 1)">
      {{ t('common.previous') }}
    </button>
    <span aria-live="polite">{{ page }} / {{ last }}</span>
    <button class="btn-base focus-ring px-3 py-2 border rounded-md disabled:opacity-40" :disabled="page >= last" @click="emit('go', page + 1)">
      {{ t('common.next') }}
    </button>
  </nav>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'
defineProps<{ page: number; last: number }>()
const emit = defineEmits<{ go: [page: number] }>()
const { t } = useI18n()
</script>
