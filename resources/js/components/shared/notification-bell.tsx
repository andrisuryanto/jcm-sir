import { buttonVariants } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import { Link, router, usePage, usePoll } from "@inertiajs/react";
import { Bell } from "lucide-react";
import { useEffect, useState } from "react";

import { NotificationItemRow } from "@/components/shared/notification-item";
import { Button } from "@/components/ui/button";
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from "@/components/ui/popover";
import { ScrollArea } from "@/components/ui/scroll-area";
import {
    markAllNotificationsRead,
    notificationProjectLabel,
    openNotification,
} from "@/lib/notifications";
import type { AuthUser, SharedProps } from "@/types/navigation";

interface NotificationBellProps {
    user: AuthUser;
}

export function NotificationBell({ user }: NotificationBellProps) {
    const { notifications } = usePage<SharedProps>().props;
    const [open, setOpen] = useState(false);
    const [isDesktop, setIsDesktop] = useState(false);
    const count = notifications?.unread_count ?? 0;
    const recent = notifications?.recent ?? [];
    const countLabel = count > 99 ? "99+" : String(count);

    usePoll(60_000, () => ({ only: ["notifications"] }), { mode: "rest" });

    useEffect(() => {
        const media = window.matchMedia("(min-width: 1024px)");
        const sync = () => setIsDesktop(media.matches);

        sync();
        media.addEventListener("change", sync);

        return () => media.removeEventListener("change", sync);
    }, []);

    useEffect(() => {
        const reloadOnFocus = () => {
            if (document.visibilityState === "visible") {
                router.reload({ only: ["notifications"] });
            }
        };

        document.addEventListener("visibilitychange", reloadOnFocus);

        return () =>
            document.removeEventListener("visibilitychange", reloadOnFocus);
    }, []);

    const badge = count > 0 && (
        <span className="absolute -right-0.5 -top-0.5 flex min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] leading-4 font-semibold text-primary-foreground">
            {countLabel}
        </span>
    );

    if (!isDesktop) {
        return (
            <Link
                href={route("notifications.index")}
                aria-label={
                    count > 0
                        ? `${count} notifikasi belum dibaca`
                        : "Notifikasi"
                }
                className={cn(
                    buttonVariants({ variant: "outline", size: "icon" }),
                    "relative size-9 rounded-full text-muted-foreground",
                )}
            >
                <Bell className="size-5" aria-hidden />
                {badge}
            </Link>
        );
    }

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger
                aria-label={
                    count > 0
                        ? `${count} notifikasi belum dibaca`
                        : "Notifikasi"
                }
                className={cn(
                    buttonVariants({ variant: "outline", size: "icon" }),
                    "relative flex size-9 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground",
                )}
            >
                <Bell className="size-5" aria-hidden />
                {badge}
            </PopoverTrigger>

            <PopoverContent
                align="end"
                className="w-88 gap-0 p-0"
                sideOffset={8}
            >
                <div className="flex items-center justify-between gap-2 border-b px-3 py-2.5">
                    <p className="text-sm font-semibold">Notifikasi</p>
                    {count > 0 && (
                        <Button
                            size="xs"
                            variant="ghost"
                            onClick={() => markAllNotificationsRead()}
                        >
                            Tandai semua dibaca
                        </Button>
                    )}
                </div>

                <ScrollArea className="max-h-80">
                    {recent.length === 0 ? (
                        <p className="px-4 py-8 text-center text-sm text-muted-foreground">
                            Belum ada notifikasi.
                        </p>
                    ) : (
                        <div className="p-1">
                            {recent.map((notification) => (
                                <NotificationItemRow
                                    compact
                                    key={notification.id}
                                    notification={notification}
                                    projectLabel={notificationProjectLabel(
                                        user,
                                        notification.project_id,
                                    )}
                                    onOpen={(item) => {
                                        setOpen(false);
                                        openNotification(item);
                                    }}
                                />
                            ))}
                        </div>
                    )}
                </ScrollArea>

                <div className="border-t p-2">
                    <Link
                        href={route("notifications.index")}
                        onClick={() => setOpen(false)}
                        className="block rounded-lg px-3 py-2 text-center text-sm font-medium text-primary transition-colors hover:bg-muted"
                    >
                        Lihat semua notifikasi
                    </Link>
                </div>
            </PopoverContent>
        </Popover>
    );
}
