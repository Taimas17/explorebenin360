import api from '@/lib/api'
import type { ProviderUser } from '@/types/business'

export async function listProviders(params: { status?: string } = {}): Promise<ProviderUser[]> {
  const res = await api.get('/admin/providers', { params })
  return res.data.data ?? res.data
}

export async function approveProvider(id: number): Promise<void> {
  await api.patch(`/admin/providers/${id}/approve`)
}

export async function rejectProvider(id: number): Promise<void> {
  await api.patch(`/admin/providers/${id}/reject`)
}
