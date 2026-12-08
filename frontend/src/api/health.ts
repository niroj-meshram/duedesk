import { useQuery } from '@tanstack/react-query'
import { apiRequest } from './client'
import type { components } from './schema'

export type HealthResponse = components['schemas']['Health']

export function useHealth() {
  return useQuery({
    queryKey: ['health'],
    queryFn: ({ signal }) => apiRequest<HealthResponse>('/health', { signal }),
  })
}
