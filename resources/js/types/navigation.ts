import type { LucideIcon } from "lucide-react";

import type { LeadershipRole, NotificationItem } from "@/types";

export type SystemRole = "admin" | "user";

export type ProjectRole =
    | "project_admin"
    | "project_head"
    | "coordinator"
    | "inspector"
    | "viewer";

/** Peran efektif untuk filter menu: admin sistem selalu menang, jika tidak peran proyek dipakai. */
export type UserRole = SystemRole | ProjectRole;

export interface NavItem {
    title: string;
    /** Nama route Ziggy, mis. 'findings.index' */
    routeName: string;
    /** Anchor opsional, mis. '#tambah-proyek'. */
    hash?: string;
    /** Pola route untuk penanda aktif (mendukung wildcard), mis. 'findings.*' */
    activePattern?: string;
    icon: LucideIcon;
    /** Jika diisi, hanya peran ini yang melihat item. Kosong = semua peran. */
    roles?: UserRole[];
    /** Shared prop yang dipakai sebagai angka badge, mis. jumlah approval pending. */
    badge?:
        | "pending_approvals_count"
        | "pending_project_activation_requests_count";
}

export interface NavGroup {
    label?: string;
    items: NavItem[];
}

export interface AuthUser {
    id: number;
    nrp: string;
    name: string;
    email: string | null;
    position: string | null;
    job_title_level: number | null;
    system_role: SystemRole;
    project_role: ProjectRole | null;
    must_change_password: boolean;
    is_active: boolean;
    project: { id: number; name: string; code: string; status: string } | null;
    projects: Array<{
        id: number;
        name: string;
        code: string;
        status: string;
        role: ProjectRole | null;
    }>;
    inspection_groups?: Array<{ id: number; name: string }>;
}

export interface PendingTemporaryPassword {
    user_id: number;
    nrp: string;
    name: string;
    password: string;
    created_at: string;
}

export interface SharedProps {
    auth: { user: AuthUser };
    can: {
        create_inspection: boolean;
        create_memo: boolean;
        switch_project: boolean;
    };
    pending_approvals_count: number;
    pending_project_activation_requests_count: number;
    notifications: {
        unread_count: number;
        recent: NotificationItem[];
    };
    pending_temporary_passwords: PendingTemporaryPassword[];
    flash: {
        success: string | null;
        error: string | null;
        member_confirmation: MemberConfirmation | null;
        temporary_password: string | null;
    };
    [key: string]: unknown;
}

export interface MemberConfirmation {
    mode: "existing";
    nrp: string;
    name: string;
    role: ProjectRole;
    position_title: string | null;
    job_title_level: number | null;
    leadership_role: LeadershipRole | null;
    other_projects: Array<{ id: number; name: string }>;
}
