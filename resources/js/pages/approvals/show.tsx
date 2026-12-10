import { useForm } from "@inertiajs/react";
import { format, formatDistanceToNow, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import {
    CheckCircle2,
    Clock3,
    ExternalLink,
    Image as ImageIcon,
    XCircle,
} from "lucide-react";
import { useState } from "react";

import AppLayout from "@/app/layouts/app-layout";
import { StatusBadge } from "@/components/shared/status-badge";
import { Badge } from "@/components/ui/badge";
import { Button, buttonVariants } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import {
    Field,
    FieldDescription,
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
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import { Separator } from "@/components/ui/separator";
import { Textarea } from "@/components/ui/textarea";
import { cn } from "@/lib/utils";
import type {
    ApprovalDetail,
    ApprovalMemoDetail,
    MemoPhotoItem,
} from "@/types";

interface Props {
    approval: ApprovalDetail;
    memo: ApprovalMemoDetail;
    pdf_url: string;
    preview_url: string;
    permissions: {
        can_approve: boolean;
        can_reject: boolean;
    };
}

function InfoRow({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="flex flex-col gap-0.5 border-b py-2 last:border-0 sm:flex-row sm:gap-4">
            <dt className="w-36 shrink-0 text-xs text-muted-foreground">
                {label}
            </dt>
            <dd className="min-w-0 text-sm font-medium">{value}</dd>
        </div>
    );
}

function PhotoGallery({ photos }: { photos: MemoPhotoItem[] }) {
    const [lightbox, setLightbox] = useState<string | null>(null);

    if (photos.length === 0) {
        return (
            <Empty className="border bg-background p-8">
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <ImageIcon aria-hidden />
                    </EmptyMedia>
                    <EmptyTitle>Belum ada foto</EmptyTitle>
                    <EmptyDescription>
                        Belum ada foto terlampir pada memo ini.
                    </EmptyDescription>
                </EmptyHeader>
            </Empty>
        );
    }

    return (
        <>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                {photos.map((photo) => (
                    <button
                        key={photo.id}
                        type="button"
                        onClick={() => setLightbox(photo.url)}
                        className="group relative aspect-square overflow-hidden rounded-xl bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        aria-label={
                            photo.caption ?? photo.original_name ?? "Foto"
                        }
                    >
                        <img
                            src={photo.url}
                            alt={photo.caption ?? photo.original_name ?? "Foto"}
                            className="size-full object-cover transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none"
                            loading="lazy"
                        />
                        <span className="absolute left-1.5 top-1.5 rounded-full bg-black/50 px-2 py-0.5 text-[10px] font-medium text-white backdrop-blur-xs">
                            {photo.from_sir ? "Dari SIR" : "Memo"}
                        </span>
                        {photo.caption && (
                            <span className="absolute inset-x-0 bottom-0 bg-black/50 px-2 py-1 backdrop-blur-xs">
                                <span className="block truncate text-[10px] text-white">
                                    {photo.caption}
                                </span>
                            </span>
                        )}
                    </button>
                ))}
            </div>

            {lightbox && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
                    onClick={() => setLightbox(null)}
                    role="dialog"
                    aria-modal
                    aria-label="Pratinjau foto"
                >
                    <img
                        src={lightbox}
                        alt="Pratinjau"
                        className="max-h-full max-w-full rounded-lg object-contain"
                        onClick={(e) => e.stopPropagation()}
                    />
                    <button
                        type="button"
                        className="absolute right-4 top-4 rounded-full bg-white/10 p-2 text-white hover:bg-white/20"
                        onClick={() => setLightbox(null)}
                        aria-label="Tutup"
                    >
                        ✕
                    </button>
                </div>
            )}
        </>
    );
}

