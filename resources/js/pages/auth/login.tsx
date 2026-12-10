import { Head, Link, useForm } from "@inertiajs/react";

import { Button } from "@/components/ui/button";
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { appConfig } from "@/config/app";

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({
        nrp: "",
        password: "",
        remember: false,
    });

    function submit(e: React.FormEvent) {
        e.preventDefault();
        post(route("login.store"));
    }

    return (
        <>
            <Head title={`Masuk | ${appConfig.name}`} />

            <div className="flex min-h-dvh flex-col items-center justify-center bg-background p-4">
                <div className="w-full max-w-sm">
                    {/* ── Brand ── */}
                    <div className="mb-8 flex flex-col items-center gap-3 text-center">
                        <img
                            src="/images/logo/logo.png"
                            alt={`${appConfig.name} logo`}
                            className="size-16 object-contain"
                        />
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight">
                                {appConfig.name}
                            </h1>
                            <p className="mt-0.5 text-sm text-muted-foreground">
                                {appConfig.description}
                            </p>
                        </div>
                    </div>

                    {/* ── Form ── */}
                    <form onSubmit={submit} noValidate>
                        <FieldGroup className="flex flex-col gap-4">
                            <Field data-invalid={!!errors.nrp}>
                                <FieldLabel htmlFor="nrp">NRP</FieldLabel>
                                <Input
                                    id="nrp"
                                    type="text"
                                    autoCapitalize="characters"
                                    autoComplete="username"
                                    placeholder="NRP00123"
                                    value={data.nrp}
                                    onChange={(e) =>
                                        setData("nrp", e.target.value)
                                    }
                                    className="h-11"
                                    aria-invalid={!!errors.nrp}
                                />
                                <FieldError>{errors.nrp}</FieldError>
                            </Field>

                            <Field data-invalid={!!errors.password}>
                                <FieldLabel htmlFor="password">
                                    Password
                                </FieldLabel>
                                <Input
                                    id="password"
                                    type="password"
                                    autoComplete="current-password"
                                    value={data.password}
                                    onChange={(e) =>
                                        setData("password", e.target.value)
                                    }
                                    className="h-11"
                                    aria-invalid={!!errors.password}
                                />
                                <FieldError>{errors.password}</FieldError>
                            </Field>

                            <label className="flex min-h-9 items-center gap-2 text-sm text-muted-foreground">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(e) =>
                                        setData("remember", e.target.checked)
                                    }
                                    className="size-4 accent-primary"
                                />
                                Ingat saya
                            </label>

                            <Button
                                type="submit"
                                className="h-11 w-full"
                                disabled={processing}
                            >
                                {processing ? "Memproses..." : "Masuk"}
                            </Button>
                        </FieldGroup>
                    </form>

                    <p className="mt-6 text-center text-sm text-muted-foreground">
                        Proyek Anda belum aktif?{" "}
                        <Link
                            href={route("project-activation-request.create")}
                            className="font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Ajukan aktivasi proyek
                        </Link>
                    </p>
                </div>
            </div>
        </>
    );
}
