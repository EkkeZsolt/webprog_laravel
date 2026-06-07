<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

class AttachmentPolicy
{
    /**
     * Megtekintheti (letöltheti) a mellékletet?
     * Igen, ha tagja vagy tulajdonosa a projektnek, amihez a feladat tartozik.
     */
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

    /**
     * Törölheti-e a mellékletet?
     * Igen, ha ő töltötte fel, vagy ha ő a projekt tulajdonosa, vagy ha adminisztrátor.
     */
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
