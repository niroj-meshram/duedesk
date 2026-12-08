import { useState, type FormEvent } from 'react'
import { Link } from 'react-router'
import { useForgotPassword } from '@/api/auth'
import { fieldError, formErrorSummary } from '@/api/formErrors'
import { FormField } from '@/components/FormField'
import { Notice } from '@/components/Notice'
import { Button } from '@/components/ui/button'
import { AuthLayout } from './AuthLayout'

const FIELDS = ['email'] as const

const backToLogin = (
  <Link to="/login" className="font-medium text-link hover:underline">
    Back to log in
  </Link>
)

export function ForgotPasswordPage() {
  const forgotPassword = useForgotPassword()
  const [email, setEmail] = useState('')

  const summary = formErrorSummary(forgotPassword.error, FIELDS)

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    forgotPassword.mutate({ email })
  }

  if (forgotPassword.isSuccess) {
    return (
      <AuthLayout
        pageTitle="Check your email"
        heading="Check your email"
        description={`If ${forgotPassword.variables.email} has a DueDesk account, we’ve sent it a link to set a new password. The link works for 60 minutes.`}
        footer={backToLogin}
      />
    )
  }

  return (
    <AuthLayout
      pageTitle="Reset your password"
      heading="Reset your password"
      description="Enter the email you use for DueDesk and we’ll send you a link to set a new password."
      footer={backToLogin}
    >
      <form noValidate onSubmit={handleSubmit} className="space-y-4">
        {summary && <Notice tone="danger">{summary}</Notice>}

        <FormField
          id="email"
          label="Email"
          type="email"
          autoComplete="email"
          autoFocus
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          error={fieldError(forgotPassword.error, 'email')}
        />

        <Button type="submit" size="lg" className="w-full" disabled={forgotPassword.isPending}>
          {forgotPassword.isPending ? 'Sending…' : 'Send reset link'}
        </Button>
      </form>
    </AuthLayout>
  )
}
