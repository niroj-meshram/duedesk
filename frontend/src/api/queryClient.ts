import { QueryClient } from '@tanstack/react-query'
import { ApiError } from './client'

const MAX_QUERY_RETRIES = 2

/** Client errors (4xx) will not change on retry, so only network and server errors are retried. */
export function shouldRetryQuery(failureCount: number, error: unknown): boolean {
  if (error instanceof ApiError && error.status >= 400 && error.status < 500) {
    return false
  }

  return failureCount < MAX_QUERY_RETRIES
}

export function createQueryClient(): QueryClient {
  return new QueryClient({
    defaultOptions: {
      queries: { retry: shouldRetryQuery },
    },
  })
}
