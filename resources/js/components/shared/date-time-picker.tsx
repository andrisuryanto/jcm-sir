import * as React from "react";
import { format, isValid, parseISO } from "date-fns";
import { id as idLocale } from "date-fns/locale";
import { CalendarIcon } from "lucide-react";
import { cn } from "cn";

import { Button } from "@/components/ui/button";
import { Calendar } from "@/components/ui/calendar";
import { Input } from "@/components/ui/input";
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from "@/components/ui/popover";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";

// ── Konstanta ──────────────────────────────────────────────────────────────────

const MONTHS = [
    "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember",
];

// ── Helpers ────────────────────────────────────────────────────────────────────

/**
 * Parse nilai string "yyyy-MM-dd'T'HH:mm" atau "yyyy-MM-dd" menjadi objek Date.
 * Mengembalikan undefined jika nilai kosong atau tidak valid.
 */
function parseValue(value?: string | null): Date | undefined {
    if (!value?.trim()) return undefined;
    const d = parseISO(value);
    return isValid(d) ? d : undefined;
}

/**
 * Format Date ke string "yyyy-MM-dd'T'HH:mm" (format datetime-local HTML).
 */
function toLocalString(date: Date): string {
    const pad = (n: number) => String(n).padStart(2, "0");
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/** Label tampilan untuk trigger button. */
function formatDisplay(date: Date): string {
    return format(date, "EEEE, d MMMM yyyy · HH:mm", { locale: idLocale });
}

// ── Komponen ──────────────────────────────────────────────────────────────────

export interface DateTimePickerProps {
    id?: string;
    /** Nilai ISO string "yyyy-MM-ddTHH:mm" atau null/undefined. */
    value?: string | null;
    /** Dipanggil dengan string "yyyy-MM-ddTHH:mm", atau null saat dikosongkan. */
    onValueChange?: (value: string | null) => void;
    placeholder?: string;
    disabled?: boolean;
    invalid?: boolean;
    className?: string;
    fromYear?: number;
    toYear?: number;
}

export function DateTimePicker({
    id,
    value,
    onValueChange,
    placeholder = "Pilih tanggal & waktu",
    disabled,
    invalid,
    className,
    fromYear = 2020,
    toYear = new Date().getFullYear() + 1,
}: DateTimePickerProps) {
    const [open, setOpen] = React.useState(false);

    const parsed = React.useMemo(() => parseValue(value), [value]);

    // State navigasi kalender
    const [navMonth, setNavMonth] = React.useState<number>(
        parsed ? parsed.getMonth() : new Date().getMonth(),
    );
    const [navYear, setNavYear] = React.useState<number>(
        parsed ? parsed.getFullYear() : new Date().getFullYear(),
    );

    // State waktu sebagai string "HH:mm"
    const [timeStr, setTimeStr] = React.useState<string>(() => {
        if (parsed) {
            const pad = (n: number) => String(n).padStart(2, "0");
            return `${pad(parsed.getHours())}:${pad(parsed.getMinutes())}`;
        }
        const now = new Date();
        const pad = (n: number) => String(n).padStart(2, "0");
        return `${pad(now.getHours())}:${pad(now.getMinutes())}`;
    });

    // Sync state saat value berubah dari luar
    React.useEffect(() => {
        if (parsed) {
            setNavMonth(parsed.getMonth());
            setNavYear(parsed.getFullYear());
            const pad = (n: number) => String(n).padStart(2, "0");
            setTimeStr(`${pad(parsed.getHours())}:${pad(parsed.getMinutes())}`);
        }
    }, [value]);

    const years = React.useMemo(() => {
        const arr: number[] = [];
        for (let y = toYear; y >= fromYear; y--) arr.push(y);
        return arr;
    }, [fromYear, toYear]);

    // ── Handlers ────────────────────────────────────────────────────────────

    function applyDateTime(date: Date, time: string) {
        const [h = 0, m = 0] = time.split(":").map(Number);
        const result = new Date(date);
        result.setHours(h, m, 0, 0);
        onValueChange?.(toLocalString(result));
    }

    function handleDaySelect(day: Date | undefined) {
        if (!day) return;
        applyDateTime(day, timeStr);
        // Tidak langsung tutup — biarkan user ubah waktu dulu
    }

    function handleTimeChange(e: React.ChangeEvent<HTMLInputElement>) {
        const t = e.target.value;
        setTimeStr(t);
        if (parsed) applyDateTime(parsed, t);
    }

    function handleMonthChange(val: string) {
        const m = parseInt(val, 10);
        setNavMonth(m);
        if (parsed) {
            const day = Math.min(
                parsed.getDate(),
                new Date(navYear, m + 1, 0).getDate(),
            );
            const updated = new Date(parsed);
            updated.setFullYear(navYear, m, day);
            applyDateTime(updated, timeStr);
        }
    }

    function handleYearChange(val: string) {
        const y = parseInt(val, 10);
        setNavYear(y);
        if (parsed) {
            const day = Math.min(
                parsed.getDate(),
                new Date(y, navMonth + 1, 0).getDate(),
            );
            const updated = new Date(parsed);
            updated.setFullYear(y, navMonth, day);
            applyDateTime(updated, timeStr);
        }
    }

    // ── Render ───────────────────────────────────────────────────────────────

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger
                render={
                    <Button
                        id={id}
                        type="button"
                        variant="outline"
                        disabled={disabled}
                        aria-invalid={invalid}
                        className={cn(
                            "h-12 w-full justify-start gap-2 text-left font-normal",
                            !value && "text-muted-foreground",
                            invalid &&
                                "border-destructive ring-3 ring-destructive/20 dark:border-destructive/50",
                            className,
                        )}
                    />
                }
            >
                <CalendarIcon
                    className="size-4 shrink-0 text-muted-foreground"
                    aria-hidden
                />
                <span className="truncate">
                    {parsed ? formatDisplay(parsed) : placeholder}
                </span>
            </PopoverTrigger>

            <PopoverContent className="w-auto p-0" align="start" side="bottom">
                {/* ── Header navigasi bulan & tahun ── */}
                <div className="flex items-center gap-2 border-b px-3 py-2.5">
                    <Select
                        value={navMonth.toString()}
                        onValueChange={(v) => v && handleMonthChange(v)}
                    >
                        <SelectTrigger className="h-8 w-[130px] text-sm">
                            <SelectValue placeholder="Bulan" />
                        </SelectTrigger>
                        <SelectContent>
                            {MONTHS.map((name, index) => (
                                <SelectItem key={name} value={index.toString()}>
                                    {name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select
                        value={navYear.toString()}
                        onValueChange={(v) => v && handleYearChange(v)}
                    >
                        <SelectTrigger className="h-8 w-[90px] text-sm">
                            <SelectValue placeholder="Tahun" />
                        </SelectTrigger>
                        <SelectContent>
                            {years.map((y) => (
                                <SelectItem key={y} value={y.toString()}>
                                    {y}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                {/* ── Kalender ── */}
                <Calendar
                    mode="single"
                    selected={parsed}
                    onSelect={handleDaySelect}
                    month={new Date(navYear, navMonth)}
                    onMonthChange={(m) => {
                        setNavMonth(m.getMonth());
                        setNavYear(m.getFullYear());
                    }}
                    locale={idLocale}
                    disabled={(date) => disabled === true || date > new Date()}
                />

                {/* ── Input waktu ── */}
                <div className="flex items-center gap-3 border-t px-3 py-2.5">
                    <span className="text-sm text-muted-foreground">Waktu</span>
                    <Input
                        type="time"
                        value={timeStr}
                        onChange={handleTimeChange}
                        className={cn(
                            "h-8 w-28 appearance-none text-sm",
                            "[&::-webkit-calendar-picker-indicator]:hidden",
                            "[&::-webkit-calendar-picker-indicator]:appearance-none",
                        )}
                    />
                    <Button
                        type="button"
                        size="sm"
                        className="ml-auto"
                        onClick={() => setOpen(false)}
                    >
                        Selesai
                    </Button>
                </div>
            </PopoverContent>
        </Popover>
    );
}
