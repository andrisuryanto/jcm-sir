import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"
import {
  AlertTriangle,
  CheckCircle2,
  Info,
  X,
  XCircle,
  type LucideIcon,
} from "lucide-react"
import { cn } from "cn"

const alertVariants = cva(
  "group/alert relative grid w-full items-start gap-x-3 gap-y-0.5 rounded-lg border px-4 py-3 text-left text-sm has-data-[slot=alert-action]:relative has-data-[slot=alert-action]:pr-18 has-data-[slot=alert-icon]:grid-cols-[auto_1fr]",
  {
    variants: {
      variant: {
        default: "bg-card text-card-foreground",
        destructive:
          "border-destructive/30 bg-destructive/5 text-destructive *:data-[slot=alert-description]:text-destructive/90 dark:bg-destructive/10",
        success:
          "border-success/30 bg-success/10 text-card-foreground *:data-[slot=alert-title]:text-success",
        warning:
          "border-warning/30 bg-warning/10 text-card-foreground *:data-[slot=alert-title]:text-warning",
        danger:
          "border-destructive/40 bg-destructive/10 text-card-foreground *:data-[slot=alert-title]:text-destructive",
        info: "border-info/30 bg-info/10 text-card-foreground *:data-[slot=alert-title]:text-info",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  }
)

const alertIconVariants = cva(
  "row-span-2 flex size-8 shrink-0 translate-y-0.5 items-center justify-center rounded-full [&>svg]:size-4",
  {
    variants: {
      variant: {
        default: "bg-muted text-muted-foreground",
        destructive: "bg-destructive/15 text-destructive",
        success: "bg-success/15 text-success",
        warning: "bg-warning/15 text-warning",
        danger: "bg-destructive/15 text-destructive",
        info: "bg-info/15 text-info",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  }
)

// Icon bawaan per variant — override lewat prop `icon`, atau matikan dengan `icon={null}`
const defaultAlertIcons: Record<
  NonNullable<VariantProps<typeof alertVariants>["variant"]>,
  LucideIcon
> = {
  default: Info,
  destructive: XCircle,
  success: CheckCircle2,
  warning: AlertTriangle,
  danger: XCircle,
  info: Info,
}

interface AlertProps
  extends React.ComponentProps<"div">, VariantProps<typeof alertVariants> {
  icon?: LucideIcon | null
  /** Gunakan saat Alert hanya punya AlertDescription tanpa AlertTitle,
   *  agar icon tetap vertically centered dan tidak terdorong ke atas. */
  singleLine?: boolean
}

function Alert({
  className,
  variant,
  icon,
  singleLine,
  children,
  ...props
}: AlertProps) {
  const resolvedVariant = variant ?? "default"
  const Icon =
    icon === null ? null : (icon ?? defaultAlertIcons[resolvedVariant])

  return (
    <div
      data-slot="alert"
      role="alert"
      className={cn(
        alertVariants({ variant }),
        singleLine && "items-center",
        className
      )}
      {...props}
    >
      {Icon && (
        <span
          data-slot="alert-icon"
          className={cn(
            alertIconVariants({ variant: resolvedVariant }),
            singleLine && "row-span-1 translate-y-0"
          )}
        >
          <Icon />
        </span>
      )}
      {children}
    </div>
  )
}

function AlertTitle({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="alert-title"
      className={cn(
        "font-medium group-has-data-[slot=alert-icon]/alert:col-start-2 [&_a]:underline [&_a]:underline-offset-3 [&_a]:hover:text-foreground",
        className
      )}
      {...props}
    />
  )
}

function AlertDescription({
  className,
  ...props
}: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="alert-description"
      className={cn(
        "text-sm text-balance text-muted-foreground md:text-pretty [&_a]:underline [&_a]:underline-offset-3 [&_a]:hover:text-foreground [&_p:not(:last-child)]:mb-4",
        className
      )}
      {...props}
    />
  )
}

function AlertAction({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="alert-action"
      className={cn("absolute top-2.5 right-3", className)}
      {...props}
    />
  )
}

export { Alert, AlertTitle, AlertDescription, AlertAction, alertVariants }
