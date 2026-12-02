<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.65rem; font-weight: 400; color: #111827;">
            {{ $assignment->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">{{ session('success') }}</div>
        @endif

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb admin-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses') }}">My Courses</a></li>
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses.show', $course) }}">{{ $course->title }}</a></li>
                <li class="breadcrumb-item active">{{ $assignment->title }}</li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="admin-card p-4 mb-4">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge-count-pill">Max Marks: {{ $assignment->max_marks }} (Pass: {{ $assignment->passing_marks }})</span>
                        <span class="badge-count-pill">Attempts: {{ $attemptsUsed }} / {{ $assignment->max_attempts }}</span>
                        @if ($assignment->due_date)
                            <span class="badge-count-pill">Due: {{ $assignment->due_date->format('M d, Y H:i') }}</span>
                        @endif
                    </div>
                    <h2 class="editorial-title mb-2" style="font-size: 1.5rem;">{{ $assignment->title }}</h2>
                    <p style="font-size: 14px; color: #334155; white-space: pre-line;">{{ $assignment->instructions ?: $assignment->short_description }}</p>

                    @if ($assignment->attachment_path)
                        <a href="{{ asset('storage/' . $assignment->attachment_path) }}" target="_blank" rel="noopener noreferrer" class="btn-action-edit mt-2">
                            Download Reference Attachment
                        </a>
                    @endif
                </div>

                @if ($canSubmit)
                    <div class="admin-card p-4" x-data="{ subType: '{{ old('submission_type', ($assignment->accepted_submission_types[0] ?? 'text')) }}' }">
                        <h3 class="editorial-title mb-3" style="font-size: 1.25rem;">Submit Your Work</h3>
                        <x-input-error class="mb-3" :messages="$errors->get('submission')" />

                        <form method="POST" action="{{ route('training.my-courses.assignments.submit', [$course, $assignment]) }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-uppercase">Submission Type</label>
                                <select name="submission_type" x-model="subType" class="form-select rounded-3">
                                    @foreach ($assignment->accepted_submission_types ?? ['text'] as $type)
                                        <option value="{{ $type }}">{{ \App\Models\TrainingAssignment::SUBMISSION_TYPES[$type] ?? ucfirst($type) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="subType === 'text' || subType === 'text_file'" class="mb-3">
                                <label class="form-label fw-semibold small text-uppercase">Text Response</label>
                                <textarea name="text_response" rows="5" class="form-control rounded-3">{{ old('text_response') }}</textarea>
                                <x-input-error class="mt-1" :messages="$errors->get('text_response')" />
                            </div>

                            <div x-show="subType === 'code'" class="mb-3">
                                <label class="form-label fw-semibold small text-uppercase">Code Language</label>
                                <select name="code_language" class="form-select rounded-3 mb-2" style="max-width: 220px;">
                                    <option value="php">PHP</option>
                                    <option value="javascript">JavaScript</option>
                                    <option value="html">HTML</option>
                                    <option value="css">CSS</option>
                                    <option value="sql">SQL</option>
                                </select>
                                <textarea name="code_submission" rows="8" class="form-control rounded-3 font-monospace">{{ old('code_submission') }}</textarea>
                                <x-input-error class="mt-1" :messages="$errors->get('code_submission')" />
                            </div>

                            <div x-show="subType === 'file' || subType === 'text_file'" class="mb-3">
                                <label class="form-label fw-semibold small text-uppercase">Upload File (Max {{ $assignment->max_upload_size_kb }} KB)</label>
                                <input type="file" name="submission_file" class="form-control rounded-3">
                                <x-input-error class="mt-1" :messages="$errors->get('submission_file')" />
                            </div>

                            <button type="submit" class="btn-primary-pill border-0">Submit Assignment</button>
                        </form>
                    </div>
                @else
                    <div class="admin-card p-4 text-muted" style="font-size: 13.5px;">
                        New submissions are currently unavailable (attempt limit reached, past due date, or enrollment inactive).
                    </div>
                @endif
            </div>

            <div class="col-lg-5">
                <div class="admin-card p-4">
                    <h3 class="editorial-title mb-3" style="font-size: 1.25rem;">Submission History</h3>
                    @forelse ($submissions as $sub)
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold">Attempt #{{ $sub->attempt_number }}</span>
                                <span class="badge-count-pill" style="font-size: 11px;">{{ $sub->statusLabel() }}</span>
                            </div>
                            <div class="small text-muted mb-2">Submitted {{ $sub->submitted_at?->format('M d, Y H:i') }}</div>
                            @if ($sub->marks_awarded !== null)
                                <div class="fw-semibold mb-1" style="color: #0F172A;">Marks: {{ $sub->marks_awarded }} / {{ $assignment->max_marks }}</div>
                            @endif
                            @if ($sub->feedback)
                                <div class="p-2.5 rounded-2 small" style="background-color: #F8FAFC; color: #334155;">
                                    <strong>Feedback:</strong> {{ $sub->feedback }}
                                </div>
                            @endif
                            @if ($sub->file_path)
                                <a href="{{ route('training.my-courses.assignments.download', [$course, $assignment, $sub]) }}" class="small text-dark text-decoration-underline d-inline-block mt-2">
                                    Download {{ $sub->original_filename }}
                                </a>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0" style="font-size: 13px;">No submissions yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-trainee-layout>
