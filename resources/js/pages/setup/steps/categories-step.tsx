import { useEffect, useState } from "react";

import { router } from "@inertiajs/react";
import { Pencil, Plus, Trash2 } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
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

type CategoriesStepProps = {
    project: Project;
    categories: ConfigRow[];
    aspects: ConfigRow[];
    navigation: StepNavigation;
    mode: "wizard" | "manage";
};

type ConfigKind = "category" | "aspect";
type ConfigEditor = { kind: ConfigKind; index: number | null };

export function CategoriesStep({
    project,
    categories,
    aspects,
    navigation,
    mode,
}: CategoriesStepProps) {
    const [categoryRows, setCategoryRows] = useState<ConfigRow[]>(categories);
    const [aspectRows, setAspectRows] = useState<ConfigRow[]>(aspects);
    const [editor, setEditor] = useState<ConfigEditor | null>(null);
    const [draftName, setDraftName] = useState("");
    const [draftOrder, setDraftOrder] = useState(1);

    useEffect(() => {
        setCategoryRows(categories);
        setAspectRows(aspects);
    }, [categories, aspects]);

    function updateConfig(
        rows: ConfigRow[],
        setter: (rows: ConfigRow[]) => void,
        index: number,
        patch: Partial<ConfigRow>,
    ) {
        setter(
            rows.map((row, i) => (i === index ? { ...row, ...patch } : row)),
        );
    }

    function save(nextRows?: {
        categories: ConfigRow[];
        aspects: ConfigRow[];
    }) {
        router.put(
            route("setup.categories.update", project.id),
            {
                categories: nextRows?.categories ?? categoryRows,
                aspects: nextRows?.aspects ?? aspectRows,
                mode,
            },
            { preserveScroll: true },
        );
    }

    function openEditor(kind: ConfigKind, index: number | null = null) {
        const row =
            index === null
                ? undefined
                : kind === "category"
                  ? categoryRows[index]
                  : aspectRows[index];

        setEditor({ kind, index });
        setDraftName(row?.name ?? "");
        setDraftOrder(row?.sort_order ?? 1);
    }

    function saveEditor() {
        if (editor === null || draftName.trim() === "") {
            return;
        }

        const nextCategoryRows = [...categoryRows];
        const nextAspectRows = [...aspectRows];
        const row: ConfigRow = {
            id:
                editor.index === null
                    ? undefined
                    : editor.kind === "category"
                      ? categoryRows[editor.index]?.id
                      : aspectRows[editor.index]?.id,
            name: draftName.trim(),
            sort_order: Math.max(1, draftOrder),
            is_active: true,
        };

        if (editor.kind === "category") {
            if (editor.index === null) {
                nextCategoryRows.push(row);
            } else {
                nextCategoryRows[editor.index] = row;
            }
            setCategoryRows(nextCategoryRows);
        } else {
            if (editor.index === null) {
                nextAspectRows.push(row);
            } else {
                nextAspectRows[editor.index] = row;
            }
            setAspectRows(nextAspectRows);
        }

        setEditor(null);
        save({ categories: nextCategoryRows, aspects: nextAspectRows });
    }

    function removeManagedRow(kind: ConfigKind, index: number) {
        if (kind === "category") {
            const nextRows = categoryRows.filter((_, i) => i !== index);
            setCategoryRows(nextRows);
            save({ categories: nextRows, aspects: aspectRows });
            return;
        }

        const nextRows = aspectRows.filter((_, i) => i !== index);
        setAspectRows(nextRows);
        save({ categories: categoryRows, aspects: nextRows });
    }

    const editorTitle =
        editor?.kind === "aspect" ? "Aspek memo" : "Kategori SIR";

    return (
        <StepLayout
            title="Kategori & Aspek"
            description="Tentukan kategori SIR dan aspek memo untuk proyek ini."
            navigation={navigation}
            mode={mode}
            primaryAction={
                mode === "manage" ? null : (
                    <Button className="h-12 w-full" onClick={() => save()}>
                        Simpan & Lanjutkan
                    </Button>
                )
            }
        >
            {mode === "manage" ? (
                <div className="space-y-6">
                    <section className="space-y-3 rounded-2xl border bg-card p-4">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="text-sm font-medium">
                                    Kategori SIR
                                </p>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    Urutan lebih kecil ditampilkan lebih dulu.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 w-full gap-2 sm:w-auto"
                                onClick={() => openEditor("category")}
                            >
                                <Plus className="size-4" aria-hidden />
                                Tambah kategori
                            </Button>
                        </div>
                        {categoryRows.length === 0 ? (
                            <p className="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground">
                                Belum ada kategori.
                            </p>
                        ) : (
                            <div className="space-y-2">
                                {categoryRows.map((row, index) => (
                                    <div
                                        key={row.id ?? `category-${index}`}
                                        className="flex items-center gap-3 rounded-xl border bg-background/50 p-3"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">
                                                {row.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Urutan {row.sort_order}
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-9 shrink-0 text-muted-foreground"
                                            aria-label={`Ubah kategori ${row.name}`}
                                            onClick={() =>
                                                openEditor("category", index)
                                            }
                                        >
                                            <Pencil
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-9 shrink-0 text-muted-foreground hover:text-destructive"
                                            aria-label={`Hapus kategori ${row.name}`}
                                            onClick={() =>
                                                removeManagedRow(
                                                    "category",
                                                    index,
                                                )
                                            }
                                        >
                                            <Trash2
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>

                    <section className="space-y-3 rounded-2xl border bg-card p-4">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="text-sm font-medium">
                                    Aspek Memo
                                </p>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    Urutan lebih kecil ditampilkan lebih dulu.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 w-full gap-2 sm:w-auto"
                                onClick={() => openEditor("aspect")}
                            >
                                <Plus className="size-4" aria-hidden />
                                Tambah aspek
                            </Button>
                        </div>
                        {aspectRows.length === 0 ? (
                            <p className="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground">
                                Belum ada aspek.
                            </p>
                        ) : (
                            <div className="space-y-2">
                                {aspectRows.map((row, index) => (
                                    <div
                                        key={row.id ?? `aspect-${index}`}
                                        className="flex items-center gap-3 rounded-xl border bg-background/50 p-3"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">
                                                {row.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Urutan {row.sort_order}
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-9 shrink-0 text-muted-foreground"
                                            aria-label={`Ubah aspek ${row.name}`}
                                            onClick={() =>
                                                openEditor("aspect", index)
                                            }
                                        >
                                            <Pencil
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-9 shrink-0 text-muted-foreground hover:text-destructive"
                                            aria-label={`Hapus aspek ${row.name}`}
                                            onClick={() =>
                                                removeManagedRow(
                                                    "aspect",
                                                    index,
                                                )
                                            }
                                        >
                                            <Trash2
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            ) : (
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        save();
                    }}
                    className="space-y-6"
                >
                    <div className="space-y-3 rounded-2xl border bg-card p-4">
                        <div>
                            <p className="text-sm font-medium">Kategori SIR</p>
                            <p
                                id="category-order-hint"
                                className="mt-0.5 text-xs text-muted-foreground"
                            >
                                Urutan menentukan posisi tampil; angka lebih
                                kecil ditampilkan lebih dulu.
                            </p>
                        </div>
                        {categoryRows.map((row, index) => (
                            <div
                                key={index}
                                className="grid gap-3 rounded-xl border bg-background/50 p-3 sm:grid-cols-[1fr_5rem_auto] sm:items-end"
                            >
                                <div className="space-y-1.5">
                                    <Label htmlFor={`category-name-${index}`}>
                                        Nama kategori
                                    </Label>
                                    <Input
                                        id={`category-name-${index}`}
                                        value={row.name}
                                        onChange={(e) =>
                                            updateConfig(
                                                categoryRows,
                                                setCategoryRows,
                                                index,
                                                { name: e.target.value },
                                            )
                                        }
                                        placeholder="Contoh: MEP"
                                        className="h-11"
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor={`category-order-${index}`}>
                                        Urutan
                                    </Label>
                                    <Input
                                        id={`category-order-${index}`}
                                        type="number"
                                        min={1}
                                        value={row.sort_order}
                                        onChange={(e) =>
                                            updateConfig(
                                                categoryRows,
                                                setCategoryRows,
                                                index,
                                                {
                                                    sort_order: Number(
                                                        e.target.value,
                                                    ),
                                                },
                                            )
                                        }
                                        className="h-11 text-center"
                                        aria-describedby="category-order-hint"
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="h-11 w-full shrink-0 text-muted-foreground sm:w-11"
                                    aria-label={`Hapus kategori ${row.name || index + 1}`}
                                    onClick={() =>
                                        setCategoryRows(
                                            categoryRows.filter(
                                                (_, i) => i !== index,
                                            ),
                                        )
                                    }
                                >
                                    <Trash2 className="size-4" aria-hidden />
                                </Button>
                            </div>
                        ))}
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11 w-full gap-2 text-sm"
                            onClick={() =>
                                setCategoryRows([
                                    ...categoryRows,
                                    {
                                        name: "",
                                        sort_order: categoryRows.length + 1,
                                        is_active: true,
                                    },
                                ])
                            }
                        >
                            <Plus className="size-4" aria-hidden />
                            Tambah kategori
                        </Button>
                    </div>

                    <div className="space-y-3 rounded-2xl border bg-card p-4">
                        <div>
                            <p className="text-sm font-medium">Aspek Memo</p>
                            <p
                                id="aspect-order-hint"
                                className="mt-0.5 text-xs text-muted-foreground"
                            >
                                Urutan menentukan posisi tampil; angka lebih
                                kecil ditampilkan lebih dulu.
                            </p>
                        </div>
                        {aspectRows.map((row, index) => (
                            <div
                                key={index}
                                className="grid gap-3 rounded-xl border bg-background/50 p-3 sm:grid-cols-[1fr_5rem_auto] sm:items-end"
                            >
                                <div className="space-y-1.5">
                                    <Label htmlFor={`aspect-name-${index}`}>
                                        Nama aspek
                                    </Label>
                                    <Input
                                        id={`aspect-name-${index}`}
                                        value={row.name}
                                        onChange={(e) =>
                                            updateConfig(
                                                aspectRows,
                                                setAspectRows,
                                                index,
                                                { name: e.target.value },
                                            )
                                        }
                                        placeholder="Contoh: K3"
                                        className="h-11"
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor={`aspect-order-${index}`}>
                                        Urutan
                                    </Label>
                                    <Input
                                        id={`aspect-order-${index}`}
                                        type="number"
                                        min={1}
                                        value={row.sort_order}
                                        onChange={(e) =>
                                            updateConfig(
                                                aspectRows,
                                                setAspectRows,
                                                index,
                                                {
                                                    sort_order: Number(
                                                        e.target.value,
                                                    ),
                                                },
                                            )
                                        }
                                        className="h-11 text-center"
                                        aria-describedby="aspect-order-hint"
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="h-11 w-full shrink-0 text-muted-foreground sm:w-11"
                                    aria-label={`Hapus aspek ${row.name || index + 1}`}
                                    onClick={() =>
                                        setAspectRows(
                                            aspectRows.filter(
                                                (_, i) => i !== index,
                                            ),
                                        )
                                    }
                                >
                                    <Trash2 className="size-4" aria-hidden />
                                </Button>
                            </div>
                        ))}
                        <Button
                            type="button"
                            variant="outline"
                            className="h-11 w-full gap-2 text-sm"
                            onClick={() =>
                                setAspectRows([
                                    ...aspectRows,
                                    {
                                        name: "",
                                        sort_order: aspectRows.length + 1,
                                        is_active: true,
                                    },
                                ])
                            }
                        >
                            <Plus className="size-4" aria-hidden />
                            Tambah aspek
                        </Button>
                    </div>

                    <Button type="submit" className="hidden">
                        Simpan
                    </Button>
                </form>
            )}

            <Sheet
                open={editor !== null}
                onOpenChange={(open) => {
                    if (!open) setEditor(null);
                }}
            >
                <SheetContent side="right" className="w-full p-0 sm:max-w-md">
                    <SheetHeader className="border-b pr-12">
                        <SheetTitle>
                            {editor?.index === null ? "Tambah" : "Ubah"}{" "}
                            {editorTitle}
                        </SheetTitle>
                        <SheetDescription>
                            Atur nama dan urutan tampil pada daftar.
                        </SheetDescription>
                    </SheetHeader>
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            saveEditor();
                        }}
                        className="flex min-h-0 flex-1 flex-col"
                    >
                        <div className="space-y-4 overflow-y-auto p-6">
                            <div className="space-y-1.5">
                                <Label htmlFor="config-name">Nama</Label>
                                <Input
                                    id="config-name"
                                    value={draftName}
                                    onChange={(event) =>
                                        setDraftName(event.target.value)
                                    }
                                    placeholder={
                                        editor?.kind === "aspect"
                                            ? "Contoh: K3"
                                            : "Contoh: MEP"
                                    }
                                    className="h-11"
                                    autoFocus
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="config-order">Urutan</Label>
                                <Input
                                    id="config-order"
                                    type="number"
                                    min={1}
                                    value={draftOrder}
                                    onChange={(event) =>
                                        setDraftOrder(
                                            Number(event.target.value),
                                        )
                                    }
                                    className="h-11"
                                />
                                <p className="text-xs text-muted-foreground">
                                    Angka lebih kecil ditampilkan lebih dulu.
                                </p>
                            </div>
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
                                disabled={draftName.trim() === ""}
                            >
                                Simpan
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>
        </StepLayout>
    );
}
