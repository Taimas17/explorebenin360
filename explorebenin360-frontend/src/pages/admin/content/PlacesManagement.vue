<template>
  <div class="container-px mx-auto py-8">
    <BrandBanner :src="banner" alt="Destinations" title="Gérer les destinations" class="mb-6" />

    <!-- Error Alert -->
    <Alert 
      v-if="hasError" 
      type="error" 
      dismissible
      @dismiss="clearError"
      class="mb-4"
    >
      {{ getUserFriendlyMessage }}
    </Alert>

    <div class="flex flex-wrap items-end gap-2 mb-4">
      <div>
        <label class="text-xs text-[color:var(--color-text-muted)]">Recherche</label>
        <input 
          v-model="filters.q" 
          @keyup.enter="executeLoad" 
          class="text-sm rounded-md border border-black/10 dark:border-white/10 bg-transparent px-2 py-1 focus-ring" 
          placeholder="Titre, description" 
        />
      </div>
      <div>
        <label class="text-xs text-[color:var(--color-text-muted)]">Statut</label>
        <select 
          v-model="filters.status" 
          @change="executeLoad" 
          class="text-sm rounded-md border border-black/10 dark:border-white/10 bg-transparent px-2 py-1 focus-ring"
        >
          <option value="">Tous</option>
          <option value="published">published</option>
          <option value="draft">draft</option>
        </select>
      </div>
      <div>
        <label class="text-xs text-[color:var(--color-text-muted)]">Type</label>
        <select 
          v-model="filters.type" 
          @change="executeLoad" 
          class="text-sm rounded-md border border-black/10 dark:border-white/10 bg-transparent px-2 py-1 focus-ring"
        >
          <option value="">Tous</option>
          <option value="city">city</option>
          <option value="site">site</option>
          <option value="museum">museum</option>
          <option value="park">park</option>
          <option value="beach">beach</option>
          <option value="culture">culture</option>
          <option value="history">history</option>
          <option value="gastronomy">gastronomy</option>
          <option value="adventure">adventure</option>
          <option value="other">other</option>
        </select>
      </div>
      <div class="ml-auto">
        <RouterLink :to="{ name: 'admin-place-create' }" class="btn-base focus-ring h-9 px-4 rounded-md border border-black/10 dark:border-white/10">Créer destination</RouterLink>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="flex items-center justify-center py-8">
      <Loader :show="true" message="Chargement des destinations..." />
    </div>

    <!-- Content Table -->
    <ContentTable 
      v-else-if="data && data.length > 0"
      :items="data" 
      :columns="columns" 
      @edit="goEdit" 
      @delete="onDelete" 
      @view="goView"
    >
      <template #cell-price_from="{ row }">{{ row.price_from ?? '-' }} {{ row.price_from ? row.currency : '' }}</template>
    </ContentTable>

    <!-- Empty State -->
    <div v-else-if="!isLoading" class="text-center py-8 text-gray-500">
      Aucune destination trouvée
    </div>
  </div>
</template>
<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import BrandBanner from '@/components/ui/BrandBanner.vue'
import ContentTable from '@/components/admin/ContentTable.vue'
import Alert from '@/components/ui/Alert.vue'
import Loader from '@/components/ui/Loader.vue'
import { fetchAdminPlaces, deletePlace } from '@/lib/services/admin-content'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { useAsyncState } from '@/composables/useAsyncState'

const router = useRouter()
import banner from '@/assets/brand/images/dashboard/admin/header.webp'
const columns = [
  { key: 'id', label: '#' },
  { key: 'title', label: 'Titre' },
  { key: 'city', label: 'Ville' },
  { key: 'type', label: 'Type' },
  { key: 'price_from', label: 'Prix dès' },
  { key: 'status', label: 'Statut' },
]

const filters = ref<any>({ q: '', status: '', type: '' })

const { 
  isLoading, 
  hasError, 
  data, 
  error,
  getUserFriendlyMessage,
  handleError, 
  clearError,
  execute: executeLoad,
  refresh
} = useAsyncState<any[]>([])

const load = async () => {
  await executeLoad(async () => {
    const res = await fetchAdminPlaces({ ...filters.value, per_page: 50 })
    return res.data || res
  }, 'places-load')
}

const goEdit = (row: any) => { 
  router.push({ name: 'admin-place-edit', params: { id: row.id } }) 
}

const goView = (row: any) => { 
  window.open(`/destinations/${row.slug}`, '_blank') 
}

const onDelete = async (row: any) => { 
  if (confirm('Supprimer cette destination ?')) {
    try {
      await deletePlace(row.id)
      await refresh(() => load())
    } catch (e) {
      handleError(e, 'delete-place')
    }
  } 
}

onMounted(load)
</script>
