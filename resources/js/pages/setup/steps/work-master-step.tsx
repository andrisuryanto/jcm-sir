import { useEffect, useState } from "react";

import { router } from "@inertiajs/react";
import { Ellipsis, Eye, EyeOff, Pencil, Plus, Trash2 } from "lucide-react";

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
import { Button } from "@/components/ui/button";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from "@/components/ui/sheet";

import { StepLayout } from "./step-layout";
import type { ConfigRow, Project, StepNavigation } from "./types";

type WorkMasterStepProps = {
    project: Project;
    work_packages: ConfigRow[];
    work_areas: ConfigRow[];
    navigation: StepNavigation;
    mode: "wizard" | "manage";
};

type ConfigKind = "package" | "area";
type ConfigEditor = { kind: ConfigKind; index: number | null };
type ConfigDeletion = { kind: ConfigKind; row: ConfigRow };
type WorkMasterAction =
    | "updated"
    | "package_created"
    | "package_updated"
    | "package_activated"
    | "package_deactivated"
    | "area_created"
    | "area_updated"
    | "area_activated"
    | "area_deactivated"
    | "areas_imported";

const MAX_BULK_AREAS = 500;

function expandNumberRange(start: number, end: number): number[] {
    const low = Math.min(start, end);
    const high = Math.max(start, end);

    return Array.from(
        { length: Math.min(high - low + 1, MAX_BULK_AREAS) },
        (_, index) => low + index,
    );
}

function expandLetterRange(start: string, end: string): string[] {
    const low = Math.min(start.charCodeAt(0), end.charCodeAt(0));
    const high = Math.max(start.charCodeAt(0), end.charCodeAt(0));

    return Array.from(
        { length: Math.min(high - low + 1, MAX_BULK_AREAS) },
        (_, index) => String.fromCharCode(low + index).toUpperCase(),
    );
}

function expandBulkAreas(text: string): string[] {
    const results: string[] = [];
    const rangePattern =
        /^(.*?)\s(\d+)\s*-\s*(\d+)\s*[×x]\s*(.*?)\s([A-Za-z])\s*-\s*([A-Za-z])$/i;

    for (const rawLine of text.split(/\r?\n/)) {
        const line = rawLine.trim();
        if (line === "") {
            continue;
        }

        const match = line.match(rangePattern);
        if (match === null) {
            results.push(line);
            continue;
        }

        const [
            ,
            leftLabel = "",
            fromNumber = "",
            toNumber = "",
            rightLabel = "",
            fromLetter = "A",
            toLetter = "A",
        ] = match;
        for (const number of expandNumberRange(
            Number(fromNumber),
            Number(toNumber),
        )) {
            for (const letter of expandLetterRange(fromLetter, toLetter)) {
                results.push(
                    `${leftLabel.trim()} ${number} / ${rightLabel.trim()} ${letter}`,
                );
            }
        }
    }

    return [...new Set(results)].slice(0, MAX_BULK_AREAS);
}

