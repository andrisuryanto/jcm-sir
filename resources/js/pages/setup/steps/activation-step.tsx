import { router } from "@inertiajs/react";
import { Check } from "lucide-react";

import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

import { StepLayout } from "./step-layout";
import type { ChecklistItem, Project, StepNavigation } from "./types";

type ActivationStepProps = {
    project: Project;
    checklist: ChecklistItem[];
    allChecklistPassed: boolean;
    navigation: StepNavigation;
};

export function ActivationStep({
    project,
    checklist,
    allChecklistPassed,
    navigation,
}: ActivationStepProps) {
    return (
        <StepLayout
            title="Aktivasi Proyek"
            description={
                project.status === "active"
                    ? "Proyek ini sudah aktif dan siap digunakan."
                    : "Periksa kelengkapan setup sebelum mengaktifkan proyek."
            }
            navigation={navigation}
            primaryAction={
                project.status === "active" ? (
                    <div className="flex h-12 flex-1 items-center justify-center rounded-md border text-sm font-medium text-green-700">
                        Proyek sudah aktif
                    </div>
                ) : (
                    <Button
                        className="h-12 w-full"
                        disabled={!allChecklistPassed}
                        onClick={() =>
                            router.post(route("setup.activate", project.id))
                        }
                    >
                        🚀 Aktifkan Proyek
                    </Button>
                )
            }
        >
            <div className="space-y-3">
                {checklist.map((item) => (
                    <div
                        key={item.key}
                        className={cn(
                            "flex items-center gap-3 rounded-2xl border p-4 transition-colors",
                            item.passed
                                ? "border-green-200 bg-green-50 dark:border-green-900/50 dark:bg-green-950/30"
                                : "border-border bg-card",
                        )}
                    >
                        <span
                            className={cn(
                                "flex size-8 shrink-0 items-center justify-center rounded-full",
                                item.passed
                                    ? "bg-green-100 text-green-600 dark:bg-green-900/50 dark:text-green-400"
                                    : "bg-muted text-muted-foreground",
                            )}
                        >
                            <Check
                                className="size-4"
                                strokeWidth={3}
                                aria-hidden
                            />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-sm font-medium">{item.label}</p>
                            <p className="text-xs text-muted-foreground">
                                {item.detail}
                            </p>
                        </div>
                        <Badge
                            variant={item.passed ? "default" : "outline"}
                            className={cn(
                                item.passed &&
                                    "border-green-200 bg-green-100 text-green-700 dark:border-green-800 dark:bg-green-900/50 dark:text-green-400",
                            )}
                        >
                            {item.passed ? "✓ Siap" : "Belum"}
                        </Badge>
                    </div>
                ))}
            </div>

            {!allChecklistPassed && (
                <p className="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700 dark:border-amber-800/50 dark:bg-amber-950/30 dark:text-amber-400">
                    Selesaikan semua langkah di atas sebelum mengaktifkan
                    proyek.
                </p>
            )}
        </StepLayout>
    );
}
