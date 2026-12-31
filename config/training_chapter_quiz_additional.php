<?php

$buildQuestions = static function (array $rows): array {
    return array_map(static function (array $row): array {
        [$key, $question, $options, $correct, $explanation, $evidence] = $row;
        $letters = ['a', 'b', 'c'];
        $optionMap = [];

        foreach ($options as $index => $option) {
            $optionMap[$letters[$index]] = $option;
        }

        return [
            'key' => $key,
            'question' => $question,
            'options' => $optionMap,
            'correct' => $letters[$correct],
            'explanation' => $explanation,
            'evidence' => $evidence,
        ];
    }, $rows);
};

return [
    'php' => [
        'introduction-to-php' => [
            'what-is-php-and-how-it-works' => $buildQuestions([
                ['request-pipeline', 'Which sequence matches the request flow described in this chapter?', [
                    'The browser sends a request, the web server passes it to PHP, and PHP emits a response.',
                    'PHP sends source code to the browser, which then starts the web server.',
                    'The database receives the browser request and executes the PHP script.',
                ], 0, 'The chapter orders the flow as client request, web server forwarding to the PHP runtime, then PHP emitting the HTTP response.', 'The web server passes the request to the PHP 8 runtime'],
                ['built-in-server-command', 'Which command starts the local PHP development server shown in the lesson?', [
                    '`php -S 127.0.0.1:8080`',
                    '`php --serve 127.0.0.1:8080`',
                    '`composer serve 127.0.0.1:8080`',
                ], 0, 'The chapter gives `php -S 127.0.0.1:8080` as the command for testing scripts with the built-in server.', 'Start a local server with `php -S 127.0.0.1:8080`'],
                ['browser-receives-output', 'After PHP executes a page, what does the browser receive?', [
                    'The rendered HTML or JSON response, not the PHP source.',
                    'The PHP-FPM process and its server-side filesystem.',
                    'The SQL statements PHP used to retrieve its data.',
                ], 0, 'PHP executes on the server and sends the rendered response payload to the browser.', 'sends only the rendered HTML or JSON payload back to the browser'],
                ['php-cli-version', 'Which command does the lesson use to check the installed PHP version?', [
                    '`php -v`',
                    '`php --version-file`',
                    '`composer php-version`',
                ], 0, 'The chapter specifically directs learners to run `php -v` in the terminal to verify PHP 8.2 or newer.', 'Run `php -v` in your terminal'],
            ]),
            'php-syntax-tags-and-first-script' => $buildQuestions([
                ['statement-terminator', 'Which character terminates each PHP statement in the syntax taught here?', [
                    'A semicolon (`;`).',
                    'A colon (`:`).',
                    'A comma (`,`).',
                ], 0, 'The lesson’s implementation steps say to terminate each statement with a semicolon.', 'Terminate each statement with a semicolon `;`'],
                ['strict-types-declaration', 'Which declaration does the chapter place after `<?php` in a strict PHP script?', [
                    '`declare(strict_types=1);`',
                    '`declare(strict_mode=true);`',
                    '`strict_types(1);`',
                ], 0, 'The chapter’s first implementation step starts the file with the PHP opening tag followed by `declare(strict_types=1);`.', 'Start the file with `<?php` and `declare(strict_types=1);`'],
                ['php-output-construct', 'Which construct does the lesson recommend for printing output in the first script?', [
                    '`echo`',
                    '`require`',
                    '`namespace`',
                ], 0, 'The chapter explicitly lists `echo` as the output construct for the first script.', 'Use `echo` for output'],
                ['missing-semicolon', 'What problem does the chapter associate with forgetting a statement’s semicolon?', [
                    'A `ParseError`.',
                    'Automatic conversion of the statement into a comment.',
                    'A warning that only appears when PHP-FPM restarts.',
                ], 0, 'The chapter lists missing semicolons as a common mistake that causes a parse error.', 'Forgetting semicolons at the end of statements, causing a `ParseError`'],
            ]),
            'variables-constants-and-scalar-types' => $buildQuestions([
                ['variable-case-sensitivity', 'How does PHP treat `$Title` and `$title` according to this lesson?', [
                    'As different variable names because PHP variables are case-sensitive.',
                    'As the same variable because PHP normalizes variable names.',
                    'As constants because they begin with a dollar sign.',
                ], 0, 'The chapter states that PHP variable names are case-sensitive, so changing the letter case changes the variable name.', 'PHP variables begin with `$` and are case-sensitive'],
                ['scalar-types', 'Which set contains the four scalar types listed in this chapter?', [
                    '`string`, `int`, `float`, and `bool`.',
                    '`array`, `object`, `resource`, and `callable`.',
                    '`class`, `interface`, `enum`, and `trait`.',
                ], 0, 'The lesson names string, int, float, and bool as PHP 8 scalar types, with null also supported.', 'PHP 8 supports four scalar types (`string`, `int`, `float`, `bool`)'],
                ['runtime-type-inspection', 'Which function does the chapter mention for inspecting a value’s runtime type?', [
                    '`get_debug_type()`',
                    '`get_class_name()`',
                    '`read_scalar_type()`',
                ], 0, 'The chapter recommends `get_debug_type()` or `var_dump()` to inspect runtime values and types.', 'Inspect runtime types using `get_debug_type()` or `var_dump()`'],
                ['constant-use-case', 'Which value is the chapter’s example of a suitable constant use?', [
                    'A fixed status code or configuration key.',
                    'A loop counter that changes on each iteration.',
                    'A user-provided form field that changes per request.',
                ], 0, 'The lesson says immutable constants are ideal for configuration keys and status codes.', 'ideal for configuration keys and status codes'],
            ]),
            'operators-and-strict-comparisons' => $buildQuestions([
                ['loose-equality-coercion', 'What can loose equality (`==`) do before comparing operands?', [
                    'Coerce the operands, which can create subtle comparison bugs.',
                    'Require both operands to have exactly the same type.',
                    'Sort both operands using the spaceship operator.',
                ], 0, 'The chapter explains that loose equality coerces operands; strict equality checks both value and type.', 'Loose equality (`==`) coerces operands before comparing'],
                ['null-coalescing-fallback', 'What does `$filters["status"] ?? "all"` provide when the key is missing or null?', [
                    'The fallback value `"all"` without an undefined-key warning.',
                    'A new key whose value is always `null`.',
                    'A type error because `??` only accepts integers.',
                ], 0, 'The lesson uses null coalescing to safely provide `"all"` for a missing or null status parameter.', '`$filters["status"] ?? "all"` avoids `Undefined array key` warnings in PHP 8'],
                ['null-coalescing-assignment', 'Which operator is named in this chapter for providing a default by assignment?', [
                    '`??=`',
                    '`<=>`',
                    '`!==`',
                ], 0, 'The learning objectives explicitly pair safe defaults with the null-coalescing assignment operator `??=`.', 'Provide safe defaults with ?? and ??='],
                ['spaceship-sorting', 'Which operator does the chapter recommend for clean sorting callbacks?', [
                    '`<=>`',
                    '`??`',
                    '`!==`',
                ], 0, 'The chapter recommends the spaceship operator for clean sorting callbacks.', 'Use `<=>` (spaceship operator) for clean sorting callbacks'],
            ]),
        ],
        'functions-and-arrays' => [
            'functions-type-hints-and-return-types' => $buildQuestions([
                ['default-parameter-values', 'Which function feature is explicitly included in this chapter’s description alongside type hints?', [
                    'Default parameter values.',
                    'Automatic database transactions.',
                    'Implicit HTML escaping.',
                ], 0, 'The lesson description names parameters, default values, union types, and strict return types as its topics.', 'Parameters, default values, union types, and strict return types'],
                ['union-type-purpose', 'What does a union type such as `int|float` express for a parameter?', [
                    'The parameter may be an integer or a float.',
                    'The parameter must be both an integer and a float simultaneously.',
                    'The function returns an integer array and a float array.',
                ], 0, 'The chapter covers union types; `int|float` lists the accepted alternative types in the declaration.', 'Parameters, default values, union types, and strict return types.'],
                ['return-type-contract', 'What does a declared return type describe?', [
                    'The type of value the function is expected to return.',
                    'The type of every variable in the calling file.',
                    'The database column used by the function.',
                ], 0, 'The chapter covers strict return types as part of the function’s explicit contract.', 'strict return types'],
                ['parameter-type-contract', 'Where does a parameter type declaration apply?', [
                    'To the value supplied for that parameter when the function is called.',
                    'To every global variable used by the function.',
                    'Only to the value returned after the function finishes.',
                ], 0, 'The lesson focuses on type-hinting parameters as well as return values to make function contracts explicit.', 'Type-hinting parameters and return types'],
            ]),
            'indexed-and-associative-arrays' => $buildQuestions([
                ['array-access-by-key', 'In the key-value array model described here, what identifies the value to retrieve?', [
                    'Its array key.',
                    'The order in which the PHP file was loaded.',
                    'The name of the function that created the array.',
                ], 0, 'The chapter describes creating and accessing PHP arrays as key-value structures.', 'accessing, and destructuring key-value arrays'],
                ['array-destructuring-purpose', 'What does array destructuring help a developer do?', [
                    'Extract values from an array into variables.',
                    'Convert every array value into a database row.',
                    'Sort array keys alphabetically without reading values.',
                ], 0, 'Destructuring is explicitly listed as one of the chapter’s key array operations.', 'destructuring key-value arrays'],
                ['array-creation-and-keys', 'Which description best matches the array form covered in this chapter?', [
                    'A key-value structure that can be created, accessed, and destructured.',
                    'A fixed-size numeric buffer with no keys.',
                    'A database cursor that cannot be indexed.',
                ], 0, 'The lesson description names creating, accessing, and destructuring key-value arrays.', 'Creating, accessing, and destructuring key-value arrays'],
                ['array-retrieval', 'When accessing a key-value array, what should the code use to select a particular entry?', [
                    'The entry’s key.',
                    'The return type of the current function.',
                    'The number of PHP opening tags in the file.',
                ], 0, 'The lesson explicitly covers accessing key-value arrays, where the key selects the associated value.', 'accessing, and destructuring key-value arrays'],
            ]),
            'essential-array-functions' => $buildQuestions([
                ['array-map-role', 'In a functional data pipeline, what is `array_map()` used for in this chapter’s topic?', [
                    'Transforming dataset values.',
                    'Opening a database transaction.',
                    'Declaring a function return type.',
                ], 0, 'The lesson title and description focus on using array helpers to transform datasets.', 'Transform and filter datasets functionally'],
                ['array-filter-role', 'What operation does `array_filter()` contribute to the lesson’s array-helper workflow?', [
                    'Filtering dataset entries.',
                    'Encoding a dataset as JSON.',
                    'Changing every array key into a class name.',
                ], 0, 'The chapter pairs `array_filter` with filtering datasets without manual loops.', 'filter datasets functionally'],
                ['functional-pipeline-benefit', 'What approach does the lesson contrast with functional array helpers?', [
                    'Manually written loops for every transformation and filter.',
                    'Prepared statements for SQL parameters.',
                    'Constructor property promotion.',
                ], 0, 'The lesson description specifically presents functional array operations as an alternative to manual loops.', 'without manual loops'],
                ['dataset-processing', 'Which task matches the chapter’s stated use for essential array functions?', [
                    'Transforming and filtering a dataset.',
                    'Regenerating a PHP session identifier.',
                    'Configuring a PDO connection charset.',
                ], 0, 'The short description identifies transforming and filtering datasets as the chapter’s practical focus.', 'Transform and filter datasets'],
            ]),
        ],
        'control-flow-and-functions' => [
            'conditionals-and-match-expressions' => $buildQuestions([
                ['match-unhandled-arm', 'What can happen when a `match` expression has no arm for the supplied value?', [
                    'PHP throws an `UnhandledMatchError`.',
                    'PHP silently falls through to the next `switch` case.',
                    'PHP converts the unmatched value to `null` automatically.',
                ], 0, 'The chapter says an unmatched value without a suitable arm raises `UnhandledMatchError`.', 'throws an `UnhandledMatchError` if no arm matches'],
                ['match-range-checks', 'Which construct does the lesson recommend for range checks?', [
                    '`if / elseif / else`',
                    '`match` only, because it supports arbitrary ranges.',
                    '`foreach`, because it evaluates numeric intervals.',
                ], 0, 'The chapter explicitly recommends if/elseif/else for range checks and match for discrete mappings.', 'Use `if / elseif / else` for range checks'],
                ['match-status-mapping', 'Which task is a suitable use of `match` in the chapter?', [
                    'Map a discrete status value to a label.',
                    'Iterate every row in an array.',
                    'Bind a user value to an SQL placeholder.',
                ], 0, 'The chapter recommends `match` for discrete value-to-value mappings such as status labels.', 'Use `match ($status)` for discrete value-to-value mapping'],
                ['early-return-control-flow', 'What is the readability purpose of using early returns in a function?', [
                    'Flatten deeply nested conditionals.',
                    'Force every branch to run.',
                    'Convert all conditions into loose comparisons.',
                ], 0, 'The lesson says early returns help flatten nested conditionals and avoid deep else nesting.', 'Prefer early `return` inside functions instead of deep `else` nesting.'],
            ]),
            'loops-and-iteration-control' => $buildQuestions([
                ['foreach-key-value', 'Which `foreach` form lets code access both an array key and its value?', [
                    '`foreach ($items as $key => $value)`',
                    '`foreach ($items as $value => $key)`',
                    '`foreach ($key => $value)`',
                ], 0, 'The chapter demonstrates iterating arrays with the key-to-value form of `foreach`.', 'Iterate arrays with key => value in foreach'],
                ['continue-skip-entry', 'Inside a loop, what does `continue` do in the example style taught here?', [
                    'Skip the current invalid entry and proceed with the next iteration.',
                    'Stop the loop permanently and return from the function.',
                    'Restart the PHP process from the first line.',
                ], 0, 'The chapter recommends using `continue` to skip invalid entries early.', 'Use `continue` to skip invalid entries early'],
                ['break-stop-search', 'When searching for a target in a loop, what does `break` let the code do?', [
                    'Stop searching as soon as the target is found.',
                    'Skip one item but continue the search.',
                    'Rewind the array pointer to the first element.',
                ], 0, 'The lesson uses `break` to stop searching once the target is found.', 'Use `break` to stop searching once a target is found'],
                ['while-loop-use', 'Which case does the chapter give for using a `while` loop?', [
                    'Looping until an external condition changes, such as while reading a file stream.',
                    'Iterating every array key in the idiomatic array-loop form.',
                    'Mapping each value to a transformed value.',
                ], 0, 'The chapter distinguishes `while` for condition-driven work such as reading file streams.', 'external condition changes (such as reading file streams)'],
            ]),
            'typed-functions-and-named-arguments' => $buildQuestions([
                ['strict-types-runtime', 'What does `declare(strict_types=1);` do in the function examples described here?', [
                    'Enables runtime enforcement of parameter and return types.',
                    'Automatically turns every function into an arrow function.',
                    'Allows required parameters to follow optional parameters.',
                ], 0, 'The lesson says strict types makes PHP enforce parameter and return types at runtime.', 'PHP enforces parameter and return types at runtime'],
                ['nullable-type-syntax', 'Which type syntax in the chapter indicates that a parameter may be a string or `null`?', [
                    '`?string`',
                    '`string!`',
                    '`string|null?`',
                ], 0, 'The chapter lists nullable types using the `?string` syntax.', 'nullable types (`?string`)'],
                ['named-argument-call', 'Why use named arguments when a function has several optional parameters?', [
                    'They make the call’s argument purpose self-documenting.',
                    'They disable the function’s declared parameter types.',
                    'They cause PHP to choose a random parameter order.',
                ], 0, 'The lesson describes named arguments as self-documenting calls, especially when optional parameters are involved.', 'named arguments for self-documenting calls'],
                ['arrow-function-map', 'Which callback style from the chapter doubles each value in an array?', [
                    '`fn ($x) => $x * 2`',
                    '`fn ($x) => $x / 0`',
                    '`fn ($x) => return $x * 2`',
                ], 0, 'The chapter shows the arrow function `fn ($x) => $x * 2` as a concise transformation callback.', 'arrow functions (`fn ($x) => $x * 2`)'],
            ]),
            'beginner-project-cli-expense-calculator' => $buildQuestions([
                ['expense-record-shape', 'Which fields does the project specify for each expense record?', [
                    '`title`, `category`, and `amount`.',
                    '`email`, `password`, and `token`.',
                    '`route`, `controller`, and `middleware`.',
                ], 0, 'The project steps ask for an array of expense records containing title, category, and amount.', 'Define an array of expense records (`title`, `category`, `amount`)'],
                ['expense-budget-function', 'Which signature matches the typed summary function in the project instructions?', [
                    '`summarizeExpenses(array $expenses, float $budget): array`',
                    '`summarizeExpenses(string $expenses): void`',
                    '`summarizeExpenses(float $budget, int $expenses): bool`',
                ], 0, 'The chapter specifies this function signature for calculating the expense and budget summary.', '`summarizeExpenses(array $expenses, float $budget): array`'],
                ['budget-classification-match', 'Which construct does the project use to determine budget status?', [
                    'A `match` expression.',
                    'A `foreach` loop that changes each expense title.',
                    'A PDO transaction.',
                ], 0, 'The project description says the script determines budget status via `match`.', 'determines budget status via `match`'],
                ['negative-expense-practice', 'What should the project extension do with a negative expense amount?', [
                    'Ignore it and print a warning.',
                    'Add it to the remaining budget as a positive expense.',
                    'Use it as the monthly budget without validation.',
                ], 0, 'The hands-on extension asks learners to ignore negative expense amounts and print a warning.', 'ignore negative expense amounts and print a warning'],
            ]),
        ],
        'arrays-and-data-structures' => [
            'indexed-and-associative-arrays' => $buildQuestions([
                ['array-unpack-merge', 'Which syntax is shown for unpacking and merging arrays in PHP 8?', [
                    '`[...$a, ...$b]`',
                    '`[$a && $b]`',
                    '`array_merge_keys($a => $b)`',
                ], 0, 'The lesson identifies array unpacking with the spread operator as a PHP 8 way to merge arrays.', 'PHP 8 supports array unpacking (`[...$a, ...$b]`)'],
                ['isset-null-value', 'What does `isset($arr["key"])` return when the key exists but its value is `null`?', [
                    '`false`.',
                    '`true` because the key exists.',
                    'The key name as a string.',
                ], 0, 'The chapter warns that `isset` returns false for a null value, unlike `array_key_exists`.', '`isset($arr["key"])` (returns `false` when value is `null`)'],
                ['array-key-existence', 'Which function should be used when the code must distinguish a missing key from a key whose value is null?', [
                    '`array_key_exists()`',
                    '`isset()`',
                    '`array_values()`',
                ], 0, 'The chapter recommends `array_key_exists()` when null values matter because `isset()` returns false for null.', '`array_key_exists()` when `null` values matter'],
                ['array-plus-precedence', 'For `$defaults + $overrides`, which array wins when both contain the same key?', [
                    '`$defaults`, the left-hand array.',
                    '`$overrides`, the right-hand array.',
                    'PHP removes the key from both arrays.',
                ], 0, 'The lesson points out that PHP array union keeps the left-hand value on duplicate keys.', 'the left-hand side wins with `+`'],
            ]),
            'array-pipelines-map-filter-reduce' => $buildQuestions([
                ['map-argument-order', 'What argument order does the lesson give for `array_map()`?', [
                    'Callback first, then array: `array_map($fn, $arr)`.',
                    'Array first, then callback: `array_map($arr, $fn)`.',
                    'Array only; the callback is inferred from the keys.',
                ], 0, 'The chapter explicitly states that `array_map` takes the callback first and the array second.', '`array_map` takes the callback first (`array_map($fn, $arr)`)'],
                ['filter-preserved-keys', 'What happens to keys after `array_filter()` unless the result is reindexed?', [
                    'The original keys are preserved.',
                    'All keys are automatically converted to sequential integers.',
                    'Every key is converted to lowercase.',
                ], 0, 'The lesson warns that `array_filter()` preserves original keys and suggests wrapping with `array_values()` when reindexing is needed.', '`array_filter()` preserves original keys'],
                ['reduce-purpose', 'Which operation does the chapter assign to `array_reduce()`?', [
                    'Aggregate values into a single summary value.',
                    'Reindex filtered keys.',
                    'Extract one field from every record.',
                ], 0, 'The chapter recommends `array_reduce()` for aggregating a single summary value.', 'Aggregate a single summary value with `array_reduce()`.'],
                ['published-curriculum-filter', 'Which task in the lesson’s examples fits `array_filter()`?', [
                    'Filtering active records and then reindexing them with `array_values()`.',
                    'Declaring a typed return value for a function.',
                    'Executing a prepared PDO statement.',
                ], 0, 'The implementation examples include filtering active records and reindexing the result with `array_values()`.', 'Filter active records using `array_filter()` and re-index with `array_values()`'],
            ]),
            'string-processing-and-php8-helpers' => $buildQuestions([
                ['starts-with-helper', 'Which PHP 8 helper checks whether a URL begins with `https://`?', [
                    '`str_starts_with($url, "https://")`',
                    '`str_ends_with($url, "https://")`',
                    '`str_contains($url, "https://")` only checks the prefix.',
                ], 0, 'The chapter recommends `str_starts_with()` for validating URL prefixes.', 'Validate URL prefixes with `str_starts_with()`'],
                ['strpos-zero-bug', 'Why can `strpos($s, "a") == false` be incorrect when `"a"` is at position zero?', [
                    'Loose comparison treats position `0` as equal to `false`.',
                    '`strpos()` returns an array when the match is first.',
                    'PHP strings cannot contain a character at index zero.',
                ], 0, 'The chapter identifies loose comparison of `strpos()` results as a bug because zero can compare equal to false.', '`strpos($s, "a") == false` which fails when `"a"` is at index `0`'],
                ['utf8-length-helper', 'Which function family does the lesson recommend for counting UTF-8 text safely?', [
                    '`mb_*` functions such as `mb_strlen()`.',
                    '`strlen()` only, because it counts Unicode characters.',
                    '`array_count_values()`.',
                ], 0, 'The chapter warns against using `strlen()` for UTF-8 text and recommends multibyte string functions.', 'on UTF-8 text instead of `mb_strlen()`'],
                ['csv-string-split', 'Which function is used in the chapter to split CSV or line data?', [
                    '`explode()`',
                    '`implode()`',
                    '`sprintf()`',
                ], 0, 'The chapter lists `explode()` as the helper for splitting CSV or line data.', 'Split CSV/line data using `explode()`'],
            ]),
            'http-forms-superglobals-and-xss-prevention' => $buildQuestions([
                ['get-post-source', 'Which PHP superglobal receives form payloads sent with the POST method?', [
                    '`$_POST`',
                    '`$_GET`',
                    '`$_SERVER` only',
                ], 0, 'The chapter distinguishes query parameters in `$_GET` from form payloads in `$_POST`.', 'form payloads in `$_POST`'],
                ['server-validation', 'Why does this chapter require server-side validation even when a form uses `required`?', [
                    'Client-side attributes alone do not validate untrusted requests on the server.',
                    'The `required` attribute automatically escapes HTML output.',
                    'Server-side validation is needed only for integer fields.',
                ], 0, 'The lesson warns against relying solely on client-side `required` attributes without server validation.', 'Relying solely on client-side HTML `required` attributes without server validation'],
                ['email-filter', 'Which PHP filter is named for validating an email address?', [
                    '`FILTER_VALIDATE_EMAIL`',
                    '`FILTER_SANITIZE_URL`',
                    '`FILTER_VALIDATE_INT`',
                ], 0, 'The implementation steps show validating email with `filter_var` and `FILTER_VALIDATE_EMAIL`.', 'Validate with `filter_var($email, FILTER_VALIDATE_EMAIL)`'],
                ['htmlspecialchars-output', 'Which function should escape dynamic values before the chapter’s HTML rendering example?', [
                    '`htmlspecialchars()`',
                    '`html_entity_decode()`',
                    '`strip_tags()` only',
                ], 0, 'The chapter requires escaping dynamic output using `htmlspecialchars()` with HTML-safe flags and UTF-8.', 'Escape every rendered string with `htmlspecialchars()`'],
            ]),
        ],
        'object-oriented-php-and-namespaces' => [
            'classes-constructor-promotion-readonly' => $buildQuestions([
                ['readonly-property-change', 'What is the purpose of a `readonly` property in the value-object example?', [
                    'Prevent the property from being reassigned after initialization.',
                    'Allow the property to change after each method call.',
                    'Automatically persist the property to a database.',
                ], 0, 'The chapter combines readonly properties with immutable DTOs and domain objects to protect invariants.', 'Combined with `readonly` properties (PHP 8.1+), you can create concise, immutable DTOs and domain objects.'],
                ['constructor-invariant', 'Where does the lesson say a class should validate its invariants?', [
                    'Inside the constructor.',
                    'Only in the Blade template that displays the object.',
                    'After every database query in the controller.',
                ], 0, 'The implementation steps explicitly say to validate invariants inside the constructor.', 'Validate invariants inside the constructor'],
                ['promoted-property-syntax', 'Where are promoted properties declared in PHP 8?', [
                    'Directly in the constructor parameter list.',
                    'Only in a separate global configuration file.',
                    'In the class destructor after object creation.',
                ], 0, 'The chapter defines constructor property promotion as declaring and assigning properties in the constructor signature.', 'declare and assign class properties directly in the constructor signature'],
                ['money-cents-representation', 'In the chapter’s `Money` example, how is the amount represented?', [
                    'As integer cents in a readonly `$cents` property.',
                    'As a mutable floating-point `$price` global.',
                    'As a database connection stored in `$currency`.',
                ], 0, 'The chapter’s practice asks for a Money class with readonly integer cents and a readonly currency string.', 'Create a `Money` class with `readonly int $cents` and `readonly string $currency`.'],
            ]),
            'interfaces-traits-and-enums' => $buildQuestions([
                ['backed-enum-type', 'What does `enum EnrollmentStatus: string` declare?', [
                    'A string-backed enum.',
                    'A trait whose methods return strings.',
                    'An interface implemented by every string.',
                ], 0, 'The chapter uses `enum Status: string` as the syntax for a backed enum.', '`enum Status: string`'],
                ['interface-type-hint', 'Why does the chapter recommend type-hinting an interface rather than a concrete notifier?', [
                    'It supports loose coupling and makes implementations easier to swap in tests.',
                    'It forces every notifier to inherit from the same concrete class.',
                    'It prevents the container from resolving dependencies.',
                ], 0, 'The lesson recommends typing against an interface to enable dependency injection and easy testing.', 'enabling dependency injection and easy testing'],
                ['enum-match-label', 'Which construct does the chapter suggest for implementing an enum’s `label()` method?', [
                    '`match ($this)`',
                    '`foreach ($this)`',
                    '`array_filter($this)`',
                ], 0, 'The chapter’s exercise adds a label method to the backed enum using `match ($this)`.', 'Add a `label(): string` method to `EnrollmentStatus` using `match ($this)`'],
                ['interface-contract-implementation', 'What is the role of a class that implements `StorageInterface`?', [
                    'Provide the concrete behavior required by the interface contract.',
                    'Change the interface into a database table automatically.',
                    'Avoid defining the interface’s required operations.',
                ], 0, 'The lesson’s exercise pairs a `StorageInterface` contract with an in-memory implementation.', 'an in-memory implementation'],
            ]),
            'namespaces-psr4-and-composer' => $buildQuestions([
                ['namespace-path-match', 'Under the chapter’s PSR-4 example, where should `App\\Services\\Report` live?', [
                    'In `app/Services/Report.php`.',
                    'In `vendor/App/Services/Report.php`.',
                    'In `database/App/Report.php`.',
                ], 0, 'The chapter maps the `App\\` namespace prefix to `app/`, so the remaining namespace segments form the path.', 'PSR-4 maps a root namespace prefix (like `App\\`) to a folder (`app/`)'],
                ['autoload-entrypoint', 'Which file should a standalone PHP script require to use Composer autoloading?', [
                    '`vendor/autoload.php`',
                    '`composer.json`',
                    '`app/Http/Kernel.php`',
                ], 0, 'The lesson’s steps say to require `vendor/autoload.php` rather than maintain manual require chains.', 'Use vendor/autoload.php instead of manual require chains'],
                ['autoload-regeneration', 'After changing the Composer autoload mapping, which command does the lesson say to run?', [
                    '`composer dump-autoload`',
                    '`php artisan route:cache`',
                    '`composer clear-cache-only`',
                ], 0, 'The chapter explicitly lists `composer dump-autoload` after configuring the PSR-4 mapping.', 'Run `composer dump-autoload`'],
                ['linux-class-case', 'Why does the lesson warn about matching class and file-name case?', [
                    'Autoloaded paths can be case-sensitive on Linux.',
                    'PHP converts every namespace to lowercase before loading.',
                    'Composer ignores file names and loads classes from the database.',
                ], 0, 'The lesson identifies mismatched file/class case as a mistake because Linux filesystems are case-sensitive.', 'Mismatched file names and class names (case-sensitive on Linux)'],
            ]),
            'exceptions-and-error-handling' => $buildQuestions([
                ['domain-failure-exception', 'How should a business rule violation be signaled in the approach from this chapter?', [
                    'Throw a descriptive domain exception.',
                    'Return `-1` for every possible failure.',
                    'Silently return `false` without context.',
                ], 0, 'The lesson recommends descriptive domain exceptions instead of sentinel values such as `-1` or `false`.', 'Instead of returning `-1` or `false` on failure, throw a descriptive exception'],
                ['specific-catch', 'What should a caller catch when handling a known business failure?', [
                    'The specific exception type.',
                    'Every `Throwable` and ignore it.',
                    'Only a PHP warning converted to a string.',
                ], 0, 'The chapter advises catching specific exceptions and warns against generic Throwable catches everywhere.', 'Catch specific exceptions rather than generic Throwable everywhere'],
                ['business-rule-example', 'In the lesson’s example, when should `InsufficientMarksException` be thrown?', [
                    'When `passingMarks` is greater than `maxMarks`.',
                    'Whenever a quiz has exactly one question.',
                    'When a student passes with a score above the threshold.',
                ], 0, 'The exercise explicitly defines this exception condition as `passingMarks > maxMarks`.', 'throw it if `passingMarks > maxMarks`'],
                ['exception-boundary', 'Where should an application handle and translate a domain exception?', [
                    'At the application boundary.',
                    'Inside an empty catch block in the domain object.',
                    'Only in the database migration.',
                ], 0, 'The chapter says descriptive exceptions should be handled at the application boundary.', 'handle it at the application boundary'],
            ]),
        ],
        'mysql-pdo-and-intermediate-project' => [
            'pdo-connections-and-safe-config' => $buildQuestions([
                ['pdo-dsn-charset', 'Which charset does the chapter include in its MySQL PDO DSN example?', [
                    '`utf8mb4`',
                    '`latin1`',
                    '`binary16`',
                ], 0, 'The lesson’s DSN example ends with `charset=utf8mb4`.', 'mysql:host=...;dbname=...;charset=utf8mb4'],
                ['pdo-error-mode', 'Which PDO error mode does the chapter recommend?', [
                    '`PDO::ERRMODE_EXCEPTION`',
                    '`PDO::ERRMODE_SILENT`',
                    '`PDO::ERRMODE_WARNING_ONLY`',
                ], 0, 'The chapter recommends exception-based PDO error handling.', '`PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`'],
                ['pdo-fetch-mode', 'Which default fetch mode appears in the chapter’s secure PDO options?', [
                    '`PDO::FETCH_ASSOC`',
                    '`PDO::FETCH_NUM_ONLY`',
                    '`PDO::FETCH_CLASS_FOR_EVERY_TABLE`',
                ], 0, 'The lesson sets PDO’s default fetch mode to associative arrays.', '`PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`'],
                ['database-credentials-env', 'Where does the lesson say database credentials should come from?', [
                    'Environment variables, not hardcoded source.',
                    'A public PHP file committed to the repository.',
                    'A query parameter sent by the browser.',
                ], 0, 'The lesson explicitly says to pass credentials from environment variables and never hardcode them.', 'Pass credentials from environment variables, never hardcoded'],
            ]),
            'prepared-statements-and-sql-injection' => $buildQuestions([
                ['prepare-before-execute', 'Which sequence matches the named-placeholder example in this chapter?', [
                    'Prepare the SQL with `:email`, then execute with the email value.',
                    'Interpolate the email into SQL, then call `prepare()` on the completed string.',
                    'Bind `:email` as a table name and omit `execute()`.',
                ], 0, 'The chapter demonstrates writing SQL with named placeholders, preparing it, then supplying values to execute.', 'Write SQL with named placeholders (`:email`, `:status`)'],
                ['parameterized-search', 'How should a search pattern such as `"%term%"` be used in a `LIKE` query?', [
                    'Bind it as a parameter rather than interpolate it into SQL.',
                    'Insert the raw user term directly into the SQL string.',
                    'Use it as a placeholder for the table name.',
                ], 0, 'The lesson specifically warns against directly interpolating a LIKE term and recommends binding the pattern.', 'instead of binding `"%{$search}%"` as a parameter.'],
                ['identifier-allowlist', 'Why can’t a PDO placeholder safely stand in for an `ORDER BY` column name?', [
                    'Placeholders bind values, not SQL identifiers; use an allowlist for column names.',
                    'Placeholders can only be used in comments.',
                    'PDO automatically converts every placeholder to a numeric column.',
                ], 0, 'The chapter warns that table and column names cannot be bound as placeholders and recommends an allowlist.', 'use an allowlist for `ORDER BY` columns'],
                ['prepared-query-security', 'Why do prepared statements prevent user input from changing query structure?', [
                    'SQL templates and parameter values are sent separately.',
                    'They encrypt the whole database before each query.',
                    'They remove all user input from the application.',
                ], 0, 'The lesson explains that prepared statements separate SQL structure from untrusted parameter values.', 'send the SQL template and the parameter values separately'],
            ]),
            'database-transactions-and-atomic-operations' => $buildQuestions([
                ['transaction-start', 'Which PDO call begins the transaction in the chapter’s sequence?', [
                    '`$pdo->beginTransaction()`',
                    '`$pdo->commit()`',
                    '`$pdo->rollBack()`',
                ], 0, 'The first transaction step in the lesson is calling `beginTransaction()`.', 'Call `$pdo->beginTransaction()`'],
                ['transaction-success', 'Which call completes the transaction after all dependent writes succeed?', [
                    '`$pdo->commit()`',
                    '`$pdo->rollBack()`',
                    '`$pdo->prepare()`',
                ], 0, 'The chapter says to commit the transaction on success.', 'Call `$pdo->commit()` on success'],
                ['transaction-exception', 'What should the catch block do after a write fails inside the transaction?', [
                    'Roll back and rethrow the exception.',
                    'Commit the partial work and suppress the exception.',
                    'Start another transaction without closing the first.',
                ], 0, 'The lesson requires rollback inside catch and then rethrowing the exception.', 'inside `catch` and rethrow.'],
                ['transaction-external-http', 'Why does the lesson advise against external HTTP calls inside an open database transaction?', [
                    'They can hold database locks for too long.',
                    'HTTP requests cannot run in PHP while PDO is loaded.',
                    'They automatically commit the database transaction.',
                ], 0, 'The chapter warns that external HTTP calls inside an open transaction hold locks too long.', 'Running external HTTP calls inside an open database transaction, holding locks too long'],
            ]),
            'intermediate-project-pdo-repository' => $buildQuestions([
                ['repository-create-method', 'Which database mechanism should `TaskRepository::create()` use for its insert?', [
                    'A prepared statement.',
                    'Raw interpolation of the task title into SQL.',
                    'A returned `PDOStatement` for the controller to execute later.',
                ], 0, 'The project requires repository operations to use prepared statements and warns against exposing raw PDOStatement objects.', 'using prepared statements'],
                ['repository-status-allowlist', 'Which statuses does the chapter’s `findByStatus()` exercise allow?', [
                    '`pending` or `completed`.',
                    '`draft` or `published` only.',
                    'Any string supplied by the request.',
                ], 0, 'The project explicitly requires an allowlist containing pending and completed statuses.', 'allowlist check for `pending` or `completed`'],
                ['repository-mark-complete', 'Which repository operation marks a task complete in the project requirements?', [
                    '`markCompleted()`',
                    '`findByStatus()`',
                    '`dumpAutoload()`',
                ], 0, 'The project says the repository supports creating tasks, listing by status, marking tasks completed atomically, and deleting.', 'marking tasks completed atomically'],
                ['repository-insert-id', 'What type conversion does the chapter recommend for `lastInsertId()`?', [
                    'Cast it to an integer.',
                    'Cast it to a boolean.',
                    'Decode it as JSON.',
                ], 0, 'The common-mistakes section warns against not casting `lastInsertId()` to `(int)`.', 'Not casting `lastInsertId()` to `(int)`'],
            ]),
        ],
        'files-sessions-dates-and-apis' => [
            'file-io-and-secure-uploads' => $buildQuestions([
                ['upload-client-filename', 'Why should an upload handler avoid using `$_FILES["file"]["name"]` as its storage path?', [
                    'The client-provided filename is untrusted and may enable path traversal.',
                    'PHP cannot read a filename from `$_FILES`.',
                    'The filename is always already a UUID.',
                ], 0, 'The chapter says never to trust the client filename for storage paths and recommends generated names.', 'Never trust `$_FILES["file"]["name"]` for storage paths'],
                ['upload-mime-validation', 'Which source does the lesson recommend instead of trusting the client MIME header?', [
                    '`finfo_file()` together with an extension allowlist.',
                    'The uploaded file’s original name alone.',
                    'The browser’s `Content-Type` request header alone.',
                ], 0, 'The lesson’s common mistakes section says to use `finfo_file()` and an extension allowlist rather than client-supplied MIME.', '`finfo_file()` + extension allowlist'],
                ['upload-random-name', 'Which filename approach is included in the chapter’s secure upload steps?', [
                    'Generate a random name with `bin2hex(random_bytes(16))`.',
                    'Reuse the original filename and append `.php`.',
                    'Name every upload `latest.txt`.',
                ], 0, 'The chapter gives random bytes encoded as hex as an example of a generated upload filename.', '`bin2hex(random_bytes(16))`'],
                ['upload-private-storage', 'Where should sensitive uploaded files be stored according to this lesson?', [
                    'Outside the public web directory.',
                    'In a directly accessible public directory.',
                    'In a URL query string.',
                ], 0, 'The chapter says sensitive uploads should not be stored in public and should be served through authorization.', 'never store sensitive submissions inside `public/`'],
            ]),
            'sessions-cookies-and-csrf-protection' => $buildQuestions([
                ['session-regenerate-login', 'When does the lesson recommend calling `session_regenerate_id(true)`?', [
                    'After login or privilege elevation.',
                    'Before every read-only GET request.',
                    'Only after the user logs out and deletes the account.',
                ], 0, 'The chapter recommends regenerating the session ID after login or privilege elevation.', 'Regenerate the session ID on privilege elevation or login'],
                ['session-cookie-flags', 'Which cookie flags does the chapter recommend configuring for sessions?', [
                    '`httponly`, `secure`, and `samesite=Lax`.',
                    '`public`, `debug`, and `mutable`.',
                    '`domain=*`, `secure=false`, and `samesite=None` for every site.',
                ], 0, 'The lesson explicitly lists HttpOnly, Secure, and SameSite=Lax session-cookie settings.', 'Set `httponly`, `secure`, and `samesite=Lax`'],
                ['csrf-state-changing', 'Which requests does the chapter say need CSRF protection?', [
                    'State-changing POST, PUT, and DELETE routes.',
                    'Only static image requests.',
                    'Only requests that do not modify state.',
                ], 0, 'The chapter calls for CSRF checks on state-changing POST, PUT, and DELETE routes.', 'state-changing `POST`/`PUT`/`DELETE` routes'],
                ['csrf-null-safe-helper', 'What should a `verifyCsrf()` helper do when the actual token is null?', [
                    'Handle null safely and return a failed verification.',
                    'Treat null as a valid token.',
                    'Convert null to an empty token and skip comparison.',
                ], 0, 'The lesson’s exercise asks for a CSRF helper that handles a nullable actual token safely.', 'handling `null` safely'],
            ]),
            'datetimeimmutable-and-timezones' => $buildQuestions([
                ['utc-storage', 'Where does the chapter recommend storing database timestamps?', [
                    'In UTC, converting to local time only for presentation.',
                    'In each viewer’s local timezone at write time.',
                    'As formatted strings with no timezone information.',
                ], 0, 'The lesson recommends UTC storage and converting to the user’s timezone at the presentation layer.', 'Store all database timestamps in UTC'],
                ['immutable-time-add', 'What does `DateTimeImmutable::modify("+30 minutes")` return?', [
                    'A new modified date-time instance.',
                    'The original instance after in-place mutation.',
                    'A timezone name string.',
                ], 0, 'The chapter states that DateTimeImmutable returns a new instance for each modification.', 'returns a new instance on every modification'],
                ['iso8601-format', 'Which format constant does the lesson name for ISO-8601 API timestamps?', [
                    '`DATE_ATOM`',
                    '`DATE_COOKIE`',
                    '`DATE_RFC822_SHORT`',
                ], 0, 'The implementation steps call for formatting API timestamps with `DATE_ATOM`.', 'Format ISO-8601 strings for APIs with `DATE_ATOM`'],
                ['timezone-conversion', 'Which method does the chapter use to convert a UTC date-time to another timezone?', [
                    '`setTimezone()`',
                    '`modifyTimezoneInPlace()`',
                    '`convertUtcString()`',
                ], 0, 'The practice task demonstrates converting a UTC DateTimeImmutable to Asia/Kolkata using `setTimezone()`.', 'Convert a UTC `DateTimeImmutable` to `Asia/Kolkata` using `setTimezone()`'],
            ]),
            'building-json-rest-endpoints' => $buildQuestions([
                ['json-content-type', 'Which content type does the chapter specify for JSON responses?', [
                    '`application/json; charset=utf-8`',
                    '`text/html; charset=ascii`',
                    '`application/sql; charset=utf-8`',
                ], 0, 'The chapter explicitly sets the response content type to application/json with UTF-8.', '`Content-Type: application/json; charset=utf-8`'],
                ['json-status-validation', 'Which status code does the lesson identify for validation failures?', [
                    '`422`',
                    '`200`',
                    '`301`',
                ], 0, 'The lesson lists 422 as the response status for validation errors.', 'Return a `422` JSON error payload when required fields are missing'],
                ['json-encode-errors', 'How does the chapter recommend encoding a JSON response so encoding failures are not silent?', [
                    '`json_encode($data, JSON_THROW_ON_ERROR)`',
                    '`json_decode($data, JSON_THROW_ON_ERROR)`',
                    '`serialize($data)` without checking errors',
                ], 0, 'The lesson recommends `JSON_THROW_ON_ERROR` when encoding responses as well as decoding requests.', '`json_encode($data, JSON_THROW_ON_ERROR)`'],
                ['json-invalid-decode', 'What exception does the chapter’s invalid-JSON example catch?', [
                    '`JsonException`',
                    '`PDOException`',
                    '`UnhandledMatchError`',
                ], 0, 'The practice section uses a try/catch for `JsonException` when decoding malformed JSON.', 'JsonException $e'],
            ]),
        ],
        'security-authentication-and-architecture' => [
            'password-hashing-and-token-auth' => $buildQuestions([
                ['password-hash-algorithm', 'Which password-hashing choice does the chapter recommend?', [
                    '`PASSWORD_DEFAULT` or Argon2id through `password_hash()`.',
                    'MD5 because it produces a shorter password hash.',
                    'Plain SHA-256 without a salt.',
                ], 0, 'The lesson recommends `password_hash()` with PASSWORD_DEFAULT or Argon2id and rejects MD5 and raw SHA-256 for passwords.', 'PASSWORD_DEFAULT or Argon2id'],
                ['password-rehash-login', 'What does `password_needs_rehash()` support in the login flow?', [
                    'Upgrading an older password hash transparently.',
                    'Comparing a plain password using constant-time equality.',
                    'Generating the API bearer token.',
                ], 0, 'The chapter says to call `password_needs_rehash()` on login to upgrade older hashes.', 'On login, call `password_verify()` and `password_needs_rehash()` to upgrade older hashes automatically.'],
                ['token-storage-digest', 'What should be stored for an API bearer token according to the lesson?', [
                    'The SHA-256 hash of the plain token.',
                    'The raw token in a database column.',
                    'The plaintext Authorization header in logs.',
                ], 0, 'The lesson says to store the SHA-256 digest of a plain API token, never the raw token.', 'store `hash("sha256", $plainToken)` in the DB, never the raw token'],
                ['password-verification-result', 'What should `password_verify($plain, $hash)` return for the wrong password?', [
                    '`false`.',
                    'The original plain password.',
                    'A newly generated password hash.',
                ], 0, 'The chapter’s exercise asks learners to verify that an incorrect password returns false.', 'verify a wrong password returns `false`'],
            ]),
            'defense-in-depth-xss-ssrf-mass-assignment' => $buildQuestions([
                ['ssrf-private-ip', 'What should a server-side URL fetcher do with a URL targeting a private or loopback IP?', [
                    'Reject it as part of SSRF protection.',
                    'Allow it if the URL was submitted in a form.',
                    'Convert it to a JavaScript URL and fetch it in the browser.',
                ], 0, 'The chapter calls for validating external URLs and rejecting private or loopback IPs when fetching server-side.', 'reject private/loopback IPs if fetching server-side'],
                ['https-url-allow', 'Which URL scheme does the chapter say to require for user-provided external links?', [
                    '`https://`',
                    '`javascript:`',
                    '`data:`',
                ], 0, 'The lesson’s implementation steps say to enforce HTTPS on user-provided links.', 'Enforce `https://` on user-provided links'],
                ['mass-assignment-validated', 'Which request data should be passed to model creation under this chapter’s guidance?', [
                    'Only the explicitly validated fields.',
                    'The entire raw request array.',
                    'All query parameters plus headers.',
                ], 0, 'The chapter recommends `$validated` or explicit fillable fields and warns against `$request->all()`.', 'Allowlist fields via `$validated = $request->validate([...])`'],
                ['output-context-escaping', 'How should dynamic output be escaped according to the lesson?', [
                    'According to its output context, such as HTML, attributes, or JSON.',
                    'Always with SQL escaping, regardless of context.',
                    'Only when the value contains a space.',
                ], 0, 'The lesson emphasizes escaping output by context, including HTML body, attributes, and JSON.', 'Escape output by context (HTML body, attribute, JSON)'],
            ]),
            'input-validation-and-domain-dtos' => $buildQuestions([
                ['http-validation-boundary', 'Where should raw HTTP input be validated in the architecture taught here?', [
                    'At the HTTP boundary in the controller.',
                    'Deep inside every repository query.',
                    'Only after rendering the response.',
                ], 0, 'The lesson says controllers validate HTTP input at the boundary before constructing typed data.', 'Validate raw input at the HTTP boundary'],
                ['readonly-dto', 'What property of the DTO example helps keep its data immutable?', [
                    'The DTO is declared `readonly`.',
                    'It stores the raw Request object.',
                    'It leaves every property dynamically mutable.',
                ], 0, 'The chapter demonstrates an immutable DTO and asks for a readonly data class.', 'Construct an immutable DTO (`CreateEnrollmentData`)'],
                ['domain-validation-location', 'Where should the chapter’s `CreateCourseData` example validate its non-empty title?', [
                    'Inside the DTO constructor.',
                    'In a JavaScript event handler only.',
                    'After the service has already persisted the course.',
                ], 0, 'The exercise asks learners to validate that title is non-empty inside the DTO constructor.', 'Validate that `title` is non-empty inside the constructor'],
                ['raw-request-in-service', 'Why does the lesson discourage passing `Request $request` deep into a service?', [
                    'It couples domain logic to HTTP and makes it harder to test independently.',
                    'Request objects cannot contain strings.',
                    'Services are not allowed to call methods.',
                ], 0, 'The chapter says typed DTOs keep business logic independent of HTTP Request objects and easier to test.', 'keeps business logic independent of HTTP'],
            ]),
            'dependency-injection-and-service-containers' => $buildQuestions([
                ['interface-constructor-dependency', 'How should a service receive an external dependency under the recommended pattern?', [
                    'Accept its interface as a constructor parameter.',
                    'Instantiate a concrete implementation with `new` inside each method.',
                    'Read it from a global variable.',
                ], 0, 'The lesson’s steps define an interface and accept that interface in the service constructor.', 'Accept the interface in the service constructor'],
                ['container-binding', 'What does the container binding connect in the lesson’s DI sequence?', [
                    'An interface to its concrete implementation.',
                    'A database column to an HTML form.',
                    'A route slug to a PHP comment.',
                ], 0, 'The implementation steps define an interface, accept it in the constructor, then bind the concrete implementation in the container.', 'Bind the concrete implementation in the container'],
                ['fake-clock-purpose', 'Why does the chapter use a `FakeClock` in tests?', [
                    'To return a fixed timestamp and test time-dependent logic without sleeping.',
                    'To make a real mailer send messages faster.',
                    'To replace every database transaction with a delay.',
                ], 0, 'The lesson cites deterministic tests for expiration and renewals without `sleep()` and proposes a fixed-time FakeClock.', 'without `sleep()`'],
                ['avoid-new-collaborator', 'What testing problem can `new Mailer()` inside business logic create?', [
                    'It makes swapping in a fake for tests difficult.',
                    'It automatically binds the Mailer interface to the container.',
                    'It converts the mailer into an immutable DTO.',
                ], 0, 'The chapter warns that constructing a Mailer inside business logic makes testing difficult without sending emails.', 'making unit testing impossible without sending emails'],
            ]),
        ],
        'performance-caching-and-testing' => [
            'preventing-n-plus-one-and-indexing' => $buildQuestions([
                ['n-plus-one-count', 'If 50 enrollments each trigger one additional query, how many queries run in the chapter’s example?', [
                    '51 queries.',
                    '50 queries total.',
                    '2 queries per enrollment.',
                ], 0, 'The lesson counts one initial query plus one query per enrollment, for 51 total.', '51 queries total'],
                ['batch-in-lookup', 'Which approach can reduce repeated per-enrollment lookups?', [
                    'Batch user IDs in one `WHERE ... IN (...)` query.',
                    'Move each lookup into a separate Blade include.',
                    'Run a new query for every selected column.',
                ], 0, 'The chapter recommends batching lookups with `WHERE ... IN (...)` or eager loading.', 'Batching with `WHERE user_id IN (...)`'],
                ['eager-load-effect', 'What is one benefit of eager loading in the chapter’s example?', [
                    'It reduces repeated database round-trips for related data.',
                    'It creates a new database connection for every row.',
                    'It disables foreign-key constraints.',
                ], 0, 'The lesson says batching or eager loading can reduce 51 round-trips to 2.', 'reduces 51 round-trips to 2'],
                ['select-needed-columns', 'What does the lesson recommend selecting when a page only needs IDs and titles?', [
                    'Only `id` and `title`, not `SELECT *`.',
                    'Every column in every related table.',
                    'Only the timestamp columns.',
                ], 0, 'The common mistakes section warns against SELECT * when only id and title are needed.', 'Selecting `SELECT *` when only `id` and `title` are needed'],
            ]),
            'opcache-and-cache-aside' => $buildQuestions([
                ['opcache-purpose', 'What does PHP OPcache store in shared memory?', [
                    'Precompiled PHP script bytecode.',
                    'Raw SQL query results only.',
                    'Uploaded files from the public directory.',
                ], 0, 'The lesson says OPcache stores precompiled script bytecode in shared memory.', 'stores precompiled script bytecode in shared memory'],
                ['cache-aside-read', 'What should a cache-aside read do before computing a missing value?', [
                    'Check Redis or memory for the cached value.',
                    'Invalidate every cache key in the application.',
                    'Write an empty value to the database.',
                ], 0, 'The chapter describes checking Redis or memory first, then computing on a cache miss.', 'checks Redis/memory first'],
                ['cache-invalidation-write', 'When should cache-aside data be invalidated?', [
                    'When the underlying data is written or changed.',
                    'Only when the application starts.',
                    'Never, because cached values always remain correct.',
                ], 0, 'The lesson pairs cache-aside reads with explicit invalidation on writes.', 'invalidates on write'],
                ['private-cache-key', 'Why is caching user-specific private data under a shared key a mistake?', [
                    'One user’s data could be served under another user’s cache entry.',
                    'Shared keys automatically encrypt cached data.',
                    'Private data cannot be stored in Redis.',
                ], 0, 'The chapter explicitly warns against caching user-specific private data under a shared key without user_id.', 'without `user_id`'],
            ]),
            'automated-testing-with-phpunit' => $buildQuestions([
                ['aaa-test-order', 'What is the Arrange-Act-Assert order used for in this chapter?', [
                    'Set up preconditions, run the behavior, then verify the outcome.',
                    'Run assertions before creating the test state.',
                    'Arrange database tables after the test has ended.',
                ], 0, 'The chapter defines Arrange, Act, and Assert as setup, execution, and verification phases.', 'Arrange (set up state), Act (run the code or HTTP request), and Assert (verify database and response).'],
                ['refresh-database', 'Which Laravel trait does the chapter name for DB-backed tests?', [
                    '`RefreshDatabase`',
                    '`RefreshRoutes`',
                    '`ResetProductionDatabase`',
                ], 0, 'The lesson says to extend TestCase and use RefreshDatabase for database-backed feature tests.', 'use `RefreshDatabase` for DB-backed feature tests'],
                ['test-isolation', 'Why should tests use an isolated database such as `:memory:`?', [
                    'To prevent test writes from affecting development or production data.',
                    'To let tests depend on live customer records.',
                    'To avoid writing assertions.',
                ], 0, 'The chapter requires an isolated test database and warns against using the main development database.', 'Isolate test databases from development databases'],
                ['boundary-value-tests', 'Which set is given as an example of boundary values to test?', [
                    '`89`, `90`, `49`, and `50`.',
                    '`1`, `2`, `3`, and `4` only.',
                    '`200`, `403`, `404`, and `500`.',
                ], 0, 'The lesson’s exercise specifically lists the values 89, 90, 49, and 50 as boundary cases.', 'Write unit tests for boundary values (`89`, `90`, `49`, `50`)'],
            ]),
            'clean-architecture-and-solid' => $buildQuestions([
                ['controller-scope', 'What should a controller focus on in the architecture taught here?', [
                    'HTTP input validation and response formatting.',
                    'Owning all business rules and SQL queries.',
                    'Rendering SQL directly in Blade templates.',
                ], 0, 'The chapter assigns controllers HTTP validation and response formatting, while services own business rules.', 'controllers responsible only for HTTP request validation and response formatting'],
                ['repository-persistence', 'Where does the lesson place persistence responsibilities?', [
                    'In models or repositories.',
                    'In route definitions.',
                    'In CSS utility classes.',
                ], 0, 'The chapter says to put persistence in Models/Repositories and business rules in Services.', 'persistence in Models/Repositories'],
                ['single-responsibility-service', 'Why extract shared progress calculations into one service method?', [
                    'To avoid duplicating the same calculation in multiple controllers and views.',
                    'To put SQL queries directly in every Blade template.',
                    'To make each controller compute a different progress percentage.',
                ], 0, 'The lesson gives TrainingProgressService as a centralized calculation shared by admin and trainee surfaces.', 'centralizes progress calculations'],
                ['avoid-blade-sql', 'Which practice does the chapter explicitly warn against?', [
                    'Putting SQL queries directly inside Blade views.',
                    'Using a focused service for business rules.',
                    'Extracting repeated logic into one service.',
                ], 0, 'The common-mistakes list warns against SQL queries directly in Blade.', 'Putting SQL queries directly inside Blade views'],
            ]),
        ],
        'production-capstone-project' => [
            'capstone-architecture-and-schema' => $buildQuestions([
                ['normalized-schema-foreign-keys', 'What database integrity mechanisms does Part 1 require for the schema?', [
                    'Foreign keys and unique constraints.',
                    'Only application-level `exists()` checks.',
                    'No indexes or constraints.',
                ], 0, 'Part 1 calls for designing foreign keys and unique constraints in the relational schema.', 'Design foreign keys and unique constraints'],
                ['enrollment-cascade', 'Which delete behavior does the chapter include for the example foreign keys?', [
                    '`ON DELETE CASCADE`.',
                    '`ON DELETE IGNORE EVERYTHING`.',
                    '`ON DELETE SET DEBUG TRUE`.',
                ], 0, 'The schema exercise asks for foreign keys with ON DELETE CASCADE.', '`ON DELETE CASCADE`'],
                ['utf8mb4-choice', 'Which character encoding does the lesson recommend instead of `utf8`?', [
                    '`utf8mb4`',
                    '`ascii7`',
                    '`latin1`',
                ], 0, 'The chapter lists using `utf8` instead of `utf8mb4` as a schema mistake.', 'Using `utf8` instead of `utf8mb4`'],
                ['composite-index-order', 'Which composite index does the chapter’s exercise ask learners to add?', [
                    '`(user_id, status)`',
                    '`(status, debug)`',
                    '`(course_title, html)`',
                ], 0, 'The lesson exercise explicitly names a composite index on user_id and status.', 'Add a composite index on `(user_id, status)`'],
            ]),
            'capstone-domain-services-and-auth' => $buildQuestions([
                ['authorization-header-logging', 'What should an application do with full Authorization headers in its logs?', [
                    'Avoid logging them because they contain bearer credentials.',
                    'Log every header at info level for debugging.',
                    'Store them in a public static file.',
                ], 0, 'The chapter warns against logging full Authorization headers.', 'Logging full `Authorization` headers in error logs'],
                ['hash-equals-token', 'Which function does the chapter use to verify a token digest in constant time?', [
                    '`hash_equals()`',
                    '`password_hash()`',
                    '`json_decode()`',
                ], 0, 'The lesson’s steps say to hash the token and verify it using `hash_equals()`.', 'Hash the token and verify via `hash_equals()`'],
                ['atomic-enrollment', 'How should the chapter’s EnrollmentService create an enrollment?', [
                    'Inside a PDO transaction after checking course publish status.',
                    'Before checking course status and outside a transaction.',
                    'By storing a plaintext bearer token in the enrollment row.',
                ], 0, 'The lesson specifies checking course publish status and creating enrollment within a transaction.', 'checks course publish status and creates enrollments inside a transaction'],
                ['malformed-header', 'What response does the chapter require when token extraction returns null?', [
                    'A `401 Unauthorized` JSON response.',
                    'A `200 OK` response with the token echoed.',
                    'A `404` response containing the full header.',
                ], 0, 'The exercise requires returning 401 Unauthorized when extractToken() returns null.', 'Add a `401 Unauthorized` JSON response'],
            ]),
            'capstone-api-endpoints-and-errors' => $buildQuestions([
                ['authorization-exception-status', 'Which HTTP status does the lesson map to an `AuthorizationException`?', [
                    '`403`',
                    '`422`',
                    '`201`',
                ], 0, 'The chapter’s mapping assigns 403 to authorization failures.', '`AuthorizationException` -> `403`'],
                ['unexpected-error-status', 'Which status should unexpected exceptions map to in the example error handler?', [
                    '`500`',
                    '`204`',
                    '`301`',
                ], 0, 'The lesson maps unexpected Throwable errors to a 500 response.', 'unexpected `Throwable` -> `500`'],
                ['api-stack-trace', 'What should production API responses do with internal stack traces?', [
                    'Avoid exposing them to clients while logging details internally.',
                    'Return the full trace to every API caller.',
                    'Place the trace in the HTTP status code.',
                ], 0, 'The chapter says not to leak traces to API clients and to log full details internally.', 'without leaking stack traces in production'],
                ['api-validation-dto', 'What does the lesson recommend validating before dispatching a JSON request to a service?', [
                    'The JSON input into a DTO.',
                    'The response HTML into a PDOStatement.',
                    'The route path into a password hash.',
                ], 0, 'The implementation steps say to validate JSON input into a DTO before handling the request.', 'Validate JSON input into a DTO'],
            ]),
            'capstone-production-deployment-checklist' => $buildQuestions([
                ['display-errors-production', 'Which `display_errors` setting does the production checklist require?', [
                    '`Off`.',
                    '`On` for every production request.',
                    '`Debug`.',
                ], 0, 'The lesson’s checklist says display_errors must be Off in production.', '`display_errors=Off`'],
                ['composer-production-install', 'Which Composer command does the lesson recommend for a production build?', [
                    '`composer install --no-dev --optimize-autoloader`',
                    '`composer install --dev --no-autoload`',
                    '`composer update --ignore-platform-reqs`',
                ], 0, 'The deployment checklist explicitly includes installing without dev dependencies and optimizing the autoloader.', '`composer install --no-dev --optimize-autoloader`'],
                ['debug-production-setting', 'What should `APP_DEBUG` be set to in production?', [
                    '`false`.',
                    '`true`.',
                    '`verbose`.',
                ], 0, 'The chapter requires APP_DEBUG=false and warns against leaving it enabled.', 'Confirm `APP_DEBUG=false`'],
                ['production-migration-safety', 'Which Artisan command does the chapter warn against running on a live database?', [
                    '`php artisan migrate:fresh`.',
                    '`php artisan test` against an isolated test database.',
                    '`composer dump-autoload`.',
                ], 0, 'The production checklist warns against running migrate:fresh on a live database.', 'Running `php artisan migrate:fresh` on a live database'],
            ]),
        ],
    ],
    'javascript' => [
        'javascript-core-and-execution' => [
            'js-variables-scope-and-types' => $buildQuestions([
                ['js-const-binding', 'What does `const` prevent in the lesson example?', [
                    'Reassigning the binding, but not changing a property on an object it references.',
                    'Reading the variable from another line in the same block.',
                    'Calling a method on an object stored in the binding.',
                ], 0, 'The chapter distinguishes an immutable const binding from the object referenced by that binding, whose properties can still be changed.', '`const` (block-scoped, cannot be reassigned)'],
                ['js-let-reassignment', 'Which declaration does the lesson recommend for a counter that changes?', [
                    '`let`, because the binding needs to be reassigned.',
                    '`const`, because it permits reassignment inside loops.',
                    '`var`, because it is block-scoped like `let`.',
                ], 0, 'The lesson recommends const for bindings that stay assigned and let for counters or other state that must be reassigned.', 'Use `let` for counters or state variables.'],
                ['js-reference-types', 'How are objects and arrays described as being copied in this chapter?', [
                    'By reference, unlike primitive values which are copied by value.',
                    'By value, unlike primitive values which are copied by reference.',
                    'As immutable values that cannot be assigned to another variable.',
                ], 0, 'The chapter explicitly contrasts primitive values copied by value with objects and arrays copied by reference.', 'objects and arrays are copied by reference'],
                ['js-typeof-null', 'What result does the lesson warn that `typeof null` returns?', [
                    '`"object"`; check `val === null` when a null check is needed.',
                    '`"null"`; no separate comparison is necessary.',
                    '`"undefined"`; use `Array.isArray()` to distinguish it.',
                ], 0, 'The lesson calls out the historical typeof null result and recommends checking equality with null directly.', 'check `val === null` instead'],
                ['js-array-is-array', 'Which check does the chapter give for distinguishing an array from other objects?', [
                    '`Array.isArray(value)`.',
                    '`typeof value === "array"`.',
                    '`value instanceof String`.',
                ], 0, 'The chapter recommends Array.isArray because typeof does not return the string array for arrays.', 'Check types with `typeof` and `Array.isArray()`.'],
            ]),
            'js-operators-and-strict-equality' => $buildQuestions([
                ['js-loose-equality-coercion', 'What may JavaScript do when evaluating `==`?', [
                    'Coerce operand types before comparing them.',
                    'Require both operands to have the same type.',
                    'Compare only whether both operands are objects.',
                ], 0, 'The lesson demonstrates that loose equality performs implicit type coercion, which can create surprising comparisons.', '`==` performs implicit type coercion'],
                ['js-strict-equality', 'What does `===` check that `==` does not require?', [
                    'That both the value and the type match.',
                    'That both values are truthy after conversion.',
                    'That both values are strings before comparison.',
                ], 0, 'Strict equality avoids implicit coercion by comparing both operand value and type.', 'Always use `===` and `!==`.'],
                ['js-optional-chaining', 'Why does the lesson use `user?.profile?.name`?', [
                    'To safely access nested properties when an intermediate value may be missing.',
                    'To create a missing profile object before reading its name.',
                    'To convert the profile name to a string automatically.',
                ], 0, 'Optional chaining stops the nested access safely when an intermediate property is nullish instead of throwing a TypeError.', 'Use optional chaining (`user?.profile?.name`)'],
                ['js-nullish-default', 'What does `settings.retries ?? 3` return when `retries` is `0`?', [
                    '`0`, because nullish coalescing falls back only for null or undefined.',
                    '`3`, because every falsy value triggers the fallback.',
                    '`undefined`, because numeric properties cannot use `??`.',
                ], 0, 'The example preserves a valid zero because ?? uses its fallback only when the left side is null or undefined.', 'preserving `0` and `false`'],
                ['js-or-default-zero', 'Why does the lesson warn against `settings.retries || 3` when zero is valid?', [
                    'Because `||` treats zero as falsy and replaces it with three.',
                    'Because `||` only accepts string operands.',
                    'Because `||` throws when the property exists.',
                ], 0, 'The chapter explains that logical OR uses the fallback for any falsy value, including a valid zero.', 'overwrites `0` with `3`'],
            ]),
            'js-control-flow-and-loops' => $buildQuestions([
                ['js-for-of-values', 'What does the lesson recommend `for...of` for?', [
                    'Iterating array values, with support for `break` and `continue`.',
                    'Iterating object property names, including inherited properties.',
                    'Running a callback for every array item without early exit.',
                ], 0, 'The lesson recommends for...of for array values and notes that it supports break and continue.', 'Use `for...of` for iterating array values'],
                ['js-foreach-break', 'Why does the chapter discourage using `forEach()` when a loop must stop early?', [
                    'A `forEach()` callback cannot use `break` to exit the iteration.',
                    '`forEach()` always iterates object keys instead of values.',
                    '`forEach()` converts every array item into a string.',
                ], 0, 'The chapter specifically contrasts for...of with forEach because for...of supports break and continue.', 'unlike `.forEach()`'],
                ['js-object-entries', 'What does `Object.entries(obj)` provide for the object iteration described here?', [
                    'Key-value pairs for each object entry.',
                    'Only the object values, in a new Set.',
                    'Only inherited property names as strings.',
                ], 0, 'The lesson recommends Object.entries when iterating an object and its key-value pairs.', '`Object.entries()` when iterating key-value pairs'],
                ['js-continue-low-scores', 'In the example, what happens to a score below 50?', [
                    'The loop skips that score with `continue`.',
                    'The loop exits immediately with `break`.',
                    'The score is added to the passed output.',
                ], 0, 'The example continues when a score is below 50, so only scores at or above 50 are printed as passed.', 'it supports `break` and `continue`'],
                ['js-early-return', 'What benefit does the lesson associate with returning early on invalid cases?', [
                    'It reduces nesting in control-flow code.',
                    'It forces the remaining branches to run.',
                    'It converts invalid inputs into array entries.',
                ], 0, 'The chapter recommends early returns to handle invalid cases before the main path and reduce nested conditionals.', 'Use early returns to reduce nesting'],
            ]),
            'js-template-literals-and-debugging' => $buildQuestions([
                ['js-template-interpolation', 'Which syntax does the lesson use to embed an expression in a string?', [
                    'A backtick template literal with `${expression}`.',
                    'A single-quoted string with `{expression}`.',
                    'A double-quoted string with `#(expression)`.',
                ], 0, 'Template literals use backticks and `${...}` interpolation to include expression values in a string.', 'embedded `${expressions}`'],
                ['js-template-multiline', 'Which additional string feature does the chapter attribute to template literals?', [
                    'They can contain multi-line strings.',
                    'They automatically escape HTML supplied by users.',
                    'They make every interpolated value numeric.',
                ], 0, 'The chapter notes that template literals support multi-line strings as well as interpolation.', 'and multi-line strings'],
                ['js-console-table', 'Which DevTools method does the lesson suggest for inspecting an array of objects?', [
                    '`console.table()`.',
                    '`console.clearAll()`.',
                    '`console.parse()`.',
                ], 0, 'The lesson recommends console.table to inspect arrays of objects in a structured view.', 'Inspect arrays of objects with `console.table()`'],
                ['js-debugger-breakpoint', 'What does the chapter recommend for step-by-step inspection?', [
                    'Use `debugger;` or a DevTools breakpoint.',
                    'Replace each variable with a template literal.',
                    'Call `console.table()` with a single string.',
                ], 0, 'A debugger statement or browser DevTools breakpoint pauses execution so state can be inspected step by step.', 'Use `debugger;` or DevTools breakpoints for step-by-step inspection.'],
                ['js-template-html-safety', 'What risk does the chapter associate with putting untrusted input into an HTML string?', [
                    'It can create an XSS vulnerability.',
                    'It disables template interpolation for all strings.',
                    'It changes `const` bindings into mutable variables.',
                ], 0, 'The lesson warns that building HTML from unescaped user input can expose a cross-site scripting vulnerability.', 'unescaped user input inside template literals (XSS risk)'],
            ]),
        ],
        'js-functions-arrays-and-project' => [
            'js-functions-and-arrow-functions' => $buildQuestions([
                ['js-arrow-lexical-this', 'How does an arrow function get its `this` value according to the lesson?', [
                    'It lexically inherits `this` from its enclosing scope.',
                    'It creates a new `this` from its first argument.',
                    'It always binds `this` to the global object.',
                ], 0, 'Arrow functions lexically bind this from their enclosing scope instead of creating a call-site this.', 'lexically bind `this` from their enclosing scope'],
                ['js-default-parameter', 'What value does `rate = 0.1` provide in the lesson’s function example?', [
                    'A default parameter value when no rate argument is supplied.',
                    'A required value that rejects calls with no second argument.',
                    'A rest parameter that gathers all remaining arguments.',
                ], 0, 'Default parameters let a function use the specified value when the caller omits that argument.', 'Use default parameters (`rate = 0.1`)'],
                ['js-rest-parameters', 'What does a rest parameter such as `...nums` allow the function to receive?', [
                    'A variable number of arguments collected into an array.',
                    'Only one argument, copied from the final call position.',
                    'A named object that is automatically frozen.',
                ], 0, 'The sumAll example collects its variable number of arguments in nums and then reduces that array.', 'rest parameters (`...items`) for flexible APIs'],
                ['js-arrow-object-return', 'Why does an arrow function returning an object literal need parentheses around the object?', [
                    'They make the braces parse as an object expression rather than a function body.',
                    'They convert the object into a deep clone.',
                    'They bind the returned object to the arrow function’s `this`.',
                ], 0, 'The chapter notes that an object literal returned from a concise arrow body must be wrapped in parentheses.', 'object literal from an arrow function (`x => ({ id: x })` requires parentheses)'],
                ['js-pure-function', 'Which property of a pure function does the lesson emphasize?', [
                    'It does not mutate external state.',
                    'It always reads and writes a global variable.',
                    'It must use an arrow function and no parameters.',
                ], 0, 'The lesson recommends pure functions that avoid changing state outside the function, making helpers easier to reason about.', 'Define pure functions that do not mutate external state.'],
            ]),
            'js-array-methods-pipeline' => $buildQuestions([
                ['js-array-filter', 'Which array method selects only items that satisfy a condition?', [
                    '`.filter()`.',
                    '`.map()`.',
                    '`.reduce()`.',
                ], 0, 'The chapter identifies filter as the method for selecting items that meet a predicate.', 'Filter items with `.filter()`.'],
                ['js-array-map', 'What role does `.map()` have in the lesson’s array pipeline guidance?', [
                    'Transforming each item into a new shape or value.',
                    'Stopping at the first matching item.',
                    'Mutating the original array into sorted order.',
                ], 0, 'The lesson recommends map for transforming item shapes while building an array pipeline.', 'Transform shapes with `.map()`.'],
                ['js-array-reduce', 'How does the chapter use `.reduce()` in its completed-time example?', [
                    'To aggregate the minutes of filtered completed items into a total.',
                    'To find the first item whose `done` value is false.',
                    'To clone nested item objects deeply.',
                ], 0, 'The example filters completed items and then reduces their minutes into the completedMins total.', 'Aggregate totals with `.reduce()`'],
                ['js-sort-mutation', 'Why does the lesson recommend `.toSorted()` or `[...arr].sort()`?', [
                    'Because `.sort()` mutates the original array, while those alternatives preserve it.',
                    'Because `.sort()` only works on arrays of numbers.',
                    'Because `.toSorted()` removes duplicate values automatically.',
                ], 0, 'The chapter warns that sort mutates in place and names toSorted or sorting a copy as ways to preserve the original.', '`.sort()` mutates in place'],
                ['js-array-some-every', 'What can `.some()` and `.every()` check in the array guidance?', [
                    'Whether some or all items satisfy a condition.',
                    'Whether the array has been deeply cloned.',
                    'Whether every item is already in sorted order.',
                ], 0, 'The lesson names some and every as methods for checking conditions across array items.', 'check conditions with `.some()`/`.every()`'],
            ]),
            'js-destructuring-and-spread' => $buildQuestions([
                ['js-destructure-values', 'What does destructuring do in the lesson?', [
                    'Unpacks array values or object properties into variables.',
                    'Sorts object properties by their values.',
                    'Converts an object into a JSON string automatically.',
                ], 0, 'The chapter defines destructuring as unpacking values from arrays or properties from objects into distinct variables.', 'unpacks values from arrays or properties from objects'],
                ['js-destructure-default', 'What value does `notes = "None"` provide in the example when `notes` is missing?', [
                    'The default string `"None"`.',
                    'The value of the `status` property.',
                    'A `ReferenceError` before the object is read.',
                ], 0, 'A destructuring default is used when the property is absent, so notes receives the string None.', 'Provide fallback values during destructuring.'],
                ['js-spread-shallow', 'What limitation of `{ ...obj }` does the lesson call out?', [
                    'It is a shallow copy, so nested objects remain shared references.',
                    'It always deletes nested object properties.',
                    'It prevents adding or replacing top-level properties.',
                ], 0, 'The lesson warns that object spread copies only one level and leaves nested objects referenced by both objects.', '`{ ...obj }` performs a deep clone'],
                ['js-spread-immutable-update', 'How does the example change an enrollment status without mutating the source object?', [
                    'It creates `updated` with `{ ...enrollment, status: "completed" }`.',
                    'It assigns `enrollment.status = "completed"` directly.',
                    'It calls `Array.isArray(enrollment.status)`.',
                ], 0, 'The example copies the enrollment with spread and overrides status in the new object.', 'Update state immutably with `{ ...state, loading: false }`.'],
                ['js-destructure-fallback', 'Why does the lesson recommend defaults during destructuring?', [
                    'They provide fallback values when an expected property is absent.',
                    'They make nested objects deep copies.',
                    'They force all destructured values to be strings.',
                ], 0, 'The chapter includes defaults in its destructuring guidance so missing properties can receive an intentional fallback.', 'Provide fallback values during destructuring.'],
            ]),
            'js-beginner-project-expense-tracker' => $buildQuestions([
                ['js-expense-shape', 'Which fields does the chapter use to represent each expense?', [
                    '`id`, `title`, `category`, and `amount`.',
                    '`slug`, `module`, `lesson`, and `status`.',
                    '`name`, `email`, `role`, and `password`.',
                ], 0, 'The project defines an expense entry with an identifier, title, category, and amount.', 'Represent each expense with `{ id, title, category, amount }`.'],
                ['js-expense-validation', 'What does `addExpense` do when an item amount is not greater than zero?', [
                    'It returns the original list without adding the item.',
                    'It adds the item with an amount of zero.',
                    'It removes every item in the list.',
                ], 0, 'The project’s addExpense function appends a copied item only when its amount is positive; otherwise it returns the existing list.', 'adds new validated items'],
                ['js-expense-remove', 'How does the project remove an expense by ID?', [
                    'It filters the list to keep entries whose ID differs from the requested ID.',
                    'It sorts the list and removes the last item.',
                    'It changes the matching expense amount to zero.',
                ], 0, 'The removeExpense implementation uses filter to return entries whose IDs do not match the ID being removed.', 'removeExpense`, and `summarizeByCategory` as pure functions'],
                ['js-expense-total', 'Which operation does `totalSpend` use to calculate the overall amount?', [
                    'It reduces the list by adding each expense amount to a running sum.',
                    'It maps each amount to a string and counts the strings.',
                    'It finds only the largest individual expense.',
                ], 0, 'The lesson’s totalSpend function uses reduce with a running sum of each entry’s amount.', 'calculates total spend'],
                ['js-expense-pure-functions', 'Which functions does the project ask learners to implement as pure functions?', [
                    '`addExpense`, `removeExpense`, and `summarizeByCategory`.',
                    '`querySelector`, `addEventListener`, and `localStorage`.',
                    '`setTimeout`, `fetch`, and `AbortController`.',
                ], 0, 'The project lists addExpense, removeExpense, and summarizeByCategory as pure functions for managing entries.', 'Implement `addExpense`, `removeExpense`, and `summarizeByCategory` as pure functions.'],
            ]),
        ],
    ],
];
