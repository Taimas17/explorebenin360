<template>
  <div class="min-h-screen flex">
    <!-- Left panel — decorative brand side -->
    <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden flex-col justify-between p-12"
         style="background: linear-gradient(155deg, #1a3a34 0%, #00796B 50%, #FF6B35 100%);">
      <!-- Decorative circles -->
      <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full opacity-10" style="background: var(--color-accent);"></div>
      <div class="absolute -bottom-32 -left-32 w-[500px] h-[500px] rounded-full opacity-10" style="background: var(--color-primary);"></div>
      <div class="absolute top-1/3 right-0 w-64 h-64 rounded-full opacity-5" style="background: white;"></div>

      <!-- Brand mark -->
      <div class="relative z-10 flex items-center gap-3">
        <img src="/logo-icon.png" alt="ExploreBenin360" class="h-10 w-10" />
        <div class="text-white">
          <div class="text-xl font-bold font-display">ExploreBenin<span style="color: var(--color-accent)">360</span></div>
          <div class="text-xs text-white/60">Votre Bénin, à 360°</div>
        </div>
      </div>

      <!-- Centered quote -->
      <div class="relative z-10 py-12">
        <blockquote class="text-white">
          <p class="text-3xl font-bold font-display leading-snug mb-4">
            Découvrez le Bénin comme jamais<br/>vous ne l'avez imaginé.
          </p>
          <p class="text-white/70 text-base leading-relaxed">
            Des plages dorées de Grand-Popo aux savanes de Pendjari, vivez des expériences authentiques et inoubliables.
          </p>
        </blockquote>
      </div>

      <!-- Destination chips -->
      <div class="relative z-10 flex flex-wrap gap-2">
        <span v-for="dest in ['Cotonou', 'Ganvié', 'Pendjari', 'Ouidah', 'Grand-Popo', 'Abomey']" :key="dest"
          class="px-3 py-1.5 rounded-full text-xs font-medium text-white/90 border border-white/20 backdrop-blur-sm"
          style="background: rgba(255,255,255,0.08);">
          {{ dest }}
        </span>
      </div>
    </div>

    <!-- Right panel — login form -->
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
          <h1 class="text-3xl font-bold font-display" style="color: var(--text)">Connexion</h1>
          <p class="mt-2 text-sm" style="color: var(--text-muted)">
            Pas encore de compte ?
            <RouterLink to="/register" class="font-semibold" style="color: var(--color-primary)">S'inscrire</RouterLink>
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
                autocomplete="current-password"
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

          <!-- Submit -->
          <Button
            type="submit"
            variant="primary"
            class="w-full relative mt-2"
            :disabled="isLoading"
            full
          >
            <Loader v-if="isLoading" :show="true" size="small" class="absolute left-4" />
            <span :class="{ 'ml-8': isLoading }">
              {{ isLoading ? t('common.loading') : t('nav.login') }}
            </span>
          </Button>
        </form>

        <div class="divider mt-6 mb-5">ou</div>

        <p class="text-center text-xs" style="color: var(--text-muted)">
          En vous connectant, vous acceptez nos
          <a href="#" class="underline" style="color: var(--text-muted)">Conditions d'utilisation</a>
          et notre
          <a href="#" class="underline" style="color: var(--text-muted)">Politique de confidentialité</a>.
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute, RouterLink } from 'vue-router'
import { useI18n } from 'vue-i18n'
import Button from '@/components/ui/Button.vue'
import Alert from '@/components/ui/Alert.vue'
import Loader from '@/components/ui/Loader.vue'
import Icon from '@/components/ui/Icon.vue'
import { useAuthStore } from '@/stores/auth'
import { safeRedirect } from '@/utils/urlValidation'
import { useErrorHandler } from '@/composables/useErrorHandler'

const { t } = useI18n()
const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const email = ref('')
const password = ref('')
const showPassword = ref(false)

const {
  hasError,
  isLoading,
  getUserFriendlyMessage,
  handleError,
  clearError
} = useErrorHandler()

const submit = async () => {
  clearError()

  try {
    await auth.login({ email: email.value, password: password.value })
    const q = route.query.redirect
    const redirectTo = safeRedirect(typeof q === 'string' ? q : null, '/')
    router.push(redirectTo)
  } catch (e) {
    handleError(e, 'login')
  }
}
</script>
