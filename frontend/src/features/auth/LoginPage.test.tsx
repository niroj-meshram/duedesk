import { fireEvent, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { jsonResponse, mockApi } from '@/test/api'
import { aMe } from '@/test/fixtures'
import { renderApp } from '@/test/renderApp'

const unauthenticated = () => jsonResponse(401, { message: 'Unauthenticated.' })

function fillIn(email: string, password: string) {
  fireEvent.change(screen.getByLabelText('Email'), { target: { value: email } })
  fireEvent.change(screen.getByLabelText('Password'), { target: { value: password } })
}

describe('LoginPage', () => {
  it('logs in and opens the page the user first asked for', async () => {
    const api = mockApi({
      'GET /me': unauthenticated(),
      'POST /auth/login': jsonResponse(200, { data: aMe() }),
    })

    const { router } = renderApp('/')
    await screen.findByRole('heading', { name: 'Log in to DueDesk' })
    fillIn('lena@acme.com', 'secret-password')
    fireEvent.click(screen.getByRole('checkbox', { name: 'Stay logged in on this device' }))
    fireEvent.click(screen.getByRole('button', { name: 'Log in' }))

    expect(await screen.findByText('Acme Analytics')).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/')
    expect(api.bodiesSentTo('POST /auth/login')).toEqual([
      { email: 'lena@acme.com', password: 'secret-password', remember: true },
    ])
  })

  it('shows the server error next to the email field', async () => {
    mockApi({
      'GET /me': unauthenticated(),
      'POST /auth/login': jsonResponse(422, {
        message: 'These credentials do not match our records.',
        errors: { email: ['These credentials do not match our records.'] },
      }),
    })

    renderApp('/login')
    await screen.findByRole('heading', { name: 'Log in to DueDesk' })
    fillIn('lena@acme.com', 'wrong')
    fireEvent.click(screen.getByRole('button', { name: 'Log in' }))

    const email = screen.getByLabelText('Email')
    expect(await screen.findByText('These credentials do not match our records.')).toBeInTheDocument()
    expect(email).toHaveAttribute('aria-invalid', 'true')
    expect(email).toHaveAccessibleDescription('These credentials do not match our records.')
  })

  it('tells the user how long to wait when rate limited', async () => {
    mockApi({
      'GET /me': unauthenticated(),
      'POST /auth/login': jsonResponse(429, { message: 'Too Many Attempts.' }, { 'Retry-After': '42' }),
    })

    renderApp('/login')
    await screen.findByRole('heading', { name: 'Log in to DueDesk' })
    fillIn('lena@acme.com', 'secret-password')
    fireEvent.click(screen.getByRole('button', { name: 'Log in' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Too many attempts. Try again in 42 seconds.')
  })

  it('links to password reset and sign up', async () => {
    mockApi({ 'GET /me': unauthenticated() })

    renderApp('/login')

    expect(await screen.findByRole('link', { name: 'Forgot password?' })).toHaveAttribute('href', '/forgot-password')
    expect(screen.getByRole('link', { name: 'Create a workspace' })).toHaveAttribute('href', '/signup')
  })
})
