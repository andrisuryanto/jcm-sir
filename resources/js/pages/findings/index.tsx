import { Link, router, usePage } from "@inertiajs/react";
import { formatDistanceToNow, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import {
    Camera,
    ClipboardList,
    CloudOff,
    FilePenLine,
    FileSpreadsheet,
    Plus,
    Search,
    Send,
    Tag,
    Trash2,
} from "lucide-react";
import { useCallback, useEffect, useState } from "react";
import { toast } from "sonner";

import AppLayout from "@/app/layouts/app-layout";
import {
    StatusBadge,
    inspectionStatusTone,
} from "@/components/shared/status-badge";
import { Badge } from "@/components/ui/badge";
import { Button, buttonVariants } from "@/components/ui/button";
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupInput,
} from "@/components/ui/input-group";
import {
    Item,
    ItemActions,
    ItemContent,
    ItemDescription,
    ItemGroup,
    ItemTitle,
} from "@/components/ui/item";
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from "@/components/ui/pagination";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import {
    isBrowserOnline,
    offlineFindingFormData,
    readOfflineFindingDrafts,
    removeOfflineFindingDraft,
    upsertOfflineFindingDraft,
    type OfflineFindingDraft,
} from "@/lib/offline-drafts";
import { cn } from "@/lib/utils";
import type {
    InspectionGroupOption,
    InspectionListItem,
    PaginatedData,
} from "@/types";
import type { SharedProps } from "@/types/navigation";

interface Filters {
    status?: string;
    search?: string;
    group_scope?: "mine" | "all";
    group_id?: string;
    period?: string;
    category?: string;
    aging?: string;
}

interface Props {
    inspections: PaginatedData<InspectionListItem>;
    groups: InspectionGroupOption[];
    project: { id: number; name: string; code: string };
    filters: Filters;
}

// ── Status Badge ──────────────────────────────────────────────────────────────

function InspectionStatusBadge({
    status,
}: {
    status: InspectionListItem["status"];
}) {
    return (
        <StatusBadge
            label={status === "open" ? "Open" : "Closed"}
            tone={inspectionStatusTone(status)}
        />
    );
}

// ── Inspection Card ───────────────────────────────────────────────────────────

function InspectionCard({ item }: { item: InspectionListItem }) {
    const ago = formatDistanceToNow(parseISO(item.inspected_at), {
        addSuffix: true,
        locale: localeId,
    });

    return (
        <Item
            render={<Link href={route("findings.show", item.id)} />}
            className="items-start gap-3"
        >
            {/* Ikon kategori */}
            <div className="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                <Tag className="size-4" aria-hidden />
            </div>

            <ItemContent className="min-w-0 flex-1 gap-1">
                {/* Baris 1: nomor dokumen + kategori */}
                <div className="flex flex-wrap items-center gap-1.5">
                    <span className="font-mono text-[11px] font-semibold text-muted-foreground">
                        {item.document_number}
                    </span>
                    {item.category && (
                        <span className="rounded-md bg-primary/10 px-1.5 py-0.5 text-[10px] font-medium text-primary">
                            {item.category.name}
                        </span>
                    )}
                    {item.group && (
                        <span className="rounded-md bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">
                            {item.group.name}
                        </span>
                    )}
                </div>
                {/* Baris 2: area pekerjaan */}
                <ItemTitle className="text-sm leading-snug">
                    {item.work_area}
                </ItemTitle>
                {/* Baris 3: waktu + foto */}
                <ItemDescription className="flex items-center gap-2">
                    <span>{ago}</span>
                    {item.finding_photos_count > 0 && (
                        <span className="flex items-center gap-0.5">
                            <Camera className="size-3" aria-hidden />
                            {item.finding_photos_count}
                        </span>
                    )}
                </ItemDescription>
            </ItemContent>

            {/* Status badge — kanan, vertikal center */}
            <ItemActions className="self-center">
                <InspectionStatusBadge status={item.status} />
            </ItemActions>
        </Item>
    );
}

// ── Empty State ───────────────────────────────────────────────────────────────

