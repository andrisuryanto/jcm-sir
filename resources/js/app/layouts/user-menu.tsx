import { Link } from "@inertiajs/react";
import { LogOut, UserRound } from "lucide-react";

import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { Button } from "@/components/ui/button";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { getInitials, logout } from "@/lib/user";
import type { AuthUser } from "@/types/navigation";

import { UserSummary } from "./user-summary";

export function UserMenu({ user }: { user: AuthUser }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                render={
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-11 rounded-full"
                        aria-label="Menu akun"
                    />
                }
            >
                <Avatar className="size-9">
                    <AvatarFallback>{getInitials(user.name)}</AvatarFallback>
                </Avatar>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64">
                <DropdownMenuGroup>
                    <DropdownMenuLabel className="font-normal">
                        <UserSummary user={user} />
                    </DropdownMenuLabel>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    render={<Link href={route("profile.edit")} />}
                >
                    <UserRound className="size-4" aria-hidden />
                    Profil
                </DropdownMenuItem>
                <DropdownMenuItem onClick={logout}>
                    <LogOut className="size-4" aria-hidden />
                    Keluar
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
