import { Head, Link } from "@inertiajs/react";
import { ChevronRight, FolderKanban } from "lucide-react";

import AppLayout from "@/app/layouts/app-layout";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import {
    Item,
    ItemActions,
    ItemContent,
    ItemDescription,
    ItemGroup,
    ItemTitle,
} from "@/components/ui/item";
import { cn } from "@/lib/utils";

type Stats = {
    projects: number;
    setup: number;
    active: number;
    archived: number;
    users: number;
    active_users: number;
    projects_without_admin: number;
};

type ProjectRow = {
    id: number;
    code: string;
    name: string;
    status: string;
    status_label: string;
    members: number;
    admins: number;
};

type Props = {
    stats: Stats;
    projects: ProjectRow[];
};

const statCards: Array<{ key: keyof Stats; label: string }> = [
    { key: "projects", label: "Total proyek" },
    { key: "active", label: "Proyek aktif" },
    { key: "setup", label: "Dalam setup" },
    { key: "archived", label: "Diarsipkan" },
    { key: "projects_without_admin", label: "Tanpa Admin Proyek" },
    { key: "users", label: "Total akun" },
];

const STATUS_BADGE: Record<string, string> = {
    active: "border-green-300 bg-green-50 text-green-700 dark:border-green-700 dark:bg-green-950/50 dark:text-green-400",
    setup: "border-sky-300 bg-sky-50 text-sky-700 dark:border-sky-700 dark:bg-sky-950/50 dark:text-sky-400",
    archived:
        "border-slate-300 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-950/50 dark:text-slate-400",
};

function StatusBadge({ status, label }: { status: string; label: string }) {
    return (
        <Badge
            variant="outline"
            className={cn(
                "text-[11px] font-semibold uppercase tracking-wide",
                STATUS_BADGE[status],
            )}
        >
            {label}
        </Badge>
    );
}

export default function AdminDashboard({ stats, projects }: Props) {
    return (
        <AppLayout
            title="Ringkasan Sistem"
            description="Monitoring proyek dan akun CONSUP."
        >
            <Head title="Ringkasan Sistem" />
            <div className={cn("flex flex-col gap-6", "pb-24 sm:pb-20")}>
                <div className="flex flex-wrap gap-2">
                    <Button
                        nativeButton={false}
                        render={<Link href={route("admin.projects.index")} />}
                    >
                        Kelola Proyek
                    </Button>
                    <Button
                        variant="outline"
                        nativeButton={false}
                        render={<Link href={route("admin.users.index")} />}
                    >
                        Kelola Akun
                    </Button>
                </div>

                <div className="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-3">
                    {statCards.map((card) => (
                        <Card key={card.key} className="ring-0">
                            <CardHeader className="pb-2">
                                <CardTitle className="text-sm font-medium text-muted-foreground">
                                    {card.label}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-3xl font-semibold tracking-tight">
                                    {stats[card.key]}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <section className="space-y-3">
                    <h2 className="text-sm font-semibold uppercase tracking-wide ">
                        Proyek terbaru
                    </h2>
                    {projects.length === 0 ? (
                        <Empty className="border-0 py-8">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <FolderKanban aria-hidden />
                                </EmptyMedia>
                                <EmptyTitle>Belum ada proyek</EmptyTitle>
                                <EmptyDescription>
                                    Buat proyek pertama untuk memulai.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <ItemGroup className="gap-3 divide-y">
                            {projects.map((project) => (
                                <Item
                                    key={project.id}
                                    variant="default"
                                    render={
                                        <Link
                                            href={route(
                                                "admin.projects.show",
                                                project.id,
                                            )}
                                        />
                                    }
                                    className="px-4 py-3"
                                >
                                    {/* Ikon */}
                                    <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                        <FolderKanban
                                            className="size-4"
                                            aria-hidden
                                        />
                                    </div>

                                    <ItemContent className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <ItemTitle className="font-mono text-xs font-semibold text-muted-foreground">
                                                {project.code}
                                            </ItemTitle>
                                            <StatusBadge
                                                status={project.status}
                                                label={project.status_label}
                                            />
                                        </div>
                                        <ItemTitle className="text-sm">
                                            {project.name}
                                        </ItemTitle>
                                        <ItemDescription>
                                            {project.members} personel ·{" "}
                                            {project.admins} admin
                                        </ItemDescription>
                                    </ItemContent>

                                    <ItemActions>
                                        <ChevronRight
                                            className="size-4 text-muted-foreground"
                                            aria-hidden
                                        />
                                    </ItemActions>
                                </Item>
                            ))}
                        </ItemGroup>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
