import { useHealth } from '../../api/health'

export function HomePage() {
  const { data, isPending, isError, error } = useHealth()

  return (
    <main style={{ padding: '2rem' }}>
      <h1>DueDesk</h1>
      <p>API health</p>
      {isPending && <p role="status">Checking…</p>}
      {isError && <p role="alert">API unreachable: {error.message}</p>}
      {data && <p role="status">Status: {data.status}</p>}
    </main>
  )
}
