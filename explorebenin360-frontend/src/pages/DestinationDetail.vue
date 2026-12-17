<template>
  <!-- Loading skeleton -->
  <div v-if="!item" class="container-px mx-auto py-8 max-w-6xl">
    <div class="skeleton h-4 w-48 rounded mb-6"></div>
    <div class="skeleton aspect-[21/9] w-full rounded-[var(--radius-xl)] mb-8"></div>
    <div class="grid lg:grid-cols-3 gap-8">
      <div class="lg:col-span-2 space-y-3">
        <div class="skeleton h-8 w-3/4 rounded"></div>
        <div class="skeleton h-4 w-1/3 rounded"></div>
        <div class="skeleton h-4 w-full rounded mt-4"></div>
        <div class="skeleton h-4 w-full rounded"></div>
        <div class="skeleton h-4 w-4/5 rounded"></div>
      </div>
      <div class="skeleton h-48 rounded-[var(--radius-lg)]"></div>
    </div>
  </div>

  <!-- Content -->
  <div v-else>
    <!-- Hero gallery -->
    <EBGallery v-if="galleryItems.length" :items="galleryItems" variant="hero">
      <template #hero-content>
        <div class="animate-fade-up">
          <nav class="flex items-center gap-1.5 text-xs text-white/60 mb-3 flex-wrap">
            <RouterLink to="/" class="hover:text-white transition-colors no-underline">Accueil</RouterLink>
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <RouterLink to="/destinations" class="hover:text-white transition-colors no-underline">Destinations</RouterLink>
            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            <span class="text-white/90">{{ item.title }}</span>
          </nav>
          <div class="flex items-end justify-between gap-4">
            <div>
              <h1 class="text-3xl md:text-5xl font-bold text-white font-display drop-shadow">{{ item.title }}</h1>
              <div class="mt-2 flex items-center gap-3 flex-wrap">
                <span class="badge badge-accent">{{ item.type }}</span>
                <span class="text-white/80 text-sm flex items-center gap-1">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
                  {{ item.city }}, Bénin
                </span>
              </div>
            </div>
            <FavoriteToggle type="destination" :id="item.id" :entity="{ id:item.id, title:item.title, slug:item.slug, cover_image_url:item.cover_image_url, city:item.city }" />
          </div>
        </div>
      </template>
    </EBGallery>
    <BrandBanner v-else :src="item.cover_image_url||placeholder" alt="" :title="item.title" :subtitle="item.city+' — '+item.type" />

    <!-- Main content -->
    <div class="container-px mx-auto py-10 max-w-6xl">
      <nav v-if="!galleryItems.length" class="flex items-center gap-1.5 text-xs mb-6 flex-wrap" style="color:var(--text-muted)">
        <RouterLink to="/" class="hover:underline no-underline" style="color:var(--text-muted)">Accueil</RouterLink>
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        <RouterLink to="/destinations" class="hover:underline no-underline" style="color:var(--text-muted)">Destinations</RouterLink>
        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        <span style="color:var(--text)">{{ item.title }}</span>
      </nav>

      <div class="grid lg:grid-cols-3 gap-10">
        <!-- Left: description + map -->
        <div class="lg:col-span-2 space-y-8 animate-fade-up">
          <section>
            <h2 class="section-title text-xl mb-5">À propos</h2>
            <div class="prose prose-sm max-w-none dark:prose-invert leading-relaxed" style="color:var(--text)" v-html="sanitizedDescription"></div>
          </section>
          <PlacePanorama :key="item.id" :place-id="item.id" />
          <section v-if="item.lat && item.lng">
            <h2 class="section-title text-xl mb-5">Localisation</h2>
            <div class="rounded-[var(--radius-lg)] overflow-hidden" style="border:1px solid var(--border);">
              <MapShell :markers="[{ lat:item.lat, lng:item.lng, title:item.title }]" />
            </div>
          </section>
        </div>

        <!-- Right: info sidebar -->
        <aside class="animate-fade-up animate-delay-200">
          <div class="rounded-[var(--radius-xl)] p-5 sticky top-24"
               style="background-color:var(--surface);border:1px solid var(--border);box-shadow:var(--shadow-md);">
            <h3 class="font-semibold font-display mb-4 text-xs uppercase tracking-wider" style="color:var(--text-muted)">Informations</h3>
            <dl class="space-y-3">
              <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-[var(--radius-md)] flex items-center justify-center shrink-0" style="background:var(--color-primary-light)">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--color-primary)"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/></svg>
                </div>
                <div><dt class="text-xs" style="color:var(--text-muted)">Type</dt><dd class="text-sm font-medium mt-0.5 capitalize" style="color:var(--text)">{{ item.type }}</dd></div>
              </div>
              <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-[var(--radius-md)] flex items-center justify-center shrink-0" style="background:var(--color-secondary-light)">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--color-secondary)"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
                </div>
                <div><dt class="text-xs" style="color:var(--text-muted)">Ville</dt><dd class="text-sm font-medium mt-0.5" style="color:var(--text)">{{ item.city }}</dd></div>
              </div>
              <div v-if="item.tags && item.tags.length" class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-[var(--radius-md)] flex items-center justify-center shrink-0" style="background:#FFF8E6">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--color-accent)"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/></svg>
                </div>
                <div>
                  <dt class="text-xs mb-1.5" style="color:var(--text-muted)">Tags</dt>
                  <dd class="flex flex-wrap gap-1"><span v-for="tag in item.tags" :key="tag" class="badge badge-accent">{{ tag }}</span></dd>
                </div>
              </div>
            </dl>
            <div class="mt-5 pt-4" style="border-top:1px solid var(--border)">
              <RouterLink to="/destinations">
                <Button variant="outline" size="sm" full>
                  <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                  Autres destinations
                </Button>
              </RouterLink>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref, computed } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { useHead } from '@vueuse/head'
import { setPageMeta } from '@/utils/meta'
import { fetchPlace } from '@/lib/api'
import MapShell from '@/components/maps/MapShell.vue'
import BrandBanner from '@/components/ui/BrandBanner.vue'
import FavoriteToggle from '@/components/ui/FavoriteToggle.vue'
import PlacePanorama from '@/components/media/PlacePanorama.vue'
import EBGallery from '@/components/media/EBGallery.vue'
import Button from '@/components/ui/Button.vue'
import { mapToGalleryItems } from '@/utils/media'
import { sanitizeHtml } from '@/utils/sanitize'
import destinationsBanner from '@/assets/brand/images/destinations/banner-default.webp'

const route = useRoute()
const item = ref<any>(null)
const placeholder = destinationsBanner
const galleryItems = computed(() => item.value ? mapToGalleryItems(item.value, { title: item.value.title, fallbackUrl: placeholder }) : [])
const sanitizedDescription = computed(() => sanitizeHtml(item.value?.description))

onMounted(async () => {
  const slug = route.params.slug.toString()
  const { data } = await fetchPlace(slug)
  item.value = data
  setPageMeta({ title: data.seo?.title || `${data.title} — ExploreBenin360`, description: data.seo?.description || (data.excerpt || (data.description||'').replace(/<[^>]+>/g,'').slice(0,150)), path: data.seo?.path || `/destinations/${data.slug}`, image: data.cover_image_url })
})
</script>
