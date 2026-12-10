import { Check, X, Info, AlertTriangle } from "lucide-react";
import { Toaster as Sonner, type ToasterProps } from "sonner";

import { useTheme } from "@/context/theme-provider-context";

// ── Animated Icons ────────────────────────────────────────────────────────────

function SuccessIcon() {
    return (
        <span className="flex size-14 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/50">
            <Check
                className="size-7 text-green-600 dark:text-green-400"
                strokeWidth={3}
                style={{
                    strokeDasharray: 24,
                    strokeDashoffset: 24,
                    animation: "toast-draw 0.4s ease forwards 0.1s",
                }}
            />
        </span>
    );
}

function ErrorIcon() {
    return (
        <span className="flex size-14 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/50">
            <X
                className="size-7 text-red-600 dark:text-red-400"
                strokeWidth={3}
                style={{
                    strokeDasharray: 28,
                    strokeDashoffset: 28,
                    animation: "toast-draw 0.35s ease forwards 0.1s",
                }}
            />
        </span>
    );
}

function InfoIcon() {
    return (
        <span className="flex size-14 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/50">
            <Info className="size-7 text-blue-600 dark:text-blue-400 animate-[toast-pop_0.3s_ease_forwards]" />
        </span>
    );
}

function WarningIcon() {
    return (
        <span className="flex size-14 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/50">
            <AlertTriangle className="size-7 text-amber-600 dark:text-amber-400 animate-[toast-pop_0.3s_ease_forwards]" />
        </span>
    );
}

// ── Toaster ───────────────────────────────────────────────────────────────────

const Toaster = ({ ...props }: ToasterProps) => {
    const { theme = "system" } = useTheme();

    return (
        <>
            {/* Keyframe animations — diinjeksi sekali di DOM */}
            <style>{`
                @keyframes toast-draw {
                    to { stroke-dashoffset: 0; }
                }
                @keyframes toast-pop {
                    0%   { opacity: 0; transform: scale(0.6); }
                    70%  { transform: scale(1.15); }
                    100% { opacity: 1; transform: scale(1); }
                }
            `}</style>

            <Sonner
                theme={theme as ToasterProps["theme"]}
                position="top-center"
                expand
                gap={12}
                closeButton
                toastOptions={{
                    unstyled: true,
                    classNames: {
                        toast: [
                            "relative w-full max-w-sm rounded-2xl border px-5 py-4 shadow-xl",
                            "flex flex-col items-center gap-2 text-center",
                            "data-[type=success]:border-green-200 data-[type=success]:bg-green-50",
                            "data-[type=error]:border-red-200 data-[type=error]:bg-red-50",
                            "data-[type=info]:border-blue-200 data-[type=info]:bg-blue-50",
                            "data-[type=warning]:border-amber-200 data-[type=warning]:bg-amber-50",
                            "dark:data-[type=success]:border-green-900/50 dark:data-[type=success]:bg-green-950/60",
                            "dark:data-[type=error]:border-red-900/50 dark:data-[type=error]:bg-red-950/60",
                            "dark:data-[type=info]:border-blue-900/50 dark:data-[type=info]:bg-blue-950/60",
                            "dark:data-[type=warning]:border-amber-900/50 dark:data-[type=warning]:bg-amber-950/60",
                        ].join(" "),
                        icon: "mx-auto",
                        title: [
                            "text-sm font-semibold",
                            "data-[type=success]:text-green-600 dark:data-[type=success]:text-green-400",
                            "data-[type=error]:text-red-600 dark:data-[type=error]:text-red-400",
                            "data-[type=info]:text-blue-600 dark:data-[type=info]:text-blue-400",
                            "data-[type=warning]:text-amber-600 dark:data-[type=warning]:text-amber-400",
                        ].join(" "),
                        description:
                            "text-xs text-muted-foreground leading-relaxed",
                        closeButton: [
                            "absolute right-3 top-3 !size-6 flex items-center justify-center rounded-full",
                            "!bg-black/10 !text-foreground/60 hover:!bg-black/20",
                            "dark:!bg-white/10 dark:hover:!bg-white/20 transition-colors",
                        ].join(" "),
                    },
                }}
                icons={{
                    success: <SuccessIcon />,
                    error: <ErrorIcon />,
                    info: <InfoIcon />,
                    warning: <WarningIcon />,
                }}
                {...props}
            />
        </>
    );
};

export { Toaster };
