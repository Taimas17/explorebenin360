<template>
  <header class="fixed top-0 inset-x-0 z-40 transition-all duration-300"
          :class="scrolled
            ? 'shadow-md backdrop-blur-lg'
            : 'backdrop-blur-sm'"
          :style="scrolled
            ? `background-color: ${isDark ? 'rgba(20,18,16,0.95)' : 'rgba(249,247,244,0.95)'}; border-bottom: 1px solid var(--border);`
            : `background-color: ${isDark ? 'rgba(20,18,16,0.7)' : 'rgba(249,247,244,0.7)'}; border-bottom: 1px solid transparent;`">
    <div class="container-px mx-auto">
      <div class="flex items-center justify-between h-16">

        <!-- Logo -->
        <RouterLink to="/" class="flex items-center gap-3 group no-underline shrink-0">
          <img src="/logo-icon.png" alt="ExploreBenin360" class="h-8 w-8 transition-transform group-hover:scale-105" />
          <div class="hidden sm:flex flex-col leading-tight">
            <span class="text-lg font-bold font-display" style="color: var(--color-primary)">
              ExploreBenin<span style="color: var(--color-secondary)">360</span>
            </span>
            <span class="text-xs" style="color: var(--text-muted)">{{ t('brand.baseline') }}</span>
          </div>
        </RouterLink>

        <!-- Desktop Nav -->
        <nav class="hidden md:flex items-center gap-1">
          <RouterLink
            v-for="item in menu"
            :key="item.to"
            :to="item.to"
            class="relative px-3 py-2 text-sm font-medium rounded-[var(--radius-md)] transition-all no-underline focus-ring"
            :style="{ color: 'var(--text)' }"
            active-class="nav-active"
          >
            {{ t(item.label) }}
          </RouterLink>
          <RouterLink
            to="/offerings"
            class="relative px-3 py-2 text-sm font-medium rounded-[var(--radius-md)] transition-all no-underline focus-ring"
            :style="{ color: 'var(--text)' }"
            active-class="nav-active"
          >
            {{ t('nav.offerings') }}
          </RouterLink>
        </nav>

        <!-- Right actions -->
        <div class="flex items-center gap-1.5">
          <!-- Locale -->
          <select
            :value="locale"
            @change="setLocale($event.target.value)"
            class="text-xs rounded-[var(--radius-md)] px-2 py-1.5 focus-ring border"
            style="border-color: var(--border); background-color: transparent; color: var(--text);"
          >
            <option value="fr">FR</option>
            <option value="en">EN</option>
          </select>

          <!-- Dark mode toggle -->
          <button
            @click="toggleDark()"
            class="btn-base focus-ring h-9 w-9 rounded-full"
            :style="{ color: 'var(--text-muted)' }"
            :aria-label="isDark ? t('common.light_mode') : t('common.dark_mode')"
          >
            <Icon :name="isDark ? 'Sun' : 'Moon'" />
          </button>

          <!-- Notifications (authenticated) -->
          <NotificationCenter v-if="isAuthenticated" />

          <!-- Favorites -->
          <RouterLink
            to="/dashboard/favorites"
            class="btn-base focus-ring h-9 w-9 rounded-full inline-flex items-center justify-center no-underline"
            :style="{ color: 'var(--text-muted)' }"
            :aria-label="t('nav.favorites')"
          >
            <Icon name="Heart" />
          </RouterLink>

          <!-- Auth links -->
          <template v-if="!isAuthenticated">
            <RouterLink
              to="/login"
              class="hidden sm:inline-flex btn-base focus-ring h-9 px-4 rounded-[var(--radius-md)] text-sm text-white no-underline font-medium"
              style="background: var(--color-primary); box-shadow: var(--shadow-primary);"
            >
              {{ t('nav.login') }}
            </RouterLink>
            <RouterLink
              to="/register"
              class="hidden sm:inline-flex btn-base focus-ring h-9 px-4 rounded-[var(--radius-md)] text-sm font-medium no-underline border"
              style="border-color: var(--border); color: var(--text);"
            >
              {{ t('nav.register') }}
            </RouterLink>
          </template>

          <template v-else>
            <RouterLink
              to="/profile"
              class="hidden sm:inline-flex btn-base focus-ring h-9 px-3 rounded-[var(--radius-md)] text-sm no-underline"
              style="color: var(--text);"
            >
              {{ t('nav.profile') }}
            </RouterLink>
            <button
              @click="logout"
              class="hidden sm:inline-flex btn-base focus-ring h-9 px-3 rounded-[var(--radius-md)] text-sm border"
              style="border-color: var(--border); color: var(--text-muted);"
            >
              {{ t('nav.logout') }}
            </button>
          </template>
        </div>
      </div>
    </div>
  </header>
  <div class="h-16"></div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import Icon from '@/components/ui/Icon.vue'
import NotificationCenter from '@/components/ui/NotificationCenter.vue'
import { useAuthStore } from '@/stores/auth'

const { t, locale } = useI18n()
const auth = useAuthStore()
const isAuthenticated = computed(() => auth.isAuthenticated)
const router = useRouter()
const logout = async () => { await auth.logout(); await router.replace('/') }

const scrolled = ref(false)

function onScroll() {
  scrolled.value = window.scrollY > 16
}
onMounted(() => window.addEventListener('scroll', onScroll, { passive: true }))
onUnmounted(() => window.removeEventListener('scroll', onScroll))

const menu = [
  { to: '/', label: 'nav.home' },
  { to: '/destinations', label: 'nav.destinations' },
  { to: '/experiences', label: 'nav.experiences' },
  { to: '/hebergements', label: 'nav.hebergements' },
  { to: '/guides', label: 'nav.guides' },
  { to: '/blog', label: 'nav.blog' },
  { to: '/contact', label: 'nav.contact' }
]

const isDark = computed(() => typeof document !== 'undefined' && document.documentElement.classList.contains('dark'))

function setLocale(val) {
  locale.value = val
  localStorage.setItem('eb360:locale', val)
  if (typeof document !== 'undefined') document.documentElement.setAttribute('lang', val)
}

function toggleDark() {
  const el = document.documentElement
  el.classList.toggle('dark')
  localStorage.setItem('eb360:theme', el.classList.contains('dark') ? 'dark' : 'light')
}
</script>

<style scoped>
.nav-active {
  color: var(--color-primary) !important;
  background-color: var(--color-primary-light);
  font-weight: 600;
}
.dark .nav-active {
  background-color: rgba(255, 107, 53, 0.12);
}
</style>
