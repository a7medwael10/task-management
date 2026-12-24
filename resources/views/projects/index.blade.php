@extends('layouts.app')

@section('title', 'Projects - Task Manager')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 mb-0">Projects</h1>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form action="{{ route('projects.store') }}" method="POST" class="row g-2 align-items-start">
                        @csrf
                        <div class="col-md-9">
                            <input
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                class="form-control @error('name') is-invalid @enderror"
                                placeholder="New project name"
                                required
                                maxlength="255"
                            >
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-primary">Add Project</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-0">
                    @if ($projects->isEmpty())
                        <p class="text-muted text-center py-4 mb-0">No projects yet. Create one above to get started.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th class="text-center">Tasks</th>
                                        <th>Created</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($projects as $project)
                                        <tr>
                                            <td class="fw-medium">
                                                <a href="{{ route('tasks.index', ['project' => $project->id]) }}" class="text-decoration-none">
                                                    {{ $project->name }}
                                                </a>
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('tasks.index', ['project' => $project->id]) }}" class="badge text-bg-secondary text-decoration-none">
                                                    {{ $project->tasks_count }}
                                                </a>
                                            </td>
                                            <td class="text-muted small">{{ $project->created_at->format('M d, Y') }}</td>
                                            <td class="text-end">
                                                <a href="{{ route('projects.edit', $project) }}" class="btn btn-sm btn-outline-primary me-1">
                                                    Edit
                                                </a>
                                                <form
                                                    action="{{ route('projects.destroy', $project) }}"
                                                    method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm('Delete this project? Its tasks will become unassigned.');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
