import { Head } from "@inertiajs/react";
import { format, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import { CheckCircle2, FileCheck2, ShieldCheck } from "lucide-react";

import { Badge } from "@/components/ui/badge";
import { appConfig } from "@/config/app";
import type { VerificationInfo } from "@/types";

interface Props {
    verification: VerificationInfo;
}

export default function VerificationShow({ verification }: Props) {
    const approvedAt = verification.approved_at
        ? format(parseISO(verification.approved_at), "d MMMM yyyy, HH:mm", {
              locale: localeId,
          })
        : "—";

    return (
        <>
            <Head title={`Verifikasi Memo | ${appConfig.name}`} />

            <div className="flex min-h-dvh items-center justify-center bg-content px-4 py-10 text-foreground">
                <div className="w-full max-w-lg rounded-2xl border bg-card p-6 shadow-sm sm:p-8">
                    <div className="flex items-center gap-3">
                        <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-400">
                            <CheckCircle2 className="size-6" aria-hidden />
                        </span>
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Verifikasi dokumen
                            </p>
                            <h1 className="text-xl font-bold tracking-tight">
                                Memo terverifikasi
                            </h1>
                        </div>
                    </div>

                    <div className="mt-6 rounded-xl border bg-muted/40 p-4">
                        <div className="flex items-center gap-2 text-xs text-muted-foreground">
                            <FileCheck2 className="size-4" aria-hidden />
                            Nomor dokumen
                        </div>
                        <p className="mt-1 text-lg font-semibold">
                            {verification.document_number}
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {verification.project.name} · {verification.project.code}
                        </p>
                        <Badge
                            variant="outline"
                            className="mt-3 border-green-300 bg-green-50 text-green-700 dark:border-green-700 dark:bg-green-950/50 dark:text-green-400"
                        >
                            Disetujui dan diterbitkan
                        </Badge>
                    </div>

                    <dl className="mt-6 space-y-3 text-sm">
                        <div className="flex flex-col gap-0.5 border-b pb-3 sm:flex-row sm:gap-4">
                            <dt className="w-32 shrink-0 text-muted-foreground">
                                Disetujui
                            </dt>
                            <dd className="font-medium">{approvedAt}</dd>
                        </div>
                        <div className="flex flex-col gap-0.5 border-b pb-3 sm:flex-row sm:gap-4">
                            <dt className="w-32 shrink-0 text-muted-foreground">
                                Penyetuju
                            </dt>
                            <dd className="font-medium">
                                {verification.approver.name ?? "—"}
                            </dd>
                        </div>
                        <div className="flex flex-col gap-0.5 sm:flex-row sm:gap-4">
                            <dt className="w-32 shrink-0 text-muted-foreground">
                                Jabatan
                            </dt>
                            <dd className="font-medium">
                                {verification.approver.position ??
                                    verification.approver.job_title ??
                                    "—"}
                            </dd>
                        </div>
                    </dl>

                    <div className="mt-8 flex items-start gap-2 rounded-xl bg-muted/50 p-4 text-xs text-muted-foreground">
                        <ShieldCheck className="mt-0.5 size-4 shrink-0" aria-hidden />
                        <p>
                            Halaman ini hanya menampilkan hasil verifikasi.
                            Isi memo tidak ditampilkan untuk menjaga
                            kerahasiaan dokumen.
                        </p>
                    </div>
                </div>
            </div>
        </>
    );
}
