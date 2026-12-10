<?php

namespace App\Actions;

use App\Enums\ProjectMemberAction;
use App\Models\ProjectMemberLog;
use App\Models\User;

class ActivateUserAction
{
    public function execute(User $actor, User $target): void
    {
        $target->forceFill(['is_active' => true])->save();

        ProjectMemberLog::record(
            null,
            $target,
            $actor,
            ProjectMemberAction::AccountReactivated,
        );
    }
}