export function WorkMasterStep({
    project,
    work_packages,
    work_areas,
    navigation,
    mode,
}: WorkMasterStepProps) {
    const [packageRows, setPackageRows] = useState<ConfigRow[]>(work_packages);
    const [areaRows, setAreaRows] = useState<ConfigRow[]>(work_areas);
    const [editor, setEditor] = useState<ConfigEditor | null>(null);
    const [draftName, setDraftName] = useState("");
    const [draftOrder, setDraftOrder] = useState(1);
    const [draftContractor, setDraftContractor] = useState("");
    const [draftAttentionTo, setDraftAttentionTo] = useState("");
    const [bulkOpen, setBulkOpen] = useState(false);
    const [bulkText, setBulkText] = useState("");
    const [deletingRow, setDeletingRow] = useState<ConfigDeletion | null>(null);

    useEffect(() => {
        setPackageRows(work_packages);
        setAreaRows(work_areas);
    }, [work_packages, work_areas]);

    function save(
        nextRows: {
            work_packages: ConfigRow[];
            work_areas: ConfigRow[];
        },
        action: WorkMasterAction,
    ) {
        router.put(
            route("setup.work-master.update", project.id),
            {
                work_packages: nextRows.work_packages,
                work_areas: nextRows.work_areas,
                action,
                mode,
            },
            { preserveScroll: true },
        );
    }

    function openEditor(kind: ConfigKind, index: number | null = null) {
        const row =
            index === null
                ? undefined
                : kind === "package"
                  ? packageRows[index]
                  : areaRows[index];

        setEditor({ kind, index });
        setDraftName(row?.name ?? "");
        setDraftOrder(row?.sort_order ?? 1);
        setDraftContractor(kind === "package" ? (row?.contractor ?? "") : "");
        setDraftAttentionTo(
            kind === "package" ? (row?.attention_to ?? "") : "",
        );
    }

    function saveEditor() {
        if (editor === null || draftName.trim() === "") {
            return;
        }

        const existingRow =
            editor.index === null
                ? undefined
                : editor.kind === "package"
                  ? packageRows[editor.index]
                  : areaRows[editor.index];
        const nextPackageRows = [...packageRows];
        const nextAreaRows = [...areaRows];
        const row: ConfigRow = {
            id: existingRow?.id,
            name: draftName.trim(),
            ...(editor.kind === "package"
                ? {
                      contractor: draftContractor.trim() || null,
                      attention_to: draftAttentionTo.trim() || null,
                  }
                : {}),
            sort_order: Math.max(1, draftOrder),
            is_active: existingRow?.is_active ?? true,
        };

        if (editor.kind === "package") {
            if (editor.index === null) {
                nextPackageRows.push(row);
            } else {
                nextPackageRows[editor.index] = row;
            }
            setPackageRows(nextPackageRows);
        } else {
            if (editor.index === null) {
                nextAreaRows.push(row);
            } else {
                nextAreaRows[editor.index] = row;
            }
            setAreaRows(nextAreaRows);
        }

        const action: WorkMasterAction =
            editor.kind === "package"
                ? editor.index === null
                    ? "package_created"
                    : "package_updated"
                : editor.index === null
                  ? "area_created"
                  : "area_updated";

        setEditor(null);
        save({ work_packages: nextPackageRows, work_areas: nextAreaRows }, action);
    }

    function toggleActive(kind: ConfigKind, index: number) {
        const rows = kind === "package" ? packageRows : areaRows;
        const nextRows = rows.map((row, i) =>
            i === index ? { ...row, is_active: !row.is_active } : row,
        );
        const status = nextRows[index]?.is_active
            ? "activated"
            : "deactivated";
        const action = `${kind}_${status}` as WorkMasterAction;

        if (kind === "package") {
            setPackageRows(nextRows);
            save({ work_packages: nextRows, work_areas: areaRows }, action);
            return;
        }

        setAreaRows(nextRows);
        save({ work_packages: packageRows, work_areas: nextRows }, action);
    }

    const bulkPreview = expandBulkAreas(bulkText);

    function saveBulkAreas() {
        const existingNames = new Set(
            areaRows.map((row) => row.name.trim().toLocaleLowerCase()),
        );
        const nextSortOrder = areaRows.reduce(
            (max, row) => Math.max(max, row.sort_order),
            0,
        );
        const additions = bulkPreview
            .filter(
                (name) => !existingNames.has(name.trim().toLocaleLowerCase()),
            )
            .map((name, index) => ({
                name,
                sort_order: nextSortOrder + index + 1,
                is_active: true,
            }));

        if (additions.length === 0) {
            return;
        }

        const nextRows = [...areaRows, ...additions];
        setAreaRows(nextRows);
        setBulkText("");
        setBulkOpen(false);
        save(
            { work_packages: packageRows, work_areas: nextRows },
            "areas_imported",
        );
    }

    function confirmDelete() {
        if (deletingRow === null || deletingRow.row.id === undefined) {
            return;
        }

        const options = {
            preserveScroll: true,
            onSuccess: () => setDeletingRow(null),
        };

        if (deletingRow.kind === "package") {
            router.delete(
                route("setup.work-packages.destroy", {
                    project: project.id,
                    workPackage: deletingRow.row.id,
                }),
                options,
            );
            return;
        }

        router.delete(
            route("setup.work-areas.destroy", {
                project: project.id,
                workArea: deletingRow.row.id,
            }),
            options,
        );
    }

    const editorTitle =
        editor?.kind === "area" ? "Area pekerjaan" : "Paket pekerjaan";

    return (
        <StepLayout
            title="Master Pekerjaan"
            description="Kelola paket pekerjaan, kontraktor/Up, dan area pekerjaan yang dipilih saat membuat SIR."
            navigation={navigation}
            mode={mode}
            primaryAction={null}
        >
            <div className="space-y-6">
                <section className="space-y-3 rounded-2xl border bg-card p-4">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p className="text-sm font-medium">
                                Paket Pekerjaan
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                Item pekerjaan spesifik, misalnya Pengecoran
                                Kolom Struktur.
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11 w-full gap-2 sm:w-auto"
                            onClick={() => openEditor("package")}
                        >
                            <Plus className="size-4" aria-hidden />
                            Tambah paket pekerjaan
                        </Button>
                    </div>
                    {packageRows.length === 0 ? (
                        <p className="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground">
                            Belum ada paket pekerjaan.
                        </p>
                    ) : (
                        <div className="space-y-2">
                            {packageRows.map((row, index) => (
                                <div
                                    key={row.id ?? `package-${index}`}
                                    className="flex items-center gap-3 rounded-xl border bg-background/50 p-3"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium">
                                            {row.name}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {[
                                                `Urutan ${row.sort_order}`,
                                                row.is_active
                                                    ? "Aktif"
                                                    : "Nonaktif",
                                                row.contractor
                                                    ? `Kontraktor: ${row.contractor}`
                                                    : null,
                                                row.attention_to
                                                    ? `Up: ${row.attention_to}`
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(" · ")}
                                        </p>
                                    </div>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger
                                            render={
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-9 shrink-0 text-muted-foreground"
                                                    aria-label={`Menu paket pekerjaan ${row.name}`}
                                                />
                                            }
                                        >
                                            <Ellipsis
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent
                                            align="end"
                                            side="bottom"
                                            sideOffset={4}
                                            className="w-52"
                                        >
                                            <DropdownMenuItem
                                                onClick={() =>
                                                    openEditor("package", index)
                                                }
                                            >
                                                <Pencil
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Ubah paket
                                            </DropdownMenuItem>
                                            <DropdownMenuItem
                                                onClick={() =>
                                                    toggleActive("package", index)
                                                }
                                            >
                                                {row.is_active ? (
                                                    <EyeOff
                                                        className="size-4"
                                                        aria-hidden
                                                    />
                                                ) : (
                                                    <Eye
                                                        className="size-4"
                                                        aria-hidden
                                                    />
                                                )}
                                                {row.is_active
                                                    ? "Nonaktifkan"
                                                    : "Aktifkan"}
                                            </DropdownMenuItem>
                                            {row.id !== undefined && (
                                                <DropdownMenuItem
                                                    variant="destructive"
                                                    onClick={() =>
                                                        setDeletingRow({
                                                            kind: "package",
                                                            row,
                                                        })
                                                    }
                                                >
                                                    <Trash2
                                                        className="size-4"
                                                        aria-hidden
                                                    />
                                                    Hapus paket
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                <section className="space-y-3 rounded-2xl border bg-card p-4">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p className="text-sm font-medium">
                                Area Pekerjaan
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                Lokasi temuan, misalnya Lantai 2 / Zona A.
                            </p>
                        </div>
                        <div className="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 w-full gap-2 sm:w-auto"
                                onClick={() => openEditor("area")}
                            >
                                <Plus className="size-4" aria-hidden />
                                Tambah area pekerjaan
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 w-full gap-2 sm:w-auto"
                                onClick={() => setBulkOpen(true)}
                            >
                                Tempel daftar area
                            </Button>
                        </div>
                    </div>
                    {areaRows.length === 0 ? (
                        <p className="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground">
                            Belum ada area pekerjaan.
                        </p>
                    ) : (
                        <div className="space-y-2">
                            {areaRows.map((row, index) => (
                                <div
                                    key={row.id ?? `area-${index}`}
                                    className="flex items-center gap-3 rounded-xl border bg-background/50 p-3"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium">
                                            {row.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Urutan {row.sort_order} ·{" "}
                                            {row.is_active
                                                ? "Aktif"
                                                : "Nonaktif"}
                                        </p>
                                    </div>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger
                                            render={
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-9 shrink-0 text-muted-foreground"
                                                    aria-label={`Menu area pekerjaan ${row.name}`}
                                                />
                                            }
                                        >
                                            <Ellipsis
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent
                                            align="end"
                                            side="bottom"
                                            sideOffset={4}
                                            className="w-52"
                                        >
                                            <DropdownMenuItem
                                                onClick={() =>
                                                    openEditor("area", index)
                                                }
                                            >
                                                <Pencil
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Ubah area
                                            </DropdownMenuItem>
                                            <DropdownMenuItem
                                                onClick={() =>
                                                    toggleActive("area", index)
                                                }
                                            >
                                                {row.is_active ? (
                                                    <EyeOff
                                                        className="size-4"
                                                        aria-hidden
                                                    />
                                                ) : (
                                                    <Eye
                                                        className="size-4"
                                                        aria-hidden
                                                    />
                                                )}
                                                {row.is_active
                                                    ? "Nonaktifkan"
                                                    : "Aktifkan"}
                                            </DropdownMenuItem>
                                            {row.id !== undefined && (
                                                <DropdownMenuItem
                                                    variant="destructive"
                                                    onClick={() =>
                                                        setDeletingRow({
                                                            kind: "area",
                                                            row,
                                                        })
                                                    }
                                                >
                                                    <Trash2
                                                        className="size-4"
                                                        aria-hidden
                                                    />
                                                    Hapus area
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>

            <Sheet
                open={editor !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setEditor(null);
                    }
                }}
            >
                <SheetContent side="right">
                    <SheetHeader>
                        <SheetTitle>{editorTitle}</SheetTitle>
                        <SheetDescription>
                            Perubahan langsung disimpan ke pengaturan proyek.
                        </SheetDescription>
                    </SheetHeader>
                    <form
                        className="flex flex-1 flex-col gap-4 px-6"
                        onSubmit={(event) => {
                            event.preventDefault();
                            saveEditor();
                        }}
                    >
                        <div className="space-y-2">
                            <Label htmlFor="work-master-name">Nama</Label>
                            <Input
                                id="work-master-name"
                                value={draftName}
                                maxLength={150}
                                onChange={(event) =>
                                    setDraftName(event.target.value)
                                }
                                placeholder={
                                    editor?.kind === "area"
                                        ? "mis. Lantai 2 / Zona A"
                                        : "mis. Pengecoran Kolom Struktur"
                                }
                            />
                        </div>
                        {editor?.kind === "package" && (
                            <>
                                <div className="space-y-2">
                                    <Label htmlFor="work-master-contractor">
                                        Kontraktor
                                    </Label>
                                    <Input
                                        id="work-master-contractor"
                                        value={draftContractor}
                                        maxLength={150}
                                        onChange={(event) =>
                                            setDraftContractor(
                                                event.target.value,
                                            )
                                        }
                                        placeholder="mis. PT Nusantara Konstruksi"
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Diisi otomatis ke Kepada Yth saat paket
                                        dipilih pada memo.
                                    </p>
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="work-master-attention">
                                        Up / Perhatian
                                    </Label>
                                    <Input
                                        id="work-master-attention"
                                        value={draftAttentionTo}
                                        maxLength={150}
                                        onChange={(event) =>
                                            setDraftAttentionTo(
                                                event.target.value,
                                            )
                                        }
                                        placeholder="mis. Site Manager"
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Diisi otomatis ke kolom Perhatian pada
                                        memo.
                                    </p>
                                </div>
                            </>
                        )}
                        <div className="space-y-2">
                            <Label htmlFor="work-master-order">Urutan</Label>
                            <Input
                                id="work-master-order"
                                type="number"
                                min={1}
                                value={draftOrder}
                                onChange={(event) =>
                                    setDraftOrder(Number(event.target.value))
                                }
                            />
                        </div>
                        <SheetFooter className="px-0">
                            <SheetClose
                                render={
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="h-10 w-full sm:w-auto"
                                    />
                                }
                            >
                                Batal
                            </SheetClose>
                            <Button
                                type="submit"
                                size="lg"
                                disabled={draftName.trim() === ""}
                            >
                                Simpan
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>

            <Sheet open={bulkOpen} onOpenChange={setBulkOpen}>
                <SheetContent side="right">
                    <SheetHeader>
                        <SheetTitle>Tempel daftar area</SheetTitle>
                        <SheetDescription>
                            Tambah banyak area sekaligus; area yang sudah ada
                            akan dilewati.
                        </SheetDescription>
                    </SheetHeader>
                    <div className="flex flex-1 flex-col gap-4 px-6">
                        <div className="space-y-2">
                            <Label htmlFor="bulk-area-text">Daftar area</Label>
                            <Textarea
                                id="bulk-area-text"
                                rows={10}
                                value={bulkText}
                                onChange={(event) =>
                                    setBulkText(event.target.value)
                                }
                                placeholder={
                                    "Lantai 1\nLantai 2 / Zona A\nLantai 1-10 × Zona A-C"
                                }
                            />
                            <p className="text-xs text-muted-foreground">
                                Satu area per baris. Pola seperti{" "}
                                <span className="font-medium">
                                    Lantai 1-10 × Zona A-C
                                </span>{" "}
                                akan dibuatkan 30 area.
                            </p>
                        </div>
                        <div className="rounded-xl border p-3">
                            <p className="text-sm font-medium">
                                {bulkPreview.length} area ditemukan
                            </p>
                            {bulkPreview.length > 0 && (
                                <ul className="mt-2 max-h-40 space-y-1 overflow-y-auto text-xs text-muted-foreground">
                                    {bulkPreview.slice(0, 10).map((name) => (
                                        <li key={name}>{name}</li>
                                    ))}
                                    {bulkPreview.length > 10 && (
                                        <li>
                                            … dan {bulkPreview.length - 10} area
                                            lainnya
                                        </li>
                                    )}
                                </ul>
                            )}
                        </div>
                        <SheetFooter className="px-0">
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
                                type="button"
                                disabled={bulkPreview.length === 0}
                                onClick={saveBulkAreas}
                            >
                                Tambahkan area
                            </Button>
                        </SheetFooter>
                    </div>
                </SheetContent>
            </Sheet>

            <AlertDialog
                open={deletingRow !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setDeletingRow(null);
                    }
                }}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Hapus data pekerjaan?</AlertDialogTitle>
                        <AlertDialogDescription>
                            {deletingRow?.kind === "package"
                                ? "Paket pekerjaan"
                                : "Area pekerjaan"}{" "}
                            "{deletingRow?.row.name}" akan dihapus. Data yang
                            sudah dipakai SIR/memo tidak dapat dihapus.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Batal</AlertDialogCancel>
                        <AlertDialogAction
                            onClick={confirmDelete}
                            className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        >
                            Hapus
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </StepLayout>
    );
}
