import {
    ClipboardList,
    FileClock,
    FileText,
    FolderKanban,
    Home,
    Inbox,
    LayoutDashboard,
    Plus,
    Settings2,
    UserRound,
    UsersRound,
} from "lucide-react";

import type { NavGroup, NavItem, UserRole } from "@/types/navigation";

const operationalRoles: UserRole[] = [
    "user",
    "project_admin",
    "project_head",
    "coordinator",
    "inspector",
    "viewer",
];

const beranda: NavItem = {
    title: "Beranda",
    routeName: "home",
    activePattern: "home",
    icon: Home,
    roles: operationalRoles,
};

const sir: NavItem = {
    title: "SIR",
    routeName: "findings.index",
    activePattern: "findings.*",
    icon: ClipboardList,
    roles: operationalRoles,
};

const memo: NavItem = {
    title: "Memo",
    routeName: "memos.index",
    activePattern: "memos.*",
    icon: FileText,
    roles: operationalRoles,
};

const persetujuan: NavItem = {
    title: "Persetujuan",
    routeName: "approvals.index",
    activePattern: "approvals.*",
    icon: Inbox,
    roles: ["project_head"],
    badge: "pending_approvals_count",
};

const profil: NavItem = {
    title: "Profil",
    routeName: "profile.edit",
    activePattern: "profile.*",
    icon: UserRound,
    roles: operationalRoles,
};

const gantiProyek: NavItem = {
    title: "Ganti proyek",
    routeName: "projects.select",
    activePattern: "projects.select*",
    icon: FolderKanban,
    roles: operationalRoles,
};

const pengaturanProyek: NavItem = {
    title: "Pengaturan proyek",
    routeName: "projects.settings",
    activePattern: "projects.setup.*",
    icon: Settings2,
    roles: ["project_admin"],
};

const adminDashboard: NavItem = {
    title: "Beranda",
    routeName: "admin.dashboard",
    activePattern: "admin.dashboard",
    icon: LayoutDashboard,
    roles: ["admin"],
};

const adminProjects: NavItem = {
    title: "Proyek",
    routeName: "admin.projects.index",
    activePattern: "admin.projects.*",
    icon: FolderKanban,
    roles: ["admin"],
};

/** Menu lengkap: dipakai di drawer (mobile) dan sidebar (desktop). */
export const mainNavGroups: NavGroup[] = [
    { items: [beranda, sir, memo, persetujuan] },
    { label: "Proyek", items: [gantiProyek, pengaturanProyek] },
    { label: "Akun", items: [profil] },
    {
        label: "Administrasi",
        items: [
            adminDashboard,
            adminProjects,
            {
                title: "Akun personel",
                routeName: "admin.users.index",
                activePattern: "admin.users.*",
                icon: UsersRound,
                roles: ["admin"],
            },
            {
                title: "Pengajuan aktivasi proyek",
                routeName: "admin.project-activation-requests.index",
                activePattern: "admin.project-activation-requests.*",
                icon: FileClock,
                roles: ["admin"],
                badge: "pending_project_activation_requests_count",
            },
        ],
    },
];

/**
 * Tab navigasi bawah (mobile) — 5 slot:
 * Beranda · SIR · [FAB] · Memo · Profil
 */
export const bottomNavItems: NavItem[] = [beranda, sir, memo, profil];

export const bottomNavItemsByRole: Partial<Record<UserRole, NavItem[]>> = {
    inspector: [beranda, sir, memo, profil],
    coordinator: [beranda, sir, memo, profil],
    project_head: [beranda, sir, persetujuan, memo, profil],
    project_admin: [beranda, sir, memo, profil],
    viewer: [beranda, sir, memo, profil],
};

export const adminBottomNavItems: NavItem[] = [
    adminDashboard,
    adminProjects,
    {
        title: "User baru",
        routeName: "admin.users.index",
        activePattern: "admin.users.*",
        icon: UsersRound,
        roles: ["admin"],
    },
    profil,
];

/** FAB tengah — aksi utama buat SIR baru. */
export const createAction: NavItem = {
    title: "Buat SIR",
    routeName: "findings.create",
    icon: Plus,
    roles: ["coordinator", "inspector"],
};

/** FAB tengah Admin Sistem — menuju form proyek baru. */
export const adminCreateAction: NavItem = {
    title: "Tambah Proyek",
    routeName: "admin.projects.index",
    hash: "#tambah-proyek",
    icon: Plus,
    roles: ["admin"],
};
