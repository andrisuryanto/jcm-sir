import { Link, useForm } from "@inertiajs/react";
import {
    ArrowLeft,
    ArrowRightLeft,
    CheckCircle2,
    Download,
    Ellipsis,
    FileText,
    LoaderCircle,
    RotateCcw,
} from "lucide-react";
import { useState } from "react";

import { Button } from "@/components/ui/button";
import {
    Drawer,
    DrawerContent,
    DrawerDescription,
    DrawerFooter,
    DrawerHeader,
    DrawerTitle,
} from "@/components/ui/drawer";
import { Field, FieldError, FieldGroup, FieldLabel } from "@/components/ui/field";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Textarea } from "@/components/ui/textarea";
import { cn } from "@/lib/utils";
import type { InspectionDetail, InspectionGroupOption } from "@/types";

type ActionId = "move" | "reopen" | "close";

interface FindingActionProps {
    inspection: InspectionDetail;
    groups: InspectionGroupOption[];
    can_create_memo: boolean;
    can_close_inspection: boolean;
    can_move_group: boolean;
    can_reopen: boolean;
    pdf_url: string;
    publishedMemoCount: number;
}

export function FindingAction({
    inspection,
    groups,
    can_create_memo,
    can_close_inspection,
    can_move_group,
    can_reopen,
    pdf_url,
    publishedMemoCount,
}: FindingActionProps) {
    const [actionOpen, setActionOpen] = useState(false);
    const [activeAction, setActiveAction] = useState<ActionId | null>(null);

    const moveForm = useForm<{ group_id: string }>({
        group_id: inspection.group ? String(inspection.group.id) : "",
    });
    const reopenForm = useForm<{ reason: string }>({ reason: "" });
    const closeForm = useForm<{ closing_note: string }>({
        closing_note: "",
    });

    function submitMove(event: React.FormEvent) {
        event.preventDefault();
        moveForm.post(route("inspections.move-group", inspection.id), {
            preserveScroll: true,
            onSuccess: () => setActionOpen(false),
        });
    }

    function submitReopen(event: React.FormEvent) {
        event.preventDefault();
        reopenForm.post(route("inspections.reopen", inspection.id), {
            preserveScroll: true,
            onSuccess: () => {
                reopenForm.reset("reason");
                setActionOpen(false);
            },
        });
    }

    function submitClose(event: React.FormEvent) {
        event.preventDefault();
        closeForm.post(route("inspections.close", inspection.id), {
            preserveScroll: true,
            onSuccess: () => {
                closeForm.reset();
                setActionOpen(false);
            },
        });
    }

    function openAction(id: ActionId): void {
        if (id === "move") {
            moveForm.clearErrors();
            moveForm.setData(
                "group_id",
                inspection.group ? String(inspection.group.id) : "",
            );
        }

        if (id === "reopen") {
            reopenForm.clearErrors();
        }

        if (id === "close") {
            closeForm.clearErrors();
        }

        setActiveAction(id);
    }

    const availableActions: Array<{
        id: ActionId;
        label: string;
        description: string;
        icon: React.ElementType;
    }> = [
        ...(can_move_group
            ? [
                  {
                      id: "move" as const,
                      label: "Pindah tim",
                      description: "Pilih tim inspeksi yang baru.",
                      icon: ArrowRightLeft,
                  },
              ]
            : []),
        ...(can_reopen
            ? [
                  {
                      id: "reopen" as const,
                      label: "Buka kembali",
                      description: "Kembalikan SIR menjadi Open dengan alasan.",
                      icon: RotateCcw,
                  },
              ]
            : []),
        ...(can_close_inspection
            ? [
                  {
                      id: "close" as const,
                      label: "Tutup SIR",
                      description: "Tambahkan catatan penutupan.",
                      icon: CheckCircle2,
                  },
              ]
            : []),
    ];
    const activeActionConfig =
        availableActions.find((action) => action.id === activeAction) ?? null;
    const menuItemClassName =
        "flex min-h-14 w-full items-center gap-3 rounded-xl px-3 text-left text-sm text-foreground transition-colors hover:bg-muted active:scale-[0.98] active:bg-muted motion-reduce:transition-none";

    return (
        <>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                className="-mr-1 size-11"
                onClick={() => {
                    setActiveAction(null);
                    setActionOpen(true);
                }}
                aria-label="Buka aksi SIR"
            >
                <Ellipsis className="size-5" aria-hidden />
            </Button>

            <Drawer
                open={actionOpen}
                onOpenChange={setActionOpen}
                showSwipeHandle
            >
                <DrawerContent>
                    <DrawerHeader
                        className={cn(
                            "gap-1 border-b pb-3 group-data-[swipe-axis=y]/drawer-popup:text-left",
                            activeActionConfig &&
                                "flex-row items-center gap-2",
                        )}
                    >
                        {activeActionConfig ? (
                            <>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="-ml-2 size-11 shrink-0"
                                    onClick={() => setActiveAction(null)}
                                    aria-label="Kembali ke daftar aksi"
                                >
                                    <ArrowLeft
                                        className="size-5"
                                        aria-hidden
                                    />
                                </Button>
                                <div className="min-w-0 flex-1">
                                    <DrawerTitle>
                                        {activeActionConfig.label}
                                    </DrawerTitle>
                                    <DrawerDescription>
                                        {activeActionConfig.description}
                                    </DrawerDescription>
                                </div>
                            </>
                        ) : (
                            <>
                                <DrawerTitle>Aksi SIR</DrawerTitle>
                                <DrawerDescription>
                                    Pilih tindakan yang tersedia untuk SIR ini.
                                </DrawerDescription>
                            </>
                        )}
                    </DrawerHeader>

                    <div
                        data-base-ui-swipe-ignore="y"
                        className="min-h-0 flex-1 overflow-y-auto overscroll-contain"
                    >
                        {activeActionConfig ? (
                            <div className="p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                                {activeAction === "move" && (
                                    <form onSubmit={submitMove}>
                                        <FieldGroup>
                                            <Field
                                                data-invalid={
                                                    !!moveForm.errors.group_id
                                                }
                                            >
                                                <FieldLabel htmlFor="move_group_id">
                                                    Tim tujuan
                                                </FieldLabel>
                                                <Select
                                                    value={
                                                        moveForm.data.group_id
                                                    }
                                                    onValueChange={(value) =>
                                                        moveForm.setData(
                                                            "group_id",
                                                            value ?? "",
                                                        )
                                                    }
                                                >
                                                    <SelectTrigger
                                                        id="move_group_id"
                                                        className="w-full"
                                                        aria-invalid={
                                                            !!moveForm.errors
                                                                .group_id
                                                        }
                                                    >
                                                        <SelectValue placeholder="Pilih tim…" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {groups.map((group) => (
                                                            <SelectItem
                                                                key={group.id}
                                                                value={String(
                                                                    group.id,
                                                                )}
                                                            >
                                                                {group.name}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                                <FieldError>
                                                    {moveForm.errors.group_id}
                                                </FieldError>
                                            </Field>
                                            <Button
                                                type="submit"
                                                disabled={
                                                    moveForm.processing
                                                }
                                                className="h-12 w-full gap-2 text-base"
                                            >
                                                <ArrowRightLeft
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Simpan
                                            </Button>
                                        </FieldGroup>
                                    </form>
                                )}

                                {activeAction === "reopen" && (
                                    <form onSubmit={submitReopen}>
                                        <FieldGroup>
                                            <Field
                                                data-invalid={
                                                    !!reopenForm.errors.reason
                                                }
                                            >
                                                <FieldLabel htmlFor="reopen_reason">
                                                    Alasan
                                                </FieldLabel>
                                                <Textarea
                                                    id="reopen_reason"
                                                    value={
                                                        reopenForm.data.reason
                                                    }
                                                    onChange={(event) =>
                                                        reopenForm.setData(
                                                            "reason",
                                                            event.target.value,
                                                        )
                                                    }
                                                    minLength={10}
                                                    maxLength={1000}
                                                    placeholder="Jelaskan mengapa SIR dibuka kembali…"
                                                    aria-invalid={
                                                        !!reopenForm.errors
                                                            .reason
                                                    }
                                                />
                                                <FieldError>
                                                    {reopenForm.errors.reason}
                                                </FieldError>
                                            </Field>
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                disabled={
                                                    reopenForm.processing
                                                }
                                                className="h-12 w-full gap-2 text-base"
                                            >
                                                <RotateCcw
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Buka kembali
                                            </Button>
                                        </FieldGroup>
                                    </form>
                                )}

                                {activeAction === "close" && (
                                    <form
                                        id="close_inspection_form"
                                        onSubmit={submitClose}
                                    >
                                        <FieldGroup>
                                            <p className="text-sm text-muted-foreground">
                                                {publishedMemoCount > 0
                                                    ? "Semua memo terbit pada SIR ini sudah Closed. Tambahkan catatan penutup bila perlu."
                                                    : "Belum ada memo terbit pada SIR ini. Tambahkan catatan penutup bila perlu."}
                                            </p>
                                            <Field
                                                data-invalid={
                                                    !!closeForm.errors
                                                        .closing_note
                                                }
                                            >
                                                <FieldLabel htmlFor="closing_note">
                                                    Catatan Penutupan{" "}
                                                    <span className="text-xs font-normal text-muted-foreground">
                                                        (opsional)
                                                    </span>
                                                </FieldLabel>
                                                <Textarea
                                                    id="closing_note"
                                                    className="min-h-24"
                                                    value={
                                                        closeForm.data
                                                            .closing_note
                                                    }
                                                    onChange={(event) =>
                                                        closeForm.setData(
                                                            "closing_note",
                                                            event.target.value,
                                                        )
                                                    }
                                                    maxLength={2000}
                                                    placeholder="Ringkasan hasil tindak lanjut…"
                                                />
                                                <FieldError>
                                                    {
                                                        closeForm.errors
                                                            .closing_note
                                                    }
                                                </FieldError>
                                            </Field>
                                        </FieldGroup>
                                    </form>
                                )}
                            </div>
                        ) : (
                            <div className="space-y-1 p-2 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                                <a
                                    href={pdf_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className={menuItemClassName}
                                    onClick={() => setActionOpen(false)}
                                >
                                    <Download
                                        className="size-5 shrink-0 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <span className="min-w-0 flex-1 truncate">
                                        Unduh PDF
                                    </span>
                                </a>

                                {can_create_memo && (
                                    <Link
                                        href={route("memos.create", {
                                            inspection: inspection.id,
                                        })}
                                        className={menuItemClassName}
                                        onClick={() => setActionOpen(false)}
                                    >
                                        <FileText
                                            className="size-5 shrink-0 text-muted-foreground"
                                            aria-hidden
                                        />
                                        <span className="min-w-0 flex-1 truncate">
                                            Buat Memo dari SIR
                                        </span>
                                    </Link>
                                )}

                                {availableActions.map((action) => {
                                    const ActionIcon = action.icon;

                                    return (
                                        <button
                                            key={action.id}
                                            type="button"
                                            className={menuItemClassName}
                                            onClick={() =>
                                                openAction(action.id)
                                            }
                                        >
                                            <ActionIcon
                                                className="size-5 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                            <span className="min-w-0 flex-1 truncate">
                                                {action.label}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </div>

                    {activeAction === "close" && (
                        <DrawerFooter className="border-t pt-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                            <Button
                                type="submit"
                                form="close_inspection_form"
                                disabled={closeForm.processing}
                                className="h-12 w-full gap-2 text-base"
                            >
                                {closeForm.processing ? (
                                    <LoaderCircle
                                        className="animate-spin"
                                        aria-hidden
                                    />
                                ) : (
                                    <CheckCircle2
                                        className="size-4"
                                        aria-hidden
                                    />
                                )}
                                {closeForm.processing
                                    ? "Menutup…"
                                    : "Tutup SIR"}
                            </Button>
                        </DrawerFooter>
                    )}
                </DrawerContent>
            </Drawer>
        </>
    );
}
