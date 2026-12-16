import axios from 'axios'
import type { Paginated } from '@/types/pagination'
import type { Place, Accommodation, Guide, Article, Event } from '@/types/content'
import type { PlaceFilters, AccommodationFilters, GuideFilters, ArticleFilters, EventFilters } from '@/types/filters'

const api = axios.create({ 
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
  withCredentials: true
})

// Add CSRF token to all requests
api.interceptors.request.use((config) => {
  // Get CSRF token from meta tag
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
  if (token) {
    config.headers['X-CSRF-TOKEN'] = token
  }
  
  // Also try XSRF token from cookie (Laravel default)
  const xsrfToken = getCookie('XSRF-TOKEN')
  if (xsrfToken) {
    config.headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfToken)
  }
  
  return config
})

// Helper function to get cookie value
function getCookie(name: string): string | null {
  const value = `; ${document.cookie}`
  const parts = value.split(`; ${name}=`)
  if (parts.length === 2) {
    return parts.pop()?.split(';').shift() || null
  }
  return null
}


api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 429) {
      const retryAfter = err.response.headers['retry-after']
      console.warn(`Rate limited. Retry after ${retryAfter} seconds`)
      
      // Afficher un toast/notification à l'utilisateur
      // useNotificationStore().add({
      //   type: 'warning',
      //   message: `Too many requests. Please wait ${retryAfter} seconds.`
      // })
    }
    return Promise.reject(err)
  }
)

const get = async <T>(url: string, params?: Record<string, any>) => {
  // Laravel accepts 0 and 1 for boolean query parameters.
  const query = Object.entries(params ?? {}).map(([k, v]) => [k, typeof v === 'boolean' ? Number(v) : v])
  const { data } = await api.get<T>(url, { params: Object.fromEntries(query) })
  return data
}
const post = async <T>(url: string, body?: any) => {
  const { data } = await api.post<T>(url, body)
  return data
}
const del = async <T>(url: string) => {
  const { data } = await api.delete<T>(url)
  return data
}
const patch = async <T>(url: string, body?: any) => {
  const { data } = await api.patch<T>(url, body)
  return data
}

export const fetchPlaces = (filters: PlaceFilters = {}) => get<Paginated<Place>>('/places', filters)
export const fetchPlace = (slug: string) => get<{ data: Place }>(`/places/${slug}`)
export const fetchPlaceById = (id: number) => get<{ data: Place }>(`/places/${id}`)

export const fetchAccommodations = (filters: AccommodationFilters = {}) => get<Paginated<Accommodation>>('/accommodations', filters)
export const fetchAccommodation = (slug: string) => get<{ data: Accommodation }>(`/accommodations/${slug}`)
export const fetchAccommodationById = (id: number) => get<{ data: Accommodation }>(`/accommodations/${id}`)

export const fetchGuides = (filters: GuideFilters = {}) => get<Paginated<Guide>>('/guides', filters)
export const fetchGuide = (slug: string) => get<{ data: Guide }>(`/guides/${slug}`)
export const fetchGuideById = (id: number) => get<{ data: Guide }>(`/guides/${id}`)

export const fetchArticles = (filters: ArticleFilters = {}) => get<Paginated<Article>>('/articles', filters)
export const fetchArticle = (slug: string) => get<{ data: Article }>(`/articles/${slug}`)
export const fetchArticleById = (id: number) => get<{ data: Article }>(`/articles/${id}`)

export const fetchEvents = (filters: EventFilters = {}) => get<Paginated<Event>>('/events', filters)
export const fetchEvent = (slug: string) => get<{ data: Event }>(`/events/${slug}`)

// Auth
export const apiRegister = (body: { name: string; email: string; password: string; password_confirmation: string }) => post('/auth/register', body)
export const apiLogin = (body: { email: string; password: string }) => post('/auth/login', body)
export const apiLogout = () => post('/auth/logout')
export const apiMe = () => get('/auth/me')

// Offerings & Bookings
export const fetchOfferings = (filters: any = {}) => get('/offerings', filters)
export const fetchOffering = (slug: string) => get(`/offerings/${slug}`)
export const createCheckoutSession = (body: { offering_id: number; start_date: string; end_date?: string; guests?: number }) => post('/checkout/session', body)
export const fetchBooking = (id: number) => get(`/bookings/${id}`)
export const cancelBooking = (id: number) => post(`/bookings/${id}/cancel`)
export const providerBookings = () => get('/provider/bookings')
export const adminBookings = (filters: any = {}) => get('/admin/bookings', filters)
export const adminUpdateBooking = (id: number, body: any) => patch(`/admin/bookings/${id}`, body)

// Favorites (graceful 404 fallback expected by callers)
export const getFavorites = () => get<{ data: { destination: number[]; hebergement: number[]; article: number[]; guide: number[] } }>('/favorites')
export const addFavorite = (type: 'destination'|'hebergement'|'article'|'guide', id: number) => post('/favorites', { type, id })
export const removeFavorite = (type: 'destination'|'hebergement'|'article'|'guide', id: number) => post('/favorites/remove', { type, id })

// Provider Application
export const applyAsProvider = (body: { business_name: string; phone: string; bio: string; kyc_documents?: string[] }) => 
  post('/provider/apply', body)
export const fetchProviderStatus = () => get<{ data: any }>('/provider/status')

// Provider Offerings Management
export const fetchProviderOfferings = (params?: { status?: string }) => 
  get<{ data: any[] }>('/provider/offerings', params)
export const createProviderOffering = (body: any) => post('/provider/offerings', body)
export const fetchProviderOffering = (id: number) => get<{ data: any }>(`/provider/offerings/${id}`)
export const updateProviderOffering = (id: number, body: any) => patch(`/provider/offerings/${id}`, body)
export const deleteProviderOffering = (id: number) => del(`/provider/offerings/${id}`)
export const updateOfferingAvailability = (id: number, availability: any) => 
  patch(`/provider/offerings/${id}/availability`, { availability })

// Provider Analytics
export const fetchProviderAnalytics = () => get<{ data: any }>('/provider/analytics')

// Notifications
export const fetchNotifications = (unreadOnly = false, limit = 20) =>
  get<{ data: any[]; meta: { unread_count: number } }>('/notifications', { unread_only: unreadOnly, limit })

export const markNotificationAsRead = (id: string) =>
  patch(`/notifications/${id}/read`)

export const markAllNotificationsAsRead = () =>
  post('/notifications/mark-all-read')

export const deleteNotification = (id: string) =>
  del(`/notifications/${id}`)

export default api
