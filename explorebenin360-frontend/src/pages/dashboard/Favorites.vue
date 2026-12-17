<template>
  <div class="container-px mx-auto py-8">
    <BrandBanner :src="banner" alt="" :title="t('dashboard.favorites')" class="mb-6" />

    <p v-if="failed" role="alert">{{ locale === 'fr' ? 'Favoris indisponibles' : 'Favorites unavailable' }}</p>
    <div v-else-if="loading" class="text-sm text-[color:var(--color-text-muted)]">{{ t('common.loading') }}</div>
    <div v-else>
      <EmptyState v-if="totalCount === 0" variant="favorites" :title="t('dashboard.no_favorites')">
        <RouterLink to="/explorer" class="btn-base focus-ring h-9 px-3 rounded-md text-white" :style="{ backgroundColor: 'var(--color-primary)' }">{{ t('dashboard.explore_now') }}</RouterLink>
      </EmptyState>

      <div v-else class="space-y-8">
        <section v-if="data.places.length">
          <h2 class="text-xl font-semibold mb-3">{{ t('dashboard.favorite_places') }}</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            <Card v-for="p in data.places" :key="p.id">
              <template #media>
                <EBImage :src="p.cover_image_url || thumbs.destination" :alt="p.title" :width="800" :height="600" aspect-ratio="4 / 3" />
                <div class="absolute top-2 right-2">
                  <FavoriteToggle type="destination" :id="p.id" size="sm" :entity="p" />
                </div>
              </template>
              <template #title>{{ p.title }}</template>
              <template #actions>
                <RouterLink :to="`/destinations/${p.slug}`" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('common.details') }}</RouterLink>
              </template>
            </Card>
          </div>
        </section>

        <section v-if="data.accommodations.length">
          <h2 class="text-xl font-semibold mb-3">{{ t('dashboard.favorite_stays') }}</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            <Card v-for="h in data.accommodations" :key="h.id">
              <template #media>
                <EBImage :src="h.cover_image_url || thumbs.hebergement" :alt="h.title" :width="800" :height="600" aspect-ratio="4 / 3" />
                <div class="absolute top-2 right-2">
                  <FavoriteToggle type="hebergement" :id="h.id" size="sm" :entity="h" />
                </div>
              </template>
              <template #title>{{ h.title }}</template>
              <template #actions>
                <RouterLink :to="`/hebergements/${h.slug}`" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('common.details') }}</RouterLink>
              </template>
            </Card>
          </div>
        </section>

        <section v-if="data.articles.length">
          <h2 class="text-xl font-semibold mb-3">{{ t('dashboard.favorite_articles') }}</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            <Card v-for="a in data.articles" :key="a.id">
              <template #media>
                <EBImage :src="a.cover_image_url || thumbs.article" :alt="a.title" :width="800" :height="600" aspect-ratio="4 / 3" />
                <div class="absolute top-2 right-2">
                  <FavoriteToggle type="article" :id="a.id" size="sm" :entity="a" />
                </div>
              </template>
              <template #title>{{ a.title }}</template>
              <template #actions>
                <RouterLink :to="`/blog/${a.slug}`" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('common.details') }}</RouterLink>
              </template>
            </Card>
          </div>
        </section>

        <section v-if="data.guides.length">
          <h2 class="text-xl font-semibold mb-3">{{ t('dashboard.favorite_guides') }}</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            <Card v-for="g in data.guides" :key="g.id">
              <template #media>
                <div class="aspect-[4/3] flex items-center justify-center bg-black/5 dark:bg-white/5">
                  <img v-if="g.avatar_url" :src="g.avatar_url" :alt="g.name" class="w-20 h-20 rounded-full object-cover" />
                  <AvatarFallback v-else :name="g.name" :size="72" />
                  <div class="absolute top-2 right-2">
                    <FavoriteToggle type="guide" :id="g.id" size="sm" :entity="g" />
                  </div>
                </div>
              </template>
              <template #title>{{ g.name }}</template>
              {{ g.city }} · {{ g.languages?.join(', ') }}
              <template #actions>
                <RouterLink :to="{ name: 'guides', query: { q: g.name } }" class="btn-base focus-ring h-9 px-3 rounded-md border border-black/10 dark:border-white/10">{{ t('common.details') }}</RouterLink>
              </template>
            </Card>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import BrandBanner from '@/components/ui/BrandBanner.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import Card from '@/components/ui/Card.vue'
import EBImage from '@/components/media/EBImage.vue'
import FavoriteToggle from '@/components/ui/FavoriteToggle.vue'
import AvatarFallback from '@/components/ui/AvatarFallback.vue'
import { fetchFavorites } from '@/lib/services/favorites'
import travelerHeader from '@/assets/brand/images/dashboard/traveler/header.webp'

const { t, locale } = useI18n()
const banner = travelerHeader
import { useFavoritesStore } from '@/stores/favorites'
const fav = useFavoritesStore()
const failed = ref(false)
const thumbs = {
  destination: new URL('../../assets/brand/images/thumbs/destination-thumb.webp', import.meta.url).href,
  hebergement: new URL('../../assets/brand/images/thumbs/hebergement-thumb.webp', import.meta.url).href,
  article: new URL('../../assets/brand/images/thumbs/article-thumb.webp', import.meta.url).href,
  guide: new URL('../../assets/brand/images/thumbs/guide-thumb.webp', import.meta.url).href,
}

const items = ref({ places: [], accommodations: [], articles: [], guides: [] })
const data = computed(() => ({
  places: items.value.places.filter(p => fav.isFav('destination', p.id)),
  accommodations: items.value.accommodations.filter(h => fav.isFav('hebergement', h.id)),
  articles: items.value.articles.filter(a => fav.isFav('article', a.id)),
  guides: items.value.guides.filter(g => fav.isFav('guide', g.id)),
}))
const loading = ref(true)
const totalCount = computed(() => data.value.places.length + data.value.accommodations.length + data.value.articles.length + data.value.guides.length)

onMounted(async () => {
  loading.value = true
  try { if (!fav.usingServer) await fav.syncOnLogin(); if (!fav.usingServer) throw new Error(); items.value = await fetchFavorites() } catch { failed.value = true } finally { loading.value = false }
})
</script>
