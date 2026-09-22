<template>
  <!-- Hero Carousel -->
  <EBGallery :items="homeHero" variant="hero">
    <template #hero-content>
      <div class="animate-fade-up">
        <p class="text-sm font-semibold tracking-widest uppercase text-[color:var(--color-accent)] mb-3">
          {{ t('brand.baseline') }}
        </p>
        <h1 class="text-5xl md:text-7xl font-bold text-white leading-tight">
          Explore<span class="text-gradient-primary" style="-webkit-text-fill-color: var(--color-accent)">Benin</span><span class="text-white/60">360</span>
        </h1>
        <p class="mt-4 text-white/80 text-lg md:text-xl max-w-lg">
          Découvrez les merveilles du Bénin — plages, cultures, aventures et hébergements d'exception.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
          <Button variant="primary" size="lg">
            {{ t('hero.cta') }}
          </Button>
          <Button variant="outline" size="lg">
            <span class="flex items-center gap-2">{{ t('nav.destinations') }} <Icon name="ArrowRight"/></span>
          </Button>
        </div>
      </div>
    </template>
  </EBGallery>

  <!-- Stats Bar -->
  <div class="bg-[color:var(--color-primary)] text-white">
    <div class="container-px mx-auto py-6">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
        <div>
          <div class="text-3xl font-bold font-display">120+</div>
          <div class="text-sm text-white/70 mt-1">Destinations</div>
        </div>
        <div>
          <div class="text-3xl font-bold font-display">350+</div>
          <div class="text-sm text-white/70 mt-1">Hébergements</div>
        </div>
        <div>
          <div class="text-3xl font-bold font-display">80+</div>
          <div class="text-sm text-white/70 mt-1">Guides experts</div>
        </div>
        <div>
          <div class="text-3xl font-bold font-display">15K+</div>
          <div class="text-sm text-white/70 mt-1">Voyageurs satisfaits</div>
        </div>
      </div>
    </div>
  </div>

  <main class="container-px mx-auto py-16 space-y-20">

    <!-- Galerie -->
    <section class="animate-fade-up">
      <div class="section-header">
        <h2 class="section-title">Galerie</h2>
      </div>
      <EBGallery :items="heroItems" />
    </section>

    <!-- Destinations populaires -->
    <section class="animate-fade-up animate-delay-100">
      <div class="section-header">
        <h2 class="section-title">{{ t('sections.popular_destinations') }}</h2>
        <RouterLink to="/destinations" class="section-link">
          Voir tout <Icon name="ArrowRight" class="w-4 h-4"/>
        </RouterLink>
      </div>
      <div v-if="loading.places" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <div v-for="i in 3" :key="i" class="rounded-[var(--radius-lg)] overflow-hidden">
          <div class="skeleton aspect-[4/3] w-full"></div>
          <div class="p-4 space-y-2">
            <div class="skeleton h-5 w-2/3 rounded"></div>
            <div class="skeleton h-4 w-1/2 rounded"></div>
          </div>
        </div>
      </div>
      <div v-else-if="errors.places" class="text-red-600 text-sm bg-red-50 rounded-[var(--radius-md)] p-4">{{ errors.places }}</div>
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card v-for="p in places" :key="p.id">
          <template #media>
            <EBImage :src="p.cover_image_url || thumbs.destination" :alt="p.title" :width="1200" :height="900" aspect-ratio="4 / 3" />
            <div class="absolute top-2 left-2">
              <span class="badge badge-accent">Destination</span>
            </div>
            <div class="absolute top-2 right-2">
              <FavoriteToggle type="destination" :id="p.id" size="sm" :entity="{ id: p.id, title: p.title, slug: p.slug, cover_image_url: p.cover_image_url, city: p.city }" />
            </div>
          </template>
          <template #title>{{ p.title }}</template>
          <template #subtitle>
            <span class="flex items-center gap-1"><Icon name="Map" class="w-3.5 h-3.5"/>{{ p.city }}</span>
          </template>
          <template #actions>
            <RouterLink :to="{ name: 'destination-detail', params: { slug: p.slug } }" class="inline-block">
              <Button variant="secondary" size="sm">{{ t('hero.cta') }}</Button>
            </RouterLink>
          </template>
        </Card>
      </div>
    </section>

    <!-- Hébergements -->
    <section class="animate-fade-up animate-delay-200">
      <div class="section-header">
        <h2 class="section-title">Hébergements</h2>
        <RouterLink to="/hebergements" class="section-link">
          Voir tout <Icon name="ArrowRight" class="w-4 h-4"/>
        </RouterLink>
      </div>
      <div v-if="loading.accommodations" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <div v-for="i in 3" :key="i" class="rounded-[var(--radius-lg)] overflow-hidden">
          <div class="skeleton aspect-[4/3] w-full"></div>
          <div class="p-4 space-y-2">
            <div class="skeleton h-5 w-2/3 rounded"></div>
            <div class="skeleton h-4 w-1/2 rounded"></div>
          </div>
        </div>
      </div>
      <div v-else-if="errors.accommodations" class="text-red-600 text-sm bg-red-50 rounded-[var(--radius-md)] p-4">{{ errors.accommodations }}</div>
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card v-for="h in accommodations" :key="h.id">
          <template #media>
            <EBImage :src="h.cover_image_url || thumbs.hebergement" :alt="h.title" :width="1200" :height="900" aspect-ratio="4 / 3" />
            <div class="absolute top-2 left-2">
              <span class="badge badge-secondary">Hébergement</span>
            </div>
            <div class="absolute top-2 right-2">
              <FavoriteToggle type="hebergement" :id="h.id" size="sm" :entity="{ id: h.id, title: h.title, slug: h.slug, cover_image_url: h.cover_image_url, city: h.city, price_per_night: h.price_per_night, currency: h.currency }" />
            </div>
          </template>
          <template #title>{{ h.title }}</template>
          <template #subtitle>
            <span class="flex items-center gap-1"><Icon name="Map" class="w-3.5 h-3.5"/>{{ h.city }}</span>
          </template>
          <template #price>{{ h.price_per_night.toLocaleString() }} {{ h.currency }} / nuit</template>
          <template #actions>
            <RouterLink :to="{ name: 'hebergement-detail', params: { slug: h.slug } }" class="inline-block">
              <Button variant="secondary" size="sm">Voir</Button>
            </RouterLink>
          </template>
        </Card>
      </div>
    </section>

    <!-- CTA Banner -->
    <section class="relative overflow-hidden rounded-[var(--radius-2xl)] bg-[color:var(--color-secondary)] text-white px-8 py-14 text-center">
      <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 20% 50%, #FFD166 0%, transparent 60%), radial-gradient(circle at 80% 20%, #FF6B35 0%, transparent 50%);"></div>
      <div class="relative z-10">
        <h2 class="text-3xl md:text-4xl font-bold mb-3">Devenez Prestataire</h2>
        <p class="text-white/80 mb-6 max-w-lg mx-auto">Proposez vos services touristiques et rejoignez notre réseau de professionnels du voyage au Bénin.</p>
        <RouterLink to="/become-provider">
          <Button variant="primary" size="lg">Commencer maintenant</Button>
        </RouterLink>
      </div>
    </section>

    <!-- Guides -->
    <section class="animate-fade-up animate-delay-200">
      <div class="section-header">
        <h2 class="section-title">Guides</h2>
        <RouterLink to="/guides" class="section-link">
          Voir tout <Icon name="ArrowRight" class="w-4 h-4"/>
        </RouterLink>
      </div>
      <div v-if="loading.guides" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <div v-for="i in 3" :key="i" class="rounded-[var(--radius-lg)] overflow-hidden">
          <div class="skeleton aspect-[4/3] w-full"></div>
          <div class="p-4 space-y-2">
            <div class="skeleton h-5 w-2/3 rounded"></div>
          </div>
        </div>
      </div>
      <div v-else-if="errors.guides" class="text-red-600 text-sm bg-red-50 rounded-[var(--radius-md)] p-4">{{ errors.guides }}</div>
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card v-for="g in guides" :key="g.id">
          <template #media>
            <EBImage :src="g.avatar_url || thumbs.guide" :alt="g.name" :width="1200" :height="900" aspect-ratio="4 / 3" />
            <div class="absolute top-2 left-2">
              <span class="badge badge-primary">Guide</span>
            </div>
            <div class="absolute top-2 right-2">
              <FavoriteToggle type="guide" :id="g.id" size="sm" :entity="{ id: g.id, name: g.name, slug: g.slug, avatar_url: g.avatar_url, city: g.city }" />
            </div>
          </template>
          <template #title>{{ g.name }}</template>
          <template #subtitle>
            <span class="flex items-center gap-1"><Icon name="Map" class="w-3.5 h-3.5"/>{{ g.city }}</span>
          </template>
        </Card>
      </div>
    </section>

    <!-- Blog -->
    <section class="animate-fade-up animate-delay-300">
      <div class="section-header">
        <h2 class="section-title">Blog</h2>
        <RouterLink to="/blog" class="section-link">
          Voir tout <Icon name="ArrowRight" class="w-4 h-4"/>
        </RouterLink>
      </div>
      <div v-if="loading.articles" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <div v-for="i in 3" :key="i" class="rounded-[var(--radius-lg)] overflow-hidden">
          <div class="skeleton aspect-[4/3] w-full"></div>
          <div class="p-4 space-y-2">
            <div class="skeleton h-5 w-3/4 rounded"></div>
            <div class="skeleton h-4 w-full rounded"></div>
            <div class="skeleton h-4 w-2/3 rounded"></div>
          </div>
        </div>
      </div>
      <div v-else-if="errors.articles" class="text-red-600 text-sm bg-red-50 rounded-[var(--radius-md)] p-4">{{ errors.articles }}</div>
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card v-for="a in articles" :key="a.id">
          <template #media>
            <EBImage :src="a.cover_image_url || thumbs.article" :alt="a.title" :width="1200" :height="900" aspect-ratio="4 / 3" />
          </template>
          <template #title>{{ a.title }}</template>
          {{ a.excerpt }}
          <template #actions>
            <RouterLink :to="{ name: 'article-detail', params: { slug: a.slug } }" class="inline-block">
              <Button variant="secondary" size="sm">Lire</Button>
            </RouterLink>
          </template>
        </Card>
      </div>
    </section>

    <!-- Agenda -->
    <section class="animate-fade-up animate-delay-300">
      <div class="section-header">
        <h2 class="section-title">Agenda</h2>
        <RouterLink to="/agenda" class="section-link">
          Voir tout <Icon name="ArrowRight" class="w-4 h-4"/>
        </RouterLink>
      </div>
      <div v-if="loading.events" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <div v-for="i in 3" :key="i" class="rounded-[var(--radius-lg)] overflow-hidden">
          <div class="skeleton aspect-[4/3] w-full"></div>
          <div class="p-4 space-y-2">
            <div class="skeleton h-5 w-2/3 rounded"></div>
            <div class="skeleton h-4 w-1/3 rounded"></div>
          </div>
        </div>
      </div>
      <div v-else-if="errors.events" class="text-red-600 text-sm bg-red-50 rounded-[var(--radius-md)] p-4">{{ errors.events }}</div>
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card v-for="e in events" :key="e.id">
          <template #media>
            <EBImage :src="e.cover_image_url || thumbs.event" :alt="e.title" :width="1200" :height="900" aspect-ratio="4 / 3" />
            <div class="absolute top-2 left-2">
              <span class="badge" style="background:var(--color-accent);color:var(--color-text);">Événement</span>
            </div>
          </template>
          <template #title>{{ e.title }}</template>
          <template #subtitle>
            <span class="flex items-center gap-1"><Icon name="Map" class="w-3.5 h-3.5"/>{{ e.city }}</span>
          </template>
          {{ e.start_date }}
          <template #actions>
            <RouterLink :to="{ name: 'event-detail', params: { slug: e.slug } }" class="inline-block">
              <Button variant="secondary" size="sm">Détails</Button>
            </RouterLink>
          </template>
        </Card>
      </div>
    </section>

    <!-- Panorama 360° -->
    <section class="animate-fade-up animate-delay-400">
      <div class="section-header">
        <h2 class="section-title">Panorama 360°</h2>
      </div>
      <EB360Viewer :src="svg('Panorama')" alt="Vue 360" />
    </section>

  </main>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useHead } from '@vueuse/head'
