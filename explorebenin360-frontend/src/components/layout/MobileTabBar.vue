<template>
  <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 backdrop-blur-lg"
       style="background-color: var(--bg); border-top: 1px solid var(--border);">
    <ul class="grid grid-cols-5 h-16">
      <li v-for="item in items" :key="item.to">
        <RouterLink
          :to="item.to"
          class="flex flex-col items-center justify-center gap-0.5 h-full px-1 transition-all no-underline relative"
          :aria-label="t(item.label)"
          custom
          v-slot="{ isActive, navigate }"
        >
          <button @click="navigate" class="flex flex-col items-center justify-center gap-0.5 h-full w-full relative">
            <!-- Top indicator -->
            <span
              class="absolute top-0 left-1/2 -translate-x-1/2 w-6 h-0.5 rounded-full transition-all"
              :style="isActive ? 'background: var(--color-primary); opacity: 1;' : 'opacity: 0;'">
            </span>
            <!-- Icon -->
            <span
              class="w-9 h-8 rounded-[var(--radius-lg)] flex items-center justify-center transition-all"
              :style="isActive
                ? 'background: var(--color-primary-light); color: var(--color-primary);'
                : 'color: var(--text-muted);'">
              <Icon :name="item.icon" class="w-5 h-5" />
            </span>
            <!-- Label -->
            <span
              class="text-[10px] font-medium leading-none transition-all"
              :style="isActive ? 'color: var(--color-primary); font-weight: 600;' : 'color: var(--text-muted);'">
              {{ t(item.label) }}
            </span>
          </button>
        </RouterLink>
      </li>
    </ul>
  </nav>
  <div class="h-16 md:hidden"></div>
</template>

<script setup>
import { RouterLink } from 'vue-router'
import Icon from '@/components/ui/Icon.vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()

const items = [
  { to: '/', icon: 'Home', label: 'nav.home' },
  { to: '/explorer', icon: 'Map', label: 'nav.explorer' },
  { to: '/guides', icon: 'BookOpen', label: 'nav.guides' },
  { to: '/hebergements', icon: 'Building', label: 'nav.hebergements' },
  { to: '/profile', icon: 'User', label: 'nav.profile' }
]
</script>
