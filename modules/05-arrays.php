<?php
return [
    'id' => 'arrays',
    'title' => 'Arrays',
    'level' => 'Beginner',
    'summary' => 'Indexed, associative and nested arrays, the must-know array functions, sorting, map/filter/reduce and destructuring.',
    'lessons' => [
        [
            'id' => 'array-basics',
            'title' => 'Indexed, associative and nested arrays',
            'minutes' => 10,
            'body' => <<<'__MD'
A PHP array is an **ordered map**: a list of key → value pairs. Keys are ints or strings.

```php run
<?php
// Indexed (keys 0, 1, 2 ...)
$plants = ['Plant A', 'Plant B', 'Plant C'];
echo $plants[0], "\n";
$plants[] = 'Plant D';            // append
echo count($plants), " plants\n";

// Associative (named keys)
$kpi = [
    'code'      => 'EFF-01',
    'name'      => 'Line efficiency',
    'direction' => 'HIGHER_BETTER',
    'target'    => 85,
];
echo $kpi['name'], "\n";
$kpi['actual'] = 88.5;            // add a key
unset($kpi['direction']);         // remove a key
print_r($kpi);
```

## Nested arrays (rows from a database look like this)

```php run
<?php
$rows = [
    ['id' => 1, 'plant' => 'Plant A', 'kpis' => ['EFF-01', 'DEF-02']],
    ['id' => 2, 'plant' => 'Plant B', 'kpis' => ['OTD-03']],
];

echo $rows[0]['kpis'][1], "\n";          // DEF-02

foreach ($rows as $row) {
    echo $row['plant'], ': ', implode(', ', $row['kpis']), "\n";
}

$rows[1]['kpis'][] = 'ABS-05';
echo json_encode($rows, JSON_PRETTY_PRINT), "\n";
```

## Keys to remember

```php run
<?php
$a = [5 => 'a', 'b', '7' => 'c', 'd'];   // '7' becomes int 7
var_dump($a);

var_dump(array_is_list(['x', 'y']));          // true  (keys 0..n-1)
var_dump(array_is_list([1 => 'x', 2 => 'y'])); // false
```

## Checking for keys and values

```php run
<?php
$roles = ['ADMIN', 'REVIEWER', 'USER'];
$user = ['name' => 'Ann', 'phone' => null];

var_dump(in_array('REVIEWER', $roles, true));
var_dump(in_array(0, ['a', 'b']));            // false in PHP 8, but...
var_dump(in_array('1e1', ['10']));            // true! loose numeric comparison
var_dump(in_array('1e1', ['10'], true));      // false with strict mode

var_dump(isset($user['phone']));              // false (null)
var_dump(array_key_exists('phone', $user));   // true
var_dump(array_search('USER', $roles));       // 2
```

:::kpi Always pass `true` to `in_array()`
KPI360 uses strict `in_array($column, $allowed, true)` in `Database::assertColumn()` and `in_array($remote, [...], true)`-style checks everywhere. Loose comparison can let `"1e1"` match `"10"` or `0` match unexpected strings.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Build and read an array',
                    'task' => "Create an associative array `\$user` with keys `name` → `Kasun`, `role` → `REVIEWER`, `plant` → `Plant B`. Then print `Kasun (REVIEWER) - Plant B`.",
                    'starter' => "<?php\n\n",
                    'solution' => "<?php\n\$user = ['name' => 'Kasun', 'role' => 'REVIEWER', 'plant' => 'Plant B'];\necho \"{\$user['name']} ({\$user['role']}) - {\$user['plant']}\";\n",
                    'check' => ['value' => 'Kasun (REVIEWER) - Plant B'],
                ],
            ],
            'quiz' => [
                ['q' => 'What does `$list[] = "x";` do?', 'options' => ['Replaces the array', 'Appends "x"', 'Creates an error'], 'answer' => 1],
                ['q' => 'Which tells you a key exists even if its value is null?', 'options' => ['`isset()`', '`array_key_exists()`', '`empty()`'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'array-functions',
            'title' => 'Must-know array functions',
            'minutes' => 12,
            'body' => <<<'__MD'
```php run
<?php
$a = ['x' => 1, 'y' => 2];
$b = ['y' => 20, 'z' => 30];

print_r(array_keys($a));
print_r(array_values($a));
print_r(array_merge($a, $b));        // later string keys win
print_r($a + $b);                     // union: earlier keys win
print_r(array_merge([1, 2], [3]));   // int keys are renumbered
print_r(array_combine(['a', 'b'], [1, 2]));
print_r(array_flip(['a' => 1, 'b' => 2]));
```

```php run
<?php
$n = [4, 8, 15, 16, 23, 42];

echo array_sum($n), ' ', array_product([2, 3]), ' ', max($n), ' ', min($n), "\n";
print_r(array_slice($n, 1, 3));
print_r(array_reverse($n));
print_r(array_unique([1, 2, 2, 3, 3, 3]));
print_r(array_count_values(['a', 'b', 'a']));
print_r(range(1, 10, 3));
print_r(array_chunk($n, 4));
print_r(array_fill_keys(['a', 'b'], 0));
echo array_key_first(['p' => 1, 'q' => 2]), array_key_last(['p' => 1, 'q' => 2]), "\n";
```

## array_column — the database-rows superpower

```php run
<?php
$rows = [
    ['id' => 10, 'code' => 'EFF-01', 'plant' => 'A'],
    ['id' => 11, 'code' => 'DEF-02', 'plant' => 'B'],
    ['id' => 12, 'code' => 'OTD-03', 'plant' => 'A'],
];

print_r(array_column($rows, 'code'));          // just one column
print_r(array_column($rows, 'code', 'id'));    // id => code lookup
print_r(array_column($rows, null, 'code'));    // index rows by code
```

## Adding and removing at the ends

```php run
<?php
$queue = ['b', 'c'];
array_push($queue, 'd');      // same as $queue[] = 'd'
array_unshift($queue, 'a');   // add at start
echo array_pop($queue), ' ', array_shift($queue), "\n";
print_r($queue);

$items = ['a', 'b', 'c', 'd'];
array_splice($items, 1, 2, ['X']);   // remove 2 from index 1, insert X
print_r($items);
```

## Set operations

```php run
<?php
$assigned = ['EFF-01', 'DEF-02', 'OTD-03'];
$submitted = ['EFF-01', 'OTD-03'];

print_r(array_values(array_diff($assigned, $submitted)));   // still missing
print_r(array_intersect($assigned, $submitted));
print_r(array_diff_key(['a' => 1, 'b' => 2], ['a' => 0]));
```
__MD,
            'exercises' => [
                [
                    'title' => 'Who has not submitted?',
                    'task' => "Print the names of users who have **not** submitted, one per line, using `array_diff`. Expected:\n\n```text\nKasun\nRavi\n```",
                    'starter' => "<?php\n\$all = ['Amaya', 'Kasun', 'Nimali', 'Ravi'];\n\$submitted = ['Nimali', 'Amaya'];\n\n",
                    'solution' => "<?php\n\$all = ['Amaya', 'Kasun', 'Nimali', 'Ravi'];\n\$submitted = ['Nimali', 'Amaya'];\n\necho implode(\"\\n\", array_diff(\$all, \$submitted));\n",
                    'check' => ['value' => "Kasun\nRavi"],
                    'mustUse' => ['array_diff'],
                ],
                [
                    'title' => 'Lookup table',
                    'task' => "Use `array_column` to build a `code => name` lookup from `\$rows`, then print the name for `DEF-02`. Expected: `Defects ppm`",
                    'starter' => "<?php\n\$rows = [\n    ['code' => 'EFF-01', 'name' => 'Line efficiency'],\n    ['code' => 'DEF-02', 'name' => 'Defects ppm'],\n];\n\n",
                    'solution' => "<?php\n\$rows = [\n    ['code' => 'EFF-01', 'name' => 'Line efficiency'],\n    ['code' => 'DEF-02', 'name' => 'Defects ppm'],\n];\n\n\$names = array_column(\$rows, 'name', 'code');\necho \$names['DEF-02'];\n",
                    'check' => ['value' => 'Defects ppm'],
                    'mustUse' => ['array_column'],
                ],
            ],
            'quiz' => [
                ['q' => '`array_merge(["a"=>1], ["a"=>2])` gives…', 'options' => ['`["a"=>1]`', '`["a"=>2]`', '`["a"=>[1,2]]`'], 'answer' => 1, 'why' => 'With string keys the later array wins. With `+` the earlier one wins.'],
            ],
        ],
        [
            'id' => 'sorting',
            'title' => 'Sorting arrays',
            'minutes' => 9,
            'body' => <<<'__MD'
Sorting functions change the array **in place** and return `true`.

| Function | Sorts by | Keeps keys? |
|---|---|---|
| `sort` / `rsort` | value asc / desc | No (re-indexes) |
| `asort` / `arsort` | value asc / desc | Yes |
| `ksort` / `krsort` | key asc / desc | Yes |
| `usort` / `uasort` / `uksort` | your own comparison | No / Yes / Yes |
| `natsort`, `natcasesort` | "natural" order (`file2` < `file10`) | Yes |

```php run
<?php
$scores = ['Plant C' => 78, 'Plant A' => 92, 'Plant B' => 85];

$copy = $scores; sort($copy);   print_r($copy);
$copy = $scores; asort($copy);  print_r($copy);
$copy = $scores; arsort($copy); print_r($copy);
$copy = $scores; ksort($copy);  print_r($copy);

$files = ['week10', 'week2', 'week1'];
sort($files); print_r($files);
natsort($files); print_r($files);
```

## usort with the spaceship operator

```php run
<?php
$kpis = [
    ['code' => 'OTD-03', 'level' => 2, 'name' => 'On-time'],
    ['code' => 'EFF-01', 'level' => 5, 'name' => 'Efficiency'],
    ['code' => 'DEF-02', 'level' => 2, 'name' => 'Defects'],
];

// worst level first, then by name
usort($kpis, fn(array $a, array $b): int =>
    [$a['level'], $a['name']] <=> [$b['level'], $b['name']]
);

foreach ($kpis as $k) {
    echo "{$k['level']} {$k['name']}\n";
}
```

:::tip Compare arrays for multi-column sorts
`[$a['level'], $a['name']] <=> [$b['level'], $b['name']]` compares the first elements, then the second if equal. For descending, swap `$a` and `$b` for that column: `[$b['score'], $a['name']] <=> [$a['score'], $b['name']]`.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Leaderboard',
                    'task' => "Sort the plants by score **highest first** (keep the names) and print `name: score` lines. Expected:\n\n```text\nPlant A: 92\nPlant B: 85\nPlant C: 78\n```",
                    'starter' => "<?php\n\$scores = ['Plant C' => 78, 'Plant A' => 92, 'Plant B' => 85];\n\n",
                    'solution' => "<?php\n\$scores = ['Plant C' => 78, 'Plant A' => 92, 'Plant B' => 85];\n\narsort(\$scores);\nforeach (\$scores as \$plant => \$score) {\n    echo \"\$plant: \$score\\n\";\n}\n",
                    'check' => ['value' => "Plant A: 92\nPlant B: 85\nPlant C: 78"],
                ],
            ],
        ],
        [
            'id' => 'map-filter-reduce',
            'title' => 'array_map, array_filter, array_reduce',
            'minutes' => 12,
            'body' => <<<'__MD'
These three replace most hand-written loops and make the intent obvious.

- `array_map(fn, $array)` → **transform** every element (same count out).
- `array_filter($array, fn)` → **keep** elements where fn returns true (keys preserved!).
- `array_reduce($array, fn, $initial)` → **combine** everything into one value.

```php run
<?php
$actuals = [88.5, 640, 91, 4.2, 2.4];

$rounded = array_map(fn($v) => round($v), $actuals);
print_r($rounded);

$big = array_filter($actuals, fn($v) => $v > 50);
print_r($big);                          // note the keys: 0, 1, 2
print_r(array_values($big));            // re-index

$total = array_reduce($actuals, fn($carry, $v) => $carry + $v, 0);
echo $total, "\n";
```

## Working with rows

```php run
<?php
$kpis = [
    ['code' => 'EFF-01', 'target' => 85,  'actual' => 88.5, 'dir' => 'HIGHER'],
    ['code' => 'DEF-02', 'target' => 500, 'actual' => 640,  'dir' => 'LOWER'],
    ['code' => 'OTD-03', 'target' => 95,  'actual' => 91,   'dir' => 'HIGHER'],
];

$isMet = fn(array $k): bool => $k['dir'] === 'HIGHER'
    ? $k['actual'] >= $k['target']
    : $k['actual'] <= $k['target'];

$deviated = array_filter($kpis, fn($k) => !$isMet($k));
echo 'Deviated: ', implode(', ', array_column($deviated, 'code')), "\n";

$labels = array_map(
    fn($k) => sprintf('%s %s', $k['code'], $isMet($k) ? '✓' : '✗'),
    $kpis
);
echo implode("\n", $labels), "\n";

// array_map with keys: pass array_keys as a second array
$map = ['a' => 1, 'b' => 2];
print_r(array_map(fn($k, $v) => "$k=$v", array_keys($map), $map));

// filter by key
print_r(array_filter(['id' => 1, '_csrf' => 'x', 'name' => 'A'], fn($k) => $k[0] !== '_', ARRAY_FILTER_USE_KEY));
```

:::new PHP 8.4: array_find, array_any, array_all
```php
array_find($kpis, fn($k) => $k['code'] === 'DEF-02');   // first match or null
array_any($kpis, fn($k) => $k['actual'] < 0);          // bool
array_all($kpis, fn($k) => $k['target'] > 0);          // bool
array_find_key($kpis, fn($k) => $k['dir'] === 'LOWER');
```
:::

```php run
<?php
$kpis = [['code' => 'EFF-01', 'actual' => 88], ['code' => 'DEF-02', 'actual' => 640]];
var_dump(array_find($kpis, fn($k) => $k['actual'] > 100)['code']);
var_dump(array_any($kpis, fn($k) => $k['actual'] < 0));
var_dump(array_all($kpis, fn($k) => $k['actual'] > 0));
```
__MD,
            'exercises' => [
                [
                    'title' => 'Average of active users\' scores',
                    'task' => "Using `array_filter` and `array_map` (or `array_column`), compute the average score of **active** users and print it rounded to 1 decimal. Expected: `84.5`",
                    'starter' => "<?php\n\$users = [\n    ['name' => 'Amaya', 'active' => true,  'score' => 90],\n    ['name' => 'Kasun', 'active' => false, 'score' => 40],\n    ['name' => 'Ravi',  'active' => true,  'score' => 79],\n];\n\n",
                    'solution' => "<?php\n\$users = [\n    ['name' => 'Amaya', 'active' => true,  'score' => 90],\n    ['name' => 'Kasun', 'active' => false, 'score' => 40],\n    ['name' => 'Ravi',  'active' => true,  'score' => 79],\n];\n\n\$active = array_filter(\$users, fn(\$u) => \$u['active']);\n\$scores = array_map(fn(\$u) => \$u['score'], \$active);\necho round(array_sum(\$scores) / count(\$scores), 1);\n",
                    'check' => ['value' => '84.5'],
                    'mustUse' => ['array_filter'],
                ],
                [
                    'title' => 'Total with reduce',
                    'task' => "Use `array_reduce` to total the `qty * price` of the order lines and print `Total: 146.5`",
                    'starter' => "<?php\n\$lines = [\n    ['qty' => 2, 'price' => 50],\n    ['qty' => 3, 'price' => 15.5],\n];\n\n",
                    'solution' => "<?php\n\$lines = [\n    ['qty' => 2, 'price' => 50],\n    ['qty' => 3, 'price' => 15.5],\n];\n\n\$total = array_reduce(\$lines, fn(\$sum, \$l) => \$sum + \$l['qty'] * \$l['price'], 0);\necho \"Total: \$total\";\n",
                    'check' => ['value' => 'Total: 146.5'],
                    'mustUse' => ['array_reduce'],
                ],
            ],
            'quiz' => [
                ['q' => 'After `array_filter`, why might you call `array_values`?', 'options' => ['To sort it', 'To re-index keys 0..n-1', 'To remove nulls'], 'answer' => 1, 'why' => 'array_filter keeps the original keys, so a JSON encode would produce an object instead of a list.'],
            ],
        ],
        [
            'id' => 'destructuring',
            'title' => 'Destructuring and the spread operator',
            'minutes' => 7,
            'body' => <<<'__MD'
```php run
<?php
// List destructuring
[$start, $end] = explode(' - ', '07:30 - 08:30');
echo "From $start to $end\n";

// Skip elements
[, $second, , $fourth] = [1, 2, 3, 4];
echo "$second $fourth\n";

// Keyed destructuring
['code' => $code, 'target' => $target] = ['code' => 'EFF-01', 'target' => 85, 'x' => 1];
echo "$code -> $target\n";

// In foreach
$slots = [['07:30', '08:30'], ['08:30', '09:30']];
foreach ($slots as [$from, $to]) {
    echo "$from-$to\n";
}

// Swap
$a = 1; $b = 2;
[$a, $b] = [$b, $a];
echo "$a $b\n";
```

## Spread `...`

```php run
<?php
$base = ['ADMIN', 'REVIEWER'];
$all = [...$base, 'USER', ...['GUEST']];
print_r($all);

// string keys are kept (PHP 8.1+)
$defaults = ['debug' => false, 'lang' => 'en'];
$config = [...$defaults, 'debug' => true];
print_r($config);

// spread into function arguments
$parts = [2026, 12, 6];
echo implode('-', $parts), ' => ', checkdate(...[12, 6, 2026]) ? 'valid' : 'invalid', "\n";
```

## compact() and extract()

```php run
<?php
$title = 'KPI Browse';
$count = 12;
$data = compact('title', 'count');     // ['title' => ..., 'count' => ...]
print_r($data);

extract(['plant' => 'Plant A'], EXTR_SKIP);   // creates $plant
echo $plant, "\n";
```

:::kpi
`View::capture()` in KPI360 calls `extract(array_merge(self::$shared, $data), EXTR_SKIP);` so a template can write `$kpis` instead of `$data['kpis']`. `EXTR_SKIP` means an existing variable (like `$file`) is never overwritten by data. Only use `extract()` on arrays **you** built — never on `$_GET`/`$_POST`.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Parse a time slot',
                    'task' => "Destructure the result of `explode` into `\$from` and `\$to`, then print `Slot starts 07:30, ends 08:30`.",
                    'starter' => "<?php\n\$slot = '07:30-08:30';\n\n",
                    'solution' => "<?php\n\$slot = '07:30-08:30';\n\n[\$from, \$to] = explode('-', \$slot);\necho \"Slot starts \$from, ends \$to\";\n",
                    'check' => ['value' => 'Slot starts 07:30, ends 08:30'],
                ],
            ],
        ],
    ],
];
