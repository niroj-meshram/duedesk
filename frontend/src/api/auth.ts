import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ApiError, apiRequest } from './client'
import type { components } from './schema'

type Schemas = components['schemas']

export type Me = Schemas['Me']
export type LoginInput = Schemas['LoginRequest']
export type RegisterInput = Schemas['RegisterRequest']
export type ForgotPasswordInput = Schemas['ForgotPasswordRequest']
export type ResetPasswordInput = Schemas['ResetPasswordRequest']
type Message = Schemas['Message']

export const meQueryKey = ['me'] as const

/** The current user, or null when there is no session. */
async function fetchMe(signal: AbortSignal): Promise<Me | null> {
  try {
    const response = await apiRequest<{ data: Me }>('/me', { signal })
    return response.data
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      return null
    }
    throw error
  }
}

export function useMe() {
  return useQuery({
    queryKey: meQueryKey,
    queryFn: ({ signal }) => fetchMe(signal),
    staleTime: 5 * 60 * 1000,
  })
}

export function useLogin() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (input: LoginInput) => apiRequest<{ data: Me }>('/auth/login', { method: 'POST', body: input }),
    onSuccess: (response) => queryClient.setQueryData(meQueryKey, response.data),
  })
}

export function useRegister() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (input: RegisterInput) => apiRequest<{ data: Me }>('/auth/register', { method: 'POST', body: input }),
    onSuccess: (response) => queryClient.setQueryData(meQueryKey, response.data),
  })
}

export function useLogout() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async () => {
      try {
        await apiRequest<void>('/auth/logout', { method: 'POST' })
      } catch (error) {
        // A session that has already ended is the result logout wants anyway.
        if (!(error instanceof ApiError && error.status === 401)) {
          throw error
        }
      }
    },
    onSuccess: () => {
      queryClient.setQueryData(meQueryKey, null)
      queryClient.removeQueries({ predicate: (query) => query.queryKey[0] !== meQueryKey[0] })
    },
  })
}

export function useForgotPassword() {
  return useMutation({
    mutationFn: (input: ForgotPasswordInput) =>
      apiRequest<Message>('/auth/forgot-password', { method: 'POST', body: input }),
  })
}

export function useResetPassword() {
  return useMutation({
    mutationFn: (input: ResetPasswordInput) =>
      apiRequest<Message>('/auth/reset-password', { method: 'POST', body: input }),
  })
}
