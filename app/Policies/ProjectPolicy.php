<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Megtekintheti-e a felhasználó a projektet?
     * Igen, ha adminisztrátor, a projekt tulajdonosa, vagy a projekt tagja.
     */
    public function view(User $user, Project $project): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($project->owner_id === $user->id) {
            return true;
        }

        return $project->users()->where('user_id', $user->id)->exists();
    }

    /**
     * Módosíthatja-e a felhasználó a projektet?
     * Igen, ha adminisztrátor vagy a projekt tulajdonosa.
     */
    public function update(User $user, Project $project): bool
    {
        return $user->hasRole('admin') || $project->owner_id === $user->id;
    }

    /**
     * Törölheti-e a felhasználó a projektet?
     * Igen, ha adminisztrátor vagy a projekt tulajdonosa.
     */
    public function delete(User $user, Project $project): bool
    {
        return $user->hasRole('admin') || $project->owner_id === $user->id;
    }

    /**
     * Adhat-e hozzá csapattagot a projekthez?
     * Igen, ha adminisztrátor vagy a projekt tulajdonosa.
     */
    public function manageMembers(User $user, Project $project): bool
    {
        return $user->hasRole('admin') || $project->owner_id === $user->id;
    }

    /**
     * Hozhat-e létre új feladatot a projektben?
     * Igen, ha adminisztrátor, a projekt tulajdonosa, vagy projektvezető (manager), aki tagja a projektnek.
     */
    public function createTask(User $user, Project $project): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($project->owner_id === $user->id) {
            return true;
        }

        return $user->hasRole('manager') && $project->users()->where('user_id', $user->id)->exists();
    }
}
