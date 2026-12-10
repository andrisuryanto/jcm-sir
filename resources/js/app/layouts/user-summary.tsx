import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { getInitials } from "@/lib/user";
import type { AuthUser } from "@/types/navigation";

export function UserSummary({ user }: { user: AuthUser }) {
    return (
        <div className="flex min-w-0 items-center gap-3">
            <Avatar className="size-10">
                <AvatarFallback>{getInitials(user.name)}</AvatarFallback>
            </Avatar>
            <div className="min-w-0 leading-tight">
                <p className="truncate text-sm font-medium">{user.name}</p>
                <p className="truncate text-xs text-muted-foreground">
                    {user.position ?? "-"}
                </p>
            </div>
        </div>
    );
}
