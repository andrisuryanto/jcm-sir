import { Link, router, useForm } from "@inertiajs/react";
import {
    ArrowLeft,
    CheckCircle2,
    Download,
    Ellipsis,
    RotateCcw,
    Send,
    ShieldAlert,
    XCircle,
} from "lucide-react";
import { useState } from "react";

import { PhotoUploader } from "@/components/shared/photo-uploader";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import {
    Drawer,
    DrawerContent,
    DrawerDescription,
    DrawerFooter,
    DrawerHeader,
    DrawerTitle,
} from "@/components/ui/drawer";
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { cn } from "@/lib/utils";
import type { MemoDetail, MemoPermissions } from "@/types";

interface MemoActionProps {
    memo: MemoDetail;
    permissions: MemoPermissions;
}

export function MemoAction({ memo, permissions }: MemoActionProps) {
    const [actionOpen, setActionOpen] = useState(false);
    const [activeAction, setActiveAction] = useState<
        "submit" | "approve" | "reject" | "received" | "close" | null
    >(null);

    const today = (() => {
        const now = new Date();
        const pad = (value: number) => String(value).padStart(2, "0");

        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    })();

    const receivedForm = useForm<{ received_at: string }>({
        received_at: memo.received_at ?? today,
    });

    const closeForm = useForm<{
        closing_note: string;
        close_inspection: boolean;
        evidence: File[];
        captions: string[];
    }>({
        closing_note: "",
        close_inspection: false,
        evidence: [],
        captions: [],
    });

    const submissionForm = useForm<{ note: string }>({ note: "" });
    const approveForm = useForm<{ note: string }>({ note: "" });
    const rejectForm = useForm<{ decision_note: string }>({
        decision_note: "",
    });

    function approve(event: React.FormEvent) {
        event.preventDefault();
        approveForm.post(route("memos.approve", memo.id), {
            preserveScroll: true,
            onSuccess: () => {
                approveForm.reset();
                setActionOpen(false);
            },
        });
    }

    function reject(event: React.FormEvent) {
        event.preventDefault();
        rejectForm.post(route("memos.reject", memo.id), {
            preserveScroll: true,
            onSuccess: () => {
                rejectForm.reset();
                setActionOpen(false);
            },
        });
    }

    function submitForApproval(event: React.FormEvent) {
        event.preventDefault();
        submissionForm.post(route("memos.submit", memo.id), {
            preserveScroll: true,
            onSuccess: () => {
                submissionForm.reset();
                setActionOpen(false);
            },
        });
    }

    function cancelSubmission() {
        router.post(
            route("memos.submission.cancel", memo.id),
            {},
            {
                preserveScroll: true,
            },
        );
    }

    function submitReceived(event: React.FormEvent) {
        event.preventDefault();
        receivedForm.post(route("memos.received", memo.id), {
            preserveScroll: true,
            onSuccess: () => setActionOpen(false),
        });
    }

    function submitClose(event: React.FormEvent) {
        event.preventDefault();
        closeForm.post(route("memos.close", memo.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setActionOpen(false),
        });
    }

    const evidenceError = Array.isArray(closeForm.errors.evidence)
        ? closeForm.errors.evidence[0]
        : closeForm.errors.evidence;

    const availableActions = [
        ...(permissions.can_approve
            ? [
                  {
                      id: "approve" as const,
                      label: "Setujui memo",
                      icon: CheckCircle2,
                  },
              ]
            : []),
        ...(permissions.can_reject
            ? [
                  {
                      id: "reject" as const,
                      label: "Tolak memo",
                      icon: ShieldAlert,
                  },
              ]
            : []),
        ...(permissions.can_submit
            ? [
                  {
                      id: "submit" as const,
                      label: "Ajukan persetujuan",
                      icon: Send,
                  },
              ]
            : []),
        ...(permissions.can_mark_received
            ? [
                  {
                      id: "received" as const,
                      label: "Tandai diterima",
                      icon: CheckCircle2,
                  },
              ]
            : []),
        ...(permissions.can_close
            ? [{ id: "close" as const, label: "Tutup memo", icon: Send }]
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
                aria-label="Buka aksi memo"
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
                                        {activeAction === "close"
                                            ? "Lengkapi bukti dan catatan penutupan."
                                            : activeAction === "received"
                                              ? "Tentukan tanggal memo diterima."
                                              : activeAction === "approve"
                                                ? "Tambahkan catatan persetujuan sebelum menerbitkan memo."
                                                : activeAction === "reject"
                                                  ? "Berikan alasan penolakan agar dapat direvisi."
                                                  : "Tambahkan catatan sebelum mengirim."}
                                    </DrawerDescription>
                                </div>
                            </>
                        ) : (
                            <>
                                <DrawerTitle>Aksi memo</DrawerTitle>
                                <DrawerDescription>
                                    Pilih tindakan yang tersedia untuk memo
                                    ini.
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
                                {activeAction === "approve" && (
                                    <form onSubmit={approve}>
                                        <FieldGroup>
                                            <Field
                                                data-invalid={
                                                    !!approveForm.errors.note
                                                }
                                            >
                                                <FieldLabel htmlFor="approve_note">
                                                    Catatan Persetujuan{" "}
                                                    <span className="text-xs font-normal text-muted-foreground">
                                                        (opsional)
                                                    </span>
                                                </FieldLabel>
                                                <Textarea
                                                    id="approve_note"
                                                    className="min-h-24"
                                                    value={
                                                        approveForm.data.note
                                                    }
                                                    onChange={(event) =>
                                                        approveForm.setData(
                                                            "note",
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="Tambahkan catatan untuk pembuat memo…"
                                                />
                                                <FieldError>
                                                    {
                                                        approveForm.errors
                                                            .note
                                                    }
                                                </FieldError>
                                            </Field>
                                            <Button
                                                type="submit"
                                                disabled={
                                                    approveForm.processing
                                                }
                                                className="h-12 w-full gap-2 text-base"
                                            >
                                                <CheckCircle2
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Setujui & terbitkan
                                            </Button>
                                        </FieldGroup>
                                    </form>
                                )}

                                {activeAction === "reject" && (
                                    <form onSubmit={reject}>
                                        <FieldGroup>
                                            <Field
                                                data-invalid={
                                                    !!rejectForm.errors
                                                        .decision_note
                                                }
                                            >
                                                <FieldLabel htmlFor="reject_note">
                                                    Alasan Penolakan
                                                </FieldLabel>
                                                <Textarea
                                                    id="reject_note"
                                                    className="min-h-24"
                                                    value={
                                                        rejectForm.data
                                                            .decision_note
                                                    }
                                                    onChange={(event) =>
                                                        rejectForm.setData(
                                                            "decision_note",
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="Jelaskan bagian yang perlu direvisi…"
                                                    aria-invalid={
                                                        !!rejectForm.errors
                                                            .decision_note
                                                    }
                                                />
                                                <FieldError>
                                                    {
                                                        rejectForm.errors
                                                            .decision_note
                                                    }
                                                </FieldError>
                                            </Field>
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                disabled={
                                                    rejectForm.processing
                                                }
                                                className="h-12 w-full gap-2 text-base"
                                            >
                                                <ShieldAlert
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Tolak memo
                                            </Button>
                                        </FieldGroup>
                                    </form>
                                )}

                                {activeAction === "submit" && (
                                    <form onSubmit={submitForApproval}>
                                        <FieldGroup>
                                            <Field
                                                data-invalid={
                                                    !!submissionForm.errors.note
                                                }
                                            >
                                                <FieldLabel htmlFor="submission_note">
                                                    Catatan untuk Kepala
                                                    Proyek{" "}
                                                    <span className="text-xs font-normal text-muted-foreground">
                                                        (opsional)
                                                    </span>
                                                </FieldLabel>
                                                <Textarea
                                                    id="submission_note"
                                                    className="min-h-24"
                                                    value={
                                                        submissionForm.data.note
                                                    }
                                                    onChange={(event) =>
                                                        submissionForm.setData(
                                                            "note",
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="Jelaskan hal yang perlu diperhatikan…"
                                                />
                                                <FieldError>
                                                    {
                                                        submissionForm.errors
                                                            .note
                                                    }
                                                </FieldError>
                                            </Field>
                                            <Button
                                                type="submit"
                                                disabled={
                                                    submissionForm.processing
                                                }
                                                className="h-12 w-full gap-2 text-base"
                                            >
                                                <Send
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Ajukan persetujuan
                                            </Button>
                                        </FieldGroup>
                                    </form>
                                )}

                                {activeAction === "received" && (
                                    <form onSubmit={submitReceived}>
                                        <FieldGroup>
                                            <Field
                                                data-invalid={
                                                    !!receivedForm.errors
                                                        .received_at
                                                }
                                            >
                                                <FieldLabel htmlFor="received_at">
                                                    Tanggal Diterima
                                                </FieldLabel>
                                                <FieldDescription>
                                                    Tenggat dihitung ulang dari
                                                    tanggal ini dengan batas{" "}
                                                    {memo.deadline_days} hari.
                                                </FieldDescription>
                                                <Input
                                                    id="received_at"
                                                    type="date"
                                                    className="h-12"
                                                    value={
                                                        receivedForm.data
                                                            .received_at
                                                    }
                                                    onChange={(event) =>
                                                        receivedForm.setData(
                                                            "received_at",
                                                            event.target.value,
                                                        )
                                                    }
                                                    aria-invalid={
                                                        !!receivedForm.errors
                                                            .received_at
                                                    }
                                                />
                                                <FieldError>
                                                    {
                                                        receivedForm.errors
                                                            .received_at
                                                    }
                                                </FieldError>
                                            </Field>
                                            <Button
                                                type="submit"
                                                disabled={
                                                    receivedForm.processing
                                                }
                                                className="h-12 w-full gap-2 text-base"
                                            >
                                                <CheckCircle2
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Simpan Penerimaan
                                            </Button>
                                        </FieldGroup>
                                    </form>
                                )}

                                {activeAction === "close" && (
                                    <form
                                        id="close_memo_form"
                                        onSubmit={submitClose}
                                    >
                                        <FieldGroup>
                                            <Field
                                                data-invalid={
                                                    !!closeForm.errors.evidence
                                                }
                                            >
                                                <FieldLabel>
                                                    Foto Bukti{" "}
                                                    <span
                                                        className="text-destructive"
                                                        aria-hidden
                                                    >
                                                        *
                                                    </span>
                                                </FieldLabel>
                                                <FieldDescription>
                                                    Minimal 1 foto, maksimal 5
                                                    foto.
                                                </FieldDescription>
                                                <PhotoUploader
                                                    value={
                                                        closeForm.data.evidence
                                                    }
                                                    onChange={(files) =>
                                                        closeForm.setData(
                                                            "evidence",
                                                            files,
                                                        )
                                                    }
                                                    captions={
                                                        closeForm.data.captions
                                                    }
                                                    onCaptionsChange={(
                                                        captions,
                                                    ) =>
                                                        closeForm.setData(
                                                            "captions",
                                                            captions,
                                                        )
                                                    }
                                                    error={evidenceError}
                                                />
                                                <FieldError>
                                                    {evidenceError}
                                                </FieldError>
                                            </Field>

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
                                                    placeholder="Ringkasan hasil tindak lanjut…"
                                                    aria-invalid={
                                                        !!closeForm.errors
                                                            .closing_note
                                                    }
                                                />
                                                <FieldError>
                                                    {
                                                        closeForm.errors
                                                            .closing_note
                                                    }
                                                </FieldError>
                                            </Field>

                                            {permissions.can_close_inspection && (
                                                <Field
                                                    orientation="horizontal"
                                                    className="min-h-14"
                                                >
                                                    <Checkbox
                                                        id="close_inspection"
                                                        checked={
                                                            closeForm.data
                                                                .close_inspection
                                                        }
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            closeForm.setData(
                                                                "close_inspection",
                                                                checked === true,
                                                            )
                                                        }
                                                    />
                                                    <FieldLabel
                                                        htmlFor="close_inspection"
                                                        className="font-normal"
                                                    >
                                                        Tutup SIR terkait setelah
                                                        memo ini ditutup
                                                    </FieldLabel>
                                                    <FieldError className="basis-full">
                                                        {
                                                            closeForm.errors
                                                                .close_inspection
                                                        }
                                                    </FieldError>
                                                </Field>
                                            )}
                                        </FieldGroup>
                                    </form>
                                )}
                            </div>
                        ) : (
                            <div className="space-y-1 p-2 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                                <a
                                    href={permissions.pdf_url}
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
                                        {memo.is_published
                                            ? "Unduh PDF Final"
                                            : "Unduh PDF Draft"}
                                    </span>
                                </a>

                                {permissions.can_update && (
                                    <Link
                                        href={route("memos.edit", memo.id)}
                                        className={menuItemClassName}
                                        onClick={() => setActionOpen(false)}
                                    >
                                        <RotateCcw
                                            className="size-5 shrink-0 text-muted-foreground"
                                            aria-hidden
                                        />
                                        <span className="min-w-0 flex-1 truncate">
                                            {memo.approval_status === "rejected"
                                                ? "Revisi memo"
                                                : "Ubah draft"}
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
                                                setActiveAction(action.id)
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

                                {permissions.can_cancel_submission && (
                                    <button
                                        type="button"
                                        className={cn(
                                            menuItemClassName,
                                            "text-destructive hover:bg-destructive/10 active:bg-destructive/15",
                                        )}
                                        onClick={() => {
                                            setActionOpen(false);
                                            cancelSubmission();
                                        }}
                                    >
                                        <XCircle
                                            className="size-5 shrink-0"
                                            aria-hidden
                                        />
                                        <span className="min-w-0 flex-1 truncate">
                                            Batalkan pengajuan
                                        </span>
                                    </button>
                                )}
                            </div>
                        )}
                    </div>

                    {activeAction === "close" && (
                        <DrawerFooter className="border-t pt-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                            <Button
                                type="submit"
                                form="close_memo_form"
                                disabled={closeForm.processing}
                                className="h-12 w-full gap-2 text-base"
                            >
                                <Send className="size-4" aria-hidden />
                                {closeForm.processing
                                    ? "Menutup…"
                                    : "Tutup Memo"}
                            </Button>
                        </DrawerFooter>
                    )}
                </DrawerContent>
            </Drawer>
        </>
    );
}
