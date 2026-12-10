import { Head, router, useForm, usePage } from "@inertiajs/react";
import { Archive, UserRound } from "lucide-react";

import AppLayout from "@/app/layouts/app-layout";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import { FieldDescription } from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import {
    Item,
    ItemContent,
    ItemDescription,
    ItemGroup,
    ItemTitle,
} from "@/components/ui/item";
import { Label } from "@/components/ui/label";
import { JOB_TITLE_OPTIONS, LEVEL_LABELS } from "@/config/job-titles";

type ProjectMember = {
    id: number;
    nrp: string;
    name: string;
    email: string | null;
    job_title_level: number | null;
    role: string | null;
    role_label: string;
    position_title: string | null;
};

type ProjectDetail = {
    id: number;
    code: string;
    name: string;
    status: string;
    number_format: string;
    memo_number_format: string;
    settings: { report_title?: string | null; logo?: string | null } | null;
    created_by: string | null;
    members: ProjectMember[];
};

type Props = { project: ProjectDetail };

export default function AdminProjectShow() {
    const { project } = usePage<Props>().props;
    const form = useForm({
        nrp: "",
        name: "",
        email: "",
        position_title: "",
        job_title_level: "",
    });

    const selectedJobTitle = JOB_TITLE_OPTIONS.find(
        (option) => option.label === form.data.position_title,
    );

    return (
        <AppLayout
            title={project.name}
            description={`Kode proyek: ${project.code}`}
            backHref={route("admin.projects.index")}
        >
            <Head title={project.name} />

            <div className="flex flex-wrap items-center gap-2">
                <Badge
                    variant={
                        project.status === "active" ? "success" : "destructive"
                    }
                >
                    {project.status}
                </Badge>
                <span className="text-sm text-muted-foreground">
                    Dibuat oleh {project.created_by ?? "-"}
                </span>
            </div>

            <Card className="mt-4 border-0 ring-0">
                <CardHeader>
                    <CardTitle>Personel proyek</CardTitle>
                </CardHeader>
                <CardContent>
                    {project.members.length === 0 ? (
                        <Empty>
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <UserRound aria-hidden />
                                </EmptyMedia>
                                <EmptyTitle>Belum ada personel</EmptyTitle>
                                <EmptyDescription>
                                    Anggota proyek akan tampil di sini setelah
                                    ditambahkan.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <ItemGroup>
                            {project.members.map((member) => (
                                <Item key={member.id} variant="outline">
                                    <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                        <UserRound
                                            className="size-4"
                                            aria-hidden
                                        />
                                    </div>
                                    <ItemContent>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <ItemTitle className="font-mono text-xs font-semibold text-muted-foreground">
                                                {member.nrp}
                                            </ItemTitle>
                                            <Badge variant="outline">
                                                {member.role_label}
                                            </Badge>
                                        </div>
                                        <ItemTitle className="text-sm">
                                            {member.name}
                                        </ItemTitle>
                                        <ItemDescription>
                                            {member.position_title ??
                                                "Jabatan belum diisi"}
                                            {" · Level "}
                                            {member.job_title_level ?? "-"}
                                            {member.email === null
                                                ? ""
                                                : ` · ${member.email}`}
                                        </ItemDescription>
                                    </ItemContent>
                                </Item>
                            ))}
                        </ItemGroup>
                    )}
                </CardContent>
            </Card>

            {project.status === "setup" && (
                <Card className="mt-4 border-0 ring-0">
                    <CardHeader>
                        <CardTitle>Tunjuk Admin Proyek</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.transform((data) => ({
                                    ...data,
                                    job_title_level:
                                        data.job_title_level === ""
                                            ? null
                                            : Number(data.job_title_level),
                                }));
                                form.post(
                                    route(
                                        "admin.projects.assign-admin",
                                        project.id,
                                    ),
                                );
                            }}
                            className="grid gap-4 sm:grid-cols-2"
                        >
                            <div className="space-y-2">
                                <Label htmlFor="admin-nrp">
                                    NRP Admin Proyek
                                </Label>
                                <Input
                                    id="admin-nrp"
                                    value={form.data.nrp}
                                    onChange={(e) =>
                                        form.setData("nrp", e.target.value)
                                    }
                                    className="h-11"
                                />
                                <FieldDescription>
                                    NRP baru dibuatkan akun dengan password
                                    sementara. NRP yang sudah terdaftar tetap
                                    memakai password saat ini.
                                </FieldDescription>
                                {form.errors.nrp && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.nrp}
                                    </p>
                                )}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="admin-name">Nama</Label>
                                <Input
                                    id="admin-name"
                                    value={form.data.name}
                                    onChange={(e) =>
                                        form.setData("name", e.target.value)
                                    }
                                    className="h-11"
                                />
                                {form.errors.name && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.name}
                                    </p>
                                )}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="admin-email">
                                    Email (opsional)
                                </Label>
                                <Input
                                    id="admin-email"
                                    type="email"
                                    value={form.data.email}
                                    onChange={(e) =>
                                        form.setData("email", e.target.value)
                                    }
                                    className="h-11"
                                />
                            </div>
                            <div className="space-y-2 sm:col-span-2">
                                <Label htmlFor="admin-position">Jabatan</Label>
                                <Select
                                    items={JOB_TITLE_OPTIONS.map((option) => ({
                                        value: option.label,
                                        label: option.label,
                                    }))}
                                    value={form.data.position_title}
                                    onValueChange={(value) => {
                                        const option = JOB_TITLE_OPTIONS.find(
                                            (item) => item.label === value,
                                        );
                                        form.setData(
                                            "position_title",
                                            option?.label ?? "",
                                        );
                                        form.setData(
                                            "job_title_level",
                                            option === undefined
                                                ? ""
                                                : String(option.level),
                                        );
                                    }}
                                >
                                    <SelectTrigger
                                        id="admin-position"
                                        className="h-11 w-full"
                                    >
                                        <SelectValue placeholder="Pilih jabatan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            <SelectLabel>
                                                Level 3 — pimpinan proyek
                                            </SelectLabel>
                                            {JOB_TITLE_OPTIONS.filter(
                                                (option) => option.level === 3,
                                            ).map((option) => (
                                                <SelectItem
                                                    key={option.label}
                                                    value={option.label}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectGroup>
                                        <SelectGroup>
                                            <SelectLabel>
                                                Level 4 — karyawan biasa
                                            </SelectLabel>
                                            {JOB_TITLE_OPTIONS.filter(
                                                (option) => option.level === 4,
                                            ).map((option) => (
                                                <SelectItem
                                                    key={option.label}
                                                    value={option.label}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                                <FieldDescription>
                                    {selectedJobTitle === undefined
                                        ? "Level jabatan akan terisi otomatis. Jabatan level 1–2 tidak tersedia."
                                        : `Level ${selectedJobTitle.level}: ${LEVEL_LABELS[selectedJobTitle.level]}.`}
                                </FieldDescription>
                                {form.errors.job_title_level && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.job_title_level}
                                    </p>
                                )}
                            </div>
                            <Button
                                type="submit"
                                className="h-11 sm:w-auto"
                                disabled={form.processing}
                            >
                                Simpan Admin Proyek
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <Card className="mt-4 border-0 ring-0">
                <CardHeader>
                    <CardTitle>Format dokumen</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4 text-sm">
                    <div className="space-y-1">
                        <p className="font-medium">Nomor SIR</p>
                        <p className="font-mono text-xs text-muted-foreground">
                            {project.number_format}
                        </p>
                    </div>
                    <div className="space-y-1">
                        <p className="font-medium">Nomor memo</p>
                        <p className="font-mono text-xs text-muted-foreground">
                            {project.memo_number_format}
                        </p>
                    </div>
                    <div className="rounded-md bg-muted p-3 text-xs text-muted-foreground">
                        <p className="font-medium text-foreground">
                            Arti penanda format:
                        </p>
                        <ul className="mt-1.5 space-y-1">
                            <li>
                                <code className="rounded bg-background px-1 py-0.5 font-mono text-[11px] text-foreground">
                                    {"{seq}"}
                                </code>{" "}
                                — nomor urut dokumen
                            </li>
                            <li>
                                <code className="rounded bg-background px-1 py-0.5 font-mono text-[11px] text-foreground">
                                    {"{code}"}
                                </code>{" "}
                                — kode proyek
                            </li>
                            <li>
                                <code className="rounded bg-background px-1 py-0.5 font-mono text-[11px] text-foreground">
                                    {"{month_roman}"}
                                </code>{" "}
                                — bulan dalam angka Romawi
                            </li>
                            <li>
                                <code className="rounded bg-background px-1 py-0.5 font-mono text-[11px] text-foreground">
                                    {"{year}"}
                                </code>{" "}
                                — tahun dokumen
                            </li>
                        </ul>
                    </div>
                    <p className="text-muted-foreground">
                        Kop laporan: {project.settings?.report_title ?? "-"}
                    </p>
                </CardContent>
            </Card>

            <div aria-hidden className="h-24 sm:h-20" />

            <div
                role="region"
                aria-label="Aksi proyek"
                className="fixed inset-x-0 bottom-0 z-30 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:left-64"
            >
                <div className="mx-auto flex w-full max-w-5xl flex-row items-center gap-2 px-4 py-3 sm:justify-end lg:px-8">
                    <p className="hidden text-xs text-muted-foreground sm:mr-auto sm:block">
                        {project.status === "active"
                            ? "Proyek aktif"
                            : project.status === "setup"
                              ? "Proyek belum aktif"
                              : "Proyek diarsipkan"}
                    </p>
                    {project.status === "active" ? (
                        <Button
                            type="button"
                            variant="warning"
                            size="lg"
                            className="flex-1 sm:flex-none"
                            onClick={() =>
                                router.post(
                                    route("admin.projects.archive", project.id),
                                )
                            }
                        >
                            <Archive />
                            Arsipkan
                        </Button>
                    ) : (
                        <Button
                            type="button"
                            size="lg"
                            className="flex-1 sm:flex-none"
                            onClick={() =>
                                router.post(
                                    route("admin.projects.restore", project.id),
                                )
                            }
                        >
                            Aktifkan kembali
                        </Button>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
