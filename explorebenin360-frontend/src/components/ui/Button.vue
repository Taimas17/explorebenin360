<template>
  <button :class="classes" :disabled="disabled || loading">
    <span v-if="loading" class="inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin mr-2 shrink-0"></span>
    <slot />
  </button>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps({
  variant: { type: String, default: 'primary' },
  size:    { type: String, default: 'md' },
  full:    { type: Boolean, default: false },
  disabled:{ type: Boolean, default: false },
  loading: { type: Boolean, default: false },
})

const classes = computed(() => {
  const base = 'btn-base focus-ring rounded-[var(--radius-md)] cursor-pointer'

  const sizes = {
    xs: 'h-7 px-2.5 text-xs',
    sm: 'h-9 px-3 text-sm',
    md: 'h-10 px-4 text-sm',
    lg: 'h-12 px-6 text-base',
  }[props.size] ?? 'h-10 px-4 text-sm'

  const variants = {
    primary:   'text-white bg-[color:var(--color-primary)] hover:bg-[color:var(--color-primary-hover)] shadow-[var(--shadow-primary)] active:scale-95',
    secondary: 'text-white bg-[color:var(--color-secondary)] hover:bg-[color:var(--color-secondary-hover)] shadow-[var(--shadow-secondary)] active:scale-95',
    accent:    'text-[color:var(--color-text)] bg-[color:var(--color-accent)] hover:bg-[color:var(--color-accent-hover)] active:scale-95',
    outline:   'border text-[color:var(--text)] hover:bg-black/5 dark:hover:bg-white/5 active:scale-95',
    ghost:     'text-[color:var(--text-muted)] hover:text-[color:var(--text)] hover:bg-black/5 dark:hover:bg-white/5 active:scale-95',
    danger:    'text-white bg-red-600 hover:bg-red-700 active:scale-95',
  }[props.variant] ?? ''

  // outline variant needs border variable
  const outlineBorder = props.variant === 'outline' ? 'border-[color:var(--border)]' : ''

  const width    = props.full ? 'w-full' : ''
  const disabled = (props.disabled || props.loading) ? 'opacity-60 cursor-not-allowed !scale-100' : ''

  return [base, sizes, variants, outlineBorder, width, disabled].filter(Boolean).join(' ')
})
</script>
