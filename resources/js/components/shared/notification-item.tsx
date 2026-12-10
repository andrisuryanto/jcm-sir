import { formatDistanceToNow, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import {
    Bell,
    CheckCircle2,
    ClipboardList,
    FileText,
    FolderInput,
    LockKeyhole,
    PencilLine,
    RotateCcw,
    XCircle,
    type LucideIcon,
} from "lucide-react";

import type { NotificationItem as NotificationItemData } from "@/types";

const icons: Record<string, LucideIcon> = {
    "clipboard-list": ClipboardList,
    "check-circle": CheckCircle2,
    "x-circle": XCircle,
    "rotate-ccw": RotateCcw,
    lock: LockKeyhole,
    "pencil-line": PencilLine,
    "file-text": FileText,
    "folder-move": FolderInput,
};

const tones: Record<string, string> = {
    action: "bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300",
    success: "bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300",
    danger: "bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300",
    info: "bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300",
};

interface NotificationItemRowProps {
    notification: NotificationItemData;
    onOpen: (notification: NotificationItemData) => void;
    projectLabel?: string | null;
    compact?: boolean;
}

export function NotificationItemRow({
    notification,
    onOpen,
    projectLabel,
    compact = false,
}: NotificationItemRowProps) {
    const Icon = icons[notification.icon] ?? Bell;
    const isUnread = notification.read_at === null;
    const created = parseISO(notification.created_at);
    const timeLabel = Number.isNaN(created.getTime())
        ? "—"
        : formatDistanceToNow(created, { addSuffix: true, locale: localeId });

    return (
        <button
            type="button"
            onClick={() => onOpen(notification)}
            className="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
        >
            <span
                className={`mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full ${tones[notification.tone] ?? tones.info}`}
            >
                <Icon className="size-4" aria-hidden />
            </span>

            <span className="min-w-0 flex-1">
                <span className="flex items-center gap-2">
                    <span className="truncate text-sm font-medium">
                        {notification.title}
                    </span>
                    {isUnread && (
                        <span
                            className="size-1.5 shrink-0 rounded-full bg-primary"
                            aria-label="Belum dibaca"
                        />
                    )}
                </span>

                {!compact && (
                    <span className="mt-0.5 block line-clamp-2 text-xs text-muted-foreground">
                        {notification.body}
                    </span>
                )}

                <span className="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-[11px] text-muted-foreground">
                    {notification.document_number && (
                        <span className="font-medium">
                            {notification.document_number}
                        </span>
                    )}
                    {projectLabel && <span>{projectLabel}</span>}
                    <span>{timeLabel}</span>
                </span>
            </span>
        </button>
    );
}
