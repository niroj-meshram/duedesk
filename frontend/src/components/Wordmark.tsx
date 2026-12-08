import { cn } from '@/lib/utils'

export function Wordmark({ className }: { className?: string }) {
  return (
    <span className={cn('inline-flex items-center gap-2 font-semibold tracking-tight text-foreground', className)}>
      <span aria-hidden="true" className="grid size-5 place-items-center rounded-sm bg-primary font-mono text-[11px] text-primary-foreground">
        D
      </span>
      DueDesk
    </span>
  )
}
