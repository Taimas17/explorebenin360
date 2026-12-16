import { onMounted, ref } from 'vue'
import api from '@/lib/api'
import type { Booking } from '@/types/business'

type Filters = Record<string, string | undefined>
type Totals = { currency: string; gross: number; commission: number; confirmed: number }

export function useBookingPage(path: string, filters: () => Filters) {
  const items = ref<Booking[]>([])
  const page = ref(1)
  const last = ref(1)
  const total = ref(0)
  const amounts = ref<Totals[]>([])
  const loading = ref(false)
  const error = ref('')
  let snapshot: Filters = {}
  let sequence = 0

  async function load(target = 1, apply = true): Promise<void> {
    const generation = ++sequence
    if (apply) snapshot = filters()
    error.value = ''
    loading.value = true
    try {
      const { data } = await api.get(path, { params: { ...snapshot, page: target } })
      if (generation !== sequence) return
      // Laravel resource collections use meta. The admin and provider API wrap a paginator.
      const meta = data.meta ?? data.data
      if (target > meta.last_page) return await load(meta.last_page, false)
      items.value = data.meta ? data.data : data.data.data
      page.value = meta.current_page
      last.value = meta.last_page
      total.value = meta.total
      amounts.value = data.totals ?? []
    } catch (e: any) {
      if (generation !== sequence) return
      items.value = []
      amounts.value = []
      total.value = 0
      last.value = 1
      error.value = e.response?.status === 422 ? 'Vérifiez les dates et les filtres.' : 'Impossible de charger les réservations.'
    } finally {
      if (generation === sequence) loading.value = false
    }
  }
  const go = (target: number) => load(target, false)
  onMounted(() => load())
  return { items, loading, page, last, error, load, go, total, amounts }
}
