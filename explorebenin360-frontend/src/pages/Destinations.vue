<template>
  <div>
    <BrandBanner :src="banner" alt="" :title="t('nav.destinations')" :subtitle="t('brand.baseline')" :priority="true" />

    <div class="container-px mx-auto py-8 max-w-7xl">

      <!-- Page header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold font-display" style="color: var(--text)">
          {{ t('nav.destinations') }}
          <span v-if="!loading && meta.total" class="text-base font-normal ml-2" style="color: var(--text-muted)">
            ({{ meta.total }})
          </span>
        </h1>
        <div class="flex items-center gap-2">
          <!-- View toggle -->
          <div class="flex items-center rounded-[var(--radius-md)] overflow-hidden border" style="border-color: var(--border);">
            <button @click="viewMode = 'grid'"
              class="h-9 w-9 flex items-center justify-center transition-all"
              :class="viewMode === 'grid' ? 'bg-[color:var(--color-primary)] text-white' : ''"
              :style="viewMode !== 'grid' ? 'color: var(--text-muted)' : ''" aria-label="Vue grille">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
              </svg>
            </button>
            <button @click="viewMode = 'list'"
              class="h-9 w-9 flex items-center justify-center transition-all"
              :class="viewMode === 'list' ? 'bg-[color:var(--color-primary)] text-white' : ''"
              :style="viewMode !== 'list' ? 'color: var(--text-muted)' : ''" aria-label="Vue liste">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
              </svg>
            </button>
          </div>
          <!-- Map toggle -->
          <button @click="mapOn = !mapOn"
            class="h-9 px-3 rounded-[var(--radius-md)] border flex items-center gap-1.5 text-sm font-medium transition-all"
            :class="mapOn ? 'bg-[color:var(--color-secondary)] text-white' : ''"
            :style="!mapOn ? `border-color: var(--border); color: var(--text-muted);` : 'border-color: transparent;'">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z"/>
            </svg>
            Carte
          </button>
        </div>
      </div>

      <!-- Filters panel -->
      <div class="rounded-[var(--radius-lg)] p-4 mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end"
           style="background-color: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-sm);">
        <div class="lg:col-span-1">
          <label class="block text-xs font-medium mb-1.5" style="color: var(--text-muted)">Recherche</label>
          <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--text-muted)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607z"/>
            </svg>
            <input v-model="q" type="search" class="input-base pl-9" :placeholder="t('search.placeholder') || 'Rechercher…'" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-medium mb-1.5" style="color: var(--text-muted)">{{ t('filters.type') || 'Type' }}</label>
          <MultiSelect v-model="types" :options="typeOptions" :label="''" />
        </div>
        <div>
          <label class="block text-xs font-medium mb-1.5" style="color: var(--text-muted)">Ville</label>
          <input v-model.trim="city" class="input-base" placeholder="Cotonou, Ouidah…" />
        </div>
        <div>
          <label class="block text-xs font-medium mb-1.5" style="color: var(--text-muted)">{{ t('filters.price') || 'Prix' }}</label>
          <RangeSlider v-model="price" :label="''" />
        </div>
        <div class="flex flex-col gap-2">
          <label class="block text-xs font-medium" style="color: var(--text-muted)">Tags</label>
          <TagChips v-model="tags" :options="tagOptions" />
          <button v-if="hasFilters" @click="resetFilters" class="text-xs text-red-500 hover:underline text-left">
            ✕ Réinitialiser
          </button>
        </div>
      </div>

      <!-- Category quick pills -->
      <div class="flex flex-wrap gap-2 mb-6">
        <button v-for="cat in typeOptions" :key="cat.value"
          @click="toggleType(cat.value)"
          class="px-3 py-1 rounded-full text-xs font-medium border transition-all"
          :class="types.includes(cat.value) ? 'bg-[color:var(--color-primary)] text-white border-transparent' : ''"
          :style="!types.includes(cat.value) ? 'border-color: var(--border); color: var(--text-muted);' : ''">
          {{ cat.label }}
        </button>
      </div>

      <!-- Map -->
      <div v-if="mapOn" class="mb-6 rounded-[var(--radius-lg)] overflow-hidden" style="border: 1px solid var(--border);">
        <MapShell :markers="markers" @marker-click="onMarkerClick" />
      </div>

      <!-- Results -->
      <div>
        <!-- Skeleton -->
        <div v-if="loading" role="status" aria-label="Chargement" :class="viewMode === 'grid' ? 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6' : 'space-y-4'">
          <div v-for="i in 6" :key="i" class="rounded-[var(--radius-lg)] overflow-hidden animate-fade-in"
               style="background: var(--surface); border: 1px solid var(--border);">
            <div class="skeleton aspect-[4/3] w-full"></div>
            <div class="p-4 space-y-2">
              <div class="skeleton h-5 w-2/3 rounded"></div>
              <div class="skeleton h-4 w-1/3 rounded"></div>
              <div class="skeleton h-8 w-20 rounded mt-3"></div>
            </div>
          </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" role="alert" class="rounded-[var(--radius-lg)] p-4 text-sm"
             style="background: var(--color-error-light); color: var(--color-error);">{{ error }}</div>

        <!-- Empty -->
        <EmptyState v-else-if="!items.length" variant="search"
          title="Aucune destination trouvée"
          description="Essayez d'autres mots-clés ou retirez des filtres.">
          <Button variant="outline" size="sm" @click="resetFilters">Réinitialiser les filtres</Button>
        </EmptyState>

        <!-- Grid view -->
        <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <Card v-for="p in items" :key="p.id" :data-id="'p-' + p.id"
                :class="highlighted === p.id ? 'ring-2 ring-[color:var(--color-secondary)]' : ''">
            <template #media>
              <EBImage :src="p.cover_image_url || destinationThumb" :alt="buildAlt('destination', p.title, p.city)" :width="800" :height="600" aspect-ratio="4 / 3" class="w-full h-auto" sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw" />
              <div class="absolute top-2 left-2"><span class="badge badge-primary">{{ p.type || 'Destination' }}</span></div>
              <div class="absolute top-2 right-2">
                <FavoriteToggle type="destination" :id="p.id" size="sm" :entity="{ id: p.id, title: p.title, slug: p.slug, cover_image_url: p.cover_image_url, city: p.city }" />
              </div>
            </template>
            <template #title>{{ p.title }}</template>
            <template #subtitle>
              <svg class="w-3.5 h-3.5 inline mr-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
              {{ p.city }}
            </template>
            <template #actions>
              <RouterLink :to="{ name: 'destination-detail', params: { slug: p.slug } }" class="inline-block">
                <Button variant="primary" size="sm">Voir</Button>
              </RouterLink>
            </template>
          </Card>
        </div>

        <!-- List view -->
        <div v-else class="space-y-3">
          <div v-for="p in items" :key="p.id" :data-id="'p-' + p.id"
               class="flex gap-0 rounded-[var(--radius-lg)] overflow-hidden transition-all hover:shadow-md"
               :class="highlighted === p.id ? 'ring-2 ring-[color:var(--color-secondary)]' : ''"
               style="background: var(--surface); border: 1px solid var(--border);">
            <div class="w-40 sm:w-52 shrink-0">
              <EBImage :src="p.cover_image_url || destinationThumb" :alt="buildAlt('destination', p.title, p.city)" :width="400" :height="300" aspect-ratio="4 / 3" class="w-full h-full object-cover" />
            </div>
            <div class="flex-1 p-4 flex flex-col justify-between min-w-0">
              <div>
                <span class="badge badge-primary mb-2">{{ p.type || 'Destination' }}</span>
                <h3 class="text-base font-semibold font-display truncate" style="color: var(--text)">{{ p.title }}</h3>
                <p class="text-sm mt-0.5 flex items-center gap-1" style="color: var(--text-muted)">
                  <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
                  {{ p.city }}
                </p>
              </div>
              <div class="flex items-center gap-2 mt-3">
                <RouterLink :to="{ name: 'destination-detail', params: { slug: p.slug } }" class="inline-block">
                  <Button variant="primary" size="sm">Voir</Button>
                </RouterLink>
                <FavoriteToggle type="destination" :id="p.id" size="sm" :entity="{ id: p.id, title: p.title, slug: p.slug, cover_image_url: p.cover_image_url, city: p.city }" />
              </div>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="!loading && meta.total > 0" class="mt-8 flex flex-col sm:flex-row items-center justify-between gap-4">
          <p class="text-sm" style="color: var(--text-muted)">
            Résultats <strong>{{ (page-1)*meta.per_page+1 }}–{{ Math.min(page*meta.per_page,meta.total) }}</strong> sur <strong>{{ meta.total }}</strong>
          </p>
          <div class="flex items-center gap-1">
            <button class="h-9 w-9 rounded-[var(--radius-md)] border flex items-center justify-center transition-all disabled:opacity-40"
              :style="`border-color: var(--border); color: var(--text-muted);`" :disabled="page<=1" @click="setPage(page-1)" aria-label="Précédent">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            </button>
            <template v-for="p in paginationPages" :key="p">
              <span v-if="p === '...'" class="h-9 w-9 flex items-center justify-center text-sm" style="color: var(--text-muted)">…</span>
              <button v-else @click="setPage(Number(p))"
                class="h-9 w-9 rounded-[var(--radius-md)] border text-sm font-medium transition-all"
                :class="Number(p) === page ? 'bg-[color:var(--color-primary)] text-white border-transparent' : ''"
                :style="Number(p) !== page ? `border-color: var(--border); color: var(--text);` : ''">{{ p }}</button>
            </template>
            <button class="h-9 w-9 rounded-[var(--radius-md)] border flex items-center justify-center transition-all disabled:opacity-40"
              :style="`border-color: var(--border); color: var(--text-muted);`" :disabled="page>=maxPage" @click="setPage(page+1)" aria-label="Suivant">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useHead } from '@vueuse/head'
