import api from '@/lib/api'
import type { MessageThread, Message } from '@/types/business'

export async function listThreads(): Promise<MessageThread[]> {
  const res = await api.get('/messages/threads')
  const d = res.data
  if (Array.isArray(d?.data?.data)) return d.data.data
  if (Array.isArray(d?.data)) return d.data
  return d
}

export async function listMessages(threadId: number): Promise<Message[]> {
  const res = await api.get(`/messages/threads/${threadId}`)
  return res.data?.data?.messages || []
}

export async function sendMessage(threadId: number, body: string): Promise<Message> {
  const res = await api.post(`/messages/threads/${threadId}`, { body })
  return res.data.data
}

export async function createThread(payload: {
  subject: string
  provider_id: number
  booking_id?: number
  offering_id?: number
  initial_message: string
}): Promise<MessageThread> {
  const res = await api.post('/messages/threads', payload)
  return res.data.data
}
