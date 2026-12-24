<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $tasksByProject = [
            'Website Redesign' => [
                'Audit current navigation structure',
                'Create Bootstrap 5 component wireframes',
                'Build responsive landing page layout',
                'Verify cross-browser accessibility',
            ],
            'Mobile App' => [
                'Set up push notification permissions',
                'Implement offline task caching',
                'Optimize startup splash screen',
            ],
            'Internal Tools' => [
                'Automate nightly MySQL backups',
                'Add CSV export for weekly reports',
                'Review server log rotation policy',
            ],
        ];

        $projects = Project::whereIn('name', array_keys($tasksByProject))
            ->get()
            ->keyBy('name');

        foreach ($tasksByProject as $projectName => $tasks) {
            $project = $projects->get($projectName);

            if (! $project) {
                continue;
            }

            foreach ($tasks as $index => $taskName) {
                Task::create([
                    'project_id' => $project->id,
                    'name' => $taskName,
                    'priority' => $index + 1,
                ]);
            }
        }

        $unassignedTasks = [
            'Update team onboarding checklist',
            'Prepare sprint retrospective notes',
            'Clean up stale feature branches',
        ];

        foreach ($unassignedTasks as $index => $taskName) {
            Task::create([
                'project_id' => null,
                'name' => $taskName,
                'priority' => $index + 1,
            ]);
        }
    }
}