import { setPageMeta } from '@/utils/meta'
import { fetchPlaces } from '@/lib/api'
import Card from '@/components/ui/Card.vue'
import Button from '@/components/ui/Button.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import MultiSelect from '@/components/filters/MultiSelect.vue'
import RangeSlider from '@/components/filters/RangeSlider.vue'
import TagChips from '@/components/filters/TagChips.vue'
import MapShell from '@/components/maps/MapShell.vue'
import EBImage from '@/components/media/EBImage.vue'
import BrandBanner from '@/components/ui/BrandBanner.vue'
import FavoriteToggle from '@/components/ui/FavoriteToggle.vue'
import { buildAlt } from '@/utils/a11y'
import destinationsBanner from '@/assets/brand/images/destinations/banner-default.webp'
import destinationThumb from '@/assets/brand/images/thumbs/destination-thumb.webp'

const { t } = useI18n()
setPageMeta({ title: t('meta.destinations_title'), description: t('meta.destinations_desc'), path: '/destinations', image: '/og-image.png' })
const banner = destinationsBanner
const route = useRoute(); const router = useRouter()

const q = ref(route.query.q?.toString() || '')
const types = ref(route.query.type ? route.query.type.toString().split(',') : [])
const city = ref(route.query.city?.toString() || '')
const price = ref([route.query.min_price ? Number(route.query.min_price) : null, route.query.max_price ? Number(route.query.max_price) : null])
const tags = ref(route.query.tag ? route.query.tag.toString().split(',') : [])
const page = ref(route.query.page ? Number(route.query.page) : 1)
const per_page = ref(12)
const mapOn = ref(route.query.map === '1')
const viewMode = ref('grid')

