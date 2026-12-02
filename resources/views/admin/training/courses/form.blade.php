<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ $course->exists ? __('Edit Course') : __('Create Course') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.index') }}">Training Management</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.courses') }}">Courses</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $course->exists ? $course->title : 'New Course' }}</li>
                </ol>
            </nav>
            <a href="{{ $course->exists ? route('admin.training.courses.show', $course) : route('admin.training.courses') }}" class="btn-action-edit">
                &larr; Back
            </a>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-1" style="font-size: 1.35rem; letter-spacing: -0.02em;">
                    {{ $course->exists ? 'Course Details' : 'New Training Course' }}
                </h2>
                <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                    Configure course metadata, learning objectives, prerequisites, and publication status.
                </p>
            </div>

            <form method="POST"
                  action="{{ $course->exists ? route('admin.training.courses.update', $course) : route('admin.training.courses.store') }}"
                  enctype="multipart/form-data"
                  class="p-4">
                @csrf
                @if ($course->exists)
                    @method('PUT')
                @endif

                <div class="row g-4">
                    <div class="col-md-6">
                        <label for="title" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Course Title *</label>
                        <input type="text" id="title" name="title" value="{{ old('title', $course->title) }}" required class="form-control rounded-3" placeholder="e.g. PHP">
                        <x-input-error class="mt-1" :messages="$errors->get('title')" />
                    </div>

                    <div class="col-md-6">
                        <label for="slug" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Slug (URL-friendly)</label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $course->slug) }}" class="form-control rounded-3" placeholder="Auto-generated from title if empty">
                        <x-input-error class="mt-1" :messages="$errors->get('slug')" />
                    </div>

                    <div class="col-md-4">
                        <label for="technology" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Technology / Category *</label>
                        <input type="text" id="technology" name="technology" value="{{ old('technology', $course->technology) }}" required class="form-control rounded-3" placeholder="e.g. PHP, JavaScript, Laravel">
                        <x-input-error class="mt-1" :messages="$errors->get('technology')" />
                    </div>

                    <div class="col-md-4">
                        <label for="difficulty" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Difficulty *</label>
                        <select id="difficulty" name="difficulty" class="form-select rounded-3" required>
                            @foreach (\App\Models\TrainingCourse::DIFFICULTIES as $level)
                                <option value="{{ $level }}" @selected(old('difficulty', $course->difficulty ?: 'Beginner') === $level)>{{ $level }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('difficulty')" />
                    </div>

                    <div class="col-md-2">
                        <label for="duration_minutes" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Duration (mins)</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" min="0" value="{{ old('duration_minutes', $course->duration_minutes ?? 0) }}" class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('duration_minutes')" />
                    </div>

                    <div class="col-md-2">
                        <label for="sort_order" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Display Order</label>
                        <input type="number" id="sort_order" name="sort_order" min="0" value="{{ old('sort_order', $course->sort_order ?? 0) }}" class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('sort_order')" />
                    </div>

                    <div class="col-12">
                        <label for="short_description" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Short Description</label>
                        <textarea id="short_description" name="short_description" rows="2" class="form-control rounded-3" placeholder="Brief summary shown in course listings">{{ old('short_description', $course->short_description) }}</textarea>
                        <x-input-error class="mt-1" :messages="$errors->get('short_description')" />
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Detailed Description</label>
                        <textarea id="description" name="description" rows="5" class="form-control rounded-3" placeholder="Full course overview and curriculum expectations">{{ old('description', $course->description) }}</textarea>
                        <x-input-error class="mt-1" :messages="$errors->get('description')" />
                    </div>

                    <div class="col-md-6">
                        <label for="learning_objectives_text" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Learning Objectives (one per line)</label>
                        <textarea id="learning_objectives_text" name="learning_objectives_text" rows="4" class="form-control rounded-3" placeholder="Understand PHP syntax and data types&#10;Build object-oriented PHP modules">{{ old('learning_objectives_text', is_array($course->learning_objectives) ? implode("\n", $course->learning_objectives) : '') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="prerequisites_text" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Prerequisites (one per line)</label>
                        <textarea id="prerequisites_text" name="prerequisites_text" rows="4" class="form-control rounded-3" placeholder="Basic HTML &amp; CSS familiarity&#10;Text editor or IDE installed">{{ old('prerequisites_text', is_array($course->prerequisites) ? implode("\n", $course->prerequisites) : '') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="thumbnail" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Course Thumbnail (JPEG, PNG, WebP)</label>
                        <input type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp" class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('thumbnail')" />
                        @if ($course->thumbnail_path)
                            <div class="mt-2 d-flex align-items-center gap-3">
                                <img src="{{ asset('storage/' . $course->thumbnail_path) }}" alt="{{ $course->title }}" class="rounded-2 border object-fit-cover" style="width: 72px; height: 48px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remove_thumbnail" value="1" id="remove_thumbnail">
                                    <label class="form-check-label small text-danger" for="remove_thumbnail">Remove current thumbnail</label>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold small text-uppercase" style="letter-spacing: 0.04em; color: #475569;">Publication Status *</label>
                        <select id="status" name="status" class="form-select rounded-3" required>
                            <option value="draft" @selected(old('status', $course->status ?: 'draft') === 'draft')>Draft</option>
                            <option value="published" @selected(old('status', $course->status) === 'published')>Published</option>
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('status')" />
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top" style="border-color: #F1F5F9 !important;">
                    <a href="{{ $course->exists ? route('admin.training.courses.show', $course) : route('admin.training.courses') }}" class="btn-action-edit">
                        Cancel
                    </a>
                    <button type="submit" class="btn-primary-pill border-0">
                        {{ $course->exists ? 'Save Changes' : 'Create Course' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
