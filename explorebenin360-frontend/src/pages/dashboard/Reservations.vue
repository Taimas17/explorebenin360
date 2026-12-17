<template>
  <div class="container-px mx-auto py-8">
    <Alert v-if="$route.query.guard==='access_denied'" type="error" class="mb-4">{{ t('guards.access_denied') }}</Alert>
    <BrandBanner :src="banner" alt="" :title="t('dashboard.my_reservations')" class="mb-6" />

    <div class="flex flex-wrap gap-2 items-center justify-between mb-4">
	    <Alert v-if="$route.query.reason==='login_required'" type="info" class="mr-2">{{ t('guards.login_required') }}</Alert>
      <div class="flex gap-2 text-sm">
        <button @click="filter='upcoming'" :class="tabClass('upcoming')" class="px-3 py-1 rounded-md focus-ring">{{ t('dashboard.upcoming') }}</button>
        <button @click="filter='past'" :class="tabClass('past')" class="px-3 py-1 rounded-md focus-ring">{{ t('dashboard.past') }}</button>
        <button @click="filter='all'" :class="tabClass('all')" class="px-3 py-1 rounded-md focus-ring">{{ t('dashboard.all') }}</button>
      </div>
      <div class="flex gap-2">
        <RouterLink to="/dashboard/favorites" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('dashboard.favorites') }}</RouterLink>
        <RouterLink to="/dashboard/messages" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('dashboard.messages') }}</RouterLink>
      </div>
    </div>

    <div v-if="error" role="alert" class="py-4">
      {{ error }} <button class="underline" @click="load()">Réessayer</button>
    </div>
    <div v-else-if="loading" class="text-sm text-[color:var(--color-text-muted)]">{{ t('common.loading') }}</div>
    <div v-else>
      <EmptyState v-if="items.length === 0" variant="bookings" :title="t('dashboard.no_reservations')">
        <RouterLink to="/offerings" class="btn-base focus-ring h-9 px-3 rounded-md text-white" :style="{ backgroundColor: 'var(--color-primary)' }">{{ t('hero.cta') }}</RouterLink>
      </EmptyState>
      <div v-else class="space-y-3">
        <div v-for="b in items" :key="b.id" class="border border-black/10 dark:border-white/10 rounded-md p-4 flex flex-wrap gap-3 items-center justify-between">
          <div>
            <div class="font-medium">{{ b.offering.title }}</div>
            <div class="text-xs text-[color:var(--color-text-muted)]">{{ b.start_date }}<template v-if="b.end_date"> - {{ b.end_date }}</template> • {{ b.guests }} {{ t('checkout.guests') }}</div>
            <div class="text-xs flex items-center gap-2">{{ t('dashboard.status') }}: <StatusBadge :status="b.status" /></div>
          </div>
          <div class="flex items-center gap-2">
            <a v-if="b.receipt_url" :href="b.receipt_url" target="_blank" rel="noopener" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('dashboard.view_receipt') }}</a>
            <RouterLink :to="{ name: 'reservation-detail', params: { id: b.id } }" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('common.details') }}</RouterLink>
          </div>
        </div>
      </div>
    </div>
    <BookingPages v-if="!loading" :page="page" :last="last" @go="go" />
  </div>
</template>
<script setup lang="ts">
import { ref, watch } from 'vue'
import BookingPages from '@/components/ui/BookingPages.vue'
import { useBookingPage } from '@/composables/useBookingPage'
import { useI18n } from 'vue-i18n'
import BrandBanner from '@/components/ui/BrandBanner.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import Alert from '@/components/ui/Alert.vue'
import travelerHeader from '@/assets/brand/images/dashboard/traveler/header.webp'

const { t } = useI18n()
const banner = travelerHeader
const filter = ref<'all'|'upcoming'|'past'>('all')

const { items, loading, page, last, error, go, load } = useBookingPage('/bookings', () => ({ period: filter.value }))
watch(filter, () => load())

function tabClass(key: string) {
  return filter.value === key ? 'bg-[color:var(--color-secondary)]/20 text-[color:var(--color-secondary)]' : 'border border-black/10 dark:border-white/10'
}

</script>
