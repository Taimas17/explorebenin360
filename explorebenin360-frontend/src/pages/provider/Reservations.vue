<template>
  <div class="container-px mx-auto py-8">
    <Alert v-if="$route.query.guard==='access_denied'" type="error" class="mb-4">{{ t('guards.access_denied') }}</Alert>
    <BrandBanner :src="banner" alt="" :title="t('provider.reservations')" class="mb-6" />

    <div class="grid md:grid-cols-4 gap-3 mb-6" v-if="!loading && !error">
      <div class="rounded-md border border-black/10 dark:border-white/10 p-4">
        <div class="text-xs text-[color:var(--color-text-muted)]">{{ t('provider.summary.total_bookings') }}</div>
        <div class="text-xl font-semibold">{{ total }}</div>
      </div>
      <div class="rounded-md border border-black/10 dark:border-white/10 p-4">
        <div class="text-xs text-[color:var(--color-text-muted)]">{{ t('provider.summary.confirmed_bookings') }}</div>
        <div class="text-xl font-semibold">{{ confirmed }}</div>
      </div>
      <div class="rounded-md border border-black/10 dark:border-white/10 p-4">
        <div class="text-xs text-[color:var(--color-text-muted)]">{{ t('provider.summary.gross_amount') }}</div>
        <div v-if="!amounts.length">0</div>
        <div v-for="row in amounts" :key="row.currency" class="text-xl font-semibold">{{ row.currency }} {{ formatNumber(row.gross) }}</div>
      </div>
      <div class="rounded-md border border-black/10 dark:border-white/10 p-4">
        <div class="text-xs text-[color:var(--color-text-muted)]">{{ t('provider.summary.net_earnings') }}</div>
        <div v-if="!amounts.length">0</div>
        <div v-for="row in amounts" :key="row.currency">
          <div class="text-xl font-semibold">{{ row.currency }} {{ formatNumber(row.gross - row.commission) }}</div>
          <div class="text-xs">{{ t('provider.summary.commission_total') }} · {{ row.currency }} {{ formatNumber(row.commission) }}</div>
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 mb-4">
      <Alert v-if="$route.query.reason==='login_required'" type="info" class="mr-2">{{ t('guards.login_required') }}</Alert>
      <label class="text-xs text-[color:var(--color-text-muted)]">{{ t('filters.status') }}</label>
      <select v-model="status" class="text-sm rounded-md border border-black/10 dark:border-white/10 bg-transparent px-2 py-1 focus-ring">
        <option value="">{{ t('filters.all') }}</option>
        <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
      </select>
      <label class="text-xs text-[color:var(--color-text-muted)] ml-3">{{ t('filters.date_from') }}</label>
      <input type="date" v-model="from" class="text-sm rounded-md border border-black/10 dark:border-white/10 bg-transparent px-2 py-1 focus-ring" />
      <label class="text-xs text-[color:var(--color-text-muted)] ml-3">{{ t('filters.date_to') }}</label>
      <input type="date" v-model="to" class="text-sm rounded-md border border-black/10 dark:border-white/10 bg-transparent px-2 py-1 focus-ring" />
      <button @click="load()" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('filters.apply') }}</button>
    </div>

    <div v-if="error" role="alert" class="py-4">
      {{ error }} <button class="underline" @click="load()">Réessayer</button>
    </div>
    <div v-else-if="loading" class="text-sm text-[color:var(--color-text-muted)]">{{ t('common.loading') }}</div>
    <div v-else>
      <EmptyState v-if="items.length === 0" variant="bookings" :title="t('provider.no_reservations')" />
      <div v-else class="space-y-3">
        <div v-for="b in items" :key="b.id" class="border border-black/10 dark:border-white/10 rounded-md p-4">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="font-medium">{{ b.offering.title }}</div>
              <div class="text-xs text-[color:var(--color-text-muted)]">#{{ b.id }} • {{ b.start_date }}<template v-if="b.end_date"> - {{ b.end_date }}</template> • {{ b.guests }} {{ t('checkout.guests') }}</div>
              <div class="text-xs mb-1 flex items-center gap-2">{{ t('dashboard.status') }}: <StatusBadge :status="b.status" /></div>
              <div class="text-xs">{{ t('dashboard.amount') }}: {{ b.currency }} {{ b.amount }}</div>
            </div>
            <div class="flex flex-wrap gap-2">
              <button v-if="b.status==='pending'" @click="accept(b.id)" class="btn-base focus-ring h-8 px-3 rounded-md text-white" :style="{ backgroundColor: 'var(--color-primary)' }">{{ t('provider.accept') }}</button>
              <button v-if="b.status==='pending'" @click="refuse(b.id)" class="btn-base focus-ring h-8 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('provider.refuse') }}</button>
              <button v-if="b.status==='authorized'" @click="cancel(b.id)" class="btn-base focus-ring h-8 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('provider.cancel') }}</button>
            </div>
          </div>
        </div>
      </div>
    </div>
    <BookingPages v-if="!loading && !error" :page="page" :last="last" @go="go" />
  </div>
</template>
<script setup>
import { ref, computed } from 'vue'
import BookingPages from '@/components/ui/BookingPages.vue'
import { useBookingPage } from '@/composables/useBookingPage'
import { useI18n } from 'vue-i18n'
import { providerUpdateBookingStatus } from '@/lib/services/bookings'
import BrandBanner from '@/components/ui/BrandBanner.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import Alert from '@/components/ui/Alert.vue'
import providerHeader from '@/assets/brand/images/dashboard/provider/header.webp'

const { t } = useI18n()
const banner = providerHeader
const statuses = ['pending','authorized','confirmed','cancelled','refunded']
const status = ref('')
const from = ref('')
const to = ref('')

const formatNumber = (n) => new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n)

const { items, loading, page, last, error, load, go, total, amounts } = useBookingPage('/provider/bookings', () => ({
  status: status.value, from: from.value, to: to.value,
}))
const confirmed = computed(() => amounts.value.reduce((sum, row) => sum + Number(row.confirmed), 0))

async function update(id, next) {
  try {
    await providerUpdateBookingStatus(id, next)
  } catch (err) {
    alert(err.response?.data?.message || 'Mise à jour impossible')
  } finally {
    await go(page.value)
  }
}
const accept = id => update(id, 'authorized')
const refuse = id => update(id, 'cancelled')
const cancel = refuse
</script>
