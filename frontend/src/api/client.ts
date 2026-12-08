import type { components } from './schema'

type ErrorBody = components['schemas']['Error']
type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'

export interface RequestOptions {
  method?: Method
  body?: unknown
  signal?: AbortSignal
}

const API_PREFIX = '/api/v1'
const CSRF_COOKIE_URL = '/sanctum/csrf-cookie'
const XSRF_COOKIE = 'XSRF-TOKEN'

export class ApiError extends Error {
  readonly status: number
  readonly errors: Record<string, string[]>
  readonly retryAfter: number | null

  constructor(status: number, message: string, errors: Record<string, string[]> = {}, retryAfter: number | null = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
    this.retryAfter = retryAfter
  }

  /** First server validation message for a field, if any. */
  fieldError(field: string): string | undefined {
    return this.errors[field]?.[0]
  }
}

function readXsrfToken(): string | null {
  const prefix = `${XSRF_COOKIE}=`
  const cookie = document.cookie.split('; ').find((part) => part.startsWith(prefix))

  return cookie ? decodeURIComponent(cookie.slice(prefix.length)) : null
}

async function toApiError(response: Response): Promise<ApiError> {
  const retryAfterHeader = response.headers.get('Retry-After')
  const retryAfter = retryAfterHeader === null ? null : Number.parseInt(retryAfterHeader, 10)
  const body = (await response.json().catch(() => null)) as Partial<ErrorBody> | null

  return new ApiError(
    response.status,
    body?.message || `The server returned an error (${response.status}). Try again in a moment.`,
    body?.errors ?? {},
    Number.isNaN(retryAfter) ? null : retryAfter,
  )
}

async function send(url: string, init: RequestInit): Promise<Response> {
  try {
    return await fetch(url, { credentials: 'same-origin', ...init })
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw error
    }
    throw new ApiError(0, 'Could not reach DueDesk. Check your connection and try again.')
  }
}

async function refreshCsrfCookie(): Promise<void> {
  const response = await send(CSRF_COOKIE_URL, { headers: { Accept: 'application/json' } })
  if (!response.ok) {
    throw await toApiError(response)
  }
}

function sendApiRequest(path: string, method: Method, options: RequestOptions): Promise<Response> {
  const headers = new Headers({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' })
  const xsrfToken = readXsrfToken()

  if (options.body !== undefined) {
    headers.set('Content-Type', 'application/json')
  }
  if (method !== 'GET' && xsrfToken !== null) {
    headers.set('X-XSRF-TOKEN', xsrfToken)
  }

  return send(`${API_PREFIX}${path}`, {
    method,
    headers,
    body: options.body === undefined ? undefined : JSON.stringify(options.body),
    signal: options.signal,
  })
}

/**
 * Calls the DueDesk API with the Sanctum session cookie. Write requests get a CSRF
 * token first, and are retried once with a fresh token if the server rejects it (419).
 * Non-2xx responses throw an ApiError. 204 responses resolve to undefined.
 */
export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const method = options.method ?? 'GET'
  const isWrite = method !== 'GET'

  if (isWrite && readXsrfToken() === null) {
    await refreshCsrfCookie()
  }

  let response = await sendApiRequest(path, method, options)

  if (isWrite && response.status === 419) {
    await refreshCsrfCookie()
    response = await sendApiRequest(path, method, options)
  }

  if (!response.ok) {
    throw await toApiError(response)
  }

  if (response.status === 204) {
    return undefined as T
  }

  return (await response.json()) as T
}
