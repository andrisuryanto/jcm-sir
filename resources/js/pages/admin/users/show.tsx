import { Head, Link, router, useForm, usePage } from "@inertiajs/react";
import { ArrowLeft, KeyRound, Pencil, UserCheck, UserX } from "lucide-react";
import { useState, type FormEvent } from "react";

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
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
} from "@/components/ui/sheet";
import { LEADERSHIP_OPTIONS } from "@/config/job-titles";

import { formatLastLogin, UserAvatar, type UserRow } from "./user-shared";

const leadershipItems = [
    { value: "none", label: "Tanpa peran khusus" },
    ...LEADERSHIP_OPTIONS,
];

export default function AdminUsersShow() {
    const { account } = usePage<{ account: UserRow }>().props;
    const [editOpen, setEditOpen] = useState(false);
    const [confirm, setConfirm] = useState<"reset" | "toggle" | null>(null);
    const form = useForm({
        name: "",
        email: "",
        job_title_level: "",
        leadership_role: "",
    });

    const leadership = LEADERSHIP_OPTIONS.find(
        (o) => o.value === account.leadership_role,
    )?.label;
    const toggleLabel = account.is_active ? "Nonaktifkan" : "Aktifkan";
    const details = [
        ["Email", account.email ?? "—"],
        ["Level jabatan", account.job_title_level ?? "—"],
        ["Kepemimpinan", leadership ?? "—"],
        ["Login terakhir", formatLastLogin(account.last_login_at)],
    ];

    function openEdit() {
        form.setData({
            name: account.name,
            email: account.email ?? "",
            job_title_level: String(account.job_title_level ?? ""),
            leadership_role: account.leadership_role ?? "",
        });
        form.clearErrors();
        setEditOpen(true);
    }

    function save(e: FormEvent) {
        e.preventDefault();
        form.transform((data) => ({
            name: data.name,
            email: data.email || null,
            job_title_level: data.job_title_level
                ? Number(data.job_title_level)
                : null,
            leadership_role: data.leadership_role || null,
        }));
        form.put(route("admin.users.update", account.id), {
            preserveScroll: true,
            onSuccess: () => setEditOpen(false),
        });
    }

    function runConfirmed() {
        if (confirm === "reset") {
            router.post(
                route("admin.users.reset-password"),
                { user_id: account.id },
                { preserveScroll: true },
            );
        } else {
            const name = account.is_active
                ? "admin.users.deactivate"
                : "admin.users.activate";
            router.post(route(name, account.id), {}, { preserveScroll: true });
        }
        setConfirm(null);
    }

    return (
        <AppLayout title="Detail akun" backHref={route("admin.users.index")}>
            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div className="flex flex-col items-center gap-2 text-center">
                    <UserAvatar user={account} className="size-24 text-2xl" />
                    <h2 className="text-lg font-semibold wrap-break-word">
                        {account.name}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {account.nrp}
                    </p>
                    <div className="flex flex-wrap justify-center gap-2">
                        <Badge variant="secondary">
                            {account.is_active ? "Aktif" : "Nonaktif"}
                        </Badge>
                        {account.must_change_password && (
                            <Badge variant="outline">Password sementara</Badge>
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-3 gap-2">
                    {[
                        { label: "Ubah", icon: Pencil, onClick: openEdit },
                        {
                            label: "Reset",
                            icon: KeyRound,
                            onClick: () => setConfirm("reset"),
                        },
                        {
                            label: toggleLabel,
                            icon: account.is_active ? UserX : UserCheck,
                            onClick: () => setConfirm("toggle"),
                        },
                    ].map(({ label, icon: Icon, onClick }) => (
                        <Button
                            key={label}
                            variant="ghost"
                            onClick={onClick}
                            className="h-auto flex-col gap-1 rounded-2xl bg-card py-3 text-xs"
                        >
                            <Icon className="size-5" aria-hidden />
                            {label}
                        </Button>
                    ))}
                </div>

                <Card className="border-0 py-2 ring-0">
                    <CardContent className="px-4">
                        <dl className="divide-y">
                            {details.map(([label, value]) => (
                                <div
                                    key={label}
                                    className="flex justify-between gap-4 py-3 text-sm"
                                >
                                    <dt className="shrink-0 text-muted-foreground">
                                        {label}
                                    </dt>
                                    <dd className="min-w-0 text-right wrap-break-word">
                                        {value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </CardContent>
                </Card>

                <section className="space-y-2">
                    <h3 className="px-1 text-sm font-semibold">Proyek</h3>
                    <Card className="border-0 py-2 ring-0">
                        <CardContent className="px-4">
                            {account.projects.length === 0 ? (
                                <p className="py-3 text-sm text-muted-foreground">
                                    Belum ditugaskan ke proyek.
                                </p>
                            ) : (
                                <ul className="divide-y">
                                    {account.projects.map((project) => (
                                        <li
                                            key={project.id}
                                            className="py-3 text-sm"
                                        >
                                            <p className="font-medium">
                                                {project.name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {project.role ?? "—"}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                </section>
            </div>

            <Sheet open={editOpen} onOpenChange={setEditOpen}>
                <SheetContent
                    side="bottom"
                    className="max-h-[90dvh] overflow-y-auto rounded-t-2xl"
                >
                    <SheetHeader>
                        <SheetTitle>Ubah akun {account.nrp}</SheetTitle>
                    </SheetHeader>
                    <form
                        onSubmit={save}
                        className="mx-auto w-full max-w-2xl space-y-4 px-4 pb-6"
                    >
                        <div className="space-y-2">
                            <Label htmlFor="edit-name">Nama</Label>
                            <Input
                                id="edit-name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData("name", e.target.value)
                                }
                                className="h-11"
                            />
                            <p className="text-xs text-destructive">
                                {form.errors.name}
                            </p>
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="edit-email">Email</Label>
                            <Input
                                id="edit-email"
                                type="email"
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData("email", e.target.value)
                                }
                                className="h-11"
                            />
                            <p className="text-xs text-destructive">
                                {form.errors.email}
                            </p>
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="edit-level">Level jabatan</Label>
                            <Input
                                id="edit-level"
                                type="number"
                                min={1}
                                max={4}
                                value={form.data.job_title_level}
                                onChange={(e) => {
                                    const level = e.target.value;
                                    form.setData((data) => ({
                                        ...data,
                                        job_title_level: level,
                                        leadership_role:
                                            level === "3"
                                                ? data.leadership_role
                                                : "",
                                    }));
                                }}
                                className="h-11"
                            />
                            <p className="text-xs text-destructive">
                                {form.errors.job_title_level}
                            </p>
                        </div>
                        {form.data.job_title_level === "3" && (
                            <div className="space-y-2">
                                <Label htmlFor="edit-leadership">
                                    Kepemimpinan
                                </Label>
                                <Select
                                    items={leadershipItems}
                                    value={form.data.leadership_role || "none"}
                                    onValueChange={(value) =>
                                        form.setData(
                                            "leadership_role",
                                            value === null || value === "none"
                                                ? ""
                                                : value,
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="edit-leadership"
                                        className="h-11 w-full"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {leadershipItems.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <p className="text-xs text-destructive">
                                    {form.errors.leadership_role}
                                </p>
                            </div>
                        )}
                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="h-11 w-full"
                        >
                            Simpan
                        </Button>
                    </form>
                </SheetContent>
            </Sheet>

            <AlertDialog
                open={confirm !== null}
                onOpenChange={(open) => !open && setConfirm(null)}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {confirm === "reset"
                                ? "Reset password"
                                : `${toggleLabel} akun`}
                            ?
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            Tindakan ini berlaku untuk akun {account.name}.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction onClick={runConfirmed}>
                            Lanjutkan
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
