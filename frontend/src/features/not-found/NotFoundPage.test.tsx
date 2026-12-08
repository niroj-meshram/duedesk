import { render, screen } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { describe, expect, it } from 'vitest'
import { routes } from '@/router'

describe('NotFoundPage', () => {
  it('shows a not-found page with a way back for unknown URLs', () => {
    const router = createMemoryRouter(routes, { initialEntries: ['/no-such-page'] })

    render(<RouterProvider router={router} />)

    expect(screen.getByRole('heading', { name: 'This page doesn’t exist' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Go to DueDesk' })).toHaveAttribute('href', '/')
  })
})
