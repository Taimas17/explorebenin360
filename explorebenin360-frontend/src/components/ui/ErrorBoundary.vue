<template>
  <div v-if="error" class="error-boundary">
    <Alert type="error" class="mb-4" @dismiss="retry">
      <h3 class="font-semibold mb-2">Something went wrong</h3>
      <p class="text-sm">{{ error.message }}</p>
      
      <!-- Show more details in development -->
      <details v-if="isDevelopment && error.details" class="mt-3">
        <summary class="cursor-pointer text-xs font-mono">Error Details</summary>
        <pre class="mt-2 text-xs overflow-auto bg-red-50 dark:bg-red-900/20 p-2 rounded">{{ error.details }}</pre>
      </details>
      
      <button 
        @click="retry" 
        class="mt-3 px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition-colors"
      >
        Try Again
      </button>
    </Alert>
  </div>
  <slot v-else />
</template>

<script setup>
import { ref, computed, onErrorCaptured } from 'vue'
import Alert from './Alert.vue'

const error = ref(null)
const retry = ref(0)

const isDevelopment = computed(() => import.meta.env.DEV)

onErrorCaptured((err) => {
  error.value = {
    message: err.message || 'An unexpected error occurred',
    details: {
      stack: err.stack,
      name: err.name
    }
  }
  return false // Prevent error from propagating
})

const handleRetry = () => {
  error.value = null
  retry.value++
}

defineExpose({
  retry: handleRetry
})
</script>

<style scoped>
.error-boundary {
  border: 1px dashed #ef4444;
  border-radius: 0.5rem;
  padding: 1rem;
  background-color: #fef2f2;
}

.dark .error-boundary {
  background-color: #450a0a;
  border-color: #dc2626;
}

details {
  border: 1px solid #e5e7eb;
  border-radius: 0.375rem;
  padding: 0.5rem;
}

.dark details {
  border-color: #374151;
}

pre {
  max-height: 200px;
  white-space: pre-wrap;
  word-break: break-word;
}
</style>