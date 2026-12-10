import { Moon, Sun } from "lucide-react";
import { useEffect, useState } from "react";

import { Button } from "@/components/ui/button";
import { useTheme } from "@/context/theme-provider-context";

export function ModeToggle() {
    const { theme, setTheme } = useTheme();
    const [isDark, setIsDark] = useState(false);

    useEffect(() => {
        setIsDark(
            theme === "dark" ||
                (theme === "system" &&
                    window.matchMedia("(prefers-color-scheme: dark)").matches),
        );
    }, [theme]);

    return (
        <Button
            variant="outline"
            size="icon"
            className="size-9 text-muted-foreground"
            onClick={() => setTheme(isDark ? "light" : "dark")}
            aria-label={isDark ? "Aktifkan mode terang" : "Aktifkan mode gelap"}
        >
            {isDark ? (
                <Sun className="size-5 text-amber-500" aria-hidden />
            ) : (
                <Moon className="size-5" aria-hidden />
            )}
        </Button>
    );
}
