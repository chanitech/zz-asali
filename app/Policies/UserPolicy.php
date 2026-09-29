<?php

namespace App\Policies;

/**
 * User management in the admin is split across two resources (Customers, Team) that each
 * gate on their own permission via canViewAny()/canEdit() overrides, not this policy. This
 * exists only as a safety net: without an override, nobody but admin (via Gate::before) may
 * touch a user record.
 */
class UserPolicy
{
    public function viewAny(): bool
    {
        return false;
    }

    public function view(): bool
    {
        return false;
    }

    public function create(): bool
    {
        return false;
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }
}
