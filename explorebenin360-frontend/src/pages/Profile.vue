<template>
  <div class="container-px mx-auto py-8 max-w-4xl">

    <!-- Not logged in -->
    <div v-if="!auth.user" class="text-center py-16">
      <p class="text-sm mb-4" style="color:var(--text-muted)">Vous devez être connecté pour accéder à votre profil.</p>
      <RouterLink to="/login"><Button variant="primary">Se connecter</Button></RouterLink>
    </div>

    <div v-else>
      <!-- Cover + Avatar header -->
      <div class="relative mb-16">
        <CoverImageUpload :current-cover-url="local.cover_image_url" @uploaded="onCoverUploaded" />
        <div class="absolute bottom-0 left-6 translate-y-1/2 flex items-end gap-4">
          <AvatarUpload :current-avatar-url="local.avatar_url" :name="local.name" :size="96" @uploaded="onAvatarUploaded" />
          <div class="pb-1 hidden sm:block">
            <h1 class="text-xl font-bold font-display" style="color:var(--text)">{{ local.name }}</h1>
            <p class="text-sm" style="color:var(--text-muted)">{{ local.email }}</p>
          </div>
        </div>
      </div>

      <!-- Mobile name (below avatar) -->
      <div class="sm:hidden mb-6 pl-2">
        <h1 class="text-xl font-bold font-display" style="color:var(--text)">{{ local.name }}</h1>
        <p class="text-sm" style="color:var(--text-muted)">{{ local.email }}</p>
      </div>

      <!-- Tabs -->
      <div class="flex items-center gap-1 mb-8 border-b overflow-x-auto" style="border-color:var(--border)">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          @click="activeTab = tab.id"
          class="px-4 py-2.5 text-sm font-medium whitespace-nowrap transition-all relative focus-ring rounded-t-[var(--radius-md)] flex items-center gap-2"
          :class="activeTab === tab.id ? 'text-[color:var(--color-primary)]' : ''"
          :style="activeTab !== tab.id ? 'color:var(--text-muted)' : ''"
        >
          <svg v-if="tab.icon" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" v-html="tab.icon"></svg>
          {{ tab.label }}
          <span v-if="activeTab === tab.id"
            class="absolute bottom-0 left-0 right-0 h-0.5 rounded-full"
            style="background:var(--color-primary)"></span>
        </button>
      </div>

      <!-- Saved alert -->
      <div v-if="savedSection"
        class="mb-4 rounded-[var(--radius-md)] p-3 text-sm flex items-center gap-2 animate-fade-in"
        style="background:var(--color-success-light);color:var(--color-success)">
        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/></svg>
        Modifications enregistrées avec succès.
      </div>

      <!-- Tab: Informations personnelles -->
      <div v-show="activeTab === 'personal'" class="animate-fade-up">
        <form @submit.prevent="saveSection('personal')" class="space-y-6">
          <div class="rounded-[var(--radius-lg)] p-5" style="background:var(--surface);border:1px solid var(--border)">
            <h2 class="text-sm font-semibold font-display mb-4 flex items-center gap-2" style="color:var(--text)">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--color-primary)"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
              Identité
            </h2>
            <div class="grid sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Nom complet</label>
                <input v-model="local.name" class="input-base" placeholder="Votre nom" />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Email</label>
                <input v-model="local.email" type="email" class="input-base" placeholder="email@exemple.com" />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Téléphone</label>
                <input v-model="local.phone" class="input-base" placeholder="+229 00 00 00 00" />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Date de naissance</label>
                <input v-model="local.date_of_birth" type="date" class="input-base" />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Genre</label>
                <select v-model="local.gender" class="input-base">
                  <option :value="null">-</option>
                  <option value="male">Homme</option>
                  <option value="female">Femme</option>
                  <option value="other">Autre</option>
                  <option value="prefer_not_to_say">Préfère ne pas préciser</option>
                </select>
              </div>
            </div>
            <div class="mt-4">
              <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">À propos de moi</label>
              <textarea v-model="local.about_me" rows="3" class="input-base resize-none" placeholder="Quelques mots sur vous…"></textarea>
            </div>
          </div>
          <div class="flex justify-end">
            <Button variant="primary" :loading="saving.personal" type="submit">Enregistrer</Button>
          </div>
        </form>
      </div>

      <!-- Tab: Localisation -->
      <div v-show="activeTab === 'location'" class="animate-fade-up">
        <form @submit.prevent="saveSection('location')" class="space-y-6">
          <div class="rounded-[var(--radius-lg)] p-5" style="background:var(--surface);border:1px solid var(--border)">
            <h2 class="text-sm font-semibold font-display mb-4 flex items-center gap-2" style="color:var(--text)">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--color-secondary)"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
              Adresse
            </h2>
            <div class="grid sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Pays</label>
                <input v-model="local.country" class="input-base" placeholder="Bénin" />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Ville</label>
                <input v-model="local.city" class="input-base" placeholder="Cotonou" />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Adresse</label>
                <input v-model="local.address" class="input-base" placeholder="123 Rue…" />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Code postal</label>
                <input v-model="local.postal_code" class="input-base" placeholder="01 BP…" />
              </div>
            </div>
          </div>
          <div class="flex justify-end">
            <Button variant="primary" :loading="saving.location" type="submit">Enregistrer</Button>
          </div>
        </form>
      </div>

      <!-- Tab: Réseaux sociaux -->
      <div v-show="activeTab === 'social'" class="animate-fade-up">
        <form @submit.prevent="saveSection('social')" class="space-y-6">
          <div class="rounded-[var(--radius-lg)] p-5" style="background:var(--surface);border:1px solid var(--border)">
            <h2 class="text-sm font-semibold font-display mb-4 flex items-center gap-2" style="color:var(--text)">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--color-primary)"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
              Liens & réseaux
            </h2>
            <div class="space-y-4">
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Site web</label>
                <input v-model="local.website_url" type="url" class="input-base" placeholder="https://monsite.com" />
              </div>
              <div class="grid sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Facebook</label>
                  <input v-model="local.social_links.facebook" class="input-base" placeholder="URL Facebook" />
                </div>
                <div>
                  <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Instagram</label>
                  <input v-model="local.social_links.instagram" class="input-base" placeholder="URL Instagram" />
                </div>
                <div>
                  <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Twitter / X</label>
                  <input v-model="local.social_links.twitter" class="input-base" placeholder="URL Twitter" />
                </div>
                <div>
                  <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">LinkedIn</label>
                  <input v-model="local.social_links.linkedin" class="input-base" placeholder="URL LinkedIn" />
                </div>
              </div>
            </div>
          </div>
          <div class="flex justify-end">
            <Button variant="primary" :loading="saving.social" type="submit">Enregistrer</Button>
          </div>
        </form>
      </div>

      <!-- Tab: Préférences -->
      <div v-show="activeTab === 'preferences'" class="animate-fade-up">
        <form @submit.prevent="saveSection('preferences')" class="space-y-6">
          <div class="rounded-[var(--radius-lg)] p-5" style="background:var(--surface);border:1px solid var(--border)">
            <h2 class="text-sm font-semibold font-display mb-4" style="color:var(--text)">Préférences</h2>
            <div class="grid sm:grid-cols-3 gap-4 items-end">
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Langue</label>
                <select v-model="local.preferences.language" class="input-base">
                  <option value="fr">Français</option>
                  <option value="en">English</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Devise</label>
                <select v-model="local.preferences.currency" class="input-base">
                  <option value="XOF">XOF</option>
                  <option value="EUR">EUR</option>
                  <option value="USD">USD</option>
                </select>
              </div>
              <label class="flex items-center gap-3 cursor-pointer p-3 rounded-[var(--radius-md)] border transition-colors"
                     :style="local.preferences.notifications_enabled
                       ? 'border-color:var(--color-primary);background:var(--color-primary-light)'
                       : 'border-color:var(--border)'">
                <div class="relative">
                  <input type="checkbox" v-model="local.preferences.notifications_enabled" class="sr-only" />
                  <div class="w-10 h-5 rounded-full transition-colors" :style="local.preferences.notifications_enabled?'background:var(--color-primary)':'background:var(--border)'"></div>
                  <div class="absolute top-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform" :class="local.preferences.notifications_enabled?'translate-x-5':'translate-x-0.5'"></div>
                </div>
                <span class="text-xs font-medium" style="color:var(--text)">Notifications</span>
              </label>
            </div>
          </div>
          <div class="flex justify-end">
            <Button variant="primary" :loading="saving.preferences" type="submit">Enregistrer</Button>
          </div>
        </form>
      </div>

      <!-- Tab: Profil pro (provider only) -->
      <div v-show="activeTab === 'provider' && isProvider" class="animate-fade-up">
        <form @submit.prevent="saveSection('provider')" class="space-y-6">
          <div class="rounded-[var(--radius-lg)] p-5" style="background:var(--surface);border:1px solid var(--border)">
            <h2 class="text-sm font-semibold font-display mb-4" style="color:var(--text)">Profil professionnel</h2>
            <div class="grid sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Nom de l'entreprise</label>
                <input v-model="local.business_name" class="input-base" placeholder="Ma Société" />
              </div>
              <div>
                <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Statut</label>
                <div class="input-base opacity-60 cursor-not-allowed" style="display:flex;align-items:center">
                  <span class="badge" :class="auth.user?.provider_status==='approved'?'badge-secondary':'badge-primary'">
                    {{ auth.user?.provider_status || '-' }}
                  </span>
                </div>
              </div>
            </div>
            <div class="mt-4">
              <label class="block text-xs font-medium mb-1.5" style="color:var(--text-muted)">Bio professionnelle</label>
              <textarea v-model="local.bio" rows="3" class="input-base resize-none" placeholder="Décrivez votre activité…"></textarea>
            </div>
          </div>
          <div class="flex justify-end">
            <Button variant="primary" :loading="saving.provider" type="submit">Enregistrer</Button>
          </div>
        </form>
      </div>

      <!-- Tab: Sécurité -->
      <div v-show="activeTab === 'security'" class="animate-fade-up">
        <div class="space-y-4">
          <div class="rounded-[var(--radius-lg)] p-5" style="background:var(--surface);border:1px solid var(--border)">
            <h3 class="text-sm font-semibold mb-3" style="color:var(--text)">Mot de passe</h3>
            <p class="text-sm mb-4" style="color:var(--text-muted)">Changez votre mot de passe pour sécuriser votre compte.</p>
            <Button variant="outline" @click="openChangePassword">Changer le mot de passe</Button>
          </div>
          <div class="rounded-[var(--radius-lg)] p-5" style="background:var(--color-error-light);border:1px solid var(--color-error)">
            <h3 class="text-sm font-semibold mb-2" style="color:var(--color-error)">Zone de danger</h3>
            <p class="text-sm mb-4" style="color:var(--color-error);opacity:0.8">La suppression de votre compte est irréversible.</p>
            <Button variant="danger" @click="openDelete">Supprimer mon compte</Button>
          </div>
        </div>
      </div>
    </div>

    <ChangePasswordModal :is-open="modals.password" @close="modals.password=false" @changed="onPasswordChanged" />
    <DeleteAccountModal :is-open="modals.delete" @close="modals.delete=false" @deleted="onAccountDeleted" />
  </div>
