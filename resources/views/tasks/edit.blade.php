@extends('layouts.app')

@section('title', 'Edit Task - Task Manager')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h1 class="h5 mb-0">Edit Task</h1>
                </div>
                <div class="card-body">
                    <form action="{{ route('tasks.update', $task) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @if ($filter)
                            <input type="hidden" name="filter" value="{{ $filter }}">
                        @endif

                        <div class="mb-3">
                            <label for="name" class="form-label">Task Name</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name', $task->name) }}"
                                class="form-control @error('name') is-invalid @enderror"
                                required
                                maxlength="255"
                                autofocus
                            >
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="project_id" class="form-label">Project</label>
                            <select id="project_id" name="project_id" class="form-select @error('project_id') is-invalid @enderror">
                                <option value="">Unassigned</option>
                                @foreach ($projects as $project)
                                    <option
                                        value="{{ $project->id }}"
                                        @selected(old('project_id', $task->project_id) == $project->id)
                                    >
                                        {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('tasks.index', $filter ? ['project' => $filter] : []) }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
