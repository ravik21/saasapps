<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            {{ $quiz->exists ? 'Edit Quiz' : 'Create Quiz' }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.quizzes.index') }}">Quizzes</a></li>
                    <li class="breadcrumb-item active">{{ $quiz->exists ? $quiz->title : 'New Quiz' }}</li>
                </ol>
            </nav>
            <a href="{{ $quiz->exists ? route('admin.training.quizzes.show', $quiz) : route('admin.training.quizzes.index') }}" class="btn-action-edit">&larr; Back</a>
        </div>

        <div class="admin-card">
            <form method="POST"
                  action="{{ $quiz->exists ? route('admin.training.quizzes.update', $quiz) : route('admin.training.quizzes.store') }}"
                  class="p-4">
                @csrf
                @if ($quiz->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-uppercase">Title *</label>
                        <input type="text" name="title" value="{{ old('title', $quiz->title) }}" required class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('title')" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-uppercase">Slug</label>
                        <input type="text" name="slug" value="{{ old('slug', $quiz->slug) }}" class="form-control rounded-3" placeholder="Auto-generated if empty">
                        <x-input-error class="mt-1" :messages="$errors->get('slug')" />
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-uppercase">Course *</label>
                        <select name="training_course_id" class="form-select rounded-3" required>
                            <option value="">Select Course...</option>
                            @foreach ($courses as $c)
                                <option value="{{ $c->id }}" @selected((int) old('training_course_id', $quiz->training_course_id) === $c->id)>{{ $c->title }}</option>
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
                                    <option value="{{ $m->id }}" @selected((int) old('training_module_id', $quiz->training_module_id) === $m->id)>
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
                                        <option value="{{ $l->id }}" @selected((int) old('training_lesson_id', $quiz->training_lesson_id) === $l->id)>
                                            {{ $c->title }} &rsaquo; {{ $m->title }} &rsaquo; {{ $l->title }}
                                        </option>
                                    @endforeach
                                @endforeach
                            @endforeach
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('training_lesson_id')" />
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-uppercase">Time Limit (Minutes) *</label>
                        <input type="number" name="time_limit_minutes" min="0" max="600" value="{{ old('time_limit_minutes', $quiz->time_limit_minutes) }}" required class="form-control rounded-3">
                        <div class="form-text small">Set 0 for untimed quiz.</div>
                        <x-input-error class="mt-1" :messages="$errors->get('time_limit_minutes')" />
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-uppercase">Passing Marks *</label>
                        <input type="number" name="passing_marks" min="0" value="{{ old('passing_marks', $quiz->passing_marks) }}" required class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('passing_marks')" />
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-uppercase">Max Attempts *</label>
                        <input type="number" name="max_attempts" min="0" max="100" value="{{ old('max_attempts', $quiz->max_attempts) }}" required class="form-control rounded-3">
                        <div class="form-text small">Set 0 for unlimited attempts.</div>
                        <x-input-error class="mt-1" :messages="$errors->get('max_attempts')" />
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-uppercase">Sort Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $quiz->sort_order ?? 0) }}" class="form-control rounded-3">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold small text-uppercase">Status *</label>
                        <select name="status" class="form-select rounded-3" required>
                            <option value="draft" @selected(old('status', $quiz->status) === 'draft')>Draft</option>
                            <option value="published" @selected(old('status', $quiz->status) === 'published')>Published</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-uppercase">Description / Instructions</label>
                        <textarea name="description" rows="3" class="form-control rounded-3" placeholder="Brief overview and instructions shown before the trainee starts...">{{ old('description', $quiz->description) }}</textarea>
                        <x-input-error class="mt-1" :messages="$errors->get('description')" />
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded-3 border" style="background-color: #F8FAFC; border-color: #E2E8F0 !important;">
                            <div class="fw-semibold small text-uppercase mb-2" style="color: #475569;">Quiz Behavior Options</div>
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="randomize_questions" value="1" id="randomize_questions" @checked(old('randomize_questions', $quiz->randomize_questions))>
                                        <label class="form-check-label small" for="randomize_questions">Randomize Question Order</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="randomize_options" value="1" id="randomize_options" @checked(old('randomize_options', $quiz->randomize_options))>
                                        <label class="form-check-label small" for="randomize_options">Randomize Option Order</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="show_results_after_submission" value="1" id="show_results_after_submission" @checked(old('show_results_after_submission', $quiz->exists ? $quiz->show_results_after_submission : true))>
                                        <label class="form-check-label small" for="show_results_after_submission">Show Results After Submission</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="show_correct_answers" value="1" id="show_correct_answers" @checked(old('show_correct_answers', $quiz->show_correct_answers))>
                                        <label class="form-check-label small" for="show_correct_answers">Show Correct Answers</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="{{ $quiz->exists ? route('admin.training.quizzes.show', $quiz) : route('admin.training.quizzes.index') }}" class="btn-action-edit">Cancel</a>
                    <button type="submit" class="btn-primary-pill border-0">
                        {{ $quiz->exists ? 'Save Quiz Settings' : 'Create Quiz & Add Questions' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
