import { format, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import { History } from "lucide-react";

import { cn } from "@/lib/utils";
import type { ActivityLogItem } from "@/types";

const ACTIVITY_LABELS: Record<string, string> = {
    "inspection.group_assigned": "Tim ditetapkan",
    "inspection.group_moved": "Tim diubah",
    "inspection.reopened": "SIR dibuka kembali",
    "inspection.closed": "SIR ditutup",
    "memo.updated": "Memo diperbarui",
    "memo.closed": "Memo ditutup",
    "group.created": "Tim dibuat",
    "group.updated": "Tim diperbarui",
    "group.deleted": "Tim dihapus",
    "group.members_synced": "Anggota tim disinkronkan",
};

const ACTIVITY_FIELD_LABELS: Record<string, string> = {
    group_id: "ID tim",
    group_name: "Tim",
    reason: "Alasan",
    closing_note: "Catatan penutup",
    status: "Status",
};

function activitySummary(changes: ActivityLogItem["changes"]): string[] {
    if (!changes) {
        return [];
    }

    return Object.entries(changes).map(([key, value]) => {
        const label = ACTIVITY_FIELD_LABELS[key] ?? key.replace(/_/g, " ");

        if (
            value !== null &&
            typeof value === "object" &&
            !Array.isArray(value) &&
            ("from" in value || "to" in value)
        ) {
            const diff = value as { from?: unknown; to?: unknown };
            return `${label}: ${String(diff.from ?? "—")} → ${String(diff.to ?? "—")}`;
        }

        return `${label}: ${String(value)}`;
    });
}

export function ActivityTimeline({ logs }: { logs: ActivityLogItem[] }) {
    if (logs.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Belum ada aktivitas pada dokumen ini.
            </p>
        );
    }

    return (
        <ol className="flex flex-col">
            {logs.map((log, i) => (
                <li key={log.id} className="flex gap-3">
                    <div className="flex flex-col items-center">
                        <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <History className="size-3.5" aria-hidden />
                        </span>
                        {i < logs.length - 1 && (
                            <div className="mt-1 w-px flex-1 bg-border" />
                        )}
                    </div>

                    <div
                        className={cn(
                            "min-w-0 pb-5",
                            i === logs.length - 1 && "pb-0",
                        )}
                    >
                        <p className="text-sm font-medium">
                            {ACTIVITY_LABELS[log.action] ?? log.action}
                        </p>
                        {activitySummary(log.changes).map((line) => (
                            <p
                                key={line}
                                className="mt-0.5 text-xs text-muted-foreground"
                            >
                                {line}
                            </p>
                        ))}
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {log.actor_name && (
                                <>
                                    <span className="font-medium text-foreground">
                                        {log.actor_name}
                                    </span>{" "}
                                    ·{" "}
                                </>
                            )}
                            {format(parseISO(log.created_at), "d MMM yyyy, HH:mm", {
                                locale: localeId,
                            })}
                        </p>
                    </div>
                </li>
            ))}
        </ol>
    );
}
