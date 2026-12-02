<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            {{ $assignment->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">{{ session('success') }}</div>
        @endif

        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.assignments.index') }}">Assignments</a></li>
                    <li class="breadcrumb-item active">{{ $assignment->title }}</li>
                </ol>
            </nav>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.training.assignments.edit', $assignment) }}" class="btn-action-edit">Edit</a>
                <form method="POST" action="{{ route('admin.training.assignments.toggle-publish', $assignment) }}" class="m-0">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-primary-pill border-0">{{ $assignment->isPublished() ? 'Unpublish' : 'Publish' }}</button>
                </form>
            </div>
        </div>

        <div class="admin-card p-4 mb-4">
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="badge-count-pill">{{ $assignment->scopeLabel() }}</span>
                <span class="badge-count-pill">{{ ucfirst($assignment->status) }}</span>
                <span class="badge-count-pill">Max Marks: {{ $assignment->max_marks }} (Pass: {{ $assignment->passing_marks }})</span>
            </div>
            <h2 class="editorial-title mb-2" style="font-size: 1.4rem;">{{ $assignment->title }}</h2>
            <p style="font-size: 14px; color: #334155; white-space: pre-line;">{{ $assignment->instructions ?: $assignment->short_description }}</p>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <h3 class="editorial-title mb-0" style="font-size: 1.25rem;">Submissions ({{ $assignment->submissions->count() }})</h3>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Trainee</th>
                            <th>Attempt</th>
                            <th>Status</th>
                            <th>Marks</th>
                            <th>Submitted</th>
                            <th class="text-end">Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assignment->submissions as $sub)
                            <tr>
                                <td>{{ $sub->user?->name }}</td>
                                <td>#{{ $sub->attempt_number }}</td>
                                <td><span class="badge-count-pill" style="font-size: 11px;">{{ $sub->statusLabel() }}</span></td>
                                <td>{{ $sub->marks_awarded !== null ? $sub->marks_awarded . ' / ' . $assignment->max_marks : '—' }}</td>
                                <td>{{ $sub->submitted_at?->format('M d, Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.training.submissions.show', $sub) }}" class="btn-action-edit" style="font-size: 12px !important;">Review</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-4 text-center text-muted">No submissions yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
