<template>
  <div class="flex flex-col items-center text-center py-16 px-6 animate-fade-up">
    <!-- SVG Illustration -->
    <div class="w-32 h-32 mb-6 opacity-90">
      <svg v-if="variant === 'search'" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="85" cy="85" r="55" stroke="var(--color-primary)" stroke-width="8" stroke-linecap="round"/>
        <circle cx="85" cy="85" r="38" fill="var(--color-primary-light)" opacity="0.6"/>
        <path d="M125 125L155 155" stroke="var(--color-primary)" stroke-width="8" stroke-linecap="round"/>
        <path d="M70 85 H100 M85 70 V100" stroke="var(--color-primary)" stroke-width="5" stroke-linecap="round" opacity="0.5"/>
      </svg>
      <svg v-else-if="variant === 'favorites'" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M100 155 C100 155 30 115 30 70 C30 48 48 35 65 35 C78 35 90 42 100 52 C110 42 122 35 135 35 C152 35 170 48 170 70 C170 115 100 155 100 155Z"
          fill="var(--color-primary-light)" stroke="var(--color-primary)" stroke-width="6" stroke-linejoin="round"/>
        <path d="M100 155 C100 155 30 115 30 70 C30 48 48 35 65 35 C78 35 90 42 100 52" stroke="var(--color-primary)" stroke-width="6" stroke-linecap="round" opacity="0.4"/>
        <line x1="60" y1="100" x2="140" y2="100" stroke="var(--color-primary)" stroke-width="4" stroke-linecap="round" opacity="0.3" stroke-dasharray="8 6"/>
      </svg>
      <svg v-else-if="variant === 'bookings'" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="30" y="45" width="140" height="120" rx="10" fill="var(--color-secondary-light)" stroke="var(--color-secondary)" stroke-width="6"/>
        <line x1="30" y1="80" x2="170" y2="80" stroke="var(--color-secondary)" stroke-width="5"/>
        <line x1="70" y1="30" x2="70" y2="65" stroke="var(--color-secondary)" stroke-width="6" stroke-linecap="round"/>
        <line x1="130" y1="30" x2="130" y2="65" stroke="var(--color-secondary)" stroke-width="6" stroke-linecap="round"/>
        <rect x="55" y="100" width="25" height="20" rx="4" fill="var(--color-secondary)" opacity="0.4"/>
        <rect x="90" y="100" width="25" height="20" rx="4" fill="var(--color-secondary)" opacity="0.6"/>
        <rect x="125" y="100" width="25" height="20" rx="4" fill="var(--color-secondary)" opacity="0.3"/>
        <rect x="55" y="130" width="25" height="20" rx="4" fill="var(--color-secondary)" opacity="0.5"/>
        <rect x="90" y="130" width="25" height="20" rx="4" fill="var(--color-secondary)" opacity="0.3"/>
      </svg>
      <svg v-else viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="100" cy="80" r="45" fill="var(--color-primary-light)" opacity="0.5"/>
        <circle cx="100" cy="80" r="45" stroke="var(--color-primary)" stroke-width="6" stroke-dasharray="12 8"/>
        <path d="M85 75 Q100 60 115 75" stroke="var(--color-primary)" stroke-width="5" stroke-linecap="round" fill="none"/>
        <circle cx="87" cy="80" r="4" fill="var(--color-primary)"/>
        <circle cx="113" cy="80" r="4" fill="var(--color-primary)"/>
        <path d="M88 95 Q100 88 112 95" stroke="var(--color-primary)" stroke-width="5" stroke-linecap="round" fill="none" opacity="0.5"/>
        <path d="M40 155 C40 155 55 130 100 130 C145 130 160 155 160 155" stroke="var(--color-primary)" stroke-width="6" stroke-linecap="round" fill="none" opacity="0.3"/>
      </svg>
    </div>

    <!-- Text -->
    <h3 class="text-lg font-semibold font-display mb-2" style="color: var(--text)">{{ title }}</h3>
    <p v-if="description" class="text-sm max-w-xs leading-relaxed" style="color: var(--text-muted)">{{ description }}</p>

    <!-- CTA slot -->
    <div v-if="$slots.default" class="mt-6">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(defineProps<{
  variant?: 'default' | 'search' | 'favorites' | 'bookings'
  title: string
  description?: string
  decorative?: boolean
}>(), { variant: 'default', decorative: false })
</script>
