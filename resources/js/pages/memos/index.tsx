import { Combobox as ComboboxPrimitive } from "@base-ui/react";
import { Link, router } from "@inertiajs/react";
import { format, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import {
    CalendarClock,
    FileSpreadsheet,
    FileText,
    MapPin,
    PenLine,
    Plus,
    Search,
    UserRound,
} from "lucide-react";
import { useCallback, useMemo, useState } from "react";

import AppLayout from "@/app/layouts/app-layout";
import {
    StatusBadge,
    approvalStatusTone,
    memoStatusTone,
} from "@/components/shared/status-badge";
import { Badge } from "@/components/ui/badge";
import { Button, buttonVariants } from "@/components/ui/button";
import {
    Combobox,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
} from "@/components/ui/combobox";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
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
import { Item, ItemContent, ItemGroup, ItemTitle } from "@/components/ui/item";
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
import { cn } from "@/lib/utils";
import {
    approvalStatusLabel,
    type InspectionGroupOption,
    type MemoAspect,
    type MemoListItem,
    type PaginatedData,
} from "@/types";

type MemoScope = "published" | "draft";

interface Props {
    memos: PaginatedData<MemoListItem>;
    groups: InspectionGroupOption[];
    aspects: MemoAspect[];
    open_inspections: Array<{
        id: number;
        document_number: string;
        work_name: string | null;
        work_area: string;
    }>;
    filters: {
        scope?: MemoScope;
        status?: string;
        search?: string;
        aspect?: string | null;
        group_scope?: "mine" | "all";
        group_id?: string;
        period?: string;
        category?: string;
        aging?: string;
        receipt?: string;
    };
    counts: { published: number; draft: number };
    show_issuer: boolean;
    can_create_memo: boolean;
}

interface Filters {
    scope?: MemoScope;
    status?: string;
    search?: string;
    aspect?: string | null;
    group_scope?: "mine" | "all";
    group_id?: string;
    period?: string;
    category?: string;
    aging?: string;
    receipt?: string;
}

const SCOPE_OPTIONS: Array<{ label: string; value: MemoScope }> = [
    { label: "Memo terbit", value: "published" },
    { label: "Draft & Pengajuan", value: "draft" },
];

const STATUS_OPTIONS: Record<
    MemoScope,
    Array<{ label: string; value: string }>
> = {
    published: [
        { label: "Semua", value: "" },
        { label: "Open", value: "open" },
        { label: "Closed", value: "closed" },
        { label: "Terlambat", value: "overdue" },
    ],
    draft: [
        { label: "Semua", value: "" },
        { label: "Draft", value: "draft" },
        { label: "Menunggu", value: "pending" },
        { label: "Ditolak", value: "rejected" },
    ],
};

const PERIOD_OPTIONS = [
    { label: "Semua waktu", value: "all" },
    { label: "7 hari terakhir", value: "7d" },
    { label: "1 bulan terakhir", value: "30d" },
    { label: "3 bulan terakhir", value: "90d" },
    { label: "Bulan ini", value: "month" },
] as const;

function fmtDate(value: string | null): string {
    if (!value) return "—";
    return format(parseISO(value), "d MMM yyyy", { locale: localeId });
}

function MemoStatusBadge({
    memo,
    className,
}: {
    memo: MemoListItem;
    className?: string;
}) {
    const approvalLabel = approvalStatusLabel(memo.approval_status);
    const isPublished = memo.status !== null;
    const statusLabel = isPublished
        ? memo.status === "open"
            ? "Open"
            : "Closed"
        : approvalLabel;

    return (
        <StatusBadge
            className={className}
            label={statusLabel}
            tone={
                memo.status === null
                    ? approvalStatusTone(memo.approval_status)
                    : memoStatusTone(memo.status)
            }
            aria-label={
                isPublished
                    ? `Status: ${statusLabel}. Persetujuan: ${approvalLabel}`
                    : `Status: ${approvalLabel}`
            }
            title={
                isPublished ? `${statusLabel} · ${approvalLabel}` : statusLabel
            }
        />
    );
}

function MemoCard({
    memo,
    showIssuer,
}: {
    memo: MemoListItem;
    showIssuer: boolean;
}) {
    const aspects = memo.aspects.map((aspect) => aspect.name).join(", ");
    const meta = [memo.group?.name, aspects].filter(Boolean).join(", ");

    const details = [
        { label: "Penerima", value: memo.addressee, icon: UserRound },
        { label: "Area", value: memo.work_area, icon: MapPin },
        ...(showIssuer && memo.issuer_name
            ? [
                  {
                      label: "Pembuat",
                      value: [memo.issuer_name, memo.issuer_position]
                          .filter(Boolean)
                          .join(", "),
                      icon: PenLine,
                  },
              ]
            : []),
    ];

    return (
        <Item
            render={<Link href={route("memos.show", memo.id)} />}
            className="items-start p-4 duration-150 ease-out active:scale-[0.98] active:bg-muted motion-reduce:transition-none motion-reduce:active:scale-100"
        >
            <ItemContent className="min-w-0 gap-3">
                <div className="space-y-1">
                    <div className="flex items-start justify-between gap-3">
                        <ItemTitle className="line-clamp-2 min-w-0 text-sm leading-5 font-medium">
                            {memo.work_name ?? "Tanpa nama pekerjaan"}
                        </ItemTitle>
                        <MemoStatusBadge memo={memo} className="shrink-0" />
                    </div>
                    <p className="truncate text-xs text-muted-foreground">
                        <span className="tabular-nums">
                            {memo.document_number ?? "Belum bernomor"}
                        </span>
                        {meta && <span className="ml-3">{meta}</span>}
                    </p>
                </div>

                <dl className="space-y-1 text-xs leading-5">
                    {details.map(({ label, value, icon: Icon }) => (
                        <div key={label} className="flex items-center gap-2">
                            <dt className="shrink-0 text-muted-foreground">
                                <Icon className="size-3.5" aria-hidden />
                                <span className="sr-only">{label}</span>
                            </dt>
                            <dd className="min-w-0 truncate" title={value}>
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>

                <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <p
                        className={cn(
                            "flex items-center gap-2 tabular-nums",
                            memo.is_overdue
                                ? "font-medium text-destructive"
                                : memo.is_due_soon
                                  ? "font-medium text-warning"
                                  : "text-muted-foreground",
                        )}
                    >
                        <CalendarClock
                            className="size-3.5 shrink-0"
                            aria-hidden
                        />
                        {memo.deadline_at
                            ? `${
                                  memo.is_overdue
                                      ? "Terlambat, tenggat"
                                      : memo.is_due_soon
                                        ? "Segera jatuh tempo"
                                        : "Tenggat"
                              } ${fmtDate(memo.deadline_at)}`
                            : "Tanpa tenggat"}
                    </p>

                    {memo.needs_receipt_confirmation && (
                        <Badge
                            variant="outline"
                            title={
                                memo.needs_receipt_reminder && memo.issued_at
                                    ? `Terbit ${fmtDate(memo.issued_at)} dan belum ditandai diterima`
                                    : "Belum ditandai diterima"
                            }
                            className="border-warning/20 bg-warning/10 text-warning dark:bg-warning/20"
                        >
                            {memo.needs_receipt_reminder
                                ? "Perlu konfirmasi"
                                : "Belum diterima"}
                        </Badge>
                    )}
                </div>
            </ItemContent>
        </Item>
    );
}

function EmptyState({ hasFilters }: { hasFilters: boolean }) {
    return (
        <Empty>
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <FileText aria-hidden />
                </EmptyMedia>
                <EmptyTitle>Belum ada memo</EmptyTitle>
                <EmptyDescription>
                    {hasFilters
                        ? "Tidak ada memo yang cocok dengan filter saat ini."
                        : "Memo yang dibuat dari SIR akan tampil di sini."}
                </EmptyDescription>
            </EmptyHeader>
            {!hasFilters && (
                <EmptyContent>
                    <Link
                        href={route("findings.index")}
                        className="inline-flex h-10 items-center justify-center rounded-4xl bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/80"
                    >
                        Lihat SIR
                    </Link>
                </EmptyContent>
            )}
        </Empty>
    );
}

function MemosPagination({
    data,
    filters,
}: {
    data: PaginatedData<unknown>;
    filters: Filters;
}) {
    if (data.last_page <= 1) return null;

    const { current_page, last_page } = data;

    function pageUrl(page: number) {
        const params = new URLSearchParams();
        params.set("scope", filters.scope ?? "published");
        if (filters.status) params.set("status", filters.status);
        if (filters.search) params.set("search", filters.search);
        if (filters.aspect) params.set("aspect", String(filters.aspect));
        if (filters.group_scope) params.set("group_scope", filters.group_scope);
        if (filters.group_id) params.set("group_id", filters.group_id);
        if (filters.period) params.set("period", filters.period);
        if (filters.category) params.set("category", filters.category);
        if (filters.aging) params.set("aging", filters.aging);
        if (filters.receipt) params.set("receipt", filters.receipt);
        params.set("page", String(page));
        return `${route("memos.index")}?${params.toString()}`;
    }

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

export default function MemosIndex({
    memos,
    groups,
    aspects,
    open_inspections,
    filters,
    counts,
    show_issuer,
    can_create_memo,
}: Props) {
    const scope: MemoScope = filters.scope ?? "published";
    const [search, setSearch] = useState(filters.search ?? "");
    const [selectedInspection, setSelectedInspection] = useState("");
    const [createDialogOpen, setCreateDialogOpen] = useState(false);

    const applyFilter = useCallback(
        (params: Partial<Filters>) => {
            router.get(
                route("memos.index"),
                { ...filters, ...params },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        },
        [filters],
    );

    function handleSearch(event: React.FormEvent) {
        event.preventDefault();
        applyFilter({
            scope,
            search,
            status: filters.status,
            aspect: filters.aspect,
        });
    }

    const hasFilters = !!(
        filters.status ||
        filters.search ||
        filters.aspect ||
        filters.group_id ||
        filters.group_scope ||
        filters.category ||
        filters.aging ||
        filters.receipt ||
        (filters.period && filters.period !== "all")
    );

    const exportParams = new URLSearchParams();
    exportParams.set("scope", scope);
    if (filters.status) exportParams.set("status", filters.status);
    if (filters.search) exportParams.set("search", filters.search);
    if (filters.aspect) exportParams.set("aspect", filters.aspect);
    if (filters.group_scope)
        exportParams.set("group_scope", filters.group_scope);
    if (filters.group_id) exportParams.set("group_id", filters.group_id);
    if (filters.period && filters.period !== "all")
        exportParams.set("period", filters.period);
    if (filters.category) exportParams.set("category", filters.category);
    if (filters.aging && filters.aging !== "all")
        exportParams.set("aging", filters.aging);
    if (filters.receipt) exportParams.set("receipt", filters.receipt);
    const exportUrl = `${route("memos.export")}?${exportParams.toString()}`;

    const sirItems = useMemo(
        () =>
            ComboboxPrimitive.createItems(open_inspections, {
                getValue: (inspection) => String(inspection.id),
                getLabel: (inspection) =>
                    `${inspection.document_number} · ${inspection.work_name ?? "Tanpa nama pekerjaan"} · ${inspection.work_area}`,
            }),
        [open_inspections],
    );
    const aspectItems = [
        { value: "all", label: "Semua aspek" },
        ...aspects.map((aspect) => ({
            value: String(aspect.id),
            label: aspect.name,
        })),
    ];

    function openCreatePage() {
        if (!selectedInspection) return;
        setCreateDialogOpen(false);
        router.visit(route("memos.create", { inspection: selectedInspection }));
    }

    return (
        <AppLayout title="Memo" description="Memo tindak lanjut SIR">
            <div className="flex flex-col gap-4">
                {can_create_memo && (
                    <div className="flex flex-col gap-1.5 sm:items-end">
                        <Button
                            type="button"
                            onClick={() => setCreateDialogOpen(true)}
                            disabled={open_inspections.length === 0}
                            className="h-12 w-full gap-2 sm:h-10 sm:w-auto"
                        >
                            <Plus className="size-4" aria-hidden />
                            Buat Memo
                        </Button>
                        {open_inspections.length === 0 && (
                            <p className="text-xs text-muted-foreground">
                                Belum ada SIR Open. Buat SIR terlebih dahulu.
                            </p>
                        )}
                    </div>
                )}

                <div className="flex gap-1.5 rounded-xl bg-muted/60 p-1">
                    {SCOPE_OPTIONS.map((option) => (
                        <button
                            key={option.value}
                            type="button"
                            onClick={() =>
                                applyFilter({
                                    scope: option.value,
                                    status: "",
                                    search: filters.search,
                                    aspect: filters.aspect,
                                    receipt: "",
                                })
                            }
                            className={cn(
                                "min-h-10 flex-1 rounded-lg px-3 text-sm font-medium transition-colors",
                                scope === option.value
                                    ? "bg-background text-foreground shadow-sm"
                                    : "text-muted-foreground hover:text-foreground",
                            )}
                        >
                            {option.label}
                            <span className="ml-1.5 text-xs opacity-70">
                                {counts[option.value]}
                            </span>
                        </button>
                    ))}
                </div>

                <div className="flex gap-1.5 overflow-x-auto pb-1">
                    {STATUS_OPTIONS[scope].map((option) => (
                        <button
                            key={option.value}
                            type="button"
                            onClick={() =>
                                applyFilter({
                                    scope,
                                    status: option.value,
                                    search: filters.search,
                                    aspect: filters.aspect,
                                    receipt: "",
                                })
                            }
                            className={cn(
                                "shrink-0 rounded-full px-4 py-1.5 text-sm font-medium transition-colors",
                                (filters.status ?? "") === option.value
                                    ? "bg-primary text-primary-foreground"
                                    : "bg-muted text-muted-foreground hover:bg-accent",
                            )}
                        >
                            {option.label}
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
                                aria-label="Filter rentang waktu memo"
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
                                aria-label="Filter cakupan kelompok memo"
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
                                    aria-label="Filter kelompok memo"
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

                <div className="flex flex-col gap-2 sm:flex-row">
                    <form onSubmit={handleSearch} className="flex-1">
                        <InputGroup>
                            <InputGroupAddon align="inline-start">
                                <Search className="size-4" aria-hidden />
                            </InputGroupAddon>
                            <InputGroupInput
                                type="search"
                                placeholder="Nomor, area, atau penerima…"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                aria-label="Cari memo"
                            />
                            <InputGroupAddon align="inline-end">
                                <InputGroupButton type="submit">
                                    Cari
                                </InputGroupButton>
                            </InputGroupAddon>
                        </InputGroup>
                    </form>
                    <Select
                        items={aspectItems}
                        value={filters.aspect ?? "all"}
                        onValueChange={(value) =>
                            applyFilter({
                                scope,
                                aspect: value && value !== "all" ? value : null,
                                status: filters.status,
                                search: filters.search,
                            })
                        }
                    >
                        <SelectTrigger className="w-full sm:w-48">
                            <SelectValue placeholder="Semua aspek" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua aspek</SelectItem>
                            {aspects.map((aspect) => (
                                <SelectItem
                                    key={aspect.id}
                                    value={String(aspect.id)}
                                >
                                    {aspect.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                {memos.total > 0 && (
                    <p className="text-xs text-muted-foreground">
                        {memos.total} memo ditemukan
                    </p>
                )}

                {memos.data.length === 0 ? (
                    <EmptyState hasFilters={hasFilters} />
                ) : (
                    <ItemGroup>
                        {memos.data.map((memo) => (
                            <MemoCard
                                key={memo.id}
                                memo={memo}
                                showIssuer={show_issuer}
                            />
                        ))}
                    </ItemGroup>
                )}

                <MemosPagination data={memos} filters={filters} />
            </div>

            <Dialog open={createDialogOpen} onOpenChange={setCreateDialogOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Pilih SIR Sumber</DialogTitle>
                        <DialogDescription>
                            Memo hanya dapat dibuat dari SIR berstatus Open.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-2 pt-1">
                        <Combobox
                            items={sirItems}
                            value={selectedInspection || null}
                            onValueChange={(value) =>
                                setSelectedInspection(value ?? "")
                            }
                        >
                            <ComboboxInput
                                aria-label="Pilih SIR sumber"
                                className="w-full"
                                placeholder="Cari nomor SIR atau area…"
                                showClear
                            />
                            <ComboboxContent>
                                <ComboboxEmpty>
                                    SIR tidak ditemukan.
                                </ComboboxEmpty>
                                <ComboboxList>
                                    {(inspection) => (
                                        <ComboboxItem
                                            key={inspection.id}
                                            value={String(inspection.id)}
                                        >
                                            <span className="min-w-0">
                                                <span className="block font-medium">
                                                    {inspection.document_number}
                                                </span>
                                                <span className="block truncate text-xs text-muted-foreground">
                                                    {inspection.work_name ??
                                                        "Tanpa nama pekerjaan"}
                                                </span>
                                                <span className="block truncate text-xs text-muted-foreground">
                                                    {inspection.work_area}
                                                </span>
                                            </span>
                                        </ComboboxItem>
                                    )}
                                </ComboboxList>
                            </ComboboxContent>
                        </Combobox>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setCreateDialogOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            size="lg"
                            disabled={!selectedInspection}
                            onClick={openCreatePage}
                        >
                            Lanjutkan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
