import { useQuery } from '@tanstack/react-query'

// Mirrors GET /api/v1/health. Replace with generated types once docs/openapi.yaml drives them.
export interface HealthResponse {
  status: 'ok'
}

async function fetchHealth(): Promise<HealthResponse> {
  const response = await fetch('/api/v1/health', {
    headers: { Accept: 'application/json' },
  })
  if (!response.ok) {
    throw new Error(`Health check failed with status ${response.status}`)
  }
  return (await response.json()) as HealthResponse
}

export function useHealth() {
  return useQuery({ queryKey: ['health'], queryFn: fetchHealth })
}
