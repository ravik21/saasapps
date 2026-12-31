<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.65rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ $course->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 p-3 rounded-3 d-flex justify-content-between align-items-center" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        <!-- Breadcrumbs -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb admin-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses') }}">My Courses</a></li>
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses.show', $course) }}">{{ $course->title }}</a></li>
                <li class="breadcrumb-item">{{ $lesson->module->title }}</li>
                <li class="breadcrumb-item active" aria-current="page">{{ $lesson->title }}</li>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- Curriculum Sidebar -->
            <div class="col-lg-4 order-2 order-lg-1">
                @include('trainee.learn._sidebar', [
                    'course' => $course,
                    'modules' => $modules,
                    'courseProgress' => $courseProgress,
                    'completedLessonIds' => $completedLessonIds,
                    'activeLessonId' => $lesson->id,
                ])
            </div>

            <!-- Lesson Content Area -->
            <div class="col-lg-8 order-1 order-lg-2">
                <div class="admin-card p-4 p-lg-5">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge-count-pill">{{ $lesson->typeLabel() }}</span>
                            @if ($lesson->duration_minutes > 0)
                                <span class="badge-count-pill">{{ $lesson->duration_minutes }} mins</span>
                            @endif
                        </div>

                        @if ($isCompleted)
                            <span class="badge rounded-pill px-3 py-1.5" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 12px; font-weight: 600;">
                                ✓ Read
                            </span>
                        @endif
                    </div>

                    <h2 class="editorial-title mb-2" style="font-size: 1.85rem; color: #0F172A;">{{ $lesson->title }}</h2>
                    @if ($lesson->short_description)
                        <p class="mb-4" style="font-size: 15px; color: #475569;">{{ $lesson->short_description }}</p>
                    @endif

                    @if ($lesson->video_url)
                        <div class="mb-4 p-3 rounded-3" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                            <div class="fw-semibold small text-uppercase mb-1" style="color: #475569;">Lesson Video</div>
                            <a href="{{ $lesson->video_url }}" target="_blank" rel="noopener noreferrer" class="text-dark fw-medium text-decoration-underline">
                                Watch Video Resource &rarr;
                            </a>
                        </div>
                    @endif

                    <!-- Safe Escaped Content Blocks -->
                    <div class="space-y-4 mb-4">
                        @php
                            $inExercise = false;
                            $assignmentCardRendered = false;
                        @endphp
                        @forelse ($lesson->content ?? [] as $block)
                            @php
                                $type = $block['type'] ?? '';
                                $headingText = $type === 'heading' ? trim((string) ($block['text'] ?? '')) : '';
                            @endphp

                            @if ($type === 'heading' && $headingText === 'Hands-On Exercise')
                                @php $inExercise = true; @endphp
                                <div class="mt-4 mb-3 p-4 rounded-3 border" style="background-color: #FAFBFC; border-color: #E2E8F0 !important;">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                        <h3 class="editorial-title mb-0" style="font-size: 1.3rem; color: #0F172A;">Hands-On Exercise</h3>
                                        <span class="badge-count-pill text-nowrap" style="font-size: 11px;">Practice Instructions</span>
                                    </div>
                            @elseif ($inExercise && $type === 'numbered_list')
                                    <ol class="list-unstyled d-flex flex-column gap-2.5 mb-0" style="font-size: 14.5px; color: #334155; line-height: 1.65;">
                                        @foreach ($block['items'] ?? [] as $stepIndex => $item)
                                            <li class="d-flex align-items-start gap-2.5">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-semibold flex-shrink-0 mt-0.5"
                                                      style="width: 22px; height: 22px; background-color: #E2E8F0; color: #0F172A; font-size: 11.5px;">
                                                    {{ $stepIndex + 1 }}
                                                </span>
                                                <span>{{ $item }}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                                @php $inExercise = false; @endphp
                                @if (! $assignmentCardRendered)
                                    @include('trainee.learn._linked_assignments')
                                    @php $assignmentCardRendered = true; @endphp
                                @endif
                            @elseif ($inExercise && $type === 'bullet_list')
                                    <ul class="ps-4 mb-0 d-flex flex-column gap-2" style="font-size: 14.5px; color: #334155; line-height: 1.65;">
                                        @foreach ($block['items'] ?? [] as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                                @php $inExercise = false; @endphp
                                @if (! $assignmentCardRendered)
                                    @include('trainee.learn._linked_assignments')
                                    @php $assignmentCardRendered = true; @endphp
                                @endif
                            @elseif ($inExercise && $type === 'paragraph')
                                    <p class="mb-2" style="font-size: 14.5px; color: #334155; line-height: 1.65; white-space: pre-line;">{{ $block['text'] ?? '' }}</p>
                            @else
                                @if ($inExercise)
                                    </div>
                                    @php $inExercise = false; @endphp
                                    @if (! $assignmentCardRendered && isset($linkedAssignments) && $linkedAssignments->isNotEmpty())
                                        @include('trainee.learn._linked_assignments')
                                        @php $assignmentCardRendered = true; @endphp
                                    @endif
                                @endif

                                @if ($type === 'heading')
                                    <h3 class="editorial-title mt-4 mb-2" style="font-size: 1.35rem; color: #0F172A;">{{ $block['text'] ?? '' }}</h3>
                                @elseif ($type === 'paragraph')
                                    <p style="font-size: 14.5px; color: #334155; line-height: 1.7; white-space: pre-line;">{{ $block['text'] ?? '' }}</p>
                                @elseif ($type === 'quote')
                                    <blockquote class="p-3 rounded-3 border-start border-3 my-3" style="background-color: #F8FAFC; border-color: #0F172A !important; color: #334155; font-size: 14px; line-height: 1.65;">{{ $block['text'] ?? '' }}</blockquote>
                                @elseif ($type === 'bullet_list')
                                    <ul class="ps-4 my-3" style="font-size: 14.5px; color: #334155; line-height: 1.7;">
                                        @foreach ($block['items'] ?? [] as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                @elseif ($type === 'numbered_list')
                                    <ol class="ps-4 my-3 d-flex flex-column gap-1.5" style="font-size: 14.5px; color: #334155; line-height: 1.7;">
                                        @foreach ($block['items'] ?? [] as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ol>
                                @elseif ($type === 'code')
                                    <div class="rounded-3 overflow-hidden border my-3" style="border-color: #1E293B !important;">
                                        <div class="px-3 py-1.5 text-uppercase fw-semibold" style="background-color: #0F172A; color: #94A3B8; font-size: 11px;">
                                            {{ $block['language'] ?? 'code' }}
                                        </div>
                                        <pre class="m-0 p-3 text-white font-monospace" style="background-color: #1E293B; font-size: 13px; overflow-x: auto;"><code>{{ $block['code'] ?? '' }}</code></pre>
                                    </div>
                                @elseif ($type === 'image' && !empty($block['url']))
                                    <figure class="my-3">
                                        <img src="{{ $block['url'] }}" alt="{{ $block['caption'] ?? 'Lesson image' }}" class="img-fluid rounded-3 border">
                                        @if (!empty($block['caption']))
                                            <figcaption class="small text-muted mt-1">{{ $block['caption'] }}</figcaption>
                                        @endif
                                    </figure>
                                @elseif ($type === 'external_link' && !empty($block['url']))
                                    <p class="my-2">
                                        <a href="{{ $block['url'] }}" target="_blank" rel="noopener noreferrer" class="fw-medium text-dark text-decoration-underline">
                                            {{ $block['label'] ?: $block['url'] }}
                                        </a>
                                    </p>
                                @endif
                            @endif
                        @empty
                            <p class="text-muted mb-0" style="font-size: 13.5px;">No lesson content blocks available.</p>
                        @endforelse

                        @if ($inExercise)
                            </div>
                        @endif

                        @if (! $assignmentCardRendered && isset($linkedAssignments) && $linkedAssignments->isNotEmpty())
                            @include('trainee.learn._linked_assignments')
                        @endif

                    </div>

                    @if ($lesson->resource_path)
                        <div class="mb-4 p-3 rounded-3 border" style="background-color: #FAFBFC; border-color: #E2E8F0 !important;">
                            <div class="fw-semibold small text-uppercase mb-2" style="color: #475569;">Supporting Resource</div>
                            <a href="{{ asset('storage/' . $lesson->resource_path) }}" target="_blank" rel="noopener noreferrer" class="btn-action-edit">
                                Download Resource
                            </a>
                        </div>
                    @endif

                    <!-- Completion & Lesson Navigation Footer -->
                    <div class="pt-4 mt-4 border-top d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3" style="border-color: #F1F5F9 !important;">
                        <div class="d-flex gap-2">
                            @if ($previousLesson)
                                <a href="{{ route('training.my-courses.lesson', [$course, $previousLesson]) }}" class="btn-action-edit">
                                    &larr; Previous Lesson
                                </a>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
                            @if ($isCompleted)
                                @if ($lessonQuiz && $lessonQuiz->questions_count > 0)
                                    <span class="small text-muted">Quiz is optional</span>
                                    <a href="{{ route('training.my-courses.quizzes.show', [$course, $lessonQuiz]) }}" class="btn-primary-pill">
                                        {{ $quizAttempts->isNotEmpty() ? 'Take Quiz Again' : 'Take Quiz' }} &rarr;
                                    </a>
                                @endif
                                @if ($nextLesson)
                                    <a href="{{ route('training.my-courses.lesson', [$course, $nextLesson]) }}" class="btn-action-edit">
                                        Next Chapter &rarr;
                                    </a>
                                @endif
                            @else
                                <form method="POST" action="{{ route('training.my-courses.lesson.complete', [$course, $lesson]) }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn-primary-pill border-0">
                                        Mark as Read
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-trainee-layout>
