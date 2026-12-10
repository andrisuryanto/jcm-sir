import { Link, router, usePage } from "@inertiajs/react";
import {
    CalendarDays,
    ChevronRight,
    Download,
    ShieldCheck,
    SlidersHorizontal,
    X,
} from "lucide-react";
import { useState } from "react";

import AppLayout from "@/app/layouts/app-layout";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardHeader,
    CardFooter,
} from "@/components/ui/card";
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
} from "@/components/ui/field";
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
import { ChevronDown } from "lucide-react";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import type { SharedProps } from "@/types/navigation";
import type { ReportFilters, ReportsShowProps } from "@/types/report";

const TAB_LABELS: Record<string, string> = {
    project: "Proyek",
    sir: "SIR",
    memo: "Memo",
};

const STATUS_BAR_CLASSES = {
    open: "bg-info",
    warning: "bg-warning",
    success: "bg-success",
} as const;

type MeterTone = keyof typeof STATUS_BAR_CLASSES;

const STATUS_LABELS: Record<string, string> = {
    published: "Diterbitkan",
    draft: "Draft",
    overdue: "Terlambat",
    pending: "Menunggu",
    closed: "Selesai",
    open: "Open",
};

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

function duration(minutes: number | null): string {
    if (minutes === null) {
        return "—";
    }

    if (minutes < 60) {
        return `${Math.round(minutes)} mnt`;
    }

    if (minutes < 1440) {
        return `${Math.round(minutes / 60)} jam`;
    }

    return `${Math.round(minutes / 1440)} hari`;
}

function Meter({
    value,
    tone = "open",
}: {
    value: number | null;
    tone?: MeterTone;
}) {
    const width = value === null ? 0 : Math.min(100, Math.max(0, value));
    const toneClass = STATUS_BAR_CLASSES[tone];

    return (
        <div
            className="h-1.5 w-full overflow-hidden rounded-full bg-muted"
            role="img"
            aria-label={percent(value)}
        >
            <div
                className={`h-full rounded-full ${toneClass}`}
                style={{ width: `${width}%` }}
            />
        </div>
    );
}

function SectionTitle({ title, note }: { title: string; note?: string }) {
    return (
        <div className="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
            <h2 className="text-base font-semibold tracking-tight">{title}</h2>
            {note && (
                <p className="text-sm text-foreground/80 sm:max-w-[60%] sm:text-right">
                    {note}
                </p>
            )}
        </div>
    );
}

