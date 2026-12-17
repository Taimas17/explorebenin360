<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { fetchAnalyticsOverview, fetchTimeseries, fetchTopContent, fetchRecentActivity, exportData, downloadFile } from '@/lib/services/admin-analytics'
import type { AnalyticsOverview, TimeseriesData } from '@/lib/services/admin-analytics'
import BrandBanner from '@/components/ui/BrandBanner.vue'
import Card from '@/components/ui/Card.vue'
import SmallAreaChart from '@/components/charts/SmallAreaChart.vue'
import Loader from '@/components/ui/Loader.vue'
import Alert from '@/components/ui/Alert.vue'
import Button from '@/components/ui/Button.vue'

const overview = ref<AnalyticsOverview | null>(null)
import banner from '@/assets/brand/images/dashboard/admin/header.webp'
const bookingsTimeseries = ref<TimeseriesData | null>(null)
const revenueTimeseries = ref<TimeseriesData | null>(null)
const topAccommodations = ref<any[]>([])
const recentActivity = ref<any[]>([])

const loading = ref(false)
const error = ref<string | null>(null)

const selectedPeriod = ref('30d')

const periodOptions = [
  { value: '7d', label: '7 jours' },
  { value: '30d', label: '30 jours' },
  { value: '90d', label: '90 jours' },
  { value: '1y', label: '1 an' },
]

const kpiConfig = [
  {
    key: 'users',
    label: 'Utilisateurs',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>',
    color: '#3B82F6',
    bg: '#EFF6FF',
    darkBg: 'rgba(59,130,246,0.12)',
  },
  {
    key: 'bookings',
    label: 'Réservations',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>',
    color: '#10B981',
    bg: '#ECFDF5',
    darkBg: 'rgba(16,185,129,0.12)',
  },
  {
    key: 'revenue',
    label: 'Revenus',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/>',
    color: '#F59E0B',
    bg: '#FFFBEB',
    darkBg: 'rgba(245,158,11,0.12)',
  },
  {
    key: 'providers',
    label: 'Prestataires',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z"/>',
    color: '#8B5CF6',
    bg: '#F5F3FF',
    darkBg: 'rgba(139,92,246,0.12)',
  },
]

function getKpiData(key: string) {
  if (!overview.value) return null
  const kpi = overview.value.kpis[key as keyof typeof overview.value.kpis]
  if (!kpi) return null
  return kpi
}

async function loadDashboard() {
  loading.value = true
  error.value = null

  try {
    const [overviewData, bookingsSeries, revenueSeries, topContent, activity] = await Promise.all([
      fetchAnalyticsOverview({ period: selectedPeriod.value }),
      fetchTimeseries({ metric: 'bookings', period: selectedPeriod.value, granularity: 'day' }),
      fetchTimeseries({ metric: 'revenue', period: selectedPeriod.value, granularity: 'day' }),
      fetchTopContent({ type: 'accommodations', metric: 'bookings', limit: 10, period: selectedPeriod.value }),
      fetchRecentActivity(10),
    ])

    overview.value = overviewData
    bookingsTimeseries.value = bookingsSeries
    revenueTimeseries.value = revenueSeries
    topAccommodations.value = topContent.items
    recentActivity.value = activity
  } catch (e: any) {
    error.value = e.message || 'Erreur de chargement'
  } finally {
    loading.value = false
  }
}

async function handleExport(type: string) {
  try {
    const blob = await exportData({ type: type as any, format: 'csv', period: selectedPeriod.value })
    const filename = `${type}_export_${new Date().toISOString().split('T')[0]}.csv`
    downloadFile(blob, filename)
  } catch (e: any) {
    alert('Erreur lors de l\'export : ' + e.message)
  }
}

onMounted(() => {
  loadDashboard()
})
</script>

