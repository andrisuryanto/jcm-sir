import { Building2 } from "lucide-react";

import { ScrollArea } from "@/components/ui/scroll-area";
import { activeRole } from "@/lib/nav-utils";
import type { AuthUser } from "@/types/navigation";

import { AppBrand } from "./app-brand";
import { MainMenu } from "./main-menu";
import { ModeToggle } from "./mode-toggle";
import { UserSummary } from "./user-summary";

/** Sidebar tetap untuk layar lg ke atas (disembunyikan di mobile). */
export function DesktopSidebar({ user }: { user: AuthUser }) {
    return (
        <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r bg-card lg:flex">
            {/* Header — brand tanpa projectName */}
            <div className="flex h-14 items-center border-b px-4">
                <AppBrand />
            </div>

            {/* Menu */}
            <ScrollArea className="flex-1 px-3 py-4">
                <MainMenu role={activeRole(user)} />
            </ScrollArea>

            {/* Footer — UserSummary + proyek aktif + ModeToggle */}
            <div className="space-y-2 border-t p-4">
                <div className="flex items-center gap-2">
                    <div className="min-w-0 flex-1">
                        <UserSummary user={user} />
                    </div>
                    <ModeToggle />
                </div>

                {user.project && (
                    <div className="flex items-center gap-2 rounded-lg bg-muted/50 px-2.5 py-2">
                        <Building2
                            className="size-3.5 shrink-0 text-muted-foreground"
                            aria-hidden
                        />
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-[11px] font-medium leading-tight">
                                {user.project.name}
                            </p>
                            <p className="font-mono text-[10px] text-muted-foreground">
                                {user.project.code}
                            </p>
                        </div>
                    </div>
                )}
            </div>
        </aside>
    );
}
