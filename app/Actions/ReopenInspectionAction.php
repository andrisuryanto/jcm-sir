<?php

namespace App\Actions;

use App\Enums\InspectionStatus;
use App\Enums\NotificationEvent;
use App\Enums\ProjectRole;
use App\Models\Inspection;
use App\Models\InspectionStatusLog;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\NotificationResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReopenInspectionAction
{
    public function __construct(
        private readonly ActivityLogService $logs,
        private readonly NotificationResolver $notifications,
    ) {}

    public function execute(User $actor, Inspection $inspection, string $reason): Inspection
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembukaan kembali wajib diisi.',
            ]);
        }

        if (! $actor->hasProjectRole($inspection->project, ProjectRole::Coordinator)) {
            throw ValidationException::withMessages([
                'inspection' => 'Hanya koordinator yang dapat membuka kembali SIR.',
            ]);
        }

        if ($inspection->status !== InspectionStatus::Closed) {
            throw ValidationException::withMessages([
                'inspection' => 'Hanya SIR Closed yang dapat dibuka kembali.',
            ]);
        }

        return DB::transaction(function () use ($actor, $inspection, $reason): Inspection {
            $inspection->update([
                'status' => InspectionStatus::Open->value,
                'closed_at' => null,
                'closed_by' => null,
                'closing_note' => null,
                'updated_by' => $actor->id,
            ]);

            InspectionStatusLog::create([
                'inspection_id' => $inspection->id,
                'from_status' => InspectionStatus::Closed->value,
                'to_status' => InspectionStatus::Open->value,
                'changed_by' => $actor->id,
                'note' => $reason,
            ]);

            $this->logs->record($inspection->project, $inspection, $actor, 'inspection.reopened', [
                'status' => [
                    'from' => InspectionStatus::Closed->value,
                    'to' => InspectionStatus::Open->value,
                ],
                'reason' => $reason,
            ]);

            DB::afterCommit(fn () => $this->notifications->send(
                NotificationEvent::InspectionReopened,
                $inspection,
                $actor,
                null,
                ['reason' => $reason],
            ));

            return $inspection;
        });
    }
}
