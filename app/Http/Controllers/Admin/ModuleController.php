<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTrainingCurriculum;
use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use App\Models\TrainingModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleController extends Controller
{
    use ManagesTrainingCurriculum;
    protected function ensureModuleBelongsToCourse(TrainingCourse $course, TrainingModule $module): void
    {
        abort_unless((int) $module->training_course_id === (int) $course->id, 404);
    }

    /**
     * Show the form for creating a new module inside a course.
     */
    public function create(TrainingCourse $course): View
    {
        $module = new TrainingModule([
            'status' => TrainingModule::STATUS_DRAFT,
            'sort_order' => (int) $course->modules()->max('sort_order') + 1,
        ]);

        return view('admin.training.modules.form', compact('course', 'module'));
    }

    /**
     * Store a newly created module inside a course.
     */
    public function store(Request $request, TrainingCourse $course): RedirectResponse
    {
        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateModule($request, $course);

        DB::transaction(function () use ($course, $validated) {
            $course->modules()->create([
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'short_description' => $validated['short_description'] ?? null,
                'description' => $validated['description'] ?? null,
                'learning_objectives' => $this->parseLineList($validated['learning_objectives_text'] ?? ''),
                'sort_order' => (int) ($validated['sort_order'] ?? ((int) $course->modules()->max('sort_order') + 1)),
                'status' => $validated['status'],
                'published_at' => $validated['status'] === TrainingModule::STATUS_PUBLISHED ? now() : null,
            ]);
        });

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', 'Module created successfully.');
    }

    /**
     * Display module details and its lessons.
     */
    public function show(TrainingCourse $course, TrainingModule $module): View
    {
        $this->ensureModuleBelongsToCourse($course, $module);
        $module->load(['lessons' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);

        return view('admin.training.modules.show', compact('course', 'module'));
    }

    /**
     * Show the form for editing an existing module.
     */
    public function edit(TrainingCourse $course, TrainingModule $module): View
    {
        $this->ensureModuleBelongsToCourse($course, $module);

        return view('admin.training.modules.form', compact('course', 'module'));
    }

    /**
     * Update an existing module.
     */
    public function update(Request $request, TrainingCourse $course, TrainingModule $module): RedirectResponse
    {
        $this->ensureModuleBelongsToCourse($course, $module);

        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateModule($request, $course, $module);

        DB::transaction(function () use ($module, $validated) {
            $publishedAt = $module->published_at;
            if ($validated['status'] === TrainingModule::STATUS_PUBLISHED && ! $publishedAt) {
                $publishedAt = now();
            } elseif ($validated['status'] === TrainingModule::STATUS_DRAFT) {
                $publishedAt = null;
            }

            $module->update([
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'short_description' => $validated['short_description'] ?? null,
                'description' => $validated['description'] ?? null,
                'learning_objectives' => $this->parseLineList($validated['learning_objectives_text'] ?? ''),
                'sort_order' => (int) ($validated['sort_order'] ?? $module->sort_order),
                'status' => $validated['status'],
                'published_at' => $publishedAt,
            ]);
        });

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', 'Module updated successfully.');
    }

    /**
     * Toggle draft/published status of a module.
     */
    public function togglePublish(TrainingCourse $course, TrainingModule $module): RedirectResponse
    {
        $this->ensureModuleBelongsToCourse($course, $module);

        $newStatus = $module->isPublished()
            ? TrainingModule::STATUS_DRAFT
            : TrainingModule::STATUS_PUBLISHED;

        $module->update([
            'status' => $newStatus,
            'published_at' => $newStatus === TrainingModule::STATUS_PUBLISHED ? now() : null,
        ]);

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', $newStatus === TrainingModule::STATUS_PUBLISHED ? 'Module published.' : 'Module moved to draft.');
    }

    /**
     * Reorder modules within a course.
     */
    public function reorder(Request $request, TrainingCourse $course): RedirectResponse
    {
        if ($request->filled('order') && is_array($request->input('order'))) {
            $order = array_values(array_map('intval', $request->input('order')));
            $validIds = $course->modules()->pluck('id')->all();

            foreach ($order as $id) {
                abort_unless(in_array($id, $validIds, true), 403);
            }

            DB::transaction(function () use ($course, $order) {
                foreach ($order as $index => $moduleId) {
                    $course->modules()->whereKey($moduleId)->update(['sort_order' => $index + 1]);
                }
            });

            return redirect()
                ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
                ->with('success', 'Modules reordered successfully.');
        }

        $validated = $request->validate([
            'module_id' => ['required', 'integer'],
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $module = $course->modules()->whereKey($validated['module_id'])->firstOrFail();

        DB::transaction(function () use ($course, $module, $validated) {
            $modules = $course->modules()->orderBy('sort_order')->orderBy('id')->get()->values();
            $currentIndex = $modules->search(fn ($item) => $item->id === $module->id);
            $swapIndex = $validated['direction'] === 'up' ? $currentIndex - 1 : $currentIndex + 1;

            if ($currentIndex === false || ! $modules->has($swapIndex)) {
                return;
            }

            $items = $modules->all();
            [$items[$currentIndex], $items[$swapIndex]] = [$items[$swapIndex], $items[$currentIndex]];

            foreach ($items as $index => $item) {
                $item->update(['sort_order' => $index + 1]);
            }
        });

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', 'Modules reordered successfully.');
    }

    /**
     * Delete a module and its lessons.
     */
    public function destroy(TrainingCourse $course, TrainingModule $module): RedirectResponse
    {
        $this->ensureModuleBelongsToCourse($course, $module);
        $module->load('lessons');

        $filesToDelete = $module->lessons
            ->pluck('resource_path')
            ->filter()
            ->values()
            ->all();

        DB::transaction(function () use ($module) {
            $module->delete();
        });

        foreach ($filesToDelete as $filePath) {
            Storage::disk('public')->delete($filePath);
        }

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', "Module \"{$module->title}\" and its lessons were deleted.");
    }

    protected function validateModule(Request $request, TrainingCourse $course, ?TrainingModule $module = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('training_modules', 'slug')
                    ->where(fn ($query) => $query->where('training_course_id', $course->id))
                    ->ignore($module?->id),
            ],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'learning_objectives_text' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::in([TrainingModule::STATUS_DRAFT, TrainingModule::STATUS_PUBLISHED])],
        ]);
    }
}
