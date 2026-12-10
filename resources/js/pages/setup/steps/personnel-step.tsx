import { useEffect, useRef, useState } from "react";

import { Link, router, useForm, usePage } from "@inertiajs/react";
import { ChevronRight, Copy, Plus, UserRound } from "lucide-react";
import { toast } from "sonner";

import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Checkbox } from "@/components/ui/checkbox";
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
    ItemMedia,
    ItemTitle,
} from "@/components/ui/item";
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
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from "@/components/ui/sheet";
import {
    JOB_TITLE_OPTIONS,
    LEADERSHIP_OPTIONS,
    LEVEL_LABELS,
    resolveProjectRole,
} from "@/config/job-titles";
import type { LeadershipRole } from "@/types";
import type {
    MemberConfirmation,
    PendingTemporaryPassword,
    ProjectRole,
    SharedProps,
} from "@/types/navigation";

import { memberSchema } from "./member-schema";
import { StepLayout } from "./step-layout";
import {
    roleOptions,
    type GroupMember,
    type InspectionGroup,
    type Member,
    type Project,
    type StepNavigation,
} from "./types";

type PersonnelStepProps = {
    project: Project;
    members: Member[];
    groups?: InspectionGroup[];
    group_members?: GroupMember[];
    confirmation: MemberConfirmation | null;
    navigation: StepNavigation;
    mode: "wizard" | "manage";
};

type MemberFormData = {
    nrp: string;
    name: string;
    email: string;
    position_title: string;
    job_title_level: string;
    leadership_role: "" | LeadershipRole;
    confirm_existing: boolean;
    confirm_other_project: boolean;
};

function roleLabel(role: ProjectRole): string {
    return roleOptions.find((option) => option.value === role)?.label ?? role;
}

