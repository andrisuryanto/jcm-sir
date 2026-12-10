import type { ReactNode } from "react";

import { Link } from "@inertiajs/react";
import { ChevronLeft, ChevronRight } from "lucide-react";

import { Button } from "@/components/ui/button";

import type { StepNavigation } from "./types";

export function StepShell({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <div className="flex flex-col gap-5">
            <div className="text-center sm:text-left">
                <h2 className="text-xl font-bold tracking-tight sm:text-2xl">
                    {title}
                </h2>
                {description && (
                    <p className="mt-1 text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {children}
        </div>
    );
}

export function StepActions({
    navigation,
    primaryAction,
    showSkip = false,
}: {
    navigation: StepNavigation;
    primaryAction: ReactNode;
    showSkip?: boolean;
}) {
    const { prevStep, nextStep, stepHref, canContinue, canSkip, reason } =
        navigation;

    return (
        <div className="fixed inset-x-0 bottom-0 z-30 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur">
            {!canContinue && reason && (
                <p className="mx-auto max-w-2xl px-4 pt-2 text-center text-xs text-amber-600">
                    {reason}
                </p>
            )}

            {/*
             * 3-column grid: kiri (prev) · tengah (primary) · kanan (skip)
             * Semua kolom sama lebar sehingga tombol utama selalu center.
             */}
            <div className="mx-auto grid max-w-2xl grid-cols-[auto_1fr_auto] items-center gap-2 px-4 py-3">
                {/* Kiri — tombol Sebelumnya atau spacer transparan */}
                {prevStep ? (
                    <Button
                        nativeButton={false}
                        render={<Link href={stepHref(prevStep)} />}
                        variant="outline"
                        size="icon"
                        className="h-12 w-12 gap-1.5"
                    >
                        <ChevronLeft className="size-4" aria-hidden />
                        <span className="hidden sm:inline">Sebelumnya</span>
                    </Button>
                ) : (
                    // Spacer tak terlihat — lebar 0 agar kolom tengah full
                    <span aria-hidden />
                )}

                {/* Tengah — aksi utama, selalu penuh */}
                <div className="min-w-0">{primaryAction}</div>

                {/* Kanan — tombol Lewati atau spacer */}
                {showSkip && canSkip && nextStep ? (
                    <Button
                        nativeButton={false}
                        render={<Link href={stepHref(nextStep)} />}
                        variant="ghost"
                        size="icon"
                        className="h-12 w-12 gap-1"
                    >
                        <span className="hidden sm:inline">Lewati</span>
                        <ChevronRight className="size-4" aria-hidden />
                    </Button>
                ) : (
                    <span aria-hidden />
                )}
            </div>
        </div>
    );
}

export function StepLayout({
    title,
    description,
    navigation,
    primaryAction,
    showSkip = false,
    mode = "wizard",
    children,
}: {
    title: string;
    description?: string;
    navigation: StepNavigation;
    primaryAction: ReactNode;
    showSkip?: boolean;
    mode?: "wizard" | "manage";
    children: ReactNode;
}) {
    if (mode === "manage") {
        return (
            <StepShell title={title} description={description}>
                <div className="flex flex-col gap-5">
                    {children}
                    {primaryAction && (
                        <div className="flex flex-col gap-2 border-t pt-4 sm:flex-row sm:justify-end">
                            {primaryAction}
                        </div>
                    )}
                </div>
            </StepShell>
        );
    }

    return (
        <>
            <StepShell title={title} description={description}>
                {children}
            </StepShell>
            <StepActions
                navigation={navigation}
                primaryAction={primaryAction}
                showSkip={showSkip}
            />
        </>
    );
}
