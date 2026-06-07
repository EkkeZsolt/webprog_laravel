<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    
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

    
    public function update(User $user, Project $project): bool
    {
        return $user->hasRole('admin') || $project->owner_id === $user->id;
    }

    
    public function delete(User $user, Project $project): bool
    {
        return $user->hasRole('admin') || $project->owner_id === $user->id;
    }

    
    public function manageMembers(User $user, Project $project): bool
    {
        return $user->hasRole('admin') || $project->owner_id === $user->id;
    }

    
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