export default function ApprovalsShow({
    approval,
    memo,
    pdf_url,
    preview_url,
    permissions,
}: Props) {
    const [approveOpen, setApproveOpen] = useState(false);
    const [rejectOpen, setRejectOpen] = useState(false);

    const approveForm = useForm<{ note: string }>({ note: "" });
    const rejectForm = useForm<{ decision_note: string }>({
        decision_note: "",
    });

    function approve(event: React.FormEvent) {
        event.preventDefault();
        approveForm.post(route("memos.approve", memo.id), {
            preserveScroll: true,
            onSuccess: () => {
                setApproveOpen(false);
                approveForm.reset();
            },
        });
    }

    function reject(event: React.FormEvent) {
        event.preventDefault();
        rejectForm.post(route("memos.reject", memo.id), {
            preserveScroll: true,
            onSuccess: () => {
                setRejectOpen(false);
                rejectForm.reset();
            },
        });
    }

    const submittedAt = approval.submitted_at
        ? format(parseISO(approval.submitted_at), "d MMM yyyy, HH:mm", {
              locale: localeId,
          })
        : "—";
    const waitingFor = approval.submitted_at
        ? formatDistanceToNow(parseISO(approval.submitted_at), {
              addSuffix: true,
              locale: localeId,
          })
        : "—";
    const canDecide = permissions.can_approve || permissions.can_reject;

    const summary = [
        ["Dikeluarkan oleh", memo.issuer_name],
        ["Jabatan", memo.issuer_position ?? "—"],
        ["Kepada Yth", memo.addressee],
        ["Perhatian", memo.attention_to ?? "—"],
        ["Nama pekerjaan", memo.work_name ?? "—"],
        ["Area pekerjaan", memo.work_area],
        ["Aspek", memo.aspects.join(", ") || "—"],
        ["SIR", memo.inspection?.document_number ?? "—"],
        ["Batas tindak lanjut", `${memo.deadline_days} hari`],
    ];

    const richClass =
        "rich-content min-w-0 px-4 text-sm leading-relaxed wrap-break-word [&_img]:h-auto [&_img]:max-w-full [&_pre]:overflow-x-auto [&_table]:block [&_table]:max-w-full [&_table]:overflow-x-auto";

    const contents = [
        { title: "Isi Memo", html: memo.body },
        { title: "Instruksi", html: memo.instruction },
    ];

    return (
        <AppLayout
            title="Detail Persetujuan"
            description={memo.document_number ?? `Memo #${memo.id}`}
            backHref={route("approvals.index")}
        >
            <div
                className={cn(
                    "flex flex-col gap-6",
                    canDecide && "pb-24 sm:pb-20",
                )}
            >
                <div className="flex flex-wrap items-center gap-2">
                    <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                        <Clock3 className="size-3.5" aria-hidden />
                        Diajukan {submittedAt} · {waitingFor}
                    </span>
                </div>

                <Card className="ring-0">
                    <CardContent className="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0 space-y-1">
                            <CardTitle>Pengajuan</CardTitle>
                            <CardDescription className="wrap-break-word">
                                Diajukan oleh {approval.submitted_by ?? "—"}
                            </CardDescription>
                        </div>
                        <div className="shrink-0">
                            <StatusBadge
                                label="Menunggu keputusan"
                                tone="info"
                            />
                        </div>
                    </CardContent>
                    <CardFooter>
                        <CardAction className="flex flex-wrap gap-2 w-full">
                            <a
                                href={pdf_url}
                                target="_blank"
                                rel="noreferrer"
                                className={cn(
                                    buttonVariants({
                                        variant: "success",
                                        size: "sm",
                                    }),
                                    "h-10 w-full sm:h-8 sm:w-auto",
                                )}
                            >
                                <ExternalLink className="size-4" aria-hidden />
                                Buka PDF
                            </a>
                        </CardAction>
                    </CardFooter>
                </Card>

                <section className="space-y-3">
                    <Card className="@container border-0 py-2 ring-0">
                        <CardHeader className="px-4">
                            <CardTitle className="pt-4 text-sm font-semibold uppercase tracking-widest">
                                Ringkasan Memo
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="px-4">
                            <dl className="divide-y">
                                {summary.map(([label, value]) => (
                                    <InfoRow
                                        key={label}
                                        label={label}
                                        value={value}
                                    />
                                ))}
                            </dl>
                        </CardContent>
                    </Card>
                </section>

                <section className="space-y-3">
                    <h2 className="text-sm font-semibold uppercase tracking-wide ">
                        Isi Memo & Instruksi
                    </h2>
                    <div className="space-y-4">
                        {contents.map(({ title, html }) => (
                            <div key={title} className="space-y-2">
                                <Card className="border-0 py-4 ring-0">
                                    <CardHeader className="px-4">
                                        <CardTitle className="pt-4 pb-0 text-sm font-semibold uppercase tracking-widest">
                                            {title}
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent
                                        className={richClass}
                                        dangerouslySetInnerHTML={{
                                            __html: html,
                                        }}
                                    />
                                </Card>
                            </div>
                        ))}
                    </div>
                </section>

                <section className="space-y-3">
                    <h2 className="text-sm font-semibold uppercase tracking-wide ">
                        Foto Memo
                    </h2>
                    <PhotoGallery photos={memo.photos} />
                </section>

                <Separator />

                <section className="space-y-3">
                    <h2 className="text-sm font-semibold uppercase tracking-wide">
                        Pratinjau Dokumen
                    </h2>
                    <iframe
                        src={preview_url}
                        title="Pratinjau memo"
                        className="h-[70vh] w-full rounded-xl border bg-white"
                    />
                </section>

                {canDecide && (
                    <div
                        role="region"
                        aria-label="Aksi persetujuan"
                        className="fixed inset-x-0 bottom-0 z-30 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:left-64"
                    >
                        <div className="mx-auto flex w-full max-w-5xl flex-row items-center gap-2 px-4 py-3 sm:justify-end lg:px-8">
                            <p className="hidden text-xs text-muted-foreground sm:mr-auto sm:block">
                                Putaran {approval.round} · Menunggu keputusan
                            </p>
                            {permissions.can_approve && (
                                <Button
                                    type="button"
                                    size="lg"
                                    onClick={() => setApproveOpen(true)}
                                    disabled={approveForm.processing}
                                    className="flex-1 sm:flex-none"
                                >
                                    <CheckCircle2
                                        className="size-4"
                                        aria-hidden
                                    />
                                    Setujui
                                </Button>
                            )}
                            {permissions.can_reject && (
                                <Button
                                    type="button"
                                    size="lg"
                                    variant="destructive"
                                    onClick={() => setRejectOpen(true)}
                                    disabled={rejectForm.processing}
                                    className="flex-1 sm:flex-none"
                                >
                                    <XCircle className="size-4" aria-hidden />
                                    Tolak
                                </Button>
                            )}
                        </div>
                    </div>
                )}

                <Dialog open={approveOpen} onOpenChange={setApproveOpen}>
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Setujui memo?</DialogTitle>
                            <DialogDescription>
                                Nomor resmi memo akan terbit dan statusnya
                                berubah menjadi Open.
                            </DialogDescription>
                        </DialogHeader>
                        <form onSubmit={approve} className="space-y-3">
                            <FieldGroup>
                                <Field data-invalid={!!approveForm.errors.note}>
                                    <FieldLabel htmlFor="approval_note">
                                        Catatan persetujuan{" "}
                                        <span className="text-xs font-normal text-muted-foreground">
                                            (opsional)
                                        </span>
                                    </FieldLabel>
                                    <Textarea
                                        id="approval_note"
                                        value={approveForm.data.note}
                                        onChange={(event) =>
                                            approveForm.setData(
                                                "note",
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Tambahkan catatan bila perlu…"
                                    />
                                    <FieldError>
                                        {approveForm.errors.note}
                                    </FieldError>
                                </Field>
                            </FieldGroup>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setApproveOpen(false)}
                                >
                                    Batal
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={approveForm.processing}
                                >
                                    {approveForm.processing
                                        ? "Memproses…"
                                        : "Setujui & terbitkan"}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                <Dialog open={rejectOpen} onOpenChange={setRejectOpen}>
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Tolak memo</DialogTitle>
                            <DialogDescription>
                                Catatan penolakan wajib diisi agar pembuat memo
                                dapat melakukan revisi.
                            </DialogDescription>
                        </DialogHeader>
                        <form onSubmit={reject} className="space-y-3">
                            <FieldGroup>
                                <Field
                                    data-invalid={
                                        !!rejectForm.errors.decision_note
                                    }
                                >
                                    <FieldLabel htmlFor="decision_note">
                                        Catatan penolakan
                                    </FieldLabel>
                                    <FieldDescription>
                                        Jelaskan bagian yang harus diperbaiki.
                                    </FieldDescription>
                                    <Textarea
                                        id="decision_note"
                                        value={rejectForm.data.decision_note}
                                        onChange={(event) =>
                                            rejectForm.setData(
                                                "decision_note",
                                                event.target.value,
                                            )
                                        }
                                        placeholder="mis. Uraian temuan belum lengkap…"
                                        aria-invalid={
                                            !!rejectForm.errors.decision_note
                                        }
                                    />
                                    <FieldError>
                                        {rejectForm.errors.decision_note}
                                    </FieldError>
                                </Field>
                            </FieldGroup>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setRejectOpen(false)}
                                >
                                    Batal
                                </Button>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={rejectForm.processing}
                                >
                                    {rejectForm.processing
                                        ? "Memproses…"
                                        : "Tolak memo"}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}
