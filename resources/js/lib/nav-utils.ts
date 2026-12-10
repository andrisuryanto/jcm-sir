import type { AuthUser, NavItem, UserRole } from "@/types/navigation";

/** Memakai Ziggy: route().current(pola) mendukung wildcard. */
export function isNavActive(item: NavItem): boolean {
    try {
        return route().current(item.activePattern ?? item.routeName) === true;
    } catch {
        // Route belum terdaftar (mis. Memo di Phase 2) — anggap tidak aktif
        return false;
    }
}

/** Cek apakah route terdaftar di Ziggy (untuk menonaktifkan tab yang belum siap). */
export function routeExists(name: string): boolean {
    try {
        route(name);
        return true;
    } catch {
        return false;
    }
}

export function canSee(item: NavItem, role: UserRole): boolean {
    return !item.roles || item.roles.includes(role);
}

export function activeRole(user: AuthUser): UserRole {
    if (user.system_role === "admin") {
        return "admin";
    }

    return user.project_role ?? user.system_role;
}
