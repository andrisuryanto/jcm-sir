<?php

namespace App\Enums;

enum ProjectMemberAction: string
{
    case AccountCreated = 'account_created';
    case MemberAdded = 'member_added';
    case RoleChanged = 'role_changed';
    case MemberUpdated = 'member_updated';
    case MemberRemoved = 'member_removed';
    case PasswordReset = 'password_reset';
    case AccountDeactivated = 'account_deactivated';
    case AccountReactivated = 'account_reactivated';
}
