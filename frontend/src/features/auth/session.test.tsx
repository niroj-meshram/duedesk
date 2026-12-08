import { fireEvent, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { jsonResponse, mockApi } from '@/test/api'
import { aMe } from '@/test/fixtures'
import { renderApp } from '@/test/renderApp'

const unauthenticated = () => jsonResponse(401, { message: 'Unauthenticated.' })

describe('session', () => {
  it('sends a visitor without a session to the login page', async () => {
    mockApi({ 'GET /me': unauthenticated() })

    const { router } = renderApp('/')

    expect(await screen.findByRole('heading', { name: 'Log in to DueDesk' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/login')
  })

  it('sends a logged-in user from the login page to the app', async () => {
    mockApi({ 'GET /me': jsonResponse(200, { data: aMe() }) })

    const { router } = renderApp('/login')

    expect(await screen.findByText('Acme Analytics')).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/')
  })

  it('shows an error with a retry button when the session check fails', async () => {
    mockApi({ 'GET /me': jsonResponse(503, { message: 'Service Unavailable' }) })

    renderApp('/')

    expect(await screen.findByRole('alert')).toHaveTextContent('We couldn’t load DueDesk')
    expect(screen.getByRole('button', { name: 'Try again' })).toBeInTheDocument()
  })

  it('logs out and returns to the login page', async () => {
    mockApi({
      'GET /me': jsonResponse(200, { data: aMe() }),
      'POST /auth/logout': new Response(null, { status: 204 }),
    })

    const { router } = renderApp('/')
    fireEvent.click(await screen.findByRole('button', { name: 'Log out' }))

    expect(await screen.findByRole('heading', { name: 'Log in to DueDesk' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/login')
  })
})
