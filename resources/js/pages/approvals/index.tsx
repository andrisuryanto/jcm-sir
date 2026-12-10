import { Link } from "@inertiajs/react";
import { formatDistanceToNow, parseISO } from "date-fns";
import { id as localeId } from "date-fns/locale";
import { CheckCircle2, Inbox } from "lucide-react";

import AppLayout from "@/app/layouts/app-layout";
import { buttonVariants } from "@/components/ui/button";
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from "@/components/ui/empty";
import {
    Item,
    ItemActions,
    ItemContent,
    ItemDescription,
    ItemGroup,
    ItemMedia,
    ItemTitle,
} from "@/components/ui/item";
import type { ApprovalInboxItem, PaginatedData } from "@/types";

interface Props {
    approvals: PaginatedData<ApprovalInboxItem>;
    pending_count: number;
}

function ageLabel(value: string | null): string {
    if (value === null) return "—";
    return formatDistanceToNow(parseISO(value), {
        addSuffix: true,
        locale: localeId,
    });
}

export default function ApprovalsIndex({ approvals, pending_count }: Props) {
    return (
        <AppLayout
            title="Persetujuan"
            description={`${pending_count} memo menunggu keputusan Anda`}
        >
            <div className="flex flex-col gap-4">
                {approvals.data.length === 0 ? (
                    <Empty className="border border-dashed">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <CheckCircle2
                                    className="text-success"
                                    aria-hidden
                                />
                            </EmptyMedia>
                            <EmptyTitle>Tidak ada pengajuan</EmptyTitle>
                            <EmptyDescription>
                                Tidak ada memo yang menunggu keputusan Anda.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <ItemGroup className="gap-2">
                        {approvals.data.map((approval) => (
                            <Item
                                key={approval.id}
                                size="sm"
                                render={
                                    <Link
                                        href={route(
                                            "approvals.show",
                                            approval.id,
                                        )}
                                    />
                                }
                            >
                                <ItemMedia
                                    variant="icon"
                                    className="text-muted-foreground"
                                >
                                    <Inbox aria-hidden />
                                </ItemMedia>
                                <ItemContent className="min-w-0">
                                    <ItemTitle className="line-clamp-none w-full wrap-break-word whitespace-normal">
                                        {approval.memo.document_number ??
                                            `Memo #${approval.memo.id}`}
                                    </ItemTitle>
                                    <ItemDescription className="line-clamp-none wrap-break-word whitespace-normal text-xs text-foreground/70">
                                        {[
                                            approval.memo.addressee,
                                            approval.memo.work_name ||
                                                approval.memo.work_area,
                                            approval.submitted_by
                                                ? `Oleh ${approval.submitted_by}`
                                                : null,
                                        ]
                                            .filter(Boolean)
                                            .join(" · ")}
                                    </ItemDescription>
                                </ItemContent>
                                <ItemActions className="flex-col items-end gap-1">
                                    <span className="text-xs font-medium text-warning">
                                        {ageLabel(approval.submitted_at)}
                                    </span>
                                    {approval.round > 1 && (
                                        <span className="text-[11px] text-muted-foreground">
                                            Putaran {approval.round}
                                        </span>
                                    )}
                                </ItemActions>
                            </Item>
                        ))}
                    </ItemGroup>
                )}

                {approvals.last_page > 1 && (
                    <div className="flex items-center justify-between gap-3">
                        <Link
                            href={route("approvals.index", {
                                page: approvals.current_page - 1,
                            })}
                            className={`${buttonVariants({ variant: "outline", size: "sm" })} ${approvals.current_page === 1 ? "pointer-events-none opacity-50" : ""}`}
                            aria-disabled={approvals.current_page === 1}
                        >
                            Sebelumnya
                        </Link>
                        <span className="text-xs text-muted-foreground">
                            {approvals.current_page} / {approvals.last_page}
                        </span>
                        <Link
                            href={route("approvals.index", {
                                page: approvals.current_page + 1,
                            })}
                            className={`${buttonVariants({ variant: "outline", size: "sm" })} ${approvals.current_page === approvals.last_page ? "pointer-events-none opacity-50" : ""}`}
                            aria-disabled={
                                approvals.current_page === approvals.last_page
                            }
                        >
                            Berikutnya
                        </Link>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
