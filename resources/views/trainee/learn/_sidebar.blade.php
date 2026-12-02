<div class="admin-card p-3">
    <div class="d-flex justify-content-between align-items-center mb-3 px-1">
        <span class="fw-semibold text-uppercase" style="font-size: 11px; letter-spacing: 0.06em; color: #475569;">
            Course Curriculum
        </span>
        <span class="badge-count-pill" style="font-size: 11px;">
            {{ $courseProgress['percentage'] }}%
        </span>
    </div>

    @forelse ($modules as $moduleIndex => $module)
        @php
            $modStats = $module->progress_stats;
            $hasActiveLesson = isset($activeLessonId) && $module->publishedLessons->contains('id', $activeLessonId);
        @endphp
        <div class="mb-2 border rounded-3 overflow-hidden" style="border-color: #E2E8F0 !important;" x-data="{ open: {{ ($hasActiveLesson || $moduleIndex === 0) ? 'true' : 'false' }} }">
            <button type="button"
                    @click="open = !open"
                    class="w-100 text-start p-2.5 border-0 d-flex justify-content-between align-items-start gap-2"
                    style="background-color: #F8FAFC;">
                <span class="min-w-0">
                    <span class="fw-semibold d-block" style="font-size: 13px; color: #0F172A;">
                        {{ $module->title }}
                    </span>
                    <span style="font-size: 11px; color: #64748B;">
                        {{ $modStats['completed_lessons'] }}/{{ $modStats['total_lessons'] }} completed
                        @if ($modStats['is_completed'])
                            &middot; <span class="text-success fw-medium">Done</span>
                        @endif
                    </span>
                </span>
                <span class="text-muted flex-shrink-0" style="font-size: 12px;" x-text="open ? '▾' : '▸'"></span>
            </button>

            <div x-show="open" class="bg-white border-top" style="border-color: #F1F5F9 !important;">
                @foreach ($module->publishedLessons as $lesson)
                    @php
                        $done = $completedLessonIds->contains($lesson->id);
                        $isCurrent = isset($activeLessonId) && (int) $activeLessonId === (int) $lesson->id;
                    @endphp
                    <a href="{{ route('training.my-courses.lesson', [$course, $lesson]) }}"
                       class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 text-decoration-none {{ !$loop->last ? 'border-bottom' : '' }}"
                       style="border-color: #F8FAFC !important; background-color: {{ $isCurrent ? '#0F172A' : 'transparent' }}; color: {{ $isCurrent ? '#FFFFFF' : '#334155' }}; font-size: 12.5px;">
                        <span class="d-flex align-items-center gap-2 min-w-0">
                            <span class="flex-shrink-0" style="color: {{ $isCurrent ? '#FFFFFF' : ($done ? '#059669' : '#94A3B8') }};">
                                {{ $done ? '✓' : '○' }}
                            </span>
                            <span class="text-truncate">{{ $lesson->title }}</span>
                        </span>
                        @if ($lesson->duration_minutes > 0)
                            <span class="flex-shrink-0" style="font-size: 11px; color: {{ $isCurrent ? '#CBD5E1' : '#94A3B8' }};">
                                {{ $lesson->duration_minutes }}m
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @empty
        <p class="text-muted small mb-0 px-1">No published modules available.</p>
    @endforelse
</div>
