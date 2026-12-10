const idCurrency = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
});

const idNumber = new Intl.NumberFormat("id-ID");

export function formatCurrency(value?: number | null): string {
    if (value == null || Number.isNaN(value)) return "Rp 0";
    return idCurrency.format(value);
}

export function formatNumber(value?: number | null): string {
    if (value == null || Number.isNaN(value)) return "0";
    return idNumber.format(value);
}

export function parseNumber(value?: string | number | null): number {
    const raw = String(value ?? "").replace(/[^\d]/g, "");
    return raw ? parseInt(raw, 10) : 0;
}

export function formatDate(dateString?: string | Date | null): string {
    if (!dateString) return "-";
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return "-";
    return date.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}

export function formatDateLong(dateString?: string | Date | null): string {
    if (!dateString) return "-";
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return "-";
    return date.toLocaleDateString("id-ID", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
    });
}

export function formatDateTime(dateString?: string | Date | null): string {
    if (!dateString) return "-";
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return "-";
    return date.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
}

export function formatRelativeFromToday(
    dateString?: string | Date | null,
): string {
    if (!dateString) return "-";
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return "-";

    const now = new Date();
    const todayStart = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate(),
    );
    const dateStart = new Date(
        date.getFullYear(),
        date.getMonth(),
        date.getDate(),
    );
    const days = Math.round(
        (todayStart.getTime() - dateStart.getTime()) / 86400000,
    );

    if (days <= 0) return "Hari ini";
    if (days === 1) return "Kemarin";
    if (days < 7) return `${days} hari lalu`;
    if (days < 30) return `${Math.floor(days / 7)} minggu lalu`;
    return date.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}
