import { useEffect } from "react";

import { useForm } from "@inertiajs/react";

import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Switch } from "@/components/ui/switch";
import type { ApprovalSetting } from "@/types";

import { StepLayout } from "./step-layout";
import type {
    EligibleApprover,
    Project,
    StepNavigation,
} from "./types";

type ApprovalStepProps = {
    project: Project;
    approval_settings: ApprovalSetting;
    eligible_approvers: EligibleApprover[];
    navigation: StepNavigation;
    mode: "wizard" | "manage";
};

type ApprovalFormData = {
    is_required: boolean;
    approver_role: "project_head";
    mode: "wizard" | "manage";
};

export function ApprovalStep({
    project,
    approval_settings,
    eligible_approvers,
    navigation,
    mode,
}: ApprovalStepProps) {
    const { data, errors, processing, setData, put } =
        useForm<ApprovalFormData>({
            is_required: approval_settings.is_required,
            approver_role: approval_settings.approver_role,
            mode,
        });

    useEffect(() => {
        setData({
            is_required: approval_settings.is_required,
            approver_role: approval_settings.approver_role,
            mode,
        });
    }, [
        approval_settings.is_required,
        approval_settings.approver_role,
        mode,
        setData,
    ]);

    function save() {
        put(route("setup.approval.update", project.id), {
            preserveScroll: true,
        });
    }

    const needsApprover = data.is_required && eligible_approvers.length === 0;

    return (
        <StepLayout
            title="Persetujuan Memo"
            description="Tentukan apakah memo perlu disetujui Kepala Proyek sebelum nomor memo terbit."
            navigation={navigation}
            mode={mode}
            primaryAction={
                <Button
                    type="button"
                    className="h-11 w-full sm:w-auto"
                    disabled={processing}
                    onClick={save}
                >
                    Simpan pengaturan
                </Button>
            }
        >
            <div className="space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Alur persetujuan memo</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <label
                            htmlFor="approval-required"
                            className="flex items-start justify-between gap-4"
                        >
                            <span className="min-w-0">
                                <span className="block text-sm font-medium">
                                    Memo wajib disetujui
                                </span>
                                <span className="mt-0.5 block text-xs text-muted-foreground">
                                    {data.is_required
                                        ? "Memo baru berstatus draft dan belum mendapat nomor. Nomor memo terbit setelah Kepala Proyek menyetujui."
                                        : "Memo langsung terbit dengan nomor saat disimpan, tanpa perlu persetujuan."}
                                </span>
                            </span>
                            <Switch
                                id="approval-required"
                                checked={data.is_required}
                                onCheckedChange={(checked) =>
                                    setData("is_required", checked)
                                }
                            />
                        </label>
                        {errors.is_required && (
                            <p className="text-sm text-destructive">
                                {errors.is_required}
                            </p>
                        )}

                        <div className="rounded-xl border bg-background/50 p-3">
                            <p className="text-sm font-medium">
                                Penyetuju memo
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                Hanya Kepala Proyek di proyek ini yang dapat
                                menyetujui atau menolak memo. Admin sistem dan
                                pembuat memo tidak dapat menyetujui memo
                                sendiri.
                            </p>
                            <Badge variant="outline" className="mt-2">
                                Kepala Proyek
                            </Badge>
                            {errors.approver_role && (
                                <p className="mt-2 text-sm text-destructive">
                                    {errors.approver_role}
                                </p>
                            )}
                        </div>
                    </CardContent>
                </Card>

                {needsApprover && (
                    <Alert variant="warning">
                        <AlertTitle>
                            Belum ada Kepala Proyek yang bisa menyetujui
                        </AlertTitle>
                        <AlertDescription>
                            Tambahkan lewat tab Personel: pilih personel dengan
                            jabatan CM / Kepala Proyek / Kepala Bagian, lalu
                            tetapkan perannya sebagai Kepala Proyek. Setelah
                            itu simpan pengaturan ini.
                        </AlertDescription>
                    </Alert>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Kepala Proyek yang dapat menyetujui</CardTitle>
                        <CardDescription>
                            Hanya orang di bawah ini yang akan menerima
                            pengajuan memo untuk disetujui.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {eligible_approvers.length === 0 ? (
                            <p className="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground">
                                Belum ada Kepala Proyek yang dapat menyetujui.
                                Tambahkan melalui tab Personel.
                            </p>
                        ) : (
                            eligible_approvers.map((approver) => (
                                <div
                                    key={approver.id}
                                    className="flex items-center justify-between gap-3 rounded-xl border bg-background/50 p-3"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">
                                            {approver.name}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {approver.nrp}
                                            {approver.position_title &&
                                                ` · ${approver.position_title}`}
                                        </p>
                                    </div>
                                    <Badge variant="secondary">
                                        {approver.leadership_role ===
                                        "project_deputy"
                                            ? "Wakil Kepala Proyek"
                                            : "Kepala Proyek"}
                                    </Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </StepLayout>
    );
}
