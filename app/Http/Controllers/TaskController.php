<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderTasksRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private TaskService $taskService) {}

    public function index(Request $request): View|RedirectResponse
    {
        $projects = Project::withCount('tasks')->orderBy('name')->get();
        $unassignedCount = Task::forProject(null)->count();
        $filterParam = $request->query('project');

        $selectedFilter = 'all';
        $selectedProject = null;

        if ($filterParam === 'unassigned') {
            $selectedFilter = 'unassigned';
        } elseif ($filterParam !== null && $filterParam !== '') {
            $selectedProject = ctype_digit((string) $filterParam)
                ? $projects->firstWhere('id', (int) $filterParam)
                : null;

            if (! $selectedProject) {
                return redirect()->route('tasks.index');
            }

            $selectedFilter = (string) $selectedProject->id;
        }

        $taskGroups = $this->taskService->getGroups($selectedFilter, $selectedProject, $projects);

        return view('tasks.index', compact(
            'taskGroups',
            'projects',
            'unassignedCount',
            'selectedFilter',
            'selectedProject',
        ));
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $this->taskService->create(
            $request->string('name')->toString(),
            $request->filled('project_id') ? $request->integer('project_id') : null,
        );

        return $this->redirectToTasks($request->input('filter'))
            ->with('success', 'Task created successfully.');
    }

    public function edit(Request $request, Task $task): View
    {
        $projects = Project::orderBy('name')->get();
        $filter = $request->query('project');

        return view('tasks.edit', compact('task', 'projects', 'filter'));
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $this->taskService->update(
            $task,
            $request->string('name')->toString(),
            $request->filled('project_id') ? $request->integer('project_id') : null,
        );

        return $this->redirectToTasks($request->input('filter'))
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->taskService->delete($task);

        return $this->redirectToTasks($request->input('filter'))
            ->with('success', 'Task deleted successfully.');
    }

    public function reorder(ReorderTasksRequest $request): JsonResponse
    {
        $projectId = $request->filled('project_id') ? $request->integer('project_id') : null;
        $taskIds = array_map('intval', $request->validated('task_ids'));

        $this->taskService->reorder($projectId, $taskIds);

        return response()->json([
            'message' => 'Task order updated.',
        ]);
    }

    private function redirectToTasks(mixed $filter): RedirectResponse
    {
        if ($filter === 'unassigned') {
            return redirect()->route('tasks.index', ['project' => 'unassigned']);
        }

        if (is_scalar($filter) && ctype_digit((string) $filter) && Project::whereKey((int) $filter)->exists()) {
            return redirect()->route('tasks.index', ['project' => (int) $filter]);
        }

        return redirect()->route('tasks.index');
    }
}
