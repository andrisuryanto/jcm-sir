import { Head, Link, useForm, usePage } from "@inertiajs/react";
import { ArrowLeft, LogOut } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { appConfig } from "@/config/app";
import { logout } from "@/lib/user";
import type { SharedProps } from "@/types/navigation";

export default function ChangePassword() {
    const mustChange = usePage<SharedProps>().props.auth.user.must_change_password;
    const { data, setData, post, processing, errors } = useForm({
        current_password: "",
        password: "",
        password_confirmation: "",
    });

    return (
        <>
            <Head title={`Ganti Password | ${appConfig.name}`} />
            <div className="flex min-h-dvh items-center justify-center bg-background p-4">
                <div className="w-full max-w-sm space-y-6">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-bold tracking-tight">
                            Ganti password
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {mustChange
                                ? "Password sementara harus diganti sebelum melanjutkan."
                                : "Perbarui password akun Anda."}
                        </p>
                    </div>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            post(route("password.change.store"));
                        }}
                        className="space-y-4"
                    >
                        <div className="space-y-2">
                            <Label htmlFor="current_password">Password saat ini</Label>
                            <Input
                                id="current_password"
                                type="password"
                                autoComplete="current-password"
                                value={data.current_password}
                                onChange={(e) => setData("current_password", e.target.value)}
                                className="h-11"
                            />
                            {errors.current_password && (
                                <p className="text-sm text-destructive">
                                    {errors.current_password}
                                </p>
                            )}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="password">Password baru</Label>
                            <Input
                                id="password"
                                type="password"
                                autoComplete="new-password"
                                value={data.password}
                                onChange={(e) => setData("password", e.target.value)}
                                className="h-11"
                            />
                            {errors.password && (
                                <p className="text-sm text-destructive">{errors.password}</p>
                            )}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="password_confirmation">
                                Konfirmasi password baru
                            </Label>
                            <Input
                                id="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                value={data.password_confirmation}
                                onChange={(e) => setData("password_confirmation", e.target.value)}
                                className="h-11"
                            />
                        </div>

                        <Button
                            type="submit"
                            className="h-11 w-full"
                            disabled={processing}
                        >
                            {processing ? "Menyimpan..." : "Simpan password"}
                        </Button>
                    </form>

                    <div className="text-center">
                        {mustChange ? (
                            <button
                                type="button"
                                onClick={logout}
                                className="inline-flex min-h-9 items-center justify-center gap-2 text-sm text-muted-foreground transition-colors hover:text-foreground"
                            >
                                <LogOut className="size-4" aria-hidden />
                                Keluar
                            </button>
                        ) : (
                            <Link
                                href={route("profile.edit")}
                                className="inline-flex min-h-9 items-center justify-center gap-2 text-sm text-muted-foreground transition-colors hover:text-foreground"
                            >
                                <ArrowLeft className="size-4" aria-hidden />
                                Kembali ke profil
                            </Link>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