import { setPageMeta } from '@/utils/meta'
import { fetchPlaces, fetchAccommodations, fetchGuides, fetchArticles, fetchEvents } from '@/lib/api'
import Button from '@/components/ui/Button.vue'
import Card from '@/components/ui/Card.vue'
import Loader from '@/components/ui/Loader.vue'
import Icon from '@/components/ui/Icon.vue'
import EBGallery from '@/components/media/EBGallery.vue'
import EB360Viewer from '@/components/media/EB360Viewer.vue'
import EBImage from '@/components/media/EBImage.vue'
import FavoriteToggle from '@/components/ui/FavoriteToggle.vue'
import destinationThumb from '@/assets/brand/images/thumbs/destination-thumb.png'
import hebergementThumb from '@/assets/brand/images/thumbs/hebergement-thumb.png'
import guideThumb from '@/assets/brand/images/thumbs/guide-thumb.png'
import articleThumb from '@/assets/brand/images/thumbs/article-thumb.png'
import eventThumb from '@/assets/brand/images/thumbs/event-thumb.png'
import hero1 from '@/assets/brand/images/home/hero-1.png'
import hero2 from '@/assets/brand/images/home/hero-2.png'
import hero3 from '@/assets/brand/images/home/hero-3.png'

const { t } = useI18n()
setPageMeta({ title: t('meta.home_title'), description: t('meta.home_desc'), path: '/' })
useHead({ link: [ { rel: 'preload', as: 'image', href: hero1, imagesrcset: hero1 + ' 1x', fetchpriority: 'high' } ] })


