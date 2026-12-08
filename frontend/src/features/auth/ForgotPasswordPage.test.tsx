import { fireEvent, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { jsonResponse, mockApi } from '@/test/api'
import { renderApp } from '@/test/renderApp'

const unauthenticated = () => jsonResponse(401, { message: 'Unauthenticated.' })

describe('ForgotPasswordPage', () => {
  it('confirms the request without saying whether the account exists', async () => {
    const api = mockApi({
      'GET /me': unauthenticated(),
      'POST /auth/forgot-password': jsonResponse(200, {
        message: 'If an account exists for that email, a reset link has been sent.',
      }),
    })

    renderApp('/forgot-password')
    fireEvent.change(await screen.findByLabelText('Email'), { target: { value: 'lena@acme.com' } })
    fireEvent.click(screen.getByRole('button', { name: 'Send reset link' }))

    expect(await screen.findByRole('heading', { name: 'Check your email' })).toBeInTheDocument()
    expect(screen.getByText(/If lena@acme\.com has a DueDesk account/)).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Back to log in' })).toHaveAttribute('href', '/login')
    expect(api.bodiesSentTo('POST /auth/forgot-password')).toEqual([{ email: 'lena@acme.com' }])
  })

  it('shows a validation error next to the email field', async () => {
    mockApi({
      'GET /me': unauthenticated(),
      'POST /auth/forgot-password': jsonResponse(422, {
        message: 'The email field must be a valid email address.',
        errors: { email: ['The email field must be a valid email address.'] },
      }),
    })

    renderApp('/forgot-password')
    fireEvent.change(await screen.findByLabelText('Email'), { target: { value: 'lena' } })
    fireEvent.click(screen.getByRole('button', { name: 'Send reset link' }))

    expect(await screen.findByText('The email field must be a valid email address.')).toBeInTheDocument()
    expect(screen.getByLabelText('Email')).toHaveAttribute('aria-invalid', 'true')
  })
})
