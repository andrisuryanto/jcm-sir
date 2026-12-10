import { zodResolver } from "@hookform/resolvers/zod";
import { Head, Link, router, usePage } from "@inertiajs/react";
import {
    ChevronRight,
    FolderKanban,
    Loader2,
    Plus,
    Search,
} from "lucide-react";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { z } from "zod";

import AppLayout from "@/app/layouts/app-layout";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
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
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from "@/components/ui/sheet";
import { cn } from "@/lib/utils";

const projectSchema = z.object({
    code: z
        .string({ error: "Kode proyek wajib diisi." })
        .trim()
        .min(1, "Kode proyek wajib diisi.")
        .max(30, "Kode proyek maksimal 30 karakter.")
        .regex(/^[A-Za-z0-9_-]+$/, "Gunakan huruf, angka, tanda - atau _."),
    name: z
        .string({ error: "Nama proyek wajib diisi." })
        .trim()
        .min(1, "Nama proyek wajib diisi.")
        .max(150, "Nama proyek maksimal 150 karakter."),
    number_format: z
        .string({ error: "Format nomor SIR wajib diisi." })
        .trim()
        .min(1, "Format nomor SIR wajib diisi.")
        .max(100, "Format nomor SIR maksimal 100 karakter."),
    memo_number_format: z
        .string({ error: "Format nomor memo wajib diisi." })
        .trim()
        .min(1, "Format nomor memo wajib diisi.")
        .max(100, "Format nomor memo maksimal 100 karakter."),
    report_title: z
        .string()
        .trim()
        .max(150, "Judul laporan maksimal 150 karakter."),
});

type ProjectForm = z.infer<typeof projectSchema>;

const DEFAULT_VALUES: ProjectForm = {
    code: "",
    name: "",
    number_format: "{seq}/{code}/JC/{month_roman}/{year}",
    memo_number_format: "{seq}/{code}/JC/MEMO/{month_roman}/{year}",
    report_title: "",
};

type ProjectRow = {
    id: number;
    code: string;
    name: string;
    status: string;
    members: number;
    admins: number;
    created_at: string | null;
};

type Paginator<T> = {
    data: T[];
    total: number;
    current_page: number;
    last_page: number;
};

type Props = {
    projects: Paginator<ProjectRow>;
    filters: { search: string };
};

const STATUS_BADGES = {
    setup: {
        label: "Setup",
        className:
            "border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-400",
    },
    active: {
        label: "Aktif",
        className:
            "border-green-300 bg-green-50 text-green-700 dark:border-green-700 dark:bg-green-950/50 dark:text-green-400",
    },
    archived: {
        label: "Arsip",
        className: "text-muted-foreground",
    },
} as const;

function StatusBadge({ status }: { status: string }) {
    const badge = STATUS_BADGES[status as keyof typeof STATUS_BADGES] ?? {
        label: status,
        className: "text-muted-foreground",
    };

    return (
        <Badge
            variant="outline"
            className={cn(
                "text-[11px] font-semibold uppercase tracking-wide",
                badge.className,
            )}
        >
            {badge.label}
        </Badge>
    );
}

function ProjectCard({ project }: { project: ProjectRow }) {
    return (
        <Item render={<Link href={route("admin.projects.show", project.id)} />}>
            <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                <FolderKanban className="size-4" aria-hidden />
            </div>
            <ItemContent>
                <div className="flex flex-wrap items-center gap-2">
                    <ItemTitle className="font-mono text-xs font-semibold text-muted-foreground">
                        {project.code}
                    </ItemTitle>
                    <StatusBadge status={project.status} />
                </div>
                <ItemTitle className="text-sm">{project.name}</ItemTitle>
                <ItemDescription>
                    {project.members} personel · {project.admins} admin ·{" "}
                    {project.created_at ?? "—"}
                </ItemDescription>
            </ItemContent>
            <ItemActions>
                <ChevronRight
                    className="size-4 text-muted-foreground"
                    aria-hidden
                />
            </ItemActions>
        </Item>
    );
}

function EmptyState({ hasFilters }: { hasFilters: boolean }) {
    return (
        <Empty>
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <FolderKanban aria-hidden />
                </EmptyMedia>
                <EmptyTitle>
                    {hasFilters ? "Tidak ada hasil" : "Belum ada proyek"}
                </EmptyTitle>
                <EmptyDescription>
                    {hasFilters
                        ? "Coba ubah kata kunci pencarian."
                        : "Tambahkan proyek pertama untuk memulai."}
                </EmptyDescription>
            </EmptyHeader>
            {!hasFilters && (
                <EmptyContent>
                    <SheetTrigger render={<Button className="h-11 gap-2" />}>
                        <Plus className="size-4" aria-hidden />
                        Tambah proyek
                    </SheetTrigger>
                </EmptyContent>
            )}
        </Empty>
    );
}

