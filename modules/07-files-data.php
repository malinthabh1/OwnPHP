<?php
return [
    'id' => 'data',
    'title' => 'Files, CSV, JSON & Dates',
    'level' => 'Intermediate',
    'summary' => 'Read and write files, process CSV imports, encode/decode JSON safely, and handle dates, times and time zones correctly.',
    'lessons' => [
        [
            'id' => 'files',
            'title' => 'Reading and writing files',
            'minutes' => 10,
            'body' => <<<'__MD'
Each run has a working folder containing `notes.txt`, `kpi.csv`, `users.json`, `config.php`, `helpers.php` and `greet.php`.

## The quick way

```php run
<?php
$text = file_get_contents('notes.txt');
echo $text, "\n";

$lines = file('notes.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
echo count($lines), " lines; second: {$lines[1]}\n";

file_put_contents('log.txt', date('H:i:s') . " started\n");
file_put_contents('log.txt', "another line\n", FILE_APPEND | LOCK_EX);
echo file_get_contents('log.txt');

var_dump(file_exists('log.txt'), is_file('nope.txt'), filesize('notes.txt'));
print_r(array_values(array_diff(scandir('.'), ['.', '..'])));
```

## Streaming line by line (large files)

`file()` loads everything into memory. For big files open a handle and read one line at a time:

```php run
<?php
$h = fopen('notes.txt', 'r');
if ($h === false) {
    exit('Cannot open file');
}
$n = 0;
while (($line = fgets($h)) !== false) {
    $n++;
    echo $n, ': ', rtrim($line), "\n";
}
fclose($h);

// modes: r read, w write (truncate), a append, x create-new, r+ read/write
$out = fopen('report.txt', 'w');
fwrite($out, "Report\n======\n");
fprintf($out, "%s: %d%%\n", 'EFF-01', 88);
fclose($out);
echo file_get_contents('report.txt');
```

## Paths and directories

```php run
<?php
@mkdir('exports/2026', 0775, true);       // recursive
file_put_contents('exports/2026/a.txt', 'x');
echo realpath('exports') !== false ? "exports exists\n" : '';
print_r(glob('exports/*/*.txt'));
echo pathinfo('exports/2026/a.txt', PATHINFO_EXTENSION), "\n";
echo basename('/var/www/kpi/report.pdf'), ' ', dirname('/var/www/kpi/report.pdf'), "\n";
unlink('exports/2026/a.txt'); rmdir('exports/2026'); rmdir('exports');
```

:::danger Never build file paths from user input
`file_get_contents('uploads/' . $_GET['file'])` lets an attacker request `../../config/database.php`. Use `basename()`, a whitelist, or look up the file by an ID you store yourself. This sandbox uses PHP's `open_basedir` so scripts can't leave their folder — try `file_get_contents('C:/Windows/win.ini')`.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Count words',
                    'task' => "Read `notes.txt` and print how many lines contain the word `server` (case-insensitive). Expected: `1`",
                    'starter' => "<?php\n\n",
                    'solution' => "<?php\n\$lines = file('notes.txt', FILE_IGNORE_NEW_LINES);\n\$count = count(array_filter(\$lines, fn(\$l) => stripos(\$l, 'server') !== false));\necho \$count;\n",
                    'check' => ['value' => '1'],
                ],
            ],
        ],
        [
            'id' => 'csv',
            'title' => 'Working with CSV',
            'minutes' => 10,
            'body' => <<<'__MD'
CSV is the everyday format for imports and exports (Excel can open and save it).

```php run
<?php
$h = fopen('kpi.csv', 'r');
$header = fgetcsv($h, escape: '');          // first row = column names
$rows = [];
while (($cols = fgetcsv($h, escape: '')) !== false) {
    $rows[] = array_combine($header, $cols);   // ['code' => 'EFF-01', ...]
}
fclose($h);

foreach ($rows as $r) {
    printf("%-7s %-20s target %6s actual %6s\n", $r['code'], $r['name'], $r['target'], $r['actual']);
}
```

## Validating imported rows

Imported data is **user input**. Validate each row and collect errors with the row number instead of stopping at the first problem:

```php run
<?php
$csv = "code,target\nEFF-01,85\nBAD,abc\nOTD-03,\nDEF-02,500";
$lines = array_map(fn($l) => str_getcsv($l, escape: ''), explode("\n", $csv));
$header = array_shift($lines);

$valid = [];
$errors = [];
foreach ($lines as $i => $cols) {
    $rowNo = $i + 2;                         // +1 header, +1 human counting
    $row = array_combine($header, $cols);
    if (!preg_match('/^[A-Z]{3}-\d{2}$/', $row['code'])) {
        $errors[] = "Row $rowNo: invalid code '{$row['code']}'";
        continue;
    }
    if (!is_numeric($row['target'])) {
        $errors[] = "Row $rowNo: target must be a number";
        continue;
    }
    $valid[] = ['code' => $row['code'], 'target' => (float) $row['target']];
}
echo count($valid), " valid rows\n", implode("\n", $errors), "\n";
```

## Writing CSV

```php run
<?php
$out = fopen('export.csv', 'w');
fwrite($out, "\xEF\xBB\xBF");                         // UTF-8 BOM so Excel shows ශ්‍රී correctly
fputcsv($out, ['Code', 'Name', 'Note'], escape: '');
fputcsv($out, ['EFF-01', 'Line efficiency', 'Contains, a comma'], escape: '');
fputcsv($out, ['DEF-02', 'Defects "ppm"', 'Quotes are doubled'], escape: '');
fclose($out);
echo file_get_contents('export.csv');
```

:::danger CSV injection
A cell beginning with `=`, `+`, `-` or `@` is run as a formula by Excel. When exporting user-entered text, prefix such values with a `'`.
:::

:::kpi
KPI360's bulk KPI upload (`views/kpi/add_bulk_result.php`) reports results **per row**, just like the example: what was created, what was skipped and why — and the whole import runs inside a database transaction so a failure leaves nothing half-imported.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'KPIs per direction',
                    'task' => "Read `kpi.csv` and print the number of KPIs per `direction`, sorted by direction name. Expected:\n\n```text\nBAND: 1\nHIGHER_BETTER: 2\nLOWER_BETTER: 2\n```",
                    'starter' => "<?php\n\n",
                    'solution' => "<?php\n\$rows = array_map(fn(\$l) => str_getcsv(\$l, escape: ''), file('kpi.csv', FILE_IGNORE_NEW_LINES));\n\$header = array_shift(\$rows);\n\$counts = array_count_values(array_column(array_map(fn(\$r) => array_combine(\$header, \$r), \$rows), 'direction'));\nksort(\$counts);\nforeach (\$counts as \$dir => \$n) {\n    echo \"\$dir: \$n\\n\";\n}\n",
                    'hint' => '`array_count_values(array_column($rows, "direction"))` then `ksort()`.',
                    'check' => ['value' => "BAND: 1\nHIGHER_BETTER: 2\nLOWER_BETTER: 2"],
                ],
            ],
        ],
        [
            'id' => 'json',
            'title' => 'JSON encode and decode',
            'minutes' => 9,
            'body' => <<<'__MD'
```php run
<?php
$data = [
    'plant' => 'Plant A',
    'kpis' => [
        ['code' => 'EFF-01', 'actual' => 88.5, 'deviated' => false],
        ['code' => 'DEF-02', 'actual' => null, 'deviated' => true],
    ],
    'unicode' => 'ශ්‍රී / café',
];

echo json_encode($data), "\n\n";
echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
```

## Decoding

```php run
<?php
$json = file_get_contents('users.json');

$asArrays = json_decode($json, true);              // associative arrays
echo $asArrays[0]['name'], "\n";

$asObjects = json_decode($json);                   // stdClass objects
echo $asObjects[1]->role, "\n";

// Errors: without flags json_decode just returns null
var_dump(json_decode('{bad json'));
echo json_last_error_msg(), "\n";

try {
    json_decode('{bad json', true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    echo 'JsonException: ', $e->getMessage(), "\n";
}
var_dump(json_validate('{"ok": true}'));            // PHP 8.3
```

## Lists vs objects

```php run
<?php
echo json_encode([1, 2, 3]), "\n";                       // [1,2,3]
echo json_encode([1 => 'a', 2 => 'b']), "\n";           // {"1":"a","2":"b"} !
echo json_encode(array_values([1 => 'a', 2 => 'b'])), "\n";
echo json_encode([]), ' ', json_encode(new stdClass()), "\n";
echo json_encode(0.1 + 0.2), "\n";
```

:::kpi JSON inside a `<script>` tag
KPI360 rule: *"JSON in scripts with the `JSON_HEX_*` flags"*. Without them a value like `</script><script>alert(1)</script>` inside `json_encode()` output would close the script tag early. `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` turn `<`, `>`, `&`, `'`, `"` into `\u003C`-style escapes. This training's own `index.php` embeds its lesson data the same way.
:::

```php run
<?php
$evil = ['name' => '</script><script>alert(1)</script>'];
echo json_encode($evil), "\n";
echo json_encode($evil, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Active users as JSON',
                    'task' => "Load `users.json`, keep only active users, and print a JSON **list** of their names: `[\"Amaya Perera\",\"Kasun Silva\",\"Ravi Kumar\"]`",
                    'starter' => "<?php\n\n",
                    'solution' => "<?php\n\$users = json_decode(file_get_contents('users.json'), true, 512, JSON_THROW_ON_ERROR);\n\$active = array_filter(\$users, fn(\$u) => \$u['active']);\necho json_encode(array_values(array_column(\$active, 'name')));\n",
                    'hint' => 'Remember `array_values()` — otherwise the keys 0, 1, 3 make it a JSON object.',
                    'check' => ['value' => '["Amaya Perera","Kasun Silva","Ravi Kumar"]'],
                ],
            ],
            'quiz' => [
                ['q' => 'What does `json_encode([1 => "a"])` produce?', 'options' => ['`["a"]`', '`{"1":"a"}`'], 'answer' => 1, 'why' => 'Only arrays with keys 0..n-1 become JSON lists.'],
                ['q' => 'Which flag makes `json_decode` throw on bad input?', 'options' => ['`JSON_ERROR`', '`JSON_THROW_ON_ERROR`', '`JSON_STRICT`'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'dates',
            'title' => 'Dates, times and time zones',
            'minutes' => 14,
            'body' => <<<'__MD'
## The basics: date() and time()

```php run
<?php
echo time(), "  (Unix timestamp: seconds since 1970-01-01 UTC)\n";
echo date('Y-m-d H:i:s'), "\n";
echo date('D, d M Y'), "\n";
echo date('l jS \of F Y'), "\n";
echo date('W'), "  (ISO week number)\n";
echo date('Y-m-d', strtotime('+1 week')), "\n";
```

| Format | Meaning | Example |
|---|---|---|
| `Y` `m` `d` | year, month, day (zero-padded) | 2026 12 06 |
| `H` `i` `s` | 24h hour, minutes, seconds | 07 30 00 |
| `D` / `l` | short / full day name | Sun / Sunday |
| `M` / `F` | short / full month | Dec / December |
| `N` | ISO day of week, 1 = Monday | 7 |
| `W` / `o` | ISO week / ISO week-year | 49 / 2026 |
| `t` | days in the month | 31 |

## Use DateTimeImmutable

`DateTimeImmutable` methods return a **new** object; the original never changes. (With mutable `DateTime`, `$end = $start->modify('+1 day')` silently changes `$start` too.)

```php run
<?php
$start = new DateTimeImmutable('2026-12-06 07:30');
$end = $start->modify('+90 minutes');
echo $start->format('H:i'), ' - ', $end->format('H:i'), "\n";

$monday = $start->modify('monday this week');
echo 'Week starts ', $monday->format('D Y-m-d'), "\n";
echo 'Month ends ', $start->modify('last day of this month')->format('Y-m-d'), "\n";

$due = new DateTimeImmutable('2026-12-31');
$diff = $start->diff($due);
echo "$diff->days days left ({$diff->m} months {$diff->d} days)\n";
var_dump($due > $start);                    // objects compare naturally
```

## Strict parsing of user input

```php run
<?php
function validDate(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $parsed !== false && $parsed->format('Y-m-d') === $value ? $value : null;
}

foreach (['2026-12-06', '2026-02-30', '06/12/2026', '2026-1-5'] as $d) {
    echo str_pad($d, 12), var_export(validDate($d), true), "\n";
}

// Without the round-trip check, PHP "fixes" Feb 30 to Mar 2:
echo DateTimeImmutable::createFromFormat('!Y-m-d', '2026-02-30')->format('Y-m-d'), "\n";
```

:::kpi
That function is `Input::date()` from KPI360. The `!` resets unspecified fields to zero (otherwise the current time leaks in), and the `format() === $value` round-trip rejects overflowing dates like `2026-02-30`. `Input::time()` does the same for `H:i` / `H:i:s` so `25:99` never reaches `CAST(? AS TIME)` in SQL Server.
:::

## Periods and intervals

```php run
<?php
$period = new DatePeriod(
    new DateTimeImmutable('2026-12-01'),
    new DateInterval('P1W'),            // P = period, 1W = one week
    new DateTimeImmutable('2026-12-31'),
);
foreach ($period as $week) {
    echo 'Week ', $week->format('W'), ' starts ', $week->format('D d M'), "\n";
}
echo (new DateInterval('PT1H30M'))->format('%h h %i min'), "\n";
```

## Time zones

```php run
<?php
$utc = new DateTimeImmutable('2026-12-06 08:00', new DateTimeZone('UTC'));
foreach (['Asia/Colombo', 'Asia/Amman', 'Europe/London', 'America/New_York'] as $tz) {
    echo str_pad($tz, 18), $utc->setTimezone(new DateTimeZone($tz))->format('Y-m-d H:i T P'), "\n";
}
echo date_default_timezone_get(), "\n";
```

:::tip Store UTC, display local
Store timestamps in UTC (or with an offset) in the database, convert to the user's time zone only for display, and set `date.timezone` in php.ini so `date()` never guesses.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Working days',
                    'task' => "Count the weekdays (Mon–Fri) from 2026-12-01 to 2026-12-31 inclusive and print `23 working days`.",
                    'starter' => "<?php\n\$start = new DateTimeImmutable('2026-12-01');\n\$end = new DateTimeImmutable('2026-12-31');\n\n",
                    'solution' => "<?php\n\$start = new DateTimeImmutable('2026-12-01');\n\$end = new DateTimeImmutable('2026-12-31');\n\n\$count = 0;\nforeach (new DatePeriod(\$start, new DateInterval('P1D'), \$end->modify('+1 day')) as \$day) {\n    if ((int) \$day->format('N') <= 5) {\n        \$count++;\n    }\n}\necho \"\$count working days\";\n",
                    'hint' => "Loop with `DatePeriod` and `P1D`. `format('N')` gives 1 (Mon) … 7 (Sun). The end date of a DatePeriod is exclusive.",
                    'check' => ['value' => '23 working days'],
                ],
                [
                    'title' => 'Strict time parser',
                    'task' => "Write `validTime(string \$v): ?string` that accepts `H:i` or `H:i:s` and returns `H:i`, else null. Expected:\n\n```text\n07:30\n23:59\nnull\nnull\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction validTime(string \$v): ?string\n{\n    // your code\n}\n\nforeach (['07:30', '23:59:00', '25:99', '7:30'] as \$t) {\n    echo validTime(\$t) ?? 'null', \"\\n\";\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction validTime(string \$v): ?string\n{\n    foreach (['H:i', 'H:i:s'] as \$format) {\n        \$parsed = DateTimeImmutable::createFromFormat('!' . \$format, \$v);\n        if (\$parsed !== false && \$parsed->format(\$format) === \$v) {\n            return \$parsed->format('H:i');\n        }\n    }\n    return null;\n}\n\nforeach (['07:30', '23:59:00', '25:99', '7:30'] as \$t) {\n    echo validTime(\$t) ?? 'null', \"\\n\";\n}\n",
                    'check' => ['value' => "07:30\n23:59\nnull\nnull"],
                ],
            ],
            'quiz' => [
                ['q' => 'Why prefer `DateTimeImmutable` over `DateTime`?', 'options' => ['It is faster', 'Methods return new objects instead of changing the original', 'It supports time zones'], 'answer' => 1],
                ['q' => 'What does `createFromFormat("!Y-m-d", "2026-02-30")` return?', 'options' => ['false', 'A date of 2026-03-02', 'null'], 'answer' => 1, 'why' => 'It overflows into March. That is why you compare `format()` with the input.'],
            ],
        ],
    ],
];
