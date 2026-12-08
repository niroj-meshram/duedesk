import { describe, expect, it } from 'vitest'
import { ApiError } from './client'
import { shouldRetryQuery } from './queryClient'

describe('shouldRetryQuery', () => {
  it('does not retry client errors', () => {
    expect(shouldRetryQuery(0, new ApiError(401, 'Unauthenticated.'))).toBe(false)
    expect(shouldRetryQuery(0, new ApiError(404, 'Not found.'))).toBe(false)
  })

  it('retries network and server errors up to twice', () => {
    expect(shouldRetryQuery(0, new ApiError(0, 'Offline'))).toBe(true)
    expect(shouldRetryQuery(1, new ApiError(503, 'Unavailable'))).toBe(true)
    expect(shouldRetryQuery(2, new ApiError(503, 'Unavailable'))).toBe(false)
  })
})
