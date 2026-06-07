<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * Megtekintheti-e a felhasználó a feladatot?
     * Igen, ha látja a hozzá tartozó projektet.
     */
    public function view(User $user, Task $task): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $project = $task->project;

        if ($project->owner_id === $user->id) {
            return true;
        }

        return $project->users()->where('user_id', $user->id)->exists();
    }

    /**
     * Módosíthatja-e a feladatot?
     * Igen, ha admin, a projekt tulajdonosa, vagy projektvezető csapattag.
     */
    public function update(User $user, Task $task): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $project = $task->project;

        if ($project->owner_id === $user->id) {
            return true;
        }

        return $user->hasRole('manager') && $project->users()->where('user_id', $user->id)->exists();
    }

    /**
     * Törölheti-e a feladatot?
     * Igen, ha admin vagy a projekt tulajdonosa.
     */
    public function delete(User $user, Task $task): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $task->project->owner_id === $user->id;
    }

    /**
     * Módosíthatja-e a feladat státuszát?
     * Igen, ha admin, projekt tulajdonos, projektvezető csapattag, VAGY ha ő a feladat felelőse (assignee_id === user->id).
     */
    public function updateStatus(User $user, Task $task): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $project = $task->project;

        if ($project->owner_id === $user->id) {
            return true;
        }

        if ($task->assignee_id === $user->id) {
            return true;
        }

        return $user->hasRole('manager') && $project->users()->where('user_id', $user->id)->exists();
    }
}
