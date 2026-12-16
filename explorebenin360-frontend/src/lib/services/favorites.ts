import api from "@/lib/api"
import type { Place, Accommodation, Article, Guide } from '@/types/content'

export type Favorites = {
  places: Place[]
  accommodations: Accommodation[]
  articles: Article[]
  guides: Guide[]
}

export async function fetchFavorites(): Promise<Favorites> {
  return (await api.get('/favorites', { params: { include: 'items' } })).data.items
}
