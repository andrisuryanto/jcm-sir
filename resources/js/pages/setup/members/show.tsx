import { useState } from "react";

import { Head, Link, router, useForm, usePage } from "@inertiajs/react";
import { Pencil, Trash2 } from "lucide-react";

import AppLayout from "@/app/layouts/app-layout";
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { Separator } from "@/components/ui/separator";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import {
    LEADERSHIP_OPTIONS,
    LEVEL_LABELS,
    resolveProjectRole,
} from "@/config/job-titles";
import type { LeadershipRole } from "@/types";
import type { ProjectRole } from "@/types/navigation";

import { roleOptions } from "../steps/types";

// ── Types ─────────────────────────────────────────────────────────────────────

type ProjectSummary = { id: number; code: string; name: string };

type MemberDetail = {
    id: number;
    nrp: string;
    name: string;
    email: string | null;
    position_title: string | null;
    job_title_level: number | null;
    leadership_role: LeadershipRole | null;
    project_role: ProjectRole;
    last_login_at: string | null;
    is_active: boolean;
    must_change_password: boolean;
};

type Props = { project: ProjectSummary; member: MemberDetail };

type MemberFormData = {
    nrp: string;
    name: string;
    email: string;
    job_title_level: string;
    leadership_role: "" | LeadershipRole;
    role: ProjectRole;
};

// ── Helpers ───────────────────────────────────────────────────────────────────

function roleLabel(role: ProjectRole | string | null): string {
    if (!role) return "—";
    return roleOptions.find((o) => o.value === role)?.label ?? role;
}

function initialValues(member: MemberDetail): MemberFormData {
    return {
        nrp: member.nrp,
        name: member.name,
        email: member.email ?? "",
        job_title_level:
            member.job_title_level === null
                ? ""
                : String(member.job_title_level),
        leadership_role: member.leadership_role ?? "",
        role: member.project_role,
    };
}

// ── Info Row ──────────────────────────────────────────────────────────────────

function InfoRow({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="flex items-start justify-between gap-4 py-3">
            <span className="shrink-0 text-sm text-muted-foreground">
                {label}
            </span>
            <span className="text-right text-sm font-medium">{value}</span>
        </div>
    );
}

// ── Section Label ─────────────────────────────────────────────────────────────

function SectionTitle({ children }: { children: React.ReactNode }) {
    return (
        <p className="text-xs font-semibold uppercase tracking-widest text-muted-foreground">
            {children}
        </p>
    );
}

// ── Main Page ─────────────────────────────────────────────────────────────────

