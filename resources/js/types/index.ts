export type InspectionStatus = "open" | "closed";
export type PhotoType = "finding" | "closing";
export type MemoStatus = "open" | "closed";
export type MemoPhotoType = "documentation" | "evidence";
export type LeadershipRole = "project_head" | "project_deputy";
export type ApprovalStatus =
    | "draft"
    | "pending"
    | "approved"
    | "rejected"
    | "not_required";
export type ApprovalDecision = "pending" | "approved" | "rejected" | "cancelled";

export interface ApprovalSetting {
    document_type: "memo";
    is_required: boolean;
    approver_role: "project_head";
    approval_ready: boolean;
}

export interface ApprovalHistoryItem {
    id: number;
    round: number;
    status: ApprovalDecision;
    note: string | null;
    submitted_by: string | null;
    decided_by: string | null;
    decided_at: string | null;
}

export interface MemoApprovalInfo {
    submission_note: string | null;
    decision_note: string | null;
    history: ApprovalHistoryItem[];
}

export interface ApprovalInboxItem {
    id: number;
    round: number;
    submitted_at: string | null;
    submitted_by: string | null;
    memo: {
        id: number;
        document_number: string | null;
        work_name: string | null;
        work_area: string;
        addressee: string;
        aspects: string[];
        inspection: string | null;
        pdf_url: string;
    };
}

export interface ApprovalDetail {
    id: number;
    round: number;
    status: ApprovalDecision;
    submitted_at: string | null;
    submitted_by: string | null;
    decision_note: string | null;
}

export interface ApprovalMemoDetail {
    id: number;
    document_number: string | null;
    approval_status: ApprovalStatus;
    issuer_name: string;
    issuer_position: string | null;
    addressee: string;
    attention_to: string | null;
    work_name: string | null;
    work_area: string;
    body: string;
    instruction: string;
    deadline_days: number;
    aspects: string[];
    photos: MemoPhotoItem[];
    inspection: {
        id: number;
        document_number: string;
        work_area: string;
    } | null;
}

export interface VerificationInfo {
    document_number: string;
    project: { code: string; name: string };
    approved_at: string | null;
    approver: {
        name: string | null;
        position: string | null;
        job_title: string | null;
    };
}

export function approvalStatusLabel(status: ApprovalStatus): string {
    switch (status) {
        case "draft":
            return "Draft";
        case "pending":
            return "Menunggu persetujuan";
        case "approved":
            return "Disetujui";
        case "rejected":
            return "Ditolak";
        case "not_required":
            return "Terbit tanpa persetujuan";
    }
}

export interface InspectionCategory {
    id: number;
    name: string;
}

export interface InspectionGroupOption {
    id: number;
    name: string;
}

export interface WorkPackageOption {
    id: number;
    name: string;
    contractor?: string | null;
    attention_to?: string | null;
}

export interface WorkAreaOption {
    id: number;
    name: string;
}

export interface InspectionPhoto {
    id: number;
    type: PhotoType;
    url: string;
    original_name: string | null;
    caption: string | null;
    sort_order: number;
}

export interface InspectionStatusLog {
    id: number;
    from_status: string | null;
    to_status: string;
    note: string | null;
    changed_by: string | null;
    created_at: string;
}

export interface ActivityLogItem {
    id: number;
    action: string;
    changes: Record<string, unknown> | null;
    actor_name: string | null;
    created_at: string;
}

export interface InspectionDetail {
    id: number;
    document_number: string;
    status: InspectionStatus;
    inspector_name: string;
    inspector_position: string | null;
    inspected_at: string;
    work_name: string | null;
    work_area: string;
    description: string;
    follow_up: string | null;
    created_at: string;
    category: InspectionCategory | null;
    group: InspectionGroupOption | null;
    photos: InspectionPhoto[];
    status_logs: InspectionStatusLog[];
    activity_logs: ActivityLogItem[];
}

