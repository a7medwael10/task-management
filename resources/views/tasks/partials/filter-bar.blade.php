<form action="{{ route('tasks.index') }}" method="GET" class="row g-2 align-items-center mb-3">
    <div class="col-auto">
        <label for="project-filter" class="col-form-label fw-medium">Filter by Project:</label>
    </div>
    <div class="col-sm-5 col-md-4">
        <select
            id="project-filter"
            name="project"
            class="form-select"
            onchange="this.form.submit()"
        >
            <option value="" @selected($selectedFilter === 'all')>All Tasks</option>
            <option value="unassigned" @selected($selectedFilter === 'unassigned')>
                Unassigned ({{ $unassignedCount }})
            </option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" @selected($selectedFilter === (string) $project->id)>
                    {{ $project->name }} ({{ $project->tasks_count }})
                </option>
            @endforeach
        </select>
    </div>
    @if ($selectedFilter !== 'all')
        <div class="col-auto">
            <a href="{{ route('tasks.index') }}" class="btn btn-outline-secondary btn-sm">Clear Filter</a>
        </div>
    @endif
</form>
