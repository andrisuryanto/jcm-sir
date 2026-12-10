import { Link } from "@inertiajs/react";
import { Ellipsis } from "lucide-react";

import {
    adminBottomNavItems,
    adminCreateAction,
    bottomNavItems,
    bottomNavItemsByRole,
    createAction,
} from "@/config/navigation";
import { canSee, isNavActive, routeExists } from "@/lib/nav-utils";
import { cn } from "@/lib/utils";
import type { NavItem, UserRole } from "@/types/navigation";

interface BottomNavigationProps {
    role: UserRole;
    canCreateInspection: boolean;
    onMore?: () => void;
    moreOpen?: boolean;
}

function TabLink({ item }: { item: NavItem }) {
    const active = isNavActive(item);
    const exists = routeExists(item.routeName);
    const Icon = item.icon;

    const inner = (
        <>
            <span
                className={cn(
                    "flex size-10 items-center justify-center rounded-full transition-all duration-200",
                    active
                        ? "bg-primary text-primary-foreground shadow-sm shadow-primary/25"
                        : "text-muted-foreground",
                )}
            >
                <Icon className="size-5" aria-hidden />
            </span>
            <span
                className={cn(
                    "text-[10px] font-medium leading-none transition-colors",
                    active ? "text-primary" : "text-muted-foreground",
                )}
            >
                {item.title}
            </span>
        </>
    );

    return (
        <li className="flex flex-1 justify-center">
            {exists ? (
                <Link
                    href={route(item.routeName)}
                    aria-current={active ? "page" : undefined}
                    className="flex flex-col items-center justify-center gap-1 py-2"
                >
                    {inner}
                </Link>
            ) : (
                /* Route belum ada (Phase 2+) — tampil disabled */
                <span
                    className="flex flex-col items-center justify-center gap-1 py-2 opacity-40"
                    aria-disabled="true"
                    title={`${item.title} (segera hadir)`}
                >
                    {inner}
                </span>
            )}
        </li>
    );
}

function MoreButton({
    active,
    onClick,
}: {
    active: boolean;
    onClick: () => void;
}) {
    return (
        <li className="flex flex-1 justify-center">
            <button
                type="button"
                onClick={onClick}
                aria-haspopup="dialog"
                aria-expanded={active}
                className="flex min-h-11 flex-col items-center justify-center gap-1 py-2"
            >
                <span
                    className={cn(
                        "flex size-10 items-center justify-center rounded-full transition-all duration-200",
                        active
                            ? "bg-primary text-primary-foreground shadow-sm shadow-primary/25"
                            : "text-muted-foreground",
                    )}
                >
                    <Ellipsis className="size-5" aria-hidden />
                </span>
                <span
                    className={cn(
                        "text-[10px] font-medium leading-none transition-colors",
                        active ? "text-primary" : "text-muted-foreground",
                    )}
                >
                    Lainnya
                </span>
            </button>
        </li>
    );
}

function FabButton({ action }: { action: NavItem }) {
    const CreateIcon = action.icon;
    return (
        <li className="flex flex-1 items-center justify-center">
            <Link
                href={`${route(action.routeName)}${action.hash ?? ""}`}
                aria-label={action.title}
                className={cn(
                    // Ukuran lebih besar dari tab biasa — center of attention
                    "flex size-14 items-center justify-center rounded-full",
                    "bg-primary text-primary-foreground",
                    "shadow-lg shadow-primary/35",
                    // Efek ring berkilau
                    "ring-4 ring-primary/20",
                    "transition-all duration-150 active:scale-95 hover:ring-primary/35",
                )}
            >
                <CreateIcon className="size-6" aria-hidden />
            </Link>
        </li>
    );
}

/**
 * Navigasi bawah mengambang — hanya mobile (lg ke atas disembunyikan).
 *
 * Susunan 5 slot:
 *   Beranda · SIR · [FAB Buat SIR] · Memo · Lainnya (Admin Proyek) / Profil
 * Admin Sistem:
 *   Beranda · Proyek · [FAB Tambah Proyek] · User baru · Profil
 */
export function BottomNavigation({
    role,
    canCreateInspection,
    onMore,
    moreOpen = false,
}: BottomNavigationProps) {
    const roleItems = bottomNavItemsByRole[role] ?? bottomNavItems;
    const items = role === "admin"
        ? adminBottomNavItems
        : roleItems.filter((item) => canSee(item, role));
    const fabAction = role === "admin" ? adminCreateAction : createAction;
    const showCreate = role === "admin" || canCreateInspection;
    const showMore = role === "project_admin" && Boolean(onMore);
    const trailingItems = showMore ? items.slice(2, 3) : items.slice(2, 4);

    return (
        <nav
            aria-label="Navigasi bawah"
            className="fixed inset-x-0 bottom-0 z-40 lg:hidden"
            style={{ paddingBottom: "env(safe-area-inset-bottom)" }}
        >
            <div className="mx-3 mb-3 flex h-[4.25rem] items-center rounded-2xl border border-border/60 bg-card/95 px-2 shadow-xl shadow-black/[0.08] backdrop-blur supports-[backdrop-filter]:bg-card/88">
                <ul className="flex w-full items-center">
                    {showCreate ? (
                        <>
                            {items.slice(0, 2).map((item) => (
                                <TabLink key={item.routeName} item={item} />
                            ))}
                            <FabButton action={fabAction} />
                            {trailingItems.map((item) => (
                                <TabLink key={item.routeName} item={item} />
                            ))}
                            {showMore && (
                                <MoreButton
                                    active={moreOpen}
                                    onClick={onMore!}
                                />
                            )}
                        </>
                    ) : (
                        <>
                            {(showMore ? items.slice(0, 4) : items.slice(0, 5)).map(
                                (item) => (
                                    <TabLink key={item.routeName} item={item} />
                                ),
                            )}
                            {showMore && (
                                <MoreButton
                                    active={moreOpen}
                                    onClick={onMore!}
                                />
                            )}
                        </>
                    )}
                </ul>
            </div>
        </nav>
    );
}
