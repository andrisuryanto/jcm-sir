import { useState } from "react";

import { useForm } from "@inertiajs/react";
import { Settings2 } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from "@/components/ui/sheet";

import { StepLayout } from "./step-layout";
import type { Project, StepNavigation } from "./types";

type FormatStepProps = {
    project: Project;
    previews: { inspection: string; memo: string };
    navigation: StepNavigation;
    mode: "wizard" | "manage";
};

type FormatFormData = {
    number_format: string;
    memo_number_format: string;
    settings: { report_title: string };
    mode: "wizard" | "manage";
};

const NUMBER_VARIABLES: Array<{ token: string; description: string }> = [
    {
        token: "{seq}",
        description: "Nomor urut dokumen (minimal 3 digit, mulai lagi tiap tahun).",
    },
    {
        token: "{month_roman}",
        description: "Bulan dalam angka Romawi.",
    },
    {
        token: "{year}",
        description: "Tahun dokumen dibuat.",
    },
    {
        token: "{code}",
        description: "Kode proyek.",
    },
];

export function FormatStep({
    project,
    previews,
    navigation,
    mode,
}: FormatStepProps) {
    const [sheetOpen, setSheetOpen] = useState(false);
    const form = useForm<FormatFormData>({
        number_format: project.number_format,
        memo_number_format: project.memo_number_format,
        settings: { report_title: project.settings?.report_title ?? "" },
        mode,
    });

    const formatForm = (
        <form
            id="format-form"
            onSubmit={(e) => {
                e.preventDefault();
                form.put(route("setup.number-format.update", project.id), {
                    preserveScroll: true,
                    onSuccess: () => setSheetOpen(false),
                });
            }}
            className="space-y-4 rounded-2xl border bg-card p-4"
        >
            <div className="space-y-1.5">
                <Label htmlFor="format-sir">Format nomor SIR</Label>
                <Input
                    id="format-sir"
                    value={form.data.number_format}
                    onChange={(e) =>
                        form.setData("number_format", e.target.value)
                    }
                    className="h-11 font-mono"
                />
                {form.errors.number_format && (
                    <p className="text-xs text-destructive">
                        {form.errors.number_format}
                    </p>
                )}
                <p className="text-xs text-muted-foreground">
                    Contoh nomor:{" "}
                    <span className="font-medium text-foreground">
                        {previews.inspection}
                    </span>
                </p>
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="format-memo">Format nomor memo</Label>
                <Input
                    id="format-memo"
                    value={form.data.memo_number_format}
                    onChange={(e) =>
                        form.setData("memo_number_format", e.target.value)
                    }
                    className="h-11 font-mono"
                />
                {form.errors.memo_number_format && (
                    <p className="text-xs text-destructive">
                        {form.errors.memo_number_format}
                    </p>
                )}
                <p className="text-xs text-muted-foreground">
                    Contoh nomor:{" "}
                    <span className="font-medium text-foreground">
                        {previews.memo}
                    </span>
                </p>
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="report-title">Judul laporan</Label>
                <Input
                    id="report-title"
                    value={form.data.settings.report_title ?? ""}
                    onChange={(e) =>
                        form.setData("settings", {
                            ...form.data.settings,
                            report_title: e.target.value,
                        })
                    }
                    className="h-11"
                />
                <p className="text-xs text-muted-foreground">
                    Tampil di kop laporan proyek.
                </p>
            </div>
        </form>
    );

    const variableHelp = (
        <div className="rounded-2xl bg-muted/50 p-4">
            <p className="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                Kode yang bisa dipakai
            </p>
            <ul className="space-y-2">
                {NUMBER_VARIABLES.map((variable) => (
                    <li
                        key={variable.token}
                        className="flex flex-wrap items-baseline gap-x-2 gap-y-0.5"
                    >
                        <code className="rounded-md border bg-background px-2 py-1 font-mono text-xs">
                            {variable.token}
                        </code>
                        <span className="text-xs text-muted-foreground">
                            {variable.description}
                        </span>
                    </li>
                ))}
            </ul>
            <p className="mt-3 text-xs text-muted-foreground">
                Format wajib memuat{" "}
                <code className="font-mono text-foreground">{"{seq}"}</code>{" "}
                dan <code className="font-mono text-foreground">{"{year}"}</code>.
            </p>
        </div>
    );

    return (
        <StepLayout
            title="Format Nomor & Laporan"
            description="Atur pola nomor SIR dan memo, serta judul laporan proyek."
            navigation={navigation}
            mode={mode}
            showSkip={mode === "wizard"}
            primaryAction={
                mode === "manage" ? null : (
                    <Button
                        type="submit"
                        form="format-form"
                        className="h-12 w-full"
                        disabled={form.processing}
                    >
                        Simpan & Lanjutkan
                    </Button>
                )
            }
        >
            {mode === "manage" ? (
                <>
                    <div className="space-y-3 rounded-2xl border bg-card p-4">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="text-sm font-medium">
                                    Format nomor dokumen
                                </p>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    Pola yang sedang dipakai dan contoh nomor
                                    berikutnya.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 w-full gap-2 sm:w-auto"
                                onClick={() => setSheetOpen(true)}
                            >
                                <Settings2 className="size-4" aria-hidden />
                                Ubah format nomor
                            </Button>
                        </div>
                        <div className="space-y-2 text-sm">
                            <div className="rounded-xl border bg-background/50 p-3">
                                <p className="text-xs text-muted-foreground">
                                    Format nomor SIR
                                </p>
                                <p className="font-mono text-xs">
                                    {project.number_format}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Contoh nomor: {previews.inspection}
                                </p>
                            </div>
                            <div className="rounded-xl border bg-background/50 p-3">
                                <p className="text-xs text-muted-foreground">
                                    Format nomor memo
                                </p>
                                <p className="font-mono text-xs">
                                    {project.memo_number_format}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Contoh nomor: {previews.memo}
                                </p>
                            </div>
                            <div className="rounded-xl border bg-background/50 p-3">
                                <p className="text-xs text-muted-foreground">
                                    Judul laporan
                                </p>
                                <p className="text-sm">
                                    {project.settings?.report_title ||
                                        "Belum diatur"}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Tampil di kop laporan proyek.
                                </p>
                            </div>
                        </div>
                    </div>
                    {variableHelp}
                    <Sheet open={sheetOpen} onOpenChange={setSheetOpen}>
                        <SheetContent
                            side="right"
                            className="w-full p-0 sm:max-w-md"
                        >
                            <SheetHeader className="border-b pr-12">
                                <SheetTitle>Ubah format nomor</SheetTitle>
                                <SheetDescription>
                                    Ubah pola nomor SIR dan memo, serta judul
                                    laporan proyek.
                                </SheetDescription>
                            </SheetHeader>
                            <div className="min-h-0 flex-1 space-y-4 overflow-y-auto p-6">
                                {formatForm}
                                {variableHelp}
                            </div>
                            <div className="border-t p-6 pt-4">
                                <Button
                                    type="submit"
                                    form="format-form"
                                    className="h-11 w-full"
                                    disabled={form.processing}
                                >
                                    Simpan perubahan
                                </Button>
                            </div>
                        </SheetContent>
                    </Sheet>
                </>
            ) : (
                <>
                    {formatForm}
                    {variableHelp}
                </>
            )}
        </StepLayout>
    );
}
