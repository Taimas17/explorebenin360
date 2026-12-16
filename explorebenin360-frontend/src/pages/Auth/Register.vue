<template>
  <div class="min-h-screen flex">
    <!-- Left panel — decorative brand side -->
    <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden flex-col justify-between p-12"
         style="background: linear-gradient(155deg, #FF6B35 0%, #E85A27 40%, #FFD166 100%);">
      <!-- Decorative shapes -->
      <div class="absolute -top-20 -left-20 w-80 h-80 rounded-full opacity-15" style="background: white;"></div>
      <div class="absolute bottom-0 right-0 w-[420px] h-[420px] rounded-full opacity-10" style="background: var(--color-secondary);"></div>
      <div class="absolute top-1/2 left-1/4 w-40 h-40 rounded-full opacity-10" style="background: white;"></div>

      <!-- Brand mark -->
      <div class="relative z-10 flex items-center gap-3">
        <img src="/logo-icon.png" alt="ExploreBenin360" class="h-10 w-10" />
        <div class="text-white">
          <div class="text-xl font-bold font-display">ExploreBenin<span style="color: rgba(255,255,255,0.7)">360</span></div>
          <div class="text-xs text-white/60">Votre Bénin, à 360°</div>
        </div>
      </div>

      <!-- Benefits list -->
      <div class="relative z-10 py-12 space-y-5">
        <h2 class="text-3xl font-bold font-display text-white leading-snug">
          Rejoignez la communauté des explorateurs du Bénin
        </h2>
        <ul class="space-y-3 mt-6">
          <li v-for="benefit in benefits" :key="benefit" class="flex items-center gap-3 text-white/90">
            <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0"
                 style="background: rgba(255,255,255,0.2);">
              <svg class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </div>
            <span class="text-sm">{{ benefit }}</span>
          </li>
        </ul>
      </div>

      <!-- Stats row -->
      <div class="relative z-10 grid grid-cols-3 gap-4">
        <div class="text-center">
          <div class="text-2xl font-bold text-white">120+</div>
          <div class="text-xs text-white/60">Destinations</div>
        </div>
        <div class="text-center">
          <div class="text-2xl font-bold text-white">350+</div>
          <div class="text-xs text-white/60">Hébergements</div>
        </div>
        <div class="text-center">
          <div class="text-2xl font-bold text-white">15K+</div>
          <div class="text-xs text-white/60">Voyageurs</div>
        </div>
      </div>
    </div>

    <!-- Right panel — registration form -->
    <div class="flex-1 flex items-center justify-center px-6 py-16"
         style="background-color: var(--bg);">
      <div class="w-full max-w-sm animate-fade-up">

        <!-- Mobile logo -->
        <div class="lg:hidden flex items-center gap-2 mb-8">
          <img src="/logo-icon.png" alt="ExploreBenin360" class="h-8 w-8" />
          <span class="text-lg font-bold font-display" style="color: var(--color-primary)">
            ExploreBenin<span style="color: var(--color-secondary)">360</span>
          </span>
        </div>

        <div class="mb-8">
          <h1 class="text-3xl font-bold font-display" style="color: var(--text)">Créer un compte</h1>
          <p class="mt-2 text-sm" style="color: var(--text-muted)">
            Déjà inscrit ?
            <RouterLink to="/login" class="font-semibold" style="color: var(--color-primary)">Se connecter</RouterLink>
          </p>
        </div>

        <!-- Error Alert -->
        <Alert
          v-if="hasError"
          type="error"
          dismissible
          @dismiss="clearError"
          class="mb-5"
        >
          {{ getUserFriendlyMessage }}
        </Alert>

        <form class="space-y-4" @submit.prevent="submit">
          <!-- Name -->
          <div>
            <label class="block text-sm font-medium mb-1.5" style="color: var(--text)">
              {{ t('auth.name') }}
            </label>
            <input
              v-model="name"
              type="text"
              :placeholder="t('auth.name')"
              class="input-base"
              required
              autocomplete="name"
            />
          </div>

          <!-- Email -->
          <div>
            <label class="block text-sm font-medium mb-1.5" style="color: var(--text)">Email</label>
            <input
              v-model="email"
              type="email"
              placeholder="vous@exemple.com"
              class="input-base"
              required
              autocomplete="email"
            />
          </div>

          <!-- Password -->
          <div>
            <label class="block text-sm font-medium mb-1.5" style="color: var(--text)">
              {{ t('auth.password') }}
            </label>
            <div class="relative">
              <input
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                :placeholder="t('auth.password')"
                class="input-base pr-10"
                required
                autocomplete="new-password"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3 top-1/2 -translate-y-1/2 focus-ring rounded"
                style="color: var(--text-muted);"
              >
                <Icon :name="showPassword ? 'Eye' : 'EyeOff'" class="w-4 h-4" />
              </button>
            </div>
          </div>

          <div>
            <label for="confirmation" class="block text-sm font-medium mb-1.5">
              {{ t('profile.confirm_password') }}
            </label>
            <input id="confirmation" v-model="confirmation" type="password" required
              class="input-base" autocomplete="new-password" />
            <p v-if="confirmation && confirmation !== password" role="alert" class="text-sm mt-1">
              {{ t('errors.password_mismatch') }}
            </p>
          </div>

          <!-- Submit -->
          <Button
            type="submit"
            variant="primary"
            class="w-full relative mt-2"
            :disabled="isLoading || password !== confirmation"
            full
          >
            <Loader v-if="isLoading" :show="true" size="small" class="absolute left-4" />
            <span :class="{ 'ml-8': isLoading }">
              {{ isLoading ? t('common.loading') : t('nav.register') }}
            </span>
          </Button>
        </form>

        <p class="text-center text-xs mt-5" style="color: var(--text-muted)">
          En créant un compte, vous acceptez nos
          <a href="#" class="underline" style="color: var(--text-muted)">Conditions d'utilisation</a>
          et notre
          <a href="#" class="underline" style="color: var(--text-muted)">Politique de confidentialité</a>.
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useI18n } from 'vue-i18n'
import Button from '@/components/ui/Button.vue'
import Alert from '@/components/ui/Alert.vue'
import Loader from '@/components/ui/Loader.vue'
import Icon from '@/components/ui/Icon.vue'
import { useAuthStore } from '@/stores/auth'
import { useErrorHandler } from '@/composables/useErrorHandler'

const { t } = useI18n()
const auth = useAuthStore()
const router = useRouter()
const name = ref('')
const email = ref('')
const password = ref('')
const confirmation = ref('')
const showPassword = ref(false)

const benefits = [
  'Accès à 120+ destinations au Bénin',
  'Réservation d\'hébergements en ligne',
  'Favoris et listes personnalisées',
  'Messagerie directe avec les guides',
  'Offres exclusives réservées aux membres',
]

const {
  hasError,
  isLoading,
  getUserFriendlyMessage,
  handleError,
  clearError
} = useErrorHandler()

const submit = async () => {
  if (password.value !== confirmation.value) return
  clearError()

  try {
    await auth.register({ name: name.value, email: email.value, password: password.value, password_confirmation: confirmation.value })
    router.push('/profile')
  } catch (e) {
    handleError(e, 'register')
  }
}
</script>
