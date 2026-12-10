import { Link, router, usePage } from "@inertiajs/react";
import {
    AlertTriangle,
    CheckCircle2,
    ClipboardList,
    Clock3,
    CloudOff,
    FileText,
    Inbox,
    PencilLine,
    RotateCcw,
    Send,
    SlidersHorizontal,
    Sparkles,
    Trash2,
    UserRound,
    Users,
    Wrench,
    type LucideIcon,
} from "lucide-react";
import { useEffect, useState } from "react";

import AppLayout from "@/app/layouts/app-layout";
import { StatusBadge, type StatusTone } from "@/components/shared/status-badge";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
} from "@/components/ui/field";
import {
    Item,
    ItemActions,
    ItemContent,
    ItemDescription,
    ItemGroup,
    ItemMedia,
    ItemTitle,
} from "@/components/ui/item";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from "@/components/ui/sheet";
import {
    isBrowserOnline,
    offlineFindingFormData,
    readOfflineFindingDrafts,
    removeOfflineFindingDraft,
    upsertOfflineFindingDraft,
    type OfflineFindingDraft,
} from "@/lib/offline-drafts";
import { openNotification } from "@/lib/notifications";
import type { NotificationItem } from "@/types";
import type { SharedProps } from "@/types/navigation";
import { Card, CardContent, CardFooter } from "@/components/ui/card";

type RouteLink = {
    name: string;
    parameters: Record<string, string | number>;
};

type AttentionItem = {
    id: string;
    kind: string;
    title: string;
    body: string;
    document_number: string | null;
    route: RouteLink;
    notification?: NotificationItem;
};

type AttentionGroup = {
    id: string;
    label: string;
    kind: string;
    items: AttentionItem[];
};

type LegacyAttention = {
    overdue: AttentionItem[];
    due_soon: AttentionItem[];
    receipt: AttentionItem[];
    pending: AttentionItem[];
    reopened: AttentionItem[];
};

type Kpi = {
    id: string;
    label: string;
    value: number | null;
    display: string;
    route: RouteLink;
};

type Option = { value: string; label: string };
type IdNameOption = { id: number; name: string };

type SirAnalysis = {
    summary: {
        total: number;
        closed: number;
        open: number;
        closing_rate: number | null;
    };
    categories: Array<{
        id: number;
        name: string;
        total: number;
        closed: number;
        open: number;
        percent: number | null;
        closing_rate: number | null;
    }>;
    weekly: Array<{
        key: string;
        label: string;
        total: number;
        closed: number;
    }>;
    aging: Array<{ label: string; count: number; value: string }>;
    teams: Array<{
        id: number;
        name: string;
        total: number;
        open: number;
        closed: number;
    }>;
    areas: Array<{ name: string; total: number }>;
    packages: Array<{ name: string; total: number }>;
    recent: Array<{
        id: number;
        document_number: string;
        status: string;
        inspected_at: string | null;
    }>;
};

type MemoRecent = {
    id: number;
    document_number: string;
    status: string | null;
    approval_status: string;
    is_overdue: boolean;
    issued_at: string | null;
    deadline_days: number | null;
};

type MemoAnalysis = {
    status: Array<{ key: string; count: number }>;
    mine: Array<{ status: string; label: string; count: number }>;
    aspects: Array<{ id: number; name: string; count: number }>;
    contractors: Array<{ name: string; count: number }>;
    recent: MemoRecent[];
    approval_queue: {
        pending: number;
        average_minutes: number | null;
        items: Array<{
            id: number;
            document_type: string;
            submitted_by: string | null;
            submitted_at: string;
        }>;
    };
};

type ProjectAnalysis = {
    personnel_by_role: Array<{ role: string; label: string; count: number }>;
    never_logged_in: number;
    teams: Array<{
        id: number;
        name: string;
        members: number;
        creators: number;
    }>;
    setup: Array<{
        key: string;
        label: string;
        passed: boolean;
        detail: string;
    }>;
    approval_ready: boolean;
};

type Filters = {
    period: string;
    group_scope: string;
    group_id: string;
    category_id: string;
    aging: string;
};

type Meta = {
    generated_at: string;
    filters: Filters;
    options: {
        periods: Option[];
        groups: IdNameOption[];
        categories: IdNameOption[];
        aging: Option[];
    };
    role: string;
    tabs: string[];
    my_groups: IdNameOption[];
    closing_rate_definition: string;
};

type Props = {
    attention: LegacyAttention;
    attention_groups: AttentionGroup[];
    kpis: Kpi[];
    analysis: {
        sir: SirAnalysis;
        memo: MemoAnalysis;
        project: ProjectAnalysis;
    };
    meta: Meta;
};

