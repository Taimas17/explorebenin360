<template>
  <div v-if="show" :class="containerClass">
    <div class="flex flex-col items-center justify-center">
      <!-- Spinner -->
      <svg 
        class="animate-spin text-[color:var(--color-secondary)]" 
        :class="spinnerSize"
        xmlns="http://www.w3.org/2000/svg" 
        fill="none" 
        viewBox="0 0 24 24"
      >
        <circle 
          class="opacity-25" 
          cx="12" 
          cy="12" 
          r="10" 
          stroke="currentColor" 
          stroke-width="4"
        />
        <path 
          class="opacity-75" 
          fill="currentColor" 
          d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
        />
      </svg>
      
      <!-- Optional Message -->
      <p 
        v-if="message" 
        class="mt-2 text-sm text-gray-600 dark:text-gray-400 text-center"
      >
        {{ message }}
      </p>
      
      <!-- Optional Skeleton for content preview -->
      <div v-if="showSkeleton" class="mt-4 w-full max-w-md">
        <div class="animate-pulse">
          <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-3/4 mb-2"></div>
          <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-1/2 mb-2"></div>
          <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-5/6"></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps({
  show: { 
    type: Boolean, 
    default: true 
  },
  message: { 
    type: String, 
    default: null 
  },
  size: { 
    type: String, 
    default: 'medium',
    validator: (value) => ['small', 'medium', 'large'].includes(value)
  },
  overlay: { 
    type: Boolean, 
    default: false 
  },
  showSkeleton: {
    type: Boolean,
    default: false
  }
})

const containerClass = computed(() => {
  const classes = ['flex items-center justify-center']
  
  // Size classes
  switch (props.size) {
    case 'small':
      classes.push('p-2')
      break
    case 'large':
      classes.push('p-12')
      break
    default: // medium
      classes.push('p-8')
  }
  
  // Overlay classes
  if (props.overlay) {
    classes.push('fixed inset-0 bg-white/80 dark:bg-black/80 z-50')
  }
  
  return classes
})

// Dynamic spinner size based on props
const spinnerSize = computed(() => {
  switch (props.size) {
    case 'small':
      return 'h-4 w-4'
    case 'large':
      return 'h-12 w-12'
    default: // medium
      return 'h-6 w-6'
  }
})
</script>