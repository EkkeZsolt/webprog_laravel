<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

class AttachmentPolicy
{
    
    public function view(User $user, Attachment $attachment): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $project = $attachment->task->project;

        if ($project->owner_id === $user->id) {
            return true;
        }

        return $project->users()->where('user_id', $user->id)->exists();
    }

    
    public function delete(User $user, Attachment $attachment): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($attachment->uploaded_by_id === $user->id) {
            return true;
        }

        return $attachment->task->project->owner_id === $user->id;
    }
}
