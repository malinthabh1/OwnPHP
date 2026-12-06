<?php
return [
    'id' => 'strings',
    'title' => 'Strings & Regular Expressions',
    'level' => 'Beginner',
    'summary' => 'Quotes, interpolation, heredoc, the essential string functions, multibyte text (UTF-8), sprintf and regex.',
    'lessons' => [
        [
            'id' => 'quotes',
            'title' => 'Single quotes, double quotes, heredoc and nowdoc',
            'minutes' => 8,
            'body' => <<<'__MD'
| Syntax | Variables replaced? | Escapes like `\n`? |
|---|---|---|
| `'single'` | No | Only `\'` and `\\` |
| `"double"` | Yes | Yes: `\n \t \$ \" \\ \u{1F600}` |
| `<<<EOT` heredoc | Yes | Yes |
| `<<<'EOT'` nowdoc | No | No |

```php run
<?php
$name = 'Amaya';
$kpi = ['code' => 'EFF-01', 'value' => 88.5];

echo 'Hello $name\n', "\n";          // literally $name\n
echo "Hello $name\n";
echo "Code: {$kpi['code']} = {$kpi['value']}%\n";   // use { } for arrays & objects
echo "Price: \$5 and a tab:\there\n";
echo "Unicode: \u{2713} done\n";
```

## Heredoc and nowdoc for multi-line text

```php run
<?php
$plant = 'Plant A';
$count = 3;

$email = <<<TEXT
    Dear team,

    $plant has {$count} deviated KPIs this week.
    Please update the problem solving reports.
    TEXT;            // the closing marker's indentation is removed from every line

echo $email, "\n\n";

$sql = <<<'SQL'
    SELECT * FROM kpi WHERE plant_id = ? -- $nothing replaced here
    SQL;
echo $sql;
```

## Concatenation

```php run
<?php
$first = 'KPI';
$full = $first . '360';
$full .= ' v2';
echo $full, "\n";
echo 'Total: ' . (2 + 3) . "\n";
echo implode(', ', ['a', 'b', 'c']), "\n";
```

## Strings are arrays of bytes

```php run
<?php
$code = 'EFF-01';
echo $code[0], "\n";       // first character
echo $code[-1], "\n";      // last character
echo strlen($code), "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Build a sentence',
                    'task' => "Using double-quoted interpolation with `{}` print exactly:\n\n```text\nEFF-01 (Line efficiency) target 85%\n```",
                    'starter' => "<?php\n\$kpi = ['code' => 'EFF-01', 'name' => 'Line efficiency', 'target' => 85];\n\n",
                    'solution' => "<?php\n\$kpi = ['code' => 'EFF-01', 'name' => 'Line efficiency', 'target' => 85];\n\necho \"{\$kpi['code']} ({\$kpi['name']}) target {\$kpi['target']}%\";\n",
                    'check' => ['value' => 'EFF-01 (Line efficiency) target 85%'],
                ],
            ],
        ],
        [
            'id' => 'string-functions',
            'title' => 'Essential string functions',
            'minutes' => 12,
            'body' => <<<'__MD'
```php run
<?php
$s = '  KPI360 Training  ';

echo '[' . trim($s) . ']', "\n";
echo strtolower('ABC'), ' ', strtoupper('abc'), ' ', ucfirst('plant'), ' ', ucwords('line efficiency'), "\n";
echo strlen('hello'), "\n";
echo str_repeat('=', 20), "\n";
echo str_pad('7', 3, '0', STR_PAD_LEFT), "\n";      // 007
echo strrev('abc'), "\n";
```

## Searching (PHP 8 made this easy)

```php run
<?php
$url = 'https://kpi.example.com/lstw/plan?week=12';

var_dump(str_contains($url, '/lstw/'));
var_dump(str_starts_with($url, 'https://'));
var_dump(str_ends_with($url, '.pdf'));

var_dump(strpos($url, 'kpi'));        // position (int) or false
var_dump(strpos($url, 'xyz'));
// Old trap: strpos() returns 0 for a match at the start - 0 is falsy!
if (strpos('abc', 'a') !== false) { echo "found (correct check)\n"; }
```

## Cutting and replacing

```php run
<?php
$time = '07:30:00';
echo substr($time, 0, 5), "\n";          // 07:30
echo substr('EFF-01', -2), "\n";         // 01
echo str_replace('-', '_', 'EFF-01'), "\n";
echo str_replace(['{name}', '{plant}'], ['Ann', 'Plant A'], 'Hi {name} of {plant}'), "\n";
echo strstr('user@mas.lk', '@'), "\n";   // from '@' on
echo substr('user@mas.lk', strrpos('user@mas.lk', '@') + 1), "\n";
```

:::kpi
`lstw_slot_label()` in `src/helpers.php` turns `"07:30:00"` and `"08:30:00"` (how SQL Server returns TIME values) into `"07:30 - 08:30"` with `substr($startTime, 0, 5) . ' - ' . substr($endTime, 0, 5)`. `Input::emailInDomains()` uses `strrpos()` + `substr()` to get the domain after the **last** `@`.
:::

## Splitting and joining

```php run
<?php
$csv = 'EFF-01,DEF-02,OTD-03';
$codes = explode(',', $csv);
print_r($codes);
echo implode(' | ', $codes), "\n";
print_r(str_split('ABCDEF', 2));
print_r(explode(' ', 'one two three', 2));   // limit
```

## Formatting numbers

```php run
<?php
echo number_format(1234567.891), "\n";            // 1,234,568
echo number_format(1234567.891, 2), "\n";         // 1,234,567.89
echo number_format(1234567.891, 2, '.', ''), "\n"; // 1234567.89 (for inputs)
echo round(2.456, 2), ' ', floor(2.9), ' ', ceil(2.1), "\n";
```

## sprintf / printf

```php run
<?php
printf("%s scored %d points\n", 'Ann', 42);
printf("%.2f%%\n", 87.456);           // %% prints a literal %
printf("%05d\n", 42);                  // zero padded
printf("[%-10s][%10s]\n", 'left', 'right');
printf("%+.1f\n", -12.5);              // always show sign
$msg = sprintf('Column "%s" is not updatable.', 'password');
echo $msg, "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Slug maker',
                    'task' => "Write `slug(string \$s): string` that trims, lower-cases and replaces spaces with `-`. `slug('  Line Efficiency Report ')` must print `line-efficiency-report`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction slug(string \$s): string\n{\n    // your code\n}\n\necho slug('  Line Efficiency Report ');\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction slug(string \$s): string\n{\n    return str_replace(' ', '-', strtolower(trim(\$s)));\n}\n\necho slug('  Line Efficiency Report ');\n",
                    'check' => ['value' => 'line-efficiency-report'],
                ],
                [
                    'title' => 'num() helper',
                    'task' => "Recreate KPI360's `num()` helper: format with `number_format(\$v, 2)` then remove pointless trailing zeros and a trailing dot. Expected:\n\n```text\n98\n1,250.5\n0.25\n—\n```\nNull or `''` must give `—`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction num(mixed \$value): string\n{\n    // your code\n}\n\nforeach ([98.0, 1250.5, 0.25, null] as \$v) {\n    echo num(\$v), \"\\n\";\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction num(mixed \$value): string\n{\n    if (\$value === null || \$value === '') {\n        return '—';\n    }\n    \$formatted = number_format((float) \$value, 2);\n    return str_contains(\$formatted, '.')\n        ? rtrim(rtrim(\$formatted, '0'), '.')\n        : \$formatted;\n}\n\nforeach ([98.0, 1250.5, 0.25, null] as \$v) {\n    echo num(\$v), \"\\n\";\n}\n",
                    'hint' => "`rtrim(rtrim(\$formatted, '0'), '.')` strips zeros, then a dangling dot.",
                    'check' => ['value' => "98\n1,250.5\n0.25\n—"],
                ],
            ],
            'quiz' => [
                ['q' => '`strpos("abc", "a")` returns 0. Why is `if (strpos(...))` a bug?', 'options' => ['0 is falsy, so a match at the start looks like "not found"', 'strpos throws an error', 'It is not a bug'], 'answer' => 0, 'why' => 'Compare with `!== false`, or use `str_contains()` in PHP 8.'],
                ['q' => 'Which keeps an input field valid for `<input type="number">`?', 'options' => ['`number_format($v, 2)`', '`number_format($v, 2, ".", "")`'], 'answer' => 1, 'why' => 'A thousands comma makes the browser treat the value as invalid — exactly why KPI360 has a separate `num_input()` helper.'],
            ],
        ],
        [
            'id' => 'multibyte',
            'title' => 'UTF-8 and multibyte strings',
            'minutes' => 7,
            'body' => <<<'__MD'
PHP strings are **bytes**. In UTF-8, English letters take 1 byte, but Sinhala, Tamil, Chinese and emoji take 3–4 bytes each. Functions like `strlen()`, `substr()` and `strtoupper()` count and cut **bytes**; the `mb_*` functions work in **characters**.

```php run
<?php
$words = ['Plant', 'ශ්‍රී ලංකා', 'தமிழ்', 'Café', '👍'];
foreach ($words as $w) {
    printf("%-14s strlen=%-3d mb_strlen=%d\n", $w, strlen($w), mb_strlen($w));
}

echo substr('Café', 0, 4), "|\n";       // cuts the é in half
echo mb_substr('Café', 0, 4), "|\n";
echo mb_strtoupper('café'), "\n";
```

:::kpi Lengths are characters, not bytes
`Input::text()` in KPI360 checks `mb_strlen($value) <= $max`. The comment explains why: the `NVARCHAR(n)` columns hold *n characters*, and Sinhala/Tamil characters are 3 bytes each in UTF-8 — a `strlen()` limit rejected them at **a third** of the allowed length.
:::

## Always say UTF-8

- Save source files as UTF-8.
- Send `Content-Type: text/html; charset=utf-8` (and `<meta charset="utf-8">`).
- Use `utf8mb4` in MySQL, `NVARCHAR` in SQL Server.
- Pass `'UTF-8'` to `htmlspecialchars()`.
__MD,
            'exercises' => [
                [
                    'title' => 'Truncate safely',
                    'task' => "Write `shorten(string \$s, int \$max): string` that returns the string unchanged if it has at most `\$max` **characters**, otherwise the first `\$max` characters followed by `…`. Expected:\n\n```text\nCafé\nශ්‍රී…\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction shorten(string \$s, int \$max): string\n{\n    // your code\n}\n\necho shorten('Café', 4), \"\\n\";\necho shorten('ශ්‍රී ලංකා', 5), \"\\n\";\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction shorten(string \$s, int \$max): string\n{\n    return mb_strlen(\$s) <= \$max ? \$s : mb_substr(\$s, 0, \$max) . '…';\n}\n\necho shorten('Café', 4), \"\\n\";\necho shorten('ශ්‍රී ලංකා', 5), \"\\n\";\n",
                    'check' => ['value' => "Café\nශ්‍රී…"],
                    'mustUse' => ['mb_'],
                ],
            ],
        ],
        [
            'id' => 'regex',
            'title' => 'Regular expressions (preg_*)',
            'minutes' => 14,
            'body' => <<<'__MD'
Regular expressions describe **patterns** in text. PHP uses PCRE: patterns are strings wrapped in delimiters, usually `/.../`, followed by optional flags.

| Pattern | Matches |
|---|---|
| `\d` / `\D` | a digit / a non-digit |
| `\w` / `\s` | word character / whitespace |
| `.` | any character except newline |
| `[abc]`, `[a-z]`, `[^0-9]` | one of / range / not |
| `*` `+` `?` `{2,4}` | 0+, 1+, 0 or 1, 2 to 4 times |
| `^` `$` | start / end of string |
| `( )` | group (and capture) |
| `(?<name> )` | named group |
| `a\|b` | a or b |
| flags `i` `u` `m` `x` | case-insensitive, UTF-8, multi-line, extended |

## preg_match — does it match? what was captured?

```php run
<?php
var_dump(preg_match('/^\d+$/', '12345'));     // 1
var_dump(preg_match('/^\d+$/', '12a45'));     // 0

if (preg_match('/^([A-Z]{3})-(\d{2})$/', 'EFF-01', $m)) {
    print_r($m);   // [0] whole match, [1] first group, [2] second group
}

if (preg_match('/^(?<year>\d{4})-W(?<week>\d{2})$/', '2026-W49', $m)) {
    echo "Year {$m['year']}, week {$m['week']}\n";
}
```

## preg_match_all, preg_replace, preg_split

```php run
<?php
$text = 'Mention @amaya and @kasun in the LSTW task';
preg_match_all('/@(\w+)/', $text, $m);
print_r($m[1]);

echo preg_replace('/\s+/', ' ', "too    many     spaces"), "\n";
echo preg_replace('/(\d{4})-(\d{2})-(\d{2})/', '$3/$2/$1', 'Due 2026-12-06'), "\n";
echo preg_replace_callback('/\d+/', fn($m) => $m[0] * 2, 'a1 b20 c300'), "\n";
print_r(preg_split('/[\s,;]+/', 'a, b;c  d', -1, PREG_SPLIT_NO_EMPTY));
```

## Validate whole strings: anchor with ^ and $

```php run
<?php
$pattern = '/^[+-]?(\d+(\.\d*)?|\.\d+)$/';   // KPI360 Input::number()
foreach (['12', '-0.5', '.75', '80.', '1,250', '1e3', '12abc', ''] as $s) {
    printf("%-7s %s\n", var_export($s, true), preg_match($pattern, $s) ? 'valid' : 'rejected');
}
```

:::warn Validation patterns must be anchored
`/\d+/` matches **inside** `"abc123xyz"`. To check that the *whole* value is a number use `/^\d+$/`. Also note `$` allows one trailing newline — use `\z` or the `D` flag when that matters.
:::

:::tip Prefer plain functions when they fit
`str_contains`, `ctype_digit`, `filter_var($x, FILTER_VALIDATE_INT)` and `DateTimeImmutable::createFromFormat()` are clearer than regex for simple checks. Use the `u` flag for UTF-8 text: `/^\p{L}+$/u` matches letters in any language.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Validate a KPI code',
                    'task' => "A KPI code is 3 uppercase letters, a dash, and 2 digits (e.g. `EFF-01`). Write `isKpiCode(string \$s): bool`. Expected:\n\n```text\nEFF-01 yes\neff-01 no\nEFF-1 no\nXEFF-01 no\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction isKpiCode(string \$s): bool\n{\n    // your code\n}\n\nforeach (['EFF-01', 'eff-01', 'EFF-1', 'XEFF-01'] as \$c) {\n    echo \$c, ' ', isKpiCode(\$c) ? 'yes' : 'no', \"\\n\";\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction isKpiCode(string \$s): bool\n{\n    return preg_match('/^[A-Z]{3}-\\d{2}\$/', \$s) === 1;\n}\n\nforeach (['EFF-01', 'eff-01', 'EFF-1', 'XEFF-01'] as \$c) {\n    echo \$c, ' ', isKpiCode(\$c) ? 'yes' : 'no', \"\\n\";\n}\n",
                    'check' => ['value' => "EFF-01 yes\neff-01 no\nEFF-1 no\nXEFF-01 no"],
                    'mustUse' => ['preg_match'],
                ],
                [
                    'title' => 'Extract mentions',
                    'task' => "Print every `@mention` name from the text, comma separated: `amaya, kasun, ravi`",
                    'starter' => "<?php\n\$text = 'Ping @amaya, @kasun and @ravi about the downtime.';\n\n",
                    'solution' => "<?php\n\$text = 'Ping @amaya, @kasun and @ravi about the downtime.';\n\npreg_match_all('/@(\\w+)/', \$text, \$m);\necho implode(', ', \$m[1]);\n",
                    'check' => ['value' => 'amaya, kasun, ravi'],
                ],
            ],
            'quiz' => [
                ['q' => 'Which pattern checks that the WHOLE string is digits?', 'options' => ['`/\d+/`', '`/^\d+$/`', '`/[0-9]/`'], 'answer' => 1],
                ['q' => 'Which flag makes `\w` and `.` UTF-8 aware?', 'options' => ['`i`', '`u`', '`m`'], 'answer' => 1],
            ],
        ],
    ],
];
