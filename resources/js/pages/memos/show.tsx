import { Link } from "@inertiajs/react";
import { format, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import {
    CalendarClock,
    CheckCircle2,
    Circle,
    FileText,
    History,
    Image as ImageIcon,
    Link2,
    ShieldAlert,
    Users,
    XCircle,
} from "lucide-react";
import { useState } from "react";

import AppLayout from "@/app/layouts/app-layout";
import {
    StatusBadge,
    approvalStatusTone,
    memoStatusTone,
} from "@/components/shared/status-badge";
import { Badge } from "@/components/ui/badge";
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Item, ItemContent, ItemTitle } from "@/components/ui/item";
import { Separator } from "@/components/ui/separator";
import { cn } from "@/lib/utils";
import {
    approvalStatusLabel,
    type ApprovalHistoryItem,
    type ApprovalStatus,
    type MemoApprovalInfo,
    type MemoDetail,
    type MemoPermissions,
    type MemoStatusLogItem,
} from "@/types";

import { MemoAction } from "./memo-action";

interface Props {
    memo: MemoDetail;
    approval: MemoApprovalInfo;
    permissions: MemoPermissions;
}

const STATUS_LOG_DOT_STYLES = {
    issued: "bg-warning/15 text-warning dark:bg-warning/20",
    received: "bg-info/15 text-info dark:bg-info/20",
    closed: "bg-success/15 text-success dark:bg-success/20",
};

const APPROVAL_TIMELINE_DOT_STYLES: Record<ApprovalStatus, string> = {
    draft: "bg-muted/60 text-muted-foreground dark:bg-muted/20",
    pending: "bg-info/15 text-info dark:bg-info/20",
    approved: "bg-success/15 text-success dark:bg-success/20",
    rejected: "bg-destructive/15 text-destructive dark:bg-destructive/20",
    not_required: "bg-info/15 text-info dark:bg-info/20",
};

function MemoStatusText({ memo }: { memo: MemoDetail }) {
    const approvalLabel = approvalStatusLabel(memo.approval_status);
    const isPublished = memo.status !== null;

    if (!isPublished && memo.approval_status === "pending") return null;

    const label = isPublished
        ? memo.status === "open"
            ? "Open"
            : "Closed"
        : approvalLabel;
    const tone =
        memo.status === null
            ? approvalStatusTone(memo.approval_status)
            : memoStatusTone(memo.status);

    return (
        <StatusBadge
            label={label}
            tone={tone}
            aria-label={
                isPublished
                    ? `Status: ${label}. Persetujuan: ${approvalLabel}`
                    : `Status: ${label}`
            }
            title={isPublished ? `${label} · ${approvalLabel}` : label}
        />
    );
}

function fmtDate(value: string | null): string {
    if (!value) return "—";
    return format(parseISO(value), "d MMMM yyyy", { locale: localeId });
}

function fmtDateTime(value: string | null): string {
    if (!value) return "—";
    return format(parseISO(value), "d MMM yyyy, HH:mm", { locale: localeId });
}

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: React.ReactNode;
}) {
    return (
        <Card className="border-0 ring-0">
            <CardHeader>
                <CardTitle className="text-sm font-semibold uppercase tracking-widest">
                    {title}
                </CardTitle>
                {description && (
                    <CardDescription>{description}</CardDescription>
                )}
            </CardHeader>
            <CardContent>{children}</CardContent>
        </Card>
    );
}

