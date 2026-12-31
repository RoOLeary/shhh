<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('manage-staff-users');
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $target): bool
    {
        if (! $this->viewAny($actor)) {
            return false;
        }

        if ($actor->hasRole('super-admin')) {
            return true;
        }

        // Other user managers can only manage unassigned users and staff.
        return $target->getRoleNames()->diff(['staff'])->isEmpty()
            && $target->getDirectPermissions()->isEmpty()
            && $target->getAllPermissions()->pluck('name')
                ->diff($actor->getAllPermissions()->pluck('name'))->isEmpty();
    }

    public function assignRoles(User $actor, User $target, array $roles): bool
    {
        if ($target->exists ? ! $this->update($actor, $target) : ! $this->create($actor)) {
            return false;
        }

        if ($actor->hasRole('super-admin')) {
            // Prevent the current super-admin from demoting themselves.
            return ! ($target->exists && $actor->is($target))
                || in_array('super-admin', $roles, true);
        }

        // Prevent ordinary user managers from assigning elevated groups.
        if ($roles !== ['staff']) {
            return false;
        }

        $staff = Role::findByName('staff', 'web');

        return $staff->permissions->pluck('name')
            ->diff($actor->getAllPermissions()->pluck('name'))->isEmpty();
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->hasRole('super-admin')
            && $actor->can('manage-staff-users')
            && ! $actor->is($target);
    }

}
