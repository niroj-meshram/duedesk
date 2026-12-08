import { Button } from '@/components/ui/button'

export function SessionLoading() {
  return (
    <div className="grid min-h-screen place-items-center">
      <p role="status" className="text-muted-foreground">
        Loading DueDesk…
      </p>
    </div>
  )
}

type SessionErrorProps = {
  message: string
  onRetry: () => void
  retrying: boolean
}

export function SessionError({ message, onRetry, retrying }: SessionErrorProps) {
  return (
    <div className="grid min-h-screen place-items-center px-4">
      <div role="alert" className="max-w-sm">
        <h1 className="font-semibold">We couldn’t load DueDesk</h1>
        <p className="mt-1 text-muted-foreground">{message}</p>
        <Button variant="secondary" className="mt-4" onClick={onRetry} disabled={retrying}>
          {retrying ? 'Trying again…' : 'Try again'}
        </Button>
      </div>
    </div>
  )
}
