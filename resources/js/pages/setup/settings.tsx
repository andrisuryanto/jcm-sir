import { Head, Link, router, usePage } from "@inertiajs/react";
import { ChevronLeft } from "lucide-react";
import { useCallback, useEffect, useRef, useState } from "react";

import { cn } from "@/lib/utils";
import type { SharedProps } from "@/types/navigation";

import { ApprovalStep } from "./steps/approval-step";
import { CategoriesStep } from "./steps/categories-step";
import { FormatStep } from "./steps/format-step";
import { GroupsStep } from "./steps/groups-step";
import { PersonnelStep } from "./steps/personnel-step";
import { WorkMasterStep } from "./steps/work-master-step";
import type { Props, SettingsTab, StepNavigation } from "./steps/types";

const tabs: Array<{ id: SettingsTab; label: string; description: string }> = [
    {
        id: "personnel",
        label: "Personel",
        description: "Kelola anggota dan akses proyek.",
    },
    {
        id: "groups",
        label: "Tim Inspeksi",
        description: "Atur site/bidang dan anggota tim.",
    },
    {
        id: "categories",
        label: "Kategori & Aspek",
        description: "Atur kategori SIR dan aspek memo.",
    },
    {
        id: "work",
        label: "Master Pekerjaan",
        description: "Atur nama pekerjaan dan area pekerjaan.",
    },
    {
        id: "format",
        label: "Format Nomor",
        description: "Atur pola nomor SIR dan memo serta judul laporan.",
    },
    {
        id: "approval",
        label: "Persetujuan",
        description: "Tentukan apakah memo perlu disetujui Kepala Proyek.",
    },
];

/**
 * Mengelola scroll horizontal tab bar:
 * - tab aktif selalu di-center saat mount / berganti tab
 * - menyediakan state untuk fade kiri/kanan (hanya muncul jika masih bisa di-scroll)
 */
function useScrollableTabs(activeId: SettingsTab) {
    const scrollRef = useRef<HTMLDivElement>(null);
    const mountedRef = useRef(false);
    const [edge, setEdge] = useState({ left: false, right: false });

    const updateEdge = useCallback(() => {
        const el = scrollRef.current;
        if (!el) return;
        const max = el.scrollWidth - el.clientWidth;
        setEdge({
            left: el.scrollLeft > 4,
            right: el.scrollLeft < max - 4,
        });
    }, []);

    // Center tab aktif (pakai scrollTo pada container, bukan scrollIntoView,
    // supaya window/halaman tidak ikut ter-scroll secara vertikal)
    useEffect(() => {
        const container = scrollRef.current;
        if (!container) return;

        const tabEl = container.querySelector<HTMLElement>(
            `[data-tab-id="${activeId}"]`,
        );
        if (!tabEl) return;

        container.scrollTo({
            left:
                tabEl.offsetLeft -
                (container.clientWidth - tabEl.offsetWidth) / 2,
            behavior: mountedRef.current ? "smooth" : "auto",
        });
        mountedRef.current = true;

        // Pertahankan fokus keyboard pada tab aktif setelah navigasi
        if (container.contains(document.activeElement)) {
            tabEl.focus({ preventScroll: true });
        }
    }, [activeId]);

    useEffect(() => {
        updateEdge();

        const el = scrollRef.current;
        if (!el) return;

        const observer = new ResizeObserver(updateEdge);
        observer.observe(el);
        window.addEventListener("orientationchange", updateEdge);

        return () => {
            observer.disconnect();
            window.removeEventListener("orientationchange", updateEdge);
        };
    }, [updateEdge]);

    return { scrollRef, edge, updateEdge };
}

