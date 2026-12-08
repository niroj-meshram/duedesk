import type { ReactNode } from 'react'
import { Wordmark } from '@/components/Wordmark'

type AuthLayoutProps = {
  /** Browser tab title, before " · DueDesk". */
  pageTitle: string
  heading: string
  description?: ReactNode
  footer?: ReactNode
  children?: ReactNode
}

export function AuthLayout({ pageTitle, heading, description, footer, children }: AuthLayoutProps) {
  return (
    <div className="min-h-screen px-4 py-12 sm:py-20">
      <title>{`${pageTitle} · DueDesk`}</title>
      <main className="mx-auto w-full max-w-[22rem]">
        <Wordmark />
        <h1 className="mt-10 text-xl font-semibold tracking-tight">{heading}</h1>
        {description && <p className="mt-1.5 text-muted-foreground">{description}</p>}
        {children && <div className="mt-6">{children}</div>}
        {footer && <p className="mt-6 border-t border-border pt-5 text-muted-foreground">{footer}</p>}
      </main>
    </div>
  )
}