export interface InspectionListItem {
    id: number;
    document_number: string;
    status: InspectionStatus;
    work_name: string | null;
    work_area: string;
    inspected_at: string; // ISO string
    category: InspectionCategory | null;
    group: InspectionGroupOption | null;
    finding_photos_count: number;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface MemoAspect {
    id: number;
    name: string;
}

export interface MemoListItem {
    id: number;
    document_number: string | null;
    status: MemoStatus | null;
    approval_status: ApprovalStatus;
    is_overdue: boolean;
    is_due_soon: boolean;
    needs_receipt_confirmation: boolean;
    needs_receipt_reminder: boolean;
    issued_at: string | null;
    received_at: string | null;
    deadline_at: string | null;
    work_name: string | null;
    work_area: string;
    addressee: string;
    issuer_name: string;
    issuer_position: string | null;
    aspects: MemoAspect[];
    inspection: { id: number; document_number: string } | null;
    group: InspectionGroupOption | null;
}

export interface RelatedMemo {
    id: number;
    document_number: string | null;
    status: MemoStatus | null;
    deadline_at: string | null;
    aspects: MemoAspect[];
}

export interface MemoPhotoItem {
    id: number;
    type: MemoPhotoType;
    url: string;
    original_name: string | null;
    caption: string | null;
    from_sir: boolean;
    source_photo_id: number | null;
}

export interface MemoStatusLogItem {
    id: number;
    from_status: string | null;
    to_status: string;
    note: string | null;
    changed_by: string | null;
    created_at: string;
}

export interface MemoDetail {
    id: number;
    document_number: string | null;
    status: MemoStatus | null;
    approval_status: ApprovalStatus;
    is_published: boolean;
    is_overdue: boolean;
    is_due_soon: boolean;
    needs_receipt_confirmation: boolean;
    needs_receipt_reminder: boolean;
    issuer_name: string;
    issuer_position: string | null;
    addressee: string;
    attention_to: string | null;
    work_name: string | null;
    work_area: string;
    body: string;
    instruction: string;
    cc: string[];
    deadline_days: number;
    issued_at: string | null;
    received_at: string | null;
    deadline_at: string | null;
    closed_at: string | null;
    closing_note: string | null;
    aspects: MemoAspect[];
    inspection: {
        id: number;
        document_number: string;
        status: InspectionStatus;
        group: InspectionGroupOption | null;
    };
    photos: MemoPhotoItem[];
    status_logs: MemoStatusLogItem[];
    activity_logs: ActivityLogItem[];
}

export interface MemoPermissions {
    can_submit: boolean;
    can_cancel_submission: boolean;
    can_update: boolean;
    can_approve: boolean;
    can_reject: boolean;
    pdf_url: string;
    can_mark_received: boolean;
    can_close: boolean;
    can_close_inspection: boolean;
}

export interface MemoSourcePhoto {
    id: number;
    url: string;
    original_name: string | null;
    caption: string | null;
}

export interface MemoCreateInspection {
    id: number;
    document_number: string;
    work_package_id?: number | null;
    work_name: string | null;
    work_area: string;
    description: string;
    follow_up: string | null;
    inspected_at: string;
    photos: MemoSourcePhoto[];
}

export interface MemoEditData {
    id: number;
    approval_status: ApprovalStatus;
    aspect_ids: number[];
    addressee: string;
    attention_to: string | null;
    work_package_id: number | null;
    work_name: string | null;
    work_name_needs_review: boolean;
    work_area: string;
    body: string;
    instruction: string;
    cc: string[];
    deadline_days: number;
    issued_at: string;
    source_photo_ids: number[];
    photos: Array<{
        id: number;
        url: string;
        original_name: string | null;
        caption: string | null;
        from_sir: boolean;
    }>;
}

export type NotificationFilter = "unread" | "all";

export interface NotificationItem {
    id: string;
    event: string;
    title: string;
    body: string;
    document_number: string | null;
    actor_name: string | null;
    icon: string;
    tone: string;
    project_id: number | null;
    read_at: string | null;
    created_at: string;
    route: {
        name: string;
        parameters: Record<string, string | number>;
    };
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}
