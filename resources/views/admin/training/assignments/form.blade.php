<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            {{ $assignment->exists ? 'Edit Assignment' : 'Create Assignment' }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.assignments.index') }}">Assignments</a></li>
                    <li class="breadcrumb-item active">{{ $assignment->exists ? $assignment->title : 'New Assignment' }}</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.assignments.index') }}" class="btn-action-edit">&larr; Back</a>
        </div>

        <div class="admin-card">
            <form method="POST"
                  action="{{ $assignment->exists ? route('admin.training.assignments.update', $assignment) : route('admin.training.assignments.store') }}"
                  enctype="multipart/form-data"
                  class="p-4">
                @csrf
                @if ($assignment->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-uppercase">Title *</label>
                        <input type="text" name="title" value="{{ old('title', $assignment->title) }}" required class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('title')" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-uppercase">Slug</label>
                        <input type="text" name="slug" value="{{ old('slug', $assignment->slug) }}" class="form-control rounded-3" placeholder="Auto-generated if empty">
                        <x-input-error class="mt-1" :messages="$errors->get('slug')" />
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-uppercase">Course *</label>
                        <select name="training_course_id" class="form-select rounded-3" required>
                            <option value="">Select Course...</option>
                            @foreach ($courses as $c)
                                <option value="{{ $c->id }}" @selected((int) old('training_course_id', $assignment->training_course_id) === $c->id)>{{ $c->title }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('training_course_id')" />
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-uppercase">Module (Optional)</label>
                        <select name="training_module_id" class="form-select rounded-3">
                            <option value="">Course-level (No Module)</option>
                            @foreach ($courses as $c)
                                @foreach ($c->modules as $m)
                                    <option value="{{ $m->id }}" @selected((int) old('training_module_id', $assignment->training_module_id) === $m->id)>
                                        {{ $c->title }} &rsaquo; {{ $m->title }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('training_module_id')" />
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-uppercase">Lesson (Optional)</label>
                        <select name="training_lesson_id" class="form-select rounded-3">
                            <option value="">Module/Course-level (No Lesson)</option>
                            @foreach ($courses as $c)
                                @foreach ($c->modules as $m)
                                    @foreach ($m->lessons as $l)
                                        <option value="{{ $l->id }}" @selected((int) old('training_lesson_id', $assignment->training_lesson_id) === $l->id)>
                                            {{ $c->title }} &rsaquo; {{ $m->title }} &rsaquo; {{ $l->title }}
                                        </option>
                                    @endforeach
                                @endforeach
                            @endforeach
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('training_lesson_id')" />
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-uppercase">Assignment Type *</label>
                        <select name="assignment_type" class="form-select rounded-3" required>
                            @foreach (\App\Models\TrainingAssignment::TYPES as $key => $label)
                                <option value="{{ $key }}" @selected(old('assignment_type', $assignment->assignment_type) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-uppercase">Difficulty *</label>
                        <select name="difficulty" class="form-select rounded-3" required>
                            @foreach (\App\Models\TrainingCourse::DIFFICULTIES as $level)
                                <option value="{{ $level }}" @selected(old('difficulty', $assignment->difficulty) === $level)>{{ $level }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold small text-uppercase text-nowrap">Max Marks *</label>
                        <input type="number" name="max_marks" min="1" value="{{ old('max_marks', $assignment->max_marks) }}" required class="form-control rounded-3">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold small text-uppercase text-nowrap">Passing Marks *</label>
                        <input type="number" name="passing_marks" min="0" value="{{ old('passing_marks', $assignment->passing_marks) }}" required class="form-control rounded-3">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-uppercase">Status *</label>
                        <select name="status" class="form-select rounded-3" required>
                            <option value="draft" @selected(old('status', $assignment->status) === 'draft')>Draft</option>
                            <option value="published" @selected(old('status', $assignment->status) === 'published')>Published</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-uppercase">Due Date</label>
                        <input type="datetime-local" name="due_date" value="{{ old('due_date', $assignment->due_date?->format('Y-m-d\TH:i')) }}" class="form-control rounded-3">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-uppercase">Max Attempts *</label>
                        <input type="number" name="max_attempts" min="1" value="{{ old('max_attempts', $assignment->max_attempts) }}" class="form-control rounded-3">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-uppercase">Max Upload Size (KB)</label>
                        <input type="number" name="max_upload_size_kb" min="128" value="{{ old('max_upload_size_kb', $assignment->max_upload_size_kb) }}" class="form-control rounded-3">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-uppercase">Accepted Submission Types *</label>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach (\App\Models\TrainingAssignment::SUBMISSION_TYPES as $key => $label)
                                <label class="form-check-label d-flex align-items-center gap-1.5">
                                    <input type="checkbox" name="accepted_submission_types[]" value="{{ $key }}" class="form-check-input"
                                           @checked(in_array($key, (array) old('accepted_submission_types', $assignment->accepted_submission_types ?? ['text'])))>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error class="mt-1" :messages="$errors->get('accepted_submission_types')" />
                    </div>

                    <div class="col-md-6">
                        <label class="form-check-label d-flex align-items-center gap-2">
                            <input type="checkbox" name="allow_resubmission" value="1" class="form-check-input" @checked(old('allow_resubmission', $assignment->allow_resubmission))>
                            <span>Allow Resubmission</span>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="form-check-label d-flex align-items-center gap-2">
                            <input type="checkbox" name="allow_late_submission" value="1" class="form-check-input" @checked(old('allow_late_submission', $assignment->allow_late_submission))>
                            <span>Allow Late Submission</span>
                        </label>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-uppercase">Short Description</label>
                        <textarea name="short_description" rows="2" class="form-control rounded-3">{{ old('short_description', $assignment->short_description) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small text-uppercase">Detailed Instructions</label>
                        <textarea name="instructions" rows="5" class="form-control rounded-3">{{ old('instructions', $assignment->instructions) }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-uppercase">Supporting Attachment (Optional)</label>
                        <input type="file" name="attachment" class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('attachment')" />
                        @if ($assignment->attachment_path)
                            <div class="mt-2 d-flex align-items-center gap-3 small">
                                <a href="{{ asset('storage/' . $assignment->attachment_path) }}" target="_blank" rel="noopener noreferrer" class="text-dark fw-medium text-decoration-underline">
                                    Current Attachment
                                </a>
                                <label class="form-check-label d-flex align-items-center gap-1.5 text-danger">
                                    <input type="checkbox" name="remove_attachment" value="1" class="form-check-input">
                                    <span>Remove attachment</span>
                                </label>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                    <a href="{{ route('admin.training.assignments.index') }}" class="btn-action-edit">Cancel</a>
                    <button type="submit" class="btn-primary-pill border-0">{{ $assignment->exists ? 'Save Assignment' : 'Create Assignment' }}</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
