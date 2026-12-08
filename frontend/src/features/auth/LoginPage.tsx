import { useState, type FormEvent } from 'react'
import { Link, useLocation } from 'react-router'
import { useLogin } from '@/api/auth'
import { fieldError, formErrorSummary } from '@/api/formErrors'
import { FormField } from '@/components/FormField'
import { Notice } from '@/components/Notice'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { AuthLayout } from './AuthLayout'
import { readAuthLocationState } from './locationState'

const FIELDS = ['email', 'password'] as const

export function LoginPage() {
  const login = useLogin()
  const { notice } = readAuthLocationState(useLocation().state)
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [remember, setRemember] = useState(false)

  const summary = formErrorSummary(login.error, FIELDS)

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    login.mutate({ email, password, remember })
  }

  return (
    <AuthLayout
      pageTitle="Log in"
      heading="Log in to DueDesk"
      footer={
        <>
          New to DueDesk?{' '}
          <Link to="/signup" className="font-medium text-link hover:underline">
            Create a workspace
          </Link>
        </>
      }
    >
      <form noValidate onSubmit={handleSubmit} className="space-y-4">
        {notice && !login.error && <Notice tone="success">{notice}</Notice>}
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
          error={fieldError(login.error, 'email')}
        />
        <FormField
          id="password"
          label="Password"
          type="password"
          autoComplete="current-password"
          required
          value={password}
          onChange={(event) => setPassword(event.target.value)}
          error={fieldError(login.error, 'password')}
          labelAside={
            <Link to="/forgot-password" className="text-xs text-link hover:underline">
              Forgot password?
            </Link>
          }
        />
        <div className="flex items-center gap-2">
          <Checkbox id="remember" checked={remember} onCheckedChange={(checked) => setRemember(checked === true)} />
          <Label htmlFor="remember" className="font-normal">
            Stay logged in on this device
          </Label>
        </div>

        <Button type="submit" size="lg" className="w-full" disabled={login.isPending}>
          {login.isPending ? 'Logging in…' : 'Log in'}
        </Button>
      </form>
    </AuthLayout>
  )
}
