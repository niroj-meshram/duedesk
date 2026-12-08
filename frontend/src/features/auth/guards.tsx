import { Navigate, Outlet, useLocation } from 'react-router'
import { useMe } from '@/api/auth'
import { readAuthLocationState } from './locationState'
import { SessionError, SessionLoading } from './SessionStatus'

/** Renders child routes only with a session; otherwise sends the visitor to log in. */
export function RequireAuth() {
  const { data: me, isPending, isError, error, refetch, isRefetching } = useMe()
  const location = useLocation()

  if (isPending) {
    return <SessionLoading />
  }

  if (isError) {
    return <SessionError message={error.message} onRetry={() => void refetch()} retrying={isRefetching} />
  }

  if (me === null) {
    return <Navigate to="/login" replace state={{ from: `${location.pathname}${location.search}` }} />
  }

  return <Outlet />
}

/** Renders child routes only without a session; a logged-in user goes back into the app. */
export function GuestOnly() {
  const { data: me, isPending } = useMe()
  const location = useLocation()

  if (isPending) {
    return <SessionLoading />
  }

  if (me) {
    return <Navigate to={readAuthLocationState(location.state).from ?? '/'} replace />
  }

  return <Outlet />
}
