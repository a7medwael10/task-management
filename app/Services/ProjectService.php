<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    public function delete(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $lockedProject = Project::whereKey($project->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedProject) {
                return;
            }

            $nextPriority = (int) Task::forProject(null)
                ->lockForUpdate()
                ->max('priority');

            $tasks = $lockedProject->tasks()
                ->ordered()
                ->lockForUpdate()
                ->get();

            foreach ($tasks as $task) {
                $nextPriority++;

                $task->update([
                    'project_id' => null,
                    'priority' => $nextPriority,
                ]);
            }

            $lockedProject->delete();
        });
    }
}
