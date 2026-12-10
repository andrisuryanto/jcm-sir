import type { LeadershipRole } from "@/types";
import type { ProjectRole } from "@/types/navigation";

export const JOB_TITLE_OPTIONS = [
    { label: "Construction Manager", level: 3 },
    { label: "Deputy CM", level: 3 },
    { label: "Kepala Bagian", level: 3 },
    { label: "Engineer", level: 4 },
    { label: "Field Coordinator", level: 4 },
    { label: "Inspector", level: 4 },
    { label: "Administrasi", level: 4 },
    { label: "Bilingual Secretary", level: 4 },
    { label: "CAD Operator", level: 4 },
    { label: "Document Control", level: 4 },
    { label: "Drafter", level: 4 },
    { label: "Driver", level: 4 },
    { label: "Office Boy", level: 4 },
    { label: "Office Manager", level: 4 },
    { label: "Security", level: 4 },
    { label: "Sekretaris", level: 4 },
    { label: "Staff", level: 4 },
    { label: "Surveyor", level: 4 },
] as const;

export const LEADERSHIP_OPTIONS: ReadonlyArray<{
    value: LeadershipRole;
    label: string;
}> = [
    { value: "project_head", label: "Kepala Proyek (approver)" },
    { value: "project_deputy", label: "Wakil Kepala Proyek" },
];

export const LEVEL_LABELS: Record<number, string> = {
    3: "CM / Kepala Proyek / Kepala Bagian",
    4: "Karyawan biasa",
};

export function resolveProjectRole(
    jobTitleLevel: number | null,
    leadershipRole: LeadershipRole | null = null,
): ProjectRole {
    if (jobTitleLevel === 3 && leadershipRole !== null) {
        return "project_head";
    }

    return jobTitleLevel === 3 ? "coordinator" : "inspector";
}
