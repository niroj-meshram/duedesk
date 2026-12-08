import { fireEvent, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { jsonResponse, mockApi } from '@/test/api'
import { aMe } from '@/test/fixtures'
import { renderApp } from '@/test/renderApp'

const unauthenticated = () => jsonResponse(401, { message: 'Unauthenticated.' })

function fillInForm() {
  fireEvent.change(screen.getByLabelText('Your name'), { target: { value: 'Lena Fischer' } })
  fireEvent.change(screen.getByLabelText('Work email'), { target: { value: 'lena@acme.com' } })
  fireEvent.change(screen.getByLabelText('Company name'), { target: { value: 'Acme Analytics' } })
  fireEvent.change(screen.getByLabelText('Password'), { target: { value: 'secret-password-123' } })
  fireEvent.change(screen.getByLabelText('Confirm password'), { target: { value: 'secret-password-123' } })
}

describe('SignUpPage', () => {
  it('creates the workspace in the browser time zone and opens the app', async () => {
    const api = mockApi({
      'GET /me': unauthenticated(),
      'POST /auth/register': jsonResponse(201, { data: aMe() }),
    })

    const { router } = renderApp('/signup')
    await screen.findByRole('heading', { name: 'Create your DueDesk workspace' })
    fillInForm()
    fireEvent.click(screen.getByRole('button', { name: 'Create workspace' }))

    expect(await screen.findByText('Acme Analytics')).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/')
    expect(api.bodiesSentTo('POST /auth/register')).toEqual([
      {
        name: 'Lena Fischer',
        email: 'lena@acme.com',
        company_name: 'Acme Analytics',
        password: 'secret-password-123',
        password_confirmation: 'secret-password-123',
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
      },
    ])
  })

  it('shows server errors next to the fields', async () => {
    mockApi({
      'GET /me': unauthenticated(),
      'POST /auth/register': jsonResponse(422, {
        message: 'The email has already been taken.',
        errors: { email: ['The email has already been taken.'] },
      }),
    })

    renderApp('/signup')
    await screen.findByRole('heading', { name: 'Create your DueDesk workspace' })
    fillInForm()
    fireEvent.click(screen.getByRole('button', { name: 'Create workspace' }))

    expect(await screen.findByText('The email has already been taken.')).toBeInTheDocument()
    expect(screen.getByLabelText('Work email')).toHaveAttribute('aria-invalid', 'true')
  })
})
