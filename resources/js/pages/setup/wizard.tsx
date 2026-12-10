import { Head, Link, usePage } from "@inertiajs/react";
import { ChevronLeft } from "lucide-react";

import { cn } from "@/lib/utils";
import type { SharedProps } from "@/types/navigation";

import { ActivationStep } from "./steps/activation-step";
import { CategoriesStep } from "./steps/categories-step";
import { FormatStep } from "./steps/format-step";
import { PersonnelStep } from "./steps/personnel-step";
import { DotProgress, StepIndicator } from "./steps/progress";
import { steps, type Props, type StepNavigation } from "./steps/types";

export default function ProjectSetupWizard() {
    const {
        project,
        step,
        mode,
        checklist,
        stepRules,
        members,
        groups,
        group_members,
        categories,
        aspects,
        previews,
    } = usePage<Props>().props;
    const { auth, flash } = usePage<SharedProps>().props;
    const confirmation = flash?.member_confirmation;

    const prevStep = step > 1 ? step - 1 : null;
    const nextStep = step < steps.length ? step + 1 : null;
    const allChecklistPassed = checklist.every((c) => c.passed);
    const rule = stepRules[step] ?? {
        canSkip: false,
        canContinue: true,
        reason: "",
    };

    const stepHref = (target: number) =>
        route(mode === "manage" ? "projects.setup.edit" : "setup.show", {
            project: project.id,
            step: target,
        });
    const navigation: StepNavigation = {
        prevStep,
        nextStep,
        stepHref,
        ...rule,
    };

    const canOpenStep = (target: number): boolean =>
        target === step ||
        target === 1 ||
        (target === 2 && stepRules[1]?.canContinue === true) ||
        (target >= 3 &&
            stepRules[1]?.canContinue === true &&
            stepRules[2]?.canContinue === true);

    const isSystemAdmin = auth?.user?.system_role === "admin";
    const backHref =
        mode === "manage"
            ? route("home")
            : isSystemAdmin
              ? route("admin.projects.show", project.id)
              : route("projects.select");

    return (
        <>
            <Head
                title={`${mode === "manage" ? "Pengaturan" : "Setup"} ${project.name}`}
            />

            <div className="flex min-h-dvh flex-col bg-background text-foreground">
                <header className="sticky top-0 z-30 border-b bg-background/95 pt-[env(safe-area-inset-top)] backdrop-blur">
                    <div className="mx-auto flex h-14 max-w-2xl items-center gap-3 px-4">
                        <Link
                            href={backHref}
                            className="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            aria-label="Keluar dari setup"
                        >
                            <ChevronLeft className="size-5" aria-hidden />
                        </Link>
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm font-semibold">
                                {project.name}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {/* Tampilkan nama step aktif, bukan mode */}
                                {steps.find((s) => s.id === step)?.label ??
                                    "Setup"}{" "}
                                · {step} dari {steps.length}
                            </p>
                        </div>
                        <span
                            className={cn(
                                "flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium",
                                allChecklistPassed
                                    ? "bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-400"
                                    : "bg-muted text-muted-foreground",
                            )}
                            title={`${checklist.filter((c) => c.passed).length} dari ${checklist.length} syarat aktivasi terpenuhi`}
                        >
                            {/* Ikon centang kecil agar lebih jelas konteksnya */}
                            <svg
                                viewBox="0 0 12 12"
                                className="size-3 shrink-0"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth={2}
                                aria-hidden
                            >
                                <path
                                    d="M2 6l3 3 5-5"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                />
                            </svg>
                            {checklist.filter((c) => c.passed).length}/
                            {checklist.length}
                        </span>
                    </div>
                </header>

                <div className="border-b bg-background">
                    <div className="mx-auto max-w-2xl px-4 py-4">
                        <DotProgress current={step} total={steps.length} />
                        <div className="hidden sm:block">
                            <StepIndicator
                                currentStep={step}
                                checklist={checklist}
                                hrefFor={stepHref}
                                canOpenStep={canOpenStep}
                            />
                        </div>
                    </div>
                </div>

                <main className="flex-1 overflow-y-auto">
                    <div className="mx-auto w-full max-w-2xl px-4 py-6 pb-32 ">
                        {step === 1 && (
                            <PersonnelStep
                                project={project}
                                members={members}
                                groups={groups}
                                group_members={group_members}
                                confirmation={confirmation}
                                navigation={navigation}
                                mode={mode}
                            />
                        )}
                        {step === 2 && (
                            <CategoriesStep
                                project={project}
                                categories={categories}
                                aspects={aspects}
                                navigation={navigation}
                                mode={mode}
                            />
                        )}
                        {step === 3 && (
                            <FormatStep
                                project={project}
                                previews={previews}
                                navigation={navigation}
                                mode={mode}
                            />
                        )}
                        {step === 4 && (
                            <ActivationStep
                                project={project}
                                checklist={checklist}
                                allChecklistPassed={allChecklistPassed}
                                navigation={navigation}
                            />
                        )}
                    </div>
                </main>
            </div>
        </>
    );
}
