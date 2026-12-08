import { Link } from 'react-router'
import { buttonVariants } from '@/components/ui/button-variants'

export function NotFoundPage() {
  return (
    <main className="mx-auto max-w-md px-6 py-24">
      <p className="font-mono text-xs text-muted-foreground">404</p>
      <h1 className="mt-2 text-lg font-semibold">This page doesn’t exist</h1>
      <p className="mt-1 text-muted-foreground">
        The link may be broken, or the page may have moved.
      </p>
      <Link to="/" className={buttonVariants({ variant: 'secondary', className: 'mt-6' })}>
        Go to DueDesk
      </Link>
    </main>
  )
}