export default function ProjectSettings() {
    const {
        project,
        tab,
        members,
        groups,
        group_members,
        categories,
        aspects,
        work_packages,
        work_areas,
        previews,
        approval_settings,
        eligible_approvers,
    } = usePage<Props>().props;
    const { flash } = usePage<SharedProps>().props;
    const confirmation = flash?.member_confirmation;

    const tabHref = (target: SettingsTab) =>
        route("projects.setup.edit", { project: project.id, tab: target });

    const { scrollRef, edge, updateEdge } = useScrollableTabs(tab);
    const currentIndex = tabs.findIndex((t) => t.id === tab);

    function handleKeyDown(e: React.KeyboardEvent<HTMLDivElement>) {
        const last = tabs.length - 1;
        let next = currentIndex;

        if (e.key === "ArrowRight") next = Math.min(currentIndex + 1, last);
        else if (e.key === "ArrowLeft") next = Math.max(currentIndex - 1, 0);
        else if (e.key === "Home") next = 0;
        else if (e.key === "End") next = last;
        else return;

        e.preventDefault();
        if (next === currentIndex) return;

        router.visit(tabHref(tabs[next].id), { preserveState: true });
    }

    const navigation: StepNavigation = {
        prevStep: null,
        nextStep: null,
        stepHref: () => tabHref(tab),
        canContinue: true,
        canSkip: false,
        reason: "",
    };

    return (
        <>
            <Head title={`Pengaturan ${project.name}`} />

            <div className="flex min-h-dvh flex-col bg-background text-foreground">
                <header className="sticky top-0 z-30 border-b bg-background/95 pt-[env(safe-area-inset-top)] backdrop-blur">
                    <div className="mx-auto flex h-14 max-w-2xl items-center gap-3 px-4">
                        <Link
                            href={route("home")}
                            className="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            aria-label="Kembali ke beranda"
                        >
                            <ChevronLeft className="size-5" aria-hidden />
                        </Link>
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm font-semibold">
                                Pengaturan Proyek
                            </p>
                            <p className="truncate text-xs text-muted-foreground">
                                PKP: {project.code} · {project.name}
                            </p>
                        </div>
                    </div>

                    {/*
                      Tab bar:
                      - <nav> dibatasi max-w-2xl dan di-center agar sejajar dengan
                        konten/header di desktop. Di mobile lebarnya otomatis 100%.
                      - container scroll ada DI DALAM nav sehingga lebar
                        scrollable-nya jelas.
                      - tablist memakai `w-max min-w-full` -> lebarnya mengikuti isi
                        (bukan dikunci selebar layar), jadi overflow benar-benar terjadi.
                      - scrollbar disembunyikan lewat arbitrary variant, tidak butuh
                        utility `scrollbar-none` dari plugin.
                    */}
                    <nav className="relative mx-auto w-full max-w-2xl">
                        <div
                            ref={scrollRef}
                            onScroll={updateEdge}
                            className="relative overflow-x-auto overscroll-x-contain [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                        >
                            <div
                                role="tablist"
                                aria-label="Bagian pengaturan proyek"
                                onKeyDown={handleKeyDown}
                                className="flex w-max min-w-full gap-1 px-4"
                            >
                                {tabs.map((item) => {
                                    const isActive = item.id === tab;

                                    return (
                                        <Link
                                            key={item.id}
                                            id={`tab-${item.id}`}
                                            data-tab-id={item.id}
                                            href={tabHref(item.id)}
                                            preserveState
                                            role="tab"
                                            aria-selected={isActive}
                                            aria-controls={`tabpanel-${item.id}`}
                                            tabIndex={isActive ? 0 : -1}
                                            className={cn(
                                                // min-h-11 = 44px, target sentuh yang nyaman
                                                "relative flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-sm px-3 text-sm font-medium transition-colors",
                                                "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-1",
                                                isActive
                                                    ? "text-primary"
                                                    : "text-muted-foreground hover:text-foreground active:text-foreground",
                                            )}
                                        >
                                            {item.label}
                                            <span
                                                aria-hidden
                                                className={cn(
                                                    "absolute inset-x-3 bottom-0 h-0.5 rounded-full transition-colors duration-200",
                                                    isActive
                                                        ? "bg-primary"
                                                        : "bg-transparent",
                                                )}
                                            />
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Fade hint — hanya tampil jika masih ada konten di sisi tersebut */}
                        <div
                            aria-hidden
                            className={cn(
                                "pointer-events-none absolute inset-y-0 left-0 w-8 bg-gradient-to-r from-background to-transparent transition-opacity",
                                edge.left ? "opacity-100" : "opacity-0",
                            )}
                        />
                        <div
                            aria-hidden
                            className={cn(
                                "pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-background to-transparent transition-opacity",
                                edge.right ? "opacity-100" : "opacity-0",
                            )}
                        />
                    </nav>
                </header>

                <main className="flex-1 bg-content">
                    <div
                        role="tabpanel"
                        id={`tabpanel-${tab}`}
                        aria-labelledby={`tab-${tab}`}
                        className="mx-auto w-full max-w-2xl px-4 py-6 pb-10"
                    >
                        {tab === "work" && (
                            <WorkMasterStep
                                project={project}
                                work_packages={work_packages}
                                work_areas={work_areas}
                                navigation={navigation}
                                mode="manage"
                            />
                        )}
                        {tab === "personnel" && (
                            <PersonnelStep
                                project={project}
                                members={members}
                                groups={groups}
                                group_members={group_members}
                                confirmation={confirmation}
                                navigation={navigation}
                                mode="manage"
                            />
                        )}
                        {tab === "categories" && (
                            <CategoriesStep
                                project={project}
                                categories={categories}
                                aspects={aspects}
                                navigation={navigation}
                                mode="manage"
                            />
                        )}
                        {tab === "groups" && (
                            <GroupsStep
                                project={project}
                                groups={groups}
                                group_members={group_members}
                                members={members}
                                navigation={navigation}
                                mode="manage"
                            />
                        )}
                        {tab === "format" && (
                            <FormatStep
                                project={project}
                                previews={previews}
                                navigation={navigation}
                                mode="manage"
                            />
                        )}
                        {tab === "approval" && (
                            <ApprovalStep
                                project={project}
                                approval_settings={approval_settings}
                                eligible_approvers={eligible_approvers}
                                navigation={navigation}
                                mode="manage"
                            />
                        )}
                    </div>
                </main>
            </div>
        </>
    );
}