function ProjectsPagination({
    data,
    filters,
}: {
    data: Paginator<unknown>;
    filters: { search: string };
}) {
    if (data.last_page <= 1) return null;

    const { current_page, last_page } = data;

    function pageUrl(page: number) {
        const params = new URLSearchParams();
        if (filters.search) params.set("search", filters.search);
        params.set("page", String(page));
        return `${route("admin.projects.index")}?${params.toString()}`;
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
                {buildRange().map((item, index) =>
                    item === "..." ? (
                        <PaginationItem key={`ellipsis-${index}`}>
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

export default function AdminProjectsIndex() {
    const { projects, filters } = usePage<Props>().props;
    const [sheetOpen, setSheetOpen] = useState(false);
    const [search, setSearch] = useState(filters.search ?? "");

    const form = useForm<ProjectForm>({
        resolver: zodResolver(projectSchema),
        defaultValues: DEFAULT_VALUES,
        mode: "onBlur",
    });
    const { errors, isSubmitting } = form.formState;

    function handleSearch(event: React.FormEvent) {
        event.preventDefault();
        router.get(
            route("admin.projects.index"),
            { search },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    const submit = form.handleSubmit((values) => {
        router.post(
            route("admin.projects.store"),
            {
                code: values.code.toUpperCase(),
                name: values.name,
                number_format: values.number_format,
                memo_number_format: values.memo_number_format,
                settings: { report_title: values.report_title || null },
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    form.reset(DEFAULT_VALUES);
                    setSheetOpen(false);
                },
                onError: (serverErrors: Record<string, string>) => {
                    Object.entries(serverErrors).forEach(([key, message]) => {
                        const field =
                            key === "settings.report_title"
                                ? "report_title"
                                : key;
                        form.setError(field as keyof ProjectForm, {
                            message: String(message),
                        });
                    });
                },
            },
        );
    });

    const hasFilters = filters.search !== "";

    return (
        <AppLayout
            title="Proyek"
            description="Buat proyek baru dan pantau status aktivasinya."
        >
            <Head title="Kelola proyek" />

            <Sheet open={sheetOpen} onOpenChange={setSheetOpen}>
                <div className="flex flex-col gap-4">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-sm text-muted-foreground">
                            {projects.total} proyek terdaftar
                        </p>
                        <SheetTrigger
                            render={
                                <Button className="h-11 w-full gap-2 sm:w-auto" />
                            }
                        >
                            <Plus className="size-4" aria-hidden />
                            Tambah proyek
                        </SheetTrigger>
                    </div>

                    <form onSubmit={handleSearch} className="flex gap-2">
                        <div className="relative flex-1">
                            <Search
                                className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden
                            />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Cari nama atau kode proyek…"
                                className="h-10 pl-9"
                            />
                        </div>
                        <Button
                            type="submit"
                            variant="secondary"
                            className="h-10"
                        >
                            Cari
                        </Button>
                    </form>

                    {projects.data.length === 0 ? (
                        <EmptyState hasFilters={hasFilters} />
                    ) : (
                        <ItemGroup>
                            {projects.data.map((project) => (
                                <ProjectCard
                                    key={project.id}
                                    project={project}
                                />
                            ))}
                        </ItemGroup>
                    )}

                    <ProjectsPagination data={projects} filters={filters} />
                </div>

                <SheetContent side="right" className="w-full p-0 sm:max-w-md">
                    <SheetHeader className="border-b pr-12">
                        <SheetTitle>Proyek baru</SheetTitle>
                        <SheetDescription>
                            Buat proyek lalu tentukan Admin Proyek di halaman
                            detail.
                        </SheetDescription>
                    </SheetHeader>

                    <form
                        id="project-create-form"
                        onSubmit={submit}
                        noValidate
                        className="flex min-h-0 flex-1 flex-col"
                    >
                        <FieldGroup className="grid grid-cols-1 gap-4 overflow-y-auto p-6 sm:grid-cols-2">
                            <Field
                                className="sm:col-span-2"
                                data-invalid={!!errors.code}
                            >
                                <FieldLabel htmlFor="project-code">
                                    Kode proyek{" "}
                                    <span
                                        className="text-destructive"
                                        aria-hidden
                                    >
                                        *
                                    </span>
                                </FieldLabel>
                                <Input
                                    id="project-code"
                                    placeholder="mis. AZUR"
                                    className="uppercase"
                                    aria-invalid={!!errors.code}
                                    {...form.register("code")}
                                />
                                <FieldError>{errors.code?.message}</FieldError>
                            </Field>

                            <Field
                                className="sm:col-span-2"
                                data-invalid={!!errors.name}
                            >
                                <FieldLabel htmlFor="project-name">
                                    Nama proyek{" "}
                                    <span
                                        className="text-destructive"
                                        aria-hidden
                                    >
                                        *
                                    </span>
                                </FieldLabel>
                                <Input
                                    id="project-name"
                                    placeholder="mis. Proyek Azur"
                                    aria-invalid={!!errors.name}
                                    {...form.register("name")}
                                />
                                <FieldError>{errors.name?.message}</FieldError>
                            </Field>

                            <Field
                                className="sm:col-span-2"
                                data-invalid={!!errors.number_format}
                            >
                                <FieldLabel htmlFor="number-format">
                                    Format nomor SIR{" "}
                                    <span
                                        className="text-destructive"
                                        aria-hidden
                                    >
                                        *
                                    </span>
                                </FieldLabel>
                                <Input
                                    id="number-format"
                                    aria-invalid={!!errors.number_format}
                                    {...form.register("number_format")}
                                />
                                <FieldDescription>
                                    Contoh:{" "}
                                    <code className="rounded bg-muted px-1 py-0.5 font-mono text-xs text-foreground">
                                        001/AZUR/JC/XI/2026
                                    </code>
                                    . {"{seq}"} diisi nomor urut otomatis,{" "}
                                    {"{code}"} diisi kode proyek,{" "}
                                    {"{month_roman}"} diisi bulan Romawi, dan{" "}
                                    {"{year}"} diisi tahun.
                                </FieldDescription>
                                <FieldError>
                                    {errors.number_format?.message}
                                </FieldError>
                            </Field>

                            <Field
                                className="sm:col-span-2"
                                data-invalid={!!errors.memo_number_format}
                            >
                                <FieldLabel htmlFor="memo-number-format">
                                    Format nomor memo{" "}
                                    <span
                                        className="text-destructive"
                                        aria-hidden
                                    >
                                        *
                                    </span>
                                </FieldLabel>
                                <Input
                                    id="memo-number-format"
                                    aria-invalid={!!errors.memo_number_format}
                                    {...form.register("memo_number_format")}
                                />
                                <FieldDescription>
                                    Contoh:{" "}
                                    <code className="rounded bg-muted px-1 py-0.5 font-mono text-xs text-foreground">
                                        001/AZUR/JC/MEMO/XI/2026
                                    </code>
                                    . Token sama seperti SIR; teks {"MEMO"}{" "}
                                    dibiarkan sebagai penanda agar nomor memo
                                    mudah dibedakan.
                                </FieldDescription>
                                <FieldError>
                                    {errors.memo_number_format?.message}
                                </FieldError>
                            </Field>

                            <Field
                                className="sm:col-span-2"
                                data-invalid={!!errors.report_title}
                            >
                                <FieldLabel htmlFor="report-title">
                                    Judul laporan{" "}
                                    <span className="text-xs font-normal text-muted-foreground">
                                        (opsional)
                                    </span>
                                </FieldLabel>
                                <Input
                                    id="report-title"
                                    aria-invalid={!!errors.report_title}
                                    {...form.register("report_title")}
                                />
                                <FieldError>
                                    {errors.report_title?.message}
                                </FieldError>
                            </Field>
                        </FieldGroup>

                        <SheetFooter className="border-t sm:flex-row sm:justify-end">
                            <SheetClose
                                render={
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="h-11 w-full sm:w-auto"
                                    />
                                }
                            >
                                Batal
                            </SheetClose>
                            <Button
                                type="submit"
                                form="project-create-form"
                                className="h-11 w-full gap-2 sm:w-auto"
                                disabled={isSubmitting}
                            >
                                {isSubmitting && (
                                    <Loader2
                                        className="size-4 animate-spin"
                                        aria-hidden
                                    />
                                )}
                                Buat proyek
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>
        </AppLayout>
    );
}