export function PersonnelStep({
    project,
    members,
    groups = [],
    group_members = [],
    confirmation,
    navigation,
    mode,
}: PersonnelStepProps) {
    const {
        data,
        errors,
        processing,
        setData,
        setError,
        clearErrors,
        post,
        transform,
        reset,
    } = useForm<MemberFormData>({
        nrp: "",
        name: "",
        email: "",
        position_title: "",
        job_title_level: "",
        leadership_role: "",
        confirm_existing: false,
        confirm_other_project: false,
    });
    const { flash, pending_temporary_passwords } = usePage<SharedProps>().props;
    const pendingTemporaryPasswords: PendingTemporaryPassword[] =
        pending_temporary_passwords ?? [];
    const lastConfirmationKey = useRef<string | null>(null);
    const [sheetOpen, setSheetOpen] = useState(false);
    const [clearingPasswords, setClearingPasswords] = useState(false);

    useEffect(() => {
        if (!confirmation) return;

        const key = [
            confirmation.nrp,
            confirmation.name,
            confirmation.position_title ?? "",
            confirmation.job_title_level ?? "",
            confirmation.other_projects.length,
        ].join(":");
        if (lastConfirmationKey.current === key) return;
        lastConfirmationKey.current = key;
        setSheetOpen(true);

        const matchedTitle = JOB_TITLE_OPTIONS.find(
            (option) => option.label === confirmation.position_title,
        );

        setData({
            nrp: confirmation.nrp,
            name: confirmation.name,
            email: "",
            position_title: matchedTitle?.label ?? "",
            job_title_level:
                confirmation.job_title_level === null
                    ? ""
                    : String(confirmation.job_title_level),
            leadership_role: confirmation.leadership_role ?? "",
            confirm_existing: true,
            confirm_other_project: confirmation.other_projects.length > 0,
        });
    }, [confirmation, setData]);

    const selectedJobTitle = JOB_TITLE_OPTIONS.find(
        (option) => option.label === data.position_title,
    );
    const derivedRole = resolveProjectRole(
        data.job_title_level === "" ? null : Number(data.job_title_level),
        data.leadership_role === "" ? null : data.leadership_role,
    );
    const groupNamesByUser = new Map<number, string[]>();
    for (const membership of group_members) {
        const group = groups.find((item) => item.id === membership.group_id);
        if (group === undefined) {
            continue;
        }

        const names = groupNamesByUser.get(membership.user_id) ?? [];
        names.push(group.name);
        groupNamesByUser.set(membership.user_id, names);
    }
    const jobTitleDescription = confirmation
        ? `${confirmation.position_title ?? "Jabatan belum diisi"} · Level ${confirmation.job_title_level ?? "-"} · Peran otomatis: ${roleLabel(confirmation.role)}`
        : selectedJobTitle === undefined
          ? "Level jabatan akan terisi otomatis. Jabatan level 1–2 tidak tersedia."
          : `Level ${selectedJobTitle.level}: ${LEVEL_LABELS[selectedJobTitle.level]}. Peran otomatis: ${roleLabel(derivedRole)}.`;

    function copyText(value: string, message: string) {
        navigator.clipboard
            .writeText(value)
            .then(() => toast.success(message))
            .catch(() => toast.error("Gagal menyalin. Silakan salin manual."));
    }

    function copyAllTemporaryPasswords() {
        const text = pendingTemporaryPasswords
            .map((item) => `${item.nrp} ${item.name}: ${item.password}`)
            .join("\n");

        copyText(
            text,
            `${pendingTemporaryPasswords.length} password sementara disalin.`,
        );
    }

    function clearTemporaryPasswords() {
        router.post(
            route("setup.members.temporary-passwords.clear", project.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setClearingPasswords(true),
                onFinish: () => setClearingPasswords(false),
            },
        );
    }

    const memberForm = (
        <Card size="sm">
            <CardHeader className="pb-2">
                <CardTitle>Personel baru</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                {confirmation && (
                    <Alert className="border-amber-400/40 bg-amber-50 dark:bg-amber-950/30">
                        <AlertTitle className="text-amber-800 dark:text-amber-300">
                            Konfirmasi: {confirmation.name} ({confirmation.nrp})
                        </AlertTitle>
                        <div className="space-y-1">
                            <AlertDescription className="text-amber-700 dark:text-amber-400">
                                {jobTitleDescription}
                            </AlertDescription>
                            {confirmation.other_projects.length > 0 && (
                                <AlertDescription className="text-amber-700 dark:text-amber-400">
                                    Juga terdaftar di:{" "}
                                    {confirmation.other_projects
                                        .map((item) => item.name)
                                        .join(", ")}
                                </AlertDescription>
                            )}
                        </div>
                    </Alert>
                )}
                <form
                    onSubmit={(event) => {
                        event.preventDefault();

                        const validation = memberSchema.safeParse(data);
                        const nextErrors: Partial<
                            Record<keyof MemberFormData, string>
                        > = {};

                        if (!validation.success) {
                            for (const issue of validation.error.issues) {
                                const field = issue.path[0];
                                if (
                                    typeof field === "string" &&
                                    field in data &&
                                    !(field in nextErrors)
                                ) {
                                    nextErrors[field as keyof MemberFormData] =
                                        issue.message;
                                }
                            }
                        }

                        if (confirmation && !data.confirm_existing) {
                            nextErrors.confirm_existing =
                                "Konfirmasi akun yang sudah ada wajib dicentang.";
                        }
                        if (
                            confirmation &&
                            confirmation.other_projects.length > 0 &&
                            !data.confirm_other_project
                        ) {
                            nextErrors.confirm_other_project =
                                "Konfirmasi proyek lain wajib dicentang.";
                        }

                        if (Object.keys(nextErrors).length > 0) {
                            setError(nextErrors);
                            return;
                        }

                        clearErrors();
                        transform((payload) => ({
                            ...payload,
                            job_title_level:
                                payload.job_title_level === ""
                                    ? null
                                    : Number(payload.job_title_level),
                            leadership_role:
                                payload.leadership_role === ""
                                    ? null
                                    : payload.leadership_role,
                            role: derivedRole,
                            mode,
                        }));
                        post(route("setup.members.store", project.id), {
                            preserveScroll: true,
                            onSuccess: (page) => {
                                const flash = page.props.flash as
                                    | SharedProps["flash"]
                                    | undefined;

                                if (flash?.member_confirmation) {
                                    return;
                                }

                                reset();
                                lastConfirmationKey.current = null;
                                setSheetOpen(false);
                            },
                        });
                    }}
                    noValidate
                    className="space-y-4"
                >
                    <FieldGroup className="grid gap-4 sm:grid-cols-2">
                        <Field data-invalid={!!errors.nrp}>
                            <FieldLabel htmlFor="member-nrp">NRP</FieldLabel>
                            <Input
                                id="member-nrp"
                                value={data.nrp}
                                onChange={(event) =>
                                    setData("nrp", event.target.value)
                                }
                                className="h-11"
                                aria-invalid={!!errors.nrp}
                            />
                            <FieldError>{errors.nrp}</FieldError>
                        </Field>

                        <Field data-invalid={!!errors.name}>
                            <FieldLabel htmlFor="member-name">Nama</FieldLabel>
                            <Input
                                id="member-name"
                                value={data.name}
                                onChange={(event) =>
                                    setData("name", event.target.value)
                                }
                                className="h-11"
                                aria-invalid={!!errors.name}
                            />
                            <FieldError>{errors.name}</FieldError>
                        </Field>

                        <Field data-invalid={!!errors.email}>
                            <FieldLabel htmlFor="member-email">
                                Email
                            </FieldLabel>
                            <Input
                                id="member-email"
                                type="email"
                                value={data.email}
                                onChange={(event) =>
                                    setData("email", event.target.value)
                                }
                                placeholder="Opsional"
                                className="h-11"
                                aria-invalid={!!errors.email}
                            />
                            <FieldError>{errors.email}</FieldError>
                        </Field>

                        <Field
                            data-invalid={
                                !!errors.position_title ||
                                !!errors.job_title_level
                            }
                            className="sm:col-span-2"
                        >
                            <FieldLabel htmlFor="member-position">
                                Jabatan
                            </FieldLabel>
                            <Select
                                value={data.position_title}
                                onValueChange={(value) => {
                                    const option = JOB_TITLE_OPTIONS.find(
                                        (item) => item.label === value,
                                    );
                                    setData(
                                        "position_title",
                                        option?.label ?? "",
                                    );
                                    setData(
                                        "job_title_level",
                                        option === undefined
                                            ? ""
                                            : String(option.level),
                                    );
                                }}
                            >
                                <SelectTrigger
                                    id="member-position"
                                    className="h-11 w-full"
                                    aria-invalid={
                                        !!errors.position_title ||
                                        !!errors.job_title_level
                                    }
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
                                {jobTitleDescription}
                            </FieldDescription>
                            <FieldError>
                                {errors.position_title ??
                                    errors.job_title_level}
                            </FieldError>
                        </Field>

                        {data.job_title_level === "3" && (
                            <Field
                                data-invalid={!!errors.leadership_role}
                                className="sm:col-span-2"
                            >
                                <FieldLabel htmlFor="member-leadership">
                                    Peran kepemimpinan
                                </FieldLabel>
                                <Select
                                    value={data.leadership_role || "none"}
                                    onValueChange={(value) =>
                                        setData(
                                            "leadership_role",
                                            value === null || value === "none"
                                                ? ""
                                                : (value as LeadershipRole),
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="member-leadership"
                                        className="h-11 w-full"
                                        aria-invalid={!!errors.leadership_role}
                                    >
                                        <SelectValue placeholder="Pilih peran kepemimpinan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            Tanpa peran khusus
                                        </SelectItem>
                                        {LEADERSHIP_OPTIONS.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <FieldDescription>
                                    Pilih Kepala Proyek atau Wakil Kepala Proyek
                                    bila personel ini akan menjadi approver
                                    memo. Peran proyek otomatis:{" "}
                                    {roleLabel(derivedRole)}.
                                </FieldDescription>
                                <FieldError>
                                    {errors.leadership_role}
                                </FieldError>
                            </Field>
                        )}
                    </FieldGroup>

                    {confirmation && (
                        <FieldGroup className="gap-2 border-t pt-4">
                            <Field orientation="horizontal">
                                <Checkbox
                                    id="confirm-existing"
                                    checked={data.confirm_existing}
                                    onCheckedChange={(checked) =>
                                        setData("confirm_existing", checked)
                                    }
                                />
                                <FieldLabel
                                    htmlFor="confirm-existing"
                                    className="font-normal"
                                >
                                    Saya yakin menambahkan akun yang sudah ada.
                                </FieldLabel>
                                <FieldError className="basis-full">
                                    {errors.confirm_existing}
                                </FieldError>
                            </Field>
                            {confirmation.other_projects.length > 0 && (
                                <Field orientation="horizontal">
                                    <Checkbox
                                        id="confirm-other-project"
                                        checked={data.confirm_other_project}
                                        onCheckedChange={(checked) =>
                                            setData(
                                                "confirm_other_project",
                                                checked,
                                            )
                                        }
                                    />
                                    <FieldLabel
                                        htmlFor="confirm-other-project"
                                        className="font-normal"
                                    >
                                        Saya yakin menambahkan ke proyek lain.
                                    </FieldLabel>
                                    <FieldError className="basis-full">
                                        {errors.confirm_other_project}
                                    </FieldError>
                                </Field>
                            )}
                        </FieldGroup>
                    )}

                    <Button
                        type="submit"
                        variant={confirmation ? "default" : "outline"}
                        className="h-11 w-full gap-2 sm:w-auto"
                        disabled={processing}
                    >
                        <Plus className="size-4" aria-hidden />
                        {confirmation ? "Konfirmasi dan tambahkan" : "Tambah"}
                    </Button>
                </form>
            </CardContent>
        </Card>
    );

    return (
        <StepLayout
            title="Tambah Personel"
            description="Tambahkan anggota tim yang akan mengakses proyek ini."
            navigation={navigation}
            mode={mode}
            primaryAction={
                mode === "manage" ? null : navigation.nextStep ? (
                    navigation.canContinue ? (
                        <Button
                            nativeButton={false}
                            render={
                                <Link
                                    href={navigation.stepHref(
                                        navigation.nextStep,
                                    )}
                                />
                            }
                            className="h-12 w-full gap-1.5"
                        >
                            Lanjutkan
                            <ChevronRight className="size-4" aria-hidden />
                        </Button>
                    ) : (
                        <Button className="h-12 w-full gap-1.5" disabled>
                            Lanjutkan
                            <ChevronRight className="size-4" aria-hidden />
                        </Button>
                    )
                ) : null
            }
        >
            {mode === "manage" ? (
                <Sheet open={sheetOpen} onOpenChange={setSheetOpen}>
                    <SheetTrigger
                        render={
                            <Button className="h-11 w-full gap-2 sm:w-auto" />
                        }
                    >
                        <Plus className="size-4" aria-hidden />
                        Tambah personel
                    </SheetTrigger>
                    <SheetContent
                        side="right"
                        className="w-full p-0 sm:max-w-md"
                    >
                        <SheetHeader className="border-b pr-12">
                            <SheetTitle>Tambah personel</SheetTitle>
                            <SheetDescription>
                                Tambahkan anggota tim yang akan mengakses proyek
                                ini.
                            </SheetDescription>
                        </SheetHeader>
                        <div className="min-h-0 flex-1 overflow-y-auto p-6">
                            {memberForm}
                        </div>
                    </SheetContent>
                </Sheet>
            ) : (
                memberForm
            )}

            {pendingTemporaryPasswords.length > 0 && (
                <Card
                    size="sm"
                    className="border-amber-400/40 bg-amber-50/60 dark:bg-amber-950/20"
                >
                    <CardHeader className="pb-2">
                        <CardTitle className="text-amber-900 dark:text-amber-200">
                            Password sementara belum disalin
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        <p className="text-sm text-amber-800 dark:text-amber-300">
                            Personel login dengan NRP dan password ini, lalu
                            wajib menggantinya pada login pertama. Salin semua
                            sebelum menutup halaman ini.
                        </p>
                        <div className="space-y-2">
                            {pendingTemporaryPasswords.map((item) => (
                                <Item key={item.user_id} variant="outline">
                                    <ItemContent className="min-w-0">
                                        <ItemTitle className="truncate">
                                            {item.name} · {item.nrp}
                                        </ItemTitle>
                                        <ItemDescription className="break-all font-mono text-xs">
                                            {item.password}
                                        </ItemDescription>
                                    </ItemContent>
                                    <ItemActions>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-9 shrink-0 text-muted-foreground"
                                            aria-label={`Salin password ${item.name}`}
                                            onClick={() =>
                                                copyText(
                                                    item.password,
                                                    `Password ${item.name} disalin.`,
                                                )
                                            }
                                        >
                                            <Copy
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </Button>
                                    </ItemActions>
                                </Item>
                            ))}
                        </div>
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 w-full gap-2 sm:w-auto"
                                onClick={copyAllTemporaryPasswords}
                            >
                                <Copy className="size-4" aria-hidden />
                                Salin semua
                            </Button>
                            <Button
                                type="button"
                                className="h-11 w-full sm:w-auto"
                                disabled={clearingPasswords}
                                onClick={clearTemporaryPasswords}
                            >
                                {clearingPasswords
                                    ? "Menyembunyikan..."
                                    : "Saya sudah salin"}
                            </Button>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Password otomatis hilang setelah 30 menit atau
                            setelah personel login pertama kali.
                        </p>
                    </CardContent>
                </Card>
            )}

            {members.length > 0 && (
                <ul className="overflow-hidden rounded-2xl bg-card">
                    {members.map((member) => (
                        <li
                            key={member.id}
                            className="border-b last:border-b-0"
                        >
                            <Item
                                render={
                                    <Link
                                        href={route("setup.members.show", {
                                            project: project.id,
                                            user: member.id,
                                        })}
                                    />
                                }
                                className="flex-nowrap gap-3 rounded-none border-0 px-4 py-4 hover:bg-muted/60 focus-visible:ring-inset"
                            >
                                <ItemMedia>
                                    <Avatar className="size-9">
                                        <AvatarFallback className="bg-primary/10 text-sm font-semibold text-primary">
                                            {member.name
                                                .trim()
                                                .charAt(0)
                                                .toUpperCase()}
                                        </AvatarFallback>
                                    </Avatar>
                                </ItemMedia>

                                <ItemContent className="min-w-0">
                                    {/* Baris 1: nama + badge role (justify-between) */}
                                    <div className="flex w-full items-baseline justify-between gap-3">
                                        <ItemTitle className="line-clamp-1 min-w-0 text-sm">
                                            {member.name}
                                        </ItemTitle>
                                        <Badge
                                            variant="outline"
                                            className="shrink-0 text-[10px] font-semibold uppercase tracking-wide"
                                        >
                                            {roleLabel(member.role)}
                                        </Badge>
                                    </div>
                                    {/* Baris 2: NRP + jabatan + tim */}
                                    <ItemDescription className="line-clamp-1">
                                        {member.nrp}
                                        {member.position_title &&
                                            ` · ${member.position_title}`}
                                        {member.job_title_level !== null &&
                                            ` · Level ${member.job_title_level}`}
                                        {(groupNamesByUser.get(member.id) ?? [])
                                            .length > 0 &&
                                            ` · ${(groupNamesByUser.get(member.id) ?? []).join(", ")}`}
                                    </ItemDescription>
                                </ItemContent>
                            </Item>
                        </li>
                    ))}
                </ul>
            )}

            {members.length === 0 && (
                <Empty className="border">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <UserRound aria-hidden />
                        </EmptyMedia>
                        <EmptyTitle>Belum ada personel</EmptyTitle>
                        <EmptyDescription>
                            {mode === "manage"
                                ? "Tambahkan personel untuk mengakses proyek ini."
                                : "Tambahkan minimal 1 personel untuk melanjutkan."}
                        </EmptyDescription>
                    </EmptyHeader>
                </Empty>
            )}
        </StepLayout>
    );
}
