import type { ReactNode } from 'react'
import { cn } from '@/lib/utils'

const tones = {
  danger: 'border-danger/30 bg-danger-subtle text-danger',
  success: 'border-success/30 bg-success-subtle text-success',
} as const

type NoticeProps = {
  tone: keyof typeof tones
  children: ReactNode
  className?: string
}

/** A short message above a form. Errors are announced at once; confirmations politely. */
export function Notice({ tone, children, className }: NoticeProps) {
  return (
    <div
      role={tone === 'danger' ? 'alert' : 'status'}
      className={cn('rounded-md border px-3 py-2 text-sm', tones[tone], className)}
    >
      {children}
    </div>
  )
}
