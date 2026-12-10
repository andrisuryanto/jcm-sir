import { Link } from "@inertiajs/react";
import { Check } from "lucide-react";

import { cn } from "@/lib/utils";

import { steps, type ChecklistItem } from "./types";

export function StepIndicator({
    currentStep,
    checklist,
    hrefFor,
    canOpenStep,
}: {
    currentStep: number;
    checklist: ChecklistItem[];
    hrefFor: (step: number) => string;
    canOpenStep: (step: number) => boolean;
}) {
    const allPassed = checklist.every((c) => c.passed);

    function stepStatus(id: number): "completed" | "active" | "pending" {
        if (id === currentStep) return "active";
        if (id === 4 && allPassed) return "completed";
        if (id < currentStep) return "completed";
        return "pending";
    }

    return (
        <div className="flex items-center justify-between px-1">
            {steps.map((step, index) => {
                const status = stepStatus(step.id);
                const isLast = index === steps.length - 1;
                const stepContent = (
                    <>
                        <span
                            className={cn(
                                "flex size-9 shrink-0 items-center justify-center rounded-full border-2 transition-all duration-200",
                                status === "completed" &&
                                    "border-primary bg-primary text-primary-foreground",
                                status === "active" &&
                                    "border-primary bg-background text-primary shadow-sm shadow-primary/30 ring-4 ring-primary/15",
                                status === "pending" &&
                                    "border-border bg-muted text-muted-foreground",
                            )}
                        >
                            {status === "completed" ? (
                                <Check
                                    className="size-4"
                                    strokeWidth={3}
                                    aria-hidden
                                />
                            ) : (
                                <span className="text-xs font-bold">
                                    {step.id}
                                </span>
                            )}
                        </span>

                        <div className="hidden text-center sm:block">
                            <p
                                className={cn(
                                    "text-[11px] font-semibold leading-tight",
                                    status === "active"
                                        ? "text-primary"
                                        : status === "completed"
                                          ? "text-foreground"
                                          : "text-muted-foreground",
                                )}
                            >
                                {step.shortLabel}
                            </p>
                            <p
                                className={cn(
                                    "text-[10px] leading-tight",
                                    status === "completed"
                                        ? "text-primary"
                                        : status === "active"
                                          ? "text-primary/70"
                                          : "text-muted-foreground/60",
                                )}
                            >
                                {status === "completed"
                                    ? "Selesai"
                                    : status === "active"
                                      ? "Sedang dikerjakan"
                                      : "Menunggu"}
                            </p>
                        </div>
                    </>
                );

                return (
                    <div key={step.id} className="flex flex-1 items-center">
                        {canOpenStep(step.id) ? (
                            <Link
                                href={hrefFor(step.id)}
                                className="flex flex-col items-center gap-1.5"
                            >
                                {stepContent}
                            </Link>
                        ) : (
                            <span
                                className="flex flex-col items-center gap-1.5 opacity-40"
                                aria-disabled="true"
                                title="Selesaikan langkah sebelumnya"
                            >
                                {stepContent}
                            </span>
                        )}

                        {!isLast && (
                            <div className="relative mx-1 h-0.5 flex-1 overflow-hidden rounded-full bg-border sm:mx-2">
                                <div
                                    className={cn(
                                        "absolute inset-y-0 left-0 rounded-full bg-primary transition-all duration-500",
                                        status === "completed"
                                            ? "w-full"
                                            : "w-0",
                                    )}
                                />
                            </div>
                        )}
                    </div>
                );
            })}
        </div>
    );
}

export function DotProgress({
    current,
    total,
}: {
    current: number;
    total: number;
}) {
    return (
        <div className="flex items-center justify-center gap-2 sm:hidden">
            {Array.from({ length: total }, (_, i) => (
                <span
                    key={i}
                    className={cn(
                        "h-2 rounded-full transition-all duration-300",
                        i + 1 === current
                            ? "w-6 bg-primary"
                            : i + 1 < current
                              ? "w-2 bg-primary/50"
                              : "w-2 bg-border",
                    )}
                />
            ))}
        </div>
    );
}
