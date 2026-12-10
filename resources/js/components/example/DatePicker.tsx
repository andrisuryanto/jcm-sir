import * as React from "react";
import { format, parseISO, isValid } from "date-fns";
import { id as idLocale } from "date-fns/locale";
import { CalendarIcon } from "lucide-react";
import { cn } from "cn";
import { Calendar } from "@/components/ui/calendar";
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from "@/components/ui/popover";
import { Button } from "@/components/ui/button";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { formatDate } from "@/lib/format";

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

const parseDateValue = (value?: string | null): Date | undefined => {
    if (!value?.trim()) return undefined;
    const parsed = parseISO(value);
    if (isValid(parsed)) {
        return new Date(
            Date.UTC(parsed.getFullYear(), parsed.getMonth(), parsed.getDate()),
        );
    }
    const fallback = new Date(value);
    return isValid(fallback)
        ? new Date(
              Date.UTC(
                  fallback.getFullYear(),
                  fallback.getMonth(),
                  fallback.getDate(),
              ),
          )
        : undefined;
};

interface DatePickerProps {
    id?: string;
    value?: string | null;
    onValueChange?: (value: string | null) => void;
    placeholder?: string;
    disabled?: boolean;
    invalid?: boolean;
    className?: string;
    fromYear?: number;
    toYear?: number;
}

function DatePicker({
    id,
    value,
    onValueChange,
    placeholder = "Pilih tanggal",
    disabled,
    invalid,
    className,
    fromYear = 1940,
    toYear = new Date().getFullYear() + 5,
}: DatePickerProps) {
    const [open, setOpen] = React.useState(false);

    const selected = React.useMemo(() => parseDateValue(value), [value]);

    const [month, setMonth] = React.useState<number>(
        selected ? selected.getUTCMonth() : new Date().getMonth(),
    );
    const [year, setYear] = React.useState<number>(
        selected ? selected.getUTCFullYear() : new Date().getFullYear(),
    );

    // Sync navigasi kalender saat value berubah dari luar
    React.useEffect(() => {
        if (selected) {
            setMonth(selected.getUTCMonth());
            setYear(selected.getUTCFullYear());
        }
    }, [selected]);

    const years = React.useMemo(() => {
        const arr: number[] = [];
        for (let y = toYear; y >= fromYear; y--) arr.push(y);
        return arr;
    }, [fromYear, toYear]);

    const handleSelect = (date: Date | undefined) => {
        if (!date) {
            onValueChange?.(null);
            setOpen(false);
            return;
        }
        const utc = new Date(
            Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()),
        );
        setMonth(utc.getUTCMonth());
        setYear(utc.getUTCFullYear());
        onValueChange?.(format(utc, "yyyy-MM-dd"));
        setOpen(false);
    };

    const handleMonthChange = (val: string) => {
        const m = parseInt(val, 10);
        setMonth(m);
        // Jika sudah ada tanggal terpilih, perbarui juga value-nya
        if (selected) {
            const day = Math.min(
                selected.getUTCDate(),
                new Date(year, m + 1, 0).getDate(),
            );
            const utc = new Date(Date.UTC(year, m, day));
            onValueChange?.(format(utc, "yyyy-MM-dd"));
        }
    };

    const handleYearChange = (val: string) => {
        const y = parseInt(val, 10);
        setYear(y);
        if (selected) {
            const day = Math.min(
                selected.getUTCDate(),
                new Date(y, month + 1, 0).getDate(),
            );
            const utc = new Date(Date.UTC(y, month, day));
            onValueChange?.(format(utc, "yyyy-MM-dd"));
        }
    };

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
                            "w-full justify-start gap-2 text-left font-normal",
                            !value && "text-muted-foreground",
                            invalid &&
                                "border-destructive ring-3 ring-destructive/20 dark:border-destructive/50",
                            className,
                        )}
                    >
                        <CalendarIcon className="size-4 shrink-0" />
                        {value ? formatDate(value) : placeholder}
                    </Button>
                }
            />
            <PopoverContent className="w-auto p-0" align="start">
                {/* Header navigasi bulan & tahun */}
                <div className="flex items-center gap-2 border-b px-3 py-2.5">
                    <Select
                        items={MONTHS.map((m, i) => ({
                            label: m,
                            value: i.toString(),
                        }))}
                        value={month.toString()}
                        onValueChange={(val) => val && handleMonthChange(val)}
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
                        items={years.map((y) => ({
                            label: y.toString(),
                            value: y.toString(),
                        }))}
                        value={year.toString()}
                        onValueChange={(val) => val && handleYearChange(val)}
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

                <Calendar
                    mode="single"
                    selected={selected}
                    onSelect={handleSelect}
                    month={new Date(year, month)}
                    onMonthChange={(m) => {
                        setMonth(m.getMonth());
                        setYear(m.getFullYear());
                    }}
                    locale={idLocale}
                    disabled={disabled}
                />
            </PopoverContent>
        </Popover>
    );
}

export { DatePicker, type DatePickerProps };
