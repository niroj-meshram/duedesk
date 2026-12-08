import { describe, expect, it } from 'vitest'
import { ApiError } from './client'
import { fieldError, formErrorSummary } from './formErrors'

describe('formErrorSummary', () => {
  it('returns nothing when there is no error', () => {
    expect(formErrorSummary(null, ['email'])).toBeNull()
  })

  it('leaves validation errors to the fields that show them', () => {
    const error = new ApiError(422, 'Invalid.', { email: ['Taken.'] })

    expect(formErrorSummary(error, ['email', 'password'])).toBeNull()
  })

  it('summarises validation errors for fields the form does not have', () => {
    const error = new ApiError(422, 'The timezone is invalid.', { timezone: ['Invalid.'] })

    expect(formErrorSummary(error, ['email'])).toBe('The timezone is invalid.')
  })

  it('says how long to wait when rate limited', () => {
    expect(formErrorSummary(new ApiError(429, 'Too Many Attempts.', {}, 30), [])).toBe(
      'Too many attempts. Try again in 30 seconds.',
    )
    expect(formErrorSummary(new ApiError(429, 'Too Many Attempts.', {}, 1), [])).toBe(
      'Too many attempts. Try again in 1 second.',
    )
    expect(formErrorSummary(new ApiError(429, 'Too Many Attempts.'), [])).toBe(
      'Too many attempts. Wait a minute and try again.',
    )
  })

  it('shows the server message for other API errors and a generic one otherwise', () => {
    expect(formErrorSummary(new ApiError(0, 'Could not reach DueDesk.'), [])).toBe('Could not reach DueDesk.')
    expect(formErrorSummary(new Error('boom'), [])).toBe('Something went wrong. Try again.')
  })
})

describe('fieldError', () => {
  it('reads the first message for a field from an ApiError only', () => {
    expect(fieldError(new ApiError(422, 'Invalid.', { email: ['Taken.', 'Other.'] }), 'email')).toBe('Taken.')
    expect(fieldError(new Error('boom'), 'email')).toBeUndefined()
  })
})