const KIND_META: Record<
    string,
    { label: string; icon: LucideIcon; tone: StatusTone }
> = {
    overdue: { label: "Terlambat", icon: AlertTriangle, tone: "destructive" },
    due_soon: { label: "Segera tenggat", icon: Clock3, tone: "warning" },
    receipt: { label: "Tanda terima", icon: Clock3, tone: "warning" },
    pending: { label: "Persetujuan", icon: Inbox, tone: "info" },
    reopened: { label: "Dibuka lagi", icon: RotateCcw, tone: "warning" },
    rejected: { label: "Ditolak", icon: AlertTriangle, tone: "destructive" },
    draft: { label: "Draft", icon: FileText, tone: "muted" },
    aging: { label: "Umur SIR", icon: Clock3, tone: "warning" },
    setup: { label: "Setup", icon: Wrench, tone: "muted" },
    team: { label: "Tim", icon: Users, tone: "muted" },
    personnel: { label: "Personel", icon: UserRound, tone: "muted" },
    quality: { label: "Kualitas", icon: Sparkles, tone: "muted" },
};

const ATTENTION_URGENCY: Record<string, number> = {
    overdue: 0,
    due_soon: 1,
    aging: 1,
    rejected: 2,
    reopened: 2,
    pending: 3,
    receipt: 4,
    draft: 5,
    setup: 6,
    team: 7,
    personnel: 7,
    quality: 8,
};

const STATUS_LABELS: Record<string, string> = {
    published: "Diterbitkan",
    draft: "Draft",
    overdue: "Terlambat",
    pending: "Menunggu",
    closed: "Selesai",
    open: "Open",
};

const GROUP_SCOPE_OPTIONS: Option[] = [
    { value: "mine", label: "Tim saya" },
    { value: "all", label: "Semua tim" },
];

function attentionEmptyDescription(role: string | null | undefined): string {
    switch (role) {
        case "inspector":
        case "coordinator":
            return "Tidak ada SIR berumur lebih dari 14 hari, memo segera jatuh tempo, memo terlambat, atau memo yang perlu direvisi. Memo yang menunggu persetujuan bukan tindakan Anda.";
        case "project_head":
            return "Tidak ada pengajuan yang menunggu keputusan, memo segera jatuh tempo, memo terlambat, atau SIR berumur lebih dari 14 hari.";
        case "project_admin":
            return "Checklist proyek dan administrasi personel sudah beres.";
        default:
            return "Tidak ada tindakan yang perlu ditangani.";
    }
}

function number(value: number | null): string {
    return value === null
        ? "—"
        : value.toLocaleString("id-ID", { maximumFractionDigits: 1 });
}

function percent(value: number | null): string {
    return value === null ? "—" : `${number(value)}%`;
}

function relativeTime(value: string | null): string {
    if (!value) {
        return "—";
    }

    const date = new Date(value);
    const minutes = Math.max(
        0,
        Math.floor((Date.now() - date.getTime()) / 60000),
    );

    if (minutes < 1) {
        return "baru saja";
    }
    if (minutes < 60) {
        return `${minutes} mnt lalu`;
    }

    const hours = Math.floor(minutes / 60);
    if (hours < 24) {
        return `${hours} jam lalu`;
    }

    const days = Math.floor(hours / 24);
    if (days < 7) {
        return `${days} hari lalu`;
    }

    return date.toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    });
}

