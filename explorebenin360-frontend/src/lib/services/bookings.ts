import api from '@/lib/api'
import type { Booking, BookingStatus } from '@/types/business'

export async function travelerBookings(): Promise<Booking[]> {
  const res = await api.get('/bookings')
  const d = res.data
  if (Array.isArray(d?.data?.data)) return d.data.data
  if (Array.isArray(d?.data)) return d.data
  return d
}

export async function providerBookingsService(params: { status?: string; from?: string; to?: string } = {}): Promise<Booking[]> {
  const res = await api.get('/provider/bookings', { params })
  const d = res.data
  if (Array.isArray(d?.data?.data)) return d.data.data
  if (Array.isArray(d?.data)) return d.data
  return d
}

export async function adminBookingsService(params: { status?: string; from?: string; to?: string } = {}): Promise<Booking[]> {
  const res = await api.get('/admin/bookings', { params })
  const d = res.data
  if (Array.isArray(d?.data?.data)) return d.data.data
  if (Array.isArray(d?.data)) return d.data
  return d
}

export async function fetchBookingService(id: number): Promise<Booking> {
  const res = await api.get(`/bookings/${id}`)
  return res.data.data
}

export async function cancelBookingService(id: number): Promise<void> {
  await api.post(`/bookings/${id}/cancel`)
}

export async function adminUpdateBookingStatus(id: number, status: BookingStatus): Promise<void> {
  await api.patch(`/admin/bookings/${id}`, { status })
}

export async function providerUpdateBookingStatus(id: number, status: Extract<BookingStatus, 'authorized'|'cancelled'>): Promise<void> {
  await api.patch(`/provider/bookings/${id}`, { status })
}
