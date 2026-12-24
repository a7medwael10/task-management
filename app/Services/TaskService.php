<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function getGroups(string $filter, ?Project $selectedProject, Collection $projects): array
    {
        if ($filter === 'unassigned') {
            $tasks = Task::forProject(null)->ordered()->get();

            return $tasks->isEmpty() ? [] : [[
                'title' => 'Unassigned',
                'project_id' => null,
                'filter_key' => 'unassigned',
                'tasks' => $tasks,
            ]];
        }

        if ($selectedProject) {
            $tasks = Task::forProject($selectedProject->id)->ordered()->get();

            return $tasks->isEmpty() ? [] : [[
                'title' => $selectedProject->name,
                'project_id' => $selectedProject->id,
                'filter_key' => (string) $selectedProject->id,
                'tasks' => $tasks,
            ]];
        }

        $groupedTasks = Task::ordered()
            ->get()
            ->groupBy(fn (Task $task): string => $task->project_id === null ? 'unassigned' : (string) $task->project_id);

        $groups = [];

        foreach ($projects as $project) {
            $projectTasks = $groupedTasks->get((string) $project->id);

            if ($projectTasks && $projectTasks->isNotEmpty()) {
                $groups[] = [
                    'title' => $project->name,
                    'project_id' => $project->id,
                    'filter_key' => (string) $project->id,
                    'tasks' => $projectTasks,
                ];
            }
        }

        $unassignedTasks = $groupedTasks->get('unassigned');

        if ($unassignedTasks && $unassignedTasks->isNotEmpty()) {
            $groups[] = [
                'title' => 'Unassigned',
                'project_id' => null,
                'filter_key' => 'unassigned',
                'tasks' => $unassignedTasks,
            ];
        }

        return $groups;
    }

    public function create(string $name, ?int $projectId): Task
    {
        return DB::transaction(function () use ($name, $projectId): Task {
            $nextPriority = (int) Task::forProject($projectId)
                ->lockForUpdate()
                ->max('priority') + 1;

            return Task::create([
                'name' => $name,
                'project_id' => $projectId,
                'priority' => $nextPriority,
            ]);
        });
    }

    public function update(Task $task, string $name, ?int $newProjectId): void
    {
        DB::transaction(function () use ($task, $name, $newProjectId): void {
            $lockedTask = Task::whereKey($task->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldProjectId = $lockedTask->project_id;
            $oldPriority = $lockedTask->priority;

            if ($oldProjectId === $newProjectId) {
                $lockedTask->update(['name' => $name]);

                return;
            }

            $nextPriority = (int) Task::forProject($newProjectId)
                ->lockForUpdate()
                ->max('priority') + 1;

            $lockedTask->update([
                'name' => $name,
                'project_id' => $newProjectId,
                'priority' => $nextPriority,
            ]);

            $this->compactPriorities($oldProjectId, $oldPriority);
        });
    }

    public function delete(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            $lockedTask = Task::whereKey($task->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedTask) {
                return;
            }

            $projectId = $lockedTask->project_id;
            $deletedPriority = $lockedTask->priority;

            $lockedTask->delete();

            $this->compactPriorities($projectId, $deletedPriority);
        });
    }

    public function reorder(?int $projectId, array $taskIds): void
    {
        DB::transaction(function () use ($projectId, $taskIds): void {
            $existingIds = Task::forProject($projectId)
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            if (count($taskIds) !== count($existingIds) || array_diff($taskIds, $existingIds) !== []) {
                throw ValidationException::withMessages([
                    'task_ids' => ['The submitted tasks do not match the selected project. Please refresh and try again.'],
                ]);
            }

            foreach ($taskIds as $index => $taskId) {
                Task::whereKey($taskId)->update([
                    'priority' => $index + 1,
                ]);
            }
        });
    }

    private function compactPriorities(?int $projectId, int $afterPriority): void
    {
        Task::forProject($projectId)
            ->where('priority', '>', $afterPriority)
            ->decrement('priority');
    }
}
