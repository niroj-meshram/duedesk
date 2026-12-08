import { vi } from 'vitest'

type Handler = Response | ((request: { body: unknown }) => Response)

/** Handlers keyed by "METHOD /path", with the path relative to /api/v1. */
export type ApiHandlers = Record<string, Handler>

export function jsonResponse(status: number, body: unknown, headers: Record<string, string> = {}): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json', ...headers },
  })
}

function requestUrl(input: RequestInfo | URL): string {
  if (typeof input === 'string') {
    return input
  }
  return input instanceof URL ? input.pathname : input.url
}

/**
 * Replaces fetch with a fake API. The CSRF cookie endpoint always succeeds. A request
 * with no handler fails the call, which the UI surfaces as an error.
 */
export function mockApi(handlers: ApiHandlers) {
  const requests: Array<{ key: string; body: unknown }> = []

  const fetchMock = vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
    const url = requestUrl(input)

    if (url === '/sanctum/csrf-cookie') {
      document.cookie = 'XSRF-TOKEN=test-token; path=/'
      return new Response(null, { status: 204 })
    }

    const key = `${init?.method ?? 'GET'} ${url.replace(/^\/api\/v1/, '')}`
    const body: unknown = typeof init?.body === 'string' ? JSON.parse(init.body) : undefined
    requests.push({ key, body })

    const handler = handlers[key]
    if (handler === undefined) {
      throw new Error(`No mock API handler for ${key}`)
    }
    return typeof handler === 'function' ? handler({ body }) : handler.clone()
  })

  vi.stubGlobal('fetch', fetchMock)

  return {
    bodiesSentTo: (key: string) => requests.filter((request) => request.key === key).map((request) => request.body),
  }
}
