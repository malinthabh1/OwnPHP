<?php
return [
    'id' => 'functions',
    'title' => 'Functions',
    'level' => 'Beginner',
    'summary' => 'Typed parameters and returns, defaults, named arguments, variadics, references, scope, closures, arrow functions, recursion and include/require.',
    'lessons' => [
        [
            'id' => 'defining',
            'title' => 'Defining functions with types',
            'minutes' => 10,
            'body' => <<<'__MD'
```php run
<?php
declare(strict_types=1);

function deviationPct(float $actual, float $target): float
{
    return ($actual - $target) / $target * 100;
}

echo deviationPct(68, 80), "\n";
echo round(deviationPct(88.5, 85), 2), "\n";
```

## Parameter and return types

| Type | Meaning |
|---|---|
| `int`, `float`, `string`, `bool`, `array` | scalars and arrays |
| `?string` | string **or null** (nullable) |
| `int\|float` | union type (PHP 8.0) |
| `mixed` | anything |
| `void` | returns nothing |
| `never` | never returns (always throws or exits) |
| `static`, `self` | the class itself (in methods) |
| `callable`, `iterable`, `object` | special types |
| `Countable&Traversable` | intersection type (PHP 8.1) |

```php run
<?php
declare(strict_types=1);

function label(?string $name): string
{
    return $name ?? '(unnamed)';
}

function half(int|float $n): float
{
    return $n / 2;
}

function logLine(string $msg): void
{
    echo date('H:i:s'), " $msg\n";
}

function fail(string $why): never
{
    throw new RuntimeException($why);
}

echo label(null), ' ', label('EFF-01'), "\n";
echo half(5), "\n";
logLine('saved');
try { fail('stop'); } catch (RuntimeException $e) { echo 'Caught: ', $e->getMessage(), "\n"; }
```

## Default values

```php run
<?php
declare(strict_types=1);

function num(mixed $value, int $decimals = 2): string
{
    return number_format((float) $value, $decimals);
}

echo num(3.14159), "\n";      // uses default 2
echo num(3.14159, 4), "\n";
```

Parameters with defaults should come **after** the required ones.

:::kpi Small, typed, single-purpose functions
KPI360's `src/helpers.php` holds tiny global functions with full types: `e(mixed $value): string`, `url(string $path = ''): string`, `num(mixed $value, int $decimals = 2): string`, `safe_url(?string $url): ?string`. Each is wrapped in `if (!function_exists('e')) { ... }` so the file can't be declared twice.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Percent of target',
                    'task' => "Write `percentOf(float \$actual, float \$target, int \$decimals = 1): string` that returns e.g. `110.6%`. Expected:\n\n```text\n110.6%\n85.00%\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your function\n\necho percentOf(88.5, 80), \"\\n\";\necho percentOf(85, 100, 2), \"\\n\";\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction percentOf(float \$actual, float \$target, int \$decimals = 1): string\n{\n    return number_format(\$actual / \$target * 100, \$decimals) . '%';\n}\n\necho percentOf(88.5, 80), \"\\n\";\necho percentOf(85, 100, 2), \"\\n\";\n",
                    'check' => ['value' => "110.6%\n85.00%"],
                ],
            ],
            'quiz' => [
                ['q' => 'What does a `?int` parameter accept?', 'options' => ['Only int', 'int or null', 'Any number'], 'answer' => 1],
                ['q' => 'What is the return type of a function that always throws?', 'options' => ['`void`', '`null`', '`never`'], 'answer' => 2],
            ],
        ],
        [
            'id' => 'named-variadic',
            'title' => 'Named arguments, variadics and references',
            'minutes' => 9,
            'since' => '8.0',
            'body' => <<<'__MD'
## Named arguments

Pass arguments by **name**, in any order, skipping optional ones:

```php run
<?php
echo htmlspecialchars('<b>"Hi"</b>', double_encode: false), "\n";
echo str_pad(string: '7', length: 3, pad_string: '0', pad_type: STR_PAD_LEFT), "\n";

function score(float $actual, float $target, int $trigger = 2, bool $strict = false): string
{
    return "actual=$actual target=$target trigger=$trigger strict=" . var_export($strict, true);
}
echo score(88, 85, strict: true), "\n";
```

:::kpi
`ScoringService::score()` builds its result with named arguments so nobody mixes up the three values:

```php
return new Score(
    achievedLevel: $level,
    deviationPct:  $this->deviationPct($actual, $targets, $deviationTriggerLevel),
    isDeviated:    $level <= $deviationTriggerLevel,
);
```
:::

## Variadic parameters `...`

```php run
<?php
declare(strict_types=1);

function average(float ...$values): ?float
{
    return $values === [] ? null : array_sum($values) / count($values);
}

echo average(80, 90, 100), "\n";
var_dump(average());
$weekly = [70.5, 80, 75];
echo average(...$weekly), "\n";   // unpack an array into arguments
```

## Passing by reference `&`

Normally a function gets a **copy**. With `&` it gets the original:

```php run
<?php
function addFlash(array &$messages, string $text): void
{
    $messages[] = $text;
}

$flash = [];
addFlash($flash, 'Saved');
addFlash($flash, 'Email sent');
print_r($flash);

// Built-ins that use references: sort(), preg_match($p, $s, $matches), array_push()...
```

:::tip Prefer returning a value
References make data flow harder to follow. `$flash = withFlash($flash, 'Saved');` is usually clearer. Objects are passed as handles anyway, so methods can change an object without `&`.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Join with a separator',
                    'task' => "Write `joinWith(string \$sep, string ...\$parts): string`. Called as `joinWith(' > ', 'Home', 'KPI', 'Browse')` it prints `Home > KPI > Browse`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your function\n\necho joinWith(' > ', 'Home', 'KPI', 'Browse');\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction joinWith(string \$sep, string ...\$parts): string\n{\n    return implode(\$sep, \$parts);\n}\n\necho joinWith(' > ', 'Home', 'KPI', 'Browse');\n",
                    'check' => ['value' => 'Home > KPI > Browse'],
                    'mustUse' => ['...'],
                ],
            ],
        ],
        [
            'id' => 'scope',
            'title' => 'Variable scope, static and global',
            'minutes' => 7,
            'body' => <<<'__MD'
Functions have their **own** variables. Outside variables are not visible inside:

```php run
<?php
$plant = 'Plant A';

function show(): void
{
    echo isset($plant) ? $plant : '$plant is not visible here', "\n";
}
show();

function showParam(string $plant): void   // pass what you need
{
    echo "Got $plant\n";
}
showParam($plant);
```

## static variables keep their value between calls

```php run
<?php
function nextId(): int
{
    static $id = 0;
    return ++$id;
}
echo nextId(), nextId(), nextId(), "\n";

function config(): array
{
    static $cache = null;                 // load once per request
    return $cache ??= ['loaded_at' => microtime(true)];
}
var_dump(config() === config());
```

## global — and why to avoid it

```php run
<?php
$conn = 'fake connection';

function query(): string
{
    global $conn;           // reaches out to the global scope
    return "using $conn";
}
echo query(), "\n";
```

:::kpi Why KPI360 replaced `global $conn`
v1 did `include('../Config Directory/connect.php')` in 25 files and `global $conn` inside functions. Any code could replace `$conn`, nothing showed which functions depended on it, and tests couldn't swap it. v2 has one class, `Database::instance()`, that repositories receive — dependencies are visible and replaceable.
:::
__MD,
            'quiz' => [
                ['q' => 'Can a function read a variable defined outside it (without `global` or a parameter)?', 'options' => ['Yes', 'No'], 'answer' => 1],
                ['q' => 'What does `static $n = 0;` inside a function do?', 'options' => ['Makes $n a constant', 'Keeps $n\'s value between calls', 'Shares $n with every function'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'closures',
            'title' => 'Anonymous functions, closures and arrow functions',
            'minutes' => 12,
            'body' => <<<'__MD'
Functions are values: you can store them in variables and pass them around.

```php run
<?php
$double = function (int $n): int {
    return $n * 2;
};
echo $double(21), "\n";

// a closure "captures" outside variables with use
$rate = 0.15;
$withTax = function (float $price) use ($rate): float {
    return $price * (1 + $rate);
};
echo $withTax(100), "\n";

// arrow functions capture automatically (by value), one expression only
$withTax2 = fn(float $price): float => $price * (1 + $rate);
echo $withTax2(200), "\n";
```

## Captured by value vs by reference

```php run
<?php
$count = 0;
$incByValue = function () use ($count) { $count++; return $count; };
$incByRef   = function () use (&$count) { $count++; return $count; };

$incByValue(); $incByValue();
echo "after by-value: $count\n";
$incByRef(); $incByRef();
echo "after by-ref: $count\n";
```

## Functions that take and return functions

```php run
<?php
declare(strict_types=1);

function makeThreshold(float $limit): callable
{
    return fn(float $v): bool => $v >= $limit;
}

$passes85 = makeThreshold(85);
$values = [70, 85, 92, 60];
print_r(array_values(array_filter($values, $passes85)));

// callable strings and first-class callable syntax (PHP 8.1)
print_r(array_map('strtoupper', ['a', 'b']));
$len = strlen(...);
echo $len('hello'), "\n";
print_r(array_map(trim(...), [' x ', ' y']));
```

:::kpi Passing behaviour into a function
KPI360's router stores **callables** as route handlers and calls `($route['handler'])($params)`. `Database::transaction(callable $work)` takes your code as a closure and wraps it in BEGIN/COMMIT/ROLLBACK:

```php
$id = $db->transaction(function (Database $db) use ($kpi): int {
    $id = $db->insertReturningId('INSERT INTO kpi (...) VALUES (?, ?)', [...]);
    $db->execute('INSERT INTO kpi_entry ...', [$id]);
    return $id;
});
```
:::
__MD,
            'exercises' => [
                [
                    'title' => 'A multiplier factory',
                    'task' => "Write `multiplier(int \$by): Closure` returning a function that multiplies its argument by `\$by`. Then print `array_map(multiplier(3), [1, 2, 3])` joined with commas: `3,6,9`",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your function\n\necho implode(',', array_map(multiplier(3), [1, 2, 3]));\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction multiplier(int \$by): Closure\n{\n    return fn(int \$n): int => \$n * \$by;\n}\n\necho implode(',', array_map(multiplier(3), [1, 2, 3]));\n",
                    'check' => ['value' => '3,6,9'],
                ],
            ],
            'quiz' => [
                ['q' => 'How does an arrow function `fn() => $x` see `$x` from outside?', 'options' => ['It cannot', 'Captured automatically by value', 'Captured by reference'], 'answer' => 1],
                ['q' => 'What does `strlen(...)` create?', 'options' => ['A syntax error', 'A Closure that calls strlen', 'The length of "..."'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'recursion',
            'title' => 'Recursion',
            'minutes' => 7,
            'body' => <<<'__MD'
A recursive function calls itself on a smaller part of the problem. It needs a **base case** that stops.

```php run
<?php
function factorial(int $n): int
{
    return $n <= 1 ? 1 : $n * factorial($n - 1);
}
echo factorial(5), "\n";
```

Recursion is natural for **trees**: menus, org charts, folders, nested comments.

```php run
<?php
$org = [
    'name' => 'Plant A',
    'children' => [
        ['name' => 'Cutting', 'children' => []],
        ['name' => 'Sewing', 'children' => [
            ['name' => 'Line 1', 'children' => []],
            ['name' => 'Line 2', 'children' => []],
        ]],
    ],
];

function printTree(array $node, int $depth = 0): void
{
    echo str_repeat('  ', $depth), '- ', $node['name'], "\n";
    foreach ($node['children'] as $child) {
        printTree($child, $depth + 1);
    }
}
printTree($org);

function countNodes(array $node): int
{
    return 1 + array_sum(array_map('countNodes', $node['children']));
}
echo countNodes($org), " units\n";
```

:::warn
Each call uses memory on the stack. Very deep recursion (tens of thousands of levels) can crash; use a loop for long linear tasks.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Flatten a nested array',
                    'task' => "Write a recursive `flatten(array \$a): array` that returns every non-array value in order. `flatten([1, [2, [3, 4]], 5])` joined with commas prints `1,2,3,4,5`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction flatten(array \$a): array\n{\n    // your code\n}\n\necho implode(',', flatten([1, [2, [3, 4]], 5]));\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction flatten(array \$a): array\n{\n    \$out = [];\n    foreach (\$a as \$v) {\n        if (is_array(\$v)) {\n            \$out = [...\$out, ...flatten(\$v)];\n        } else {\n            \$out[] = \$v;\n        }\n    }\n    return \$out;\n}\n\necho implode(',', flatten([1, [2, [3, 4]], 5]));\n",
                    'check' => ['value' => '1,2,3,4,5'],
                ],
            ],
        ],
        [
            'id' => 'include-require',
            'title' => 'include, require and splitting code into files',
            'minutes' => 7,
            'body' => <<<'__MD'
Real projects span many files. Four keywords load another PHP file:

| Keyword | If the file is missing | Loads twice? |
|---|---|---|
| `include` | warning, continues | yes |
| `require` | **fatal error**, stops | yes |
| `include_once` | warning | no |
| `require_once` | fatal error | no |

Use `require` for code your app cannot run without. The sandbox has `greet.php`, `helpers.php` and `config.php` in the working folder:

```php run
<?php
require __DIR__ . '/greet.php';
require_once __DIR__ . '/helpers.php';

echo greet('Amaya'), "\n";
echo e('<script>alert(1)</script>'), "\n";
echo num(1250.50), "\n";

// a config file can RETURN a value
$config = require __DIR__ . '/config.php';
echo $config['app_name'], ' - ', implode(', ', $config['plants']), "\n";
```

```php run error
<?php
// a missing file: include warns, require stops
$ok = @include __DIR__ . '/missing.php';
var_dump($ok);
echo "still running\n";
require __DIR__ . '/missing.php';
echo "never printed\n";
```

:::kpi
`config/database.php` in KPI360 *returns* an array, and `Database::instance()` does `$config = require dirname(__DIR__, 2) . '/config/database.php';`. Classes are never `require`d by hand — an **autoloader** loads them on first use (see the Namespaces module). Only `helpers.php` (plain functions) is required directly, because autoloaders only work for classes.
:::
__MD,
        ],
    ],
];
