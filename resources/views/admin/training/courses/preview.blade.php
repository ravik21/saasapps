<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            Course Preview: {{ $course->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="mb-4 p-3 rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; font-size: 13px; color: #334155;">
            <span>
                <strong>Admin Preview Mode</strong> &mdash; Viewing {{ ucfirst($course->status) }} course, including draft modules and lessons.
            </span>
            <a href="{{ route('admin.training.courses.show', $course) }}" class="btn-action-edit">
                &larr; Back to Manage Course
            </a>
        </div>

        <div class="admin-card p-4 p-lg-5 mb-4">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge-count-pill">{{ $course->technology }}</span>
                <span class="badge-count-pill">{{ $course->difficulty }}</span>
                <span class="badge-count-pill">{{ $course->formattedDuration() }}</span>
            </div>
            <h2 class="editorial-title mb-2" style="font-size: 2rem; color: #0F172A;">{{ $course->title }}</h2>
            @if ($course->short_description)
                <p class="mb-3" style="font-size: 15px; color: #475569;">{{ $course->short_description }}</p>
            @endif
            @if ($course->description)
                <p class="mb-0" style="font-size: 14px; color: #334155; line-height: 1.65; white-space: pre-line;">{{ $course->description }}</p>
            @endif
        </div>

        <div class="admin-card p-4">
            <h3 class="editorial-title mb-3" style="font-size: 1.3rem;">Curriculum Outline</h3>
            @forelse ($course->modules as $moduleIndex => $module)
                <div class="mb-4 pb-3 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <h4 class="editorial-title mb-0" style="font-size: 1.1rem; color: #0F172A;">
                            Module {{ $moduleIndex + 1 }}: {{ $module->title }}
                        </h4>
                        <span class="badge-count-pill" style="font-size: 11px;">{{ ucfirst($module->status) }}</span>
                    </div>
                    @if ($module->short_description)
                        <p class="text-muted mb-2" style="font-size: 13px;">{{ $module->short_description }}</p>
                    @endif
                    <ul class="list-unstyled ps-3 mb-0">
                        @forelse ($module->lessons as $lessonIndex => $lesson)
                            <li class="py-1.5 d-flex justify-content-between align-items-center">
                                <a href="{{ route('admin.training.courses.modules.lessons.preview', [$course, $module, $lesson]) }}" class="text-decoration-none" style="font-size: 13.5px; color: #0F172A;">
                                    {{ str_pad((string) ($lessonIndex + 1), 2, '0', STR_PAD_LEFT) }}. {{ $lesson->title }}
                                </a>
                                <span class="badge-count-pill" style="font-size: 10.5px;">{{ $lesson->typeLabel() }} &middot; {{ ucfirst($lesson->status) }}</span>
                            </li>
                        @empty
                            <li class="text-muted" style="font-size: 12.5px;">No lessons in this module yet.</li>
                        @endforelse
                    </ul>
                </div>
            @empty
                <p class="text-muted mb-0" style="font-size: 13.5px;">No modules have been added to this course yet.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