function CardSection({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    return (
        <section>
            <Card className="border-0 ring-0">
                <CardHeader className="text-sm font-semibold uppercase tracking-widest">
                    {title}
                </CardHeader>
                <CardContent>{children}</CardContent>
            </Card>
        </section>
    );
}

function InfoRow({
    label,
    value,
}: {
    label: React.ReactNode;
    value: React.ReactNode;
}) {
    return (
        <div className="flex items-start gap-3 border-b py-2.5 last:border-0">
            <dt className="w-24 shrink-0 text-xs leading-5 text-muted-foreground sm:w-40">
                {label}
            </dt>
            <dd className="min-w-0 flex-1 wrap-break-word text-sm leading-5 font-medium">
                {value}
            </dd>
        </div>
    );
}

function Timeline({ children }: { children: React.ReactNode }) {
    return <ol className="flex flex-col">{children}</ol>;
}

function TimelineItem({
    icon,
    dotClassName,
    title,
    badge,
    meta,
    note,
    isLast,
}: {
    icon: React.ReactNode;
    dotClassName: string;
    title: string;
    badge?: React.ReactNode;
    meta?: React.ReactNode;
    note?: string | null;
    isLast: boolean;
}) {
    return (
        <li className="flex gap-3">
            <div className="flex flex-col items-center">
                <span
                    className={cn(
                        "flex size-7 shrink-0 items-center justify-center rounded-full",
                        dotClassName,
                    )}
                >
                    {icon}
                </span>
                {!isLast && <span className="mt-1 w-px flex-1 bg-border" />}
            </div>
            <div className={cn("min-w-0 flex-1 pb-5", isLast && "pb-0")}>
                <div className="flex flex-wrap items-center gap-2">
                    <p className="text-sm font-medium">{title}</p>
                    {badge}
                </div>
                {meta && (
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {meta}
                    </p>
                )}
                {note && (
                    <p className="mt-1 text-sm whitespace-pre-wrap">{note}</p>
                )}
            </div>
        </li>
    );
}

function PhotoGallery({ memo }: { memo: MemoDetail }) {
    const [lightbox, setLightbox] = useState<string | null>(null);

    if (memo.photos.length === 0) {
        return (
            <Empty className="border bg-background p-8">
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <ImageIcon aria-hidden />
                    </EmptyMedia>
                    <EmptyTitle>Belum ada foto</EmptyTitle>
                    <EmptyDescription>
                        Foto bukti akan tampil di sini setelah memo ditutup atau
                        diunggah.
                    </EmptyDescription>
                </EmptyHeader>
            </Empty>
        );
    }

    return (
        <>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                {memo.photos.map((photo) => (
                    <button
                        key={photo.id}
                        type="button"
                        onClick={() => setLightbox(photo.url)}
                        className="group relative aspect-square overflow-hidden rounded-xl bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        aria-label={
                            photo.caption ?? photo.original_name ?? "Foto"
                        }
                    >
                        <img
                            src={photo.url}
                            alt={photo.caption ?? photo.original_name ?? "Foto"}
                            className="size-full object-cover transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none"
                            loading="lazy"
                        />
                        <span className="absolute left-1.5 top-1.5 rounded-full bg-black/50 px-2 py-0.5 text-[10px] font-medium text-white backdrop-blur-xs">
                            {photo.from_sir ? "Dari SIR" : "Memo"}
                        </span>
                        {photo.caption && (
                            <span className="absolute inset-x-0 bottom-0 bg-black/50 px-2 py-1 backdrop-blur-xs">
                                <span className="block truncate text-[10px] text-white">
                                    {photo.caption}
                                </span>
                            </span>
                        )}
                    </button>
                ))}
            </div>

            {lightbox && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
                    onClick={() => setLightbox(null)}
                    role="dialog"
                    aria-modal
                    aria-label="Pratinjau foto"
                >
                    <img
                        src={lightbox}
                        alt="Pratinjau"
                        className="max-h-full max-w-full rounded-lg object-contain"
                        onClick={(e) => e.stopPropagation()}
                    />
                    <button
                        type="button"
                        className="absolute right-4 top-4 rounded-full bg-white/10 p-2 text-white hover:bg-white/20"
                        onClick={() => setLightbox(null)}
                        aria-label="Tutup"
                    >
                        ✕
                    </button>
                </div>
            )}
        </>
    );
}

