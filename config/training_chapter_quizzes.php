<?php

$questionBank = [
    'php' => [
        'introduction-to-php' => [
            'what-is-php-and-how-it-works' => [
                [
                    'key' => 'server-execution',
                    'question' => 'Where does PHP execute before its response reaches the browser?',
                    'options' => [
                        'a' => 'On the web server, which sends the rendered response to the browser.',
                        'b' => 'Inside the browser, which sends the PHP source back to the server.',
                        'c' => 'Only in the database, which returns the finished HTML page.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'PHP is a server-side language: the PHP runtime executes the script and the browser receives its rendered HTML or JSON response.',
                    'evidence' => 'PHP executes on your web server',
                ],
            ],
            'php-syntax-tags-and-first-script' => [
                [
                    'key' => 'omit-closing-tag',
                    'question' => 'Why should a pure PHP class file normally omit the closing `?>` tag?',
                    'options' => [
                        'a' => 'It prevents trailing whitespace from interfering with HTTP headers or JSON output.',
                        'b' => 'It allows PHP to infer missing semicolons at the end of statements.',
                        'c' => 'It makes every variable in the file strictly typed automatically.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter warns that whitespace after a closing tag can corrupt headers or JSON output; omitting the tag avoids that source of accidental output.',
                    'evidence' => 'omit the closing `?>` tag so accidental trailing whitespace cannot corrupt HTTP headers or JSON output',
                ],
            ],
            'variables-constants-and-scalar-types' => [
                [
                    'key' => 'constant-reassignment',
                    'question' => 'What happens if code tries to reassign a value declared with `const`?',
                    'options' => [
                        'a' => 'The constant cannot be reassigned at runtime.',
                        'b' => 'The constant changes only inside the current function.',
                        'c' => 'The constant changes after PHP converts it to a string.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson states that constants declared with `const` cannot be reassigned at runtime, making them suitable for fixed configuration values and status codes.',
                    'evidence' => 'Constants declared with `const` cannot be reassigned at runtime',
                ],
            ],
            'operators-and-strict-comparisons' => [
                [
                    'key' => 'strict-type-comparison',
                    'question' => 'What does `10 === "10"` evaluate to in PHP?',
                    'options' => [
                        'a' => '`false`, because strict equality checks both value and type.',
                        'b' => '`true`, because both operands represent the number ten.',
                        'c' => '`true`, because `===` converts strings to integers before comparing.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The operands have equivalent-looking values but different types. The chapter explains that `===` checks both, unlike loose `==`.',
                    'evidence' => 'Strict equality (`===`) checks both value and type',
                ],
            ],
        ],
        'functions-and-arrays' => [
            'functions-type-hints-and-return-types' => [
                [
                    'key' => 'type-hint-purpose',
                    'question' => 'According to this chapter, what is a benefit of parameter and return type declarations?',
                    'options' => [
                        'a' => 'They make functions self-documenting and help catch bugs early.',
                        'b' => 'They automatically cache each function result.',
                        'c' => 'They remove the need for a function to return a value.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter says that type-hinting parameters and return types documents the function contract and catches bugs early.',
                    'evidence' => 'Type-hinting parameters and return types makes your PHP code self-documenting and catches bugs early',
                ],
            ],
            'indexed-and-associative-arrays' => [
                [
                    'key' => 'array-key-types',
                    'question' => 'Which key types distinguish the two array forms described in this chapter?',
                    'options' => [
                        'a' => 'Integer keys for lists and string keys for dictionaries.',
                        'b' => 'Boolean keys for lists and floating-point keys for dictionaries.',
                        'c' => 'Object keys for lists and resource keys for dictionaries.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson describes PHP arrays as ordered maps that support integer keys for lists and string keys for dictionaries.',
                    'evidence' => 'integer keys (lists) and string keys (dictionaries)',
                ],
            ],
            'essential-array-functions' => [
                [
                    'key' => 'functional-array-work',
                    'question' => 'What is the stated purpose of using `array_map()` and `array_filter()` in this chapter?',
                    'options' => [
                        'a' => 'Transform and filter datasets functionally without manual loops.',
                        'b' => 'Persist array values to a database without a query.',
                        'c' => 'Sort every array in place by its keys.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter description specifically focuses on transforming and filtering datasets with functional array helpers rather than manual loops.',
                    'evidence' => 'Transform and filter datasets functionally without manual loops',
                ],
            ],
        ],
        'control-flow-and-functions' => [
            'conditionals-and-match-expressions' => [
                [
                    'key' => 'match-expression-behavior',
                    'question' => 'Which behavior distinguishes PHP 8 `match` from a traditional `switch` in this lesson?',
                    'options' => [
                        'a' => 'It compares strictly, returns a value, and does not need `break` statements.',
                        'b' => 'It compares loosely, falls through by default, and cannot return a value.',
                        'c' => 'It evaluates only range conditions and always ignores unmatched values.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter describes `match` as an expression with strict comparisons that returns a value directly and requires no `break` statements.',
                    'evidence' => 'performs strict (`===`) comparisons, requires no `break` statements, returns a value directly',
                ],
            ],
            'loops-and-iteration-control' => [
                [
                    'key' => 'foreach-array-iteration',
                    'question' => 'Which loop does the chapter identify as the idiomatic way to iterate arrays and `Traversable` objects?',
                    'options' => [
                        'a' => '`foreach`',
                        'b' => '`switch`',
                        'c' => '`match`',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter calls `foreach` the idiomatic choice for arrays and `Traversable` objects; `for` is for numeric counters and `while` for condition-driven iteration.',
                    'evidence' => '`foreach` is the idiomatic way to iterate arrays and `Traversable` objects in PHP',
                ],
            ],
            'typed-functions-and-named-arguments' => [
                [
                    'key' => 'arrow-function-result',
                    'question' => 'What does `fn ($x) => $x * 2` return when called with `4`?',
                    'options' => [
                        'a' => '`8`, because the arrow function returns the expression result.',
                        'b' => '`4`, because arrow functions do not evaluate their expression.',
                        'c' => '`null`, because the function has no `return` keyword.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson gives `fn ($x) => $x * 2` as an arrow-function form; the expression evaluates to 8 for an input of 4.',
                    'evidence' => 'arrow functions (`fn ($x) => $x * 2`)',
                ],
            ],
            'beginner-project-cli-expense-calculator' => [
                [
                    'key' => 'expense-category-summary',
                    'question' => 'In the CLI expense calculator, how should expenses be grouped for the category breakdown?',
                    'options' => [
                        'a' => 'Add each expense amount to a total indexed by its category.',
                        'b' => 'Replace every category with the monthly budget value.',
                        'c' => 'Count only the expense titles and ignore their amounts.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The project requires grouping expense totals by category and computing a category breakdown from each expense record’s category and amount.',
                    'evidence' => 'groups totals by category',
                ],
            ],
        ],
        'arrays-and-data-structures' => [
            'indexed-and-associative-arrays' => [
                [
                    'key' => 'array-union-overwrite',
                    'question' => 'For `$left + $right`, which value wins when both arrays contain the same key?',
                    'options' => [
                        'a' => 'The value from `$left`, the left-hand array.',
                        'b' => 'The value from `$right`, the right-hand array.',
                        'c' => 'Neither; PHP removes the duplicate key.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter’s common-mistakes section explicitly notes that array `+` keeps the left-hand value for duplicate keys.',
                    'evidence' => 'the left-hand side wins with `+`',
                ],
            ],
            'array-pipelines-map-filter-reduce' => [
                [
                    'key' => 'array-filter-order',
                    'question' => 'What argument order does the chapter specify for `array_filter()`?',
                    'options' => [
                        'a' => 'The array first, then the callback.',
                        'b' => 'The callback first, then the array.',
                        'c' => 'The callback only; it reads a global array.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson contrasts `array_map($fn, $arr)` with `array_filter($arr, $fn)`, so the filter receives the array first.',
                    'evidence' => '`array_filter` takes the array first (`array_filter($arr, $fn)`)',
                ],
            ],
            'string-processing-and-php8-helpers' => [
                [
                    'key' => 'string-contains-result',
                    'question' => 'Which PHP 8 helper directly answers whether `$text` contains `"course"`?',
                    'options' => [
                        'a' => '`str_contains($text, "course")`',
                        'b' => '`str_starts_with($text, "course")`',
                        'c' => '`str_ends_with($text, "course")`',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter identifies `str_contains()` as the readable PHP 8 function for checking whether a string contains a substring.',
                    'evidence' => '`str_contains()`, `str_starts_with()`, and `str_ends_with()`',
                ],
            ],
            'http-forms-superglobals-and-xss-prevention' => [
                [
                    'key' => 'escape-html-output',
                    'question' => 'Before rendering a user-supplied name in HTML, what does this chapter recommend?',
                    'options' => [
                        'a' => 'Escape it with `htmlspecialchars()` using HTML-safe flags and UTF-8.',
                        'b' => 'Render it directly if the form has a `required` attribute.',
                        'c' => 'Convert it to an integer before inserting it into HTML.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson says to validate on the server and escape dynamic HTML values with `htmlspecialchars()` and the specified flags and encoding.',
                    'evidence' => 'always escape dynamic values with `htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8")`',
                ],
            ],
        ],
        'object-oriented-php-and-namespaces' => [
            'classes-constructor-promotion-readonly' => [
                [
                    'key' => 'constructor-property-promotion',
                    'question' => 'What does constructor property promotion let a PHP class do?',
                    'options' => [
                        'a' => 'Declare and assign properties directly in the constructor signature.',
                        'b' => 'Create database indexes from constructor arguments.',
                        'c' => 'Make every property mutable without declaring it.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter explains that promoted constructor parameters declare and assign class properties directly, reducing boilerplate.',
                    'evidence' => 'declare and assign class properties directly in the constructor signature',
                ],
            ],
            'interfaces-traits-and-enums' => [
                [
                    'key' => 'interface-contract',
                    'question' => 'What does an interface specify according to this chapter?',
                    'options' => [
                        'a' => 'What a class can do, without prescribing how it does it.',
                        'b' => 'The exact database schema every implementing class must create.',
                        'c' => 'The parent class from which every implementation must inherit.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson describes interfaces as contracts that define capabilities while leaving implementation details to the class.',
                    'evidence' => 'Interfaces define *what* a class can do without dictating *how*',
                ],
            ],
            'namespaces-psr4-and-composer' => [
                [
                    'key' => 'psr4-autoloading',
                    'question' => 'With the chapter’s PSR-4 example, where does the `App\\` namespace map?',
                    'options' => [
                        'a' => 'To the `app/` directory, allowing Composer to autoload matching classes.',
                        'b' => 'To the `vendor/` directory, requiring a manual include for every class.',
                        'c' => 'To the project’s database, where class files are stored as records.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson’s Composer example maps the `App\\` namespace prefix to `app/`, so class paths follow the namespace.',
                    'evidence' => 'to a folder (`app/`)',
                ],
            ],
            'exceptions-and-error-handling' => [
                [
                    'key' => 'domain-exception-flow',
                    'question' => 'How should a business-rule failure be represented in the approach taught here?',
                    'options' => [
                        'a' => 'Throw a descriptive domain exception and handle it at the application boundary.',
                        'b' => 'Return `false` silently and let every caller guess the reason.',
                        'c' => 'Catch every `Throwable` and ignore it inside the domain method.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter recommends descriptive exceptions for failures and handling the specific exception at an appropriate application boundary.',
                    'evidence' => 'throw a descriptive exception',
                ],
            ],
        ],
        'mysql-pdo-and-intermediate-project' => [
            'pdo-connections-and-safe-config' => [
                [
                    'key' => 'pdo-native-prepares',
                    'question' => 'Which PDO option setting matches this chapter’s recommendation for native prepared statements?',
                    'options' => [
                        'a' => '`PDO::ATTR_EMULATE_PREPARES => false`',
                        'b' => '`PDO::ATTR_EMULATE_PREPARES => true`',
                        'c' => '`PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM`',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson recommends disabling emulated prepares so the database engine parses prepared-statement parameters natively.',
                    'evidence' => '`PDO::ATTR_EMULATE_PREPARES => false`',
                ],
            ],
            'prepared-statements-and-sql-injection' => [
                [
                    'key' => 'prepared-query-input',
                    'question' => 'How should a search term be supplied to the PDO query pattern taught here?',
                    'options' => [
                        'a' => 'Put a placeholder in the SQL template and pass the term separately to `execute()`.',
                        'b' => 'Concatenate the raw term into the SQL string before calling `query()`.',
                        'c' => 'Use a placeholder for a table name and pass the term as the table identifier.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'Prepared statements keep SQL structure separate from parameter values. The chapter demonstrates preparing named placeholders and supplying values to `execute()`.',
                    'evidence' => 'parameter values separately, making it impossible for user input to alter the query structure',
                ],
            ],
            'database-transactions-and-atomic-operations' => [
                [
                    'key' => 'transaction-failure',
                    'question' => 'If one dependent write fails inside the transaction pattern in this chapter, what should happen?',
                    'options' => [
                        'a' => 'Roll back the transaction so none of the operation’s writes take effect.',
                        'b' => 'Commit earlier writes and leave later tables partially updated.',
                        'c' => 'Retry only the failed SQL statement outside the transaction.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson explains that transactions make multi-step writes atomic: either all succeed or rollback leaves none of them applied.',
                    'evidence' => 'either all writes succeed (`commit`) or none take effect (`rollBack`)',
                ],
            ],
            'intermediate-project-pdo-repository' => [
                [
                    'key' => 'repository-status-filter',
                    'question' => 'How should `TaskRepository::findByStatus()` handle the status used to build its query?',
                    'options' => [
                        'a' => 'Validate it against the `pending` or `completed` allowlist and use a prepared statement.',
                        'b' => 'Interpolate any supplied status directly into SQL.',
                        'c' => 'Ignore the status and return the raw `PDOStatement` to the caller.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The project requires a status allowlist and prepared statements; it also warns against returning raw `PDOStatement` objects.',
                    'evidence' => 'with an allowlist check for `pending` or `completed`',
                ],
            ],
        ],
        'files-sessions-dates-and-apis' => [
            'file-io-and-secure-uploads' => [
                [
                    'key' => 'upload-storage-name',
                    'question' => 'Which storage approach follows this chapter’s secure-upload guidance?',
                    'options' => [
                        'a' => 'Validate an allowlisted extension and store under a generated random filename outside `public/`.',
                        'b' => 'Use the client-provided filename as a path inside `public/`.',
                        'c' => 'Trust the client-provided MIME header and allow executable extensions.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter says to validate size and extension/MIME, generate a random filename, and store sensitive uploads outside the public directory.',
                    'evidence' => 'Generate a random filename (`bin2hex(random_bytes(16))`) and store outside `public/',
                ],
            ],
            'sessions-cookies-and-csrf-protection' => [
                [
                    'key' => 'csrf-token-comparison',
                    'question' => 'Which function should compare CSRF tokens in the approach from this chapter?',
                    'options' => [
                        'a' => '`hash_equals()` for a constant-time comparison.',
                        'b' => '`strcmp()` because it guarantees constant-time comparison.',
                        'c' => '`===` because ordinary equality is the constant-time token API.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson specifically recommends `hash_equals()` for constant-time CSRF token checks and warns against ordinary strict equality for that purpose.',
                    'evidence' => 'constant-time CSRF token checks',
                ],
            ],
            'datetimeimmutable-and-timezones' => [
                [
                    'key' => 'immutable-modify',
                    'question' => 'After `$later = $startedAt->modify("+30 minutes")`, what is true when `$startedAt` is a `DateTimeImmutable`?',
                    'options' => [
                        'a' => '`$later` is a new modified instance; `$startedAt` remains unchanged.',
                        'b' => '`$startedAt` is modified in place and `$later` is the same instance.',
                        'c' => 'Both variables become strings in the server’s local timezone.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter states that `DateTimeImmutable` returns a new instance on each modification, preventing accidental mutation of the original timestamp.',
                    'evidence' => '`DateTimeImmutable` returns a new instance on every modification',
                ],
            ],
            'building-json-rest-endpoints' => [
                [
                    'key' => 'json-decode-errors',
                    'question' => 'How does the chapter recommend detecting invalid JSON while decoding a request?',
                    'options' => [
                        'a' => 'Pass `JSON_THROW_ON_ERROR` to `json_decode()` and handle `JsonException`.',
                        'b' => 'Call `json_decode()` and assume every result is valid JSON.',
                        'c' => 'Use `json_encode()` to decode the incoming request body.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson recommends decoding with `JSON_THROW_ON_ERROR`, which lets the endpoint handle malformed input through a `JsonException`.',
                    'evidence' => 'Decode input with `json_decode($raw, true, 512, JSON_THROW_ON_ERROR)`',
                ],
            ],
        ],
        'security-authentication-and-architecture' => [
            'password-hashing-and-token-auth' => [
                [
                    'key' => 'password-verification',
                    'question' => 'Which function should verify a submitted password against a password hash?',
                    'options' => [
                        'a' => '`password_verify($plain, $hash)`',
                        'b' => '`hash_equals($plain, $hash)`',
                        'c' => '`password_hash($hash, PASSWORD_DEFAULT)`',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter separates password creation with `password_hash()` from login verification with `password_verify()`.',
                    'evidence' => 'On login, call `password_verify()`',
                ],
            ],
            'defense-in-depth-xss-ssrf-mass-assignment' => [
                [
                    'key' => 'validated-mass-assignment',
                    'question' => 'Which data should a controller persist when applying this chapter’s mass-assignment guidance?',
                    'options' => [
                        'a' => 'Only explicitly validated or allowlisted fields.',
                        'b' => 'Every request field returned by `$request->all()`.',
                        'c' => 'Only fields whose names begin with `public_`.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson recommends explicit `$fillable` or validated data and specifically warns against passing `$request->all()` directly to model creation.',
                    'evidence' => 'explicitly listing allowed fields (`$fillable` or `$validated`)',
                ],
            ],
            'input-validation-and-domain-dtos' => [
                [
                    'key' => 'dto-service-boundary',
                    'question' => 'What should a controller pass from the HTTP boundary into a domain service, according to this chapter?',
                    'options' => [
                        'a' => 'Clean, typed data in a DTO rather than the raw HTTP `Request`.',
                        'b' => 'The complete raw `Request` object for the service to interpret.',
                        'c' => 'A Blade view containing the unvalidated form fields.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter recommends validating HTTP input in the controller and passing typed DTOs to domain services so business logic stays independent of HTTP.',
                    'evidence' => 'pass clean, typed Data Transfer Objects (DTOs) into domain services',
                ],
            ],
            'dependency-injection-and-service-containers' => [
                [
                    'key' => 'constructor-injection',
                    'question' => 'How does constructor dependency injection provide a service with its collaborator?',
                    'options' => [
                        'a' => 'Accept the collaborator, typically an interface, as a constructor parameter.',
                        'b' => 'Instantiate the concrete collaborator with `new` inside every business method.',
                        'c' => 'Read the collaborator from a global variable in each method.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter defines dependency injection as passing collaborators into a constructor rather than instantiating them or calling globals inside methods.',
                    'evidence' => 'passes a class\'s collaborators into its constructor',
                ],
            ],
        ],
        'performance-caching-and-testing' => [
            'preventing-n-plus-one-and-indexing' => [
                [
                    'key' => 'batch-n-plus-one',
                    'question' => 'A page loads 50 enrollments and runs one additional query for each enrollment. What reduces this N+1 pattern?',
                    'options' => [
                        'a' => 'Batch related IDs in one `WHERE ... IN (...)` lookup or eager-load the relation.',
                        'b' => 'Move the same per-enrollment query into a Blade partial.',
                        'c' => 'Select every column separately for each enrollment.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter’s example produces 51 queries and recommends batching with `IN (...)` or eager loading to reduce repeated round-trips.',
                    'evidence' => 'Batching with `WHERE user_id IN (...)` or eager loading reduces 51 round-trips to 2',
                ],
            ],
            'opcache-and-cache-aside' => [
                [
                    'key' => 'cache-aside-miss',
                    'question' => 'In the cache-aside pattern described here, what should the application do on a cache miss?',
                    'options' => [
                        'a' => 'Compute or load the value, then cache it for later reads.',
                        'b' => 'Return a stale value without checking the backing data.',
                        'c' => 'Disable cache invalidation for future writes.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson describes cache-aside as checking Redis or memory first, computing on a miss, and invalidating when data changes.',
                    'evidence' => 'checks Redis/memory first, computes on cache miss, and invalidates on write',
                ],
            ],
            'automated-testing-with-phpunit' => [
                [
                    'key' => 'test-database-isolation',
                    'question' => 'Where should database-backed automated tests run according to this chapter?',
                    'options' => [
                        'a' => 'Against an isolated test database such as `:memory:` or a dedicated test database.',
                        'b' => 'Against the production database so assertions use live user records.',
                        'c' => 'Against the development database without isolation.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter says to isolate tests to a dedicated database and warns against running tests against a main development database.',
                    'evidence' => 'Always isolate tests to a dedicated test database',
                ],
            ],
            'clean-architecture-and-solid' => [
                [
                    'key' => 'thin-controller-responsibility',
                    'question' => 'Where should business rules live in the architecture described by this chapter?',
                    'options' => [
                        'a' => 'In focused services, while controllers handle HTTP validation and responses.',
                        'b' => 'In Blade templates alongside direct SQL queries.',
                        'c' => 'Duplicated across every controller action that needs the rule.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson recommends thin controllers for HTTP concerns and placing business rules in services, with persistence in models or repositories.',
                    'evidence' => 'place business rules in Services, persistence in Models/Repositories',
                ],
            ],
        ],
        'production-capstone-project' => [
            'capstone-architecture-and-schema' => [
                [
                    'key' => 'database-uniqueness',
                    'question' => 'Why should duplicate active enrollments be prevented with a database unique constraint?',
                    'options' => [
                        'a' => 'An application-only `exists()` check can race when concurrent requests create enrollments.',
                        'b' => 'A unique constraint automatically encrypts enrollment data.',
                        'c' => 'An `exists()` check prevents every concurrent insert without database support.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter warns that relying only on PHP `exists()` checks has a race condition and recommends enforcing uniqueness in SQL.',
                    'evidence' => 'relying solely on PHP `exists()` checks (race condition)',
                ],
            ],
            'capstone-domain-services-and-auth' => [
                [
                    'key' => 'hashed-bearer-token',
                    'question' => 'What should the API store for a bearer token in the pattern from this chapter?',
                    'options' => [
                        'a' => 'The SHA-256 digest of the plain token, not the plain token itself.',
                        'b' => 'The complete `Authorization` header in plaintext.',
                        'c' => 'A reversible encoding of the plain token.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson says to hash incoming bearer tokens with SHA-256 and store only the digest, never the raw token.',
                    'evidence' => 'Store only SHA-256 digests of API tokens',
                ],
            ],
            'capstone-api-endpoints-and-errors' => [
                [
                    'key' => 'validation-exception-status',
                    'question' => 'Which HTTP status does this chapter map to a `ValidationException`?',
                    'options' => [
                        'a' => '`422`',
                        'b' => '`403`',
                        'c' => '`500`',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The chapter’s exception mapping assigns 422 to validation failures, 403 to authorization failures, and 500 to unexpected errors.',
                    'evidence' => '`ValidationException` -> `422`, `AuthorizationException` -> `403`',
                ],
            ],
            'capstone-production-deployment-checklist' => [
                [
                    'key' => 'production-debug-setting',
                    'question' => 'Which `APP_DEBUG` setting is required by this chapter’s production checklist?',
                    'options' => [
                        'a' => '`APP_DEBUG=false`',
                        'b' => '`APP_DEBUG=true`',
                        'c' => 'Leave `APP_DEBUG` unset so production shows stack traces.',
                    ],
                    'correct' => 'a',
                    'explanation' => 'The lesson explicitly lists `APP_DEBUG=false` and warns against leaving debug enabled in production.',
                    'evidence' => 'Confirm `APP_DEBUG=false` and `display_errors=Off`',
                ],
            ],
        ],
    ],
];

$additionalQuestions = require __DIR__.'/training_chapter_quiz_additional.php';

foreach ($additionalQuestions as $courseKey => $modules) {
    foreach ($modules as $moduleKey => $chapters) {
        foreach ($chapters as $chapterKey => $questions) {
            $questionBank[$courseKey][$moduleKey][$chapterKey] = array_merge(
                $questionBank[$courseKey][$moduleKey][$chapterKey] ?? [],
                $questions
            );
        }
    }
}

foreach ($questionBank as $courseKey => $modules) {
    foreach ($modules as $moduleKey => $chapters) {
        foreach ($chapters as $chapterKey => $questions) {
            $questionBank[$courseKey][$moduleKey][$chapterKey] = array_map(
                static function (array $question): array {
                    $letters = array_keys($question['options']);
                    $correctText = $question['options'][$question['correct']];
                    $distractors = array_values(array_diff_key(
                        $question['options'],
                        [$question['correct'] => true]
                    ));
                    $correctIndex = abs(crc32($question['key'])) % count($letters);
                    array_splice($distractors, $correctIndex, 0, [$correctText]);
                    $question['options'] = array_combine($letters, $distractors);
                    $question['correct'] = $letters[$correctIndex];

                    return $question;
                },
                $questions
            );
        }
    }
}

return ['questions' => $questionBank];
