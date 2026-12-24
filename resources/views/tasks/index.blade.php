@extends('layouts.app')

@section('title', 'Tasks - Task Manager')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 mb-0">
                    @if ($selectedProject)
                        {{ $selectedProject->name }}
                    @elseif ($selectedFilter === 'unassigned')
                        Unassigned Tasks
                    @else
                        All Tasks
                    @endif
                </h1>
                <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary btn-sm">Manage Projects</a>
            </div>

            @include('tasks.partials.filter-bar')

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form action="{{ route('tasks.store') }}" method="POST" class="row g-2 align-items-start">
                        @csrf
                        @if ($selectedFilter !== 'all')
                            <input type="hidden" name="filter" value="{{ $selectedFilter }}">
                        @endif

                        <div class="col-md-6">
                            <input
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                class="form-control @error('name') is-invalid @enderror"
                                placeholder="New task name"
                                required
                                maxlength="255"
                            >
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            @php
                                $defaultProjectId = session()->hasOldInput('project_id')
                                    ? old('project_id')
                                    : $selectedProject?->id;
                            @endphp
                            <select name="project_id" class="form-select @error('project_id') is-invalid @enderror">
                                <option value="" @selected($defaultProjectId === null || $defaultProjectId === '')>Unassigned</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected((string) $defaultProjectId === (string) $project->id)>
                                        {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary">Add Task</button>
                        </div>
                    </form>
                </div>
            </div>

            @if (empty($taskGroups))
                <div class="card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted text-center py-4 mb-0">
                            @if ($selectedProject)
                                No tasks in {{ $selectedProject->name }} yet.
                            @elseif ($selectedFilter === 'unassigned')
                                No unassigned tasks right now.
                            @else
                                No tasks found. Create your first task above.
                            @endif
                        </p>
                    </div>
                </div>
            @else
                <p class="small text-muted mb-2">Drag tasks within a group to reorder their priorities.</p>

                @foreach ($taskGroups as $group)
                    <div class="card shadow-sm mb-3 task-group-card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                            <div class="d-flex align-items-center gap-2">
                                @if ($selectedFilter === 'all')
                                    <a
                                        href="{{ route('tasks.index', ['project' => $group['filter_key']]) }}"
                                        class="fw-semibold text-decoration-none text-dark"
                                    >
                                        {{ $group['title'] }}
                                    </a>
                                @else
                                    <span class="fw-semibold">{{ $group['title'] }}</span>
                                @endif
                                <span class="badge text-bg-secondary">{{ $group['tasks']->count() }}</span>
                            </div>
                            <span class="reorder-status small fw-medium" aria-live="polite"></span>
                        </div>

                        <ul
                            class="list-group list-group-flush sortable-task-list"
                            data-reorder-url="{{ route('tasks.reorder', [], false) }}"
                            data-project-id="{{ $group['project_id'] ?? '' }}"
                        >
                            @foreach ($group['tasks'] as $task)
                                <li
                                    class="list-group-item d-flex align-items-center gap-3 py-3 {{ $group['tasks']->count() > 1 ? 'task-item user-select-none' : '' }}"
                                    data-task-id="{{ $task->id }}"
                                >
                                    <span
                                        class="drag-handle text-muted px-1 {{ $group['tasks']->count() > 1 ? '' : 'opacity-25' }}"
                                        title="{{ $group['tasks']->count() > 1 ? 'Drag to reorder' : '' }}"
                                    >
                                        &#8942;&#8942;
                                    </span>

                                    <span class="badge text-bg-dark priority-badge" style="min-width: 36px;">
                                        #{{ $task->priority }}
                                    </span>

                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-medium text-break">{{ $task->name }}</div>
                                        <div class="text-muted small mt-1">
                                            Created {{ $task->created_at->format('M d, Y') }}
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                        <a
                                            href="{{ route('tasks.edit', array_filter(['task' => $task, 'project' => $selectedFilter !== 'all' ? $selectedFilter : null])) }}"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Edit
                                        </a>
                                        <form
                                            action="{{ route('tasks.destroy', $task) }}"
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Delete this task?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            @if ($selectedFilter !== 'all')
                                                <input type="hidden" name="filter" value="{{ $selectedFilter }}">
                                            @endif
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endsection

@if (! empty($taskGroups))
    @push('styles')
        <style>
            .task-item {
                cursor: grab;
            }
            .task-item:active {
                cursor: grabbing;
            }
            .sortable-ghost {
                opacity: 0.4;
                background-color: #e9ecef;
            }
            .sortable-fallback {
                opacity: 0.95 !important;
                background-color: #ffffff;
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const lists = document.querySelectorAll('.sortable-task-list');
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                const setStatus = (statusEl, message, className = 'text-muted') => {
                    if (!statusEl) {
                        return;
                    }
                    statusEl.textContent = message;
                    statusEl.className = `reorder-status small fw-medium ${className}`;
                };

                const initAllSortables = () => {
                    lists.forEach((taskList) => {
                        const card = taskList.closest('.task-group-card');
                        const statusEl = card?.querySelector('.reorder-status');
                        const initialItems = Array.from(taskList.querySelectorAll('li[data-task-id]'));

                        if (initialItems.length <= 1) {
                            return;
                        }

                        if (typeof Sortable === 'undefined') {
                            setStatus(statusEl, 'Drag-and-drop library failed to load.', 'text-danger');
                            return;
                        }

                        const reorderUrl = taskList.dataset.reorderUrl;
                        const rawProjectId = taskList.dataset.projectId;
                        const projectId = rawProjectId === '' ? null : Number(rawProjectId);

                        let lastSavedItems = initialItems;

                        const updateBadges = () => {
                            const items = taskList.querySelectorAll('li[data-task-id]');
                            items.forEach((item, index) => {
                                const badge = item.querySelector('.priority-badge');
                                if (badge) {
                                    badge.textContent = `#${index + 1}`;
                                }
                            });
                        };

                        const restoreOrder = () => {
                            lastSavedItems.forEach((item) => taskList.appendChild(item));
                            updateBadges();
                        };

                        const sortable = Sortable.create(taskList, {
                            animation: 150,
                            forceFallback: true,
                            fallbackOnBody: true,
                            swapThreshold: 0.65,
                            ghostClass: 'sortable-ghost',
                            fallbackClass: 'sortable-fallback',
                            filter: 'a, button, input, select, form',
                            preventOnFilter: false,
                            onEnd: async (evt) => {
                                if (evt.oldIndex === evt.newIndex) {
                                    return;
                                }

                                const currentItems = Array.from(taskList.querySelectorAll('li[data-task-id]'));
                                const taskIds = currentItems.map((item) => Number(item.dataset.taskId));

                                updateBadges();
                                setStatus(statusEl, 'Saving...', 'text-muted');
                                sortable.option('disabled', true);

                                try {
                                    const response = await fetch(reorderUrl, {
                                        method: 'PATCH',
                                        credentials: 'same-origin',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest',
                                            'X-CSRF-TOKEN': csrfToken,
                                        },
                                        body: JSON.stringify({
                                            project_id: projectId,
                                            task_ids: taskIds,
                                        }),
                                    });

                                    if (!response.ok) {
                                        const payload = await response.json().catch(() => ({}));
                                        const errorMessage = payload.errors?.task_ids?.[0]
                                            || payload.message
                                            || 'Could not save task order.';
                                        throw new Error(errorMessage);
                                    }

                                    lastSavedItems = currentItems;
                                    setStatus(statusEl, 'Order saved', 'text-success');
                                    setTimeout(() => setStatus(statusEl, ''), 2000);
                                } catch (error) {
                                    restoreOrder();
                                    setStatus(statusEl, error.message || 'Could not save task order.', 'text-danger');
                                } finally {
                                    sortable.option('disabled', false);
                                }
                            },
                        });
                    });
                };

                if (typeof Sortable !== 'undefined') {
                    initAllSortables();
                } else {
                    const fallbackScript = document.createElement('script');
                    fallbackScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.6/Sortable.min.js';
                    fallbackScript.onload = initAllSortables;
                    fallbackScript.onerror = () => {
                        lists.forEach((taskList) => {
                            const statusEl = taskList.closest('.task-group-card')?.querySelector('.reorder-status');
                            setStatus(statusEl, 'Drag-and-drop library failed to load.', 'text-danger');
                        });
                    };
                    document.body.appendChild(fallbackScript);
                }
            });
        </script>
    @endpush
@endif
