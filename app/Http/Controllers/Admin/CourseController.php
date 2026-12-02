<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTrainingCurriculum;
use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    use ManagesTrainingCurriculum;
    /**
     * Display paginated, filterable course listing.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $technology = trim((string) $request->query('technology', ''));
        $difficulty = trim((string) $request->query('difficulty', ''));
        $status = trim((string) $request->query('status', ''));

        $query = TrainingCourse::query()
            ->withCount(['modules', 'lessons'])
            ->orderBy('sort_order')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('technology', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if ($technology !== '') {
            $query->where('technology', $technology);
        }

        if ($difficulty !== '') {
            $query->where('difficulty', $difficulty);
        }

        if (in_array($status, [TrainingCourse::STATUS_DRAFT, TrainingCourse::STATUS_PUBLISHED], true)) {
            $query->where('status', $status);
        }

        $courses = $query->paginate(config('app.pagination_per_page', 15))->withQueryString();

        $technologies = TrainingCourse::query()
            ->select('technology')
            ->distinct()
            ->orderBy('technology')
            ->pluck('technology');

        $difficulties = TrainingCourse::DIFFICULTIES;

        return view('admin.training.courses', compact(
            'courses',
            'technologies',
            'difficulties',
            'search',
            'technology',
            'difficulty',
            'status'
        ));
    }

    /**
     * Show the form for creating a new course.
     */
    public function create(): View
    {
        $course = new TrainingCourse([
            'difficulty' => 'Beginner',
            'status' => TrainingCourse::STATUS_DRAFT,
            'duration_minutes' => 0,
            'sort_order' => (int) TrainingCourse::max('sort_order') + 1,
        ]);

        return view('admin.training.courses.form', compact('course'));
    }

    /**
     * Store a newly created course.
     */
    public function store(Request $request): RedirectResponse
    {
        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateCourse($request);

        $newThumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $newThumbnailPath = $request->file('thumbnail')->store('training/thumbnails', 'public');
        }

        try {
            $course = DB::transaction(function () use ($validated, $newThumbnailPath) {
                return TrainingCourse::create([
                    'title' => $validated['title'],
                    'slug' => $validated['slug'],
                    'technology' => $validated['technology'],
                    'short_description' => $validated['short_description'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'thumbnail_path' => $newThumbnailPath,
                    'difficulty' => $validated['difficulty'],
                    'duration_minutes' => (int) ($validated['duration_minutes'] ?? 0),
                    'learning_objectives' => $this->parseLineList($validated['learning_objectives_text'] ?? ''),
                    'prerequisites' => $this->parseLineList($validated['prerequisites_text'] ?? ''),
                    'sort_order' => (int) ($validated['sort_order'] ?? 0),
                    'status' => $validated['status'],
                    'published_at' => $validated['status'] === TrainingCourse::STATUS_PUBLISHED ? now() : null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($newThumbnailPath) {
                Storage::disk('public')->delete($newThumbnailPath);
            }
            throw $e;
        }

        return redirect()
            ->route('admin.training.courses.show', $course)
            ->with('success', 'Course created successfully.');
    }

    /**
     * Display the dedicated Course Management workspace (Overview, Modules & Lessons, Settings).
     */
    public function show(TrainingCourse $course, Request $request): View
    {
        $course->load([
            'modules' => function ($query) {
                $query->orderBy('sort_order')->orderBy('id')->with(['lessons' => function ($q) {
                    $q->orderBy('sort_order')->orderBy('id');
                }]);
            },
            'assignments',
        ]);

        $activeTab = in_array($request->query('tab'), ['overview', 'curriculum', 'settings'], true)
            ? $request->query('tab')
            : 'curriculum';

        $totalModules = $course->modules->count();
        $totalLessons = $course->modules->sum(fn ($module) => $module->lessons->count());
        $missingPublishedCurriculum = $course->isPublished() && ! $course->hasPublishedCurriculum();

        return view('admin.training.courses.show', compact(
            'course',
            'activeTab',
            'totalModules',
            'totalLessons',
            'missingPublishedCurriculum'
        ));
    }

    /**
     * Show the form for editing an existing course.
     */
    public function edit(TrainingCourse $course): View
    {
        return view('admin.training.courses.form', compact('course'));
    }

    /**
     * Update an existing course.
     */
    public function update(Request $request, TrainingCourse $course): RedirectResponse
    {
        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateCourse($request, $course);

        $oldThumbnailPath = $course->thumbnail_path;
        $newThumbnailPath = null;

        if ($request->hasFile('thumbnail')) {
            $newThumbnailPath = $request->file('thumbnail')->store('training/thumbnails', 'public');
        }

        try {
            DB::transaction(function () use ($course, $validated, $request, $newThumbnailPath) {
                $thumbnailPath = $course->thumbnail_path;

                if ($newThumbnailPath !== null) {
                    $thumbnailPath = $newThumbnailPath;
                } elseif ($request->boolean('remove_thumbnail')) {
                    $thumbnailPath = null;
                }

                $publishedAt = $course->published_at;
                if ($validated['status'] === TrainingCourse::STATUS_PUBLISHED && ! $publishedAt) {
                    $publishedAt = now();
                } elseif ($validated['status'] === TrainingCourse::STATUS_DRAFT) {
                    $publishedAt = null;
                }

                $updateData = [
                    'title' => $validated['title'],
                    'slug' => $validated['slug'],
                    'technology' => $validated['technology'],
                    'short_description' => $validated['short_description'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'thumbnail_path' => $thumbnailPath,
                    'difficulty' => $validated['difficulty'],
                    'sort_order' => (int) ($validated['sort_order'] ?? 0),
                    'status' => $validated['status'],
                    'published_at' => $publishedAt,
                ];

                if ($request->has('duration_minutes')) {
                    $updateData['duration_minutes'] = (int) ($validated['duration_minutes'] ?? 0);
                }

                if ($request->has('learning_objectives_text')) {
                    $updateData['learning_objectives'] = $this->parseLineList($validated['learning_objectives_text'] ?? '');
                }

                if ($request->has('prerequisites_text')) {
                    $updateData['prerequisites'] = $this->parseLineList($validated['prerequisites_text'] ?? '');
                }

                $course->update($updateData);
            });
        } catch (\Throwable $e) {
            if ($newThumbnailPath) {
                Storage::disk('public')->delete($newThumbnailPath);
            }
            throw $e;
        }

        if (($newThumbnailPath !== null || $request->boolean('remove_thumbnail')) && $oldThumbnailPath) {
            Storage::disk('public')->delete($oldThumbnailPath);
        }

        $redirectTab = $request->input('redirect_tab');
        $redirect = $redirectTab === 'settings'
            ? redirect()->route('admin.training.courses.show', ['course' => $course, 'tab' => 'settings'])
            : redirect()->route('admin.training.courses.show', $course);

        return $redirect->with('success', 'Course updated successfully.');
    }

    /**
     * Toggle draft/published status of a course.
     */
    public function togglePublish(TrainingCourse $course): RedirectResponse
    {
        $newStatus = $course->isPublished()
            ? TrainingCourse::STATUS_DRAFT
            : TrainingCourse::STATUS_PUBLISHED;

        $course->update([
            'status' => $newStatus,
            'published_at' => $newStatus === TrainingCourse::STATUS_PUBLISHED ? now() : null,
        ]);

        $redirect = back()->with(
            'success',
            $newStatus === TrainingCourse::STATUS_PUBLISHED
                ? 'Course published successfully.'
                : 'Course moved to draft.'
        );

        if ($newStatus === TrainingCourse::STATUS_PUBLISHED && ! $course->hasPublishedCurriculum()) {
            $redirect->with('warning', 'This course is published, but it currently has no published modules and lessons.');
        }

        return $redirect;
    }

    /**
     * Reorder courses via explicit order array or up/down direction.
     */
    public function reorder(Request $request): RedirectResponse
    {
        if ($request->filled('order') && is_array($request->input('order'))) {
            $order = array_values(array_map('intval', $request->input('order')));

            DB::transaction(function () use ($order) {
                foreach ($order as $index => $courseId) {
                    TrainingCourse::whereKey($courseId)->update(['sort_order' => $index + 1]);
                }
            });

            return back()->with('success', 'Course order updated.');
        }

        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:training_courses,id'],
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        DB::transaction(function () use ($validated) {
            $courses = TrainingCourse::orderBy('sort_order')->orderBy('id')->get()->values();
            $currentIndex = $courses->search(fn ($item) => $item->id === (int) $validated['course_id']);

            if ($currentIndex === false) {
                return;
            }

            $swapIndex = $validated['direction'] === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if (! $courses->has($swapIndex)) {
                return;
            }

            $items = $courses->all();
            [$items[$currentIndex], $items[$swapIndex]] = [$items[$swapIndex], $items[$currentIndex]];

            foreach ($items as $index => $item) {
                $item->update(['sort_order' => $index + 1]);
            }
        });

        return back()->with('success', 'Course order updated.');
    }

    /**
     * Admin-only preview of a course (including draft modules and lessons).
     */
    public function preview(TrainingCourse $course): View
    {
        $course->load([
            'modules' => function ($query) {
                $query->orderBy('sort_order')->orderBy('id')->with(['lessons' => function ($q) {
                    $q->orderBy('sort_order')->orderBy('id');
                }]);
            },
            'assignments',
        ]);

        return view('admin.training.courses.preview', compact('course'));
    }

    /**
     * Delete a course and cascade-remove its modules, lessons, and uploaded files.
     */
    public function destroy(TrainingCourse $course): RedirectResponse
    {
        $course->load('modules.lessons');

        $filesToDelete = [];
        if ($course->thumbnail_path) {
            $filesToDelete[] = $course->thumbnail_path;
        }
        foreach ($course->modules as $module) {
            foreach ($module->lessons as $lesson) {
                if ($lesson->resource_path) {
                    $filesToDelete[] = $lesson->resource_path;
                }
            }
        }

        DB::transaction(function () use ($course) {
            $course->delete();
        });

        foreach ($filesToDelete as $filePath) {
            Storage::disk('public')->delete($filePath);
        }

        return redirect()
            ->route('admin.training.courses')
            ->with('success', "Course \"{$course->title}\" and its curriculum were deleted.");
    }

    protected function validateCourse(Request $request, ?TrainingCourse $course = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('training_courses', 'slug')->ignore($course?->id),
            ],
            'technology' => ['required', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'difficulty' => ['required', Rule::in(TrainingCourse::DIFFICULTIES)],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'learning_objectives_text' => ['nullable', 'string'],
            'prerequisites_text' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::in([TrainingCourse::STATUS_DRAFT, TrainingCourse::STATUS_PUBLISHED])],
        ]);
    }
}
