import type { ApprovalSetting, LeadershipRole } from "@/types";
import type { ProjectRole } from "@/types/navigation";

export type Project = {
    id: number;
    code: string;
    name: string;
    status: string;
    number_format: string;
    memo_number_format: string;
    settings: { report_title?: string | null; logo?: string | null } | null;
};

export type Member = {
    id: number;
    nrp: string;
    name: string;
    role: ProjectRole;
    position_title: string | null;
    job_title_level: number | null;
    leadership_role: LeadershipRole | null;
    last_login_at: string | null;
};

export type ConfigRow = {
    id?: number;
    name: string;
    contractor?: string | null;
    attention_to?: string | null;
    sort_order: number;
    is_active: boolean;
};

export type InspectionGroup = {
    id: number;
    project_id: number;
    name: string;
    description: string | null;
    is_default: boolean;
    is_active: boolean;
    inspections_count: number;
};

export type GroupMember = {
    group_id: number;
    user_id: number;
};

export type EligibleApprover = {
    id: number;
    nrp: string;
    name: string;
    position_title: string | null;
    job_title_level: number | null;
    leadership_role: LeadershipRole | null;
};

export type ChecklistItem = {
    key: string;
    label: string;
    passed: boolean;
    detail: string;
};

export type StepRule = {
    canSkip: boolean;
    canContinue: boolean;
    reason: string;
};

export type SettingsTab =
    | "personnel"
    | "groups"
    | "categories"
    | "work"
    | "format"
    | "approval";

export type Props = {
    project: Project;
    step: number;
    tab: SettingsTab;
    mode: "wizard" | "manage";
    checklist: ChecklistItem[];
    stepRules: Record<number, StepRule>;
    members: Member[];
    groups: InspectionGroup[];
    group_members: GroupMember[];
    categories: ConfigRow[];
    aspects: ConfigRow[];
    work_packages: ConfigRow[];
    work_areas: ConfigRow[];
    previews: { inspection: string; memo: string };
    approval_settings: ApprovalSetting;
    eligible_approvers: EligibleApprover[];
};

export type StepNavigation = {
    prevStep: number | null;
    nextStep: number | null;
    stepHref: (target: number) => string;
    canContinue: boolean;
    canSkip: boolean;
    reason: string;
};

export const roleOptions: Array<{ value: ProjectRole; label: string }> = [
    { value: "project_admin", label: "Admin Proyek" },
    { value: "project_head", label: "Kepala Proyek" },
    { value: "coordinator", label: "Koordinator" },
    { value: "inspector", label: "Inspector" },
    { value: "viewer", label: "Pembaca" },
];

export const steps = [
    { id: 1, label: "Personel", shortLabel: "Personel" },
    { id: 2, label: "Kategori & Aspek", shortLabel: "Kategori" },
    { id: 3, label: "Format Nomor", shortLabel: "Format" },
    { id: 4, label: "Aktivasi", shortLabel: "Aktivasi" },
];
