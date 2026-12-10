import { Badge } from "@/components/ui/badge";
import { cn } from "@/lib/utils";
import type { ApprovalStatus } from "@/types";

export type StatusTone =
    | "warning"
    | "success"
    | "info"
    | "destructive"
    | "muted";

const TONE_DOT_CLASS: Record<StatusTone, string> = {
    warning: "bg-warning",
    success: "bg-success",
    info: "bg-info",
    destructive: "bg-destructive",
    muted: "bg-muted-foreground",
};

export function inspectionStatusTone(status: "open" | "closed"): StatusTone {
    return status === "open" ? "warning" : "success";
}

export function memoStatusTone(status: "open" | "closed"): StatusTone {
    return status === "open" ? "warning" : "success";
}

export function approvalStatusTone(status: ApprovalStatus): StatusTone {
    switch (status) {
        case "draft":
            return "muted";
        case "pending":
            return "info";
        case "approved":
            return "success";
        case "rejected":
            return "destructive";
        case "not_required":
            return "info";
    }
}

export function StatusBadge({
    label,
    tone,
    title,
    ariaLabel,
    className,
}: {
    label: string;
    tone: StatusTone;
    title?: string;
    ariaLabel?: string;
    className?: string;
}) {
    return (
        <Badge
            variant="outline"
            title={title}
            aria-label={ariaLabel}
            className={cn(
                "h-7 max-w-full gap-1.5 rounded-full border-border/80 bg-muted/40 px-2.5 text-xs font-medium text-foreground",
                className,
            )}
        >
            <span
                className={cn(
                    "size-1.5 shrink-0 rounded-full",
                    TONE_DOT_CLASS[tone],
                )}
                aria-hidden
            />
            <span className="truncate">{label}</span>
        </Badge>
    );
}
