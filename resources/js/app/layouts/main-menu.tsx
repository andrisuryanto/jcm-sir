import { Link, usePage } from "@inertiajs/react";

import { mainNavGroups } from "@/config/navigation";
import { canSee, isNavActive } from "@/lib/nav-utils";
import { cn } from "@/lib/utils";
import type { SharedProps, UserRole } from "@/types/navigation";

interface MainMenuProps {
    role: UserRole;
    /** Dipanggil setelah item diklik, mis. untuk menutup drawer. */
    onNavigate?: () => void;
    className?: string;
}

/** Daftar menu utama, dipakai bersama oleh MobileDrawer dan DesktopSidebar. */
export function MainMenu({ role, onNavigate, className }: MainMenuProps) {
    const {
        can,
        pending_approvals_count: pendingApprovalsCount,
        pending_project_activation_requests_count:
            pendingActivationRequestsCount,
    } = usePage<SharedProps>().props;
    const canSwitchProject = can.switch_project;
    const badgeCounts = {
        pending_approvals_count: pendingApprovalsCount,
        pending_project_activation_requests_count:
            pendingActivationRequestsCount,
    } as const;
    const badgeLabels = {
        pending_approvals_count: (count: number) =>
            `${count} persetujuan menunggu`,
        pending_project_activation_requests_count: (count: number) =>
            `${count} pengajuan belum diproses`,
    } as const;

    return (
        <nav
            aria-label="Menu utama"
            className={cn("flex flex-col gap-6", className)}
        >
            {mainNavGroups.map((group, index) => {
                const items = group.items.filter(
                    (item) =>
                        canSee(item, role) &&
                        (item.routeName !== "projects.select" || canSwitchProject),
                );
                if (items.length === 0) return null;

                return (
                    <div
                        key={group.label ?? index}
                        className="flex flex-col gap-1"
                    >
                        {group.label && (
                            <p className="px-3 pb-1 text-xs font-medium text-muted-foreground">
                                {group.label}
                            </p>
                        )}
                        {items.map((item) => {
                            const active = isNavActive(item);
                            const Icon = item.icon;
                            const badgeCount =
                                item.badge === undefined
                                    ? 0
                                    : badgeCounts[item.badge];
                            const badgeLabel =
                                item.badge === undefined
                                    ? ""
                                    : badgeLabels[item.badge](badgeCount);

                            return (
                                <Link
                                    key={item.routeName}
                                    href={route(item.routeName)}
                                    onClick={onNavigate}
                                    aria-current={active ? "page" : undefined}
                                    className={cn(
                                        "flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors",
                                        active
                                            ? "bg-primary/10 text-primary"
                                            : "text-foreground/80 hover:bg-accent hover:text-accent-foreground",
                                    )}
                                >
                                    <Icon
                                        className="size-5 shrink-0"
                                        aria-hidden
                                    />
                                    <span className="min-w-0 flex-1">
                                        {item.title}
                                    </span>
                                    {badgeCount > 0 && (
                                        <span
                                            className="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-destructive px-1.5 py-0.5 text-[10px] font-semibold text-destructive-foreground"
                                            aria-label={badgeLabel}
                                        >
                                            {badgeCount}
                                        </span>
                                    )}
                                </Link>
                            );
                        })}
                    </div>
                );
            })}
        </nav>
    );
}
