import { Link, router, usePage, usePoll } from "@inertiajs/react";
import { Inbox } from "lucide-react";

import AppLayout from "@/app/layouts/app-layout";
import { NotificationItemRow } from "@/components/shared/notification-item";
import { Badge } from "@/components/ui/badge";
import { Button, buttonVariants } from "@/components/ui/button";
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { markAllNotificationsRead, notificationProjectLabel, openNotification } from "@/lib/notifications";
import type { NotificationFilter, NotificationItem, PaginatedData } from "@/types";
import type { SharedProps } from "@/types/navigation";

interface Props {
    notification_page: PaginatedData<NotificationItem>;
    filter: NotificationFilter;
}

export default function NotificationsIndex({ notification_page, filter }: Props) {
    const { auth, notifications } = usePage<SharedProps>().props;

    usePoll(60_000, () => ({ only: ["notification_page"] }), { mode: "rest" });

    function changeFilter(value: NotificationFilter): void {
        router.get(route("notifications.index"), { filter: value }, {
            preserveScroll: true,
            preserveState: true,
        });
    }

    return (
        <AppLayout
            title="Notifikasi"
            description={`${notifications?.unread_count ?? 0} belum dibaca`}
        >
            <div className="flex flex-col gap-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Tabs
                        value={filter}
                        onValueChange={(value) => changeFilter(value as NotificationFilter)}
                    >
                        <TabsList>
                            <TabsTrigger value="unread">Belum dibaca</TabsTrigger>
                            <TabsTrigger value="all">Semua</TabsTrigger>
                        </TabsList>
                    </Tabs>

                    {notifications && notifications.unread_count > 0 && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => markAllNotificationsRead()}
                        >
                            Tandai semua dibaca
                        </Button>
                    )}
                </div>

                <div className="overflow-hidden rounded-2xl border bg-background">
                    {notification_page.data.length === 0 ? (
                        <Empty className="border-0 py-12">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Inbox aria-hidden />
                                </EmptyMedia>
                                <EmptyTitle>
                                    {filter === "unread"
                                        ? "Semua sudah dibaca"
                                        : "Belum ada notifikasi"}
                                </EmptyTitle>
                                <EmptyDescription>
                                    {filter === "unread"
                                        ? "Notifikasi baru akan muncul di sini."
                                        : "Belum ada peristiwa yang perlu Anda ketahui."}
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <div className="divide-y">
                            {notification_page.data.map((notification) => (
                                <NotificationItemRow
                                    key={notification.id}
                                    notification={notification}
                                    projectLabel={notificationProjectLabel(
                                        auth.user,
                                        notification.project_id,
                                    )}
                                    onOpen={openNotification}
                                />
                            ))}
                        </div>
                    )}
                </div>

                {notification_page.last_page > 1 && (
                    <div className="flex items-center justify-between gap-3">
                        <Link
                            href={route("notifications.index", {
                                filter,
                                page: notification_page.current_page - 1,
                            })}
                            className={`${buttonVariants({ variant: "outline", size: "sm" })} ${notification_page.current_page === 1 ? "pointer-events-none opacity-50" : ""}`}
                            aria-disabled={notification_page.current_page === 1}
                        >
                            Sebelumnya
                        </Link>
                        <Badge variant="secondary">
                            {notification_page.current_page} / {notification_page.last_page}
                        </Badge>
                        <Link
                            href={route("notifications.index", {
                                filter,
                                page: notification_page.current_page + 1,
                            })}
                            className={`${buttonVariants({ variant: "outline", size: "sm" })} ${notification_page.current_page === notification_page.last_page ? "pointer-events-none opacity-50" : ""}`}
                            aria-disabled={notification_page.current_page === notification_page.last_page}
                        >
                            Berikutnya
                        </Link>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
