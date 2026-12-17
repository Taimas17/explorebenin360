<template>
  <div class="container-px mx-auto py-8">
    <Alert v-if="$route.query.guard==='access_denied'" type="error" class="mb-4">{{ t('guards.access_denied') }}</Alert>
    <BrandBanner :src="banner" alt="" :title="t('admin.reservations')" class="mb-6" />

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
      <input v-model="q" @keyup.enter="load()" :placeholder="t('filters.search_placeholder')" class="text-sm rounded-md border border-black/10 dark:border-white/10 bg-transparent px-2 py-1 focus-ring flex-1" />
      <button @click="load()" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('filters.apply') }}</button>
    </div>

    <div v-if="error" role="alert" class="py-4">
      {{ error }} <button class="underline" @click="load()">Réessayer</button>
    </div>
    <div v-else-if="loading" class="text-sm text-[color:var(--color-text-muted)]">{{ t('common.loading') }}</div>
    <div v-else>
      <EmptyState v-if="items.length === 0" variant="bookings" :title="t('admin.no_reservations')" />
      <div v-else class="space-y-3">
        <div v-for="b in items" :data-booking-id="b.id" :key="b.id" class="border border-black/10 dark:border-white/10 rounded-md p-4">
          <div class="flex justify-between items-center">
            <div>
              <div class="font-medium">#{{ b.id }} • {{ b.offering.title }}</div>
              <div class="text-xs text-[color:var(--color-text-muted)]">{{ b.user?.name }} • {{ b.start_date }}<template v-if="b.end_date"> - {{ b.end_date }}</template></div>
              <div class="text-xs flex items-center gap-2">{{ t('dashboard.status') }}: <StatusBadge :status="b.status" /></div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <span v-if="b.payment_status === 'refund_pending'">Remboursement en cours</span>
              <span v-else-if="b.payment_status === 'refund_review'">Remboursement à vérifier dans Paystack</span>
              <button v-else-if="['success', 'late_payment'].includes(b.payment_status)"
                      class="btn-base focus-ring border px-3 py-2" :disabled="saving[b.id]"
                      @click="updateStatus(b, 'refunded')">
                {{ b.payment_status === 'late_payment' ? 'Rembourser le paiement tardif' : 'Rembourser' }}
              </button>
              <template v-else-if="['pending', 'authorized'].includes(b.status)">
                <button v-if="b.status === 'pending'" :disabled="saving[b.id]" class="btn-base focus-ring border px-3 py-2"
                        @click="updateStatus(b, 'authorized')">Autoriser</button>
                <button :disabled="saving[b.id]" class="btn-base focus-ring border px-3 py-2"
                        @click="updateStatus(b, 'cancelled')">Annuler</button>
              </template>
            </div>
          </div>
        </div>
      </div>
    </div>
    <BookingPages v-if="!loading" :page="page" :last="last" @go="go" />
  </div>
</template>
<script setup lang="ts">
import { ref } from 'vue'
import BookingPages from '@/components/ui/BookingPages.vue'
import { useBookingPage } from '@/composables/useBookingPage'
import { useI18n } from 'vue-i18n'
import { adminUpdateBookingStatus } from '@/lib/services/bookings'
import BrandBanner from '@/components/ui/BrandBanner.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import Alert from '@/components/ui/Alert.vue'
import adminHeader from '@/assets/brand/images/dashboard/admin/header.webp'

const { t } = useI18n()
const statuses = ['pending','authorized','confirmed','cancelled','refunded']
const saving = ref<Record<number, boolean>>({})
const banner = adminHeader
const status = ref('')
const from = ref('')
const to = ref('')
const q = ref('')

const { items, loading, page, last, error, load, go } = useBookingPage('/admin/bookings', () => ({
  status: status.value, from: from.value, to: to.value, q: q.value.trim(),
}))

async function updateStatus(booking: any, next: 'authorized' | 'cancelled' | 'refunded') {
  const id = booking.id
  if (next === 'refunded' && !confirm(`Rembourser intégralement ${booking.amount} ${booking.currency} pour la réservation n° ${id} ?`)) return
  if (next === 'cancelled' && !confirm(`Annuler la réservation n° ${id} ?`)) return
  saving.value[id] = true
  try {
    await adminUpdateBookingStatus(id, next)
  } catch (error: any) {
    alert(error.response?.data?.message || 'Mise à jour impossible')
  } finally {
    saving.value[id] = false
    await go(page.value)
  }
}
</script>