function statusLogTimelineConfig(log: MemoStatusLogItem): {
    title: string;
    dotClassName: string;
    icon: React.ReactNode;
} {
    if (log.to_status === "closed") {
        return {
            title: "Ditutup (Closed)",
            dotClassName: STATUS_LOG_DOT_STYLES.closed,
            icon: <CheckCircle2 className="size-3.5" aria-hidden />,
        };
    }

    if (log.from_status === "open") {
        return {
            title: "Diterima",
            dotClassName: STATUS_LOG_DOT_STYLES.received,
            icon: <Circle className="size-3.5" aria-hidden />,
        };
    }

    return {
        title: "Diterbitkan (Open)",
        dotClassName: STATUS_LOG_DOT_STYLES.issued,
        icon: <Circle className="size-3.5" aria-hidden />,
    };
}

function StatusTimeline({ logs }: { logs: MemoStatusLogItem[] }) {
    if (logs.length === 0) {
        return (
            <Empty className="border bg-background p-8">
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <History aria-hidden />
                    </EmptyMedia>
                    <EmptyTitle>Belum ada riwayat status</EmptyTitle>
                    <EmptyDescription>
                        Perubahan status memo akan dicatat di sini.
                    </EmptyDescription>
                </EmptyHeader>
            </Empty>
        );
    }

    return (
        <Timeline>
            {logs.map((log, index) => {
                const config = statusLogTimelineConfig(log);

                return (
                    <TimelineItem
                        key={log.id}
                        isLast={index === logs.length - 1}
                        icon={config.icon}
                        dotClassName={config.dotClassName}
                        title={config.title}
                        meta={`${log.changed_by ?? "Sistem"} · ${fmtDateTime(log.created_at)}`}
                        note={log.note}
                    />
                );
            })}
        </Timeline>
    );
}

function approvalTimelineConfig(status: ApprovalStatus): {
    dotClassName: string;
    icon: React.ReactNode;
} {
    if (status === "approved") {
        return {
            dotClassName: APPROVAL_TIMELINE_DOT_STYLES.approved,
            icon: <CheckCircle2 className="size-3.5" aria-hidden />,
        };
    }

    if (status === "rejected") {
        return {
            dotClassName: APPROVAL_TIMELINE_DOT_STYLES.rejected,
            icon: <XCircle className="size-3.5" aria-hidden />,
        };
    }

    return {
        dotClassName: APPROVAL_TIMELINE_DOT_STYLES[status],
        icon: <Circle className="size-3.5" aria-hidden />,
    };
}

function ApprovalTimeline({ items }: { items: ApprovalHistoryItem[] }) {
    if (items.length === 0) {
        return (
            <Empty className="border border-dashed bg-background p-8">
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <FileText aria-hidden />
                    </EmptyMedia>
                    <EmptyTitle>Belum ada pengajuan</EmptyTitle>
                    <EmptyDescription>
                        Riwayat pengajuan dan keputusan akan tampil di sini.
                    </EmptyDescription>
                </EmptyHeader>
            </Empty>
        );
    }

    return (
        <Timeline>
            {items.map((item, index) => {
                const status =
                    item.status === "cancelled" ? "rejected" : item.status;
                const label =
                    item.status === "cancelled"
                        ? "Dibatalkan"
                        : item.status === "pending"
                          ? "Menunggu persetujuan"
                          : item.status === "approved"
                            ? "Disetujui"
                            : "Ditolak";
                const config = approvalTimelineConfig(status);

                return (
                    <TimelineItem
                        key={item.id}
                        isLast={index === items.length - 1}
                        icon={config.icon}
                        dotClassName={config.dotClassName}
                        title={`Putaran ${item.round}`}
                        badge={
                            <StatusBadge
                                label={label}
                                tone={approvalStatusTone(status)}
                            />
                        }
                        meta={
                            <>
                                <span className="block">
                                    Diajukan oleh {item.submitted_by ?? "—"}
                                </span>
                                {item.decided_by && (
                                    <span className="block">
                                        Diputuskan oleh {item.decided_by} ·{" "}
                                        {fmtDateTime(item.decided_at)}
                                    </span>
                                )}
                            </>
                        }
                        note={item.note}
                    />
                );
            })}
        </Timeline>
    );
}

