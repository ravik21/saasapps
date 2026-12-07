<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('Assignments') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">{{ session('success') }}</div>
        @endif

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.index') }}">Training Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Assignments</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.assignments.create') }}" class="btn-primary-pill">+ Add Assignment</a>
        </div>

        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="editorial-title mb-1" style="font-size: 1.35rem;">Training Assignments</h2>
                    <p class="mb-0 text-muted" style="font-size: 13px;">Practical tasks, coding tasks, and projects attached to courses, modules, or lessons.</p>
                </div>
                <span class="badge-count-pill">{{ $assignments->total() }} assignments</span>
            </div>

            <div class="p-4 border-bottom" style="border-color: #F1F5F9 !important; background-color: #FAFBFC;">
                <form method="GET" action="{{ route('admin.training.assignments.index') }}" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-uppercase">Search</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Assignment title..." class="form-control rounded-3">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-uppercase">Course</label>
                        <select name="course" class="form-select rounded-3">
                            <option value="">All Courses</option>
                            @foreach ($courses as $c)
                                <option value="{{ $c->id }}" @selected((string) $courseId === (string) $c->id)>{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-uppercase">Type</label>
                        <select name="type" class="form-select rounded-3">
                            <option value="">All</option>
                            @foreach (\App\Models\TrainingAssignment::TYPES as $key => $label)
                                <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label fw-semibold small text-uppercase">Status</label>
                        <select name="status" class="form-select rounded-3">
                            <option value="">All</option>
                            <option value="published" @selected($status === 'published')>Published</option>
                            <option value="draft" @selected($status === 'draft')>Draft</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">Filter</button>
                        @if ($search !== '' || $courseId || $type !== '' || $status !== '')
                            <a href="{{ route('admin.training.assignments.index') }}" class="btn-action-edit">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Assignment</th>
                            <th>Scope</th>
                            <th>Type</th>
                            <th>Marks</th>
                            <th>Submissions</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assignments as $assignment)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.training.assignments.show', $assignment) }}" class="fw-semibold text-decoration-none text-dark">
                                        {{ $assignment->title }}
                                    </a>
                                </td>
                                <td style="font-size: 12.5px; color: #64748B;">{{ $assignment->scopeLabel() }}</td>
                                <td><span class="badge-count-pill text-nowrap" style="font-size: 11px;">{{ \App\Models\TrainingAssignment::TYPES[$assignment->assignment_type] ?? $assignment->assignment_type }}</span></td>
                                <td>{{ $assignment->passing_marks }} / {{ $assignment->max_marks }}</td>
                                <td>{{ $assignment->submissions_count }}</td>
                                <td>
                                    <span class="badge-count-pill" style="font-size: 11px;">{{ ucfirst($assignment->status) }}</span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1.5">
                                        <a href="{{ route('admin.training.assignments.show', $assignment) }}" class="btn-action-edit" style="font-size: 12px !important;">View</a>
                                        <a href="{{ route('admin.training.assignments.edit', $assignment) }}" class="btn-action-edit" style="font-size: 12px !important;">Edit</a>
                                        <form method="POST" action="{{ route('admin.training.assignments.toggle-publish', $assignment) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-action-edit" style="font-size: 12px !important;">
                                                {{ $assignment->isPublished() ? 'Unpublish' : 'Publish' }}
                                            </button>
                                        </form>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1"
                                                style="font-size: 11.5px;"
                                                @click="$dispatch('open-delete-modal', {
                                                    action: '{{ route('admin.training.assignments.destroy', $assignment) }}',
                                                    title: 'Delete Assignment?',
                                                    buttonText: 'Delete Assignment',
                                                    message: 'Are you sure you want to delete <strong>{{ e($assignment->title) }}</strong> and all its submissions?'
                                                })">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-5 text-center text-muted">No assignments created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($assignments->hasPages())
                <div class="p-3 border-top">{{ $assignments->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
