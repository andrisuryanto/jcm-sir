import { Head, router, useForm, usePage } from "@inertiajs/react";

import AppLayout from "@/app/layouts/app-layout";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { ProjectRole } from "@/types/navigation";

type ProjectOption = {
    id: number;
    name: string;
    code: string;
    status: string;
    role: ProjectRole | null;
};

type Props = {
    projects: ProjectOption[];
    active_project_id: number | null;
};

const statusLabel: Record<string, string> = {
    setup: "Setup",
    active: "Aktif",
    archived: "Arsip",
};

const roleLabel: Record<string, string> = {
    project_admin: "Admin Proyek",
    coordinator: "Koordinator",
    inspector: "Inspector",
    viewer: "Pembaca",
};

export default function ProjectSelect() {
    const { projects, active_project_id } = usePage<Props>().props;
    const { data, setData, post, processing, errors } = useForm({
        project_id: active_project_id === null ? "" : String(active_project_id),
    });

    const selectedProject = projects.find(
        (project) => project.id === Number(data.project_id),
    );
    const shouldResumeSetup =
        selectedProject?.status === "setup"
        && selectedProject.role === "project_admin";

    function selectProject() {
        if (data.project_id === "") {
            return;
        }
        post(route("projects.select.store"));
    }

    return (
        <AppLayout
            title="Pilih proyek"
            description="Pilih proyek yang akan digunakan pada sesi ini."
            hideBottomNav
        >
            <Head title="Pilih proyek" />

            <div className="grid gap-3 sm:grid-cols-2">
                {projects.map((project) => {
                    const selected = data.project_id === String(project.id);
                    return (
                        <button
                            key={project.id}
                            type="button"
                            onClick={() => setData("project_id", String(project.id))}
                            onDoubleClick={() => {
                                setData("project_id", String(project.id));
                                router.post(
                                    route("projects.select.store"),
                                    { project_id: project.id },
                                );
                            }}
                            className={cn(
                                "min-h-24 rounded-2xl border bg-card p-4 text-left transition-colors",
                                selected
                                    ? "border-primary bg-primary/5 ring-2 ring-primary/20"
                                    : "hover:bg-accent/50",
                            )}
                        >
                            <p className="font-medium">{project.name}</p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {project.code} · {statusLabel[project.status] ?? project.status}
                            </p>
                            <p className="mt-2 text-xs font-medium text-primary">
                                {project.role === null
                                    ? "-"
                                    : roleLabel[project.role] ?? project.role}
                            </p>
                        </button>
                    );
                })}
            </div>

            {projects.length === 0 && (
                <p className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                    Belum ada proyek yang ditugaskan ke akun Anda.
                </p>
            )}

            {errors.project_id && (
                <p className="mt-3 text-sm text-destructive">{errors.project_id}</p>
            )}

            <Button
                type="button"
                className="mt-6 h-11 w-full sm:w-auto"
                disabled={processing || data.project_id === ""}
                onClick={selectProject}
            >
                {processing
                    ? "Memproses..."
                    : shouldResumeSetup
                      ? "Lanjutkan setup"
                      : "Gunakan proyek ini"}
            </Button>
        </AppLayout>
    );
}
