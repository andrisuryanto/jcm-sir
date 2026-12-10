import { Head, Link, router, usePage } from "@inertiajs/react";
import { Search } from "lucide-react";

import AppLayout from "@/app/layouts/app-layout";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import {
    Item,
    ItemContent,
    ItemDescription,
    ItemMedia,
    ItemTitle,
} from "@/components/ui/item";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";

import { formatLastLogin, UserAvatar, type UserRow } from "./user-shared";

type ProjectOption = { id: number; name: string };

type Props = {
    users: {
        data: UserRow[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    projects: ProjectOption[];
    filters: { search: string; project_id: number | null };
};

export default function AdminUsersIndex() {
    const { users, projects, filters } = usePage<Props>().props;
    const hasFilters = filters.search !== "" || filters.project_id !== null;

    return (
        <AppLayout
            title="Akun personel"
            description="Kelola akun dan status personel."
        >
            <Head title="Kelola akun" />

            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div className="flex flex-col gap-2 sm:flex-row">
                    <form
                        role="search"
                        className="relative flex-1"
                        onSubmit={(e) => {
                            e.preventDefault();
                            const form = new FormData(e.currentTarget);
                            router.get(
                                route("admin.users.index"),
                                {
                                    search: String(
                                        form.get("search") ?? "",
                                    ),
                                    project_id: filters.project_id ?? "",
                                },
                                {
                                    preserveState: true,
                                    preserveScroll: true,
                                    replace: true,
                                },
                            );
                        }}
                    >
                        <Input
                            name="search"
                            type="search"
                            defaultValue={filters.search}
                            placeholder="Cari nama atau NRP"
                            aria-label="Cari nama atau NRP"
                            className="h-12 rounded-full border-transparent bg-card pr-12 pl-5"
                        />
                        <Button
                            type="submit"
                            variant="ghost"
                            size="icon"
                            aria-label="Cari"
                            className="absolute top-1 right-1 size-10 rounded-full text-muted-foreground active:translate-y-0"
                        >
                            <Search className="size-5" aria-hidden />
                        </Button>
                    </form>
                    <Select
                        items={[
                            { value: "all", label: "Semua proyek" },
                            ...projects.map((project) => ({
                                value: String(project.id),
                                label: project.name,
                            })),
                        ]}
                        value={
                            filters.project_id === null
                                ? "all"
                                : String(filters.project_id)
                        }
                        onValueChange={(value) => {
                            if (value === null) {
                                return;
                            }

                            router.get(
                                route("admin.users.index"),
                                {
                                    search: filters.search,
                                    project_id:
                                        value === "all" ? "" : value,
                                },
                                {
                                    preserveState: true,
                                    preserveScroll: true,
                                    replace: true,
                                },
                            );
                        }}
                    >
                        <SelectTrigger
                            aria-label="Filter proyek"
                            className="h-12 w-full rounded-full border-transparent bg-card sm:w-56"
                        >
                            <SelectValue placeholder="Semua proyek" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua proyek</SelectItem>
                            {projects.map((project) => (
                                <SelectItem
                                    key={project.id}
                                    value={String(project.id)}
                                >
                                    {project.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                {users.data.length === 0 ? (
                    <p className="py-12 text-center text-sm text-muted-foreground">
                        {hasFilters
                            ? "Tidak ada akun yang cocok dengan filter."
                            : "Belum ada akun."}
                    </p>
                ) : (
                    <ul className="overflow-hidden rounded-2xl bg-card">
                        {users.data.map((user) => (
                            <li
                                key={user.id}
                                className="border-b last:border-b-0"
                            >
                                <Item
                                    render={
                                        <Link
                                            href={route(
                                                "admin.users.show",
                                                user.id,
                                            )}
                                        />
                                    }
                                    className="flex-nowrap gap-3 rounded-none border-0 px-4 py-4 hover:bg-muted/60 focus-visible:ring-inset"
                                >
                                    <ItemMedia>
                                        <UserAvatar user={user} />
                                    </ItemMedia>
                                    <ItemContent className="min-w-0">
                                        <div className="flex w-full items-baseline justify-between gap-3">
                                            <ItemTitle className="line-clamp-1 min-w-0 text-base">
                                                {user.name}
                                            </ItemTitle>
                                            <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                                                {formatLastLogin(
                                                    user.last_login_at,
                                                )}
                                            </span>
                                        </div>
                                        <ItemDescription className="line-clamp-1">
                                            {user.nrp}
                                            {user.projects.length > 0 &&
                                                `, ${user.projects.map((p) => p.name).join(", ")}`}
                                        </ItemDescription>
                                    </ItemContent>
                                </Item>
                            </li>
                        ))}
                    </ul>
                )}

                {users.links.length > 3 && (
                    <nav
                        aria-label="Halaman"
                        className="flex flex-wrap justify-center gap-2"
                    >
                        {users.links.map((link, index) => (
                            <Button
                                key={`${link.label}-${index}`}
                                nativeButton={false}
                                render={
                                    link.url === null ? (
                                        <span />
                                    ) : (
                                        <Link href={link.url} />
                                    )
                                }
                                variant={link.active ? "default" : "ghost"}
                                size="sm"
                                disabled={link.url === null}
                                className="min-w-9 rounded-full"
                            >
                                {link.label
                                    .replace("&laquo;", "«")
                                    .replace("&raquo;", "»")}
                            </Button>
                        ))}
                    </nav>
                )}
            </div>
        </AppLayout>
    );
}
