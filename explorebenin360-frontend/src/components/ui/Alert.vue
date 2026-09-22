<template>
  <div :class="classes" :data-testid="`alert-${type}`">
    <!-- Icon -->
    <div class="flex-shrink-0">
      <component :is="iconComponent" class="h-5 w-5" data-testid="alert-icon" />
    </div>
    
    <!-- Message -->
    <div class="ml-3 flex-1">
      <slot />
    </div>
    
    <!-- Dismiss button -->
    <button
      v-if="dismissible"
      @click="handleDismiss"
      class="ml-3 flex-shrink-0 rounded-md p-1 hover:bg-black/5 dark:hover:bg-white/5"
      data-testid="alert-dismiss"
    >
      <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
      </svg>
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import {
  ExclamationTriangleIcon,
  CheckCircleIcon,
  ExclamationCircleIcon,
  InformationCircleIcon,
  XMarkIcon
} from '@heroicons/vue/24/outline'

const props = defineProps({
  type: {
    type: String,
    default: 'info',
    validator: (value) => ['error', 'success', 'warning', 'info'].includes(value)
  },
  dismissible: {
    type: Boolean,
    default: false
  },
  class: {
    type: String,
    default: ''
  }
})

const emit = defineEmits(['dismiss'])

const handleDismiss = () => {
  emit('dismiss')
}

const typeClasses = {
  error: {
    container: 'bg-red-500/10 border border-red-500 text-red-600 dark:text-red-400',
    icon: 'text-red-600 dark:text-red-400'
  },
  success: {
    container: 'bg-green-500/10 border border-green-500 text-green-600 dark:text-green-400',
    icon: 'text-green-600 dark:text-green-400'
  },
  warning: {
    container: 'bg-amber-500/10 border border-amber-500 text-amber-600 dark:text-amber-400',
    icon: 'text-amber-600 dark:text-amber-400'
  },
  info: {
    container: 'bg-blue-500/10 border border-blue-500 text-blue-600 dark:text-blue-400',
    icon: 'text-blue-600 dark:text-blue-400'
  }
}

const iconComponents = {
  error: ExclamationTriangleIcon,
  success: CheckCircleIcon,
  warning: ExclamationCircleIcon,
  info: InformationCircleIcon
}

const classes = computed(() => {
  const typeClass = typeClasses[props.type]?.container || typeClasses.info.container
  return ['rounded-md p-3 text-sm flex items-start', typeClass, props.class]
})

const iconComponent = computed(() => {
  return iconComponents[props.type] || InformationCircleIcon
})
</script>