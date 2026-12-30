<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('Courses') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        @if (session('warning'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; font-size: 13.5px;">
                <span>{{ session('warning') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        <!-- Breadcrumb & Add Course Action -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard') }}">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('admin.training.index') }}">Training Management</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Courses</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center">
                <a href="{{ route('admin.training.courses.create') }}" class="btn-primary-pill">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Add Course</span>
                </a>
            </div>
        </div>

        <!-- Courses Container -->
        <div class="admin-card">
            <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="editorial-title mb-1" style="font-size: 1.35rem; letter-spacing: -0.02em;">
                        Course Catalog
                    </h2>
                    <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                        Create and organize training courses. Click any course to manage its modules, lessons, and settings.
                    </p>
                </div>
                <span class="badge-count-pill">
                    {{ $courses->total() }} {{ Str::plural('course', $courses->total()) }}
                </span>
            </div>

            <!-- Search & Filters -->
            <div class="p-4 border-bottom" style="border-color: #F1F5F9 !important; background-color: #FAFBFC;">
                <form method="GET" action="{{ route('admin.training.courses') }}" class="row g-3 align-items-end">
                    <div class="col-md-4 col-lg-4">
                        <label for="course-search" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">
                            Search Courses
                        </label>
                        <input type="text"
                               id="course-search"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Search by course title..."
                               class="form-control rounded-3"
                               style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                    </div>
                    <div class="col-sm-4 col-md-3 col-lg-2">
                        <label for="course-technology" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">
                            Technology
                        </label>
                        <select id="course-technology" name="technology" class="form-select rounded-3" style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                            <option value="">All</option>
                            @foreach ($technologies as $tech)
                                <option value="{{ $tech }}" @selected($technology === $tech)>{{ $tech }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4 col-md-2 col-lg-2">
                        <label for="course-difficulty" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">
                            Difficulty
                        </label>
                        <select id="course-difficulty" name="difficulty" class="form-select rounded-3" style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                            <option value="">All</option>
                            @foreach ($difficulties as $diff)
                                <option value="{{ $diff }}" @selected($difficulty === $diff)>{{ $diff }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4 col-md-3 col-lg-2">
                        <label for="course-status" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">
                            Status
                        </label>
                        <select id="course-status" name="status" class="form-select rounded-3" style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                            <option value="">All</option>
                            <option value="published" @selected($status === 'published')>Published</option>
                            <option value="draft" @selected($status === 'draft')>Draft</option>
                        </select>
                    </div>
                    <div class="col-lg-2 d-flex gap-2">
                        <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">
                            Filter
                        </button>
                        @if ($search !== '' || $technology !== '' || $difficulty !== '' || $status !== '')
                            <a href="{{ route('admin.training.courses') }}" class="btn-action-edit text-nowrap" style="padding: 8px 14px !important;">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Courses Table -->
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 72px;">Order</th>
                            <th scope="col">Course</th>
                            <th scope="col">Technology</th>
                            <th scope="col">Modules</th>
                            <th scope="col">Lessons</th>
                            <th scope="col">Duration</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created</th>
                            <th scope="col" class="text-end text-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($courses as $course)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <form method="POST" action="{{ route('admin.training.courses.reorder') }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="course_id" value="{{ $course->id }}">
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" class="btn btn-sm btn-light border px-1.5 py-0.5" title="Move Up" style="font-size: 11px;">&uarr;</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.training.courses.reorder') }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="course_id" value="{{ $course->id }}">
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" class="btn btn-sm btn-light border px-1.5 py-0.5" title="Move Down" style="font-size: 11px;">&darr;</button>
                                        </form>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if ($course->thumbnail_path)
                                            <img src="{{ asset('storage/' . $course->thumbnail_path) }}"
                                                 alt="{{ $course->title }}"
                                                 class="rounded-2 object-fit-cover border flex-shrink-0"
                                                 style="width: 48px; height: 36px; border-color: #E2E8F0 !important;">
                                        @else
                                            <div class="rounded-2 d-flex align-items-center justify-content-center border flex-shrink-0"
                                                 style="width: 48px; height: 36px; background-color: #F8FAFC; border-color: #E2E8F0 !important; color: #64748B; font-size: 12px; font-weight: 600;">
                                                {{ strtoupper(substr($course->technology, 0, 2)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.training.courses.show', $course) }}" class="fw-semibold text-decoration-none d-block text-truncate" style="color: #0F172A; max-width: 240px;">
                                                {{ $course->title }}
                                            </a>
                                            <span style="font-size: 11.5px; color: #64748B;">{{ $course->difficulty }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-count-pill" style="font-size: 11.5px;">{{ $course->technology }}</span>
                                </td>
                                <td style="color: #334155;">{{ $course->modules_count }}</td>
                                <td style="color: #334155;">{{ $course->lessons_count }}</td>
                                <td style="color: #64748B; font-size: 13px;">{{ $course->formattedDuration() }}</td>
                                <td>
                                    @if ($course->isPublished())
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11.5px; font-weight: 500;">
                                            Published
                                        </span>
                                    @else
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11.5px; font-weight: 500;">
                                            Draft
                                        </span>
                                    @endif
                                </td>
                                <td style="color: #64748B; font-size: 12.5px;">
                                    {{ $course->created_at?->format('M d, Y') }}
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1.5 flex-nowrap justify-content-end">
                                        <a href="{{ route('admin.training.courses.show', $course) }}" class="btn-action-edit" style="padding: 5px 10px !important; font-size: 12px !important;">
                                            Manage
                                        </a>
                                        <a href="{{ route('admin.training.courses.edit', $course) }}"
                                           class="btn-action-edit d-inline-flex align-items-center justify-content-center"
                                           style="padding: 6px 8px !important; line-height: 1;"
                                           title="Edit Course"
                                           aria-label="Edit Course">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                            </svg>
                                        </a>
                                        <button type="button"
                                                class="btn-action-delete d-inline-flex align-items-center justify-content-center"
                                                style="padding: 6px 8px !important; line-height: 1;"
                                                title="Delete Course"
                                                aria-label="Delete Course"
                                                @click="$dispatch('open-delete-modal', {
                                                    action: '{{ route('admin.training.courses.destroy', $course) }}',
                                                    title: 'Delete Course?',
                                                    buttonText: 'Delete Course',
                                                    message: 'Are you sure you want to delete <strong>{{ e($course->title) }}</strong>? All of its modules and lessons will also be permanently deleted.'
                                                })">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"></path>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                                <line x1="14" y1="11" x2="14" y2="17"></line>
                                            </svg>
                                        </button>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light border rounded-2 px-2 py-1" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" style="font-size: 12px;">
                                                More
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border py-1" style="font-size: 13px; border-color: #E2E8F0 !important;">
                                                <li>
                                                    <a class="dropdown-item py-1.5 px-3" href="{{ route('admin.training.courses.preview', $course) }}">Preview Course</a>
                                                </li>
                                                <li>
                                                    <form method="POST" action="{{ route('admin.training.courses.toggle-publish', $course) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="dropdown-item py-1.5 px-3">
                                                            {{ $course->isPublished() ? 'Unpublish' : 'Publish' }}
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-5 text-center">
                                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 52px; height: 52px; background-color: #F8FAFC; border: 1px solid #E2E8F0; color: #64748B;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                        </svg>
                                    </div>
                                    <h3 class="editorial-title mb-1" style="font-size: 1.2rem; color: #0F172A;">No courses found</h3>
                                    <p class="text-muted mx-auto mb-3" style="font-size: 13px; max-width: 460px; color: #64748B !important;">
                                        Create your first training course to start building modules and structured lessons.
                                    </p>
                                    <a href="{{ route('admin.training.courses.create') }}" class="btn-primary-pill">
                                        <span>Add Course</span>
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($courses->hasPages())
                <div class="p-3 border-top" style="border-color: #F1F5F9 !important;">
                    {{ $courses->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
