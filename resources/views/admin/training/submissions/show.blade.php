<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            Review Submission
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">{{ session('success') }}</div>
        @endif

        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.submissions.index') }}">Submissions &amp; Reviews</a></li>
                    <li class="breadcrumb-item active">{{ $submission->assignment?->title }}</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.submissions.index') }}" class="btn-action-edit">&larr; Back</a>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="admin-card p-4 mb-4">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge-count-pill">Attempt #{{ $submission->attempt_number }}</span>
                        <span class="badge-count-pill">{{ $submission->statusLabel() }}</span>
                        @if ($submission->is_late)
                            <span class="badge bg-warning text-dark rounded-pill">Late Submission</span>
                        @endif
                    </div>
                    <h2 class="editorial-title mb-1" style="font-size: 1.35rem;">{{ $submission->assignment?->title }}</h2>
                    <p class="text-muted mb-3" style="font-size: 13px;">
                        Trainee: <strong class="text-dark">{{ $submission->user?->name }}</strong> ({{ $submission->user?->email }}) &middot; Submitted {{ $submission->submitted_at?->format('M d, Y H:i') }}
                    </p>

                    @if ($submission->text_response)
                        <h3 class="text-uppercase fw-semibold mb-1" style="font-size: 11px; color: #475569;">Text Response</h3>
                        <div class="p-3 rounded-3 border mb-3" style="background-color: #FAFBFC; white-space: pre-line; font-size: 13.5px;">{{ $submission->text_response }}</div>
                    @endif

                    @if ($submission->code_submission)
                        <h3 class="text-uppercase fw-semibold mb-1" style="font-size: 11px; color: #475569;">Code Submission ({{ $submission->code_language ?: 'code' }})</h3>
                        <pre class="p-3 rounded-3 text-white font-monospace mb-3" style="background-color: #1E293B; font-size: 13px; overflow-x: auto;"><code>{{ $submission->code_submission }}</code></pre>
                    @endif

                    @if ($submission->file_path)
                        <h3 class="text-uppercase fw-semibold mb-1" style="font-size: 11px; color: #475569;">Uploaded File (Private Storage)</h3>
                        <a href="{{ route('admin.training.submissions.download', $submission) }}" class="btn-action-edit">
                            Download {{ $submission->original_filename }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="col-lg-5">
                <div class="admin-card p-4">
                    <h3 class="editorial-title mb-3" style="font-size: 1.25rem;">Evaluation Form</h3>
                    <form method="POST" action="{{ route('admin.training.submissions.evaluate', $submission) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Decision *</label>
                            <select name="action" class="form-select rounded-3" required>
                                <option value="grade" @selected($submission->status === 'graded')>Approve &amp; Grade</option>
                                <option value="request_revision" @selected($submission->status === 'revision_requested')>Request Revision</option>
                                <option value="reject" @selected($submission->status === 'rejected')>Reject</option>
                                <option value="under_review" @selected($submission->status === 'under_review')>Mark Under Review</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Marks Awarded (Max: {{ $submission->assignment?->max_marks }})</label>
                            <input type="number" step="0.5" min="0" max="{{ $submission->assignment?->max_marks }}" name="marks_awarded" value="{{ old('marks_awarded', $submission->marks_awarded) }}" class="form-control rounded-3">
                            <x-input-error class="mt-1" :messages="$errors->get('marks_awarded')" />
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-uppercase">Feedback</label>
                            <textarea name="feedback" rows="4" class="form-control rounded-3">{{ old('feedback', $submission->feedback) }}</textarea>
                        </div>

                        <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">Save Evaluation</button>
                    </form>
                </div>

                @if ($attemptHistory->count() > 1)
                    <div class="admin-card p-4 mt-4">
                        <h3 class="editorial-title mb-3" style="font-size: 1.15rem;">Attempt History</h3>
                        @foreach ($attemptHistory as $hist)
                            <div class="d-flex justify-content-between align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                <div>
                                    <a href="{{ route('admin.training.submissions.show', $hist) }}" class="fw-semibold text-decoration-none {{ $hist->id === $submission->id ? 'text-dark' : 'text-muted' }}">
                                        Attempt #{{ $hist->attempt_number }}
                                    </a>
                                    <span class="badge-count-pill ms-1" style="font-size: 10.5px;">{{ $hist->statusLabel() }}</span>
                                </div>
                                <span class="small text-muted">{{ $hist->marks_awarded !== null ? $hist->marks_awarded . '/' . $submission->assignment?->max_marks : '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
