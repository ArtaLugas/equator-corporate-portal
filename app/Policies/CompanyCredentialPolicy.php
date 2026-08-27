<?php

namespace App\Policies;

use App\Models\Admin;

/**
 * Authorization for Company Credentials. Auto-discovered by Laravel
 * (CompanyCredential → CompanyCredentialPolicy).
 *
 * Every content-management ability is gated by the "company-credential.*"
 * permission middleware (see AuthorizesModuleActions), so this policy carries
 * only the one rule permissions cannot express: permanent deletion is reserved
 * for super admins.
 */
class CompanyCredentialPolicy
{
    /** Super admins bypass all checks. */
    public function before(Admin $admin, string $ability): ?bool
    {
        return $admin->isSuperAdmin() ? true : null;
    }

    /** Permanent deletion — super admin only (granted via before()). */
    public function forceDelete(Admin $admin): bool
    {
        return false;
    }
}
