<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.75rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ $course->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('status') === 'course-completed' || $courseProgress['status_label'] === 'Completed')
            <div class="mb-4 p-3 rounded-3 d-flex justify-content-between align-items-center" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>
                    <strong>Course Completed!</strong> You have completed all {{ $courseProgress['total_lessons'] }} published lessons in {{ $course->title }}.
                </span>
            </div>
        @endif

        <!-- Course Header -->
        <div class="admin-card p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge-count-pill">{{ $course->technology }}</span>
                        <span class="badge-count-pill">{{ $course->difficulty }}</span>
                        <span class="badge-count-pill">{{ $course->formattedDuration() }}</span>
                    </div>
                    <h2 class="editorial-title mb-2" style="font-size: 1.85rem; color: #0F172A;">{{ $course->title }}</h2>
                    <p class="text-muted mb-3" style="font-size: 14px; line-height: 1.6;">
                        {{ $course->description ?: $course->short_description }}
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        @if ($continueLesson)
                            <a href="{{ route('training.my-courses.lesson', [$course, $continueLesson]) }}" class="btn-primary-pill">
                                {{ $courseProgress['completed_lessons'] > 0 ? 'Continue Learning' : 'Start Course' }} &rarr;
                            </a>
                        @endif
                        <a href="{{ route('training.my-courses') }}" class="btn-action-edit">
                            &larr; My Courses
                        </a>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="p-3 rounded-3 border" style="background-color: #FAFBFC; border-color: #E2E8F0 !important;">
                        <div class="d-flex justify-content-between small mb-1.5" style="color: #475569;">
                            <span class="fw-semibold text-uppercase" style="font-size: 11px;">Course Progress</span>
                            <span class="fw-semibold text-dark">{{ $courseProgress['percentage'] }}%</span>
                        </div>
                        <div class="progress mb-2" style="height: 8px; background-color: #E2E8F0; border-radius: 999px;">
                            <div class="progress-bar bg-dark" style="width: {{ $courseProgress['percentage'] }}%; border-radius: 999px;"></div>
                        </div>
                        <div class="small text-muted">
                            {{ $courseProgress['completed_lessons'] }} of {{ $courseProgress['total_lessons'] }} lessons completed
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Curriculum Layout -->
        <div class="row g-4">
            <div class="col-lg-4">
                @include('trainee.learn._sidebar', [
                    'course' => $course,
                    'modules' => $modules,
                    'courseProgress' => $courseProgress,
                    'completedLessonIds' => $completedLessonIds,
                ])
            </div>

            <div class="col-lg-8">
                <div class="admin-card p-4">
                    <h3 class="editorial-title mb-3" style="font-size: 1.3rem;">Course Overview &amp; Objectives</h3>
                    @if (!empty($course->learning_objectives))
                        <h4 class="text-uppercase fw-semibold mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">What You Will Learn</h4>
                        <ul class="ps-4 mb-4" style="font-size: 14px; color: #334155; line-height: 1.7;">
                            @foreach ($course->learning_objectives as $obj)
                                <li>{{ $obj }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @if (!empty($course->prerequisites))
                        <h4 class="text-uppercase fw-semibold mb-2" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">Prerequisites</h4>
                        <ul class="ps-4 mb-0" style="font-size: 14px; color: #334155; line-height: 1.7;">
                            @foreach ($course->prerequisites as $pre)
                                <li>{{ $pre }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if (isset($assignments) && $assignments->isNotEmpty())
                    <div class="admin-card p-4 mt-4">
                        <h3 class="editorial-title mb-3" style="font-size: 1.25rem;">Assignments</h3>
                        @foreach ($assignments as $asg)
                            <div class="d-flex justify-content-between align-items-center py-2.5 {{ !$loop->last ? 'border-bottom' : '' }}">
                                <div>
                                    <div class="fw-semibold" style="color: #0F172A;">{{ $asg->title }}</div>
                                    <div class="small text-muted">Max Marks: {{ $asg->max_marks }} @if ($asg->due_date) &middot; Due {{ $asg->due_date->format('M d, Y') }} @endif</div>
                                </div>
                                <a href="{{ route('training.my-courses.assignments.show', [$course, $asg]) }}" class="btn-action-edit" style="font-size: 12px !important;">Open</a>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if (isset($quizzes) && $quizzes->isNotEmpty())
                    <div class="admin-card p-4 mt-4">
                        <h3 class="editorial-title mb-3" style="font-size: 1.25rem;">Quizzes</h3>
                        @foreach ($quizzes as $qz)
                            @php
                                $qzAttempts = isset($quizAttemptsByQuiz) ? $quizAttemptsByQuiz->get($qz->id, collect()) : collect();
                                $bestQz = $qzAttempts->where('status', \App\Models\TrainingQuizAttempt::STATUS_EVALUATED)->sortByDesc('score')->first();
                            @endphp
                            <div class="d-flex justify-content-between align-items-center py-2.5 {{ !$loop->last ? 'border-bottom' : '' }}">
                                <div>
                                    <div class="fw-semibold" style="color: #0F172A;">{{ $qz->title }}</div>
                                    <div class="small text-muted">
                                        {{ $qz->questions_count }} questions &middot; {{ $qz->total_marks }} marks (Pass: {{ $qz->passing_marks }})
                                        &middot; {{ $qz->time_limit_minutes > 0 ? $qz->time_limit_minutes . ' mins' : 'Untimed' }}
                                        @if ($bestQz)
                                            &middot; Best: {{ $bestQz->score }}/{{ $bestQz->total_marks }} ({{ number_format($bestQz->percentage, 1) }}%)
                                        @endif
                                    </div>
                                </div>
                                <a href="{{ route('training.my-courses.quizzes.show', [$course, $qz]) }}" class="btn-action-edit" style="font-size: 12px !important;">
                                    {{ $qzAttempts->isNotEmpty() ? 'View / Retake' : 'Take Quiz' }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-trainee-layout>
