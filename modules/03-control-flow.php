<?php
return [
    'id' => 'control',
    'title' => 'Control Flow',
    'level' => 'Beginner',
    'summary' => 'if/else, switch, the match expression, all four loops, break/continue and template syntax.',
    'lessons' => [
        [
            'id' => 'if-else',
            'title' => 'if, elseif, else',
            'minutes' => 7,
            'body' => <<<'__MD'
```php run
<?php
$actual = 72;
$target = 80;

if ($actual >= $target) {
    echo "On target\n";
} elseif ($actual >= $target * 0.9) {
    echo "Close - within 10%\n";
} else {
    echo "Deviated - problem solving required\n";
}
```

Change `$actual` to 85 and 75 and run it again.

## Combining conditions

```php run
<?php
$role = 'REVIEWER';
$plant = 'Plant A';
$userPlant = 'Plant A';

if (($role === 'ADMIN' || $role === 'REVIEWER') && $plant === $userPlant) {
    echo "Can review this KPI\n";
}

if (!in_array($role, ['ADMIN', 'REVIEWER'], true)) {
    echo "Read only\n";
}
```

## Guard clauses: return early

Deeply nested `if`s are hard to read. Handle the bad cases first and leave:

```php run
<?php
function describe(?float $actual, float $target): string
{
    if ($actual === null) {
        return 'No value entered yet';
    }
    if ($target == 0.0) {
        return 'Target is zero - percentage not meaningful';
    }

    $pct = ($actual - $target) / $target * 100;
    return sprintf('%+.1f%% against target', $pct);
}

echo describe(null, 80), "\n";
echo describe(88, 0), "\n";
echo describe(88, 80), "\n";
```

:::kpi
`Router::dispatch()` in KPI360 is written as a series of guard clauses: wrong path → `continue`; wrong method → `continue`; bad CSRF token → return a 419 page; guard fails → return a 403 page. Only when every check passes does it call the handler. The `Score` class does the same: `if (!$this->isScored()) { return 'DRAFT'; }`.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Grade a score',
                    'task' => "Write `grade(int \$score): string` returning `A` for 90+, `B` for 75–89, `C` for 50–74 and `F` below 50. The test prints `A B C F`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction grade(int \$score): string\n{\n    // your code\n}\n\necho implode(' ', [grade(95), grade(75), grade(50), grade(10)]);\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction grade(int \$score): string\n{\n    if (\$score >= 90) {\n        return 'A';\n    }\n    if (\$score >= 75) {\n        return 'B';\n    }\n    if (\$score >= 50) {\n        return 'C';\n    }\n    return 'F';\n}\n\necho implode(' ', [grade(95), grade(75), grade(50), grade(10)]);\n",
                    'check' => ['value' => 'A B C F'],
                ],
            ],
        ],
        [
            'id' => 'switch-match',
            'title' => 'switch and match',
            'minutes' => 9,
            'since' => '8.0',
            'body' => <<<'__MD'
## switch (classic)

```php run
<?php
$status = 'DEVIATED';

switch ($status) {
    case 'DRAFT':
        echo "Not submitted\n";
        break;
    case 'ON_TARGET':
    case 'CLOSED':
        echo "All good\n";
        break;
    case 'DEVIATED':
        echo "Needs problem solving\n";
        break;          // forget this and execution "falls through" to the next case!
    default:
        echo "Unknown\n";
}
```

`switch` compares with `==` (loose) and needs `break`. Both are common sources of bugs.

## match (PHP 8) — usually the better choice

`match` is an **expression** (it returns a value), compares with `===`, has no fall-through, and throws `UnhandledMatchError` if nothing matches.

```php run
<?php
$status = 'DEVIATED';

$label = match ($status) {
    'DRAFT'               => 'Not submitted',
    'ON_TARGET', 'CLOSED' => 'All good',
    'DEVIATED'            => 'Needs problem solving',
    default               => 'Unknown',
};
echo $label, "\n";

echo match (true) { default => "match(true) is a neat trick - see below\n" };
```

## `match (true)` for ranges

```php run
<?php
function severityClass(?int $level, bool $isDeviated): string
{
    return match (true) {
        $level === null => 'is-empty',
        $level === 1    => 'is-critical',
        $isDeviated     => 'is-deviated',
        $level === 3    => 'is-marginal',
        default         => 'is-ontarget',
    };
}

echo severityClass(null, false), "\n";
echo severityClass(1, true), "\n";
echo severityClass(2, true), "\n";
echo severityClass(5, false), "\n";
```

:::kpi
That function is lifted from `src/Domain/Score.php` (`severityClass()`). KPI360 uses `match` throughout — e.g. `Direction::label()` returns `match ($this) { self::HigherBetter => 'Higher is better', ... }`. The arms are checked **top to bottom** and the first `true` wins, so the order matters.
:::

```php run
<?php
// An unmatched value throws - no silent default
try {
    echo match ('X') { 'A' => 1, 'B' => 2 };
} catch (\UnhandledMatchError $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
```
__MD,
            'exercises' => [
                [
                    'title' => 'HTTP status text',
                    'task' => "Use `match` to write `statusText(int \$code): string` returning `OK` (200), `Not Found` (404), `Method Not Allowed` (405), `Page Expired` (419), `Server Error` for 500 **and** 503, and `Unknown` otherwise. Expected:\n\n```text\nOK\nNot Found\nPage Expired\nServer Error\nServer Error\nUnknown\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction statusText(int \$code): string\n{\n    // use match\n}\n\nforeach ([200, 404, 419, 500, 503, 302] as \$c) {\n    echo statusText(\$c), \"\\n\";\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction statusText(int \$code): string\n{\n    return match (\$code) {\n        200 => 'OK',\n        404 => 'Not Found',\n        405 => 'Method Not Allowed',\n        419 => 'Page Expired',\n        500, 503 => 'Server Error',\n        default => 'Unknown',\n    };\n}\n\nforeach ([200, 404, 419, 500, 503, 302] as \$c) {\n    echo statusText(\$c), \"\\n\";\n}\n",
                    'check' => ['value' => "OK\nNot Found\nPage Expired\nServer Error\nServer Error\nUnknown"],
                    'mustUse' => ['match'],
                ],
            ],
            'quiz' => [
                ['q' => 'How does `match` compare values?', 'options' => ['`==`', '`===`'], 'answer' => 1],
                ['q' => 'What happens when no `match` arm fits and there is no default?', 'options' => ['Returns null', 'Throws UnhandledMatchError', 'Falls through'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'loops',
            'title' => 'Loops: for, while, do-while, foreach',
            'minutes' => 12,
            'body' => <<<'__MD'
## for — when you know how many times

```php run
<?php
for ($week = 1; $week <= 5; $week++) {
    echo "Week $week\n";
}
```

## while — while a condition holds

```php run
<?php
$stock = 10;
$day = 0;
while ($stock > 0) {
    $stock -= 3;
    $day++;
}
echo "Out of stock after $day days\n";
```

## do-while — runs at least once

```php run
<?php
$attempt = 0;
do {
    $attempt++;
    $roll = random_int(1, 6);
    echo "Attempt $attempt rolled $roll\n";
} while ($roll !== 6 && $attempt < 10);
```

## foreach — the loop you will use most

```php run
<?php
$targets = ['Efficiency' => 85, 'Defects ppm' => 500, 'On-time %' => 95];

foreach ($targets as $kpi => $target) {
    echo str_pad($kpi, 14), $target, "\n";
}

foreach (['Plant A', 'Plant B'] as $i => $plant) {
    echo "$i: $plant\n";
}
```

## break and continue

```php run
<?php
$values = [5, -1, 8, 0, 12, 99, 3];

foreach ($values as $v) {
    if ($v <= 0) {
        continue;        // skip this one
    }
    if ($v === 99) {
        echo "Sentinel found, stopping\n";
        break;           // leave the loop
    }
    echo "Processing $v\n";
}
```

`break 2;` leaves two nested loops at once.

## Changing elements while looping

```php run
<?php
$prices = [10, 20, 30];

foreach ($prices as &$p) {   // & = work on the real element
    $p *= 1.1;
}
unset($p);                   // IMPORTANT: break the reference afterwards

print_r($prices);
```

:::warn Always `unset()` a foreach reference
After `foreach ($a as &$v)`, `$v` still points at the last element. A later `foreach ($a as $v)` would overwrite it. Better still, build a new array with `array_map`.
:::

## Nested loops

```php run
<?php
// A small multiplication grid
for ($r = 1; $r <= 4; $r++) {
    for ($c = 1; $c <= 4; $c++) {
        echo str_pad((string) ($r * $c), 4, ' ', STR_PAD_LEFT);
    }
    echo "\n";
}
```
__MD,
            'exercises' => [
                [
                    'title' => 'FizzBuzz',
                    'task' => 'Print the numbers 1 to 15, one per line. For multiples of 3 print `Fizz`, for multiples of 5 print `Buzz`, for multiples of both print `FizzBuzz`.',
                    'starter' => "<?php\n\n",
                    'solution' => "<?php\nfor (\$i = 1; \$i <= 15; \$i++) {\n    echo match (true) {\n        \$i % 15 === 0 => 'FizzBuzz',\n        \$i % 3 === 0  => 'Fizz',\n        \$i % 5 === 0  => 'Buzz',\n        default        => \$i,\n    }, \"\\n\";\n}\n",
                    'hint' => 'Check for 15 (both) first. `$i % 3 === 0` means "divisible by 3".',
                    'check' => ['value' => "1\n2\nFizz\n4\nBuzz\nFizz\n7\n8\nFizz\nBuzz\n11\nFizz\n13\n14\nFizzBuzz"],
                ],
                [
                    'title' => 'Count deviations',
                    'task' => "Loop over `\$entries` (each item is `['actual' => .., 'target' => ..]`). Count how many have `actual < target` and print `2 of 4 deviated`.",
                    'starter' => "<?php\n\$entries = [\n    ['actual' => 88, 'target' => 85],\n    ['actual' => 70, 'target' => 85],\n    ['actual' => 91, 'target' => 95],\n    ['actual' => 99, 'target' => 95],\n];\n\n",
                    'solution' => "<?php\n\$entries = [\n    ['actual' => 88, 'target' => 85],\n    ['actual' => 70, 'target' => 85],\n    ['actual' => 91, 'target' => 95],\n    ['actual' => 99, 'target' => 95],\n];\n\n\$count = 0;\nforeach (\$entries as \$e) {\n    if (\$e['actual'] < \$e['target']) {\n        \$count++;\n    }\n}\necho \"\$count of \" . count(\$entries) . \" deviated\";\n",
                    'check' => ['value' => '2 of 4 deviated'],
                ],
            ],
            'quiz' => [
                ['q' => 'Which loop always runs its body at least once?', 'options' => ['while', 'do-while', 'for'], 'answer' => 1],
                ['q' => 'What does `continue` do?', 'options' => ['Leaves the loop', 'Skips to the next iteration', 'Restarts the loop from the beginning'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'alt-syntax',
            'title' => 'Alternative syntax for templates',
            'minutes' => 6,
            'body' => <<<'__MD'
In files that are mostly HTML, braces get lost between tags. PHP offers a colon syntax: `if: ... endif;`, `foreach: ... endforeach;`, `for: ... endfor;`, `while: ... endwhile;`, `switch: ... endswitch;`.

```php run
<?php
$kpis = [
    ['code' => 'EFF-01', 'name' => 'Line efficiency', 'deviated' => false],
    ['code' => 'DEF-02', 'name' => 'Defects <ppm>',   'deviated' => true],
];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<h2>KPIs</h2>
<?php if ($kpis === []): ?>
    <p>No KPIs yet.</p>
<?php else: ?>
    <table>
        <tr><th>Code</th><th>Name</th><th>Status</th></tr>
        <?php foreach ($kpis as $k): ?>
            <tr>
                <td><?= $e($k['code']) ?></td>
                <td><?= $e($k['name']) ?></td>
                <td style="color: <?= $k['deviated'] ? '#b4232b' : '#2c6e49' ?>">
                    <?= $k['deviated'] ? 'Deviated' : 'On target' ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
```

Notice `Defects <ppm>` displays correctly in the preview — because it was escaped. Without escaping, the browser would treat `<ppm>` as a tag. More on this in the security lessons.

:::kpi
Every file in `views/` of KPI360 is a plain PHP template written this way, e.g. `views/kpi/browse.php`: `<?php foreach ($kpis as $kpi): ?> ... <?= e($kpi['kpi_name']) ?> ... <?php endforeach; ?>`. The rule: every echoed value goes through `e()`.
:::
__MD,
        ],
    ],
];
