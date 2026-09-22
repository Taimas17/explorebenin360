<template>
  <article class="group relative overflow-hidden rounded-[var(--radius-lg)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[var(--shadow-lg)]"
           style="background-color: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-md);">
    <!-- Media slot — image/video area -->
    <div class="relative overflow-hidden">
      <slot name="media">
        <div class="aspect-[4/3]" style="background-color: var(--surface-muted);"></div>
      </slot>
    </div>

    <!-- Content area -->
    <div class="p-4">
      <!-- Title -->
      <h3 class="text-base font-semibold leading-snug mb-1 font-display line-clamp-2" style="color: var(--text);">
        <slot name="title" />
      </h3>

      <!-- Subtitle (location etc.) -->
      <p v-if="$slots.subtitle" class="text-xs mb-1.5 flex items-center gap-1" style="color: var(--text-muted);">
        <slot name="subtitle" />
      </p>

      <!-- Price badge -->
      <div v-if="$slots.price" class="mb-2">
        <span class="text-sm font-semibold" style="color: var(--color-primary);">
          <slot name="price" />
        </span>
      </div>

      <!-- Default slot — description/excerpt -->
      <p v-if="$slots.default" class="text-sm line-clamp-2" style="color: var(--text-muted);">
        <slot />
      </p>

      <!-- Actions -->
      <div v-if="$slots.actions" class="mt-3 pt-3" style="border-top: 1px solid var(--border);">
        <slot name="actions" />
      </div>
    </div>
  </article>
</template>

<script setup>
</script>
