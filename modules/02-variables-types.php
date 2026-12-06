<?php
return [
    'id' => 'basics',
    'title' => 'Variables, Types & Operators',
    'level' => 'Beginner',
    'summary' => 'Variables, the 10 data types, constants, operators, == vs ===, null handling and type juggling.',
    'lessons' => [
        [
            'id' => 'variables',
            'title' => 'Variables',
            'minutes' => 8,
            'body' => <<<'__MD'
A variable is a named box that holds a value. In PHP every variable name starts with `$`.

```php run
<?php
$plant = "Plant A";
$target = 85;
$actual = 88.5;

echo $plant, " reached ", $actual, "% against a target of ", $target, "%\n";

$actual = 90;          // a variable can be given a new value
echo "Updated: $actual\n";
```

## Naming rules

- Starts with `$`, then a letter or underscore, then letters, digits or underscores: `$total`, `$_temp`, `$kpi2`.
- Cannot start with a digit: `$2kpi` is invalid.
- Case-sensitive: `$Target` and `$target` are different.
- Convention: **camelCase** for variables (`$deviationPct`), as in KPI360.

## Undefined variables

Reading a variable that was never assigned gives a **warning** and the value `null`:

```php run error
<?php
echo "Value: " . $missing . "\n";
echo "The script continues after a warning.\n";
```

## Variable variables (know they exist, rarely use them)

```php run
<?php
$field = 'name';
$$field = 'Ann';     // creates $name
echo $name, "\n";
```

:::warn
Variable variables make code hard to follow and are a security risk when the name comes from user input. Use an array instead: `$data['name']`.
:::

## Copy vs reference

Assigning a variable **copies** the value. `&` creates a reference (two names for the same box):

```php run
<?php
$a = 10;
$b = $a;     // copy
$b = 20;
echo "a=$a b=$b\n";

$c = &$a;    // reference
$c = 99;
echo "a=$a c=$c\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Swap two values',
                    'task' => "Two variables are given. Swap their values so the script prints:\n\n```text\nfirst=B second=A\n```\nDon't change the `echo` line.",
                    'starter' => "<?php\n\$first = 'A';\n\$second = 'B';\n\n// swap them here\n\necho \"first=\$first second=\$second\";\n",
                    'solution' => "<?php\n\$first = 'A';\n\$second = 'B';\n\n\$tmp = \$first;\n\$first = \$second;\n\$second = \$tmp;\n// or: [\$first, \$second] = [\$second, \$first];\n\necho \"first=\$first second=\$second\";\n",
                    'hint' => 'Use a third, temporary variable — or the one-liner `[$a, $b] = [$b, $a];`.',
                    'check' => ['value' => 'first=B second=A'],
                ],
            ],
            'quiz' => [
                ['q' => 'Which variable name is valid?', 'options' => ['`$2nd`', '`$second_value`', '`$second-value`'], 'answer' => 1, 'why' => 'Names may contain letters, digits and underscores but must not start with a digit; `-` is the minus operator.'],
                ['q' => 'After `$a = 1; $b = $a; $b = 5;` what is `$a`?', 'options' => ['1', '5'], 'answer' => 0, 'why' => 'Assignment copies the value; changing `$b` does not affect `$a`.'],
            ],
        ],
        [
            'id' => 'data-types',
            'title' => 'Data types',
            'minutes' => 10,
            'body' => <<<'__MD'
PHP has **scalar** types (one value), **compound** types (many values) and two special types.

| Type | Example | Notes |
|---|---|---|
| `int` | `42`, `-7`, `0x1F`, `1_000_000` | 64-bit on modern systems (`PHP_INT_MAX`) |
| `float` | `3.14`, `1.5e3`, `0.1` | Double precision — **not exact** for decimals |
| `string` | `'text'`, `"text"` | A sequence of **bytes** |
| `bool` | `true`, `false` | |
| `array` | `[1, 2]`, `['a' => 1]` | Ordered map |
| `object` | `new DateTime()` | Instance of a class |
| `callable` | `'strlen'`, `fn($x) => $x` | Something you can call |
| `iterable` | arrays, generators | Something you can `foreach` |
| `null` | `null` | "No value" |
| `resource` | `fopen(...)` | Handle to an external thing (file, stream) |

```php run
<?php
$values = [42, 3.14, "hello", true, null, [1, 2], new DateTime('2026-01-01')];

foreach ($values as $v) {
    echo str_pad(get_debug_type($v), 10), " ";
    var_dump($v instanceof DateTime ? $v->format('Y-m-d') : $v);
}
```

## Checking types

```php run
<?php
var_dump(is_int(5), is_float(5.0), is_string('5'), is_bool(false));
var_dump(is_numeric('12.5'), is_numeric('12abc'), is_array([]), is_null(null));
echo PHP_INT_MAX, "\n";
echo PHP_FLOAT_EPSILON, "\n";
```

## Floats are approximate

```php run
<?php
var_dump(0.1 + 0.2 == 0.3);           // false!
printf("%.20f\n", 0.1 + 0.2);
var_dump(abs((0.1 + 0.2) - 0.3) < 1e-9); // compare with a tolerance
```

:::kpi Why `ScoringService` has an EPSILON
In KPI360 a moisture reading of 4.2 against a nominal 4.0 with tolerance 0.2 must score level 5. But in binary floating point `abs(4.2 - 4.0)` is `0.20000000000000018`, so a naive `<=` dropped the score a whole level. The fix is a constant `EPSILON = 1e-9` and helper methods `gte()` / `lte()` used for every threshold comparison. Money and measurements that must be exact are stored as `DECIMAL` in the database — or handled with `bcmath` in PHP.
:::

```php run
<?php
// bcmath works with numbers as strings - exact decimal arithmetic
echo bcadd('0.1', '0.2', 2), "\n";
echo bcmul('19.99', '3', 2), "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Name the types',
                    'task' => "Use `get_debug_type()` to print the type of each value on its own line. Expected:\n\n```text\nint\nfloat\nstring\nbool\nnull\narray\n```",
                    'starter' => "<?php\n\$values = [7, 7.5, '7', false, null, [7]];\n\nforeach (\$values as \$v) {\n    // print the type of \$v followed by a newline\n}\n",
                    'solution' => "<?php\n\$values = [7, 7.5, '7', false, null, [7]];\n\nforeach (\$values as \$v) {\n    echo get_debug_type(\$v), \"\\n\";\n}\n",
                    'check' => ['value' => "int\nfloat\nstring\nbool\nnull\narray"],
                    'mustUse' => ['get_debug_type'],
                ],
            ],
            'quiz' => [
                ['q' => 'What does `var_dump(0.1 + 0.2 == 0.3)` print?', 'options' => ['`bool(true)`', '`bool(false)`'], 'answer' => 1, 'why' => 'Binary floats cannot represent 0.1 exactly. Compare with a tolerance.'],
                ['q' => 'Which type should hold a currency amount when exactness matters?', 'options' => ['float', 'A DECIMAL column / bcmath strings or integer cents', 'bool'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'constants',
            'title' => 'Constants and magic constants',
            'minutes' => 6,
            'body' => <<<'__MD'
A **constant** is a value that cannot change once set. By convention they are written in UPPER_CASE and have no `$`.

```php run
<?php
const MAX_LEVEL = 5;                 // compile-time, preferred
define('APP_NAME', 'KPI360');        // runtime, can be conditional

echo APP_NAME, " levels go up to ", MAX_LEVEL, "\n";
var_dump(defined('APP_NAME'));

// MAX_LEVEL = 6;   // would be a parse error
```

Class constants live inside a class (see the OOP module):

```php
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';
}
```

## Built-in and magic constants

| Constant | Value |
|---|---|
| `PHP_VERSION` | e.g. `8.4.13` |
| `PHP_EOL` | newline for this OS |
| `PHP_INT_MAX` | largest integer |
| `DIRECTORY_SEPARATOR` | `\` on Windows, `/` elsewhere |
| `__FILE__` | full path of the current file |
| `__DIR__` | folder of the current file |
| `__LINE__` | current line number |
| `__FUNCTION__`, `__CLASS__`, `__METHOD__` | where you are |

```php run
<?php
echo PHP_VERSION, "\n";
echo basename(__FILE__), " line ", __LINE__, "\n";
echo "OS family: ", PHP_OS_FAMILY, "\n";

function where(): string { return __FUNCTION__; }
echo where(), "\n";
```

:::kpi `__DIR__` makes paths reliable
KPI360 never uses relative paths like `'../config/database.php'` (they depend on the *current working directory*). Instead: `require dirname(__DIR__) . '/src/bootstrap.php';` in `public/index.php` and `dirname(__DIR__, 2) . '/config/database.php'` in `Database.php`. `dirname($path, 2)` goes up two folders.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Define a constant',
                    'task' => 'Define a constant `TAX_RATE` with the value `0.15` and print the tax on 200 (`200 * TAX_RATE`). The output must be `30`.',
                    'starter' => "<?php\n\n",
                    'solution' => "<?php\nconst TAX_RATE = 0.15;\necho 200 * TAX_RATE;\n",
                    'check' => ['value' => '30'],
                    'mustUse' => ['TAX_RATE'],
                ],
            ],
        ],
        [
            'id' => 'operators',
            'title' => 'Operators',
            'minutes' => 12,
            'body' => <<<'__MD'
## Arithmetic

```php run
<?php
$a = 17; $b = 5;
echo $a + $b, " ", $a - $b, " ", $a * $b, " ", $a / $b, "\n";
echo $a % $b, "  (remainder)\n";
echo $a ** 2, "  (power)\n";
echo intdiv($a, $b), "  (integer division)\n";
echo -7 % 3, "  (sign follows the left operand)\n";
echo fmod(7.5, 2), "  (float remainder)\n";
```

## Assignment shortcuts

```php run
<?php
$total = 10;
$total += 5;   // 15
$total -= 3;   // 12
$total *= 2;   // 24
$total /= 4;   // 6
$name = "KPI";
$name .= "360"; // string append
$i = 0;
echo $i++, " ", $i, "\n";   // post-increment: use, then add
echo ++$i, "\n";            // pre-increment: add, then use
echo "$total $name\n";
```

## Comparison: `==` vs `===`

`==` compares **after converting types**. `===` requires the **same type and value**. Prefer `===` everywhere.

```php run
<?php
var_dump(5 == "5");       // true  (converted)
var_dump(5 === "5");      // false (int vs string)
var_dump(0 == "a");       // false in PHP 8 (was true in PHP 7!)
var_dump(null == false);  // true
var_dump(null === false); // false
var_dump("abc" == 0);     // false in PHP 8
var_dump("1e3" == "1000"); // true - both look numeric!
```

The **spaceship operator** `<=>` returns -1, 0 or 1 — perfect for sorting:

```php run
<?php
echo 1 <=> 2, " ", 2 <=> 2, " ", 3 <=> 2, "\n";
echo "apple" <=> "banana", "\n";
```

## Logical operators

```php run
<?php
$isAdmin = true;
$isActive = false;
var_dump($isAdmin && $isActive);  // AND
var_dump($isAdmin || $isActive);  // OR
var_dump(!$isActive);             // NOT
var_dump($isAdmin xor $isActive); // exactly one is true
```

:::warn `and` / `or` have lower precedence than `=`
`$x = true and false;` sets `$x` to `true`! Use `&&` and `||`.
:::

## Null handling: `??`, `??=`, `?:`, `?->`

```php run
<?php
$input = ['plant' => 'Plant A'];

// ?? : use the left side if it exists and is not null
echo $input['plant'] ?? 'All plants', "\n";
echo $input['department'] ?? 'All departments', "\n";   // no warning!

// ??= : assign only if null/missing
$input['page'] ??= 1;
echo $input['page'], "\n";

// ?: (Elvis) : use the left side if it is truthy
$search = '';
echo $search ?: '(no search)', "\n";

// ternary
$score = 3;
echo $score >= 4 ? 'good' : 'needs attention', "\n";

// ?-> nullsafe: stop if the left side is null
$date = null;
var_dump($date?->format('Y'));
```

:::kpi
KPI360 controllers read request values with `??`: `$token = $_POST['_csrf'] ?? null;` — the key may be missing and `??` avoids an "undefined index" warning. The view helper does `(string) ($value ?? '')`.
:::

## Operator precedence

When in doubt, add parentheses. `*` binds tighter than `+`, and since PHP 8 `+` / `-` bind tighter than the string operator `.`.

```php run
<?php
echo "Sum: " . 1 + 2, "\n";    // PHP 8: "Sum: 3"
echo 2 + 3 * 4, " ", (2 + 3) * 4, "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Deviation percentage',
                    'task' => "A KPI has `\$target = 80` and `\$actual = 68`. Print how far the actual is from the target **as a percentage of the target**, rounded to 1 decimal, followed by `%`.\n\nExpected output: `-15%`\n\nFormula: `(actual - target) / target * 100`. Use `round()`.",
                    'starter' => "<?php\n\$target = 80;\n\$actual = 68;\n\n",
                    'solution' => "<?php\n\$target = 80;\n\$actual = 68;\n\n\$pct = round((\$actual - \$target) / \$target * 100, 1);\necho \$pct . '%';\n",
                    'check' => ['value' => '-15%'],
                ],
                [
                    'title' => 'Defaults with ??',
                    'task' => "Print the `name` from `\$params`, or `Guest` if it is missing — **without** a warning. Then print the `page` or `1`. Expected:\n\n```text\nGuest\n3\n```",
                    'starter' => "<?php\n\$params = ['page' => 3];\n\n",
                    'solution' => "<?php\n\$params = ['page' => 3];\n\necho \$params['name'] ?? 'Guest', \"\\n\";\necho \$params['page'] ?? 1, \"\\n\";\n",
                    'check' => ['value' => "Guest\n3"],
                    'mustUse' => ['??'],
                ],
            ],
            'quiz' => [
                ['q' => 'What is `5 === "5"`?', 'options' => ['true', 'false'], 'answer' => 1, 'why' => 'Different types: int and string.'],
                ['q' => 'What does `$x ?? "d"` return when `$x` is `0`?', 'options' => ['`"d"`', '`0`'], 'answer' => 1, 'why' => '`??` only falls back for null or missing. `?:` would return "d" because 0 is falsy.'],
                ['q' => 'What does `10 % 3` return?', 'options' => ['3.33', '1', '3'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'type-juggling',
            'title' => 'Type juggling, casting and truthiness',
            'minutes' => 10,
            'body' => <<<'__MD'
PHP converts types automatically in many places ("juggling"). Knowing the rules prevents real bugs.

## Casting

```php run
<?php
var_dump((int) "42");        // 42
var_dump((int) "42abc");     // 42  - leading digits only
var_dump((int) "abc");       // 0
var_dump((float) "1,250");   // 1.0 - stops at the comma!
var_dump((float) "1.5e3");   // 1500.0
var_dump((string) 3.0);      // "3"
var_dump((bool) "0");        // false
var_dump((array) "x");       // ["x"]
var_dump(intval("0x1A", 16), intval("101", 2));
```

:::kpi A real bug: `(float) '1,250'` is `1`
KPI360's v1 saved KPI actuals with `(float) $_POST['value']`. A user typing `1,250` stored **1**; typing `abc` stored **0** — silently. v2's `Input::number()` first checks the text with a regular expression and returns `null` for anything that isn't a plain number, so the controller can show a proper error:

```php
public static function number(mixed $value): ?float
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return null;
    }
    $value = trim((string) $value);
    if (!preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/', $value)) {
        return null;
    }
    $number = (float) $value;
    return abs($number) <= self::MAX_NUMBER ? $number : null;
}
```
:::

## Truthy and falsy

These values count as `false` in an `if`. **Everything else is true** — including `"0.0"`, `" "`, `"false"` and `[0]`.

| Falsy value | Type |
|---|---|
| `false` | bool |
| `0`, `-0` | int |
| `0.0` | float |
| `""` and `"0"` | string |
| `[]` | array |
| `null` | null |

```php run
<?php
$tests = [0, "0", "", "0.0", " ", "false", [], [0], null, 0.0];
foreach ($tests as $t) {
    echo str_pad(var_export($t, true), 10), ' => ', $t ? 'truthy' : 'falsy', "\n";
}
```

## Checking for "empty"

```php run
<?php
$data = ['zero' => 0, 'blank' => '', 'name' => 'Ann', 'nothing' => null];

var_dump(isset($data['nothing']));            // false: null counts as not set
var_dump(array_key_exists('nothing', $data)); // true: the key exists
var_dump(empty($data['zero']));               // true: 0 is "empty"
var_dump(empty($data['missing']));            // true, no warning
```

:::warn `empty()` and `"0"`
`empty("0")` is **true**. If a user can legitimately enter `0` (a KPI value of zero!), check `$value === ''` or `$value === null` instead of `empty()`.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Safe number parsing',
                    'task' => "Write a function `parseNumber(string \$s): ?float` that returns the number for plain decimal text and `null` otherwise. Use the regular expression from KPI360. The test code prints:\n\n```text\n12.5\nnull\nnull\n-3\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction parseNumber(string \$s): ?float\n{\n    // your code\n}\n\nforeach (['12.5', '1,250', 'abc', ' -3 '] as \$s) {\n    \$n = parseNumber(\$s);\n    echo \$n === null ? 'null' : \$n, \"\\n\";\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction parseNumber(string \$s): ?float\n{\n    \$s = trim(\$s);\n    if (!preg_match('/^[+-]?(\\d+(\\.\\d*)?|\\.\\d+)\$/', \$s)) {\n        return null;\n    }\n    return (float) \$s;\n}\n\nforeach (['12.5', '1,250', 'abc', ' -3 '] as \$s) {\n    \$n = parseNumber(\$s);\n    echo \$n === null ? 'null' : \$n, \"\\n\";\n}\n",
                    'hint' => "Trim first, then `if (!preg_match('/^[+-]?(\\d+(\\.\\d*)?|\\.\\d+)$/', \$s)) return null;`",
                    'check' => ['value' => "12.5\nnull\nnull\n-3"],
                ],
            ],
            'quiz' => [
                ['q' => 'Is the string `"0.0"` truthy or falsy?', 'options' => ['truthy', 'falsy'], 'answer' => 0, 'why' => 'Only `""` and `"0"` are falsy strings.'],
                ['q' => 'What is `(int) "12 apples"`?', 'options' => ['0', '12', 'TypeError'], 'answer' => 1, 'why' => 'Casting reads the leading digits. That is why validation must come before casting.'],
                ['q' => '`isset($a["k"])` when `$a["k"]` is `null`?', 'options' => ['true', 'false'], 'answer' => 1, 'why' => 'isset treats null as not set. Use array_key_exists to test the key itself.'],
            ],
        ],
    ],
];