export default function PersonnelShow() {
    const { project, member } = usePage<Props>().props;
    const [editing, setEditing] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const form = useForm<MemberFormData>(initialValues(member));
    const selectedLevel =
        form.data.job_title_level === ""
            ? null
            : Number(form.data.job_title_level);
    const selectedLeadership =
        form.data.leadership_role === "" ? null : form.data.leadership_role;

    const settingsHref = route("projects.setup.edit", {
        project: project.id,
        tab: "personnel",
    });

    function openEdit() {
        form.setData(initialValues(member));
        form.clearErrors();
        setEditing(true);
    }
    function cancelEdit() {
        form.setData(initialValues(member));
        form.clearErrors();
        setEditing(false);
    }

    function save() {
        form.transform((p) => ({
            nrp: p.nrp,
            name: p.name,
            email: p.email === "" ? null : p.email,
            job_title_level:
                p.job_title_level === "" ? null : Number(p.job_title_level),
            leadership_role:
                p.leadership_role === "" ? null : p.leadership_role,
            role: p.role,
        }));
        form.put(
            route("setup.members.update", {
                project: project.id,
                user: member.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => setEditing(false),
            },
        );
    }

    function removeMember() {
        setDeleting(true);
        router.delete(
            route("setup.members.destroy", {
                project: project.id,
                user: member.id,
            }),
            {
                onSuccess: () => router.visit(settingsHref),
                onError: () => setDeleteOpen(false),
                onFinish: () => setDeleting(false),
            },
        );
    }

    return (
        <AppLayout title={member.name} backHref={settingsHref} hideBottomNav>
            <Head title={`Personel ${member.name}`} />

            <div className="flex flex-col gap-6">
                {/* ── Avatar header ── */}
                <div className="flex flex-col items-center gap-3 pt-2 text-center">
                    <Avatar className="size-16 ring-4 ring-background shadow-md">
                        <AvatarFallback className="bg-primary/10 text-lg font-bold text-primary">
                            {member.name.trim().charAt(0).toUpperCase()}
                        </AvatarFallback>
                    </Avatar>
                    <div>
                        <h2 className="text-lg font-bold">{member.name}</h2>
                        <p className="text-sm text-muted-foreground">
                            {member.position_title ?? "Jabatan proyek belum diisi"}
                        </p>
                    </div>
                    <div className="flex flex-wrap justify-center gap-2">
                        <Badge variant="outline">
                            {roleLabel(member.project_role)}
                        </Badge>
                        <Badge
                            variant={member.is_active ? "default" : "secondary"}
                        >
                            {member.is_active ? "Aktif" : "Nonaktif"}
                        </Badge>
                        {member.must_change_password && (
                            <Badge
                                variant="outline"
                                className="border-amber-300 bg-amber-50 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400"
                            >
                                Password sementara
                            </Badge>
                        )}
                    </div>
                </div>

                {editing ? (
                    /* ── Mode edit ── */
                    <form
                        id="member-form"
                        onSubmit={(e) => {
                            e.preventDefault();
                            save();
                        }}
                        noValidate
                    >
                        <FieldGroup className="flex flex-col gap-4">
                            <div className="flex flex-col gap-1">
                                <SectionTitle>Identitas</SectionTitle>
                                <div className="flex flex-col gap-4 rounded-2xl border bg-card p-4">
                                    <Field data-invalid={!!form.errors.nrp}>
                                        <FieldLabel htmlFor="m-nrp">
                                            NRP
                                        </FieldLabel>
                                        <Input
                                            id="m-nrp"
                                            value={form.data.nrp}
                                            onChange={(e) =>
                                                form.setData(
                                                    "nrp",
                                                    e.target.value,
                                                )
                                            }
                                            className="h-11"
                                            aria-invalid={!!form.errors.nrp}
                                        />
                                        <FieldError>
                                            {form.errors.nrp}
                                        </FieldError>
                                    </Field>
                                    <Field data-invalid={!!form.errors.name}>
                                        <FieldLabel htmlFor="m-name">
                                            Nama
                                        </FieldLabel>
                                        <Input
                                            id="m-name"
                                            value={form.data.name}
                                            onChange={(e) =>
                                                form.setData(
                                                    "name",
                                                    e.target.value,
                                                )
                                            }
                                            className="h-11"
                                            aria-invalid={!!form.errors.name}
                                        />
                                        <FieldError>
                                            {form.errors.name}
                                        </FieldError>
                                    </Field>
                                    <Field data-invalid={!!form.errors.email}>
                                        <FieldLabel htmlFor="m-email">
                                            Email
                                        </FieldLabel>
                                        <Input
                                            id="m-email"
                                            type="email"
                                            value={form.data.email}
                                            onChange={(e) =>
                                                form.setData(
                                                    "email",
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="Opsional"
                                            className="h-11"
                                            aria-invalid={!!form.errors.email}
                                        />
                                        <FieldError>
                                            {form.errors.email}
                                        </FieldError>
                                    </Field>
                                </div>
                            </div>

                            <div className="flex flex-col gap-1">
                                <SectionTitle>Peran & Level</SectionTitle>
                                <div className="flex flex-col gap-4 rounded-2xl border bg-card p-4">
                                    <Field
                                        data-invalid={
                                            !!form.errors.job_title_level
                                        }
                                    >
                                        <FieldLabel>Level jabatan</FieldLabel>
                                        <Select
                                            items={[
                                                {
                                                    value: "none",
                                                    label: "Tanpa level",
                                                },
                                                ...[3, 4].map((l) => ({
                                                    value: String(l),
                                                    label: `Level ${l} — ${LEVEL_LABELS[l]}`,
                                                })),
                                            ]}
                                            value={
                                                form.data.job_title_level ||
                                                "none"
                                            }
                                            onValueChange={(v) => {
                                                const level =
                                                    !v || v === "none"
                                                        ? ""
                                                        : v;
                                                const leadership =
                                                    level === "3"
                                                        ? form.data.leadership_role
                                                        : "";
                                                form.setData(
                                                    "job_title_level",
                                                    level,
                                                );
                                                form.setData(
                                                    "leadership_role",
                                                    leadership,
                                                );
                                                form.setData(
                                                    "role",
                                                    resolveProjectRole(
                                                        level === ""
                                                            ? null
                                                            : Number(level),
                                                        leadership || null,
                                                    ),
                                                );
                                            }}
                                        >
                                            <SelectTrigger
                                                className="h-11 w-full"
                                                aria-invalid={
                                                    !!form.errors
                                                        .job_title_level
                                                }
                                            >
                                                <SelectValue placeholder="Pilih level" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="none">
                                                    Tanpa level
                                                </SelectItem>
                                                {[3, 4].map((level) => (
                                                    <SelectItem
                                                        key={level}
                                                        value={String(level)}
                                                    >
                                                        Level {level} —{" "}
                                                        {LEVEL_LABELS[level]}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <FieldError>
                                            {form.errors.job_title_level}
                                        </FieldError>
                                    </Field>

                                    {form.data.job_title_level === "3" && (
                                        <Field
                                            data-invalid={
                                                !!form.errors.leadership_role
                                            }
                                        >
                                            <FieldLabel>
                                                Kepemimpinan
                                            </FieldLabel>
                                            <Select
                                                items={[
                                                    {
                                                        value: "none",
                                                        label: "Tanpa peran khusus",
                                                    },
                                                    ...LEADERSHIP_OPTIONS.map(
                                                        (o) => ({
                                                            value: o.value,
                                                            label: o.label,
                                                        }),
                                                    ),
                                                ]}
                                                value={
                                                    form.data.leadership_role ||
                                                    "none"
                                                }
                                                onValueChange={(v) => {
                                                    const leadership =
                                                        !v || v === "none"
                                                            ? ""
                                                            : (v as LeadershipRole);
                                                    form.setData(
                                                        "leadership_role",
                                                        leadership,
                                                    );
                                                    form.setData(
                                                        "role",
                                                        resolveProjectRole(
                                                            selectedLevel,
                                                            leadership || null,
                                                        ),
                                                    );
                                                }}
                                            >
                                                <SelectTrigger
                                                    className="h-11 w-full"
                                                    aria-invalid={
                                                        !!form.errors
                                                            .leadership_role
                                                    }
                                                >
                                                    <SelectValue placeholder="Pilih kepemimpinan" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="none">
                                                        Tanpa peran khusus
                                                    </SelectItem>
                                                    {LEADERSHIP_OPTIONS.map(
                                                        (o) => (
                                                            <SelectItem
                                                                key={o.value}
                                                                value={o.value}
                                                            >
                                                                {o.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                            <FieldError>
                                                {form.errors.leadership_role}
                                            </FieldError>
                                        </Field>
                                    )}

                                    <Field data-invalid={!!form.errors.role}>
                                        <FieldLabel>Peran proyek</FieldLabel>
                                        <Select
                                            items={roleOptions.map((o) => ({
                                                value: o.value,
                                                label: o.label,
                                            }))}
                                            value={form.data.role}
                                            onValueChange={(v) =>
                                                v &&
                                                form.setData(
                                                    "role",
                                                    v as ProjectRole,
                                                )
                                            }
                                        >
                                            <SelectTrigger
                                                className="h-11 w-full"
                                                aria-invalid={!!form.errors.role}
                                            >
                                                <SelectValue>
                                                    {(value) =>
                                                        roleLabel(
                                                            String(value ?? ""),
                                                        )
                                                    }
                                                </SelectValue>
                                            </SelectTrigger>
                                            <SelectContent>
                                                {roleOptions.map((o) => (
                                                    <SelectItem
                                                        key={o.value}
                                                        value={o.value}
                                                    >
                                                        {o.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <FieldError>
                                            {form.errors.role}
                                        </FieldError>
                                    </Field>
                                </div>
                            </div>

                            {/* Tombol bawah form (mobile-friendly) */}
                            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-12 w-full sm:w-auto"
                                    onClick={cancelEdit}
                                    disabled={form.processing}
                                >
                                    Batal
                                </Button>
                                <Button
                                    type="submit"
                                    className="h-12 w-full sm:w-auto"
                                    disabled={form.processing}
                                >
                                    Simpan Perubahan
                                </Button>
                            </div>
                        </FieldGroup>
                    </form>
                ) : (
                    /* ── Mode view ── */
                    <>
                        <div className="flex flex-col gap-1">
                            <SectionTitle>Informasi</SectionTitle>
                            <div className="divide-y rounded-2xl border bg-card px-4">
                                <InfoRow
                                    label="NRP"
                                    value={
                                        <span className="font-mono">
                                            {member.nrp}
                                        </span>
                                    }
                                />
                                <InfoRow
                                    label="Email"
                                    value={
                                        member.email ?? (
                                            <span className="text-muted-foreground">
                                                Belum diisi
                                            </span>
                                        )
                                    }
                                />
                                <InfoRow
                                    label="Jabatan proyek"
                                    value={
                                        member.position_title ?? (
                                            <span className="text-muted-foreground">
                                                Belum diisi
                                            </span>
                                        )
                                    }
                                />
                                <InfoRow
                                    label="Level"
                                    value={
                                        member.job_title_level === null ? (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        ) : (
                                            `Level ${member.job_title_level} — ${LEVEL_LABELS[member.job_title_level] ?? "—"}`
                                        )
                                    }
                                />
                                <InfoRow
                                    label="Kepemimpinan"
                                    value={
                                        LEADERSHIP_OPTIONS.find(
                                            (o) =>
                                                o.value ===
                                                member.leadership_role,
                                        )?.label ?? (
                                            <span className="text-muted-foreground">
                                                Tanpa peran khusus
                                            </span>
                                        )
                                    }
                                />
                                <InfoRow
                                    label="Peran proyek"
                                    value={roleLabel(member.project_role)}
                                />
                                <InfoRow
                                    label="Login terakhir"
                                    value={
                                        member.last_login_at ?? (
                                            <span className="text-muted-foreground">
                                                Belum pernah
                                            </span>
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <Separator />

                        {/* Aksi */}
                        <div className="flex flex-col gap-1">
                            <SectionTitle>Aksi</SectionTitle>
                            <div className="flex flex-col gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="h-12 w-full justify-center gap-3"
                                    onClick={openEdit}
                                >
                                    <Pencil
                                        className="size-4 shrink-0"
                                        aria-hidden
                                    />
                                    Ubah Data Personel
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    className="h-12 w-full justify-center gap-3"
                                    onClick={() => setDeleteOpen(true)}
                                >
                                    <Trash2
                                        className="size-4 shrink-0"
                                        aria-hidden
                                    />
                                    Nonaktifkan
                                </Button>
                            </div>
                        </div>
                    </>
                )}
            </div>

            {/* ── Konfirmasi hapus ── */}
            <AlertDialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Keluarkan personel?</AlertDialogTitle>
                        <AlertDialogDescription>
                            <strong>{member.name}</strong> akan kehilangan akses
                            ke proyek <strong>{project.name}</strong>. Tindakan
                            ini tidak dapat dibatalkan dari halaman ini.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            type="button"
                            variant="destructive"
                            onClick={removeMember}
                            disabled={deleting}
                        >
                            <Trash2 className="size-4" aria-hidden />
                            Ya, keluarkan
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
