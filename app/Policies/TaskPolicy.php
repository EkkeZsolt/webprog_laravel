<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    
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

    
    public function delete(User $user, Task $task): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $task->project->owner_id === $user->id;
    }

    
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
