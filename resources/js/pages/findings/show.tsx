import { Link } from "@inertiajs/react";
import { format, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import {
    Calendar,
    CheckCircle2,
    Circle,
    ClipboardList,
    FileText,
    MapPin,
    Tag,
    User,
    Users,
} from "lucide-react";
import { useState } from "react";

import AppLayout from "@/app/layouts/app-layout";
import { ActivityTimeline } from "@/components/shared/activity-timeline";
import {
    StatusBadge,
    inspectionStatusTone,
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
import { cn } from "@/lib/utils";
import type {
    InspectionDetail,
    InspectionGroupOption,
    InspectionPhoto,
    InspectionStatusLog,
    RelatedMemo,
} from "@/types";

import { FindingAction } from "./finding-action";

interface Props {
    inspection: InspectionDetail;
    groups: InspectionGroupOption[];
    memos: RelatedMemo[];
    can_create_memo: boolean;
    can_close_inspection: boolean;
    can_move_group: boolean;
    can_reopen: boolean;
    pdf_url: string;
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function fmtDateTime(iso: string) {
    return format(parseISO(iso), "EEEE, d MMMM yyyy · HH:mm", {
        locale: localeId,
    });
}

function fmtDateShort(iso: string) {
    return format(parseISO(iso), "d MMM yyyy, HH:mm", { locale: localeId });
}

function fmtPlainDate(iso: string) {
    return format(parseISO(iso), "d MMM yyyy", { locale: localeId });
}

// ── Status Badge ──────────────────────────────────────────────────────────────

function InspectionStatusBadge({
    status,
}: {
    status: InspectionDetail["status"];
}) {
    return (
        <StatusBadge
            label={status === "open" ? "Open" : "Closed"}
            tone={inspectionStatusTone(status)}
        />
    );
}

// ── Card Section ──────────────────────────────────────────────────────────────

function CardSection({
    title,
    children,
    className,
}: {
    title: string;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <section>
            <Card className={cn("overflow-hidden border-0 ring-0", className)}>
                <CardHeader className="text-sm font-semibold uppercase tracking-widest">
                    {title}
                </CardHeader>
                <CardContent>{children}</CardContent>
            </Card>
        </section>
    );
}

// ── Info Row ──────────────────────────────────────────────────────────────────

function InfoRow({
    icon: Icon,
    label,
    value,
}: {
    icon: React.ElementType;
    label: string;
    value: React.ReactNode;
}) {
    if (!value) return null;
    return (
        <div className="flex gap-3">
            <Icon
                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden
            />
            <div className="min-w-0 flex-1 ">
                <p className="text-xs text-muted-foreground">{label}</p>
                <p className="mt-0.5 text-sm font-medium">{value}</p>
            </div>
        </div>
    );
}

// ── Galeri Foto ───────────────────────────────────────────────────────────────

function PhotoGallery({ photos }: { photos: InspectionPhoto[] }) {
    const [lightbox, setLightbox] = useState<string | null>(null);

    if (photos.length === 0) return null;

    return (
        <>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                {photos.map((photo) => (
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
                            className="size-full object-cover transition-transform duration-200 group-hover:scale-105"
                            loading="lazy"
                        />
                        {photo.caption && (
                            <div className="absolute inset-x-0 bottom-0 bg-black/50 px-2 py-1">
                                <p className="truncate text-[10px] text-white">
                                    {photo.caption}
                                </p>
                            </div>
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

// ── Status Timeline ───────────────────────────────────────────────────────────

function StatusTimeline({
    logs,
    inspectorName,
}: {
    logs: InspectionStatusLog[];
    inspectorName: string;
}) {
    if (logs.length === 0) return null;

    return (
        <ol className="flex flex-col">
            {logs.map((log, i) => {
                const isLast = i === logs.length - 1;
                const isOpen = log.to_status === "open";

                return (
                    <li key={log.id} className="flex gap-3">
                        <div className="flex flex-col items-center">
                            <span
                                className={cn(
                                    "flex size-7 shrink-0 items-center justify-center rounded-full",
                                    isOpen
                                        ? "bg-warning/15 text-warning dark:bg-warning/20"
                                        : "bg-success/15 text-success dark:bg-success/20",
                                )}
                            >
                                {isOpen ? (
                                    <Circle className="size-3.5" aria-hidden />
                                ) : (
                                    <CheckCircle2
                                        className="size-3.5"
                                        aria-hidden
                                    />
                                )}
                            </span>
                            {!isLast && (
                                <div className="mt-1 w-px flex-1 bg-border" />
                            )}
                        </div>

                        <div className={cn("min-w-0 pb-5", isLast && "pb-0")}>
                            <p className="text-sm font-medium">
                                {log.to_status === "open"
                                    ? "Dibuat (Open)"
                                    : "Ditutup (Closed)"}
                            </p>
                            {log.note && (
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    {log.note}
                                </p>
                            )}
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {log.changed_by &&
                                    log.changed_by !== inspectorName && (
                                        <>
                                            <span className="font-medium text-foreground">
                                                {log.changed_by}
                                            </span>{" "}
                                            ·{" "}
                                        </>
                                    )}
                                {fmtDateShort(log.created_at)}
                            </p>
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}

// ── Halaman Utama ─────────────────────────────────────────────────────────────

export default function FindingsShow({
    inspection,
    groups,
    memos,
    can_create_memo,
    can_close_inspection,
    can_move_group,
    can_reopen,
    pdf_url,
}: Props) {
    const findingPhotos = inspection.photos.filter((p) => p.type === "finding");
    const publishedMemoCount = memos.filter(
        (memo) => memo.document_number !== null,
    ).length;
    const changeLogs = inspection.activity_logs.filter(
        (log) =>
            log.action !== "inspection.closed" &&
            log.action !== "inspection.reopened",
    );

    return (
        <AppLayout
            title="Detail SIR"
            backHref={route("findings.index")}
            actions={
                <FindingAction
                    inspection={inspection}
                    groups={groups}
                    can_create_memo={can_create_memo}
                    can_close_inspection={can_close_inspection}
                    can_move_group={can_move_group}
                    can_reopen={can_reopen}
                    pdf_url={pdf_url}
                    publishedMemoCount={publishedMemoCount}
                />
            }
        >
            <div className="flex flex-col gap-4">
                <div className="space-y-2 px-1">
                    <h1 className="font-heading text-2xl leading-tight font-semibold tracking-tight text-balance sm:text-3xl">
                        {inspection.work_name ?? "SIR tanpa nama pekerjaan"}
                    </h1>
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <p className="font-mono text-xs tabular-nums text-muted-foreground">
                            {inspection.document_number}
                        </p>
                        <InspectionStatusBadge status={inspection.status} />
                        {inspection.group && (
                            <Badge
                                variant="outline"
                                className="gap-1 text-[11px] font-medium"
                            >
                                <Users className="size-3" aria-hidden />
                                {inspection.group.name}
                            </Badge>
                        )}
                    </div>
                </div>

                {/* ── Informasi SIR ── */}
                <CardSection title="Informasi SIR">
                    <div className="flex flex-col gap-5">
                        {inspection.group && (
                            <InfoRow
                                icon={Users}
                                label="Tim Inspeksi"
                                value={inspection.group.name}
                            />
                        )}
                        {inspection.category && (
                            <InfoRow
                                icon={Tag}
                                label="Kategori"
                                value={inspection.category.name}
                            />
                        )}
                        <InfoRow
                            icon={Calendar}
                            label="Tanggal & Waktu"
                            value={fmtDateTime(inspection.inspected_at)}
                        />
                        <InfoRow
                            icon={ClipboardList}
                            label="Nama Pekerjaan"
                            value={
                                inspection.work_name ?? "Tanpa nama pekerjaan"
                            }
                        />
                        <InfoRow
                            icon={MapPin}
                            label="Area Pekerjaan"
                            value={inspection.work_area}
                        />
                        <InfoRow
                            icon={User}
                            label="Inspector"
                            value={
                                inspection.inspector_position
                                    ? `${inspection.inspector_name} · ${inspection.inspector_position}`
                                    : inspection.inspector_name
                            }
                        />
                    </div>
                </CardSection>

                {/* ── Uraian SIR ── */}
                <CardSection title="Uraian SIR">
                    <div
                        className="rich-content text-sm leading-relaxed"
                        dangerouslySetInnerHTML={{
                            __html: inspection.description,
                        }}
                    />
                </CardSection>

                {/* ── Foto Dokumentasi ── */}
                {findingPhotos.length > 0 && (
                    <CardSection
                        title={`Foto Dokumentasi (${findingPhotos.length})`}
                    >
                        <PhotoGallery photos={findingPhotos} />
                    </CardSection>
                )}

                {/* ── Tindak Lanjut ── */}
                {inspection.follow_up && (
                    <CardSection title="Tindak Lanjut / Instruksi">
                        <div
                            className="rich-content text-sm leading-relaxed"
                            dangerouslySetInnerHTML={{
                                __html: inspection.follow_up,
                            }}
                        />
                    </CardSection>
                )}

                {/* ── Memo Terkait ── */}
                <CardSection title={`Memo Terkait (${memos.length})`}>
                    {memos.length === 0 ? (
                        <Empty className="border-0 py-6">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <FileText aria-hidden />
                                </EmptyMedia>
                                <EmptyTitle>Belum ada memo</EmptyTitle>
                                <EmptyDescription>
                                    Belum ada memo yang dibuat dari SIR ini.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <div className="flex flex-col gap-2">
                            {memos.map((memo) => (
                                <Link
                                    key={memo.id}
                                    href={route("memos.show", memo.id)}
                                    className="flex items-center justify-between gap-3 rounded-xl border bg-background p-3 transition-colors hover:bg-accent"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium">
                                            {memo.document_number ?? "Memo"}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {memo.aspects
                                                .map((aspect) => aspect.name)
                                                .join(", ") || "Tanpa aspek"}{" "}
                                            · Tenggat{" "}
                                            {memo.deadline_at
                                                ? fmtPlainDate(memo.deadline_at)
                                                : "—"}
                                        </p>
                                    </div>
                                    <StatusBadge
                                        className="shrink-0"
                                        label={
                                            memo.status === null
                                                ? "Draft"
                                                : memo.status === "open"
                                                  ? "Open"
                                                  : "Closed"
                                        }
                                        tone={
                                            memo.status === null
                                                ? "muted"
                                                : memoStatusTone(memo.status)
                                        }
                                    />
                                </Link>
                            ))}
                        </div>
                    )}
                </CardSection>

                {/* ── Riwayat Status ── */}
                <CardSection title="Riwayat Status">
                    <StatusTimeline
                        logs={inspection.status_logs}
                        inspectorName={inspection.inspector_name}
                    />
                </CardSection>

                {changeLogs.length > 0 && (
                    <CardSection title="Riwayat Perubahan">
                        <ActivityTimeline logs={changeLogs} />
                    </CardSection>
                )}
            </div>
        </AppLayout>
    );
}
