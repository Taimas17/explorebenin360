<template>
  <footer class="border-t" style="border-color: var(--border); background-color: var(--surface);">
    <!-- Main footer content -->
    <div class="container-px mx-auto pt-14 pb-10">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">

        <!-- Brand column -->
        <div class="lg:col-span-1">
          <RouterLink to="/" class="inline-flex items-center gap-3 mb-4 group no-underline">
            <img src="/logo-icon.png" alt="ExploreBenin360" class="h-9 w-9 transition-transform group-hover:scale-105" />
            <div>
              <div class="text-lg font-bold font-display" style="color: var(--color-primary)">
                ExploreBenin<span style="color: var(--color-secondary)">360</span>
              </div>
              <div class="text-xs" style="color: var(--text-muted)">{{ t('brand.baseline') }}</div>
            </div>
          </RouterLink>
          <p class="text-sm leading-relaxed mb-5" style="color: var(--text-muted)">
            La plateforme de référence pour découvrir le Bénin — destinations, hébergements, guides et expériences authentiques.
          </p>
          <!-- Social links -->
          <div class="flex items-center gap-3">
            <a v-for="social in socials" :key="social.name"
               :href="social.href"
               :aria-label="social.name"
               class="w-9 h-9 rounded-full flex items-center justify-center transition-all hover:scale-110 no-underline"
               style="background-color: var(--surface-muted); color: var(--text-muted);"
               target="_blank" rel="noopener noreferrer">
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" v-html="social.icon"></svg>
            </a>
          </div>
        </div>

        <!-- Explorer column -->
        <div>
          <h4 class="text-sm font-semibold mb-4" style="color: var(--text)">Explorer</h4>
          <ul class="space-y-2.5">
            <li v-for="link in exploreLinks" :key="link.to">
              <RouterLink :to="link.to"
                class="text-sm transition-colors no-underline hover:underline"
                style="color: var(--text-muted);">
                {{ t(link.label) }}
              </RouterLink>
            </li>
          </ul>
        </div>

        <!-- Voyageurs column -->
        <div>
          <h4 class="text-sm font-semibold mb-4" style="color: var(--text)">Voyageurs</h4>
          <ul class="space-y-2.5">
            <li v-for="link in travelerLinks" :key="link.to">
              <RouterLink :to="link.to"
                class="text-sm transition-colors no-underline hover:underline"
                style="color: var(--text-muted);">
                {{ link.label }}
              </RouterLink>
            </li>
          </ul>
        </div>

        <!-- Prestataires + Newsletter column -->
        <div>
          <h4 class="text-sm font-semibold mb-4" style="color: var(--text)">Prestataires</h4>
          <ul class="space-y-2.5 mb-6">
            <li v-for="link in providerLinks" :key="link.to">
              <RouterLink :to="link.to"
                class="text-sm transition-colors no-underline hover:underline"
                style="color: var(--text-muted);">
                {{ link.label }}
              </RouterLink>
            </li>
          </ul>

          <!-- Newsletter mini -->
          <div class="rounded-[var(--radius-lg)] p-4" style="background-color: var(--surface-muted);">
            <p class="text-xs font-semibold mb-1.5" style="color: var(--text)">Newsletter</p>
            <p class="text-xs mb-3" style="color: var(--text-muted)">Les meilleures offres dans votre boîte mail.</p>
            <div class="flex gap-2">
              <input type="email" placeholder="Email" class="input-base text-xs py-2 px-3 flex-1 min-w-0" />
              <button class="btn-base px-3 py-2 text-xs text-white rounded-[var(--radius-md)] flex-shrink-0"
                      style="background: var(--color-primary);">
                OK
              </button>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Bottom bar -->
    <div class="border-t" style="border-color: var(--border);">
      <div class="container-px mx-auto py-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs" style="color: var(--text-muted)">
        <span>© {{ new Date().getFullYear() }} ExploreBenin360 — {{ t('footer.rights') }}</span>
        <div class="flex items-center gap-4">
          <a href="#" class="hover:underline" style="color: var(--text-muted)">Confidentialité</a>
          <a href="#" class="hover:underline" style="color: var(--text-muted)">Conditions</a>
          <a href="#" class="hover:underline" style="color: var(--text-muted)">Cookies</a>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="w-2 h-2 rounded-full" style="background: var(--color-success)"></span>
          <span>Tous les services opérationnels</span>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup>
import { RouterLink } from 'vue-router'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()

const exploreLinks = [
  { to: '/destinations', label: 'nav.destinations' },
  { to: '/hebergements', label: 'nav.hebergements' },
  { to: '/experiences', label: 'nav.experiences' },
  { to: '/guides', label: 'nav.guides' },
  { to: '/blog', label: 'nav.blog' },
  { to: '/agenda', label: 'nav.agenda' },
  { to: '/explorer', label: 'nav.explorer' },
]

const travelerLinks = [
  { to: '/register', label: 'Créer un compte' },
  { to: '/login', label: 'Se connecter' },
  { to: '/dashboard/reservations', label: 'Mes réservations' },
  { to: '/dashboard/favorites', label: 'Mes favoris' },
  { to: '/dashboard/messages', label: 'Messagerie' },
  { to: '/contact', label: 'Nous contacter' },
]

const providerLinks = [
  { to: '/become-provider', label: 'Devenir prestataire' },
  { to: '/provider', label: 'Espace prestataire' },
  { to: '/provider/offers', label: 'Gérer mes offres' },
  { to: '/provider/earnings', label: 'Revenus & paiements' },
]

const socials = [
  {
    name: 'Facebook',
    href: '#',
    icon: '<path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>'
  },
  {
    name: 'Instagram',
    href: '#',
    icon: '<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162S8.597 18.163 12 18.163s6.162-2.759 6.162-6.162S15.403 5.838 12 5.838zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>'
  },
  {
    name: 'X',
    href: '#',
    icon: '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>'
  },
  {
    name: 'YouTube',
    href: '#',
    icon: '<path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>'
  },
]
</script>
