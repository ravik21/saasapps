<?php

namespace Database\Seeders;

use App\Models\TrainingCourse;
use Illuminate\Database\Seeder;

class TrainingCourseSeeder extends Seeder
{
    /**
     * Seed initial technology courses idempotently without creating duplicates.
     */
    public function run(): void
    {
        $courses = [
            [
                'title' => 'PHP',
                'slug' => 'php',
                'technology' => 'PHP',
                'short_description' => 'Server-side web development fundamentals, OOP, and database connectivity with PHP.',
                'difficulty' => 'Beginner',
                'duration_minutes' => 480,
                'sort_order' => 1,
            ],
            [
                'title' => 'JavaScript',
                'slug' => 'javascript',
                'technology' => 'JavaScript',
                'short_description' => 'Modern ES6+ JavaScript programming, DOM manipulation, and asynchronous patterns.',
                'difficulty' => 'Beginner',
                'duration_minutes' => 420,
                'sort_order' => 2,
            ],
            [
                'title' => 'Vue.js',
                'slug' => 'vue-js',
                'technology' => 'Vue.js',
                'short_description' => 'Reactive component architecture, state management, and single-page applications with Vue.js.',
                'difficulty' => 'Intermediate',
                'duration_minutes' => 360,
                'sort_order' => 3,
            ],
            [
                'title' => 'Next.js',
                'slug' => 'next-js',
                'technology' => 'Next.js',
                'short_description' => 'Full-stack React applications with routing, server rendering, and API endpoints.',
                'difficulty' => 'Intermediate',
                'duration_minutes' => 420,
                'sort_order' => 4,
            ],
            [
                'title' => 'HTML',
                'slug' => 'html',
                'technology' => 'HTML',
                'short_description' => 'Semantic markup, accessible document structure, forms, and modern HTML5 standards.',
                'difficulty' => 'Beginner',
                'duration_minutes' => 180,
                'sort_order' => 5,
            ],
            [
                'title' => 'CSS',
                'slug' => 'css',
                'technology' => 'CSS',
                'short_description' => 'Responsive layouts with Flexbox and Grid, typography, and modern styling architecture.',
                'difficulty' => 'Beginner',
                'duration_minutes' => 240,
                'sort_order' => 6,
            ],
        ];

        foreach ($courses as $course) {
            TrainingCourse::firstOrCreate(
                ['slug' => $course['slug']],
                array_merge($course, ['status' => TrainingCourse::STATUS_DRAFT])
            );
        }
    }
}
