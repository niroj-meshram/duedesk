import { useState, type FormEvent } from 'react'
import { Link } from 'react-router'
import { useRegister } from '@/api/auth'
import { fieldError, formErrorSummary } from '@/api/formErrors'
import { FormField } from '@/components/FormField'
import { Notice } from '@/components/Notice'
import { Button } from '@/components/ui/button'
import { AuthLayout } from './AuthLayout'

const FIELDS = ['name', 'email', 'company_name', 'password', 'password_confirmation'] as const

function browserTimeZone(): string | null {
  return Intl.DateTimeFormat().resolvedOptions().timeZone || null
}

export function SignUpPage() {
  const register = useRegister()
  const [form, setForm] = useState({
    name: '',
    email: '',
    company_name: '',
    password: '',
    password_confirmation: '',
  })

  const summary = formErrorSummary(register.error, FIELDS)

  function update(field: keyof typeof form) {
    return (event: { target: { value: string } }) => setForm((current) => ({ ...current, [field]: event.target.value }))
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    register.mutate({ ...form, timezone: browserTimeZone() })
  }

  return (
    <AuthLayout
      pageTitle="Sign up"
      heading="Create your DueDesk workspace"
      description="You’ll be the workspace owner. Invite your team once you’re in."
      footer={
        <>
          Already have an account?{' '}
          <Link to="/login" className="font-medium text-link hover:underline">
            Log in
          </Link>
        </>
      }
    >
      <form noValidate onSubmit={handleSubmit} className="space-y-4">
        {summary && <Notice tone="danger">{summary}</Notice>}

        <FormField
          id="name"
          label="Your name"
          autoComplete="name"
          autoFocus
          required
          value={form.name}
          onChange={update('name')}
          error={fieldError(register.error, 'name')}
        />
        <FormField
          id="email"
          label="Work email"
          type="email"
          autoComplete="email"
          required
          value={form.email}
          onChange={update('email')}
          error={fieldError(register.error, 'email')}
        />
        <FormField
          id="company_name"
          label="Company name"
          autoComplete="organization"
          required
          value={form.company_name}
          onChange={update('company_name')}
          error={fieldError(register.error, 'company_name')}
          hint="This becomes your workspace name. You can change it later."
        />
        <FormField
          id="password"
          label="Password"
          type="password"
          autoComplete="new-password"
          required
          value={form.password}
          onChange={update('password')}
          error={fieldError(register.error, 'password')}
          hint="At least 8 characters."
        />
        <FormField
          id="password_confirmation"
          label="Confirm password"
          type="password"
          autoComplete="new-password"
          required
          value={form.password_confirmation}
          onChange={update('password_confirmation')}
          error={fieldError(register.error, 'password_confirmation')}
        />

        <Button type="submit" size="lg" className="w-full" disabled={register.isPending}>
          {register.isPending ? 'Creating workspace…' : 'Create workspace'}
        </Button>
      </form>
    </AuthLayout>
  )
}
