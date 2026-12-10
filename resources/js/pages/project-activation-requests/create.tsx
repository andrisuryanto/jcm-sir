import { Head, Link, useForm, usePage } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";

import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { appConfig } from "@/config/app";
import type { SharedProps } from "@/types/navigation";

type FormData = {
    project_code: string;
    requester_nrp: string;
    requester_name: string;
};

export default function ProjectActivationRequestCreate() {
    const { flash } = usePage<SharedProps>().props;
    const { data, setData, post, processing, errors, reset } =
        useForm<FormData>({
            project_code: "",
            requester_nrp: "",
            requester_name: "",
        });

    function submit(e: React.FormEvent) {
        e.preventDefault();
        post(route("project-activation-request.store"), {
            onSuccess: () => reset(),
        });
    }

    return (
        <>
            <Head
                title={`Request Aktivasi Proyek | ${appConfig.name}`}
            />

            <div className="flex min-h-dvh flex-col items-center justify-center bg-background p-4">
                <div className="w-full max-w-sm">
                    <div className="mb-8 flex flex-col items-center gap-3 text-center">
                        <img
                            src="/images/logo/logo.png"
                            alt={`${appConfig.name} logo`}
                            className="size-16 object-contain"
                        />
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight">
                                Request aktivasi proyek
                            </h1>
                            <p className="mt-0.5 text-sm text-muted-foreground">
                                Sampaikan kode proyek Anda agar administrator
                                dapat menindaklanjuti pengaktifan proyek.
                            </p>
                        </div>
                    </div>

                    {flash?.success && (
                        <Alert variant="success" className="mb-4">
                            <AlertTitle>Pengajuan terkirim</AlertTitle>
                            <AlertDescription>
                                {flash.success}
                            </AlertDescription>
                        </Alert>
                    )}

                    <form onSubmit={submit} noValidate>
                        <FieldGroup className="flex flex-col gap-4">
                            <Field data-invalid={!!errors.project_code}>
                                <FieldLabel htmlFor="project_code">
                                    Kode proyek (PKP)
                                </FieldLabel>
                                <Input
                                    id="project_code"
                                    type="text"
                                    inputMode="numeric"
                                    autoComplete="off"
                                    placeholder="001"
                                    maxLength={3}
                                    value={data.project_code}
                                    onChange={(e) =>
                                        setData(
                                            "project_code",
                                            e.target.value
                                                .replace(/\D/g, "")
                                                .slice(0, 3),
                                        )
                                    }
                                    className="h-11 font-mono"
                                    aria-invalid={!!errors.project_code}
                                />
                                <FieldDescription>
                                    Tepat 3 digit angka.
                                </FieldDescription>
                                <FieldError>{errors.project_code}</FieldError>
                            </Field>

                            <Field data-invalid={!!errors.requester_nrp}>
                                <FieldLabel htmlFor="requester_nrp">
                                    NRP pengaju
                                </FieldLabel>
                                <Input
                                    id="requester_nrp"
                                    type="text"
                                    autoCapitalize="characters"
                                    autoComplete="off"
                                    placeholder="NRP00123"
                                    value={data.requester_nrp}
                                    onChange={(e) =>
                                        setData(
                                            "requester_nrp",
                                            e.target.value.toUpperCase(),
                                        )
                                    }
                                    className="h-11"
                                    aria-invalid={!!errors.requester_nrp}
                                />
                                <FieldError>
                                    {errors.requester_nrp}
                                </FieldError>
                            </Field>

                            <Field data-invalid={!!errors.requester_name}>
                                <FieldLabel htmlFor="requester_name">
                                    Nama pengaju
                                </FieldLabel>
                                <Input
                                    id="requester_name"
                                    type="text"
                                    autoComplete="name"
                                    placeholder="Nama lengkap"
                                    value={data.requester_name}
                                    onChange={(e) =>
                                        setData(
                                            "requester_name",
                                            e.target.value,
                                        )
                                    }
                                    className="h-11"
                                    aria-invalid={!!errors.requester_name}
                                />
                                <FieldDescription>
                                    Administrator akan memverifikasi data
                                    pengaju sebelum memproses pengajuan.
                                </FieldDescription>
                                <FieldError>
                                    {errors.requester_name}
                                </FieldError>
                            </Field>

                            <Button
                                type="submit"
                                className="h-11 w-full"
                                disabled={processing}
                            >
                                {processing
                                    ? "Memproses..."
                                    : "Kirim pengajuan"}
                            </Button>
                        </FieldGroup>
                    </form>

                    <Link
                        href={route("login")}
                        className="mt-6 inline-flex min-h-9 w-full items-center justify-center gap-2 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        Kembali masuk
                    </Link>
                </div>
            </div>
        </>
    );
}
