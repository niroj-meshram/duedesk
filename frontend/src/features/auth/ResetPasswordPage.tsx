import { useState, type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router'
import { useResetPassword } from '@/api/auth'
import { fieldError, formErrorSummary } from '@/api/formErrors'
import { FormField } from '@/components/FormField'
import { Notice } from '@/components/Notice'
import { Button } from '@/components/ui/button'
import { buttonVariants } from '@/components/ui/button-variants'
import { AuthLayout } from './AuthLayout'
import type { AuthLocationState } from './locationState'

const FIELDS = ['password', 'password_confirmation'] as const

const requestNewLink = (
  <Link to="/forgot-password" className="font-medium underline">
    Request a new link
  </Link>
)

export function ResetPasswordPage() {
  const [searchParams] = useSearchParams()
  const token = searchParams.get('token')
  const email = searchParams.get('email')

  if (!token || !email) {
    return (
      <AuthLayout
        pageTitle="Reset link incomplete"
        heading="This reset link is incomplete"
        description="Copy the whole link from the email, or request a new one."
      >
        <Link to="/forgot-password" className={buttonVariants({ variant: 'secondary', size: 'lg' })}>
          Request a new link
        </Link>
      </AuthLayout>
    )
  }

  return <ResetPasswordForm token={token} email={email} />
}

function ResetPasswordForm({ token, email }: { token: string; email: string }) {
  const resetPassword = useResetPassword()
  const navigate = useNavigate()
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')

  // The server reports a bad, used or expired token on the email field, which this form does not show.
  const linkInvalid = fieldError(resetPassword.error, 'email') !== undefined
  const summary = linkInvalid ? null : formErrorSummary(resetPassword.error, FIELDS)

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    resetPassword.mutate(
      { token, email, password, password_confirmation: passwordConfirmation },
      {
        onSuccess: () => {
          const state: AuthLocationState = { notice: 'Your password has been reset. Log in with your new password.' }
          void navigate('/login', { replace: true, state })
        },
      },
    )
  }

  return (
    <AuthLayout
      pageTitle="Set a new password"
      heading="Set a new password"
      description={
        <>
          For <span className="font-medium text-foreground">{email}</span>
        </>
      }
    >
      <form noValidate onSubmit={handleSubmit} className="space-y-4">
        {linkInvalid && <Notice tone="danger">This reset link is invalid or has expired. {requestNewLink}</Notice>}
        {summary && <Notice tone="danger">{summary}</Notice>}

        <FormField
          id="password"
          label="New password"
          type="password"
          autoComplete="new-password"
          autoFocus
          required
          value={password}
          onChange={(event) => setPassword(event.target.value)}
          error={fieldError(resetPassword.error, 'password')}
          hint="At least 8 characters."
        />
        <FormField
          id="password_confirmation"
          label="Confirm new password"
          type="password"
          autoComplete="new-password"
          required
          value={passwordConfirmation}
          onChange={(event) => setPasswordConfirmation(event.target.value)}
          error={fieldError(resetPassword.error, 'password_confirmation')}
        />

        <Button type="submit" size="lg" className="w-full" disabled={resetPassword.isPending}>
          {resetPassword.isPending ? 'Saving…' : 'Set new password'}
        </Button>
      </form>
    </AuthLayout>
  )
}
