<?php

namespace App\Observers;

use App\Models\StudyProjectItem;
use App\Services\AppCache;

class StudyProjectItemObserver
{
    public function saved(StudyProjectItem $item): void
    {
        $this->flushFor($item);
    }

    public function deleted(StudyProjectItem $item): void
    {
        $this->flushFor($item);
    }

    private function flushFor(StudyProjectItem $item): void
    {
        $item->loadMissing('project:id,user_id');

        AppCache::flushProject($item->study_project_id, $item->project?->user_id);
    }
}
