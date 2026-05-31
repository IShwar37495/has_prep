<?php

namespace App\Observers;

use App\Models\StudyProject;
use App\Services\AppCache;

class StudyProjectObserver
{
    public function saved(StudyProject $project): void
    {
        AppCache::flushProject($project->id, $project->user_id);
    }

    public function deleted(StudyProject $project): void
    {
        AppCache::flushProject($project->id, $project->user_id);
    }
}