export default function MemosShow({ memo, approval, permissions }: Props) {
    return (
        <AppLayout
            title={memo.document_number ?? "Memo"}
            description={`SIR ${memo.inspection.document_number}`}
            backHref={route("memos.index")}
            actions={<MemoAction memo={memo} permissions={permissions} />}
        >
            <div className="flex flex-col gap-6">
                <div className="space-y-2">
                    <h1 className="font-heading text-2xl leading-tight font-semibold tracking-tight text-balance sm:text-3xl">
                        {memo.work_name ?? "Memo tanpa nama pekerjaan"}
                    </h1>
                    <p className="font-mono text-xs tabular-nums text-muted-foreground">
                        {memo.document_number ?? "Belum bernomor"}
                    </p>
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                        <MemoStatusText memo={memo} />
                        {memo.inspection.group && (
                            <Badge
                                variant="outline"
                                className="gap-1 text-[11px] font-medium"
                            >
                                <Users className="size-3" aria-hidden />
                                {memo.inspection.group.name}
                            </Badge>
                        )}
                        {memo.needs_receipt_confirmation && (
                            <span className="inline-flex items-center gap-1.5 text-warning">
                                <span
                                    className="size-1.5 shrink-0 rounded-full bg-warning"
                                    aria-hidden
                                />
                                Belum diterima
                            </span>
                        )}
                        {memo.is_overdue && (
                            <span className="inline-flex items-center gap-1.5 text-destructive">
                                <span
                                    className="size-1.5 shrink-0 rounded-full bg-destructive"
                                    aria-hidden
                                />
                                Terlambat
                            </span>
                        )}
                        {memo.is_due_soon && !memo.is_overdue && (
                            <span className="inline-flex items-center gap-1.5 text-warning">
                                <span
                                    className="size-1.5 shrink-0 rounded-full bg-warning"
                                    aria-hidden
                                />
                                Segera jatuh tempo
                            </span>
                        )}
                    </div>
                </div>

                {memo.approval_status === "approved" && (
                    <div className="flex items-start gap-3 rounded-2xl border border-success/20 bg-success/10 p-4 text-sm text-foreground">
                        <CheckCircle2
                            className="mt-0.5 size-4 shrink-0 text-success"
                            aria-hidden
                        />
                        <div>
                            <p className="font-medium">
                                Memo telah disetujui dan diterbitkan.
                            </p>
                            <p className="mt-0.5 text-xs">
                                Konten memo terkunci. Gunakan revisi hanya pada
                                draft atau memo yang ditolak.
                            </p>
                        </div>
                    </div>
                )}

                {memo.needs_receipt_reminder &&
                    permissions.can_mark_received && (
                        <div className="flex items-start gap-3 rounded-2xl border border-warning/20 bg-warning/10 p-4 text-sm text-foreground">
                            <CalendarClock
                                className="mt-0.5 size-4 shrink-0 text-warning"
                                aria-hidden
                            />
                            <div>
                                <p className="font-medium">
                                    Perlu konfirmasi penerimaan
                                </p>
                                <p className="mt-0.5 text-xs">
                                    Memo diterbitkan {fmtDate(memo.issued_at)}{" "}
                                    dan belum ditandai diterima. Tandai diterima
                                    agar tenggat dihitung dari tanggal terima
                                    dan memo dapat ditutup.
                                </p>
                            </div>
                        </div>
                    )}

                {approval.decision_note && (
                    <div className="flex items-start gap-3 rounded-2xl border border-destructive/20 bg-destructive/10 p-4 text-sm text-foreground">
                        <ShieldAlert
                            className="mt-0.5 size-4 shrink-0 text-destructive"
                            aria-hidden
                        />
                        <div>
                            <p className="font-medium">Catatan penolakan</p>
                            <p className="mt-0.5 whitespace-pre-wrap">
                                {approval.decision_note}
                            </p>
                        </div>
                    </div>
                )}

                {approval.history.length > 0 && (
                    <dl className="rounded-xl bg-background">
                        <Section
                            title="Riwayat Persetujuan"
                            description="Alur pengajuan dan keputusan sebelum memo diterbitkan."
                        >
                            {approval.submission_note && (
                                <Item variant="muted" size="sm">
                                    <ItemContent>
                                        <ItemTitle>Catatan pengajuan</ItemTitle>
                                        <p className="text-sm whitespace-pre-wrap">
                                            {approval.submission_note}
                                        </p>
                                    </ItemContent>
                                </Item>
                            )}
                            <ApprovalTimeline items={approval.history} />
                        </Section>
                    </dl>
                )}

                <dl className="rounded-xl bg-background">
                    <Section title="Informasi Memo">
                        <InfoRow
                            label="Dikeluarkan oleh"
                            value={memo.issuer_name}
                        />
                        <InfoRow
                            label="Jabatan"
                            value={memo.issuer_position ?? "—"}
                        />
                        <InfoRow label="Kepada Yth" value={memo.addressee} />
                        <InfoRow
                            label="Perhatian"
                            value={memo.attention_to ?? "—"}
                        />
                        <InfoRow
                            label="Nama pekerjaan"
                            value={memo.work_name ?? "—"}
                        />
                        <InfoRow
                            label="Area pekerjaan"
                            value={memo.work_area}
                        />
                        <InfoRow
                            label="Aspek"
                            value={
                                memo.aspects
                                    .map((aspect) => aspect.name)
                                    .join(", ") || "—"
                            }
                        />
                        <InfoRow
                            label={
                                <span className="inline-flex items-center gap-1">
                                    <Users className="size-3.5" aria-hidden />
                                    Tim inspeksi
                                </span>
                            }
                            value={memo.inspection.group?.name ?? "—"}
                        />
                        <InfoRow
                            label="Tembusan"
                            value={memo.cc.join(", ") || "—"}
                        />
                        <InfoRow
                            label="Tanggal dikeluarkan"
                            value={fmtDate(memo.issued_at)}
                        />
                        <InfoRow
                            label="Diterima"
                            value={
                                memo.received_at
                                    ? fmtDate(memo.received_at)
                                    : "Belum diterima"
                            }
                        />
                        <InfoRow
                            label={
                                <span className="inline-flex items-center gap-1">
                                    <CalendarClock
                                        className="size-3.5"
                                        aria-hidden
                                    />
                                    Tenggat
                                </span>
                            }
                            value={fmtDate(memo.deadline_at)}
                        />
                        <InfoRow
                            label="Ditutup"
                            value={fmtDateTime(memo.closed_at)}
                        />
                        <InfoRow
                            label={
                                <span className="inline-flex items-center gap-1">
                                    <Link2 className="size-3.5" aria-hidden />
                                    Sumber
                                </span>
                            }
                            value={
                                <a
                                    href={route(
                                        "findings.show",
                                        memo.inspection.id,
                                    )}
                                    className="font-medium text-primary hover:underline"
                                >
                                    {memo.inspection.document_number}
                                </a>
                            }
                        />
                    </Section>
                </dl>

                <Separator />

                <CardSection title="Isi Memo">
                    <div
                        className="rich-content text-sm leading-relaxed"
                        dangerouslySetInnerHTML={{ __html: memo.body }}
                    />
                </CardSection>

                <Section title="Foto">
                    <PhotoGallery memo={memo} />
                </Section>

                <CardSection title="Instruksi">
                    <div
                        className="rich-content text-sm leading-relaxed"
                        dangerouslySetInnerHTML={{ __html: memo.instruction }}
                    />
                </CardSection>

                {memo.closing_note && (
                    <Section title="Catatan Penutupan">
                        <div className="rounded-xl bg-muted/50 p-4">
                            <p className="text-sm leading-relaxed whitespace-pre-wrap">
                                {memo.closing_note}
                            </p>
                        </div>
                    </Section>
                )}

                {memo.status_logs.length > 0 && (
                    <Section
                        title="Perjalanan Memo"
                        description="Diterbitkan, diterima, lalu ditutup."
                    >
                        <StatusTimeline logs={memo.status_logs} />
                    </Section>
                )}
            </div>
        </AppLayout>
    );
}