</template>

<script setup lang="ts">
import { reactive, ref, watch, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { fetchProfile, updateProfile } from '@/lib/services/profile'
import AvatarUpload from '@/components/profile/AvatarUpload.vue'
import CoverImageUpload from '@/components/profile/CoverImageUpload.vue'
import ChangePasswordModal from '@/components/profile/ChangePasswordModal.vue'
import DeleteAccountModal from '@/components/profile/DeleteAccountModal.vue'
import Button from '@/components/ui/Button.vue'

const { t } = useI18n()
const auth = useAuthStore()

const activeTab = ref('personal')
const savedSection = ref('')
let savedTimer: any

const local = reactive<any>({
  name: '', email: '', phone: '', date_of_birth: null, gender: null,
  about_me: '', country: '', city: '', address: '', postal_code: '',
  website_url: '', social_links: { facebook: '', instagram: '', twitter: '', linkedin: '' },
  preferences: { language: 'fr', currency: 'XOF', notifications_enabled: true },
  avatar_url: null, cover_image_url: null, business_name: '', bio: ''
})

const saving = reactive({ personal: false, location: false, social: false, preferences: false, provider: false })
const modals = reactive({ password: false, delete: false })
const isProvider = computed(() => auth.user?.provider_status === 'approved')

const tabs = computed(() => [
  { id: 'personal', label: 'Identité', icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>' },
  { id: 'location', label: 'Localisation', icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/>' },
  { id: 'social', label: 'Réseaux', icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/>' },
  { id: 'preferences', label: 'Préférences', icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/>' },
  ...(isProvider.value ? [{ id: 'provider', label: 'Pro', icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0M12 12.75h.008v.008H12v-.008z"/>' }] : []),
  { id: 'security', label: 'Sécurité', icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25z"/>' },
])

onMounted(async () => {
  if (!auth.user) return
  const prof = await fetchProfile()
  applyProfile(prof)
})

function applyProfile(profile: import('@/types/business').User) {
  Object.assign(local, profile, {
    social_links: { ...local.social_links, ...profile.social_links },
    preferences: { ...local.preferences, ...profile.preferences },
  })
}

function onAvatarUploaded(url: string) { local.avatar_url = url; if (auth.user) auth.user.avatar_url = url }
function onCoverUploaded(url: string) { local.cover_image_url = url }

async function saveSection(section: 'personal'|'location'|'social'|'preferences'|'provider') {
  saving[section] = true
  try {
    const payload: any = {}
    if (section === 'personal') Object.assign(payload, { name: local.name, email: local.email, phone: local.phone, date_of_birth: local.date_of_birth, gender: local.gender, about_me: local.about_me })
    if (section === 'location') Object.assign(payload, { country: local.country, city: local.city, address: local.address, postal_code: local.postal_code })
    if (section === 'social') Object.assign(payload, { website_url: local.website_url, social_links: local.social_links })
    if (section === 'preferences') Object.assign(payload, { preferences: local.preferences })
    if (section === 'provider') Object.assign(payload, { business_name: local.business_name, bio: local.bio })
    const updated = await updateProfile(payload)
    applyProfile(updated)
    if (auth.user) Object.assign(auth.user, updated)
    savedSection.value = section
    clearTimeout(savedTimer)
    savedTimer = setTimeout(() => { savedSection.value = '' }, 3000)
  } finally { saving[section] = false }
}

function openChangePassword() { modals.password = true }
function openDelete() { modals.delete = true }
function onPasswordChanged() {}
function onAccountDeleted() { auth.logout() }
</script>
