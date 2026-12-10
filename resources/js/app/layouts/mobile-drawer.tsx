import { LogOut } from "lucide-react";

import { Button } from "@/components/ui/button";
import { ScrollArea } from "@/components/ui/scroll-area";
import {
    Drawer,
    DrawerContent,
    DrawerHeader,
    DrawerTitle,
    DrawerDescription,
} from "@/components/ui/drawer";
import { appConfig } from "@/config/app";
import { activeRole } from "@/lib/nav-utils";
import { logout } from "@/lib/user";
import type { AuthUser } from "@/types/navigation";

import { MainMenu } from "./main-menu";
import { ModeToggle } from "./mode-toggle";
import { UserSummary } from "./user-summary";

interface MobileDrawerProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    user: AuthUser;
}

export function MobileDrawer({ open, onOpenChange, user }: MobileDrawerProps) {
    return (
        <Drawer
            open={open}
            onOpenChange={onOpenChange}
            swipeDirection="down"
            showSwipeHandle
        >
            <DrawerContent className="lg:hidden">
                <DrawerHeader className="text-left">
                    <DrawerTitle>{appConfig.name}</DrawerTitle>
                    <DrawerDescription>
                        {user.project?.name ?? "Belum ada proyek"}
                    </DrawerDescription>
                </DrawerHeader>

                <ScrollArea className="flex-1 px-4 py-3">
                    <MainMenu
                        role={activeRole(user)}
                        onNavigate={() => onOpenChange(false)}
                    />
                </ScrollArea>

                <div className="flex items-center gap-2 border-t px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                    <div className="flex-1 min-w-0">
                        <UserSummary user={user} />
                    </div>
                    <ModeToggle />
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-11 shrink-0"
                        onClick={logout}
                        aria-label="Keluar"
                    >
                        <LogOut className="size-5" aria-hidden />
                    </Button>
                </div>
            </DrawerContent>
        </Drawer>
    );
}
