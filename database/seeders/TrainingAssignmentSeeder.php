<?php

namespace Database\Seeders;

use App\Models\TrainingAssignment;
use App\Models\TrainingCourse;
use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TrainingAssignmentSeeder extends Seeder
{
    /**
     * Seed 18 structured practical assignments (Beginner, Intermediate, Advanced)
     * across all 6 core technology courses idempotently.
     */
    public function run(): void
    {
        $catalog = $this->assignmentsCatalog();

        DB::transaction(function () use ($catalog) {
            foreach ($catalog as $courseSlug => $assignments) {
                $course = TrainingCourse::where('slug', $courseSlug)->first();
                if (! $course) {
                    continue;
                }

                foreach ($assignments as $index => $item) {
                    $module = ! empty($item['module_slug'])
                        ? TrainingModule::where('training_course_id', $course->id)
                            ->where('slug', $item['module_slug'])
                            ->first()
                        : null;

                    $lesson = ($module && ! empty($item['lesson_slug']))
                        ? TrainingLesson::where('training_module_id', $module->id)
                            ->where('slug', $item['lesson_slug'])
                            ->first()
                        : null;

                    $shouldPublish = $course->isPublished()
                        && (! $module || $module->isPublished())
                        && (! $lesson || $lesson->isPublished());

                    $status = $shouldPublish
                        ? TrainingAssignment::STATUS_PUBLISHED
                        : TrainingAssignment::STATUS_DRAFT;

                    TrainingAssignment::firstOrCreate(
                        [
                            'training_course_id' => $course->id,
                            'slug' => $item['slug'],
                        ],
                        [
                            'training_module_id' => $module?->id,
                            'training_lesson_id' => $lesson?->id,
                            'title' => $item['title'],
                            'short_description' => $item['short_description'],
                            'instructions' => $item['instructions'],
                            'assignment_type' => $item['assignment_type'],
                            'max_marks' => 100,
                            'passing_marks' => 50,
                            'estimated_minutes' => $item['estimated_minutes'],
                            'difficulty' => $item['difficulty'],
                            'accepted_submission_types' => $item['accepted_submission_types'],
                            'max_upload_size_kb' => 5120,
                            'max_attempts' => 3,
                            'allow_resubmission' => true,
                            'allow_late_submission' => true,
                            'status' => $status,
                            'published_at' => $status === TrainingAssignment::STATUS_PUBLISHED ? now() : null,
                            'sort_order' => $index + 1,
                        ]
                    );
                }
            }
        });
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function assignmentsCatalog(): array
    {
        return [
            'php' => [
                [
                    'title' => 'Beginner: CLI Expense & Budget Calculator',
                    'slug' => 'php-beginner-cli-expense-calculator',
                    'module_slug' => 'control-flow-and-functions',
                    'lesson_slug' => 'beginner-project-cli-expense-calculator',
                    'assignment_type' => 'practical_task',
                    'difficulty' => 'Beginner',
                    'estimated_minutes' => 45,
                    'accepted_submission_types' => ['code', 'text'],
                    'short_description' => 'Build a type-safe PHP 8 CLI script that categorizes expenses, calculates totals, and classifies budget status.',
                    'instructions' => "Requirements:\n1. Use `declare(strict_types=1);` and typed functions.\n2. Accept an array of expenses (title, category, amount) and a monthly budget.\n3. Skip negative/invalid amounts and group totals by category.\n4. Use a PHP 8 `match` expression to classify budget status (Healthy, Near Limit, Over Budget).\n\nEvaluation Criteria (100 Marks):\n- Strict types & PHP 8 syntax (30)\n- Accurate totals & category grouping (40)\n- Clean edge-case handling & readable output (30)",
                ],
                [
                    'title' => 'Intermediate: PDO Task & Inventory Repository',
                    'slug' => 'php-intermediate-pdo-task-repository',
                    'module_slug' => 'mysql-pdo-and-intermediate-project',
                    'lesson_slug' => 'intermediate-project-pdo-repository',
                    'assignment_type' => 'coding_task',
                    'difficulty' => 'Intermediate',
                    'estimated_minutes' => 90,
                    'accepted_submission_types' => ['code', 'file'],
                    'short_description' => 'Implement a SQL-injection-proof PDO Repository supporting CRUD, status filtering, and atomic transactions.',
                    'instructions' => "Requirements:\n1. Configure PDO with `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, and `EMULATE_PREPARES => false`.\n2. Implement `TaskRepository` with `create()`, `findByStatus()`, `markCompleted()`, and `delete()`.\n3. Use named prepared statements for all queries and an allowlist for status filtering.\n4. Wrap multi-step status updates in a PDO transaction.\n\nEvaluation Criteria (100 Marks):\n- Secure PDO configuration & prepared statements (40)\n- Transaction handling & domain exceptions (30)\n- Clean OOP structure & type safety (30)",
                ],
                [
                    'title' => 'Advanced: PHP 8 REST API Microservice Capstone',
                    'slug' => 'php-advanced-rest-api-capstone',
                    'module_slug' => 'production-capstone-project',
                    'lesson_slug' => 'capstone-production-deployment-checklist',
                    'assignment_type' => 'project',
                    'difficulty' => 'Advanced',
                    'estimated_minutes' => 180,
                    'accepted_submission_types' => ['file', 'text_file'],
                    'short_description' => 'Architect and deliver a PSR-4 PHP 8 REST API with bearer token auth, DTO validation, and centralized error handling.',
                    'instructions' => "Requirements:\n1. Structure codebase using PSR-4 namespaces (`Domain`, `Infrastructure`, `Http`).\n2. Implement SHA-256 bearer token verification using `hash_equals()`.\n3. Validate JSON payloads into `readonly` DTOs and return RFC-compliant JSON status codes (200/201/401/422/500).\n4. Include PHPUnit tests covering auth failure, validation failure, and happy path.\n\nEvaluation Criteria (100 Marks):\n- Layered architecture & DI (30)\n- Security & validation (35)\n- Automated tests & documentation (35)",
                ],
            ],
            'javascript' => [
                [
                    'title' => 'Beginner: Interactive Expense Tracker State Engine',
                    'slug' => 'js-beginner-expense-tracker',
                    'module_slug' => 'js-functions-arrays-and-project',
                    'lesson_slug' => 'js-beginner-project-expense-tracker',
                    'assignment_type' => 'practical_task',
                    'difficulty' => 'Beginner',
                    'estimated_minutes' => 45,
                    'accepted_submission_types' => ['code', 'text'],
                    'short_description' => 'Build pure ES6+ state functions to add, remove, filter, and summarize expenses without mutating arrays.',
                    'instructions' => "Requirements:\n1. Implement `addExpense`, `removeExpense`, `filterByCategory`, and `summarizeByCategory` as pure functions.\n2. Validate that amounts are positive numbers.\n3. Use `map`, `filter`, `reduce`, and spread syntax without mutating input arrays.\n\nEvaluation Criteria (100 Marks):\n- Immutability & ES6+ syntax (35)\n- Accurate category totals & filtering (40)\n- Input validation & clean edge cases (25)",
                ],
                [
                    'title' => 'Intermediate: Debounced Async API Explorer',
                    'slug' => 'js-intermediate-async-api-explorer',
                    'module_slug' => 'js-async-promises-and-project',
                    'lesson_slug' => 'js-intermediate-project-api-explorer',
                    'assignment_type' => 'coding_task',
                    'difficulty' => 'Intermediate',
                    'estimated_minutes' => 90,
                    'accepted_submission_types' => ['code', 'file'],
                    'short_description' => 'Implement a debounced Fetch search client with AbortController cancellation and loading/error states.',
                    'instructions' => "Requirements:\n1. Write a `debounce(fn, delay)` utility.\n2. Wrap `fetch()` in a helper that checks `response.ok` and throws structured `ApiError` instances.\n3. Cancel superseded requests with `AbortController` and ignore `AbortError` in UI state.\n4. Render results safely using `createElement` and `textContent` (no `innerHTML`).\n\nEvaluation Criteria (100 Marks):\n- Debouncing & AbortController cancellation (40)\n- Error handling & loading state (30)\n- XSS-safe DOM updates (30)",
                ],
                [
                    'title' => 'Advanced: Offline-Resilient Study Planner SPA Module',
                    'slug' => 'js-advanced-study-planner-capstone',
                    'module_slug' => 'js-production-capstone-project',
                    'lesson_slug' => 'js-capstone-testing-and-bundling',
                    'assignment_type' => 'project',
                    'difficulty' => 'Advanced',
                    'estimated_minutes' => 180,
                    'accepted_submission_types' => ['file', 'text_file'],
                    'short_description' => 'Build a modular ES6+ Study Planner with Pub/Sub store, optimistic updates + rollback, and localStorage persistence.',
                    'instructions' => "Requirements:\n1. Organize code into ES Modules (`store.js`, `storage.js`, `ui.js`).\n2. Implement `createPlannerStore` with `subscribe()` cleanup and guarded `localStorage` JSON persistence.\n3. Implement optimistic task toggling with snapshot rollback on simulated API failure.\n4. Ensure keyboard accessibility and `aria-live` status announcements.\n\nEvaluation Criteria (100 Marks):\n- Modular ES architecture & store design (35)\n- Optimistic rollback & error resilience (35)\n- Accessibility & clean DOM rendering (30)",
                ],
            ],
            'vue-js' => [
                [
                    'title' => 'Beginner: Interactive Vue 3 Task Board',
                    'slug' => 'vue-beginner-task-board',
                    'module_slug' => 'vue3-directives-forms-and-project',
                    'lesson_slug' => 'vue3-beginner-project-task-board',
                    'assignment_type' => 'practical_task',
                    'difficulty' => 'Beginner',
                    'estimated_minutes' => 45,
                    'accepted_submission_types' => ['code', 'text'],
                    'short_description' => 'Build a TaskBoard.vue SFC using <script setup>, ref, computed filters, v-for with :key, and v-model.',
                    'instructions' => "Requirements:\n1. Use `<script setup>` with `ref` and `computed`.\n2. Support adding tasks (`v-model.trim`), toggling completion, deleting by ID, and filtering (All/Pending/Done).\n3. Display live completion statistics and use unique `:key` bindings.\n\nEvaluation Criteria (100 Marks):\n- Idiomatic `<script setup>` & Composition API (35)\n- Reactive filtering & stats via `computed` (35)\n- Clean template directives & `:key` usage (30)",
                ],
                [
                    'title' => 'Intermediate: Multi-Page Course Catalog with Vue Router & Composables',
                    'slug' => 'vue-intermediate-course-catalog',
                    'module_slug' => 'vue3-composables-router-and-project',
                    'lesson_slug' => 'vue3-intermediate-project-course-catalog',
                    'assignment_type' => 'coding_task',
                    'difficulty' => 'Intermediate',
                    'estimated_minutes' => 90,
                    'accepted_submission_types' => ['code', 'file'],
                    'short_description' => 'Create a lazy-loaded Vue Router 4 Course Catalog syncing filters to URL query params and using a useFetch composable.',
                    'instructions' => "Requirements:\n1. Implement a reusable `useFetch(url)` composable with `AbortController` cleanup.\n2. Configure lazy-loaded `/courses` and `/courses/:slug` routes in Vue Router 4.\n3. Sync search/technology filters with `route.query` so Back/Forward and reloads preserve state.\n\nEvaluation Criteria (100 Marks):\n- Composable design & cleanup (35)\n- Vue Router 4 params & query sync (35)\n- Component composition & props/emits (30)",
                ],
                [
                    'title' => 'Advanced: Vue 3 Learning Portal Shell with Pinia & Guards',
                    'slug' => 'vue-advanced-learning-portal-capstone',
                    'module_slug' => 'vue3-production-capstone-project',
                    'lesson_slug' => 'vue3-capstone-production-audit',
                    'assignment_type' => 'project',
                    'difficulty' => 'Advanced',
                    'estimated_minutes' => 180,
                    'accepted_submission_types' => ['file', 'text_file'],
                    'short_description' => 'Architect a feature-based Vue 3 SPA shell with Pinia setup stores, route auth guards, and ErrorBoundary recovery.',
                    'instructions' => "Requirements:\n1. Organize features under `src/features/` with Pinia setup stores (`useAuthStore`, `useEnrollmentStore`) and `storeToRefs()`.\n2. Protect routes using `router.beforeEach` and `meta: { requiresAuth, role }`.\n3. Wrap `<RouterView />` in an `ErrorBoundary.vue` using `onErrorCaptured` with Retry recovery.\n4. Include Vitest tests for store actions and zero runtime console warnings.\n\nEvaluation Criteria (100 Marks):\n- Feature architecture & Pinia stores (35)\n- Router guards & error boundary (35)\n- Performance & test coverage (30)",
                ],
            ],
            'next-js' => [
                [
                    'title' => 'Beginner: Developer Portfolio & Blog with App Router',
                    'slug' => 'nextjs-beginner-portfolio-blog',
                    'module_slug' => 'nextjs-server-client-and-project',
                    'lesson_slug' => 'nextjs-beginner-project-portfolio',
                    'assignment_type' => 'practical_task',
                    'difficulty' => 'Beginner',
                    'estimated_minutes' => 60,
                    'accepted_submission_types' => ['code', 'text'],
                    'short_description' => 'Build a multi-page Portfolio & Blog with Server Components, dynamic [slug] routes, generateMetadata, and notFound().',
                    'instructions' => "Requirements:\n1. Keep pages as Server Components and isolate interactive category filtering into a small `'use client'` leaf.\n2. Implement `/blog/[slug]/page.tsx` with `await params`, `generateMetadata()`, and `notFound()`.\n3. Use `next/link` and shared root `layout.tsx`.\n\nEvaluation Criteria (100 Marks):\n- App Router structure & Server/Client boundary (40)\n- Dynamic `[slug]` & Metadata API (35)\n- Clean semantic JSX & 404 handling (25)",
                ],
                [
                    'title' => 'Intermediate: Full-Stack Issue Tracker with Server Actions',
                    'slug' => 'nextjs-intermediate-issue-tracker',
                    'module_slug' => 'nextjs-forms-server-actions-and-project',
                    'lesson_slug' => 'nextjs-intermediate-project-issue-tracker',
                    'assignment_type' => 'coding_task',
                    'difficulty' => 'Intermediate',
                    'estimated_minutes' => 105,
                    'accepted_submission_types' => ['code', 'file'],
                    'short_description' => 'Implement an Issue Tracker using searchParams filtering, Server Actions, useActionState, and revalidatePath().',
                    'instructions' => "Requirements:\n1. Read `await searchParams` in `app/issues/page.tsx` to filter issues.\n2. Implement `'use server'` `createIssueAction` with validation returning field errors.\n3. Bind the form with `useActionState` to disable submit while pending and display inline errors.\n4. Call `revalidatePath('/issues')` after mutations.\n\nEvaluation Criteria (100 Marks):\n- Server Action validation & revalidation (40)\n- `useActionState` pending & error UX (35)\n- Clean RSC data flow (25)",
                ],
                [
                    'title' => 'Advanced: Next.js SaaS Portal with DAL, Middleware & Streaming',
                    'slug' => 'nextjs-advanced-saas-portal-capstone',
                    'module_slug' => 'nextjs-production-capstone-project',
                    'lesson_slug' => 'nextjs-capstone-deployment-audit',
                    'assignment_type' => 'project',
                    'difficulty' => 'Advanced',
                    'estimated_minutes' => 180,
                    'accepted_submission_types' => ['file', 'text_file'],
                    'short_description' => 'Build a production-hardened SaaS portal module with server-only DAL, middleware, Suspense streaming, and security headers.',
                    'instructions' => "Requirements:\n1. Separate `(public)` and `(portal)` route groups.\n2. Implement a `server-only` DAL with `verifySession()` and minimal DTO projection.\n3. Add `middleware.ts` route protection, `<Suspense>` streaming panels, `error.tsx` recovery, and security headers in `next.config.mjs`.\n4. Verify `npm run build` succeeds with zero errors.\n\nEvaluation Criteria (100 Marks):\n- Security & DAL isolation (40)\n- Streaming & error boundaries (30)\n- Build optimization & deployment readiness (30)",
                ],
            ],
            'html' => [
                [
                    'title' => 'Beginner: Semantic HTML5 Resume & Technical Article',
                    'slug' => 'html-beginner-semantic-resume',
                    'module_slug' => 'html5-semantics-links-and-project',
                    'lesson_slug' => 'html5-beginner-project-semantic-page',
                    'assignment_type' => 'practical_task',
                    'difficulty' => 'Beginner',
                    'estimated_minutes' => 45,
                    'accepted_submission_types' => ['code', 'file'],
                    'short_description' => 'Author a W3C-valid semantic HTML5 Resume & Article page using landmarks, sequential headings, lists, and <time>.',
                    'instructions' => "Requirements:\n1. Include valid HTML5 doctype, `lang=\"en\"`, charset, and viewport.\n2. Use `<header>`, `<nav>`, `<main>`, `<article>`, `<aside>`, and `<footer>`.\n3. Maintain one `<h1>` and sequential `<h2>`/`<h3>` levels with zero skipped headings.\n4. Use `<time datetime=\"...\">`, `<dl>`, and descriptive `<a>` links.\n\nEvaluation Criteria (100 Marks):\n- Semantic landmarks & valid HTML5 (40)\n- Heading outline & inline semantics (35)\n- Accessibility & clean structure (25)",
                ],
                [
                    'title' => 'Intermediate: Accessible SaaS Onboarding Form & Plan Table',
                    'slug' => 'html-intermediate-onboarding-form',
                    'module_slug' => 'html5-tables-and-intermediate-project',
                    'lesson_slug' => 'html5-intermediate-project-onboarding-form',
                    'assignment_type' => 'coding_task',
                    'difficulty' => 'Intermediate',
                    'estimated_minutes' => 75,
                    'accepted_submission_types' => ['code', 'file'],
                    'short_description' => 'Build an accessible multi-fieldset onboarding form with autocomplete, constraint validation, and a semantic comparison table.',
                    'instructions' => "Requirements:\n1. Group inputs in `<fieldset>` + `<legend>` and pair every control with `<label for>`.\n2. Include `autocomplete` tokens (`name`, `email`, `organization`), `required`, and `aria-describedby` error hints.\n3. Build a Plan Comparison `<table>` with `<caption>`, `<thead>`, `<th scope=\"col\">`, and `<th scope=\"row\">`.\n\nEvaluation Criteria (100 Marks):\n- Form labeling & fieldsets (40)\n- Validation & autocomplete attributes (30)\n- Accessible table markup (30)",
                ],
                [
                    'title' => 'Advanced: WCAG-Compliant & SEO-Ready Course Landing Page',
                    'slug' => 'html-advanced-seo-a11y-capstone',
                    'module_slug' => 'html5-production-capstone-project',
                    'lesson_slug' => 'html5-capstone-seo-and-audit',
                    'assignment_type' => 'project',
                    'difficulty' => 'Advanced',
                    'estimated_minutes' => 150,
                    'accepted_submission_types' => ['file', 'text_file'],
                    'short_description' => 'Deliver a complete HTML5 Course Landing & Enrollment page with skip links, <details>/<dialog>, OpenGraph, and Schema.org JSON-LD.',
                    'instructions' => "Requirements:\n1. Include skip link to `#main-content`, unique IDs, `<picture>` with `fetchpriority=\"high\"`, and `<details>` curriculum.\n2. Add an accessible enrollment `<form>` and native `<dialog>` confirmation modal.\n3. Include `<link rel=\"canonical\">`, OpenGraph metadata, and Schema.org `Course` JSON-LD.\n\nEvaluation Criteria (100 Marks):\n- WCAG 2.2 AA & keyboard semantics (40)\n- Technical SEO & JSON-LD accuracy (35)\n- W3C validation cleanliness (25)",
                ],
            ],
            'css' => [
                [
                    'title' => 'Beginner: Editorial Article & Pricing Card',
                    'slug' => 'css-beginner-editorial-pricing-card',
                    'module_slug' => 'css3-box-model-typography-and-project',
                    'lesson_slug' => 'css3-beginner-project-editorial-card',
                    'assignment_type' => 'practical_task',
                    'difficulty' => 'Beginner',
                    'estimated_minutes' => 45,
                    'accepted_submission_types' => ['code', 'file'],
                    'short_description' => 'Style a crisp Editorial Article & Pricing Card using border-box, clamp() fluid typography, 65ch prose, and :focus-visible.',
                    'instructions' => "Requirements:\n1. Apply `box-sizing: border-box` reset and responsive image defaults.\n2. Use `clamp()` with `rem + vw` for headings and `max-width: 65ch` for article paragraphs.\n3. Style a pricing card (`max-width: 24rem`, `width: 100%`) and CTA button with `:hover` and `:focus-visible`.\n\nEvaluation Criteria (100 Marks):\n- Box model & zero 320px overflow (35)\n- Fluid typography & contrast (35)\n- Interactive focus & hover states (30)",
                ],
                [
                    'title' => 'Intermediate: Responsive SaaS Dashboard Shell',
                    'slug' => 'css-intermediate-dashboard-shell',
                    'module_slug' => 'css3-grid-and-intermediate-project',
                    'lesson_slug' => 'css3-intermediate-project-dashboard-shell',
                    'assignment_type' => 'coding_task',
                    'difficulty' => 'Intermediate',
                    'estimated_minutes' => 90,
                    'accepted_submission_types' => ['code', 'file'],
                    'short_description' => 'Build a Responsive SaaS Dashboard Shell using CSS Grid, Flexbox topbar, auto-fit KPI cards, and scrollable tables.',
                    'instructions' => "Requirements:\n1. Create a mobile-first Grid shell stacking below `992px` and showing sidebar + `minmax(0, 1fr)` main above `992px`.\n2. Build a Flexbox sticky topbar (`overflow-x: clip` on ancestors).\n3. Build KPI cards using `repeat(auto-fit, minmax(min(100%, 220px), 1fr))`.\n4. Verify zero horizontal overflow from 320px to 1440px.\n\nEvaluation Criteria (100 Marks):\n- Grid & Flexbox architecture (40)\n- Overflow & sticky header handling (35)\n- Cross-breakpoint responsiveness (25)",
                ],
                [
                    'title' => 'Advanced: Layered CSS Design System & Adaptive Component Library',
                    'slug' => 'css-advanced-design-system-capstone',
                    'module_slug' => 'css3-architecture-and-capstone',
                    'lesson_slug' => 'css3-capstone-production-audit',
                    'assignment_type' => 'project',
                    'difficulty' => 'Advanced',
                    'estimated_minutes' => 180,
                    'accepted_submission_types' => ['file', 'text_file'],
                    'short_description' => 'Architect a @layer-ordered CSS design system with semantic tokens, dark mode, @container cards, and reduced-motion-safe animations.',
                    'instructions' => "Requirements:\n1. Organize styles into `@layer reset, base, components, utilities;` with semantic `:root` and `[data-theme=\"dark\"]` tokens.\n2. Implement `@container`-adaptive course cards and `color-mix()` status badges.\n3. Add GPU-composited `transform`/`opacity` drawer transitions and `@media (prefers-reduced-motion: reduce)`.\n4. Use logical properties (`margin-inline`, `padding-block`) and `content-visibility: auto`.\n\nEvaluation Criteria (100 Marks):\n- Cascade layers & token system (35)\n- Container queries & modern CSS (35)\n- Animation performance & accessibility (30)",
                ],
            ],
        ];
    }
}
