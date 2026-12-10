import { zodResolver } from "@hookform/resolvers/zod";
import { router, useHttp, usePage } from "@inertiajs/react";
import {
    CloudOff,
    FilePenIcon,
    FilePenLine,
    Loader2,
    Plus,
    Save,
    X,
} from "lucide-react";
import { useForm } from "react-hook-form";
import { useEffect, useState } from "react";
import { toast } from "sonner";

import AppLayout from "@/app/layouts/app-layout";
import { DateTimePicker } from "@/components/shared/date-time-picker";
import { PhotoUploader } from "@/components/shared/photo-uploader";
import { RichTextEditor } from "@/components/shared/rich-text-editor";
import { Button } from "@/components/ui/button";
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
import {
    deserializeOfflineFindingDraft,
    getOfflineFindingDraft,
    isBrowserOnline,
    removeOfflineFindingDraft,
    serializeOfflineFindingDraft,
    upsertOfflineFindingDraft,
    type OfflineFindingDraft,
} from "@/lib/offline-drafts";
import type {
    InspectionCategory,
    InspectionGroupOption,
    WorkAreaOption,
    WorkPackageOption,
} from "@/types";

import { defaultValues, findingSchema, type FindingForm } from "./schema";

type CreatedWorkPackageResponse = { work_package: WorkPackageOption };
type CreatedWorkAreaResponse = { work_area: WorkAreaOption };

interface Props {
    categories: InspectionCategory[];
    groups: InspectionGroupOption[];
    work_packages: WorkPackageOption[];
    work_areas: WorkAreaOption[];
    default_inspector: { name: string; position: string | null };
}

