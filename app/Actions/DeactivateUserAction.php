<?php

namespace App\Actions;

use App\Enums\ProjectMemberAction;
use App\Models\ProjectMemberLog;
use App\Models\User;

class DeactivateUserAction
{
    public function execute(User $actor, User $target): void
    {
        $target->forceFill(['is_active' => false])->save();

        // ASSUMPTION: penonaktifan adalah tindakan tingkat sistem, bukan keanggotaan proyek.
        ProjectMemberLog::record(null, $target, $actor, ProjectMemberAction::AccountDeactivated);
    }
}