function EmptyState({ hasFilters }: { hasFilters: boolean }) {
    return (
        <Empty>
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <ClipboardList aria-hidden />
                </EmptyMedia>
                <EmptyTitle>
                    {hasFilters ? "Tidak ada hasil" : "Belum ada SIR"}
                </EmptyTitle>
                <EmptyDescription>
                    {hasFilters
                        ? "Coba ubah filter atau kata kunci pencarian."
                        : "Buat SIR pertama Anda sekarang."}
                </EmptyDescription>
            </EmptyHeader>
            {!hasFilters && (
                <EmptyContent>
                    <Link
                        href={route("findings.create")}
                        className="inline-flex h-10 items-center justify-center gap-2 rounded-4xl bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/80"
                    >
                        <Plus className="size-4" aria-hidden />
                        Buat SIR
                    </Link>
                </EmptyContent>
            )}
        </Empty>
    );
}

// ── Pagination ────────────────────────────────────────────────────────────────

function FindingsPagination({
    data,
    filters,
}: {
    data: PaginatedData<unknown>;
    filters: Filters;
}) {
    if (data.last_page <= 1) return null;

    const { current_page, last_page } = data;

    /** Bangun URL ke halaman tertentu dengan mempertahankan filter aktif. */
    function pageUrl(page: number) {
        const params = new URLSearchParams();
        if (filters.status) params.set("status", filters.status);
        if (filters.search) params.set("search", filters.search);
        if (filters.group_scope) params.set("group_scope", filters.group_scope);
        if (filters.group_id) params.set("group_id", filters.group_id);
        if (filters.period) params.set("period", filters.period);
        if (filters.category) params.set("category", filters.category);
        if (filters.aging) params.set("aging", filters.aging);
        params.set("page", String(page));
        return `${route("findings.index")}?${params.toString()}`;
    }

    /**
     * Hitung halaman yang ditampilkan — selalu tampil maks 5 nomor,
     * dengan ellipsis jika jarak dari tepi > 2.
     */
    function buildRange(): (number | "...")[] {
        if (last_page <= 7) {
            return Array.from({ length: last_page }, (_, i) => i + 1);
        }
        const range: (number | "...")[] = [1];
        if (current_page > 3) range.push("...");
        for (
            let i = Math.max(2, current_page - 1);
            i <= Math.min(last_page - 1, current_page + 1);
            i++
        ) {
            range.push(i);
        }
        if (current_page < last_page - 2) range.push("...");
        range.push(last_page);
        return range;
    }

    const range = buildRange();

    return (
        <Pagination>
            <PaginationContent>
                <PaginationItem>
                    <PaginationPrevious
                        href={pageUrl(current_page - 1)}
                        text="Sebelumnya"
                        aria-disabled={current_page === 1}
                        className={cn(
                            current_page === 1 &&
                                "pointer-events-none opacity-40",
                        )}
                    />
                </PaginationItem>

                {range.map((item, i) =>
                    item === "..." ? (
                        <PaginationItem key={`ellipsis-${i}`}>
                            <PaginationEllipsis />
                        </PaginationItem>
                    ) : (
                        <PaginationItem key={item}>
                            <PaginationLink
                                href={pageUrl(item)}
                                isActive={item === current_page}
                            >
                                {item}
                            </PaginationLink>
                        </PaginationItem>
                    ),
                )}

                <PaginationItem>
                    <PaginationNext
                        href={pageUrl(current_page + 1)}
                        text="Berikutnya"
                        aria-disabled={current_page === last_page}
                        className={cn(
                            current_page === last_page &&
                                "pointer-events-none opacity-40",
                        )}
                    />
                </PaginationItem>
            </PaginationContent>
        </Pagination>
    );
}

// ── Status Filter Tabs ────────────────────────────────────────────────────────

const STATUS_OPTIONS = [
    { label: "Semua", value: "" },
    { label: "Open", value: "open" },
    { label: "Closed", value: "closed" },
] as const;

const PERIOD_OPTIONS = [
    { label: "Semua waktu", value: "all" },
    { label: "7 hari terakhir", value: "7d" },
    { label: "1 bulan terakhir", value: "30d" },
    { label: "3 bulan terakhir", value: "90d" },
    { label: "Bulan ini", value: "month" },
] as const;

// ── Main Page ─────────────────────────────────────────────────────────────────

