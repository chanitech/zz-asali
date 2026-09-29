<?php

namespace App\Policies\Concerns;

use App\Models\User;

/**
 * A policy whose every ability needs the same one permission. Admins already pass every
 * check through Gate::before; this is what staff (or a future role) is measured against.
 */
trait GatedByPermission
{
    abstract protected function permission(): string;

    public function viewAny(User $user): bool
    {
        return $user->can($this->permission());
    }

    public function view(User $user): bool
    {
        return $user->can($this->permission());
    }

    public function create(User $user): bool
    {
        return $user->can($this->permission());
    }

    public function update(User $user): bool
    {
        return $user->can($this->permission());
    }

    public function delete(User $user): bool
    {
        return $user->can($this->permission());
    }

    public function deleteAny(User $user): bool
    {
        return $user->can($this->permission());
    }

    public function restore(User $user): bool
    {
        return $user->can($this->permission());
    }

    public function forceDelete(User $user): bool
    {
        return $user->can($this->permission());
    }
}
