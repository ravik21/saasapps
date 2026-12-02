<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ $module->exists ? __('Edit Module') : __('Create Module') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.courses') }}">Courses</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.courses.show', $course) }}">{{ $course->title }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $module->exists ? $module->title : 'New Module' }}</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum']) }}" class="btn-action-edit">
                &larr; Back to Course
            </a>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-1" style="font-size: 1.35rem; letter-spacing: -0.02em;">
                    {{ $module->exists ? 'Edit Module' : 'New Module for ' . $course->title }}
                </h2>
                <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                    Organize lessons under this module inside {{ $course->title }}.
                </p>
            </div>

            <form method="POST"
                  action="{{ $module->exists ? route('admin.training.courses.modules.update', [$course, $module]) : route('admin.training.courses.modules.store', $course) }}"
                  class="p-4">
                @csrf
                @if ($module->exists)
                    @method('PUT')
                @endif

                <div class="row g-4">
                    <div class="col-md-6">
                        <label for="title" class="form-label fw-semibold small text-uppercase" style="color: #475569;">Module Title *</label>
                        <input type="text" id="title" name="title" value="{{ old('title', $module->title) }}" required class="form-control rounded-3" placeholder="e.g. Introduction to PHP">
                        <x-input-error class="mt-1" :messages="$errors->get('title')" />
                    </div>

                    <div class="col-md-6">
                        <label for="slug" class="form-label fw-semibold small text-uppercase" style="color: #475569;">Slug</label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $module->slug) }}" class="form-control rounded-3" placeholder="Auto-generated from title if empty">
                        <x-input-error class="mt-1" :messages="$errors->get('slug')" />
                    </div>

                    <div class="col-12">
                        <label for="short_description" class="form-label fw-semibold small text-uppercase" style="color: #475569;">Short Description</label>
                        <textarea id="short_description" name="short_description" rows="2" class="form-control rounded-3">{{ old('short_description', $module->short_description) }}</textarea>
                        <x-input-error class="mt-1" :messages="$errors->get('short_description')" />
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold small text-uppercase" style="color: #475569;">Detailed Description</label>
                        <textarea id="description" name="description" rows="4" class="form-control rounded-3">{{ old('description', $module->description) }}</textarea>
                        <x-input-error class="mt-1" :messages="$errors->get('description')" />
                    </div>

                    <div class="col-md-6">
                        <label for="learning_objectives_text" class="form-label fw-semibold small text-uppercase" style="color: #475569;">Learning Objectives (one per line)</label>
                        <textarea id="learning_objectives_text" name="learning_objectives_text" rows="4" class="form-control rounded-3">{{ old('learning_objectives_text', is_array($module->learning_objectives) ? implode("\n", $module->learning_objectives) : '') }}</textarea>
                    </div>

                    <div class="col-md-3">
                        <label for="sort_order" class="form-label fw-semibold small text-uppercase" style="color: #475569;">Display Order</label>
                        <input type="number" id="sort_order" name="sort_order" min="0" value="{{ old('sort_order', $module->sort_order ?? 0) }}" class="form-control rounded-3">
                    </div>

                    <div class="col-md-3">
                        <label for="status" class="form-label fw-semibold small text-uppercase" style="color: #475569;">Status *</label>
                        <select id="status" name="status" class="form-select rounded-3" required>
                            <option value="draft" @selected(old('status', $module->status ?: 'draft') === 'draft')>Draft</option>
                            <option value="published" @selected(old('status', $module->status) === 'published')>Published</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top" style="border-color: #F1F5F9 !important;">
                    <a href="{{ route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum']) }}" class="btn-action-edit">Cancel</a>
                    <button type="submit" class="btn-primary-pill border-0">
                        {{ $module->exists ? 'Save Module' : 'Create Module' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
