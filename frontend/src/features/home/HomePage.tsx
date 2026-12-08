import { useHealth } from '@/api/health'

export function HomePage() {
  const { data, isPending, isError, error } = useHealth()

  return (
    <main className="mx-auto max-w-xl px-6 py-10">
      <h1 className="text-lg font-semibold">DueDesk</h1>
      <p className="mt-1 text-muted-foreground">API health</p>
      <div className="mt-4">
        {isPending && <p role="status">Checking…</p>}
        {isError && (
          <p role="alert" className="text-danger">
            API unreachable: {error.message}
          </p>
        )}
        {data && <p role="status">Status: {data.status}</p>}
      </div>
    </main>
  )
}
