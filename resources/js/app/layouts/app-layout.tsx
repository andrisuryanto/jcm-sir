import { Head, usePage } from "@inertiajs/react";
import { useEffect, useState, type ReactNode } from "react";

import { appConfig } from "@/config/app";
import { activeRole } from "@/lib/nav-utils";
import { cn } from "@/lib/utils";
import type { SharedProps } from "@/types/navigation";

import { AppTopbar } from "./app-topbar";
import { BottomNavigation } from "./bottom-navigation";
import { DesktopSidebar } from "./app-sidebar";
import { MobileDrawer } from "./mobile-drawer";

interface AppLayoutProps {
    title: string;
    /** Deskripsi singkat di bawah judul (opsional). */
    description?: string;
    children: ReactNode;
    /**
     * Jika diisi → mode navigasi: topbar solid dengan back button dan judul di tengah.
     * Cocok untuk halaman form atau detail.
     */
    backHref?: string;
    /** Slot aksi di kanan topbar (hanya di mode navigasi / `backHref` diisi). */
    actions?: ReactNode;
    /**
     * Sembunyikan bottom navigation. Default mengikuti mode navigasi
     * (`backHref` diisi). Set `false` untuk memaksa tetap tampil.
     */
    hideBottomNav?: boolean;
}

export default function AppLayout({
    title,
    description,
    children,
    backHref,
    actions,
    hideBottomNav,
}: AppLayoutProps) {
    const page = usePage<SharedProps>();
    const user = page.props.auth.user;
    const role = activeRole(user);
    const isNavMode = Boolean(backHref);
    const shouldHideBottomNav = hideBottomNav ?? isNavMode;
    const [mobileDrawerOpen, setMobileDrawerOpen] = useState(false);

    useEffect(() => {
        // placeholder untuk efek navigasi di masa depan
    }, [page.url]);

    return (
        <>
            <Head title={`${title} | ${appConfig.name}`} />

            <div className="min-h-dvh bg-content text-foreground">
                <DesktopSidebar user={user} />

                <div className="lg:pl-64">
                    <AppTopbar
                        title={title}
                        user={user}
                        backHref={backHref}
                        actions={actions}
                    />

                    <main
                        className={cn(
                            "mx-auto w-full max-w-5xl px-4 lg:px-8",
                            // Padding atas: mode default dapat ruang untuk heading
                            isNavMode ? "py-4 lg:py-6" : "pt-2 pb-4 lg:py-6",
                            // Ruang bawah untuk bottom nav
                            !shouldHideBottomNav &&
                                "pb-[calc(6rem+env(safe-area-inset-bottom))] lg:pb-6",
                        )}
                    >
                        {/*
                         * Mode default: heading besar di dalam konten — hanya mobile.
                         * Desktop sudah menampilkan judul di topbar (lg:block).
                         */}
                        {!isNavMode && (
                            <div className="mb-4 lg:hidden">
                                <h1 className="text-2xl font-bold tracking-tight">
                                    {title}
                                </h1>
                                {description && (
                                    <p className="mt-0.5 text-sm text-muted-foreground">
                                        {description}
                                    </p>
                                )}
                            </div>
                        )}

                        {children}
                    </main>
                </div>

                {!shouldHideBottomNav && (
                    <>
                        <BottomNavigation
                            role={role}
                            canCreateInspection={page.props.can.create_inspection}
                            onMore={() => setMobileDrawerOpen(true)}
                            moreOpen={mobileDrawerOpen}
                        />
                        <MobileDrawer
                            open={mobileDrawerOpen}
                            onOpenChange={setMobileDrawerOpen}
                            user={user}
                        />
                    </>
                )}
            </div>
        </>
    );
}
