import { appConfig } from "@/config/app";

export function AppBrand() {
    return (
        <div className="flex min-w-0 items-center gap-2.5">
            <img
                src="/images/logo/logo.png"
                alt={`${appConfig.name} logo`}
                className="size-8 shrink-0 object-contain"
            />
            <div className="flex min-w-0 flex-col leading-tight">
                <span className="text-base font-semibold tracking-tight">
                    {appConfig.name}
                </span>
                <span className="text-[10px] text-muted-foreground">
                    {appConfig.description}
                </span>
            </div>
        </div>
    );
}
