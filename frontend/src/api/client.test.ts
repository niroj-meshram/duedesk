import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ApiError, apiRequest } from './client'

const fetchMock = vi.fn<typeof fetch>()

function jsonResponse(status: number, body: unknown, headers: Record<string, string> = {}) {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json', ...headers },
  })
}

function setXsrfCookie(value: string) {
  document.cookie = `XSRF-TOKEN=${encodeURIComponent(value)}; path=/`
}

function clearXsrfCookie() {
  document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/'
}

function requestTo(callIndex: number) {
  const [url, init] = fetchMock.mock.calls[callIndex] ?? []
  return { url, headers: new Headers(init?.headers), init }
}

beforeEach(() => {
  vi.stubGlobal('fetch', fetchMock)
})

afterEach(() => {
  fetchMock.mockReset()
  vi.unstubAllGlobals()
  clearXsrfCookie()
})

describe('apiRequest', () => {
  it('sends GET requests to /api/v1 as JSON with the session cookie', async () => {
    fetchMock.mockResolvedValueOnce(jsonResponse(200, { status: 'ok' }))

    await expect(apiRequest('/health')).resolves.toEqual({ status: 'ok' })

    const { url, headers, init } = requestTo(0)
    expect(url).toBe('/api/v1/health')
    expect(init?.method).toBe('GET')
    expect(init?.credentials).toBe('same-origin')
    expect(headers.get('Accept')).toBe('application/json')
    expect(fetchMock).toHaveBeenCalledTimes(1)
  })

  it('fetches the CSRF cookie before the first write request', async () => {
    fetchMock
      .mockImplementationOnce(async () => {
        setXsrfCookie('token=abc')
        return new Response(null, { status: 204 })
      })
      .mockResolvedValueOnce(jsonResponse(200, { data: { id: 1 } }))

    await apiRequest('/auth/login', { method: 'POST', body: { email: 'a@b.co' } })

    expect(requestTo(0).url).toBe('/sanctum/csrf-cookie')
    const { url, headers, init } = requestTo(1)
    expect(url).toBe('/api/v1/auth/login')
    expect(headers.get('X-XSRF-TOKEN')).toBe('token=abc')
    expect(headers.get('Content-Type')).toBe('application/json')
    expect(init?.body).toBe(JSON.stringify({ email: 'a@b.co' }))
  })

  it('reuses an existing CSRF cookie', async () => {
    setXsrfCookie('existing')
    fetchMock.mockResolvedValueOnce(new Response(null, { status: 204 }))

    await apiRequest('/auth/logout', { method: 'POST' })

    expect(fetchMock).toHaveBeenCalledTimes(1)
    expect(requestTo(0).headers.get('X-XSRF-TOKEN')).toBe('existing')
  })

  it('refreshes the CSRF cookie and retries once when the token has expired', async () => {
    setXsrfCookie('stale')
    fetchMock
      .mockResolvedValueOnce(jsonResponse(419, { message: 'CSRF token mismatch.' }))
      .mockImplementationOnce(async () => {
        setXsrfCookie('fresh')
        return new Response(null, { status: 204 })
      })
      .mockResolvedValueOnce(jsonResponse(200, { message: 'ok' }))

    await expect(apiRequest('/auth/forgot-password', { method: 'POST', body: {} })).resolves.toEqual({
      message: 'ok',
    })

    expect(requestTo(1).url).toBe('/sanctum/csrf-cookie')
    expect(requestTo(2).headers.get('X-XSRF-TOKEN')).toBe('fresh')
  })

  it('gives up after one retry when the token is still rejected', async () => {
    setXsrfCookie('stale')
    fetchMock
      .mockResolvedValueOnce(jsonResponse(419, { message: 'CSRF token mismatch.' }))
      .mockResolvedValueOnce(new Response(null, { status: 204 }))
      .mockResolvedValueOnce(jsonResponse(419, { message: 'CSRF token mismatch.' }))

    await expect(apiRequest('/auth/login', { method: 'POST', body: {} })).rejects.toMatchObject({
      status: 419,
    })
    expect(fetchMock).toHaveBeenCalledTimes(3)
  })

  it('returns undefined for 204 No Content', async () => {
    setXsrfCookie('token')
    fetchMock.mockResolvedValueOnce(new Response(null, { status: 204 }))

    await expect(apiRequest('/auth/logout', { method: 'POST' })).resolves.toBeUndefined()
  })

  it('throws an ApiError with field errors on validation failure', async () => {
    setXsrfCookie('token')
    fetchMock.mockResolvedValueOnce(
      jsonResponse(422, {
        message: 'These credentials do not match our records.',
        errors: { email: ['These credentials do not match our records.'] },
      }),
    )

    const error = await apiRequest('/auth/login', { method: 'POST', body: {} }).catch((e: unknown) => e)

    expect(error).toBeInstanceOf(ApiError)
    const apiError = error as ApiError
    expect(apiError.status).toBe(422)
    expect(apiError.message).toBe('These credentials do not match our records.')
    expect(apiError.fieldError('email')).toBe('These credentials do not match our records.')
    expect(apiError.fieldError('password')).toBeUndefined()
  })

  it('reads Retry-After when rate limited', async () => {
    setXsrfCookie('token')
    fetchMock.mockResolvedValueOnce(
      jsonResponse(429, { message: 'Too Many Attempts.' }, { 'Retry-After': '42' }),
    )

    await expect(apiRequest('/auth/login', { method: 'POST', body: {} })).rejects.toMatchObject({
      status: 429,
      retryAfter: 42,
    })
  })

  it('uses a generic message when the error body is not JSON', async () => {
    fetchMock.mockResolvedValueOnce(new Response('<html>Bad gateway</html>', { status: 502 }))

    await expect(apiRequest('/health')).rejects.toMatchObject({
      status: 502,
      message: 'The server returned an error (502). Try again in a moment.',
      errors: {},
    })
  })

  it('reports a network failure as status 0', async () => {
    fetchMock.mockRejectedValueOnce(new TypeError('Failed to fetch'))

    await expect(apiRequest('/health')).rejects.toMatchObject({
      status: 0,
      message: 'Could not reach DueDesk. Check your connection and try again.',
    })
  })
})
