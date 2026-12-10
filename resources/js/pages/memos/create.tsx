import { zodResolver } from "@hookform/resolvers/zod";
import { router, useHttp } from "@inertiajs/react";
import {
    ChevronDown,
    ClipboardPaste,
    Eraser,
    Loader2,
    Plus,
    Save,
    Send,
    X,
} from "lucide-react";
import { useForm } from "react-hook-form";
import { useState } from "react";
import { toast } from "sonner";

import AppLayout from "@/app/layouts/app-layout";
import { PhotoUploader } from "@/components/shared/photo-uploader";
import { RichTextEditor } from "@/components/shared/rich-text-editor";
import {
    Alert,
    AlertAction,
    AlertDescription,
    AlertTitle,
} from "@/components/ui/alert";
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
import { Checkbox } from "@/components/ui/checkbox";
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from "@/components/ui/collapsible";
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
import { Input } from "@/components/ui/input";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Separator } from "@/components/ui/separator";
import { cn } from "@/lib/utils";
import type {
    MemoAspect,
    MemoCreateInspection,
    MemoEditData,
    WorkPackageOption,
} from "@/types";

import {
    defaultValues,
    memoBodyFromInspection,
    memoSchema,
    type MemoForm,
} from "./schema";

type CreatedAspectResponse = { aspect: MemoAspect };

type MemoTextField = "body" | "instruction";

type PendingTextAction =
    | { type: "apply"; field: MemoTextField }
    | { type: "clear"; field: MemoTextField };

interface Props {
    inspection: MemoCreateInspection;
    aspects: MemoAspect[];
    work_packages: WorkPackageOption[];
    default_issuer: { name: string; position: string | null };
    cc_options: string[];
    approval_required: boolean;
    memo: MemoEditData | null;
}

