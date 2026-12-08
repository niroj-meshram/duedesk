import { ApiError } from './client'

/** The server's first validation message for a form field, if any. */
export function fieldError(error: unknown, field: string): string | undefined {
  return error instanceof ApiError ? error.fieldError(field) : undefined
}

/**
 * The message to show above a form, or null when every problem is already shown
 * next to one of the form's own fields.
 */
export function formErrorSummary(error: unknown, fields: readonly string[]): string | null {
  if (error === null || error === undefined) {
    return null
  }

  if (!(error instanceof ApiError)) {
    return 'Something went wrong. Try again.'
  }

  if (error.status === 429) {
    if (error.retryAfter === null) {
      return 'Too many attempts. Wait a minute and try again.'
    }
    return `Too many attempts. Try again in ${error.retryAfter} ${error.retryAfter === 1 ? 'second' : 'seconds'}.`
  }

  const errorFields = Object.keys(error.errors)
  if (error.status === 422 && errorFields.length > 0 && errorFields.every((field) => fields.includes(field))) {
    return null
  }

  return error.message
}
