import { Head, Link, usePage } from "@inertiajs/react";
import { ArrowLeft, Copy } from "lucide-react";
import { toast } from "sonner";

import { Button } from "@/components/ui/button";
import { appConfig } from "@/config/app";

type Props = { temporary_password: string; redirect_to: string };

export default function TemporaryPassword() {
    const { temporary_password, redirect_to } = usePage<Props>().props;

    function copy() {
        navigator.clipboard
            .writeText(temporary_password)
            .then(() => toast.success("Password sementara disalin."))
            .catch(() => toast.error("Gagal menyalin. Silakan salin manual."));
    }

    return (
        <>
            <Head title={`Password Sementara | ${appConfig.name}`} />
            <div className="flex min-h-dvh items-center justify-center bg-background p-4">
                <div className="w-full max-w-md space-y-6">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-bold tracking-tight">
                            Password sementara
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Salin password ini sekarang. Halaman ini tidak dapat
                            dibuka lagi setelah ditinggalkan.
                        </p>
                    </div>

                    <div className="rounded-2xl border bg-card p-5">
                        <p className="font-mono text-2xl font-semibold tracking-widest">
                            {temporary_password}
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            className="mt-4 min-h-11 w-full"
                            onClick={copy}
                        >
                            <Copy className="size-4" aria-hidden />
                            Salin password
                        </Button>
                    </div>

                    <Button
                        nativeButton={false}
                        render={<Link href={redirect_to} />}
                        className="h-11 w-full"
                    >
                        Selesai
                    </Button>

                    <div className="text-center">
                        <Link
                            href={redirect_to}
                            className="inline-flex min-h-9 items-center justify-center gap-2 text-sm text-muted-foreground transition-colors hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" aria-hidden />
                            Kembali
                        </Link>
                    </div>
                </div>
            </div>
        </>
    );
}
