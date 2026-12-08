import { useLogout, useMe } from '@/api/auth'
import { Wordmark } from '@/components/Wordmark'
import { Button } from '@/components/ui/button'

/** Signed-in landing page until the inbox exists. */
export function HomePage() {
  const { data: me } = useMe()
  const logout = useLogout()

  if (!me) {
    return null
  }

  return (
    <div className="min-h-screen">
      <title>DueDesk</title>
      <header className="flex h-12 items-center justify-between gap-4 border-b border-border bg-surface px-4">
        <div className="flex min-w-0 items-center gap-2">
          <Wordmark />
          <span aria-hidden="true" className="text-input">
            /
          </span>
          <span className="truncate font-medium">{me.workspace.name}</span>
        </div>
        <div className="flex items-center gap-3">
          {logout.isError && <span className="text-xs text-danger">Couldn’t log out. Try again.</span>}
          <span className="hidden text-muted-foreground sm:inline">
            {me.name} · {me.role_label}
          </span>
          <Button variant="secondary" size="sm" onClick={() => logout.mutate()} disabled={logout.isPending}>
            Log out
          </Button>
        </div>
      </header>
      <main className="px-4 py-8">
        <h1 className="text-lg font-semibold">Inbox</h1>
        <p className="mt-1 text-muted-foreground">Tickets will appear here once the inbox is built.</p>
      </main>
    </div>
  )
}
