import { defineStore } from 'pinia'
import { reactive } from 'vue'
import { useAuthStore } from './auth'
import { getFavorites, addFavorite, removeFavorite } from '@/lib/api'

export type FavType = 'destination' | 'hebergement' | 'article' | 'guide'

const LOCAL_KEY = 'eb360:favorites:guest'

const emptySets = () => ({
  destination: new Set<number>(),
  hebergement: new Set<number>(),
  article: new Set<number>(),
  guide: new Set<number>(),
}) as Record<FavType, Set<number>>

export const useFavoritesStore = defineStore('favorites', {
  state: () => ({
    items: emptySets(),
    entities: reactive({ destination: {} as Record<number, any>, hebergement: {}, article: {}, guide: {} }) as Record<FavType, Record<number, any>>,
    usingServer: true,
    loaded: false,
  }),
  actions: {
    init() {
      this.load()
      const auth = useAuthStore()
      if (auth.isAuthenticated) this.syncOnLogin().catch(() => {})
    },
    load(key = LOCAL_KEY) {
      try {
        const raw = typeof window !== 'undefined' ? localStorage.getItem(key) : null
        if (raw) {
          const parsed = JSON.parse(raw) as { [K in FavType]?: number[] }
          const next = emptySets()
          ;(['destination','hebergement','article','guide'] as FavType[]).forEach((t) => {
            const arr = parsed[t] || []
            next[t] = new Set(arr)
          })
          this.items = next
        }
      } catch {}
      this.loaded = true
    },
    save() {
      if (useAuthStore().isAuthenticated) return
      try {
        const obj: Record<string, number[]> = {}
        ;(['destination','hebergement','article','guide'] as FavType[]).forEach((t) => {
          obj[t] = Array.from(this.items[t])
        })
        localStorage.setItem(LOCAL_KEY, JSON.stringify(obj))
      } catch {}
    },
    isFav(type: FavType, id: number) {
      return this.items[type]?.has(id) || false
    },
    remember(type: FavType, id: number, entity: any) {
      if (entity) this.entities[type][id] = entity
    },
    async toggle(type: FavType, id: number, entity?: any) {
      const wasFav = this.isFav(type, id)
      if (wasFav) this.items[type].delete(id)
      else this.items[type].add(id)
      if (entity) this.remember(type, id, entity)
      this.save()

      const auth = useAuthStore()
      const owner = auth.user?.id
      if (!owner) return
      try {
        if (wasFav) await removeFavorite(type, id)
        else await addFavorite(type, id)
      } catch {
        if (auth.user?.id !== owner) return
        if (wasFav) this.items[type].add(id)
        else this.items[type].delete(id)
      }
    },
    async syncOnLogin() {
      const auth = useAuthStore()
      const owner = auth.user?.id
      if (!owner) return
      this.$reset()
      const pendingKey = LOCAL_KEY + ':pending:' + owner
      this.load(pendingKey)
      const guest = this.items
      this.items = emptySets()
      this.load()
      for (const type of Object.keys(guest) as FavType[]) {
        for (const id of this.items[type]) guest[type].add(id)
      }
      this.items = emptySets()
      const persistPending = () => {
        try {
          const entries = Object.entries(guest).map(([type, ids]) => [type, Array.from(ids)] as const)
          if (entries.some(([, ids]) => ids.length)) localStorage.setItem(pendingKey, JSON.stringify(Object.fromEntries(entries)))
          else localStorage.removeItem(pendingKey)
        } catch {}
      }
      persistPending()
      try { localStorage.removeItem(LOCAL_KEY) } catch {}
      try {
        const { data } = await getFavorites()
        if (auth.user?.id !== owner) return
        for (const type of Object.keys(guest) as FavType[]) {
          for (const id of data[type] || []) this.items[type].add(id)
        }
        for (const type of Object.keys(guest) as FavType[]) {
          for (const id of guest[type]) {
            if (auth.user?.id !== owner) return
            if (!this.isFav(type, id)) await this.toggle(type, id)
            if (auth.user?.id !== owner) return
            if (this.isFav(type, id)) {
              guest[type].delete(id)
              persistPending()
            }
          }
        }
      } catch {
        if (auth.user?.id === owner) this.usingServer = false
      }
    },
    onLogout() {
      this.$reset()
      this.load()
    }
  }
})
