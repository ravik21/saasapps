<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ $course->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100" x-data="{ tab: '{{ $activeTab }}' }">
        @if (session('success'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        @if (session('warning') || $missingPublishedCurriculum)
            <div class="mb-4 p-3 rounded-3" style="background-color: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; font-size: 13.5px;">
                {{ session('warning') ?: 'Notice: This course is published, but it currently has no published modules and lessons.' }}
            </div>
        @endif

        <!-- Breadcrumb -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.index') }}">Training Management</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.courses') }}">Courses</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $course->title }}</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.courses') }}" class="btn-action-edit">
                &larr; All Courses
            </a>
        </div>

        <!-- Course Header Card -->
        <div class="admin-card p-4 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    @if ($course->thumbnail_path)
                        <img src="{{ asset('storage/' . $course->thumbnail_path) }}"
                             alt="{{ $course->title }}"
                             class="rounded-3 object-fit-cover border flex-shrink-0"
                             style="width: 72px; height: 54px; border-color: #E2E8F0 !important;">
                    @else
                        <div class="rounded-3 d-flex align-items-center justify-content-center border flex-shrink-0"
                             style="width: 72px; height: 54px; background-color: #F8FAFC; border-color: #E2E8F0 !important; color: #0F172A; font-weight: 600; font-size: 16px;">
                            {{ strtoupper(substr($course->technology, 0, 2)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge-count-pill" style="font-size: 11.5px;">{{ $course->technology }}</span>
                            <span class="badge-count-pill" style="font-size: 11.5px;">{{ $course->difficulty }}</span>
                            @if ($course->isPublished())
                                <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11.5px;">Published</span>
                            @else
                                <span class="badge rounded-pill px-2.5 py-1" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11.5px;">Draft</span>
                            @endif
                        </div>
                        <h2 class="editorial-title mb-1" style="font-size: 1.5rem; color: #0F172A;">{{ $course->title }}</h2>
                        <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                            {{ $totalModules }} {{ Str::plural('Module', $totalModules) }} &middot; {{ $totalLessons }} {{ Str::plural('Lesson', $totalLessons) }} &middot; {{ $course->formattedDuration() }}
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                    <a href="{{ route('admin.training.assignments.create', ['course' => $course->id]) }}" class="btn-action-edit">
                        + Assignment
                    </a>
                    <a href="{{ route('admin.training.quizzes.create', ['course' => $course->id]) }}" class="btn-action-edit">
                        + Quiz
                    </a>
                    <a href="{{ route('admin.training.courses.edit', $course) }}" class="btn-action-edit">
                        Edit Course
                    </a>
                    <a href="{{ route('admin.training.courses.preview', $course) }}" class="btn-action-edit">
                        Preview Course
                    </a>
                    <form method="POST" action="{{ route('admin.training.courses.toggle-publish', $course) }}" class="m-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-primary-pill border-0">
                            {{ $course->isPublished() ? 'Unpublish' : 'Publish Course' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Course Navigation Tabs -->
        <ul class="nav nav-tabs mb-4 border-bottom" style="border-color: #E2E8F0 !important;">
            <li class="nav-item">
                <button type="button"
                        @click="tab = 'overview'"
                        class="nav-link border-0 bg-transparent px-3 py-2.5 fw-medium"
                        :class="tab === 'overview' ? 'text-dark border-bottom border-2 border-dark' : 'text-muted'"
                        style="font-size: 13.5px;">
                    Overview
                </button>
            </li>
            <li class="nav-item">
                <button type="button"
                        @click="tab = 'curriculum'"
                        class="nav-link border-0 bg-transparent px-3 py-2.5 fw-medium"
                        :class="tab === 'curriculum' ? 'text-dark border-bottom border-2 border-dark' : 'text-muted'"
                        style="font-size: 13.5px;">
                    Modules &amp; Lessons ({{ $totalModules }})
                </button>
            </li>
            <li class="nav-item">
                <button type="button"
                        @click="tab = 'settings'"
                        class="nav-link border-0 bg-transparent px-3 py-2.5 fw-medium"
                        :class="tab === 'settings' ? 'text-dark border-bottom border-2 border-dark' : 'text-muted'"
                        style="font-size: 13.5px;">
                    Course Settings
                </button>
            </li>
        </ul>

        <!-- TAB 1: Overview -->
        <div x-show="tab === 'overview'" x-cloak>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="admin-card p-4 mb-4">
                        <h3 class="editorial-title mb-2" style="font-size: 1.2rem;">Course Description</h3>
                        @if ($course->short_description)
                            <p class="fw-medium mb-3" style="font-size: 14px; color: #334155;">{{ $course->short_description }}</p>
                        @endif
                        <p class="mb-0" style="font-size: 13.5px; color: #475569; line-height: 1.65; white-space: pre-line;">
                            {{ $course->description ?: 'No detailed description provided yet.' }}
                        </p>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="admin-card p-4 h-100">
                                <h3 class="editorial-title mb-3" style="font-size: 1.15rem;">Learning Objectives</h3>
                                @if (!empty($course->learning_objectives))
                                    <ul class="mb-0 ps-3" style="font-size: 13.5px; color: #334155; line-height: 1.7;">
                                        @foreach ($course->learning_objectives as $obj)
                                            <li>{{ $obj }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-muted mb-0" style="font-size: 13px;">No learning objectives listed.</p>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="admin-card p-4 h-100">
                                <h3 class="editorial-title mb-3" style="font-size: 1.15rem;">Prerequisites</h3>
                                @if (!empty($course->prerequisites))
                                    <ul class="mb-0 ps-3" style="font-size: 13.5px; color: #334155; line-height: 1.7;">
                                        @foreach ($course->prerequisites as $pre)
                                            <li>{{ $pre }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-muted mb-0" style="font-size: 13px;">No prerequisites listed.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="admin-card p-4">
                        <h3 class="editorial-title mb-3" style="font-size: 1.15rem;">Course Summary</h3>
                        <dl class="row mb-0 g-2.5" style="font-size: 13.5px;">
                            <dt class="col-6 text-muted fw-medium">Difficulty</dt>
                            <dd class="col-6 text-dark mb-0">{{ $course->difficulty }}</dd>

                            <dt class="col-6 text-muted fw-medium">Estimated Duration</dt>
                            <dd class="col-6 text-dark mb-0">{{ $course->formattedDuration() }}</dd>

                            <dt class="col-6 text-muted fw-medium">Total Modules</dt>
                            <dd class="col-6 text-dark mb-0">{{ $totalModules }}</dd>

                            <dt class="col-6 text-muted fw-medium">Total Lessons</dt>
                            <dd class="col-6 text-dark mb-0">{{ $totalLessons }}</dd>

                            <dt class="col-6 text-muted fw-medium">Publication Status</dt>
                            <dd class="col-6 text-dark mb-0">{{ ucfirst($course->status) }}</dd>
                        </dl>
                    </div>

                    <div class="admin-card p-4 mt-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3 class="editorial-title mb-0" style="font-size: 1.15rem;">Course Assessments</h3>
                        </div>
                        <div class="mb-3">
                            <div class="text-uppercase fw-semibold small mb-1.5" style="font-size: 10.5px; color: #64748B;">Assignments ({{ $course->assignments->count() }})</div>
                            @forelse ($course->assignments as $asg)
                                <a href="{{ route('admin.training.assignments.show', $asg) }}" class="d-block text-decoration-none py-1 small fw-medium text-dark">
                                    &bull; {{ $asg->title }} <span class="text-muted">({{ ucfirst($asg->status) }})</span>
                                </a>
                            @empty
                                <p class="text-muted small mb-0">No assignments attached.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: Modules & Lessons Curriculum Builder -->
        <div x-show="tab === 'curriculum'" x-cloak>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h3 class="editorial-title mb-1" style="font-size: 1.25rem; color: #0F172A;">Course Curriculum Builder</h3>
                    <p class="mb-0 text-muted" style="font-size: 13px;">Expand a module to manage its lessons, reorder items, or publish content.</p>
                </div>
                <a href="{{ route('admin.training.courses.modules.create', $course) }}" class="btn-primary-pill">
                    <span>+ Add New Module</span>
                </a>
            </div>

            @forelse ($course->modules as $moduleIndex => $module)
                <div class="admin-card mb-3 overflow-hidden" x-data="{ expanded: true }">
                    <!-- Module Header -->
                    <div class="p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3"
                         style="background-color: #FAFBFC; border-bottom: 1px solid #F1F5F9;">
                        <div class="d-flex align-items-start gap-3 min-w-0">
                            <button type="button"
                                    @click="expanded = !expanded"
                                    class="btn btn-sm btn-light border rounded-2 px-2 py-1 flex-shrink-0"
                                    :aria-expanded="expanded.toString()"
                                    title="Toggle Module">
                                <span x-text="expanded ? '▾' : '▸'"></span>
                            </button>
                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-semibold" style="font-size: 14.5px; color: #0F172A;">
                                        Module {{ $moduleIndex + 1 }} &ndash; {{ $module->title }}
                                    </span>
                                    <span class="badge-count-pill" style="font-size: 11px;">
                                        {{ $module->lessons->count() }} {{ Str::plural('Lesson', $module->lessons->count()) }}
                                    </span>
                                    @if ($module->isPublished())
                                        <span class="badge rounded-pill px-2 py-0.5" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11px;">Published</span>
                                    @else
                                        <span class="badge rounded-pill px-2 py-0.5" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11px;">Draft</span>
                                    @endif
                                </div>
                                @if ($module->short_description)
                                    <p class="mb-0 text-muted" style="font-size: 12.5px;">{{ $module->short_description }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-1.5 flex-shrink-0">
                            <form method="POST" action="{{ route('admin.training.courses.modules.reorder', $course) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="module_id" value="{{ $module->id }}">
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" class="btn btn-sm btn-light border px-2 py-1" title="Move Module Up" style="font-size: 11.5px;">&uarr;</button>
                            </form>
                            <form method="POST" action="{{ route('admin.training.courses.modules.reorder', $course) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="module_id" value="{{ $module->id }}">
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" class="btn btn-sm btn-light border px-2 py-1" title="Move Module Down" style="font-size: 11.5px;">&darr;</button>
                            </form>
                            <a href="{{ route('admin.training.courses.modules.lessons.create', [$course, $module]) }}" class="btn-primary-pill" style="padding: 5px 12px !important; font-size: 12px !important;">
                                + Add Lesson
                            </a>
                            <a href="{{ route('admin.training.courses.modules.edit', [$course, $module]) }}" class="btn-action-edit" style="padding: 5px 10px !important; font-size: 12px !important;">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('admin.training.courses.modules.toggle-publish', [$course, $module]) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-action-edit" style="padding: 5px 10px !important; font-size: 12px !important;">
                                    {{ $module->isPublished() ? 'Unpublish' : 'Publish' }}
                                </button>
                            </form>
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1"
                                    style="font-size: 12px;"
                                    @click="$dispatch('open-delete-modal', {
                                        action: '{{ route('admin.training.courses.modules.destroy', [$course, $module]) }}',
                                        title: 'Delete Module?',
                                        buttonText: 'Delete Module',
                                        message: 'Are you sure you want to delete <strong>{{ e($module->title) }}</strong>? All lessons inside this module will also be deleted.'
                                    })">
                                Delete
                            </button>
                        </div>
                    </div>

                    <!-- Nested Lessons -->
                    <div x-show="expanded" class="p-3 p-md-4 bg-white">
                        @forelse ($module->lessons as $lessonIndex => $lesson)
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 py-2.5 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="fw-semibold text-muted flex-shrink-0" style="font-size: 12.5px; width: 24px;">
                                        {{ str_pad((string) ($lessonIndex + 1), 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-medium" style="font-size: 13.5px; color: #0F172A;">{{ $lesson->title }}</span>
                                            <span class="badge-count-pill" style="font-size: 10.5px;">{{ $lesson->typeLabel() }}</span>
                                            @if ($lesson->isPublished())
                                                <span class="badge rounded-pill px-2 py-0.5" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 10.5px;">Published</span>
                                            @else
                                                <span class="badge rounded-pill px-2 py-0.5" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 10.5px;">Draft</span>
                                            @endif
                                        </div>
                                        @if ($lesson->duration_minutes > 0)
                                            <span style="font-size: 11.5px; color: #64748B;">{{ $lesson->duration_minutes }} mins</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-1.5 flex-shrink-0">
                                    <form method="POST" action="{{ route('admin.training.courses.modules.lessons.reorder', [$course, $module]) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="lesson_id" value="{{ $lesson->id }}">
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="btn btn-sm btn-light border px-1.5 py-0.5" title="Move Lesson Up" style="font-size: 11px;">&uarr;</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.training.courses.modules.lessons.reorder', [$course, $module]) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="lesson_id" value="{{ $lesson->id }}">
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="btn btn-sm btn-light border px-1.5 py-0.5" title="Move Lesson Down" style="font-size: 11px;">&darr;</button>
                                    </form>
                                    <a href="{{ route('admin.training.courses.modules.lessons.preview', [$course, $module, $lesson]) }}" class="btn-action-edit" style="padding: 4px 10px !important; font-size: 11.5px !important;">
                                        Preview
                                    </a>
                                    <a href="{{ route('admin.training.courses.modules.lessons.edit', [$course, $module, $lesson]) }}" class="btn-action-edit" style="padding: 4px 10px !important; font-size: 11.5px !important;">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.training.courses.modules.lessons.toggle-publish', [$course, $module, $lesson]) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-action-edit" style="padding: 4px 10px !important; font-size: 11.5px !important;">
                                            {{ $lesson->isPublished() ? 'Unpublish' : 'Publish' }}
                                        </button>
                                    </form>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5"
                                            style="font-size: 11.5px;"
                                            @click="$dispatch('open-delete-modal', {
                                                action: '{{ route('admin.training.courses.modules.lessons.destroy', [$course, $module, $lesson]) }}',
                                                title: 'Delete Lesson?',
                                                buttonText: 'Delete Lesson',
                                                message: 'Are you sure you want to delete <strong>{{ e($lesson->title) }}</strong>?'
                                            })">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-3">
                                <p class="text-muted mb-2" style="font-size: 13px;">No lessons in this module yet.</p>
                                <a href="{{ route('admin.training.courses.modules.lessons.create', [$course, $module]) }}" class="btn-action-edit" style="font-size: 12px !important;">
                                    + Add First Lesson
                                </a>
                            </div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="admin-card p-5 text-center">
                    <h3 class="editorial-title mb-1" style="font-size: 1.2rem; color: #0F172A;">No modules added yet</h3>
                    <p class="text-muted mx-auto mb-3" style="font-size: 13px; max-width: 440px;">
                        Start building your course curriculum by adding the first module.
                    </p>
                    <a href="{{ route('admin.training.courses.modules.create', $course) }}" class="btn-primary-pill">
                        <span>+ Add New Module</span>
                    </a>
                </div>
            @endforelse
        </div>

        <!-- TAB 3: Course Settings -->
        <div x-show="tab === 'settings'" x-cloak>
            <div class="admin-card p-4 mb-4">
                <h3 class="editorial-title mb-3" style="font-size: 1.2rem;">Quick Course Settings</h3>
                <form method="POST" action="{{ route('admin.training.courses.update', $course) }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_tab" value="settings">
                    <input type="hidden" name="title" value="{{ $course->title }}">
                    <input type="hidden" name="technology" value="{{ $course->technology }}">
                    <input type="hidden" name="short_description" value="{{ $course->short_description }}">
                    <input type="hidden" name="description" value="{{ $course->description }}">
                    <input type="hidden" name="duration_minutes" value="{{ $course->duration_minutes }}">

                    <div class="col-md-4">
                        <label for="settings_slug" class="form-label fw-semibold small text-uppercase">Slug</label>
                        <input type="text" id="settings_slug" name="slug" value="{{ $course->slug }}" class="form-control rounded-3" required>
                    </div>
                    <div class="col-md-3">
                        <label for="settings_difficulty" class="form-label fw-semibold small text-uppercase">Difficulty</label>
                        <select id="settings_difficulty" name="difficulty" class="form-select rounded-3">
                            @foreach (\App\Models\TrainingCourse::DIFFICULTIES as $level)
                                <option value="{{ $level }}" @selected($course->difficulty === $level)>{{ $level }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="settings_sort_order" class="form-label fw-semibold small text-uppercase">Display Order</label>
                        <input type="number" id="settings_sort_order" name="sort_order" value="{{ $course->sort_order }}" min="0" class="form-control rounded-3">
                    </div>
                    <div class="col-md-3">
                        <label for="settings_status" class="form-label fw-semibold small text-uppercase">Status</label>
                        <select id="settings_status" name="status" class="form-select rounded-3">
                            <option value="draft" @selected($course->status === 'draft')>Draft</option>
                            <option value="published" @selected($course->status === 'published')>Published</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex justify-content-end pt-2">
                        <button type="submit" class="btn-primary-pill border-0">Save Settings</button>
                    </div>
                </form>
            </div>

            <div class="admin-card p-4" style="border-color: #FECACA !important;">
                <h3 class="editorial-title text-danger mb-2" style="font-size: 1.15rem;">Danger Zone</h3>
                <p class="text-muted mb-3" style="font-size: 13px;">
                    Deleting this course will permanently remove the course along with all of its modules and lessons.
                </p>
                <button type="button"
                        class="btn btn-outline-danger rounded-pill px-4 py-2"
                        style="font-size: 13px;"
                        @click="$dispatch('open-delete-modal', {
                            action: '{{ route('admin.training.courses.destroy', $course) }}',
                            title: 'Delete Course?',
                            buttonText: 'Delete Course',
                            message: 'Are you sure you want to delete <strong>{{ e($course->title) }}</strong>? All of its modules and lessons will also be permanently deleted.'
                        })">
                    Delete Course
                </button>
            </div>
        </div>
    </div>
</x-app-layout>
