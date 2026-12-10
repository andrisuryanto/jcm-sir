export type ReportOption = { value: string; label: string };
export type ReportIdNameOption = { id: number; name: string };

export type ReportSirAnalysis = {
    summary: {
        total: number;
        closed: number;
        open: number;
        closing_rate: number | null;
    };
    categories: Array<{
        id: number;
        name: string;
        total: number;
        closed: number;
        open: number;
        percent: number | null;
        closing_rate: number | null;
    }>;
    weekly: Array<{ key: string; label: string; total: number; closed: number }>;
    aging: Array<{ label: string; count: number; value: string }>;
    teams: Array<{ id: number; name: string; total: number; open: number; closed: number }>;
    areas: Array<{ name: string; total: number }>;
    packages: Array<{ name: string; total: number }>;
    recent: Array<{
        id: number;
        document_number: string;
        status: string;
        inspected_at: string | null;
    }>;
};

export type ReportMemoAnalysis = {
    status: Array<{ key: string; count: number }>;
    mine: Array<{ status: string; label: string; count: number }>;
    aspects: Array<{ id: number; name: string; count: number }>;
    contractors: Array<{ name: string; count: number }>;
    approval_queue: {
        pending: number;
        average_minutes: number | null;
        items: Array<{
            id: number;
            document_type: string;
            submitted_by: string | null;
            submitted_at: string;
        }>;
    };
};

export type ReportProjectAnalysis = {
    personnel_by_role: Array<{ role: string; label: string; count: number }>;
    never_logged_in: number;
    teams: Array<{ id: number; name: string; members: number; creators: number }>;
    setup: Array<{ key: string; label: string; passed: boolean; detail: string }>;
    approval_ready: boolean;
};

export type ReportFilters = {
    period: string;
    group_scope: string;
    group_id: string;
    category_id: string;
    aging: string;
};

export type ReportMeta = {
    generated_at: string;
    filters: ReportFilters;
    options: {
        periods: ReportOption[];
        groups: ReportIdNameOption[];
        categories: ReportIdNameOption[];
        aging: ReportOption[];
    };
    role: string;
    tabs: string[];
    closing_rate_definition: string;
};

export type ReportsShowProps = {
    analysis: {
        sir: ReportSirAnalysis;
        memo: ReportMemoAnalysis;
        project: ReportProjectAnalysis;
    };
    meta: ReportMeta;
};
