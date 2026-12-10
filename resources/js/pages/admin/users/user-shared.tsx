import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { cn } from "@/lib/utils";

export type UserRow = {
    id: number;
    nrp: string;
    name: string;
    email: string | null;
    job_title_level: number | null;
    leadership_role: "project_head" | "project_deputy" | null;
    system_role: string;
    is_active: boolean;
    must_change_password: boolean;
    last_login_at: string | null;
    projects: Array<{ id: number; name: string; role: string | null }>;
};

export function UserAvatar({
    user,
    className,
}: {
    user: UserRow;
    className?: string;
}) {
    const initials = user.name
        .split(" ")
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join("");

    return (
        <div className="relative shrink-0">
            <Avatar className={cn("size-12", className)}>
                <AvatarFallback className="font-medium">
                    {initials}
                </AvatarFallback>
            </Avatar>
            <span
                className={cn(
                    "absolute right-0 bottom-0 size-3 rounded-full border-2 border-card",
                    user.is_active
                        ? "bg-emerald-500"
                        : "bg-muted-foreground/40",
                )}
            >
                <span className="sr-only">
                    {user.is_active ? "Aktif" : "Nonaktif"}
                </span>
            </span>
        </div>
    );
}

export function formatLastLogin(value: string | null) {
    if (!value) return "Belum login";

    const date = new Date(value);
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);

    if (date.toDateString() === new Date().toDateString()) {
        return date.toLocaleTimeString("id-ID", {
            hour: "2-digit",
            minute: "2-digit",
        });
    }
    if (date.toDateString() === yesterday.toDateString()) return "Kemarin";

    return date.toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
    });
}