export default function Home({
    attention,
    attention_groups,
    kpis,
    analysis,
    meta,
}: Props) {
    const { auth, can } = usePage<SharedProps>().props;
    const [filterOpen, setFilterOpen] = useState(false);
    const [offlineDrafts, setOfflineDrafts] = useState<OfflineFindingDraft[]>(
        [],
    );
    const [isOnline, setIsOnline] = useState(true);
    const [syncError, setSyncError] = useState<string | null>(null);
    const user = auth.user;
    const project = user.project;

    useEffect(() => {
        const refresh = () => {
            setOfflineDrafts(readOfflineFindingDrafts());
            setIsOnline(isBrowserOnline());
        };

        refresh();
        window.addEventListener("storage", refresh);
        window.addEventListener("online", refresh);
        window.addEventListener("offline", refresh);

        return () => {
            window.removeEventListener("storage", refresh);
            window.removeEventListener("online", refresh);
            window.removeEventListener("offline", refresh);
        };
    }, []);

    const attentionGroups: AttentionGroup[] = (
        attention_groups.length > 0
            ? attention_groups
            : [
                  {
                      id: "legacy-overdue",
                      label: "Memo terlambat",
                      kind: "overdue",
                      items: attention.overdue,
                  },
                  {
                      id: "legacy-due-soon",
                      label: "Memo segera jatuh tempo",
                      kind: "due_soon",
                      items: attention.due_soon,
                  },
                  {
                      id: "legacy-receipt",
                      label: "Tanda terima",
                      kind: "receipt",
                      items: attention.receipt,
                  },
                  {
                      id: "legacy-pending",
                      label: "Persetujuan",
                      kind: "pending",
                      items: attention.pending,
                  },
                  {
                      id: "legacy-reopened",
                      label: "SIR dibuka lagi",
                      kind: "reopened",
                      items: attention.reopened,
                  },
              ]
    ).filter((group) => group.items.length > 0);
    const attentionItems = attentionGroups
        .flatMap((group) => group.items.map((item) => ({ group, item })))
        .sort(
            (left, right) =>
                (ATTENTION_URGENCY[left.item.kind] ?? 99) -
                (ATTENTION_URGENCY[right.item.kind] ?? 99),
        );
    const hasAttention = attentionItems.length > 0;

    function queryWith(extra: Record<string, string | number> = {}) {
        return {
            period: meta.filters.period,
            group_scope: meta.filters.group_scope,
            group_id: meta.filters.group_id,
            category: meta.filters.category_id,
            aging: meta.filters.aging,
            ...extra,
        };
    }

    function findingsUrl(extra: Record<string, string | number> = {}): string {
        return route("findings.index", queryWith(extra));
    }

    function applyFilter(key: keyof Filters, value: string): void {
        router.get(
            route("home"),
            { ...meta.filters, [key]: value },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function resetFilters(): void {
        router.get(
            route("home"),
            {
                period: "all",
                group_scope: defaultScope,
                group_id: "",
                category_id: "",
                aging: "all",
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function openAttention(item: AttentionItem): void {
        if (item.notification) {
            openNotification(item.notification);

            return;
        }

        router.visit(route(item.route.name, item.route.parameters));
    }

    function resumeDraft(id: string): void {
        router.visit(route("findings.create", { draft: id }));
    }

    function discardDraft(draft: OfflineFindingDraft): void {
        removeOfflineFindingDraft(draft.id);
        setOfflineDrafts(readOfflineFindingDrafts());
        setSyncError(null);
    }

    async function retryDraft(draft: OfflineFindingDraft): Promise<void> {
        setSyncError(null);

        if (!isBrowserOnline()) {
            setSyncError(
                "Masih offline. Antrean tetap tersimpan di perangkat.",
            );

            return;
        }

        try {
            const formData = await offlineFindingFormData(draft);

            router.post(route("findings.store"), formData, {
                forceFormData: true,
                onSuccess: () => {
                    removeOfflineFindingDraft(draft.id);
                    setOfflineDrafts(readOfflineFindingDrafts());
                    router.reload();
                },
                onError: (errors) => {
                    const firstError = Object.values(errors)[0];
                    const message = Array.isArray(firstError)
                        ? firstError[0]
                        : firstError;
                    const text =
                        typeof message === "string"
                            ? message
                            : "Gagal mengirim SIR.";

                    upsertOfflineFindingDraft({
                        ...draft,
                        failure_count: draft.failure_count + 1,
                        last_error: text,
                    });
                    setOfflineDrafts(readOfflineFindingDrafts());
                    setSyncError(text);
                },
            });
        } catch {
            setSyncError("Gagal menyiapkan SIR dari perangkat.");
        }
    }

    const sir = analysis.sir;
    const memo = analysis.memo;
    const memoRecent = memo.recent ?? [];
    const periodLabel =
        meta.options.periods.find(
            (option) => option.value === meta.filters.period,
        )?.label ?? "Semua periode";
    const scopeLabel =
        meta.filters.group_scope === "all" ? "Semua tim" : "Tim saya";
    const defaultScope = meta.role === "inspector" ? "mine" : "all";
    const groupName =
        meta.options.groups.find(
            (group) => String(group.id) === meta.filters.group_id,
        )?.name ?? "Tim";
    const categoryName =
        meta.options.categories.find(
            (category) => String(category.id) === meta.filters.category_id,
        )?.name ?? "Kategori";
    const agingLabel =
        meta.options.aging.find((option) => option.value === meta.filters.aging)
            ?.label ?? "Semua umur";
    const activeFilterLabels = [
        meta.filters.period !== "all" ? `Periode: ${periodLabel}` : null,
        meta.filters.group_scope !== defaultScope
            ? `Lingkup: ${scopeLabel}`
            : null,
        meta.filters.group_id !== "" ? `Tim: ${groupName}` : null,
        meta.filters.category_id !== "" ? `Kategori: ${categoryName}` : null,
        meta.filters.aging !== "all" ? `Umur: ${agingLabel}` : null,
    ].filter((label): label is string => label !== null);
    const reportFilterSummary =
        activeFilterLabels.length > 0
            ? activeFilterLabels.join(" · ")
            : "Semua data";
    const findKpi = (id: string): Kpi | undefined =>
        kpis.find((kpi) => kpi.id === id);
    const preferredKpis = ["M-02", "M-22", "M-03"]
        .map(findKpi)
        .filter((kpi): kpi is Kpi => kpi !== undefined);
    const stats = (
        preferredKpis.length >= 3 ? preferredKpis : kpis.slice(0, 3)
    ).map((kpi) => ({
        id: kpi.id,
        label: kpi.label,
        display: kpi.display,
        route: kpi.route,
    }));
    const closingRate =
        findKpi("M-04")?.display ?? percent(sir.summary.closing_rate);
    const closedCount = findKpi("M-03")?.value ?? sir.summary.closed;
    const totalCount =
        closedCount + (findKpi("M-02")?.value ?? sir.summary.open);
    const closingDetail =
        totalCount > 0
            ? `${closedCount} dari ${totalCount} SIR closed pada filter ini`
            : "Belum ada SIR pada filter ini";

    return (
        <AppLayout title="Beranda">
            <div className="flex flex-col gap-5">
                <Card className="ring-0 bg-primary py-4">
                    <CardContent>
                        <section className="flex flex-wrap items-center justify-between gap-3">
                            <div className="min-w-0">
                                <p className="text-xs text-accent">
                                    Proyek aktif
                                </p>
                                <p className="wrap-break-word font-heading text-accent font-semibold">
                                    {project?.name ?? "Tanpa proyek"}
                                </p>
                                <p className="mt-1 text-xs text-accent">
                                    Tim:{" "}
                                    {meta.my_groups.length > 0
                                        ? meta.my_groups
                                              .map((group) => group.name)
                                              .join(", ")
                                        : "Belum tergabung tim"}
                                </p>
                                <p className="mt-1 text-xs text-accent">
                                    Data beranda diperbarui{" "}
                                    {relativeTime(meta.generated_at)}
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {!isOnline && (
                                    <span
                                        role="status"
                                        className="inline-flex items-center gap-1.5 text-xs text-warning"
                                    >
                                        <CloudOff
                                            className="size-4"
                                            aria-hidden
                                        />
                                        {offlineDrafts.length > 0
                                            ? `Offline · ${offlineDrafts.length} menunggu kirim`
                                            : "Sedang offline"}
                                    </span>
                                )}
                            </div>
                        </section>
                    </CardContent>
                </Card>

                {offlineDrafts.length > 0 && (
                    <section
                        className="rounded-2xl border bg-card p-4"
                        aria-label="Antrean sinkron SIR"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="flex min-w-0 items-center gap-2">
                                <CloudOff
                                    className="size-5 shrink-0 text-warning"
                                    aria-hidden
                                />
                                <div className="min-w-0">
                                    <p className="font-heading text-sm font-semibold">
                                        {isOnline
                                            ? `${offlineDrafts.length} SIR siap dikirim`
                                            : `Offline · ${offlineDrafts.length} SIR menunggu`}
                                    </p>
                                    <p className="text-xs text-foreground/70">
                                        Tersimpan di perangkat ini. Dikirim satu
                                        per satu saat sinyal kembali.
                                    </p>
                                </div>
                            </div>
                            {isOnline &&
                                offlineDrafts.some((draft) => draft.queued) && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        className="h-11"
                                        onClick={() => {
                                            const next = offlineDrafts.find(
                                                (draft) => draft.queued,
                                            );

                                            if (next) {
                                                void retryDraft(next);
                                            }
                                        }}
                                    >
                                        <Send className="size-4" aria-hidden />
                                        Kirim teratas
                                    </Button>
                                )}
                        </div>
                        {syncError && (
                            <p
                                role="alert"
                                className="mt-3 rounded-lg bg-destructive/10 p-2 text-xs text-destructive"
                            >
                                {syncError}
                            </p>
                        )}
                        <div className="mt-3 space-y-2">
                            {offlineDrafts.map((draft) => (
                                <div
                                    key={draft.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-xl border p-3"
                                >
                                    <div className="min-w-0">
                                        <p className="wrap-break-word text-sm font-medium">
                                            {draft.values.description ||
                                                "SIR tanpa uraian"}
                                        </p>
                                        <p className="mt-0.5 text-xs text-foreground/70">
                                            {draft.queued
                                                ? "Menunggu kirim"
                                                : "Draft"}{" "}
                                            · {relativeTime(draft.saved_at)}
                                            {draft.photos.length === 0
                                                ? " · foto perlu dilengkapi"
                                                : ""}
                                            {draft.last_error
                                                ? ` · ${draft.last_error}`
                                                : ""}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="h-11"
                                            onClick={() =>
                                                resumeDraft(draft.id)
                                            }
                                        >
                                            <PencilLine
                                                className="size-4"
                                                aria-hidden
                                            />
                                            Lanjutkan
                                        </Button>
                                        {draft.queued && isOnline && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                className="h-11"
                                                onClick={() =>
                                                    void retryDraft(draft)
                                                }
                                            >
                                                <Send
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Kirim
                                            </Button>
                                        )}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-11"
                                            aria-label="Hapus draft"
                                            onClick={() => discardDraft(draft)}
                                        >
                                            <Trash2
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                <section className="flex flex-wrap items-center gap-2">
                    {project?.status === "setup" &&
                    user.project_role === "project_admin" ? (
                        <Button
                            nativeButton={false}
                            render={
                                <Link
                                    href={route("setup.show", {
                                        project: project.id,
                                        step: 1,
                                    })}
                                />
                            }
                            className="h-12 flex-1 sm:flex-none"
                        >
                            <Wrench className="size-4" aria-hidden />
                            Lanjutkan setup
                        </Button>
                    ) : can.create_inspection ? (
                        <Button
                            nativeButton={false}
                            render={<Link href={route("findings.create")} />}
                            className="h-12 flex-1 sm:flex-none"
                        >
                            <ClipboardList className="size-4" aria-hidden />
                            Buat SIR
                        </Button>
                    ) : null}
                    {can.create_memo && (
                        <Button
                            nativeButton={false}
                            render={<Link href={route("memos.create")} />}
                            variant="outline"
                            className="h-12 flex-1 sm:flex-none"
                        >
                            <FileText className="size-4" aria-hidden />
                            Buat memo
                        </Button>
                    )}
                    <Button
                        type="button"
                        variant="outline"
                        className="h-12"
                        onClick={() => setFilterOpen(true)}
                        aria-label={`Filter beranda${activeFilterLabels.length > 0 ? `, ${activeFilterLabels.length} filter aktif` : ""}`}
                    >
                        <SlidersHorizontal className="size-4" aria-hidden />
                        Filter
                        {activeFilterLabels.length > 0 && (
                            <Badge
                                variant="secondary"
                                className="ml-1 px-1.5 py-0 text-xs tabular-nums"
                            >
                                {activeFilterLabels.length}
                            </Badge>
                        )}
                    </Button>
                </section>

                <Sheet open={filterOpen} onOpenChange={setFilterOpen}>
                    <SheetContent side="bottom" className="max-h-[85dvh] p-0">
                        <SheetHeader className="border-b pr-12">
                            <SheetTitle>Filter beranda</SheetTitle>
                            <SheetDescription>
                                Semua angka dan daftar mengikuti filter aktif.
                            </SheetDescription>
                            <p className="text-xs text-foreground/70">
                                {activeFilterLabels.length > 0
                                    ? `Aktif: ${activeFilterLabels.join(" · ")}`
                                    : "Belum ada filter aktif."}
                            </p>
                        </SheetHeader>
                        <div className="min-h-0 flex-1 overflow-y-auto p-6">
                            <FieldGroup className="gap-4">
                                <Field>
                                    <FieldLabel htmlFor="filter-period">
                                        Periode
                                    </FieldLabel>
                                    <Select
                                        items={meta.options.periods}
                                        value={meta.filters.period}
                                        onValueChange={(value) => {
                                            if (value !== null) {
                                                applyFilter("period", value);
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="filter-period"
                                            className="w-full bg-card"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {meta.options.periods.map(
                                                (option) => (
                                                    <SelectItem
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="filter-group-scope">
                                        Lingkup tim
                                    </FieldLabel>
                                    <Select
                                        items={GROUP_SCOPE_OPTIONS}
                                        value={meta.filters.group_scope}
                                        onValueChange={(value) => {
                                            if (value !== null) {
                                                applyFilter(
                                                    "group_scope",
                                                    value,
                                                );
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="filter-group-scope"
                                            className="w-full bg-card"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {GROUP_SCOPE_OPTIONS.map(
                                                (option) => (
                                                    <SelectItem
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="filter-group">
                                        Tim
                                    </FieldLabel>
                                    <Select
                                        items={[
                                            {
                                                value: "all",
                                                label: "Semua tim",
                                            },
                                            ...meta.options.groups.map(
                                                (option) => ({
                                                    value: String(option.id),
                                                    label: option.name,
                                                }),
                                            ),
                                        ]}
                                        value={
                                            meta.filters.group_id === ""
                                                ? "all"
                                                : meta.filters.group_id
                                        }
                                        onValueChange={(value) => {
                                            if (value !== null) {
                                                applyFilter(
                                                    "group_id",
                                                    value === "all"
                                                        ? ""
                                                        : value,
                                                );
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="filter-group"
                                            className="w-full bg-card"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">
                                                Semua tim
                                            </SelectItem>
                                            {meta.options.groups.map(
                                                (option) => (
                                                    <SelectItem
                                                        key={option.id}
                                                        value={String(
                                                            option.id,
                                                        )}
                                                    >
                                                        {option.name}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="filter-category">
                                        Kategori
                                    </FieldLabel>
                                    <Select
                                        items={[
                                            {
                                                value: "all",
                                                label: "Semua kategori",
                                            },
                                            ...meta.options.categories.map(
                                                (option) => ({
                                                    value: String(option.id),
                                                    label: option.name,
                                                }),
                                            ),
                                        ]}
                                        value={
                                            meta.filters.category_id === ""
                                                ? "all"
                                                : meta.filters.category_id
                                        }
                                        onValueChange={(value) => {
                                            if (value !== null) {
                                                applyFilter(
                                                    "category_id",
                                                    value === "all"
                                                        ? ""
                                                        : value,
                                                );
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="filter-category"
                                            className="w-full bg-card"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">
                                                Semua kategori
                                            </SelectItem>
                                            {meta.options.categories.map(
                                                (option) => (
                                                    <SelectItem
                                                        key={option.id}
                                                        value={String(
                                                            option.id,
                                                        )}
                                                    >
                                                        {option.name}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="filter-aging">
                                        Umur SIR
                                    </FieldLabel>
                                    <Select
                                        items={meta.options.aging}
                                        value={meta.filters.aging}
                                        onValueChange={(value) => {
                                            if (value !== null) {
                                                applyFilter("aging", value);
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="filter-aging"
                                            className="w-full bg-card"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {meta.options.aging.map(
                                                (option) => (
                                                    <SelectItem
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                </Field>
                            </FieldGroup>
                            <FieldDescription className="mt-4">
                                Closing rate: {meta.closing_rate_definition}
                            </FieldDescription>
                        </div>
                        <SheetFooter className="flex-row items-center border-t">
                            <Button
                                type="button"
                                variant="ghost"
                                className="h-11 flex-1"
                                disabled={activeFilterLabels.length === 0}
                                onClick={() => {
                                    resetFilters();
                                    setFilterOpen(false);
                                }}
                            >
                                Atur ulang
                            </Button>
                            <SheetClose
                                render={
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="h-11 flex-1"
                                    />
                                }
                            >
                                Tutup
                            </SheetClose>
                        </SheetFooter>
                    </SheetContent>
                </Sheet>
                <Card className="@container gap-0 p-0 ring-0">
                    <CardContent className="grid grid-cols-1 divide-y px-0 @sm:grid-cols-3 @sm:divide-x @sm:divide-y-0">
                        {stats.map((stat) => (
                            <Link
                                key={stat.id}
                                href={route(
                                    stat.route.name,
                                    stat.route.parameters,
                                )}
                                className="flex min-w-0 items-center justify-between gap-3 px-4 py-3 transition-colors hover:bg-muted/60 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring @sm:flex-col @sm:justify-between @sm:gap-1 @sm:px-3 @sm:py-4 @sm:text-center"
                            >
                                <p className="min-w-0 text-xs leading-tight text-foreground/70 @md:text-xs">
                                    {stat.label}
                                </p>
                                <p className="shrink-0 font-heading text-sm font-semibold tabular-nums @sm:max-w-full @sm:shrink @sm:wrap-break-word @md:text-xl @xl:text-xl">
                                    {stat.display}
                                </p>
                            </Link>
                        ))}
                    </CardContent>
                    <CardFooter className="flex-wrap justify-center gap-x-1 border-t py-4 text-center text-xs text-foreground/70">
                        <span>Closing rate {closingRate}</span>
                        <span aria-hidden="true" className="hidden @sm:inline">
                            ·
                        </span>
                        <span className="w-full @sm:w-auto">
                            {closingDetail}
                        </span>
                    </CardFooter>
                </Card>

                <section className="space-y-2">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-sm font-semibold">
                            Perlu tindakan
                        </h2>
                        {hasAttention && (
                            <Badge variant="outline">
                                {Math.min(attentionItems.length, 5)}
                            </Badge>
                        )}
                    </div>
                    {!hasAttention ? (
                        <Empty className="border border-dashed py-5">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <CheckCircle2
                                        className="text-success"
                                        aria-hidden
                                    />
                                </EmptyMedia>
                                <EmptyTitle className="text-sm font-semibold">
                                    Semua beres
                                </EmptyTitle>
                                <EmptyDescription className="text-xs">
                                    {attentionEmptyDescription(
                                        user.project_role,
                                    )}
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <ItemGroup className="gap-2">
                            {attentionItems
                                .slice(0, 5)
                                .map(({ group, item }) => {
                                    const itemMeta = KIND_META[item.kind] ?? {
                                        label: item.kind,
                                        icon: Inbox,
                                        tone: "muted" as StatusTone,
                                    };
                                    const Icon = itemMeta.icon;
                                    const primary =
                                        item.document_number ?? item.title;
                                    const secondary =
                                        item.document_number &&
                                        item.title !== item.document_number
                                            ? item.body
                                            : item.body || group.label;

                                    return (
                                        <Item
                                            key={`${group.id}-${item.id}`}
                                            size="sm"
                                            render={
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openAttention(item)
                                                    }
                                                    className="text-left"
                                                />
                                            }
                                        >
                                            <ItemMedia
                                                variant="icon"
                                                className="text-muted-foreground"
                                            >
                                                <Icon aria-hidden />
                                            </ItemMedia>
                                            <ItemContent className="min-w-0">
                                                <ItemTitle className="line-clamp-1 w-full">
                                                    {primary}
                                                </ItemTitle>
                                                <ItemDescription className="line-clamp-1 text-xs text-foreground/70">
                                                    {secondary}
                                                </ItemDescription>
                                            </ItemContent>
                                            <ItemActions>
                                                <StatusBadge
                                                    label={itemMeta.label}
                                                    tone={itemMeta.tone}
                                                    className="shrink-0"
                                                />
                                            </ItemActions>
                                        </Item>
                                    );
                                })}
                        </ItemGroup>
                    )}
                </section>

                <section className="space-y-2">
                    <div className="flex items-center justify-between gap-3">
                        <div>
                            <h2 className="text-sm font-semibold">
                                SIR masih open
                            </h2>
                            <p className="text-xs text-foreground/70">
                                Prioritas dari yang paling lama.
                            </p>
                        </div>
                        <Link
                            href={findingsUrl({ status: "open" })}
                            className="text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                        >
                            Lihat semua
                        </Link>
                    </div>
                    {sir.recent.length === 0 ? (
                        <Empty className="border border-dashed py-10">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <ClipboardList aria-hidden />
                                </EmptyMedia>

                                <EmptyTitle className="text-sm font-semibold">
                                    Tidak ada SIR open
                                </EmptyTitle>
                                <EmptyDescription className="text-xs">
                                    Semua SIR pada filter ini sudah ditutup.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <ItemGroup className="gap-2">
                            {sir.recent.slice(0, 5).map((row) => (
                                <Item
                                    key={row.id}
                                    size="sm"
                                    render={
                                        <Link
                                            href={route("findings.show", {
                                                inspection: row.id,
                                            })}
                                        />
                                    }
                                >
                                    <ItemMedia
                                        variant="icon"
                                        className="text-muted-foreground"
                                    >
                                        <ClipboardList aria-hidden />
                                    </ItemMedia>
                                    <ItemContent className="min-w-0">
                                        <ItemTitle className="line-clamp-none w-full wrap-break-word whitespace-normal">
                                            {row.document_number}
                                        </ItemTitle>
                                        <ItemDescription className="line-clamp-none wrap-break-word whitespace-normal text-xs text-foreground/70">
                                            SIR{" "}
                                            {STATUS_LABELS[row.status] ??
                                                row.status}{" "}
                                            · {relativeTime(row.inspected_at)}
                                        </ItemDescription>
                                    </ItemContent>
                                    <ItemActions>
                                        <StatusBadge
                                            label="Open"
                                            tone="warning"
                                            className="shrink-0"
                                        />
                                    </ItemActions>
                                </Item>
                            ))}
                        </ItemGroup>
                    )}
                </section>

                <section className="space-y-2">
                    <div className="flex items-center justify-between gap-3">
                        <div>
                            <h2 className="text-sm font-semibold">
                                {user.project_role === "project_head"
                                    ? "Memo masih open"
                                    : user.project_role === "project_admin"
                                      ? "Memo perlu perhatian"
                                      : "Memo open / menunggu"}
                            </h2>
                            <p className="text-xs text-foreground/70">
                                {user.project_role === "project_head"
                                    ? "Memo terbit yang masih open dan belum terlambat."
                                    : user.project_role === "project_admin"
                                      ? "Memo yang masih open, terlambat, atau menunggu persetujuan."
                                      : "Memo terbit yang masih open, plus memo yang menunggu persetujuan."}
                            </p>
                        </div>
                        <Link
                            href={route("memos.index")}
                            className="text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                        >
                            Lihat semua
                        </Link>
                    </div>
                    {memoRecent.length === 0 ? (
                        <Empty className="border border-dashed py-10">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <FileText aria-hidden />
                                </EmptyMedia>
                                <EmptyTitle className="text-sm font-semibold">
                                    {user.project_role === "project_admin"
                                        ? "Tidak ada memo perlu perhatian"
                                        : "Tidak ada memo open"}
                                </EmptyTitle>
                                <EmptyDescription className="text-xs">
                                    {user.project_role === "project_admin"
                                        ? "Tidak ada memo open, terlambat, atau menunggu persetujuan pada filter ini."
                                        : "Tidak ada memo yang perlu tindak lanjut pada filter ini."}
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <ItemGroup className="gap-2">
                            {memoRecent.slice(0, 5).map((row) => {
                                const pendingApproval =
                                    row.approval_status === "pending";

                                return (
                                    <Item
                                        key={row.id}
                                        size="sm"
                                        render={
                                            <Link
                                                href={route("memos.show", {
                                                    memo: row.id,
                                                })}
                                            />
                                        }
                                    >
                                        <ItemMedia
                                            variant="icon"
                                            className="text-muted-foreground"
                                        >
                                            <FileText aria-hidden />
                                        </ItemMedia>
                                        <ItemContent className="min-w-0">
                                            <ItemTitle className="line-clamp-none w-full wrap-break-word whitespace-normal">
                                                {row.document_number}
                                            </ItemTitle>
                                            <ItemDescription className="line-clamp-none wrap-break-word whitespace-normal text-xs text-foreground/70">
                                                {pendingApproval
                                                    ? "Menunggu persetujuan"
                                                    : `Memo ${
                                                          row.is_overdue
                                                              ? "Terlambat"
                                                              : (STATUS_LABELS[
                                                                    row.status ??
                                                                        ""
                                                                ] ??
                                                                row.status ??
                                                                "Open")
                                                      }`}
                                                {row.issued_at
                                                    ? ` · Terbit ${relativeTime(row.issued_at)}`
                                                    : ""}
                                            </ItemDescription>
                                        </ItemContent>
                                        <ItemActions>
                                            <StatusBadge
                                                label={
                                                    row.is_overdue
                                                        ? "Terlambat"
                                                        : pendingApproval
                                                          ? "Menunggu"
                                                          : "Open"
                                                }
                                                tone={
                                                    row.is_overdue
                                                        ? "destructive"
                                                        : pendingApproval
                                                          ? "info"
                                                          : "warning"
                                                }
                                                title={
                                                    pendingApproval
                                                        ? "Menunggu persetujuan"
                                                        : undefined
                                                }
                                                className="shrink-0"
                                            />
                                        </ItemActions>
                                    </Item>
                                );
                            })}
                        </ItemGroup>
                    )}
                </section>

                <section className="flex items-center justify-between gap-3 rounded-xl bg-card p-4">
                    <div className="min-w-0">
                        <p className="text-sm font-semibold">Laporan</p>
                        <p className="mt-0.5 wrap-break-word text-xs text-foreground/70">
                            {reportFilterSummary} · tren, distribusi, dan
                            analisis proyek
                        </p>
                    </div>
                    <Button
                        nativeButton={false}
                        render={
                            <Link href={route("reports.show", meta.filters)} />
                        }
                        className="h-11 shrink-0"
                    >
                        Buka laporan
                    </Button>
                </section>
            </div>
        </AppLayout>
    );
}
