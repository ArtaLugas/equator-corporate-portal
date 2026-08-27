<?php

namespace App\Policies;

use App\Models\Admin;

/**
 * Authorization for Messages.
 *
 * Reading, replying, archiving and spam-flagging are gated by the "message.*"
 * permission middleware (see MessageController::middleware), so this policy
 * carries only the rules permissions cannot express: deletion and the trash are
 * super-admin-only, on top of the message.delete permission.
 */
class MessagePolicy
{
    /**
     * Super admins bypass all checks.
     */
    public function before(Admin $admin, string $ability): ?bool
    {
        return $admin->isSuperAdmin() ? true : null;
    }

    // Super Admin only (granted via before(); these are the non-super fallbacks)
    public function delete(Admin $admin): bool
    {
        return false;
    }

    public function restore(Admin $admin): bool
    {
        return false;
    }

    public function forceDelete(Admin $admin): bool
    {
        return false;
    }

    public function viewTrash(Admin $admin): bool
    {
        return false;
    }
}
