import { createRoot, type Root } from "react-dom/client";
import {
    createInertiaApp,
    type ResolvedComponent,
    router,
} from "@inertiajs/react";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { QueryClientProvider } from "@tanstack/react-query";
import { ReactQueryDevtools } from "@tanstack/react-query-devtools";
import { Toaster } from "@/components/ui/sonner";
import { toast } from "sonner";
import { useEffect, useRef, useState } from "react";

import { ThemeProvider } from "@/app/providers/ThemeProvider";
import { queryClient } from "@/lib/queryClient";
import type { SharedProps } from "@/types/navigation";

// ── Tipe page component yang bisa punya .skeleton ─────────────────────────────

type PageComponent = React.ComponentType & {
    /**
     * Skeleton yang dirender saat meninggalkan halaman ini menuju halaman lain.
     * Kalau ingin layout (sidebar/navbar) tetap tampil, bungkus sendiri di sini:
     *
     *   DivisionsIndex.skeleton = () => (
     *       <AppLayout><DivisionsIndexSkeleton /></AppLayout>
     *   );
     */
    skeleton?: React.ComponentType;
    layout?: (page: React.ReactNode) => React.ReactNode;
};

// Daftar page (lazy). Dipakai untuk me-resolve komponen dari NAMA page.
const pages = import.meta.glob<{ default: PageComponent }>("./pages/**/*.tsx");

// ── Flash toast ───────────────────────────────────────────────────────────────
// Tidak memakai usePage(): hook ini hanya valid di dalam <App> Inertia,
// sedangkan InertiaApp berada di luar <App>. Cukup dengarkan event router.

type Flash = SharedProps["flash"];

function showFlash(flash?: Flash) {
    if (flash?.success)
        toast.success(flash.success, { id: `s:${flash.success}` });
    if (flash?.error) toast.error(flash.error, { id: `e:${flash.error}` });
}

function useFlashToasts(initialFlash?: Flash) {
    useEffect(() => {
        // Flash pada initial page load
        showFlash(initialFlash);

        // Flash pada setiap navigasi / request sukses berikutnya
        return router.on("success", (event) => {
            showFlash(
                (event.detail.page.props as unknown as SharedProps).flash,
            );
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);
}

// ── InertiaApp — kelola skeleton saat navigasi ────────────────────────────────

function InertiaApp({
    App,
    props,
}: {
    App: React.ComponentType<any>;
    props: any;
}) {
    /** Nama page aktif (string), mis. "Divisions/Index". */
    const currentName = useRef<string>(props.initialPage.component);
    /** True selama ada visit yang berjalan; mencegah skeleton "nyangkut". */
    const navigating = useRef(false);

    const [Skeleton, setSkeleton] = useState<React.ComponentType | null>(null);

    useFlashToasts((props.initialPage.props as SharedProps).flash);

    useEffect(() => {
        const offStart = router.on("start", async (event) => {
            const visit = event.detail.visit;

            // Skeleton hanya untuk pindah halaman (GET penuh),
            // bukan form submit, partial reload, atau preserveState.
            if (
                visit.method !== "get" ||
                visit.only.length > 0 ||
                visit.preserveState === true
            ) {
                return;
            }

            navigating.current = true;

            // Module sudah ter-cache karena halaman ini sedang aktif.
            const mod = await pages[`./pages/${currentName.current}.tsx`]?.();

            // Navigasi sudah selesai selagi menunggu → jangan tampilkan skeleton.
            if (!navigating.current) return;

            const skeleton = mod?.default.skeleton ?? null;
            setSkeleton(() => skeleton);
        });

        const offNavigate = router.on("navigate", (event) => {
            currentName.current = event.detail.page.component;
        });

        // 'finish' selalu dipanggil (sukses / cancel / error).
        const offFinish = router.on("finish", () => {
            navigating.current = false;
            setSkeleton(null);
        });

        return () => {
            offStart();
            offNavigate();
            offFinish();
        };
    }, []);

    return (
        <>
            {/*
              <App> HARUS tetap mounted. Kalau di-unmount, state halaman Inertia
              (useState di dalam App) hilang dan ia kembali ke initialPage.
              display: contents → wrapper tidak memengaruhi layout.
            */}
            <div style={{ display: Skeleton ? "none" : "contents" }}>
                <App {...props} />
            </div>

            {Skeleton && (
                <div aria-busy="true" aria-live="polite">
                    <Skeleton />
                </div>
            )}
        </>
    );
}

// ── Inertia bootstrap ─────────────────────────────────────────────────────────

createInertiaApp({
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.tsx`,
            import.meta.glob<ResolvedComponent>("./pages/**/*.tsx"),
        ),
    setup({ el, App, props }) {
        // Cegah createRoot() ganda pada container yang sama (HMR Vite).
        const container = el as HTMLElement & { __reactRoot?: Root };
        const root = (container.__reactRoot ??= createRoot(container));

        root.render(
            <QueryClientProvider client={queryClient}>
                <ThemeProvider defaultTheme="system" storageKey="vite-ui-theme">
                    <InertiaApp App={App} props={props} />
                    <Toaster richColors position="top-right" />
                    {import.meta.env.DEV && false && (
                        <ReactQueryDevtools initialIsOpen={false} />
                    )}
                </ThemeProvider>
            </QueryClientProvider>,
        );
    },
});
