import { fireEvent, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { jsonResponse, mockApi } from '@/test/api'
import { renderApp } from '@/test/renderApp'

const RESET_URL = '/reset-password?token=abc123&email=lena%40acme.com'
const unauthenticated = () => jsonResponse(401, { message: 'Unauthenticated.' })

function submitNewPassword(password: string, confirmation = password) {
  fireEvent.change(screen.getByLabelText('New password'), { target: { value: password } })
  fireEvent.change(screen.getByLabelText('Confirm new password'), { target: { value: confirmation } })
  fireEvent.click(screen.getByRole('button', { name: 'Set new password' }))
}

describe('ResetPasswordPage', () => {
  it('explains that the link is incomplete when the token is missing', async () => {
    mockApi({})

    renderApp('/reset-password?email=lena%40acme.com')

    expect(await screen.findByRole('heading', { name: 'This reset link is incomplete' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Request a new link' })).toHaveAttribute('href', '/forgot-password')
  })

  it('sets the new password and sends the user to log in', async () => {
    const api = mockApi({
      'GET /me': unauthenticated(),
      'POST /auth/reset-password': jsonResponse(200, { message: 'Your password has been reset.' }),
    })

    const { router } = renderApp(RESET_URL)
    expect(await screen.findByText('lena@acme.com')).toBeInTheDocument()
    submitNewPassword('new-secret-password')

    const notice = await screen.findByText('Your password has been reset. Log in with your new password.')
    expect(notice).toHaveAttribute('role', 'status')
    expect(router.state.location.pathname).toBe('/login')
    expect(api.bodiesSentTo('POST /auth/reset-password')).toEqual([
      {
        token: 'abc123',
        email: 'lena@acme.com',
        password: 'new-secret-password',
        password_confirmation: 'new-secret-password',
      },
    ])
  })

  it('offers a new link when the token is invalid or expired', async () => {
    mockApi({
      'POST /auth/reset-password': jsonResponse(422, {
        message: 'This password reset token is invalid.',
        errors: { email: ['This password reset token is invalid.'] },
      }),
    })

    renderApp(RESET_URL)
    await screen.findByText('lena@acme.com')
    submitNewPassword('new-secret-password')

    expect(await screen.findByRole('alert')).toHaveTextContent('This reset link is invalid or has expired.')
    expect(screen.getByRole('link', { name: 'Request a new link' })).toHaveAttribute('href', '/forgot-password')
  })

  it('shows password errors next to the field', async () => {
    mockApi({
      'POST /auth/reset-password': jsonResponse(422, {
        message: 'The password field confirmation does not match.',
        errors: { password: ['The password field confirmation does not match.'] },
      }),
    })

    renderApp(RESET_URL)
    await screen.findByText('lena@acme.com')
    submitNewPassword('new-secret-password', 'different')

    expect(await screen.findByText('The password field confirmation does not match.')).toBeInTheDocument()
    expect(screen.getByLabelText('New password')).toHaveAttribute('aria-invalid', 'true')
  })
})
