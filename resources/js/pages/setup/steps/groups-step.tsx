import { useState, type FormEvent } from "react";

import { router, useForm } from "@inertiajs/react";
import {
    Ellipsis,
    Info,
    Pencil,
    Plus,
    Power,
    Trash2,
    UsersRound,
} from "lucide-react";

import { toast } from "sonner";

import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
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
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Checkbox } from "@/components/ui/checkbox";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import {
    Empty,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import {
    Field,
    FieldContent,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
    FieldTitle,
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
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from "@/components/ui/sheet";
import { Textarea } from "@/components/ui/textarea";

import { StepLayout } from "./step-layout";
import {
    roleOptions,
    type GroupMember,
    type InspectionGroup,
    type Member,
    type Project,
    type StepNavigation,
} from "./types";

type GroupsStepProps = {
    project: Project;
    groups: InspectionGroup[];
    group_members: GroupMember[];
    members: Member[];
    navigation: StepNavigation;
    mode: "wizard" | "manage";
};

type GroupFormData = {
    name: string;
    description: string;
    is_active: boolean;
};

type MemberFormData = {
    user_ids: number[];
};

type SheetMode = "group" | "members" | null;

const DEFAULT_GROUP_DESCRIPTION = "Tim default untuk seluruh personel proyek.";

function memberIdsFor(
    group: InspectionGroup,
    groupMembers: GroupMember[],
): number[] {
    return groupMembers
        .filter((row) => row.group_id === group.id)
        .map((row) => row.user_id);
}

function roleLabel(role: Member["role"]): string {
    return roleOptions.find((option) => option.value === role)?.label ?? role;
}

export function GroupsStep({
    project,
    groups,
    group_members,
    members,
    navigation,
    mode,
}: GroupsStepProps) {
    const [sheetMode, setSheetMode] = useState<SheetMode>(null);
    const [editingGroupId, setEditingGroupId] = useState<number | null>(null);
    const [deletingGroup, setDeletingGroup] = useState<InspectionGroup | null>(
        null,
    );

    const groupForm = useForm<GroupFormData>({
        name: "",
        description: "",
        is_active: true,
    });
    const memberForm = useForm<MemberFormData>({ user_ids: [] });

    const editingGroup =
        groups.find((group) => group.id === editingGroupId) ?? null;
    const onlyDefaultGroup =
        groups.length === 1 && groups[0]?.is_default === true;

    function openGroupSheet(group?: InspectionGroup) {
        groupForm.clearErrors();
        setEditingGroupId(group?.id ?? null);
        groupForm.setData({
            name: group?.name ?? "",
            description: group?.description ?? "",
            is_active: group?.is_active ?? true,
        });
        setSheetMode("group");
    }

    function openMembersSheet(group: InspectionGroup) {
        memberForm.clearErrors();
        setEditingGroupId(group.id);
        memberForm.setData("user_ids", memberIdsFor(group, group_members));
        setSheetMode("members");
    }

    function submitGroup(event: FormEvent) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setSheetMode(null);
                groupForm.reset();
            },
        };

        if (editingGroupId === null) {
            groupForm.post(route("setup.groups.store", project.id), {
                ...options,
                onSuccess: () => {
                    setSheetMode(null);
                    groupForm.reset();
                    // Poin 3: beri tahu user bahwa penugasan otomatis berhenti
                    if (onlyDefaultGroup) {
                        toast.info(
                            "Inspector baru tidak lagi otomatis masuk Umum. Tambahkan manual ke tim yang diinginkan.",
                            {
                                duration: 6000,
                            },
                        );
                    }
                },
            });
            return;
        }

        groupForm.put(route("setup.groups.update", editingGroupId), options);
    }

    function submitMembers(event: FormEvent) {
        event.preventDefault();

        if (editingGroupId === null) {
            return;
        }

        memberForm.put(route("setup.groups.members", editingGroupId), {
            preserveScroll: true,
            onSuccess: () => {
                setSheetMode(null);
                memberForm.reset();
            },
        });
    }

    function toggleMember(userId: number, checked: boolean) {
        const currentIds = memberForm.data.user_ids;
        memberForm.setData(
            "user_ids",
            checked
                ? [...currentIds, userId]
                : currentIds.filter((id) => id !== userId),
        );
    }

    function deactivateGroup(group: InspectionGroup) {
        router.put(
            route("setup.groups.update", group.id),
            { is_active: false },
            { preserveScroll: true },
        );
    }

    function confirmDelete() {
        if (deletingGroup === null) {
            return;
        }

        router.delete(route("setup.groups.destroy", deletingGroup.id), {
            preserveScroll: true,
            onSuccess: () => setDeletingGroup(null),
        });
    }

    return (
        <StepLayout
            title="Tim Inspeksi"
            description="Atur site/bidang dan anggota tim."
            navigation={navigation}
            mode={mode}
            primaryAction={null}
        >
            <section className="space-y-5">
                <Button
                    type="button"
                    className="w-full"
                    onClick={() => openGroupSheet()}
                    size="lg"
                >
                    <Plus aria-hidden />
                    Tambah Tim Inspeksi
                </Button>

                <div className="space-y-4">
                    {onlyDefaultGroup && (
                        <Alert>
                            <Info aria-hidden />
                            <AlertDescription>
                                Inspector baru otomatis masuk Umum sampai ada
                                tim lain.
                            </AlertDescription>
                        </Alert>
                    )}

                    {groups.length === 0 ? (
                        <Empty className="border border-dashed">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <UsersRound aria-hidden />
                                </EmptyMedia>
                                <EmptyTitle>Belum ada tim</EmptyTitle>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <ItemGroup className="gap-2">
                            {groups.map((group) => {
                                const memberCount = memberIdsFor(
                                    group,
                                    group_members,
                                ).length;
                                const needsMembers =
                                    memberCount === 0 && !group.is_default;
                                const deletionReason = group.is_default
                                    ? "Tim bawaan tidak dapat dihapus atau dinonaktifkan."
                                    : group.inspections_count > 0
                                      ? `Masih ada ${group.inspections_count} SIR, pindahkan dulu sebelum menghapus.`
                                      : null;

                                return (
                                    <Item
                                        key={group.id}
                                        className="flex-nowrap"
                                    >
                                        <ItemContent className="min-w-0">
                                            <ItemTitle className="flex w-full flex-wrap">
                                                <span className="wrap-break-word">
                                                    {group.name}
                                                </span>
                                                {group.is_default && (
                                                    <Badge variant="secondary">
                                                        Bawaan
                                                    </Badge>
                                                )}
                                                {!group.is_active && (
                                                    <Badge variant="outline">
                                                        Nonaktif
                                                    </Badge>
                                                )}
                                            </ItemTitle>
                                            <ItemDescription>
                                                {needsMembers ? (
                                                    <span className="text-amber-600 dark:text-amber-400">
                                                        Belum ada anggota
                                                    </span>
                                                ) : (
                                                    `${memberCount} anggota`
                                                )}
                                                {" · "}
                                                {group.inspections_count} SIR
                                            </ItemDescription>
                                        </ItemContent>
                                        <ItemActions className="gap-1">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    openMembersSheet(group)
                                                }
                                            >
                                                Anggota
                                            </Button>
                                            <DropdownMenu>
                                                <DropdownMenuTrigger
                                                    render={
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Menu tim ${group.name}`}
                                                        />
                                                    }
                                                >
                                                    <Ellipsis aria-hidden />
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent
                                                    align="end"
                                                    className="w-56"
                                                >
                                                    <DropdownMenuItem
                                                        onClick={() =>
                                                            openGroupSheet(
                                                                group,
                                                            )
                                                        }
                                                    >
                                                        <Pencil aria-hidden />
                                                        Ubah tim
                                                    </DropdownMenuItem>
                                                    {group.is_active &&
                                                        !group.is_default &&
                                                        group.inspections_count >
                                                            0 && (
                                                            <DropdownMenuItem
                                                                onClick={() =>
                                                                    deactivateGroup(
                                                                        group,
                                                                    )
                                                                }
                                                            >
                                                                <Power
                                                                    aria-hidden
                                                                />
                                                                Nonaktifkan
                                                            </DropdownMenuItem>
                                                        )}
                                                    {!group.is_default &&
                                                        group.inspections_count ===
                                                            0 && (
                                                            <DropdownMenuItem
                                                                variant="destructive"
                                                                onClick={() =>
                                                                    setDeletingGroup(
                                                                        group,
                                                                    )
                                                                }
                                                            >
                                                                <Trash2
                                                                    aria-hidden
                                                                />
                                                                Hapus tim
                                                            </DropdownMenuItem>
                                                        )}
                                                    {deletionReason !==
                                                        null && (
                                                        <>
                                                            <DropdownMenuSeparator />
                                                            <DropdownMenuGroup>
                                                                <DropdownMenuLabel className="font-normal whitespace-normal">
                                                                    {
                                                                        deletionReason
                                                                    }
                                                                </DropdownMenuLabel>
                                                            </DropdownMenuGroup>
                                                        </>
                                                    )}
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </ItemActions>
                                    </Item>
                                );
                            })}
                        </ItemGroup>
                    )}
                </div>
            </section>

            <Sheet
                open={sheetMode !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setSheetMode(null);
                    }
                }}
            >
                {sheetMode === "group" && (
                    <SheetContent
                        side="right"
                        className="w-full p-0 sm:max-w-md"
                    >
                        <SheetHeader className="border-b pr-12">
                            <SheetTitle>
                                {editingGroup === null
                                    ? "Tambah tim"
                                    : "Ubah tim"}
                            </SheetTitle>
                            <SheetDescription>
                                Atur nama, keterangan, dan status tim.
                            </SheetDescription>
                        </SheetHeader>
                        <form
                            onSubmit={submitGroup}
                            className="flex min-h-0 flex-1 flex-col"
                        >
                            <div className="space-y-4 overflow-y-auto p-6">
                                {editingGroup === null && onlyDefaultGroup && (
                                    <Alert className="border-amber-400/40 bg-amber-50 dark:bg-amber-950/30">
                                        <AlertTitle className="text-amber-800 dark:text-amber-300">
                                            Perubahan perilaku
                                        </AlertTitle>
                                        <AlertDescription className="text-amber-700 dark:text-amber-400">
                                            Setelah tim pertama dibuat,
                                            inspector baru tidak lagi otomatis
                                            masuk Umum. Tambahkan mereka manual
                                            ke tim yang diinginkan.
                                        </AlertDescription>
                                    </Alert>
                                )}
                                <FieldGroup>
                                    <Field>
                                        <FieldLabel htmlFor="group-name">
                                            Nama tim
                                        </FieldLabel>
                                        <Input
                                            id="group-name"
                                            value={groupForm.data.name}
                                            onChange={(event) =>
                                                groupForm.setData(
                                                    "name",
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Contoh: Tim Struktur"
                                            className="h-11"
                                            maxLength={100}
                                            disabled={editingGroup?.is_default}
                                            autoFocus
                                        />
                                        <FieldDescription>
                                            Maksimal 100 karakter.
                                        </FieldDescription>
                                        <FieldError>
                                            {groupForm.errors.name}
                                        </FieldError>
                                    </Field>
                                    <Field>
                                        <FieldLabel htmlFor="group-description">
                                            Deskripsi
                                        </FieldLabel>
                                        <Textarea
                                            id="group-description"
                                            value={groupForm.data.description}
                                            onChange={(event) =>
                                                groupForm.setData(
                                                    "description",
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Keterangan singkat tim"
                                            rows={4}
                                            maxLength={500}
                                        />
                                        <FieldDescription>
                                            Maksimal 500 karakter.
                                        </FieldDescription>
                                        <FieldError>
                                            {groupForm.errors.description}
                                        </FieldError>
                                    </Field>
                                    <Field orientation="horizontal">
                                        <Checkbox
                                            id="group-active"
                                            checked={groupForm.data.is_active}
                                            onCheckedChange={(checked) =>
                                                groupForm.setData(
                                                    "is_active",
                                                    Boolean(checked),
                                                )
                                            }
                                            disabled={editingGroup?.is_default}
                                        />
                                        <FieldLabel
                                            htmlFor="group-active"
                                            className="font-normal"
                                        >
                                            Aktif digunakan
                                        </FieldLabel>
                                        <FieldError className="basis-full">
                                            {groupForm.errors.is_active}
                                        </FieldError>
                                    </Field>
                                </FieldGroup>
                            </div>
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
                                    className="h-11 w-full sm:w-auto"
                                    disabled={
                                        groupForm.processing ||
                                        groupForm.data.name.trim() === ""
                                    }
                                >
                                    Simpan
                                </Button>
                            </SheetFooter>
                        </form>
                    </SheetContent>
                )}

                {sheetMode === "members" && editingGroup !== null && (
                    <SheetContent
                        side="right"
                        className="w-full p-0 sm:max-w-md"
                    >
                        <SheetHeader className="border-b pr-12">
                            <SheetTitle>Anggota {editingGroup.name}</SheetTitle>
                            <SheetDescription>
                                {editingGroup.description &&
                                editingGroup.description !==
                                    DEFAULT_GROUP_DESCRIPTION
                                    ? editingGroup.description
                                    : "Pilih personel proyek yang dapat mengelola SIR dan memo dalam tim ini."}
                            </SheetDescription>
                        </SheetHeader>
                        <form
                            onSubmit={submitMembers}
                            className="flex min-h-0 flex-1 flex-col"
                        >
                            <div className="space-y-3 overflow-y-auto p-6">
                                {editingGroup.is_default && (
                                    <Alert>
                                        <AlertTitle>Tim Umum</AlertTitle>
                                        <AlertDescription>
                                            Personel baru otomatis bergabung ke
                                            tim ini.
                                        </AlertDescription>
                                    </Alert>
                                )}

                                {!editingGroup.is_default &&
                                    memberForm.data.user_ids.length === 0 && (
                                        <Alert>
                                            <Info aria-hidden />
                                            <AlertDescription>
                                                Tanpa anggota, SIR tim ini hanya
                                                bisa dikelola koordinator.
                                            </AlertDescription>
                                        </Alert>
                                    )}

                                {members.length === 0 ? (
                                    <Empty className="border border-dashed">
                                        <EmptyHeader>
                                            <EmptyTitle>
                                                Belum ada personel proyek
                                            </EmptyTitle>
                                        </EmptyHeader>
                                    </Empty>
                                ) : (
                                    members.map((member) => (
                                        <FieldLabel
                                            key={member.id}
                                            htmlFor={`group-member-${member.id}`}
                                        >
                                            <Field orientation="horizontal">
                                                <Checkbox
                                                    id={`group-member-${member.id}`}
                                                    checked={memberForm.data.user_ids.includes(
                                                        member.id,
                                                    )}
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        toggleMember(
                                                            member.id,
                                                            Boolean(checked),
                                                        )
                                                    }
                                                />
                                                <FieldContent className="min-w-0">
                                                    <FieldTitle>
                                                        {member.name}
                                                    </FieldTitle>
                                                    <FieldDescription>
                                                        {member.nrp} ·{" "}
                                                        {roleLabel(member.role)}
                                                    </FieldDescription>
                                                </FieldContent>
                                            </Field>
                                        </FieldLabel>
                                    ))
                                )}
                                <FieldError>
                                    {memberForm.errors.user_ids}
                                </FieldError>
                            </div>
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
                                    className="h-11 w-full sm:w-auto"
                                    disabled={memberForm.processing}
                                >
                                    Simpan anggota
                                </Button>
                            </SheetFooter>
                        </form>
                    </SheetContent>
                )}
            </Sheet>

            <AlertDialog
                open={deletingGroup !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setDeletingGroup(null);
                    }
                }}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus tim?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Tim "{deletingGroup?.name}" akan dihapus. Tindakan
                            ini tidak dapat dibatalkan.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={confirmDelete}
                            variant="destructive"
                        >
                            Hapus
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </StepLayout>
    );
}
