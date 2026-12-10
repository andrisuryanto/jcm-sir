import { useForm, usePage } from "@inertiajs/react";
import { KeyRound, LogOut, Mail, ShieldCheck, User, Users } from "lucide-react";

import AppLayout from "@/app/layouts/app-layout";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Separator } from "@/components/ui/separator";
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from "@/components/ui/field";
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { getInitials, logout } from "@/lib/user";
import { cn } from "@/lib/utils";
import type { SharedProps } from "@/types/navigation";

// ── Helpers ───────────────────────────────────────────────────────────────────

const SYSTEM_ROLE_LABEL: Record<string, string> = {
    admin: "Admin Sistem",
    user: "Pengguna",
};

const PROJECT_ROLE_LABEL: Record<string, string> = {
    project_admin: "Admin Proyek",
    coordinator: "Koordinator",
    inspector: "Inspector",
    viewer: "Pembaca",
};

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
    return (
        <div className="flex items-start gap-3 py-2.5">
            <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <Icon className="size-4" aria-hidden />
            </span>
            <div className="min-w-0 flex-1">
                <p className="text-xs text-muted-foreground">{label}</p>
                <div className="mt-0.5 text-sm font-medium">{value}</div>
            </div>
        </div>
    );
}

// ── Section Header ────────────────────────────────────────────────────────────

function SectionTitle({ children }: { children: React.ReactNode }) {
    return (
        <p className="text-xs font-semibold uppercase tracking-widest text-muted-foreground">
            {children}
        </p>
    );
}

// ── Main Page ─────────────────────────────────────────────────────────────────

type PageProps = SharedProps & {
    active_project_groups: Array<{ id: number; name: string }>;
};