const typeOptions = [
  { value: 'city', label: 'Ville' }, { value: 'site', label: 'Site' }, { value: 'museum', label: 'Musée' },
  { value: 'park', label: 'Parc' }, { value: 'beach', label: 'Plage' }, { value: 'culture', label: 'Culture' },
  { value: 'history', label: 'Histoire' }, { value: 'gastronomy', label: 'Gastronomie' },
  { value: 'adventure', label: 'Aventure' }, { value: 'other', label: 'Autre' },
]
const tagOptions = ['famille','nature','culture','histoire','plage','aventure','gastronomie']

const items = ref([]); const meta = reactive({ total: 0, current_page: 1, per_page: 12 })
const loading = ref(false); const error = ref(''); const highlighted = ref(null)

const hasFilters = computed(() => q.value || types.value.length || city.value || tags.value.length)
function resetFilters() { q.value=''; types.value=[]; city.value=''; price.value=[null,null]; tags.value=[]; page.value=1 }
function toggleType(val) {
  const idx = types.value.indexOf(val)
  types.value = idx === -1 ? [...types.value, val] : types.value.filter(v => v !== val)
  page.value = 1
}

const updateQuery = () => {
  router.replace({ query: {
    q: q.value||undefined, type: types.value.length?types.value.join(','):undefined,
    city: city.value||undefined, min_price: price.value?.[0]||undefined, max_price: price.value?.[1]||undefined,
    tag: tags.value.length?tags.value[0]:undefined, page: page.value!==1?page.value:undefined, map: mapOn.value?'1':undefined,
  }})
}

let tHandle
watch([q, types, city, price, tags], () => { clearTimeout(tHandle); tHandle = setTimeout(() => { page.value=1; updateQuery(); load() }, 350) })
watch(page, () => { updateQuery(); load() })
watch(mapOn, () => updateQuery())

const load = async () => {
  loading.value=true; error.value=''
  try {
    const { data, meta: m } = await fetchPlaces({ q: q.value, type: types.value[0], city: city.value||undefined, min_price: price.value?.[0]||undefined, max_price: price.value?.[1]||undefined, tag: tags.value[0], page: page.value, per_page: per_page.value })
    items.value=data; Object.assign(meta,m)
  } catch(e) { error.value='Erreur de chargement' } finally { loading.value=false }
}

const markers = computed(() => items.value.map(p => ({ lat: p.lat, lng: p.lng, title: p.title, id: p.id })))
const onMarkerClick = (m) => { highlighted.value=m.id; document.querySelector(`[data-id="p-${m.id}"]`)?.scrollIntoView({ behavior:'smooth', block:'center' }) }
const maxPage = computed(() => Math.max(1, Math.ceil(meta.total/meta.per_page)))
const setPage = (p) => { if(p>=1&&p<=maxPage.value) page.value=p }
const paginationPages = computed(() => {
  const total=maxPage.value, cur=page.value
  if(total<=7) return Array.from({length:total},(_,i)=>i+1)
  const pages=[]
  if(cur<=4){ for(let i=1;i<=5;i++) pages.push(i); pages.push('...'); pages.push(total) }
  else if(cur>=total-3){ pages.push(1); pages.push('...'); for(let i=total-4;i<=total;i++) pages.push(i) }
  else { pages.push(1); pages.push('...'); for(let i=cur-1;i<=cur+1;i++) pages.push(i); pages.push('...'); pages.push(total) }
  return pages
})
onMounted(load)
</script>
