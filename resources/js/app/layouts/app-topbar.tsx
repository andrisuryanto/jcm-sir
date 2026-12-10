import { Link, router } from "@inertiajs/react";
import { ArrowLeft, Search, X } from "lucide-react";
import { useState, type ReactNode } from "react";

import { NotificationBell } from "@/components/shared/notification-bell";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { appConfig } from "@/config/app";
import type { AuthUser } from "@/types/navigation";

import { ModeToggle } from "./mode-toggle";
import { UserMenu } from "./user-menu";

// ── Search Dialog ─────────────────────────────────────────────────────────────

function SearchDialog({
    open,
    onClose,
}: {
    open: boolean;
    onClose: () => void;
}) {
    const [query, setQuery] = useState("");

    function handleSearch(e: React.FormEvent) {
        e.preventDefault();
        if (!query.trim()) return;
        onClose();
        router.get(
            route("findings.index"),
            { search: query.trim() },
            { preserveState: false },
        );
    }

    return (
        <Dialog open={open} onOpenChange={(v) => !v && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Cari SIR</DialogTitle>
                </DialogHeader>
                <form onSubmit={handleSearch} className="flex gap-2 pt-1">
                    <div className="relative flex-1">
                        <Search
                            className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden
                        />
                        <Input
                            autoFocus
                            type="search"
                            placeholder="Nomor dokumen, area, uraian…"
                            className="h-11 pl-9"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                        />
                    </div>
                    <Button type="submit" className="h-11">
                        Cari
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}

// ── Topbar ────────────────────────────────────────────────────────────────────

interface AppTopbarProps {
    title: string;
    user: AuthUser;
    backHref?: string;
    actions?: ReactNode;
    onAvatarClick?: () => void;
}

export function AppTopbar({
    title,
    user,
    backHref,
    actions,
    onAvatarClick,
}: AppTopbarProps) {
    const isNavMode = Boolean(backHref);
    const [searchOpen, setSearchOpen] = useState(false);

    return (
        <>
            <SearchDialog
                open={searchOpen}
                onClose={() => setSearchOpen(false)}
            />

            <header
                className={
                    isNavMode
                        ? "sticky top-0 z-30 border-b bg-background/95 pt-[env(safe-area-inset-top)] backdrop-blur supports-backdrop-filter:bg-background/80"
                        : "sticky top-0 z-30 bg-transparent pt-[env(safe-area-inset-top)] lg:border-b lg:bg-background/95 lg:backdrop-blur"
                }
            >
                <div className="bg-background/95 backdrop-blur supports-backdrop-filter:bg-background/80 mx-auto flex h-14 max-w-5xl items-center px-4 lg:px-8">
                    {isNavMode ? (
                        /* ── Mode navigasi (halaman form/detail) ── */
                        <>
                            <Link
                                href={backHref!}
                                aria-label="Kembali"
                                className="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-foreground/80 transition-colors hover:bg-muted"
                            >
                                <ArrowLeft className="size-5" aria-hidden />
                            </Link>

                            <h1 className="min-w-0 flex-1 truncate text-center text-base font-semibold lg:text-left">
                                {title}
                            </h1>

                            <div className="flex size-10 shrink-0 items-center justify-end">
                                {actions}
                            </div>

                            {/* Desktop */}
                            <div className="hidden items-center gap-1 lg:flex">
                                <ModeToggle />
                                <UserMenu user={user} />
                            </div>
                        </>
                    ) : (
                        /* ── Mode default (halaman list/dashboard) ── */
                        <>
                            {/*
                             * Mobile: 3 kolom simetris agar brand selalu center.
                             * grid-cols-[1fr_auto_1fr]: kiri & kanan sama lebar,
                             * tengah hanya selebar kontennya.
                             * Desktop: flex biasa (sidebar yang menampilkan brand).
                             */}

                            {/* Mobile layout — 3 kolom */}
                            <div className="grid w-full grid-cols-[1fr_auto_1fr] items-center lg:hidden">
                                {/* Kiri: Search */}
                                <div className="flex items-center">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        onClick={() => setSearchOpen(true)}
                                        aria-label="Cari SIR"
                                        className="size-10 rounded-full text-muted-foreground sm:size-9"
                                    >
                                        <Search
                                            className="size-5"
                                            aria-hidden
                                        />
                                    </Button>
                                </div>

                                {/* Tengah: Logo + brand */}
                                <Link
                                    href={route(
                                        user.system_role === "admin"
                                            ? "admin.dashboard"
                                            : "home",
                                    )}
                                    className="flex items-center gap-2 rounded-lg outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    aria-label={
                                        user.system_role === "admin"
                                            ? "Ringkasan Sistem"
                                            : "Beranda"
                                    }
                                >
                                    <img
                                        src="/images/logo/logo.png"
                                        alt={`${appConfig.name} Logo`}
                                        className="size-6 object-contain"
                                    />
                                    <span className="text-xl font-bold tracking-tight">
                                        {appConfig.name}
                                    </span>
                                </Link>

                                {/* Kanan: Notifikasi + ModeToggle */}
                                <div className="flex items-center justify-end gap-1">
                                    <ModeToggle />
                                    <NotificationBell user={user} />
                                </div>
                            </div>

                            {/* Desktop layout — tanpa brand (sidebar sudah menampilkan identitas app) */}
                            <div className="hidden w-full items-center lg:flex">
                                {/* Judul halaman saja */}
                                <h1 className="min-w-0 flex-1 truncate text-lg font-semibold">
                                    {title}
                                </h1>

                                <div className="flex items-center gap-1">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        onClick={() => setSearchOpen(true)}
                                        aria-label="Cari SIR"
                                        className="size-10 rounded-full text-muted-foreground sm:size-9"
                                    >
                                        <Search
                                            className="size-5"
                                            aria-hidden
                                        />
                                    </Button>
                                    <NotificationBell user={user} />
                                    <ModeToggle />
                                    <UserMenu user={user} />
                                </div>
                            </div>
                        </>
                    )}
                </div>
            </header>
        </>
    );
}