export default function MemosCreate({
    inspection,
    aspects,
    work_packages,
    default_issuer,
    cc_options,
    approval_required,
    memo,
}: Props) {
    const [processing, setProcessing] = useState(false);
    const [availableAspects, setAvailableAspects] = useState(aspects);
    const [aspectDialogOpen, setAspectDialogOpen] = useState(false);
    const [approvalNoticeDismissed, setApprovalNoticeDismissed] =
        useState(false);
    const [sirSourceOpen, setSirSourceOpen] = useState(false);
    const [pendingTextAction, setPendingTextAction] =
        useState<PendingTextAction | null>(null);
    const aspectHttp = useHttp<{ name: string }, CreatedAspectResponse>({
        name: "",
    });
    const form = useForm<MemoForm>({
        resolver: zodResolver(memoSchema),
        values: defaultValues(inspection, memo, work_packages),
        mode: "onBlur",
    });
    const { errors } = form.formState;
    const selectedWorkPackageId = form.watch("work_package_id") ?? "";
    const selectedAspectIds = form.watch("aspect_ids");
    const sirDescription = inspection.description?.trim() ?? "";
    const sirInstruction = inspection.follow_up?.trim() ?? "";
    const sirBody = memoBodyFromInspection(inspection);
    const hasSirSource = sirDescription !== "" || sirInstruction !== "";

    function applySirText(field: MemoTextField) {
        const source = field === "body" ? sirBody : sirInstruction;

        if (source === "") {
            toast.error("Teks sumber dari SIR tidak tersedia.");
            return;
        }

        const current = form.getValues(field);

        if (current.trim() !== "" && current !== source) {
            setPendingTextAction({ type: "apply", field });
            return;
        }

        writeField(field, source);
        toast.success(
            field === "body"
                ? "Isi pesan diisi ulang dari uraian SIR."
                : "Instruksi diisi ulang dari tindak lanjut SIR.",
        );
    }

    function clearField(field: MemoTextField) {
        if (form.getValues(field).trim() === "") {
            return;
        }

        setPendingTextAction({ type: "clear", field });
    }

    function writeField(field: MemoTextField, value: string) {
        form.setValue(field, value, {
            shouldDirty: true,
            shouldValidate: true,
        });
    }

    function confirmPendingTextAction() {
        if (pendingTextAction === null) {
            return;
        }

        const { type, field } = pendingTextAction;

        if (type === "apply") {
            writeField(field, field === "body" ? sirBody : sirInstruction);
            toast.success(
                field === "body"
                    ? "Isi pesan diisi ulang dari uraian SIR."
                    : "Instruksi diisi ulang dari tindak lanjut SIR.",
            );
        } else {
            writeField(field, "");
        }

        setPendingTextAction(null);
    }

    const pendingFieldLabel =
        pendingTextAction?.field === "instruction" ? "instruksi" : "isi pesan";
    const pendingIsClear = pendingTextAction?.type === "clear";

    function handleWorkPackageChange(value: string | null) {
        const isOther = value === null || value === "__other";
        const selected = work_packages.find(
            (item) => String(item.id) === value,
        );

        form.setValue("work_package_id", isOther ? "" : (value ?? ""), {
            shouldDirty: true,
        });
        form.setValue(
            "work_name",
            selected?.name ?? inspection.work_name ?? "",
            { shouldDirty: true },
        );

        if (selected?.contractor) {
            form.setValue("addressee", selected.contractor, {
                shouldDirty: true,
            });
        }
        if (selected?.attention_to) {
            form.setValue("attention_to", selected.attention_to, {
                shouldDirty: true,
            });
        }
        form.clearErrors(["work_package_id", "work_name"]);
    }

    function persist(values: MemoForm, intent: "draft" | "submit") {
        const formData = new FormData();

        if (memo !== null) {
            formData.append("_method", "put");
        }

        formData.append("intent", intent);
        values.aspect_ids.forEach((id, index) =>
            formData.append(`aspect_ids[${index}]`, id),
        );
        formData.append("addressee", values.addressee);
        formData.append("attention_to", values.attention_to ?? "");
        formData.append("work_package_id", values.work_package_id ?? "");
        formData.append(
            "work_name_needs_review",
            values.work_package_id ? "0" : "1",
        );
        formData.append("work_name", values.work_name ?? "");
        formData.append("work_area", values.work_area);
        formData.append("body", values.body);
        formData.append("instruction", values.instruction);
        values.cc.forEach((value, index) =>
            formData.append(`cc[${index}]`, value),
        );
        formData.append("deadline_days", String(values.deadline_days));

        if (memo === null) {
            formData.append("inspection_id", values.inspection_id);
            formData.append("issued_at", values.issued_at);
            values.source_photo_ids.forEach((id, index) =>
                formData.append(`source_photo_ids[${index}]`, String(id)),
            );
            values.photos.forEach((file, index) =>
                formData.append(`photos[${index}]`, file),
            );
            values.captions.forEach((caption, index) =>
                formData.append(`captions[${index}]`, caption ?? ""),
            );
        }

        const options = {
            forceFormData: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onError: (errorMap: Record<string, string>) => {
                Object.entries(errorMap).forEach(([key, message]) => {
                    form.setError(key as keyof MemoForm, {
                        message: String(message),
                    });
                });
            },
        };

        if (memo !== null) {
            router.post(route("memos.update", memo.id), formData, options);
        } else {
            router.post(route("memos.store"), formData, options);
        }
    }

    const submit = form.handleSubmit((values) => persist(values, "draft"));
    const submitForApproval = form.handleSubmit((values) =>
        persist(values, "submit"),
    );

    const sourceIds = form.watch("source_photo_ids");
    const selectedCc = form.watch("cc");

    function toggleSourcePhoto(photoId: number, checked: boolean) {
        const next = checked
            ? [...new Set([...sourceIds, photoId])].sort((a, b) => a - b)
            : sourceIds.filter((id) => id !== photoId);

        form.setValue("source_photo_ids", next, { shouldValidate: true });
    }

    function toggleAspect(aspectId: number, checked: boolean) {
        const value = String(aspectId);
        const next = checked
            ? [...new Set([...selectedAspectIds, value])].sort(
                  (a, b) => Number(a) - Number(b),
              )
            : selectedAspectIds.filter((id) => id !== value);

        form.setValue("aspect_ids", next, { shouldValidate: true });
    }

    function toggleCc(option: string, checked: boolean) {
        const next = checked
            ? [...new Set([...selectedCc, option])]
            : selectedCc.filter((value) => value !== option);

        form.setValue("cc", next, { shouldValidate: true });
    }

    function submitAspect(event: React.FormEvent) {
        event.preventDefault();

        aspectHttp.post(route("memos.aspects.store"), {
            onSuccess: (response) => {
                const created = response?.aspect;

                if (!created) {
                    return;
                }

                setAvailableAspects((current) =>
                    [...current, created].sort((a, b) =>
                        a.name.localeCompare(b.name),
                    ),
                );
                form.setValue(
                    "aspect_ids",
                    [
                        ...new Set([
                            ...form.getValues("aspect_ids"),
                            String(created.id),
                        ]),
                    ].sort((a, b) => Number(a) - Number(b)),
                    { shouldValidate: true },
                );
                setAspectDialogOpen(false);
                aspectHttp.reset();
                aspectHttp.clearErrors();
            },
        });
    }

    return (
        <AppLayout
            title={memo ? "Revisi Memo" : "Buat Memo"}
            description={
                approval_required
                    ? "Memo melalui proses persetujuan sebelum diterbitkan."
                    : "Memo langsung diterbitkan tanpa proses persetujuan."
            }
            backHref={
                memo ? route("memos.show", memo.id) : route("memos.index")
            }
            actions={
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    onClick={() =>
                        router.visit(
                            memo
                                ? route("memos.show", memo.id)
                                : route("memos.index"),
                        )
                    }
                    disabled={processing}
                >
                    <X className="size-5" aria-hidden />
                </Button>
            }
        >
            <form onSubmit={submit} noValidate>
                <FieldGroup>
                    {approval_required && !approvalNoticeDismissed && (
                        <Alert variant="info">
                            <AlertTitle>Persetujuan proyek aktif</AlertTitle>
                            <AlertDescription>
                                Memo akan disimpan sebagai draft sampai diajukan
                                dan disetujui oleh Kepala Proyek.
                            </AlertDescription>
                            <AlertAction>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Tutup pemberitahuan persetujuan"
                                    onClick={() =>
                                        setApprovalNoticeDismissed(true)
                                    }
                                >
                                    <X className="size-4" aria-hidden />
                                </Button>
                            </AlertAction>
                        </Alert>
                    )}

                    <Alert>
                        <AlertTitle className="flex flex-wrap items-center gap-2">
                            <span className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Sumber SIR
                            </span>
                            <Badge variant="secondary">
                                {inspection.document_number}
                            </Badge>
                        </AlertTitle>
                        <AlertDescription className="space-y-1">
                            <div className="text-sm font-medium text-foreground">
                                {inspection.work_name ?? "Tanpa nama pekerjaan"}
                            </div>
                            <div className="text-xs">
                                {inspection.work_area}
                            </div>
                            <div className="text-xs">
                                {default_issuer.name}
                                {default_issuer.position
                                    ? ` · ${default_issuer.position}`
                                    : ""}
                            </div>
                        </AlertDescription>
                    </Alert>

                    <Field data-invalid={!!errors.aspect_ids}>
                        <FieldLabel>
                            Aspek Memo{" "}
                            <span className="text-destructive" aria-hidden>
                                *
                            </span>
                        </FieldLabel>
                        <div className="rounded-lg bg-card border p-3">
                            {availableAspects.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada aspek. Tambah aspek baru.
                                </p>
                            ) : (
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {availableAspects.map((aspect) => (
                                        <label
                                            key={aspect.id}
                                            className="flex cursor-pointer items-center gap-2 text-sm"
                                        >
                                            <Checkbox
                                                checked={selectedAspectIds.includes(
                                                    String(aspect.id),
                                                )}
                                                onCheckedChange={(checked) =>
                                                    toggleAspect(
                                                        aspect.id,
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            <span>{aspect.name}</span>
                                        </label>
                                    ))}
                                </div>
                            )}
                            <Button
                                type="button"
                                size="lg"
                                className="mt-3 w-full"
                                onClick={() => setAspectDialogOpen(true)}
                            >
                                <Plus className="size-4" aria-hidden />
                                Tambah Aspek Memo
                            </Button>
                        </div>
                        <FieldDescription>
                            Pilih satu atau lebih aspek memo.
                        </FieldDescription>
                        <FieldError>{errors.aspect_ids?.message}</FieldError>
                    </Field>

                    <Dialog
                        open={aspectDialogOpen}
                        onOpenChange={setAspectDialogOpen}
                    >
                        <DialogContent className="sm:max-w-md">
                            <DialogHeader>
                                <DialogTitle>Tambah Aspek Memo</DialogTitle>
                                <DialogDescription>
                                    Aspek baru langsung menjadi pilihan pada
                                    memo ini.
                                </DialogDescription>
                            </DialogHeader>
                            <form
                                onSubmit={submitAspect}
                                className="space-y-3"
                                noValidate
                            >
                                <Field data-invalid={!!aspectHttp.errors.name}>
                                    <FieldLabel htmlFor="new_aspect_name">
                                        Nama aspek
                                    </FieldLabel>
                                    <Input
                                        id="new_aspect_name"
                                        placeholder="mis. Metode"
                                        value={aspectHttp.data.name}
                                        onChange={(event) =>
                                            aspectHttp.setData(
                                                "name",
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={!!aspectHttp.errors.name}
                                    />
                                    <FieldError>
                                        {aspectHttp.errors.name}
                                    </FieldError>
                                </Field>
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            setAspectDialogOpen(false);
                                            aspectHttp.reset();
                                            aspectHttp.clearErrors();
                                        }}
                                    >
                                        Batal
                                    </Button>
                                    <Button
                                        type="submit"
                                        disabled={
                                            aspectHttp.processing ||
                                            aspectHttp.data.name.trim() === ""
                                        }
                                    >
                                        {aspectHttp.processing && (
                                            <Loader2
                                                className="size-4 animate-spin"
                                                aria-hidden
                                            />
                                        )}
                                        Simpan Aspek
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>

                    <Field data-invalid={!!errors.work_package_id}>
                        <FieldLabel htmlFor="work_package_id">
                            Paket Pekerjaan
                        </FieldLabel>
                        <Select
                            items={[
                                {
                                    value: "__other",
                                    label: "Lainnya (teks bebas)",
                                },
                                ...work_packages.map((item) => ({
                                    value: String(item.id),
                                    label: item.name,
                                })),
                            ]}
                            value={selectedWorkPackageId || "__other"}
                            onValueChange={handleWorkPackageChange}
                        >
                            <SelectTrigger
                                id="work_package_id"
                                className="bg-card"
                            >
                                <SelectValue placeholder="Pilih paket pekerjaan" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__other">
                                    Lainnya (teks bebas)
                                </SelectItem>
                                {work_packages.map((item) => (
                                    <SelectItem
                                        key={item.id}
                                        value={String(item.id)}
                                    >
                                        {item.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <FieldDescription>
                            Memilih paket mengisi otomatis Kepada Yth,
                            Perhatian, dan nama pekerjaan.
                        </FieldDescription>
                        <FieldError>
                            {errors.work_package_id?.message}
                        </FieldError>
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field data-invalid={!!errors.addressee}>
                            <FieldLabel htmlFor="addressee">
                                Kepada Yth{" "}
                                <span className="text-destructive" aria-hidden>
                                    *
                                </span>
                            </FieldLabel>
                            <Input
                                id="addressee"
                                className="bg-card"
                                placeholder="mis. PT XYZ / Site Manager"
                                aria-invalid={!!errors.addressee}
                                {...form.register("addressee")}
                            />
                            <FieldError>{errors.addressee?.message}</FieldError>
                        </Field>

                        <Field data-invalid={!!errors.attention_to}>
                            <FieldLabel htmlFor="attention_to">
                                Perhatian{" "}
                                <span className="text-xs font-normal text-muted-foreground">
                                    (opsional)
                                </span>
                            </FieldLabel>
                            <Input
                                id="attention_to"
                                className="bg-card"
                                placeholder="mis. Manager Konstruksi"
                                aria-invalid={!!errors.attention_to}
                                {...form.register("attention_to")}
                            />
                            <FieldError>
                                {errors.attention_to?.message}
                            </FieldError>
                        </Field>

                        <Field data-invalid={!!errors.work_name}>
                            <FieldLabel htmlFor="work_name">
                                Nama Pekerjaan
                                {selectedWorkPackageId === "" && (
                                    <span
                                        className="text-destructive"
                                        aria-hidden
                                    >
                                        *
                                    </span>
                                )}
                            </FieldLabel>
                            <Input
                                id="work_name"
                                readOnly={selectedWorkPackageId !== ""}
                                className={
                                    selectedWorkPackageId !== ""
                                        ? "bg-card"
                                        : "bg-muted"
                                }
                                aria-invalid={!!errors.work_name}
                                {...form.register("work_name")}
                            />
                            <FieldDescription>
                                {selectedWorkPackageId === ""
                                    ? "Wajib diisi saat memilih Lainnya; akan ditandai perlu ditinjau."
                                    : "Diisi otomatis dari paket pekerjaan."}
                            </FieldDescription>
                            <FieldError>{errors.work_name?.message}</FieldError>
                        </Field>

                        <Field data-invalid={!!errors.work_area}>
                            <FieldLabel htmlFor="work_area">
                                Area Pekerjaan{" "}
                                <span className="text-destructive" aria-hidden>
                                    *
                                </span>
                            </FieldLabel>
                            <Input
                                id="work_area"
                                className="bg-card"
                                aria-invalid={!!errors.work_area}
                                {...form.register("work_area")}
                            />
                            <FieldError>{errors.work_area?.message}</FieldError>
                        </Field>

                        <Field data-invalid={!!errors.issued_at}>
                            <FieldLabel htmlFor="issued_at">
                                {approval_required
                                    ? "Rencana Tanggal Terbit"
                                    : "Tanggal Dikeluarkan"}{" "}
                                <span className="text-destructive" aria-hidden>
                                    *
                                </span>
                            </FieldLabel>
                            {approval_required && (
                                <FieldDescription>
                                    Tanggal dan nomor final dibuat saat memo
                                    disetujui.
                                </FieldDescription>
                            )}
                            <Input
                                id="issued_at"
                                type="date"
                                className="bg-card"
                                aria-invalid={!!errors.issued_at}
                                {...form.register("issued_at")}
                            />
                            <FieldError>{errors.issued_at?.message}</FieldError>
                        </Field>

                        <Field data-invalid={!!errors.deadline_days}>
                            <FieldLabel htmlFor="deadline_days">
                                Batas Tindak Lanjut (hari){" "}
                                <span className="text-destructive" aria-hidden>
                                    *
                                </span>
                            </FieldLabel>
                            <Input
                                id="deadline_days"
                                className="bg-card"
                                type="number"
                                min={1}
                                max={365}
                                aria-invalid={!!errors.deadline_days}
                                {...form.register("deadline_days", {
                                    valueAsNumber: true,
                                })}
                            />
                            <FieldError>
                                {errors.deadline_days?.message}
                            </FieldError>
                        </Field>
                    </div>

                    {hasSirSource && (
                        <Collapsible
                            open={sirSourceOpen}
                            onOpenChange={setSirSourceOpen}
                            className="rounded-xl border bg-card"
                        >
                            <CollapsibleTrigger className="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl p-4 text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                                <span className="block">
                                    <span className="block text-sm font-medium">
                                        Teks sumber dari SIR
                                    </span>
                                    <span className="mt-1 block text-xs text-muted-foreground">
                                        {sirSourceOpen
                                            ? "Sembunyikan uraian dan tindak lanjut SIR."
                                            : "Tampilkan uraian dan tindak lanjut SIR sebagai referensi."}
                                    </span>
                                </span>
                                <ChevronDown
                                    className={cn(
                                        "size-4 shrink-0 text-muted-foreground transition-transform",
                                        sirSourceOpen && "rotate-180",
                                    )}
                                    aria-hidden
                                />
                            </CollapsibleTrigger>
                            <CollapsibleContent className="px-4 pb-4">
                                <p className="text-xs text-muted-foreground">
                                    Jadikan referensi, lalu tulis ulang isi memo
                                    agar kalimatnya mengalir. Tombol salin akan
                                    mengganti isian yang sudah ada.
                                </p>
                                <div className="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div className="min-w-0 rounded-lg bg-muted p-3">
                                        <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                            Uraian temuan
                                        </p>
                                        {sirDescription === "" ? (
                                            <p className="mt-2 text-sm text-muted-foreground">
                                                Tidak ada uraian pada SIR.
                                            </p>
                                        ) : (
                                            <div
                                                className="rich-content mt-2 max-h-[min(18rem,45vh)] overflow-y-auto overscroll-contain wrap-break-word pr-1 text-sm leading-relaxed text-muted-foreground"
                                                dangerouslySetInnerHTML={{
                                                    __html: inspection.description,
                                                }}
                                            />
                                        )}
                                        <Button
                                            type="button"
                                            size="sm"
                                            className="mt-3"
                                            disabled={sirBody === ""}
                                            onClick={() => applySirText("body")}
                                        >
                                            <ClipboardPaste
                                                className="size-3"
                                                aria-hidden
                                            />
                                            Gunakan di isi pesan
                                        </Button>
                                    </div>

                                    <div className="min-w-0 rounded-lg border bg-muted p-3">
                                        <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                            Tindak lanjut
                                        </p>
                                        {sirInstruction === "" ? (
                                            <p className="mt-2 text-sm text-muted-foreground">
                                                Tidak ada tindak lanjut pada
                                                SIR.
                                            </p>
                                        ) : (
                                            <div
                                                className="rich-content mt-2 max-h-[min(18rem,45vh)] overflow-y-auto overscroll-contain wrap-break-word pr-1 text-sm leading-relaxed text-muted-foreground"
                                                dangerouslySetInnerHTML={{
                                                    __html:
                                                        inspection.follow_up ??
                                                        "",
                                                }}
                                            />
                                        )}
                                        <Button
                                            type="button"
                                            size="sm"
                                            className="mt-3"
                                            disabled={sirInstruction === ""}
                                            onClick={() =>
                                                applySirText("instruction")
                                            }
                                        >
                                            <ClipboardPaste
                                                className="size-3"
                                                aria-hidden
                                            />
                                            Gunakan di instruksi
                                        </Button>
                                    </div>
                                </div>
                            </CollapsibleContent>
                        </Collapsible>
                    )}

                    <Field data-invalid={!!errors.body}>
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <FieldLabel htmlFor="body">
                                Isi Pesan Memo{" "}
                                <span className="text-destructive" aria-hidden>
                                    *
                                </span>
                            </FieldLabel>
                            <Button
                                type="button"
                                variant="ghost"
                                size="xs"
                                onClick={() => clearField("body")}
                            >
                                <Eraser className="size-3" aria-hidden />
                                Kosongkan
                            </Button>
                        </div>
                        <FieldDescription>
                            {memo
                                ? "Perbaiki isi pesan agar kalimatnya mengalir. Anda juga dapat menyalin ulang teks dari SIR di atas."
                                : "Teks awal diambil dari uraian SIR sebagai kalimat pembuka surat. Anda bebas menulis ulang; gunakan panel teks sumber di atas untuk menyalin ulang."}
                        </FieldDescription>
                        <RichTextEditor
                            value={form.watch("body")}
                            onChange={(html) =>
                                form.setValue("body", html, {
                                    shouldValidate: true,
                                })
                            }
                            invalid={!!errors.body}
                            placeholder="Tulis isi pesan memo…"
                        />
                        <FieldError>{errors.body?.message}</FieldError>
                    </Field>

                    <Field data-invalid={!!errors.instruction}>
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <FieldLabel htmlFor="instruction">
                                Instruksi untuk Kontraktor{" "}
                                <span className="text-destructive" aria-hidden>
                                    *
                                </span>
                            </FieldLabel>
                            <Button
                                type="button"
                                variant="ghost"
                                size="xs"
                                onClick={() => clearField("instruction")}
                            >
                                <Eraser className="size-3" aria-hidden />
                                Kosongkan
                            </Button>
                        </div>
                        <FieldDescription>
                            Teks awal diambil dari tindak lanjut SIR. Anda bebas
                            menulis ulang agar instruksinya jelas.
                        </FieldDescription>
                        <RichTextEditor
                            value={form.watch("instruction")}
                            onChange={(html) =>
                                form.setValue("instruction", html, {
                                    shouldValidate: true,
                                })
                            }
                            invalid={!!errors.instruction}
                            placeholder="Tuliskan instruksi perbaikan…"
                            minHeight={120}
                        />
                        <FieldError>{errors.instruction?.message}</FieldError>
                    </Field>

                    <Field data-invalid={!!errors.cc}>
                        <FieldLabel>Tembusan (opsional)</FieldLabel>
                        <div className="flex flex-wrap gap-2">
                            {cc_options.map((option) => (
                                <label
                                    key={option}
                                    className={cn(
                                        "inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border px-3 text-sm",
                                        selectedCc.includes(option)
                                            ? "border-primary bg-white text-primary"
                                            : "bg-background text-foreground ",
                                    )}
                                >
                                    <Checkbox
                                        checked={selectedCc.includes(option)}
                                        onCheckedChange={(checked) =>
                                            toggleCc(option, checked === true)
                                        }
                                    />
                                    {option}
                                </label>
                            ))}
                        </div>
                        <FieldError>{errors.cc?.message}</FieldError>
                    </Field>

                    <Separator />

                    {!memo && (
                        <Field data-invalid={!!errors.source_photo_ids}>
                            <FieldLabel>Foto dari SIR</FieldLabel>
                            <FieldDescription>
                                Pilih foto dokumentasi dari SIR yang ingin
                                disertakan. Berkas tidak disalin.
                            </FieldDescription>
                            {inspection.photos.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Tidak ada foto pada SIR ini.
                                </p>
                            ) : (
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    {inspection.photos.map((photo) => {
                                        const checked = sourceIds.includes(
                                            photo.id,
                                        );

                                        return (
                                            <label
                                                key={photo.id}
                                                className={cn(
                                                    "relative block cursor-pointer overflow-hidden rounded-xl border-2",
                                                    checked
                                                        ? "border-primary"
                                                        : "border-transparent",
                                                )}
                                            >
                                                <img
                                                    src={photo.url}
                                                    alt={
                                                        photo.caption ??
                                                        photo.original_name ??
                                                        "Foto SIR"
                                                    }
                                                    className="aspect-square w-full object-cover"
                                                />
                                                <span className="absolute left-2 top-2 rounded-full bg-background/90 p-1.5">
                                                    <Checkbox
                                                        checked={checked}
                                                        onCheckedChange={(
                                                            value,
                                                        ) =>
                                                            toggleSourcePhoto(
                                                                photo.id,
                                                                value === true,
                                                            )
                                                        }
                                                    />
                                                </span>
                                                {photo.caption && (
                                                    <span className="block truncate p-2 text-xs text-muted-foreground">
                                                        {photo.caption}
                                                    </span>
                                                )}
                                            </label>
                                        );
                                    })}
                                </div>
                            )}
                            <FieldError>
                                {errors.source_photo_ids?.message}
                            </FieldError>
                        </Field>
                    )}

                    {memo && memo.photos.length > 0 && (
                        <Field>
                            <FieldLabel>Foto Sudah Terlampir</FieldLabel>
                            <FieldDescription>
                                Foto lama tetap dipertahankan dan tidak dapat
                                dihapus dari form revisi.
                            </FieldDescription>
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                {memo.photos.map((photo) => (
                                    <figure
                                        key={photo.id}
                                        className="overflow-hidden rounded-xl border"
                                    >
                                        <img
                                            src={photo.url}
                                            alt={
                                                photo.caption ??
                                                photo.original_name ??
                                                "Foto memo"
                                            }
                                            className="aspect-square w-full object-cover"
                                        />
                                        <figcaption className="truncate p-2 text-xs text-muted-foreground">
                                            {photo.from_sir
                                                ? "Dari SIR · "
                                                : ""}
                                            {photo.caption ??
                                                photo.original_name ??
                                                "Foto memo"}
                                        </figcaption>
                                    </figure>
                                ))}
                            </div>
                        </Field>
                    )}

                    {!memo && (
                        <Field data-invalid={!!errors.photos}>
                            <FieldLabel>
                                Foto Tambahan{" "}
                                <span className="text-xs font-normal text-muted-foreground">
                                    (opsional, maksimal 5)
                                </span>
                            </FieldLabel>
                            <PhotoUploader
                                value={form.watch("photos")}
                                onChange={(files) =>
                                    form.setValue("photos", files, {
                                        shouldValidate: true,
                                    })
                                }
                                captions={form.watch("captions")}
                                onCaptionsChange={(captions) =>
                                    form.setValue("captions", captions)
                                }
                            />
                            <FieldError>{errors.photos?.message}</FieldError>
                        </Field>
                    )}

                    <input type="hidden" {...form.register("inspection_id")} />
                </FieldGroup>

                <div className="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <Button
                        type="button"
                        variant="destructive"
                        className="h-12 w-full text-base sm:w-auto sm:px-8"
                        onClick={() =>
                            router.visit(
                                memo
                                    ? route("memos.show", memo.id)
                                    : route("memos.index"),
                            )
                        }
                        disabled={processing}
                    >
                        Batal
                    </Button>

                    {approval_required ? (
                        <>
                            <Button
                                type="submit"
                                variant="warning"
                                className="h-12 w-full sm:w-auto sm:px-8"
                                disabled={processing}
                            >
                                <Save className="size-5" aria-hidden />
                                {memo ? "Simpan perubahan" : "Simpan draft"}
                            </Button>
                            <Button
                                type="button"
                                className="h-12 w-full text-base sm:w-auto sm:px-8"
                                disabled={processing}
                                onClick={() => submitForApproval()}
                            >
                                <Send className="size-5" aria-hidden />
                                Ajukan persetujuan
                            </Button>
                        </>
                    ) : (
                        <Button
                            type="submit"
                            className="h-12 w-full text-base sm:w-auto sm:px-8"
                            disabled={processing}
                        >
                            {processing ? (
                                <Loader2
                                    className="size-5 animate-spin"
                                    aria-hidden
                                />
                            ) : (
                                <Save className="size-5" aria-hidden />
                            )}
                            {processing ? "Menyimpan…" : "Simpan Memo"}
                        </Button>
                    )}
                </div>
            </form>

            <AlertDialog
                open={pendingTextAction !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingTextAction(null);
                    }
                }}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {pendingIsClear
                                ? "Kosongkan isian?"
                                : "Ganti dengan teks dari SIR?"}
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            {pendingIsClear
                                ? `Teks ${pendingFieldLabel} akan dikosongkan. Anda dapat menulis ulang secara manual.`
                                : `Teks ${pendingFieldLabel} yang sudah Anda tulis akan diganti dengan teks dari SIR.`}
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            type="button"
                            variant={pendingIsClear ? "destructive" : "default"}
                            onClick={confirmPendingTextAction}
                        >
                            {pendingIsClear ? "Ya, kosongkan" : "Ya, ganti"}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
