<?php

namespace Database\Seeders;

use App\Models\TrainingAssignment;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use App\Models\TrainingQuiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PhpCourseContentSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $course = TrainingCourse::updateOrCreate(
                ['slug' => 'php'],
                [
                    'title' => 'PHP',
                    'technology' => 'PHP',
                    'short_description' => 'Master server-side web development with PHP 8: syntax, control flow, functions, arrays, OOP, and PDO database connectivity.',
                    'description' => "This structured PHP course takes you from core language fundamentals to object-oriented programming and secure database access with PDO.\n\nEach module combines concise explanations, runnable PHP 8 code examples, a hands-on coding assignment, and an assessment quiz.",
                    'difficulty' => 'Beginner',
                    'duration_minutes' => 325,
                    'learning_objectives' => [
                        'Write clean, type-safe PHP 8 scripts and functions',
                        'Work effectively with indexed, associative, and multidimensional arrays',
                        'Design reusable classes using OOP principles and namespaces',
                        'Query MySQL securely using PDO and prepared statements',
                    ],
                    'prerequisites' => [
                        'Basic familiarity with HTML and how web browsers communicate with servers',
                        'PHP 8.2+ installed locally for hands-on practice',
                    ],
                    'sort_order' => 1,
                    'status' => TrainingCourse::STATUS_PUBLISHED,
                    'published_at' => now(),
                ]
            );

            $curriculum = [
                [
                    'title' => 'Introduction to PHP',
                    'slug' => 'introduction-to-php',
                    'short_description' => 'Understand how PHP runs on the server and write your first PHP 8 script.',
                    'lessons' => [
                        [
                            'title' => 'What is PHP & How It Works',
                            'slug' => 'what-is-php-and-how-it-works',
                            'duration_minutes' => 15,
                            'short_description' => 'Overview of server-side execution and the request-response lifecycle.',
                            'content' => [
                                ['type' => 'heading', 'text' => 'Server-Side Execution'],
                                ['type' => 'paragraph', 'text' => 'PHP (Hypertext Preprocessor) executes on the web server before any HTML is sent to the browser. Unlike client-side JavaScript, the browser only receives the generated output.'],
                                ['type' => 'bullet_list', 'items' => [
                                    'Client sends an HTTP request to the web server',
                                    'PHP interpreter executes the .php script',
                                    'Server returns the rendered HTML or JSON response',
                                ]],
                            ],
                        ],
                        [
                            'title' => 'PHP Syntax, Tags & Your First Script',
                            'slug' => 'php-syntax-tags-and-first-script',
                            'duration_minutes' => 20,
                            'short_description' => 'Learn opening PHP tags, statements, semicolons, and echo output.',
                            'content' => [
                                ['type' => 'heading', 'text' => 'Writing Your First PHP Script'],
                                ['type' => 'paragraph', 'text' => 'Every PHP script begins with <?php and ends statements with a semicolon (;).'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\n\$greeting = 'Welcome to SaaSApps PHP Training!';\necho \$greeting . PHP_EOL;"],
                            ],
                        ],
                        [
                            'title' => 'Comments, Output & Basic Configuration',
                            'slug' => 'comments-output-and-configuration',
                            'duration_minutes' => 15,
                            'short_description' => 'Single-line, multi-line comments, var_dump, and error reporting.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'Use // for single-line comments, /* ... */ for multi-line comments, and var_dump() during local debugging to inspect types and values.'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\n// Single-line comment\n\$version = 8.3;\nvar_dump(\$version);"],
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Variables, Data Types & Control Flow',
                    'slug' => 'variables-data-types-control-flow',
                    'short_description' => 'Work with scalar types, operators, conditionals, match expressions, and loops.',
                    'lessons' => [
                        [
                            'title' => 'Variables, Constants & Scalar Data Types',
                            'slug' => 'variables-constants-and-scalar-types',
                            'duration_minutes' => 25,
                            'short_description' => 'Strings, integers, floats, booleans, null, and const declarations.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'PHP variables start with a $ sign and are dynamically typed. PHP 8 supports int, float, string, bool, array, object, and null.'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\nconst MAX_ATTEMPTS = 3;\n\$name = 'SaaSApps';\n\$hours = 6;\n\$isActive = true;"],
                            ],
                        ],
                        [
                            'title' => 'Operators & Conditional Statements (if / match)',
                            'slug' => 'operators-and-conditionals',
                            'duration_minutes' => 25,
                            'short_description' => 'Strict comparisons (===), logical operators, if/elseif/else, and PHP 8 match.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'Always prefer strict comparison (=== and !==) to avoid unexpected type juggling bugs. PHP 8 also provides the match expression for concise value mapping.'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\n\$score = 85;\n\$grade = match (true) {\n    \$score >= 90 => 'A',\n    \$score >= 75 => 'B',\n    default => 'C',\n};\necho \$grade;"],
                            ],
                        ],
                        [
                            'title' => 'Loops (for, foreach, while)',
                            'slug' => 'loops-in-php',
                            'duration_minutes' => 25,
                            'short_description' => 'Iterate over ranges and collections cleanly with foreach and for.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'Use foreach for iterating arrays and collections, and for/while when working with numeric counters or conditions.'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\n\$topics = ['Syntax', 'Arrays', 'OOP'];\nforeach (\$topics as \$index => \$topic) {\n    echo (\$index + 1) . \". {\$topic}\\n\";\n}"],
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Functions & Arrays',
                    'slug' => 'functions-and-arrays',
                    'short_description' => 'Write reusable typed functions and manipulate arrays with built-in helpers.',
                    'lessons' => [
                        [
                            'title' => 'Defining Functions, Type Hints & Return Types',
                            'slug' => 'functions-type-hints-and-return-types',
                            'duration_minutes' => 30,
                            'short_description' => 'Parameters, default values, union types, and strict return types.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'Type-hinting parameters and return types makes your PHP code self-documenting and catches bugs early.'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\nfunction calculatePercentage(int \$completed, int \$total): float\n{\n    if (\$total === 0) {\n        return 0.0;\n    }\n    return round((\$completed / \$total) * 100, 2);\n}"],
                            ],
                        ],
                        [
                            'title' => 'Indexed & Associative Arrays',
                            'slug' => 'indexed-and-associative-arrays',
                            'duration_minutes' => 30,
                            'short_description' => 'Creating, accessing, and destructuring key-value arrays.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'PHP arrays are ordered maps that support both integer keys (lists) and string keys (dictionaries).'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\n\$course = [\n    'title' => 'PHP',\n    'level' => 'Beginner',\n    'modules' => 4,\n];\necho \$course['title'];"],
                            ],
                        ],
                        [
                            'title' => 'Essential Array Functions (array_map, array_filter)',
                            'slug' => 'essential-array-functions',
                            'duration_minutes' => 30,
                            'short_description' => 'Transform and filter datasets functionally without manual loops.',
                            'content' => [
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\n\$scores = [45, 78, 92, 61];\n\$passing = array_filter(\$scores, fn (int \$s) => \$s >= 60);\nprint_r(\$passing);"],
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Object-Oriented PHP & PDO',
                    'slug' => 'object-oriented-php-and-pdo',
                    'short_description' => 'Structure maintainable applications with classes, interfaces, and PDO.',
                    'lessons' => [
                        [
                            'title' => 'Classes, Objects, Properties & Methods',
                            'slug' => 'classes-objects-properties-methods',
                            'duration_minutes' => 35,
                            'short_description' => 'Constructor property promotion, visibility, and encapsulation.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'PHP 8 constructor property promotion lets you declare and initialize properties directly in __construct().'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\nclass Trainee\n{\n    public function __construct(\n        public readonly string \$name,\n        public readonly string \$email,\n    ) {}\n}"],
                            ],
                        ],
                        [
                            'title' => 'Inheritance, Interfaces & Namespaces',
                            'slug' => 'inheritance-interfaces-and-namespaces',
                            'duration_minutes' => 35,
                            'short_description' => 'Organize code with PSR-4 namespaces and contracts.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'Interfaces define contracts that classes must implement, while namespaces prevent class name collisions across packages.'],
                            ],
                        ],
                        [
                            'title' => 'Safe Database Queries with PDO & Prepared Statements',
                            'slug' => 'pdo-and-prepared-statements',
                            'duration_minutes' => 40,
                            'short_description' => 'Prevent SQL injection using parameterized PDO queries.',
                            'content' => [
                                ['type' => 'paragraph', 'text' => 'Never concatenate user input into SQL strings. Always bind parameters via PDO prepared statements.'],
                                ['type' => 'code', 'language' => 'php', 'code' => "<?php\n\n\$stmt = \$pdo->prepare('SELECT id, name FROM users WHERE email = :email');\n\$stmt->execute(['email' => \$email]);\n\$user = \$stmt->fetch();"],
                            ],
                        ],
                    ],
                ],
            ];

            $moduleOrder = 1;
            $moduleModels = [];
            foreach ($curriculum as $modData) {
                $module = TrainingModule::updateOrCreate(
                    ['training_course_id' => $course->id, 'slug' => $modData['slug']],
                    [
                        'title' => $modData['title'],
                        'short_description' => $modData['short_description'],
                        'sort_order' => $moduleOrder++,
                        'status' => TrainingModule::STATUS_PUBLISHED,
                        'published_at' => now(),
                    ]
                );
                $moduleModels[$modData['slug']] = $module;

                $lessonOrder = 1;
                foreach ($modData['lessons'] as $lessonData) {
                    TrainingLesson::updateOrCreate(
                        ['training_module_id' => $module->id, 'slug' => $lessonData['slug']],
                        [
                            'title' => $lessonData['title'],
                            'short_description' => $lessonData['short_description'],
                            'lesson_type' => 'article',
                            'content' => $lessonData['content'],
                            'duration_minutes' => $lessonData['duration_minutes'],
                            'sort_order' => $lessonOrder++,
                            'status' => TrainingLesson::STATUS_PUBLISHED,
                            'published_at' => now(),
                        ]
                    );
                }
            }

            // Practical Assignment attached to Module 3
            TrainingAssignment::updateOrCreate(
                ['training_course_id' => $course->id, 'slug' => 'php-grade-calculator-task'],
                [
                    'training_module_id' => $moduleModels['functions-and-arrays']->id,
                    'title' => 'Build a PHP Student Grade Calculator',
                    'short_description' => 'Write a PHP function that processes an array of scores and returns letter grades and average percentage.',
                    'instructions' => "Create a PHP script with a typed function `evaluateGrades(array \$scores): array` that:\n1. Calculates the average score.\n2. Filters passing scores (>= 60).\n3. Returns an associative array with `average`, `passing_count`, and `grade` (A/B/C).\n\nSubmit your PHP code or a brief explanation.",
                    'assignment_type' => 'coding_task',
                    'max_marks' => 100,
                    'passing_marks' => 60,
                    'due_date' => now()->addDays(14),
                    'estimated_minutes' => 45,
                    'difficulty' => 'Beginner',
                    'accepted_submission_types' => ['code', 'text', 'text_file'],
                    'max_attempts' => 3,
                    'allow_resubmission' => true,
                    'allow_late_submission' => true,
                    'status' => TrainingAssignment::STATUS_PUBLISHED,
                    'published_at' => now(),
                    'sort_order' => 1,
                ]
            );

            // Quiz attached to PHP Course
            $quiz = TrainingQuiz::updateOrCreate(
                ['training_course_id' => $course->id, 'slug' => 'php-fundamentals-assessment'],
                [
                    'title' => 'PHP Fundamentals Assessment',
                    'description' => 'Test your understanding of PHP 8 syntax, strict comparisons, arrays, and PDO security.',
                    'time_limit_minutes' => 15,
                    'passing_marks' => 6,
                    'max_attempts' => 3,
                    'randomize_questions' => false,
                    'randomize_options' => false,
                    'show_results_after_submission' => true,
                    'show_correct_answers' => true,
                    'status' => TrainingQuiz::STATUS_PUBLISHED,
                    'published_at' => now(),
                    'sort_order' => 1,
                ]
            );

            if ($quiz->questions()->count() === 0) {
                $q1 = $quiz->questions()->create([
                    'question_type' => 'single_choice',
                    'topic' => 'Syntax',
                    'question_text' => 'Which operator checks both value AND data type equality in PHP?',
                    'marks' => 2,
                    'sort_order' => 1,
                ]);
                $q1->options()->createMany([
                    ['option_text' => '===', 'is_correct' => true, 'sort_order' => 1],
                    ['option_text' => '==', 'is_correct' => false, 'sort_order' => 2],
                    ['option_text' => '=', 'is_correct' => false, 'sort_order' => 3],
                ]);

                $q2 = $quiz->questions()->create([
                    'question_type' => 'multiple_choice',
                    'topic' => 'Data Types',
                    'question_text' => 'Which of the following are scalar types in PHP?',
                    'marks' => 3,
                    'partial_marks' => true,
                    'sort_order' => 2,
                ]);
                $q2->options()->createMany([
                    ['option_text' => 'int', 'is_correct' => true, 'sort_order' => 1],
                    ['option_text' => 'string', 'is_correct' => true, 'sort_order' => 2],
                    ['option_text' => 'bool', 'is_correct' => true, 'sort_order' => 3],
                    ['option_text' => 'array', 'is_correct' => false, 'sort_order' => 4],
                ]);

                $quiz->questions()->create([
                    'question_type' => 'true_false',
                    'topic' => 'Security',
                    'question_text' => 'PDO prepared statements protect against SQL injection by separating SQL structure from bound parameter values.',
                    'true_false_answer' => true,
                    'marks' => 2,
                    'sort_order' => 3,
                ]);

                $quiz->questions()->create([
                    'question_type' => 'short_answer',
                    'topic' => 'OOP',
                    'question_text' => 'Explain one benefit of constructor property promotion in PHP 8.',
                    'evaluation_guidance' => 'Reduces boilerplate by declaring and assigning class properties directly in __construct().',
                    'marks' => 3,
                    'sort_order' => 4,
                ]);

                $quiz->recalculateTotalMarks();
            }

            // Assign PHP course to all existing Trainee users who do not already have an active/completed enrollment
            $adminId = User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))->value('id');
            $trainees = User::whereHas('roles', fn ($q) => $q->where('name', 'Trainee'))->get();

            foreach ($trainees as $trainee) {
                $exists = TrainingEnrollment::query()
                    ->where('user_id', $trainee->id)
                    ->where('training_course_id', $course->id)
                    ->whereIn('status', [TrainingEnrollment::STATUS_ACTIVE, TrainingEnrollment::STATUS_COMPLETED])
                    ->exists();

                if (! $exists) {
                    TrainingEnrollment::create([
                        'user_id' => $trainee->id,
                        'training_course_id' => $course->id,
                        'assigned_by' => $adminId,
                        'assigned_at' => now(),
                        'target_completion_date' => now()->addDays(14),
                        'status' => TrainingEnrollment::STATUS_ACTIVE,
                        'notes' => 'Assigned PHP core curriculum.',
                    ]);
                }
            }
        });

        $this->call(TrainingChapterQuizSeeder::class);
    }
}