export default function FindingsIndex({
    inspections,
    groups,
    project,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? "");
    const [offlineDrafts, setOfflineDrafts] = useState<OfflineFindingDraft[]>(
        [],
    );
    const [isOnline, setIsOnline] = useState(isBrowserOnline());
    const canCreateInspection =
        usePage<SharedProps>().props.can.create_inspection;

    useEffect(() => {
        const refresh = () => {
            setOfflineDrafts(readOfflineFindingDrafts());
            setIsOnline(isBrowserOnline());
        };

        refresh();
        window.addEventListener("online", refresh);
        window.addEventListener("offline", refresh);

        return () => {
            window.removeEventListener("online", refresh);
            window.removeEventListener("offline", refresh);
        };
    }, []);

    function resumeDraft(id: string): void {
        router.visit(route("findings.create", { draft: id }));
    }

    function discardDraft(draft: OfflineFindingDraft): void {
        removeOfflineFindingDraft(draft.id);
        setOfflineDrafts(readOfflineFindingDrafts());
    }

    async function retryDraft(draft: OfflineFindingDraft): Promise<void> {
        if (!isBrowserOnline()) {
            toast.error("Masih offline. Antrean tetap tersimpan di perangkat.");

            return;
        }

        try {
            const formData = await offlineFindingFormData(draft);

            router.post(route("findings.store"), formData, {
                forceFormData: true,
                onSuccess: () => {
                    removeOfflineFindingDraft(draft.id);
                    setOfflineDrafts(readOfflineFindingDrafts());
                    toast.success("SIR berhasil dikirim.");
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
                    toast.error(text);
                },
            });
        } catch {
            toast.error("Gagal menyiapkan SIR dari perangkat.");
        }
    }

    const applyFilter = useCallback(
        (params: Partial<Filters>) => {
            router.get(
                route("findings.index"),
                { ...filters, ...params },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        },
        [filters],
    );

    function handleSearch(e: React.FormEvent) {
        e.preventDefault();
        applyFilter({ search });
    }

    const hasFilters = !!(
        filters.status ||
        filters.search ||
        filters.group_id ||
        filters.group_scope ||
        filters.category ||
        filters.aging ||
        (filters.period && filters.period !== "all")
    );

    const exportParams = new URLSearchParams();
    if (filters.status) exportParams.set("status", filters.status);
    if (filters.search) exportParams.set("search", filters.search);
    if (filters.group_scope)
        exportParams.set("group_scope", filters.group_scope);
    if (filters.group_id) exportParams.set("group_id", filters.group_id);
    if (filters.period && filters.period !== "all")
        exportParams.set("period", filters.period);
    if (filters.category) exportParams.set("category", filters.category);
    if (filters.aging && filters.aging !== "all")
        exportParams.set("aging", filters.aging);
    const exportQuery = exportParams.toString();
    const exportUrl = `${route("findings.export")}${exportQuery ? `?${exportQuery}` : ""}`;

    return (
        <AppLayout title="SIR" description={project.name}>
            <div className="flex flex-col gap-4">
                {canCreateInspection && (
                    <div className="flex justify-end">
                        <Button
                            nativeButton={false}
                            render={<Link href={route("findings.create")} />}
                            className="h-12 w-full gap-2 sm:h-10 sm:w-auto"
                        >
                            <Plus className="size-4" aria-hidden />
                            Buat SIR
                        </Button>
                    </div>
                )}

                {offlineDrafts.length > 0 && (
                    <section
                        className="rounded-2xl border bg-card p-4"
                        aria-label="Draft SIR di perangkat"
                    >
                        {/* Header section */}
                        <div className="flex items-center gap-2">
                            <CloudOff
                                className="size-5 shrink-0 text-warning"
                                aria-hidden
                            />
                            <div className="min-w-0">
                                <p className="font-heading text-sm font-semibold">
                                    {offlineDrafts.length} draft SIR di
                                    perangkat
                                </p>
                                <p className="text-xs text-foreground/70">
                                    Belum masuk daftar SIR sampai dikirim.
                                </p>
                            </div>
                        </div>

                        {/* Daftar draft */}
                        <div className="mt-3 flex flex-col gap-2">
                            {offlineDrafts.map((draft) => {
                                const ago = formatDistanceToNow(
                                    parseISO(draft.saved_at),
                                    { addSuffix: true, locale: localeId },
                                );

                                // Strip HTML tag Tiptap → teks bersih untuk preview
                                const descriptionText = draft.values.description
                                    ? draft.values.description
                                          .replace(/<[^>]+>/g, " ")
                                          .replace(/\s+/g, " ")
                                          .trim()
                                    : "";

                                // Format tanggal inspeksi sebagai label utama
                                // Format tanggal inspeksi "yyyy-MM-ddTHH:mm" → label
                                // Parse manual tanpa Date constructor agar tidak
                                // terpengaruh konversi timezone browser.
                                const inspectedLabel = (() => {
                                    const raw = draft.values.inspected_at;
                                    if (!raw) return null;
                                    const [datePart, timePart] = raw.split("T");
                                    if (!datePart) return raw;
                                    const [y, m, d] = datePart.split("-");
                                    const time = timePart?.slice(0, 5) ?? "";
                                    const months = [
                                        "Jan",
                                        "Feb",
                                        "Mar",
                                        "Apr",
                                        "Mei",
                                        "Jun",
                                        "Jul",
                                        "Agu",
                                        "Sep",
                                        "Okt",
                                        "Nov",
                                        "Des",
                                    ];
                                    const monthLabel =
                                        months[parseInt(m ?? "1") - 1] ?? m;
                                    return `${parseInt(d ?? "1")} ${monthLabel} ${y}${time ? `, ${time}` : ""}`;
                                })();

                                return (
                                    <div
                                        key={draft.id}
                                        className="overflow-hidden rounded-xl border"
                                    >
                                        {/* Info */}
                                        <div className="p-3">
                                            <div className="flex items-center gap-2">
                                                <Badge
                                                    variant="outline"
                                                    className={cn(
                                                        "shrink-0 text-[10px] font-semibold uppercase tracking-wide",
                                                        draft.queued
                                                            ? "border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-400"
                                                            : "border-border",
                                                    )}
                                                >
                                                    {draft.queued
                                                        ? "Antrean"
                                                        : "Draft"}
                                                </Badge>
                                                <span className="text-xs text-muted-foreground">
                                                    {ago}
                                                </span>
                                            </div>

                                            {/* Label utama: nama inspector + tanggal */}
                                            <p className="mt-1.5 text-sm font-medium">
                                                {draft.values.inspector_name}
                                                {inspectedLabel && (
                                                    <span className="ml-1.5 font-normal text-muted-foreground">
                                                        · {inspectedLabel}
                                                    </span>
                                                )}
                                            </p>

                                            {/* Preview deskripsi — teks bersih, truncate 2 baris */}
                                            {descriptionText && (
                                                <p className="mt-0.5 line-clamp-2 text-xs text-muted-foreground">
                                                    {descriptionText}
                                                </p>
                                            )}

                                            {/* Peringatan */}
                                            {draft.photos.length === 0 && (
                                                <p className="mt-1 text-xs text-warning">
                                                    ⚠ Foto perlu dilengkapi.
                                                </p>
                                            )}
                                            {draft.last_error && (
                                                <p className="mt-1 text-xs text-destructive">
                                                    {draft.last_error}
                                                </p>
                                            )}
                                        </div>

                                        {/* Action bar — border-top */}
                                        <div className="flex items-center gap-2 border-t bg-muted/40 px-3 py-2">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                className="h-8 gap-1.5 text-xs"
                                                onClick={() =>
                                                    resumeDraft(draft.id)
                                                }
                                            >
                                                <FilePenLine
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                                Lanjutkan
                                            </Button>

                                            {draft.queued && isOnline && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    className="h-8 gap-1.5 text-xs"
                                                    onClick={() =>
                                                        void retryDraft(draft)
                                                    }
                                                >
                                                    <Send
                                                        className="size-3.5"
                                                        aria-hidden
                                                    />
                                                    Kirim
                                                </Button>
                                            )}

                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                className="ml-auto h-8 gap-1.5 text-xs text-muted-foreground hover:text-destructive"
                                                aria-label="Hapus draft"
                                                onClick={() =>
                                                    discardDraft(draft)
                                                }
                                            >
                                                <Trash2
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                                Hapus
                                            </Button>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                )}

                {/* Filter status */}
                <div className="flex gap-1.5">
                    {STATUS_OPTIONS.map((opt) => (
                        <button
                            key={opt.value}
                            type="button"
                            onClick={() =>
                                applyFilter({
                                    status: opt.value,
                                    search: filters.search,
                                })
                            }
                            className={cn(
                                "rounded-full px-4 py-1.5 text-sm font-medium transition-colors",
                                (filters.status ?? "") === opt.value
                                    ? "bg-primary text-primary-foreground"
                                    : "bg-muted text-muted-foreground hover:bg-accent",
                            )}
                        >
                            {opt.label}
                        </button>
                    ))}
                </div>

                {/* Filter rentang waktu + export */}
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div className="sm:w-60">
                        <Select
                            items={PERIOD_OPTIONS}
                            value={filters.period ?? "all"}
                            onValueChange={(value) => {
                                if (value !== null) {
                                    applyFilter({ period: value });
                                }
                            }}
                        >
                            <SelectTrigger
                                className="w-full"
                                aria-label="Filter rentang waktu"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {PERIOD_OPTIONS.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <a
                        href={exportUrl}
                        className={cn(
                            buttonVariants({ variant: "success" }),
                            "h-11 gap-2 sm:ml-auto sm:h-10",
                        )}
                    >
                        <FileSpreadsheet className="size-4" aria-hidden />
                        Export Excel
                    </a>
                </div>

                {groups.length > 0 && (
                    <div className="flex gap-2">
                        <Select
                            items={[
                                { value: "mine", label: "Tim saya" },
                                { value: "all", label: "Semua tim" },
                            ]}
                            value={filters.group_scope ?? "mine"}
                            onValueChange={(value) =>
                                applyFilter({
                                    group_scope: (value ?? "mine") as
                                        | "mine"
                                        | "all",
                                    group_id: "",
                                })
                            }
                        >
                            <SelectTrigger
                                className="w-full"
                                aria-label="Filter cakupan kelompok"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="mine">Tim saya</SelectItem>
                                <SelectItem value="all">Semua tim</SelectItem>
                            </SelectContent>
                        </Select>

                        {groups.length > 1 && (
                            <Select
                                value={filters.group_id || "__all__"}
                                onValueChange={(value) => {
                                    const nextGroup = value ?? "";
                                    applyFilter({
                                        group_id:
                                            nextGroup === "__all__"
                                                ? ""
                                                : nextGroup,
                                        group_scope: "all",
                                    });
                                }}
                            >
                                <SelectTrigger
                                    className="w-full"
                                    aria-label="Filter kelompok"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="__all__">
                                        Semua kelompok
                                    </SelectItem>
                                    {groups.map((group) => (
                                        <SelectItem
                                            key={group.id}
                                            value={String(group.id)}
                                        >
                                            {group.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        )}
                    </div>
                )}

                {/* Search */}
                <form onSubmit={handleSearch}>
                    <InputGroup>
                        <InputGroupAddon align="inline-start">
                            <Search className="size-4" aria-hidden />
                        </InputGroupAddon>
                        <InputGroupInput
                            type="search"
                            placeholder="Nomor, area, atau uraian…"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            aria-label="Cari SIR"
                        />
                        <InputGroupAddon align="inline-end">
                            <InputGroupButton type="submit">
                                Cari
                            </InputGroupButton>
                        </InputGroupAddon>
                    </InputGroup>
                </form>

                {/* Total */}
                {inspections.total > 0 && (
                    <p className="text-xs text-muted-foreground">
                        {inspections.total} SIR ditemukan
                    </p>
                )}

                {/* List */}
                {inspections.data.length === 0 ? (
                    <EmptyState hasFilters={hasFilters} />
                ) : (
                    <ItemGroup>
                        {inspections.data.map((item) => (
                            <InspectionCard key={item.id} item={item} />
                        ))}
                    </ItemGroup>
                )}

                {/* Pagination */}
                <FindingsPagination data={inspections} filters={filters} />
            </div>
        </AppLayout>
    );
}
