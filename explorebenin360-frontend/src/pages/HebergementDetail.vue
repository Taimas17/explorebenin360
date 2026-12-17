<template>
  <!-- Loading skeleton -->
  <div v-if="!item" class="container-px mx-auto py-8 max-w-6xl">
    <div class="skeleton h-4 w-48 rounded mb-6"></div>
    <div class="skeleton aspect-[21/9] w-full rounded-[var(--radius-xl)] mb-8"></div>
    <div class="grid lg:grid-cols-3 gap-8">
      <div class="lg:col-span-2 space-y-3">
        <div class="skeleton h-8 w-3/4 rounded"></div>
        <div class="skeleton h-4 w-1/2 rounded"></div>
        <div class="skeleton h-4 w-full rounded mt-4"></div>
        <div class="skeleton h-4 w-full rounded"></div>
        <div class="grid grid-cols-3 gap-3 mt-4">
          <div v-for="i in 6" :key="i" class="skeleton h-10 rounded"></div>
        </div>
      </div>
      <div class="skeleton h-64 rounded-[var(--radius-lg)]"></div>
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
            <RouterLink to="/hebergements" class="hover:text-white transition-colors no-underline">Hébergements</RouterLink>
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
                <span class="text-white font-semibold text-base">{{ item.price_per_night?.toLocaleString() }} {{ item.currency }} / nuit</span>
              </div>
            </div>
            <FavoriteToggle type="hebergement" :id="item.id" :entity="{ id:item.id, title:item.title, slug:item.slug, cover_image_url:item.cover_image_url, city:item.city, price_per_night:item.price_per_night, currency:item.currency }" />
          </div>
        </div>
      </template>
    </EBGallery>

    <div v-else>
      <div class="container-px mx-auto pt-8">
        <nav class="flex items-center gap-1.5 text-xs mb-4 flex-wrap" style="color:var(--text-muted)">
          <RouterLink to="/" class="hover:underline no-underline" style="color:var(--text-muted)">Accueil</RouterLink>
          <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
          <RouterLink to="/hebergements" class="hover:underline no-underline" style="color:var(--text-muted)">Hébergements</RouterLink>
          <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
          <span style="color:var(--text)">{{ item.title }}</span>
        </nav>
        <EBImage :src="item.cover_image_url||placeholder" :alt="buildAlt('hebergement',item.title,item.city)" :width="1200" :height="600" class="rounded-[var(--radius-xl)] w-full" />
      </div>
    </div>

    <!-- Main content -->
    <div class="container-px mx-auto py-10 max-w-6xl">
      <div class="grid lg:grid-cols-3 gap-10">

        <!-- Left: description + amenities + map -->
        <div class="lg:col-span-2 space-y-8 animate-fade-up">

          <section>
            <h2 class="section-title text-xl mb-5">Description</h2>
            <p class="text-sm leading-relaxed" style="color:var(--text)">{{ item.description }}</p>
          </section>

          <section v-if="item.amenities && item.amenities.length">
            <h2 class="section-title text-xl mb-5">Équipements</h2>
            <div class="rounded-[var(--radius-lg)] p-4" style="background:var(--surface);border:1px solid var(--border);">
              <AmenitiesIcons :amenities="item.amenities" />
            </div>
          </section>

          <section v-if="item.lat && item.lng">
            <h2 class="section-title text-xl mb-5">Localisation</h2>
            <div class="rounded-[var(--radius-lg)] overflow-hidden" style="border:1px solid var(--border);">
              <MapShell :markers="[{ lat:item.lat, lng:item.lng, title:item.title }]" />
            </div>
          </section>
        </div>

        <!-- Right: pricing + booking sidebar -->
        <aside class="animate-fade-up animate-delay-200">
          <div class="rounded-[var(--radius-xl)] p-5 sticky top-24 space-y-4"
               style="background-color:var(--surface);border:1px solid var(--border);box-shadow:var(--shadow-lg);">

            <!-- Price -->
            <div class="text-center py-3 rounded-[var(--radius-lg)]" style="background:var(--gradient-warm)">
              <div class="text-3xl font-bold font-display" style="color:var(--color-primary)">
                {{ item.price_per_night?.toLocaleString() }} <span class="text-lg">{{ item.currency }}</span>
              </div>
              <div class="text-xs mt-1" style="color:var(--text-muted)">par nuit</div>
            </div>

            <!-- Info -->
            <dl class="space-y-3">
              <div class="flex items-center justify-between text-sm">
                <dt style="color:var(--text-muted)">Type</dt>
                <dd class="font-medium capitalize" style="color:var(--text)">{{ item.type }}</dd>
              </div>
              <div class="flex items-center justify-between text-sm" style="border-top:1px solid var(--border);padding-top:0.75rem">
                <dt style="color:var(--text-muted)">Ville</dt>
                <dd class="font-medium" style="color:var(--text)">{{ item.city }}</dd>
              </div>
              <div v-if="item.capacity" class="flex items-center justify-between text-sm" style="border-top:1px solid var(--border);padding-top:0.75rem">
                <dt style="color:var(--text-muted)">Capacité</dt>
                <dd class="font-medium" style="color:var(--text)">{{ item.capacity }} pers.</dd>
              </div>
            </dl>

            <!-- Book CTA -->
            <RouterLink to="/offerings">
              <Button variant="primary" size="lg" full>
                <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                Réserver
              </Button>
            </RouterLink>

            <div class="mt-2">
              <RouterLink to="/hebergements">
                <Button variant="ghost" size="sm" full>
                  <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                  Autres hébergements
                </Button>
              </RouterLink>
            </div>

            <!-- Trust badges -->
            <div class="rounded-[var(--radius-md)] p-3 text-xs text-center" style="background:var(--surface-muted);color:var(--text-muted)">
              <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
              Réservation sécurisée · Annulation flexible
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
import { fetchAccommodation } from '@/lib/api'
import EBImage from '@/components/media/EBImage.vue'
import EBGallery from '@/components/media/EBGallery.vue'
import MapShell from '@/components/maps/MapShell.vue'
import AmenitiesIcons from '@/components/hebergements/AmenitiesIcons.vue'
import FavoriteToggle from '@/components/ui/FavoriteToggle.vue'
import Button from '@/components/ui/Button.vue'
import { buildAlt } from '@/utils/a11y'
import { mapToGalleryItems } from '@/utils/media'
import hebergementsBanner from '@/assets/brand/images/hebergements/banner-default.webp'

const route = useRoute()
const item = ref<any>(null)
const placeholder = hebergementsBanner
const galleryItems = computed(() => item.value ? mapToGalleryItems(item.value, { title: item.value.title, fallbackUrl: placeholder }) : [])

onMounted(async () => {
  const slug = route.params.slug.toString()
  const { data } = await fetchAccommodation(slug)
  item.value = data
  setPageMeta({ title: data.seo?.title || `${data.title} — ExploreBenin360`, description: data.seo?.description || (data.description||'').replace(/<[^>]+>/g,'').slice(0,150), path: data.seo?.path || `/hebergements/${data.slug}`, image: data.cover_image_url })
})
</script>