const svg = (label, from = '#FF6B35', to = '#FFD166') =>
  'data:image/svg+xml;utf8,' + encodeURIComponent(`
  <svg xmlns='http://www.w3.org/2000/svg' width='1600' height='900' viewBox='0 0 1600 900'>
    <defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0%' stop-color='${from}'/><stop offset='100%' stop-color='${to}'/></linearGradient></defs>
    <rect width='1600' height='900' fill='url(#g)'/>
    <text x='50%' y='50%' dominant-baseline='middle' text-anchor='middle' font-size='64' font-family='Poppins, Inter, sans-serif' fill='#0b0f16'>${label}</text>
  </svg>`)

const homeHero = [
  { src: hero1, alt: 'Plage du Bénin au lever du soleil' },
  { src: hero2, alt: 'Village lacustre de Ganvié au coucher du soleil' },
  { src: hero3, alt: 'Savane du parc de la Pendjari' },
]

const heroItems = [
  { src: hero1, alt: 'Plage — ExploreBenin360', caption: 'Côte béninoise' },
  { src: hero2, alt: 'Ganvié — ExploreBenin360', caption: 'Ganvié' },
  { src: hero3, alt: 'Pendjari — ExploreBenin360', caption: 'Pendjari' },
]

const loading = reactive({ places: true, accommodations: true, guides: true, articles: true, events: true })
const errors = reactive({ places: '', accommodations: '', guides: '', articles: '', events: '' })
const places = ref([])
const accommodations = ref([])
const guides = ref([])
const articles = ref([])
const events = ref([])

const thumbs = {
  destination: destinationThumb,
  hebergement: hebergementThumb,
  guide: guideThumb,
  article: articleThumb,
  event: eventThumb,
}

onMounted(async () => {
  try { const { data } = await fetchPlaces({ featured: true, per_page: 6 }); places.value = data } catch(e){ errors.places = 'Erreur de chargement'; } finally { loading.places = false }
  try { const { data } = await fetchAccommodations({ featured: true, per_page: 6 }); accommodations.value = data } catch(e){ errors.accommodations = 'Erreur de chargement'; } finally { loading.accommodations = false }
  try { const { data } = await fetchGuides({ per_page: 3 }); guides.value = data } catch(e){ errors.guides = 'Erreur de chargement'; } finally { loading.guides = false }
  try { const { data } = await fetchArticles({ sort: 'recent', per_page: 3 }); articles.value = data } catch(e){ errors.articles = 'Erreur de chargement'; } finally { loading.articles = false }
  try { const { data } = await fetchEvents({ featured: true, per_page: 3 }); events.value = data } catch(e){ errors.events = 'Erreur de chargement'; } finally { loading.events = false }
})
</script>
