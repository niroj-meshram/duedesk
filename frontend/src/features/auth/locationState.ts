/** Router state passed between auth pages. */
export interface AuthLocationState {
  /** Where to return after logging in. */
  from?: string
  /** A confirmation to show on the login page, such as after a password reset. */
  notice?: string
}

export function readAuthLocationState(state: unknown): AuthLocationState {
  if (typeof state !== 'object' || state === null) {
    return {}
  }

  const { from, notice } = state as Record<string, unknown>

  return {
    from: typeof from === 'string' && from.startsWith('/') ? from : undefined,
    notice: typeof notice === 'string' ? notice : undefined,
  }
}
