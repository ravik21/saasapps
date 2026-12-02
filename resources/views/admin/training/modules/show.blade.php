<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ $module->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.courses') }}">Courses</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.courses.show', $course) }}">{{ $course->title }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $module->title }}</li>
                </ol>
            </nav>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.training.courses.modules.lessons.create', [$course, $module]) }}" class="btn-primary-pill">+ Add Lesson</a>
                <a href="{{ route('admin.training.courses.modules.edit', [$course, $module]) }}" class="btn-action-edit">Edit Module</a>
            </div>
        </div>

        <div class="admin-card p-4 mb-4">
            <h2 class="editorial-title mb-2" style="font-size: 1.35rem;">{{ $module->title }}</h2>
            <p class="text-muted mb-2" style="font-size: 13.5px;">{{ $module->short_description ?: $module->description ?: 'No description provided.' }}</p>
            <span class="badge-count-pill">{{ ucfirst($module->status) }} &middot; {{ $module->lessons->count() }} {{ Str::plural('Lesson', $module->lessons->count()) }}</span>
        </div>

        <div class="admin-card p-4">
            <h3 class="editorial-title mb-3" style="font-size: 1.2rem;">Module Lessons</h3>
            @forelse ($module->lessons as $index => $lesson)
                <div class="d-flex justify-content-between align-items-center py-2.5 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                    <div>
                        <span class="fw-semibold me-2" style="color: #64748B;">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="fw-medium" style="color: #0F172A;">{{ $lesson->title }}</span>
                        <span class="badge-count-pill ms-2" style="font-size: 11px;">{{ $lesson->typeLabel() }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.training.courses.modules.lessons.preview', [$course, $module, $lesson]) }}" class="btn-action-edit" style="font-size: 12px !important;">Preview</a>
                        <a href="{{ route('admin.training.courses.modules.lessons.edit', [$course, $module, $lesson]) }}" class="btn-action-edit" style="font-size: 12px !important;">Edit</a>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0" style="font-size: 13px;">No lessons in this module yet.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