export default function FindingsCreate({
    categories,
    groups,
    work_packages,
    work_areas,
    default_inspector,
}: Props) {
    const page = usePage();
    const draftId = new URLSearchParams(page.url.split("?")[1] ?? "").get(
        "draft",
    );
    const [availableWorkPackages, setAvailableWorkPackages] =
        useState(work_packages);
    const [availableWorkAreas, setAvailableWorkAreas] = useState(work_areas);
    const [workPackageDialogOpen, setWorkPackageDialogOpen] = useState(false);
    const [workAreaDialogOpen, setWorkAreaDialogOpen] = useState(false);
    const [isOnline, setIsOnline] = useState(isBrowserOnline());
    const [isSavingDraft, setIsSavingDraft] = useState(false);
    const [draft, setDraft] = useState<OfflineFindingDraft | null>(null);
    const workPackageHttp = useHttp<
        { name: string },
        CreatedWorkPackageResponse
    >({
        name: "",
    });
    const workAreaHttp = useHttp<{ name: string }, CreatedWorkAreaResponse>({
        name: "",
    });
    const form = useForm<FindingForm>({
        resolver: zodResolver(findingSchema),
        defaultValues: defaultValues(default_inspector, groups),
        mode: "onBlur",
    });

    const { errors, isSubmitting } = form.formState;

    useEffect(() => {
        const sync = () => setIsOnline(isBrowserOnline());

        sync();
        window.addEventListener("online", sync);
        window.addEventListener("offline", sync);

        return () => {
            window.removeEventListener("online", sync);
            window.removeEventListener("offline", sync);
        };
    }, []);

    useEffect(() => {
        if (!draftId) {
            return;
        }

        const stored = getOfflineFindingDraft(draftId);

        if (!stored) {
            toast.error("Draft tidak ditemukan di perangkat ini.");

            return;
        }

        void (async () => {
            try {
                const restored = await deserializeOfflineFindingDraft(stored);

                form.reset(restored as FindingForm);
                setDraft(stored);
                toast.success(
                    stored.queued
                        ? "Draft antrean dimuat. Periksa sebelum mengirim."
                        : "Draft dimuat.",
                );
            } catch {
                toast.error("Gagal memuat draft dari perangkat.");
            }
        })();
    }, [draftId, form]);

    function buildFormData(values: FindingForm): FormData {
        const formData = new FormData();

        formData.append("group_id", values.group_id);
        formData.append("category_id", values.category_id);
        formData.append("inspector_name", values.inspector_name);
        formData.append("inspector_position", values.inspector_position ?? "");
        formData.append("inspected_at", values.inspected_at);
        formData.append("work_package_id", values.work_package_id);
        formData.append("work_area_id", values.work_area_id);
        formData.append("description", values.description);
        formData.append("follow_up", values.follow_up ?? "");

        values.photos.forEach((file, index) => {
            formData.append(`photos[${index}]`, file);
        });
        (values.captions ?? []).forEach((caption, index) => {
            formData.append(`captions[${index}]`, caption ?? "");
        });

        return formData;
    }

    async function saveDraft(): Promise<void> {
        setIsSavingDraft(true);

        try {
            const saved = await serializeOfflineFindingDraft(form.getValues(), {
                id: draft?.id,
                queued: false,
            });
            const stored = upsertOfflineFindingDraft(saved);

            setDraft(saved);
            if (stored) {
                toast.success("Draft tersimpan di perangkat ini.");

                if (isBrowserOnline()) {
                    router.visit(route("findings.index"));
                }
            } else {
                toast.error(
                    "Penyimpanan penuh. Hapus draft lama atau kurangi foto.",
                );
            }
        } catch {
            toast.error("Gagal menyimpan draft di perangkat.");
        } finally {
            setIsSavingDraft(false);
        }
    }

    const submit = form.handleSubmit(async (values) => {
        if (!isBrowserOnline()) {
            try {
                const saved = await serializeOfflineFindingDraft(values, {
                    id: draft?.id,
                    queued: true,
                });
                const stored = upsertOfflineFindingDraft(saved);

                setDraft(saved);
                if (stored) {
                    toast.success("SIR masuk antrean kirim di perangkat ini.");
                } else {
                    toast.error(
                        "Penyimpanan penuh. Hapus draft lama atau kurangi foto.",
                    );
                }
            } catch {
                toast.error("Gagal menyimpan SIR di perangkat.");
            }

            return;
        }

        router.post(route("findings.store"), buildFormData(values), {
            forceFormData: true,
            onSuccess: () => {
                if (draft) {
                    removeOfflineFindingDraft(draft.id);
                }

                setDraft(null);
            },
            onError: (errs) => {
                Object.entries(errs).forEach(([key, msg]) => {
                    form.setError(key as keyof FindingForm, {
                        message: String(msg),
                    });
                });
            },
        });
    });

    function submitWorkPackage(event: React.FormEvent) {
        event.preventDefault();

        workPackageHttp.post(route("findings.work-packages.store"), {
            onSuccess: (response) => {
                const created = response?.work_package;

                if (!created) {
                    return;
                }

                setAvailableWorkPackages((current) =>
                    [...current, created].sort((a, b) =>
                        a.name.localeCompare(b.name),
                    ),
                );
                form.setValue("work_package_id", String(created.id), {
                    shouldValidate: true,
                });
                setWorkPackageDialogOpen(false);
                workPackageHttp.reset();
                workPackageHttp.clearErrors();
            },
        });
    }

    function submitWorkArea(event: React.FormEvent) {
        event.preventDefault();

        workAreaHttp.post(route("findings.work-areas.store"), {
            onSuccess: (response) => {
                const created = response?.work_area;

                if (!created) {
                    return;
                }

                setAvailableWorkAreas((current) =>
                    [...current, created].sort((a, b) =>
                        a.name.localeCompare(b.name),
                    ),
                );
                form.setValue("work_area_id", String(created.id), {
                    shouldValidate: true,
                });
                setWorkAreaDialogOpen(false);
                workAreaHttp.reset();
                workAreaHttp.clearErrors();
            },
        });
    }

    return (
        <AppLayout
            title="Buat SIR"
            backHref={route("findings.index")}
            actions={
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    onClick={() => router.visit(route("findings.index"))}
                    disabled={isSubmitting || isSavingDraft}
                >
                    <X className="size-5" aria-hidden />
                </Button>
            }
        >
            {!isOnline && (
                <div className="mb-4 flex items-start gap-2 rounded-xl border bg-warning/10 p-3 text-sm text-warning">
                    <CloudOff className="mt-0.5 size-4 shrink-0" aria-hidden />
                    Offline. SIR akan masuk antrean kirim di perangkat ini.
                </div>
            )}
            <form id="finding-form" onSubmit={submit} noValidate>
                <FieldGroup>
                    {/* ── Informasi SIR ──────────────────────── */}
                    {groups.length > 1 && (
                        <Field data-invalid={!!errors.group_id}>
                            <FieldLabel htmlFor="group_id">
                                Kelompok SIR{" "}
                                <span className="text-destructive" aria-hidden>
                                    *
                                </span>
                            </FieldLabel>
                            <Select
                                items={groups.map((group) => ({
                                    value: String(group.id),
                                    label: group.name,
                                }))}
                                value={form.watch("group_id")}
                                onValueChange={(value) =>
                                    form.setValue("group_id", value ?? "", {
                                        shouldValidate: true,
                                    })
                                }
                            >
                                <SelectTrigger
                                    id="group_id"
                                    className="w-full"
                                    aria-invalid={!!errors.group_id}
                                >
                                    <SelectValue placeholder="Pilih kelompok…" />
                                </SelectTrigger>
                                <SelectContent>
                                    {groups.map((group) => (
                                        <SelectItem
                                            key={group.id}
                                            value={String(group.id)}
                                        >
                                            {group.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <FieldError>{errors.group_id?.message}</FieldError>
                        </Field>
                    )}

                    <Field data-invalid={!!errors.category_id}>
                        <FieldLabel htmlFor="category_id">
                            Kategori{" "}
                            <span className="text-destructive" aria-hidden>
                                *
                            </span>
                        </FieldLabel>
                        <Select
                            items={categories.map((cat) => ({
                                value: String(cat.id),
                                label: cat.name,
                            }))}
                            value={form.watch("category_id")}
                            onValueChange={(v) =>
                                form.setValue("category_id", v ?? "", {
                                    shouldValidate: true,
                                })
                            }
                        >
                            <SelectTrigger
                                id="category_id"
                                className="w-full"
                                aria-invalid={!!errors.category_id}
                            >
                                <SelectValue placeholder="Pilih kategori…" />
                            </SelectTrigger>
                            <SelectContent>
                                {categories.map((cat) => (
                                    <SelectItem
                                        key={cat.id}
                                        value={String(cat.id)}
                                    >
                                        {cat.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <FieldError>{errors.category_id?.message}</FieldError>
                    </Field>

                    <Field data-invalid={!!errors.inspected_at}>
                        <FieldLabel htmlFor="inspected_at">
                            Tanggal & Waktu{" "}
                            <span className="text-destructive" aria-hidden>
                                *
                            </span>
                        </FieldLabel>
                        <DateTimePicker
                            id="inspected_at"
                            value={form.watch("inspected_at")}
                            onValueChange={(v) =>
                                form.setValue("inspected_at", v ?? "", {
                                    shouldValidate: true,
                                })
                            }
                            invalid={!!errors.inspected_at}
                        />
                        <FieldError>{errors.inspected_at?.message}</FieldError>
                    </Field>

                    <Field data-invalid={!!errors.work_package_id}>
                        <FieldLabel htmlFor="work_package_id">
                            Nama Pekerjaan{" "}
                            <span className="text-destructive" aria-hidden>
                                *
                            </span>
                        </FieldLabel>
                        <div className="flex items-end gap-2">
                            <div className="min-w-0 flex-1">
                                <Select
                                    items={availableWorkPackages.map(
                                        (item) => ({
                                            value: String(item.id),
                                            label: item.name,
                                        }),
                                    )}
                                    value={form.watch("work_package_id")}
                                    onValueChange={(value) =>
                                        form.setValue(
                                            "work_package_id",
                                            value ?? "",
                                            {
                                                shouldValidate: true,
                                            },
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="work_package_id"
                                        className="w-full"
                                        aria-invalid={!!errors.work_package_id}
                                    >
                                        <SelectValue placeholder="Pilih nama pekerjaan…" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {availableWorkPackages.map((item) => (
                                            <SelectItem
                                                key={item.id}
                                                value={String(item.id)}
                                            >
                                                {item.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                className="size-10 shrink-0"
                                aria-label="Tambah nama pekerjaan"
                                onClick={() => setWorkPackageDialogOpen(true)}
                            >
                                <Plus className="size-4" aria-hidden />
                            </Button>
                        </div>
                        <FieldError>
                            {errors.work_package_id?.message}
                        </FieldError>
                    </Field>

                    <Dialog
                        open={workPackageDialogOpen}
                        onOpenChange={setWorkPackageDialogOpen}
                    >
                        <DialogContent className="sm:max-w-md">
                            <DialogHeader>
                                <DialogTitle>Tambah Nama Pekerjaan</DialogTitle>
                                <DialogDescription>
                                    Paket pekerjaan baru langsung menjadi
                                    pilihan pada SIR ini.
                                </DialogDescription>
                            </DialogHeader>
                            <form
                                onSubmit={submitWorkPackage}
                                className="space-y-3"
                                noValidate
                            >
                                <Field
                                    data-invalid={!!workPackageHttp.errors.name}
                                >
                                    <FieldLabel htmlFor="new_work_package_name">
                                        Nama pekerjaan
                                    </FieldLabel>
                                    <Input
                                        id="new_work_package_name"
                                        placeholder="mis. Pekerjaan Struktur"
                                        value={workPackageHttp.data.name}
                                        onChange={(event) =>
                                            workPackageHttp.setData(
                                                "name",
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            !!workPackageHttp.errors.name
                                        }
                                    />
                                    <FieldError>
                                        {workPackageHttp.errors.name}
                                    </FieldError>
                                </Field>
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        onClick={() => {
                                            setWorkPackageDialogOpen(false);
                                            workPackageHttp.reset();
                                            workPackageHttp.clearErrors();
                                        }}
                                    >
                                        Batal
                                    </Button>
                                    <Button
                                        type="submit"
                                        disabled={
                                            workPackageHttp.processing ||
                                            workPackageHttp.data.name.trim() ===
                                                ""
                                        }
                                    >
                                        {workPackageHttp.processing
                                            ? "Menyimpan…"
                                            : "Simpan"}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>

                    <Field data-invalid={!!errors.work_area_id}>
                        <FieldLabel htmlFor="work_area_id">
                            Area Pekerjaan{" "}
                            <span className="text-destructive" aria-hidden>
                                *
                            </span>
                        </FieldLabel>
                        <div className="flex items-end gap-2">
                            <div className="min-w-0 flex-1">
                                <Select
                                    items={availableWorkAreas.map((item) => ({
                                        value: String(item.id),
                                        label: item.name,
                                    }))}
                                    value={form.watch("work_area_id")}
                                    onValueChange={(value) =>
                                        form.setValue(
                                            "work_area_id",
                                            value ?? "",
                                            {
                                                shouldValidate: true,
                                            },
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="work_area_id"
                                        className="w-full"
                                        aria-invalid={!!errors.work_area_id}
                                    >
                                        <SelectValue placeholder="Pilih area pekerjaan…" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {availableWorkAreas.map((item) => (
                                            <SelectItem
                                                key={item.id}
                                                value={String(item.id)}
                                            >
                                                {item.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                className="size-10 shrink-0"
                                aria-label="Tambah area pekerjaan"
                                onClick={() => setWorkAreaDialogOpen(true)}
                            >
                                <Plus className="size-4" aria-hidden />
                            </Button>
                        </div>
                        <FieldError>{errors.work_area_id?.message}</FieldError>
                    </Field>

                    <Dialog
                        open={workAreaDialogOpen}
                        onOpenChange={setWorkAreaDialogOpen}
                    >
                        <DialogContent className="sm:max-w-md">
                            <DialogHeader>
                                <DialogTitle>Tambah Area Pekerjaan</DialogTitle>
                                <DialogDescription>
                                    Area baru langsung menjadi pilihan pada SIR
                                    ini.
                                </DialogDescription>
                            </DialogHeader>
                            <form
                                onSubmit={submitWorkArea}
                                className="space-y-3"
                                noValidate
                            >
                                <Field
                                    data-invalid={!!workAreaHttp.errors.name}
                                >
                                    <FieldLabel htmlFor="new_work_area_name">
                                        Area pekerjaan
                                    </FieldLabel>
                                    <Input
                                        id="new_work_area_name"
                                        placeholder="mis. Lantai 2 / Zona A"
                                        value={workAreaHttp.data.name}
                                        onChange={(event) =>
                                            workAreaHttp.setData(
                                                "name",
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            !!workAreaHttp.errors.name
                                        }
                                    />
                                    <FieldError>
                                        {workAreaHttp.errors.name}
                                    </FieldError>
                                </Field>
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        onClick={() => {
                                            setWorkAreaDialogOpen(false);
                                            workAreaHttp.reset();
                                            workAreaHttp.clearErrors();
                                        }}
                                    >
                                        Batal
                                    </Button>
                                    <Button
                                        type="submit"
                                        disabled={
                                            workAreaHttp.processing ||
                                            workAreaHttp.data.name.trim() === ""
                                        }
                                    >
                                        {workAreaHttp.processing
                                            ? "Menyimpan…"
                                            : "Simpan"}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>

                    <Field data-invalid={!!errors.description}>
                        <FieldLabel htmlFor="description">
                            Uraian Temuan{" "}
                            <span className="text-destructive" aria-hidden>
                                *
                            </span>
                        </FieldLabel>
                        <RichTextEditor
                            value={form.watch("description")}
                            onChange={(html) =>
                                form.setValue("description", html, {
                                    shouldValidate: true,
                                })
                            }
                            invalid={!!errors.description}
                            placeholder="Deskripsikan temuan secara jelas…"
                        />
                        <FieldError>{errors.description?.message}</FieldError>
                    </Field>

                    {/* ── Foto Dokumentasi ─────────────────────── */}
                    <Field data-invalid={!!errors.photos}>
                        <FieldLabel>
                            Foto Dokumentasi{" "}
                            <span className="text-destructive" aria-hidden>
                                *
                            </span>
                        </FieldLabel>
                        <FieldDescription>
                            Minimal 1 foto, maksimal 5 foto. Foto dikompres
                            otomatis sebelum dikirim.
                        </FieldDescription>
                        <PhotoUploader
                            value={form.watch("photos")}
                            onChange={(files) =>
                                form.setValue("photos", files, {
                                    shouldValidate: true,
                                })
                            }
                            captions={form.watch("captions") ?? []}
                            onCaptionsChange={(caps) =>
                                form.setValue("captions", caps)
                            }
                            error={
                                errors.photos?.message ??
                                (errors.photos as any)?.[0]?.message
                            }
                        />
                        <FieldError>{errors.photos?.message}</FieldError>
                    </Field>

                    <Field data-invalid={!!errors.follow_up}>
                        <FieldLabel htmlFor="follow_up">
                            Tindak Lanjut / Instruksi{" "}
                            <span className="text-xs font-normal text-muted-foreground">
                                (opsional)
                            </span>
                        </FieldLabel>
                        <RichTextEditor
                            value={form.watch("follow_up") ?? ""}
                            onChange={(html) =>
                                form.setValue("follow_up", html)
                            }
                            invalid={!!errors.follow_up}
                            placeholder="Instruksi perbaikan yang harus dilakukan…"
                            minHeight={120}
                        />
                        <FieldError>{errors.follow_up?.message}</FieldError>
                    </Field>

                    <Separator />

                    {/* ── Data Inspector ───────────────────────── */}
                    <p className="text-sm font-medium text-muted-foreground">
                        Data Inspector
                    </p>

                    <Field data-invalid={!!errors.inspector_name}>
                        <FieldLabel htmlFor="inspector_name">
                            Nama Inspector
                        </FieldLabel>
                        <FieldDescription>
                            Terisi otomatis dari akun Anda. Ubah jika inspeksi
                            dilakukan atas nama orang lain.
                        </FieldDescription>
                        <Input
                            id="inspector_name"
                            aria-invalid={!!errors.inspector_name}
                            {...form.register("inspector_name")}
                        />
                        <FieldError>
                            {errors.inspector_name?.message}
                        </FieldError>
                    </Field>

                    <Field data-invalid={!!errors.inspector_position}>
                        <FieldLabel htmlFor="inspector_position">
                            Jabatan{" "}
                            <span className="text-xs font-normal text-muted-foreground">
                                (opsional)
                            </span>
                        </FieldLabel>
                        <Input
                            id="inspector_position"
                            aria-invalid={!!errors.inspector_position}
                            {...form.register("inspector_position")}
                        />
                        <FieldError>
                            {errors.inspector_position?.message}
                        </FieldError>
                    </Field>
                </FieldGroup>

                <div className="mt-8 grid gap-3 sm:flex sm:justify-end">
                    <Button
                        type="button"
                        variant="outline"
                        className="h-12 text-base sm:h-10 sm:px-6 border-amber-500 bg-amber-100"
                        onClick={() => void saveDraft()}
                        disabled={isSubmitting || isSavingDraft}
                    >
                        {isSavingDraft ? (
                            <Loader2
                                className="mr-2 size-5 animate-spin"
                                aria-hidden
                            />
                        ) : (
                            <FilePenLine className="mr-2 size-5" aria-hidden />
                        )}
                        {isSavingDraft ? "Menyimpan…" : "Simpan draft"}
                    </Button>
                    <Button
                        type="submit"
                        className="h-12 text-base sm:h-10 sm:px-6"
                        disabled={isSubmitting || isSavingDraft}
                    >
                        {isSubmitting ? (
                            <Loader2
                                className="mr-2 size-5 animate-spin"
                                aria-hidden
                            />
                        ) : (
                            <Save className="mr-2 size-5" aria-hidden />
                        )}
                        {isSubmitting ? "Menyimpan…" : "Simpan SIR"}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