export default function ProfileEdit() {
    const { auth, active_project_groups } = usePage<PageProps>().props;
    const user = auth.user;

    const form = useForm({
        name: user.name,
        email: user.email ?? "",
    });

    return (
        <AppLayout title="Profil">
            <div className="flex flex-col gap-6">
                {/* ── Avatar + identitas utama ── */}
                <div className="flex flex-col items-center gap-3 pt-2 text-center">
                    <Avatar className="size-20 ring-4 ring-background shadow-md">
                        <AvatarFallback className="text-2xl font-bold">
                            {getInitials(user.name)}
                        </AvatarFallback>
                    </Avatar>
                    <div>
                        <h2 className="text-lg font-bold tracking-tight">
                            {user.name}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {user.position ?? "Jabatan belum diisi"}
                        </p>
                    </div>
                    <div className="flex flex-wrap justify-center gap-2">
                        <Badge variant="outline" className="gap-1 text-xs">
                            <ShieldCheck className="size-3" aria-hidden />
                            {SYSTEM_ROLE_LABEL[user.system_role] ??
                                user.system_role}
                        </Badge>
                        {user.project_role && (
                            <Badge variant="secondary" className="text-xs">
                                {PROJECT_ROLE_LABEL[user.project_role] ??
                                    user.project_role}
                            </Badge>
                        )}
                    </div>
                </div>

                <Separator />

                {/* ── Info akun ── */}
                <div className="flex flex-col gap-1">
                    <SectionTitle>Informasi Akun</SectionTitle>
                    <Card className="  p-2">
                        <CardContent className="divide-y p-2">
                            <InfoRow
                                icon={User}
                                label="NRP"
                                value={
                                    <span className="font-mono">
                                        {user.nrp}
                                    </span>
                                }
                            />
                            <InfoRow
                                icon={Mail}
                                label="Email"
                                value={
                                    user.email ?? (
                                        <span className="text-muted-foreground">
                                            Belum diisi
                                        </span>
                                    )
                                }
                            />
                            {user.project && (
                                <InfoRow
                                    icon={ShieldCheck}
                                    label="Proyek aktif"
                                    value={
                                        <span className="flex min-w-0 items-center gap-2">
                                            <span className="truncate">
                                                {user.project.name}
                                            </span>
                                            {user.project.code &&
                                                !/^\d+$/.test(
                                                    user.project.code,
                                                ) && (
                                                    <Badge
                                                        variant="outline"
                                                        className="shrink-0 font-mono text-[10px]"
                                                    >
                                                        {user.project.code}
                                                    </Badge>
                                                )}
                                        </span>
                                    }
                                />
                            )}
                            {user.project && (
                                <InfoRow
                                    icon={Users}
                                    label="Tim pemeriksaan"
                                    value={
                                        active_project_groups.length > 0 ? (
                                            <span className="flex flex-wrap gap-1.5">
                                                {active_project_groups.map(
                                                    (group) => (
                                                        <Badge
                                                            key={group.id}
                                                            variant="secondary"
                                                            className="text-[10px]"
                                                        >
                                                            {group.name}
                                                        </Badge>
                                                    ),
                                                )}
                                            </span>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                Belum tergabung tim pemeriksaan
                                            </span>
                                        )
                                    }
                                />
                            )}
                        </CardContent>
                    </Card>
                </div>

                {/* ── Proyek lainnya (jika lebih dari 1) ── */}
                {user.projects.length > 1 && (
                    <div className="flex flex-col gap-1">
                        <SectionTitle>Proyek Saya</SectionTitle>
                        <Card className="  p-2">
                            <CardContent className="divide-y p-2">
                                {user.projects.map((p) => (
                                    <div
                                        key={p.id}
                                        className="flex items-center justify-between gap-3 px-4 py-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">
                                                {p.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {p.code}
                                            </p>
                                        </div>
                                        {p.role && (
                                            <Badge
                                                variant="outline"
                                                className={cn(
                                                    "shrink-0 text-[10px]",
                                                    p.id === user.project?.id &&
                                                        "border-primary/40 bg-primary/5 text-primary",
                                                )}
                                            >
                                                {PROJECT_ROLE_LABEL[p.role] ??
                                                    p.role}
                                            </Badge>
                                        )}
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    </div>
                )}

                <Separator />

                {/* ── Form edit ── */}
                <div className="flex flex-col gap-3">
                    <SectionTitle>Edit Profil</SectionTitle>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.put(route("profile.update"));
                        }}
                        className="rounded-2xl border bg-card p-4"
                    >
                        <FieldGroup className="grid gap-4 sm:grid-cols-2">
                            <Field data-invalid={!!form.errors.name}>
                                <FieldLabel htmlFor="profile-name">
                                    Nama
                                </FieldLabel>
                                <Input
                                    id="profile-name"
                                    value={form.data.name}
                                    onChange={(e) =>
                                        form.setData("name", e.target.value)
                                    }
                                    className="h-11"
                                    aria-invalid={!!form.errors.name}
                                />
                                <FieldError>{form.errors.name}</FieldError>
                            </Field>

                            <Field data-invalid={!!form.errors.email}>
                                <FieldLabel htmlFor="profile-email">
                                    Email{" "}
                                    <span className="text-xs font-normal text-muted-foreground">
                                        (opsional)
                                    </span>
                                </FieldLabel>
                                <Input
                                    id="profile-email"
                                    type="email"
                                    value={form.data.email}
                                    onChange={(e) =>
                                        form.setData("email", e.target.value)
                                    }
                                    className="h-11"
                                    aria-invalid={!!form.errors.email}
                                />
                                <FieldError>{form.errors.email}</FieldError>
                            </Field>
                        </FieldGroup>

                        <div className="mt-4">
                            <Button
                                type="submit"
                                className="h-11 w-full sm:w-auto"
                                disabled={form.processing}
                            >
                                Simpan Perubahan
                            </Button>
                        </div>
                    </form>
                </div>

                <Separator />

                {/* ── Aksi akun ── */}
                <div className="flex flex-col gap-3">
                    <SectionTitle>Keamanan & Akses</SectionTitle>
                    <div className="flex flex-col gap-2">
                        <Button
                            nativeButton={false}
                            render={<a href={route("password.change")} />}
                            variant="outline"
                            className="h-12 w-full justify-center gap-3"
                        >
                            <KeyRound className="size-4 shrink-0" aria-hidden />
                            Ganti Password
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            className="h-12 w-full justify-center gap-3 text-destructive hover:border-destructive/40 hover:bg-destructive/5 hover:text-destructive"
                            onClick={logout}
                        >
                            <LogOut className="size-4 shrink-0" aria-hidden />
                            Keluar dari Aplikasi
                        </Button>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
