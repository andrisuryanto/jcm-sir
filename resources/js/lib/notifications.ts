import { router } from "@inertiajs/react";
import { toast } from "sonner";

import type { NotificationItem } from "@/types";
import type { AuthUser } from "@/types/navigation";

export function notificationProjectLabel(
    user: AuthUser,
    projectId: number | null,
): string | null {
    if (projectId === null || user.projects.length < 2) {
        return null;
    }

    return user.projects.find((project) => project.id === projectId)?.name ?? null;
}

export function markNotificationRead(
    notification: NotificationItem,
    onSuccess?: () => void,
): void {
    if (notification.read_at !== null) {
        onSuccess?.();

        return;
    }

    router.post(route("notifications.read", notification.id), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => onSuccess?.(),
        onError: () => toast.error("Gagal menandai notifikasi sebagai dibaca."),
    });
}

export function openNotification(
    notification: NotificationItem,
    onSuccess?: () => void,
): void {
    if (!notification.route.name) {
        toast.error("Tujuan notifikasi tidak tersedia.");

        return;
    }

    markNotificationRead(notification, () => {
        try {
            router.visit(route(notification.route.name, notification.route.parameters));
        } catch {
            toast.error("Tujuan notifikasi tidak tersedia.");
        }

        onSuccess?.();
    });
}

export function markAllNotificationsRead(): void {
    router.post(route("notifications.read-all"), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => toast.success("Semua notifikasi ditandai dibaca."),
        onError: () => toast.error("Gagal menandai semua notifikasi."),
    });
}
