<template>
  <nav v-if="auth.isAuthenticated && route.meta.requiresAuth && !route.path.startsWith('/checkout')"
       :aria-label="locale === 'fr' ? 'Mon espace' : 'My account'"
       class="container-px mx-auto flex overflow-x-auto gap-2 py-3 border-b border-black/10 dark:border-white/10">
    <RouterLink v-for="[path, fr, en] in links" :key="path" :to="path"
      class="focus-ring shrink-0 px-3 py-2 rounded-md text-sm font-medium hover:underline"
      :class="{ 'bg-[var(--color-primary)] text-white': selected(path) }">
      {{ locale === 'fr' ? fr : en }}
    </RouterLink>
  </nav>
</template>
<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
const auth = useAuthStore()
const route = useRoute()
const { locale } = useI18n()
const selected = (path: string) => route.path === path ||
  (path.split('/').length > 2 && route.path.startsWith(path + '/'))
const links = computed(() => {
  const items = [['/profile', 'Profil', 'Profile']]
  if (auth.hasRole('admin')) items.push(
    ['/admin', 'Administration', 'Administration'],
    ['/admin/reservations', 'Réservations', 'Bookings'],
    ['/admin/users', 'Utilisateurs', 'Users'],
    ['/admin/providers', 'Prestataires', 'Providers'],
    ['/admin/moderation', 'Modération', 'Moderation'],
    ['/admin/payouts', 'Versements', 'Payouts'],
    ['/admin/places', 'Destinations', 'Destinations'],
    ['/admin/accommodations', 'Hébergements', 'Stays'],
    ['/admin/articles', 'Articles', 'Articles'],
    ['/admin/events', 'Événements', 'Events'],
    ['/admin/guides', 'Guides', 'Guides'])
  if (auth.hasRole('provider')) items.push(
    ['/provider', 'Espace pro', 'Provider'],
    ['/provider/reservations', 'Réservations clients', 'Customer bookings'],
    ['/provider/calendar', 'Calendrier', 'Calendar'],
    ['/provider/offers', 'Offres', 'Offers'],
    ['/provider/earnings', 'Revenus', 'Earnings'],
    ['/provider/payment-methods', 'Paiement', 'Payment'])
  if (auth.hasRole('traveler')) items.push(
    ['/dashboard/reservations', 'Mes réservations', 'My bookings'],
    ['/dashboard/favorites', 'Favoris', 'Favorites'])
  if (auth.hasRole('traveler') || auth.hasRole('provider'))
    items.push(['/dashboard/messages', 'Messages', 'Messages'])
  return items
})
</script>
