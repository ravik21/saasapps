<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            {{ __('Submissions & Reviews') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.index') }}">Training Management</a></li>
                    <li class="breadcrumb-item active">Submissions &amp; Reviews</li>
                </ol>
            </nav>
        </div>

        <div class="admin-card">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="editorial-title mb-1" style="font-size: 1.35rem;">Assignment Submissions</h2>
                    <p class="mb-0 text-muted" style="font-size: 13px;">Review trainee assignment responses, download private attachments, award marks, and provide feedback.</p>
                </div>
                <span class="badge-count-pill">{{ $submissions->total() }} submissions</span>
            </div>

            <div class="p-4 border-bottom" style="background-color: #FAFBFC;">
                <form method="GET" action="{{ route('admin.training.submissions.index') }}" class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-uppercase">Course</label>
                        <select name="course" class="form-select rounded-3">
                            <option value="">All</option>
                            @foreach ($courses as $c)
                                <option value="{{ $c->id }}" @selected((string) $courseId === (string) $c->id)>{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-uppercase">Assignment</label>
                        <select name="assignment" class="form-select rounded-3">
                            <option value="">All</option>
                            @foreach ($assignments as $a)
                                <option value="{{ $a->id }}" @selected((string) $assignmentId === (string) $a->id)>{{ $a->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-uppercase">Trainee</label>
                        <select name="trainee" class="form-select rounded-3">
                            <option value="">All</option>
                            @foreach ($trainees as $t)
                                <option value="{{ $t->id }}" @selected((string) $traineeId === (string) $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-uppercase">Status</label>
                        <select name="status" class="form-select rounded-3">
                            <option value="">All</option>
                            @foreach (\App\Models\TrainingAssignmentSubmission::STATUSES as $k => $l)
                                <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2 align-items-center">
                        <label class="form-check-label small d-flex align-items-center gap-1 me-2 text-nowrap">
                            <input type="checkbox" name="late" value="1" class="form-check-input mt-0" @checked($lateOnly)>
                            <span>Late only</span>
                        </label>
                        <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">Filter</button>
                        @if ($courseId || $assignmentId || $traineeId || $status !== '' || $lateOnly)
                            <a href="{{ route('admin.training.submissions.index') }}" class="btn-action-edit">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Assignment</th>
                            <th>Trainee</th>
                            <th>Course</th>
                            <th>Submitted</th>
                            <th>Attempt</th>
                            <th>Status</th>
                            <th>Marks</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($submissions as $sub)
                            <tr>
                                <td class="fw-semibold">{{ $sub->assignment?->title }}</td>
                                <td>{{ $sub->user?->name }}</td>
                                <td>{{ $sub->assignment?->course?->title }}</td>
                                <td style="font-size: 12.5px;">
                                    {{ $sub->submitted_at?->format('M d, Y H:i') }}
                                    @if ($sub->is_late)
                                        <span class="badge bg-warning text-dark ms-1">Late</span>
                                    @endif
                                </td>
                                <td>#{{ $sub->attempt_number }}</td>
                                <td><span class="badge-count-pill" style="font-size: 11px;">{{ $sub->statusLabel() }}</span></td>
                                <td>{{ $sub->marks_awarded !== null ? $sub->marks_awarded . ' / ' . $sub->assignment?->max_marks : '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.training.submissions.show', $sub) }}" class="btn-primary-pill" style="padding: 5px 12px !important; font-size: 12px !important;">Review</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-5 text-center text-muted">No assignment submissions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($submissions->hasPages())
                <div class="p-3 border-top">{{ $submissions->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
