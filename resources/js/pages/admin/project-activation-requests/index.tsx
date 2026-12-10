import { Head, Link, router, usePage } from "@inertiajs/react";
import { FileClock, Search } from "lucide-react";
import { useState } from "react";

import AppLayout from "@/app/layouts/app-layout";
import { StatusBadge } from "@/components/shared/status-badge";
import { Button } from "@/components/ui/button";
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import { Input } from "@/components/ui/input";
import {
    Item,
    ItemActions,
    ItemContent,
    ItemDescription,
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
import { Switch } from "@/components/ui/switch";

type ActivationRequestRow = {
    id: number;
    project_code: string;
    requester_nrp: string;
    requester_name: string;
    status: string;
    status_label: string;
    created_at: string | null;
    processed_at: string | null;
    processed_by: string | null;
};

type Props = {
    requests: {
        data: ActivationRequestRow[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: { search: string; status: string };
};

const STATUS_OPTIONS = [
    { value: "all", label: "Semua status" },
    { value: "pending", label: "Belum diproses" },
    { value: "processed", label: "Sudah diproses" },
];

export default function AdminProjectActivationRequestsIndex() {
    const { requests, filters } = usePage<Props>().props;
    const [processingId, setProcessingId] = useState<number | null>(null);
    const hasFilters = filters.search !== "" || filters.status !== "all";

    function updateStatus(item: ActivationRequestRow, processed: boolean) {
        setProcessingId(item.id);
        router.post(
            route(
                processed
                    ? "admin.project-activation-requests.processed"
                    : "admin.project-activation-requests.pending",
                item.id,
            ),
            {},
            {
                preserveScroll: true,
                onFinish: () => setProcessingId(null),
            },
        );
    }

    return (
        <AppLayout
            title="Pengajuan Aktivasi Proyek"
            description="Tindak lanjuti pengajuan aktivasi proyek dari pengaju."
        >
            <Head title="Pengajuan aktivasi proyek" />

            <div className="mx-auto w-full max-w-3xl space-y-4">
                <div className="flex flex-col gap-2 sm:flex-row">
                    <form
                        role="search"
                        className="relative flex-1"
                        onSubmit={(e) => {
                            e.preventDefault();
                            const form = new FormData(e.currentTarget);
                            router.get(
                                route(
                                    "admin.project-activation-requests.index",
                                ),
                                {
                                    search: String(form.get("search") ?? ""),
                                    status:
                                        filters.status === "all"
                                            ? ""
                                            : filters.status,
                                },
                                {
                                    preserveState: true,
                                    preserveScroll: true,
                                    replace: true,
                                },
                            );
                        }}
                    >
                        <Input
                            name="search"
                            type="search"
                            defaultValue={filters.search}
                            placeholder="Cari kode PKP, NRP, atau nama pengaju"
                            aria-label="Cari kode PKP, NRP, atau nama pengaju"
                            className="h-12 rounded-full border-transparent bg-card pr-12 pl-5"
                        />
                        <Button
                            type="submit"
                            variant="ghost"
                            size="icon"
                            aria-label="Cari"
                            className="absolute top-1 right-1 size-10 rounded-full text-muted-foreground active:translate-y-0"
                        >
                            <Search className="size-5" aria-hidden />
                        </Button>
                    </form>
                    <Select
                        items={STATUS_OPTIONS}
                        value={filters.status}
                        onValueChange={(value) => {
                            if (value === null) {
                                return;
                            }

                            router.get(
                                route(
                                    "admin.project-activation-requests.index",
                                ),
                                {
                                    search: filters.search,
                                    status: value === "all" ? "" : value,
                                },
                                {
                                    preserveState: true,
                                    preserveScroll: true,
                                    replace: true,
                                },
                            );
                        }}
                    >
                        <SelectTrigger
                            aria-label="Filter status"
                            className="h-12 w-full rounded-full border-transparent bg-card sm:w-52"
                        >
                            <SelectValue placeholder="Semua status" />
                        </SelectTrigger>
                        <SelectContent>
                            {STATUS_OPTIONS.map((option) => (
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

                {requests.data.length === 0 ? (
                    <Empty className="border border-dashed py-10">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <FileClock aria-hidden />
                            </EmptyMedia>
                            <EmptyTitle className="text-sm font-semibold">
                                {hasFilters
                                    ? "Tidak ada pengajuan yang cocok"
                                    : "Belum ada pengajuan aktivasi"}
                            </EmptyTitle>
                            <EmptyDescription className="text-xs">
                                {hasFilters
                                    ? "Coba ubah kata kunci atau filter status."
                                    : "Pengajuan baru dari halaman request aktivasi proyek akan muncul di sini."}
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <ul className="overflow-hidden rounded-2xl bg-card">
                        {requests.data.map((item) => {
                            const processed = item.status === "processed";

                            return (
                                <li
                                    key={item.id}
                                    className="border-b last:border-b-0"
                                >
                                    <Item className="flex-nowrap items-start gap-3 rounded-none border-0 px-4 py-4">
                                        <ItemMedia>
                                            <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                                <FileClock
                                                    className="size-5"
                                                    aria-hidden
                                                />
                                            </div>
                                        </ItemMedia>
                                        <ItemContent className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <ItemTitle
                                                    aria-label={`Kode proyek ${item.project_code}`}
                                                    className="rounded-lg bg-primary/10 px-2.5 py-1 text-primary ring-1 ring-primary/25"
                                                >
                                                    <span className="text-[10px] font-semibold uppercase tracking-widest">
                                                        PKP
                                                    </span>
                                                    <span className="font-mono text-base font-bold leading-none tracking-wider">
                                                        {item.project_code}
                                                    </span>
                                                </ItemTitle>
                                                <StatusBadge
                                                    label={item.status_label}
                                                    tone={
                                                        processed
                                                            ? "success"
                                                            : "warning"
                                                    }
                                                    className="shrink-0"
                                                />
                                            </div>
                                            <ItemDescription className="mt-1 text-xs">
                                                {item.requester_name} ·{" "}
                                                {item.requester_nrp}
                                            </ItemDescription>
                                            <ItemDescription className="text-xs">
                                                {item.created_at
                                                    ? `Diajukan ${item.created_at}`
                                                    : "-"}
                                                {processed &&
                                                    ` · Diproses ${item.processed_at ?? "-"}${item.processed_by ? ` oleh ${item.processed_by}` : ""}`}
                                            </ItemDescription>
                                        </ItemContent>
                                        <ItemActions className="shrink-0">
                                            <Switch
                                                checked={processed}
                                                disabled={
                                                    processingId === item.id
                                                }
                                                aria-label={
                                                    processed
                                                        ? "Tandai belum diproses"
                                                        : "Tandai sudah diproses"
                                                }
                                                title={
                                                    processed
                                                        ? "Tandai belum diproses"
                                                        : "Tandai sudah diproses"
                                                }
                                                onCheckedChange={(checked) =>
                                                    updateStatus(item, checked)
                                                }
                                            />
                                        </ItemActions>
                                    </Item>
                                </li>
                            );
                        })}
                    </ul>
                )}

                {requests.links.length > 3 && (
                    <nav
                        aria-label="Halaman"
                        className="flex flex-wrap justify-center gap-2"
                    >
                        {requests.links.map((link, index) => (
                            <Button
                                key={`${link.label}-${index}`}
                                nativeButton={false}
                                render={
                                    link.url === null ? (
                                        <span />
                                    ) : (
                                        <Link href={link.url} />
                                    )
                                }
                                variant={link.active ? "default" : "ghost"}
                                size="sm"
                                disabled={link.url === null}
                                className="min-w-9 rounded-full"
                            >
                                {link.label
                                    .replace("&laquo;", "«")
                                    .replace("&raquo;", "»")}
                            </Button>
                        ))}
                    </nav>
                )}
            </div>
        </AppLayout>
    );
}
