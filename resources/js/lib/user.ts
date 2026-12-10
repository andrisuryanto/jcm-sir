import { router } from "@inertiajs/react";

export function getInitials(name: string): string {
    return name
        .split(" ")
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join("");
}

export function logout(): void {
    router.post(route("logout"));
}