function MiniList({
    rows,
    hrefFor,
    empty = "Belum ada data.",
}: {
    rows: Array<{ label: string; value: string; detail?: string }>;
    hrefFor?: (index: number) => string;
    empty?: string;
}) {
    if (rows.length === 0) {
        return (
            <p className="rounded-xl border border-dashed p-4 text-center text-sm text-foreground/80">
                {empty}
            </p>
        );
    }

    return (
        <ul className="divide-y rounded-xl border">
            {rows.map((row, index) => {
                const content = (
                    <span className="flex w-full items-start justify-between gap-3 px-3 py-2.5 text-left">
                        <span className="min-w-0">
                            <span className="block break-words text-sm font-medium">
                                {row.label}
                            </span>
                            {row.detail && (
                                <span className="mt-0.5 block break-words text-sm text-foreground/80">
                                    {row.detail}
                                </span>
                            )}
                        </span>
                        <span className="flex shrink-0 items-center gap-1 text-right font-mono text-sm tabular-nums text-muted-foreground">
                            {row.value}
                            {hrefFor && (
                                <ChevronRight className="size-4" aria-hidden />
                            )}
                        </span>
                    </span>
                );

                return (
                    <li key={`${row.label}-${index}`}>
                        {hrefFor ? (
                            <Link
                                href={hrefFor(index)}
                                className="block transition-colors hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring"
                            >
                                {content}
                            </Link>
                        ) : (
                            content
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

export default function Report({ analysis, meta }: ReportsShowProps) {
    const { auth } = usePage<SharedProps>().props;
    const project = auth.user.project;
    const [activeTab, setActiveTab] = useState(meta.tabs[0] ?? "sir");
    const [filterOpen, setFilterOpen] = useState(false);
    const currentTab = meta.tabs.includes(activeTab)
        ? activeTab
        : (meta.tabs[0] ?? "sir");
    const sir = analysis.sir;
    const memo = analysis.memo;
    const projectAnalysis = analysis.project;
    const weeklyMax = Math.max(1, ...sir.weekly.map((week) => week.total));
    const defaultScope = meta.role === "inspector" ? "mine" : "all";
    const periodLabel =
        meta.options.periods.find(
            (option) => option.value === meta.filters.period,
        )?.label ?? "Semua periode";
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
    const teamFilterValue =
        meta.filters.group_id !== ""
            ? meta.filters.group_id
            : meta.filters.group_scope;
    const teamFilterLabel =
        meta.filters.group_id !== ""
            ? groupName
            : meta.filters.group_scope === "all"
              ? "Semua tim"
              : "Tim saya";
    const categoryRows = [...sir.categories].sort(
        (a, b) => b.open - a.open || b.total - a.total,
    );
    const topCategory = categoryRows.find((row) => row.open > 0);
    const agingTotal = sir.aging.reduce((sum, row) => sum + row.count, 0);
    const activeFilters = [
        meta.filters.period !== "all"
            ? {
                  key: "period",
                  label: `Periode: ${periodLabel}`,
                  clear: () => applyFilters({ period: "all" }),
              }
            : null,
        teamFilterValue !== defaultScope
            ? {
                  key: "team",
                  label: `Tim: ${teamFilterLabel}`,
                  clear: () =>
                      applyFilters({ group_scope: defaultScope, group_id: "" }),
              }
            : null,
        meta.filters.category_id !== ""
            ? {
                  key: "category",
                  label: `Kategori: ${categoryName}`,
                  clear: () => applyFilters({ category_id: "" }),
              }
            : null,
        meta.filters.aging !== "all"
            ? {
                  key: "aging",
                  label: `Umur: ${agingLabel}`,
                  clear: () => applyFilters({ aging: "all" }),
              }
            : null,
    ].filter(
        (filter): filter is { key: string; label: string; clear: () => void } =>
            filter !== null,
    );
    const filterSummary =
        activeFilters.length > 0
            ? activeFilters.map((filter) => filter.label).join(" · ")
            : "Semua data";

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

    function memosUrl(extra: Record<string, string | number> = {}): string {
        return route("memos.index", queryWith(extra));
    }

    function inspectorReportUrl(): string {
        return route("home.inspector-report.pdf", meta.filters);
    }

    function applyFilters(overrides: Partial<ReportFilters>): void {
        router.get(
            route("reports.show"),
            { ...meta.filters, ...overrides },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function applyTeamFilter(value: string): void {
        if (value === "mine" || value === "all") {
            applyFilters({ group_scope: value, group_id: "" });
            return;
        }

        applyFilters({ group_scope: "all", group_id: value });
    }

    function resetFilters(): void {
        applyFilters({
            period: "all",
            group_scope: defaultScope,
            group_id: "",
            category_id: "",
            aging: "all",
        });
    }

    return (
        <AppLayout
            title="Laporan"
            description={project ? `Proyek aktif: ${project.name}` : undefined}
            backHref={route("home")}
        >
            <div className="flex flex-col gap-5">
                <section className="rounded-2xl">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="min-w-0 space-y-1">
                            <p className="text-base font-semibold tracking-tight">
                                {filterSummary}
                            </p>
                            <p className="text-xs wrap-break-word text-foreground/70">
                                Diperbarui {relativeTime(meta.generated_at)} ·{" "}
                                {meta.closing_rate_definition}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {meta.role === "inspector" && (
                                <Button
                                    nativeButton={false}
                                    render={
                                        <a
                                            href={inspectorReportUrl()}
                                            target="_blank"
                                            rel="noreferrer"
                                        />
                                    }
                                    className="h-11 shrink-0 whitespace-nowrap"
                                >
                                    <Download className="size-4" aria-hidden />
                                    Unduh PDF
                                </Button>
                            )}
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11"
                                onClick={() => setFilterOpen(true)}
                                aria-label={`Filter laporan${activeFilters.length > 0 ? `, ${activeFilters.length} filter aktif` : ""}`}
                            >
                                <SlidersHorizontal
                                    className="size-4"
                                    aria-hidden
                                />
                                Filter
                                {activeFilters.length > 0 && (
                                    <Badge
                                        variant="secondary"
                                        className="ml-1 px-1.5 py-0 text-xs tabular-nums"
                                    >
                                        {activeFilters.length}
                                    </Badge>
                                )}
                            </Button>
                        </div>
                    </div>
                    {activeFilters.length > 0 && (
                        <div className="mt-3 flex flex-wrap gap-2">
                            {activeFilters.map((filter) => (
                                <button
                                    key={filter.key}
                                    type="button"
                                    onClick={filter.clear}
                                    className="inline-flex min-h-9 items-center gap-1.5 rounded-full border bg-background px-3 text-sm transition-colors hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring"
                                >
                                    {filter.label}
                                    <X className="size-3.5" aria-hidden />
                                </button>
                            ))}
                        </div>
                    )}
                </section>

                <Sheet open={filterOpen} onOpenChange={setFilterOpen}>
                    <SheetContent side="bottom" className="max-h-[85dvh] p-0">
                        <SheetHeader className="border-b pr-12">
                            <SheetTitle>Filter laporan</SheetTitle>
                            <SheetDescription>
                                Semua angka dan daftar mengikuti filter aktif.
                            </SheetDescription>
                            <p className="text-xs text-foreground/70">
                                {activeFilters.length > 0
                                    ? `Aktif: ${activeFilters.map((filter) => filter.label).join(" · ")}`
                                    : "Belum ada filter aktif."}
                            </p>
                        </SheetHeader>
                        <div className="min-h-0 flex-1 overflow-y-auto p-6">
                            <FieldGroup className="gap-4">
                                <Field>
                                    <FieldLabel htmlFor="report-filter-period">
                                        Periode
                                    </FieldLabel>
                                    <Select
                                        items={meta.options.periods}
                                        value={meta.filters.period}
                                        onValueChange={(value) => {
                                            if (value !== null) {
                                                applyFilters({
                                                    period: value,
                                                });
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="report-filter-period"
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
                                    <FieldLabel htmlFor="report-filter-team">
                                        Tim
                                    </FieldLabel>
                                    <Select
                                        items={[
                                            {
                                                value: "mine",
                                                label: "Tim saya",
                                            },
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
                                        value={teamFilterValue}
                                        onValueChange={(value) => {
                                            if (value !== null) {
                                                applyTeamFilter(value);
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="report-filter-team"
                                            className="w-full bg-card"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="mine">
                                                Tim saya
                                            </SelectItem>
                                            <SelectItem value="all">
                                                Semua tim
                                            </SelectItem>
                                            {meta.options.groups.map(
                                                (option) => (
                                                    <SelectItem
                                                        key={option.id}
                                                        value={String(option.id)}
                                                    >
                                                        {option.name}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="report-filter-category">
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
                                                applyFilters({
                                                    category_id:
                                                        value === "all"
                                                            ? ""
                                                            : value,
                                                });
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="report-filter-category"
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
                                                        value={String(option.id)}
                                                    >
                                                        {option.name}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="report-filter-aging">
                                        Umur SIR
                                    </FieldLabel>
                                    <Select
                                        items={meta.options.aging}
                                        value={meta.filters.aging}
                                        onValueChange={(value) => {
                                            if (value !== null) {
                                                applyFilters({
                                                    aging: value,
                                                });
                                            }
                                        }}
                                    >
                                        <SelectTrigger
                                            id="report-filter-aging"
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
                                disabled={activeFilters.length === 0}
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

                <Tabs
                    value={currentTab}
                    onValueChange={(val) => val && setActiveTab(val)}
                >
                    <TabsList className="w-full">
                        {meta.tabs.map((tab) => (
                            <TabsTrigger
                                key={tab}
                                value={tab}
                                className="flex-1"
                            >
                                {TAB_LABELS[tab] ?? tab}
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="sir">
                        <div className="space-y-5 pt-4">
                            <section>
                                {sir.summary.total > 0 && (
                                    <>
                                        <Card className="mt-4 ">
                                            <CardHeader className="flex flex-row items-start justify-between gap-3">
                                                <div className="min-w-0 flex-1">
                                                    <h2 className="text-base font-semibold tracking-tight">
                                                        Apa yang perlu ditindak?
                                                    </h2>
                                                    <p className="mt-1 wrap-break-word text-sm text-foreground/80">
                                                        {sir.summary.total === 0
                                                            ? "Belum ada SIR pada filter ini."
                                                            : `${number(sir.summary.open)} dari ${number(sir.summary.total)} SIR masih open.`}
                                                    </p>
                                                </div>
                                                <ul
                                                    className="flex shrink-0 flex-col gap-1 text-sm text-foreground/80 sm:flex-row sm:items-center sm:gap-4"
                                                    aria-label="Keterangan warna"
                                                >
                                                    <li className="flex items-center gap-1.5">
                                                        <span
                                                            className="size-2.5 rounded-full bg-success"
                                                            aria-hidden
                                                        />
                                                        Selesai
                                                    </li>
                                                    <li className="flex items-center gap-1.5">
                                                        <span
                                                            className="size-2.5 rounded-full bg-info"
                                                            aria-hidden
                                                        />
                                                        Open
                                                    </li>
                                                </ul>
                                            </CardHeader>
                                            <CardContent>
                                                <div
                                                    className="flex h-2 overflow-hidden rounded-full"
                                                    role="img"
                                                    aria-label={`${percent(sir.summary.closing_rate)} SIR selesai`}
                                                >
                                                    <div
                                                        className="bg-success"
                                                        style={{
                                                            width: `${(sir.summary.closed / sir.summary.total) * 100}%`,
                                                        }}
                                                    />
                                                    <div
                                                        className="bg-info"
                                                        style={{
                                                            width: `${(sir.summary.open / sir.summary.total) * 100}%`,
                                                        }}
                                                    />
                                                </div>
                                                <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-foreground/80">
                                                    <span>
                                                        {number(
                                                            sir.summary.open,
                                                        )}{" "}
                                                        open
                                                    </span>
                                                    <span>
                                                        {number(
                                                            sir.summary.closed,
                                                        )}{" "}
                                                        selesai
                                                    </span>
                                                    <span>
                                                        Closing rate{" "}
                                                        {percent(
                                                            sir.summary
                                                                .closing_rate,
                                                        )}
                                                    </span>
                                                </div>
                                            </CardContent>
                                            <CardFooter>
                                                {sir.summary.total > 0 && (
                                                    <Button
                                                        nativeButton={false}
                                                        render={
                                                            <Link
                                                                href={findingsUrl(
                                                                    {
                                                                        status: "open",
                                                                    },
                                                                )}
                                                            />
                                                        }
                                                        className="h-11 w-full"
                                                    >
                                                        Tindak lanjuti
                                                    </Button>
                                                )}
                                            </CardFooter>
                                        </Card>
                                    </>
                                )}
                            </section>

                            <section>
                                <Card>
                                    <CardHeader>
                                        <SectionTitle
                                            title="Di mana yang paling tertinggal?"
                                            note={
                                                topCategory
                                                    ? `${topCategory.name} punya ${number(topCategory.open)} SIR open.`
                                                    : "Semua kategori sudah tidak punya SIR open."
                                            }
                                        />
                                    </CardHeader>
                                    <CardContent>
                                        <MiniList
                                            rows={categoryRows.map((row) => ({
                                                label: row.name,
                                                value: `${number(row.open)} open`,
                                                detail: `${number(row.total)} SIR · ${number(row.closed)} selesai · closing rate ${percent(row.closing_rate)}`,
                                            }))}
                                            hrefFor={(index) => {
                                                const category =
                                                    categoryRows[index];

                                                return category &&
                                                    category.id !== 0
                                                    ? findingsUrl({
                                                          category: category.id,
                                                          status: "open",
                                                      })
                                                    : findingsUrl({
                                                          status: "open",
                                                      });
                                            }}
                                            empty="Belum ada SIR pada filter ini."
                                        />
                                    </CardContent>
                                </Card>
                            </section>

                            <div className="grid gap-5 lg:grid-cols-2">
                                <section>
                                    <Card>
                                        <CardHeader>
                                            <SectionTitle
                                                title="Ada yang mendesak?"
                                                note={
                                                    agingTotal > 0
                                                        ? "Ketuk bucket untuk melihat SIR open."
                                                        : undefined
                                                }
                                            />
                                            <div className="flex flex-wrap gap-4 text-sm text-foreground/80">
                                                <span className="flex items-center gap-1">
                                                    <span
                                                        className="size-2 rounded-full bg-info"
                                                        aria-hidden
                                                    />{" "}
                                                    open &lt; 14 hari
                                                </span>
                                                <span className="flex items-center gap-1">
                                                    <span
                                                        className="size-2 rounded-full bg-warning"
                                                        aria-hidden
                                                    />{" "}
                                                    open ≥ 14 hari
                                                </span>
                                            </div>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="space-y-1">
                                                {sir.aging.map((bucket) => (
                                                    <Link
                                                        key={bucket.value}
                                                        href={findingsUrl({
                                                            aging: bucket.value,
                                                            status: "open",
                                                        })}
                                                        className="block space-y-2 rounded-lg px-2 py-2 transition-colors hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring"
                                                    >
                                                        <span className="flex items-center justify-between gap-3 text-sm">
                                                            <span className="font-medium">
                                                                {bucket.label}
                                                            </span>
                                                            <span className="flex items-center gap-1 font-mono tabular-nums text-muted-foreground">
                                                                {number(
                                                                    bucket.count,
                                                                )}{" "}
                                                                open
                                                                <ChevronRight
                                                                    className="size-4"
                                                                    aria-hidden
                                                                />
                                                            </span>
                                                        </span>
                                                        <Meter
                                                            value={
                                                                (bucket.count /
                                                                    Math.max(
                                                                        1,
                                                                        agingTotal,
                                                                    )) *
                                                                100
                                                            }
                                                            tone={
                                                                bucket.value ===
                                                                "gte14"
                                                                    ? "warning"
                                                                    : "open"
                                                            }
                                                        />
                                                    </Link>
                                                ))}
                                            </div>
                                        </CardContent>
                                    </Card>
                                </section>

                                <section>
                                    <Card>
                                        <CardHeader>
                                            <SectionTitle
                                                title="Kapan SIR paling banyak dibuat?"
                                                note="Jumlah SIR baru per minggu."
                                            />
                                        </CardHeader>
                                        <CardContent>
                                            <div className="space-y-2">
                                                {sir.weekly.length === 0 && (
                                                    <p className="py-6 text-center text-sm text-foreground/80">
                                                        Belum ada data.
                                                    </p>
                                                )}
                                                {sir.weekly.map((week) => (
                                                    <div
                                                        key={week.key}
                                                        className="grid grid-cols-[3.5rem_1fr_3rem] items-center gap-2"
                                                    >
                                                        <span className="text-sm text-foreground/80">
                                                            {week.label}
                                                        </span>
                                                        <div className="flex h-2 overflow-hidden rounded-full bg-muted">
                                                            <div
                                                                className="bg-info"
                                                                style={{
                                                                    width: `${(week.total / weeklyMax) * 100}%`,
                                                                }}
                                                            />
                                                        </div>
                                                        <span className="text-right font-mono text-sm tabular-nums">
                                                            {week.total}
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        </CardContent>
                                    </Card>
                                </section>
                            </div>

                            <Card className="gap-0 overflow-hidden py-0">
                                <details className="group">
                                    <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-ring ">
                                        <h2 className="text-base font-semibold min-w-0">
                                            Rincian per tim, area, dan paket
                                        </h2>
                                        <ChevronDown
                                            className="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180"
                                            aria-hidden
                                        />
                                    </summary>

                                    <CardContent className="grid gap-4 p-4 sm:grid-cols-2">
                                        <section className="min-w-0">
                                            <h3 className="mb-2 text-sm font-medium">
                                                Tim
                                            </h3>
                                            <MiniList
                                                rows={sir.teams.map((row) => ({
                                                    label: row.name,
                                                    value: `${number(row.open)} open`,
                                                    detail: `${number(row.total)} SIR · ${number(row.closed)} selesai`,
                                                }))}
                                                hrefFor={(index) =>
                                                    findingsUrl({
                                                        group_id:
                                                            sir.teams[index]
                                                                ?.id ?? "",
                                                        status: "open",
                                                    })
                                                }
                                                empty="Belum ada tim."
                                            />
                                        </section>

                                        <section className="min-w-0">
                                            <h3 className="mb-2 text-sm font-medium">
                                                Area kerja
                                            </h3>
                                            <MiniList
                                                rows={sir.areas.map((row) => ({
                                                    label: row.name,
                                                    value: `${number(row.total)} SIR`,
                                                }))}
                                                hrefFor={(index) =>
                                                    findingsUrl({
                                                        search:
                                                            sir.areas[index]
                                                                ?.name ?? "",
                                                    })
                                                }
                                                empty="Belum ada area kerja."
                                            />
                                        </section>

                                        <section className="min-w-0 sm:col-span-2">
                                            <h3 className="mb-2 text-sm font-medium">
                                                Paket kerja
                                            </h3>
                                            <MiniList
                                                rows={sir.packages.map(
                                                    (row) => ({
                                                        label: row.name,
                                                        value: `${number(row.total)} SIR`,
                                                    }),
                                                )}
                                                hrefFor={(index) =>
                                                    findingsUrl({
                                                        search:
                                                            sir.packages[index]
                                                                ?.name ?? "",
                                                    })
                                                }
                                                empty="Belum ada paket kerja."
                                            />
                                        </section>
                                    </CardContent>
                                </details>
                            </Card>
                        </div>
                    </TabsContent>

                    <TabsContent value="memo">
                        <div className="space-y-5 pt-4">
                            {/* Status memo */}
                            <Card>
                                <CardHeader>
                                    <div className="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                                        <h2 className="text-base font-semibold tracking-tight">
                                            Apa status memo?
                                        </h2>
                                        <p className="text-sm text-foreground/80 sm:text-right">
                                            Beberapa status dapat dihitung lebih
                                            dari sekali.
                                        </p>
                                    </div>
                                </CardHeader>
                                <CardContent>
                                    <MiniList
                                        rows={memo.status.map((row) => ({
                                            label:
                                                STATUS_LABELS[row.key] ??
                                                row.key,
                                            value: `${number(row.count)} memo`,
                                        }))}
                                        empty="Belum ada memo."
                                    />
                                </CardContent>
                            </Card>

                            {/* Antrean persetujuan — hanya project_head */}
                            {meta.role === "project_head" && (
                                <Card>
                                    <CardHeader>
                                        <div className="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                                            <h2 className="text-base font-semibold tracking-tight">
                                                Antrean persetujuan
                                            </h2>
                                            <p className="text-sm text-foreground/80 sm:text-right">
                                                Rata-rata waktu tunggu.
                                            </p>
                                        </div>
                                    </CardHeader>
                                    <CardContent className="space-y-4">
                                        {/* Summary */}
                                        <div className="flex items-center gap-4 rounded-xl border p-4">
                                            <div className="rounded-xl bg-info/10 p-3 text-info">
                                                <ShieldCheck
                                                    className="size-5"
                                                    aria-hidden
                                                />
                                            </div>
                                            <div>
                                                <p className="font-heading text-2xl font-semibold tabular-nums">
                                                    {number(
                                                        memo.approval_queue
                                                            .pending,
                                                    )}
                                                </p>
                                                <p className="text-sm text-foreground/80">
                                                    Rata-rata{" "}
                                                    {duration(
                                                        memo.approval_queue
                                                            .average_minutes,
                                                    )}
                                                </p>
                                            </div>
                                            <Link
                                                href={route("approvals.index")}
                                                className="ml-auto"
                                            >
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    nativeButton={false}
                                                    render={<span />}
                                                >
                                                    Lihat
                                                </Button>
                                            </Link>
                                        </div>
                                        {/* Daftar antrean */}
                                        <MiniList
                                            rows={memo.approval_queue.items.map(
                                                (row) => ({
                                                    label: row.document_type,
                                                    value: relativeTime(
                                                        row.submitted_at,
                                                    ),
                                                    detail:
                                                        row.submitted_by ?? "—",
                                                }),
                                            )}
                                            hrefFor={(index) =>
                                                route("approvals.show", {
                                                    approval:
                                                        memo.approval_queue
                                                            .items[index]?.id ??
                                                        0,
                                                })
                                            }
                                            empty="Antrean kosong."
                                        />
                                    </CardContent>
                                </Card>
                            )}

                            {/* Memo saya + Aspek — dua kolom di desktop */}
                            <div className="grid gap-5 lg:grid-cols-2">
                                <Card>
                                    <CardHeader>
                                        <h2 className="text-base font-semibold tracking-tight">
                                            Memo saya
                                        </h2>
                                    </CardHeader>
                                    <CardContent>
                                        <MiniList
                                            rows={memo.mine.map((row) => ({
                                                label: row.label,
                                                value: `${row.count} memo`,
                                            }))}
                                            hrefFor={(index) =>
                                                memosUrl({
                                                    scope:
                                                        memo.mine[index]
                                                            ?.status === "draft"
                                                            ? "draft"
                                                            : "published",
                                                    status: memo.mine[index]
                                                        ?.status,
                                                })
                                            }
                                            empty="Belum ada memo."
                                        />
                                    </CardContent>
                                </Card>

                                <Card>
                                    <CardHeader>
                                        <h2 className="text-base font-semibold tracking-tight">
                                            Aspek memo
                                        </h2>
                                    </CardHeader>
                                    <CardContent>
                                        <MiniList
                                            rows={memo.aspects.map((row) => ({
                                                label: row.name,
                                                value: `${row.count} memo`,
                                            }))}
                                            hrefFor={(index) =>
                                                memosUrl({
                                                    aspect:
                                                        memo.aspects[index]
                                                            ?.id ?? "",
                                                })
                                            }
                                            empty="Belum ada aspek."
                                        />
                                    </CardContent>
                                </Card>
                            </div>

                            {/* Memo per kontraktor */}
                            {memo.contractors.length > 0 && (
                                <Card>
                                    <CardHeader>
                                        <h2 className="text-base font-semibold tracking-tight">
                                            Memo per kontraktor
                                        </h2>
                                    </CardHeader>
                                    <CardContent>
                                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                            {memo.contractors.map((row) => (
                                                <div
                                                    key={row.name}
                                                    className="rounded-xl border p-3"
                                                >
                                                    <p className="break-words text-xs font-medium">
                                                        {row.name}
                                                    </p>
                                                    <p className="mt-1 font-heading text-xl font-semibold tabular-nums">
                                                        {row.count}
                                                    </p>
                                                </div>
                                            ))}
                                        </div>
                                    </CardContent>
                                </Card>
                            )}
                        </div>
                    </TabsContent>

                    <TabsContent value="project">
                        <div className="grid gap-5 pt-4 lg:grid-cols-2">
                            <section>
                                <SectionTitle title="Personel per peran" />
                                <MiniList
                                    rows={projectAnalysis.personnel_by_role.map(
                                        (row) => ({
                                            label: row.label,
                                            value: `${row.count} orang`,
                                        }),
                                    )}
                                    empty="Belum ada personel."
                                />
                            </section>

                            <section>
                                <SectionTitle title="Kesiapan proyek" />
                                <div className="space-y-3 rounded-xl border p-3">
                                    <div className="flex items-center justify-between text-xs">
                                        <span className="flex items-center gap-2">
                                            <CalendarDays
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                            Belum pernah login
                                        </span>
                                        <span className="font-mono tabular-nums">
                                            {projectAnalysis.never_logged_in}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between text-xs">
                                        <span className="flex items-center gap-2">
                                            <ShieldCheck
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                            Approver memo
                                        </span>
                                        <Badge
                                            variant={
                                                projectAnalysis.approval_ready
                                                    ? "secondary"
                                                    : "outline"
                                            }
                                        >
                                            {projectAnalysis.approval_ready
                                                ? "Siap"
                                                : "Belum siap"}
                                        </Badge>
                                    </div>
                                </div>
                                <div className="mt-3">
                                    <MiniList
                                        rows={projectAnalysis.setup.map(
                                            (row) => ({
                                                label: row.label,
                                                value: row.passed
                                                    ? "Selesai"
                                                    : "Perlu tindakan",
                                                detail: row.detail,
                                            }),
                                        )}
                                        empty="Checklist tidak tersedia."
                                    />
                                </div>
                            </section>

                            <section className="lg:col-span-2">
                                <SectionTitle title="Tim inspeksi" />
                                <MiniList
                                    rows={projectAnalysis.teams.map((row) => ({
                                        label: row.name,
                                        value: `${row.members} anggota`,
                                        detail: `${row.creators} pembuat dokumen aktif`,
                                    }))}
                                    hrefFor={
                                        project
                                            ? () =>
                                                  route("setup.show", {
                                                      project: project.id,
                                                      step: 2,
                                                  })
                                            : undefined
                                    }
                                    empty="Belum ada tim."
                                />
                            </section>
                        </div>
                    </TabsContent>
                </Tabs>
            </div>
        </AppLayout>
    );
}