<template>
  <BrandBanner :src="banner" alt="Bannière Admin" title="Dashboard Admin" />

  <div class="container-px py-8 max-w-7xl mx-auto">

    <!-- Header row -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8">
      <div>
        <h2 class="text-2xl font-bold font-display" style="color: var(--text)">Vue d'ensemble</h2>
        <p class="text-sm mt-1" style="color: var(--text-muted)">Suivi des performances en temps réel</p>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <!-- Period selector -->
        <select
          v-model="selectedPeriod"
          @change="loadDashboard"
          class="text-sm rounded-[var(--radius-md)] border px-3 py-2 focus-ring"
          style="border-color: var(--border); background-color: var(--surface); color: var(--text);"
        >
          <option v-for="opt in periodOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>

        <!-- Export buttons -->
        <Button variant="outline" size="sm" @click="handleExport('users')">
          <svg class="w-3.5 h-3.5 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
          </svg>
          Utilisateurs
        </Button>
        <Button variant="outline" size="sm" @click="handleExport('bookings')">
          <svg class="w-3.5 h-3.5 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
          </svg>
          Réservations
        </Button>
        <Button variant="outline" size="sm" @click="handleExport('revenue')">
          <svg class="w-3.5 h-3.5 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
          </svg>
          Revenus
        </Button>
      </div>
    </div>

    <Loader v-if="loading" />
    <Alert v-else-if="error" type="error">{{ error }}</Alert>

    <div v-else-if="overview" class="space-y-8 animate-fade-up">

      <!-- KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div
          v-for="cfg in kpiConfig"
          :key="cfg.key"
          class="kpi-card"
        >
          <!-- Decorative blob -->
          <div class="absolute -top-6 -right-6 w-24 h-24 rounded-full opacity-[0.07]"
               :style="`background: ${cfg.color};`"></div>

          <!-- Icon -->
          <div class="w-10 h-10 rounded-[var(--radius-md)] flex items-center justify-center mb-3"
               :style="`background-color: ${cfg.bg};`">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                 :stroke="cfg.color" v-html="cfg.icon"></svg>
          </div>

          <div class="text-xs font-medium mb-1" style="color: var(--text-muted)">{{ cfg.label }}</div>

          <!-- Users KPI -->
          <template v-if="cfg.key === 'users'">
            <div class="text-3xl font-bold font-display" style="color: var(--text)">
              {{ overview.kpis.users.total.toLocaleString() }}
            </div>
            <div class="flex items-center gap-2 mt-1">
              <span class="text-xs" style="color: var(--text-muted)">{{ overview.kpis.users.new }} nouveaux</span>
              <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full"
                    :style="overview.kpis.users.growth >= 0
                      ? 'background:#DCFCE7;color:#16A34A'
                      : 'background:#FEE2E2;color:#DC2626'">
                {{ overview.kpis.users.growth > 0 ? '+' : '' }}{{ overview.kpis.users.growth }}%
              </span>
            </div>
          </template>

          <!-- Bookings KPI -->
          <template v-else-if="cfg.key === 'bookings'">
            <div class="text-3xl font-bold font-display" style="color: var(--text)">
              {{ overview.kpis.bookings.total.toLocaleString() }}
            </div>
            <div class="flex items-center gap-2 mt-1">
              <span class="text-xs" style="color: var(--text-muted)">{{ overview.kpis.bookings.confirmed }} confirmées</span>
              <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full" style="background:#DCFCE7;color:#16A34A">
                {{ overview.kpis.bookings.conversion_rate }}% conv.
              </span>
            </div>
          </template>

          <!-- Revenue KPI -->
          <template v-else-if="cfg.key === 'revenue'">
            <div class="text-3xl font-bold font-display" style="color: var(--text)">
              {{ overview.kpis.revenue.currency }} {{ overview.kpis.revenue.total.toLocaleString() }}
            </div>
            <div class="flex items-center gap-2 mt-1">
              <span class="text-xs" style="color: var(--text-muted)">Commission: {{ overview.kpis.revenue.commission.toLocaleString() }}</span>
            </div>
          </template>

          <!-- Providers KPI -->
          <template v-else-if="cfg.key === 'providers'">
            <div class="text-3xl font-bold font-display" style="color: var(--text)">
              {{ overview.kpis.providers.total.toLocaleString() }}
            </div>
            <div class="flex items-center gap-2 mt-1">
              <span class="text-xs px-1.5 py-0.5 rounded-full" style="background:#FEF3C7;color:#D97706">
                {{ overview.kpis.providers.pending }} en attente
              </span>
              <span class="text-xs" style="color: var(--text-muted)">{{ overview.kpis.providers.active }} actifs</span>
            </div>
          </template>
        </div>
      </div>

      <!-- Charts row -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="rounded-[var(--radius-lg)] p-5" style="background-color: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-sm);">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold font-display" style="color: var(--text)">Réservations</h3>
            <span class="badge badge-secondary">{{ selectedPeriod }}</span>
          </div>
          <SmallAreaChart v-if="bookingsTimeseries" :data="bookingsTimeseries.series.map(s => ({ date: s.date, value: s.value }))" color="#3b82f6" />
        </div>

        <div class="rounded-[var(--radius-lg)] p-5" style="background-color: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-sm);">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold font-display" style="color: var(--text)">Revenus</h3>
            <span class="badge badge-secondary">{{ selectedPeriod }}</span>
          </div>
          <SmallAreaChart v-if="revenueTimeseries" :data="revenueTimeseries.series.map(s => ({ date: s.date, value: s.value }))" color="#10b981" />
        </div>
      </div>

      <!-- Top accommodations + Recent activity -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- Top Accommodations -->
        <div class="rounded-[var(--radius-lg)] p-5" style="background-color: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-sm);">
          <h3 class="text-sm font-semibold font-display mb-4" style="color: var(--text)">Top Hébergements</h3>
          <ul class="space-y-2">
            <li v-for="(item, idx) in topAccommodations" :key="item.id"
                class="flex items-center justify-between py-2 border-b last:border-0"
                style="border-color: var(--border);">
              <div class="flex items-center gap-3">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                      :style="idx === 0 ? 'background:var(--color-accent);color:var(--color-text)'
                            : idx === 1 ? 'background:#E5E7EB;color:#374151'
                            : 'background:var(--surface-muted);color:var(--text-muted)'">
                  {{ idx + 1 }}
                </span>
                <span class="text-sm line-clamp-1" style="color: var(--text)">{{ item.title }}</span>
              </div>
              <span class="text-xs font-semibold shrink-0 ml-3" style="color: var(--color-secondary)">
                {{ item.metric_value }} rés.
              </span>
            </li>
          </ul>
        </div>

        <!-- Recent Activity -->
        <div class="rounded-[var(--radius-lg)] p-5" style="background-color: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-sm);">
          <h3 class="text-sm font-semibold font-display mb-4" style="color: var(--text)">Activité récente</h3>
          <ul class="space-y-3">
            <li v-for="act in recentActivity" :key="act.id" class="flex items-start gap-3">
              <div class="w-2 h-2 rounded-full mt-1.5 shrink-0" style="background: var(--color-primary)"></div>
              <div>
                <p class="text-sm" style="color: var(--text)">{{ act.description }}</p>
                <p class="text-xs mt-0.5" style="color: var(--text-muted)">
                  {{ new Date(act.created_at).toLocaleString() }}
                </p>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</template>
