<?php
return [
    'id' => 'start',
    'title' => 'Getting Started',
    'level' => 'Beginner',
    'summary' => 'What PHP is, how a request becomes a page, your first script, echo, comments and strict types.',
    'lessons' => [
        [
            'id' => 'what-is-php',
            'title' => 'What is PHP and how does it run?',
            'minutes' => 8,
            'body' => <<<'__MD'
PHP is a **server-side scripting language**. The browser never sees PHP code: a web server runs the script, and the script's **output** (usually HTML or JSON) is what travels back to the browser.

## The life of a request

1. The browser asks for `https://example.com/kpi/browse`.
2. The web server (IIS, Apache, Nginx or PHP's built-in server) hands the request to PHP.
3. PHP runs your script from top to bottom. Everything it `echo`es becomes the response body.
4. When the script ends, PHP throws away **all** its variables. The next request starts from zero — this is why PHP uses sessions and databases to remember things.

```text title="Browser → Server → PHP → Response"
Browser ──GET /kpi/browse──▶ Web server ──▶ php (runs public/index.php)
   ▲                                              │
   └────────────── HTML response ◀────────────────┘
```

## Your first script

A PHP file starts with the opening tag `<?php`. Statements end with a semicolon. Press **Run** (or Ctrl+Enter) below:

```php run
<?php
echo "Hello, PHP!";
```

Change the text, run it again. Then try removing the semicolon to see your first **parse error** — PHP tells you the line where it got confused.

## PHP can live inside HTML

Anything outside `<?php ... ?>` is sent to the browser as-is. `<?= ... ?>` is a short way of writing `<?php echo ... ?>`. Click **HTML preview** in the output to see it rendered:

```php run
<h1>Today's report</h1>
<p>Generated at <?= date('H:i') ?> on <?= date('l') ?>.</p>
<?php for ($i = 1; $i <= 3; $i++): ?>
  <p>Line <?= $i ?></p>
<?php endfor; ?>
```

:::tip Pure PHP files
In a file that contains **only** PHP (classes, functions, config), leave out the closing `?>`. A stray space or newline after it would be sent as output and can break headers and downloads.
:::

## Running PHP yourself

| Command | What it does |
|---|---|
| `php -v` | Shows the installed version |
| `php script.php` | Runs a script in the terminal (CLI) |
| `php -r 'echo 2+2;'` | Runs one line of code |
| `php -S localhost:8000 -t public` | Starts the built-in web server with `public/` as the web root |
| `php -l file.php` | Checks a file for syntax errors ("lint") |
| `php -m` | Lists loaded extensions (pdo_sqlite, mbstring, sqlsrv…) |
| `php --ini` | Shows which php.ini file is used |

:::kpi
KPI360 is started locally with `php -S localhost:8000 -t public`. Only `public/index.php` can be reached from the web; `src/`, `views/` and `config/` sit **outside** the web root, so nobody can request `config/database.php` directly. In production it runs on IIS on Windows.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Say hello',
                    'task' => 'Make the script print exactly `Hello, World!`',
                    'starter' => "<?php\n// Write your code below\n",
                    'solution' => "<?php\necho \"Hello, World!\";\n",
                    'hint' => 'Use `echo` followed by the text in quotes, and end with a semicolon.',
                    'check' => ['value' => 'Hello, World!'],
                ],
            ],
            'quiz' => [
                ['q' => 'Where does PHP code run?', 'options' => ['In the browser', 'On the server', 'In the database'], 'answer' => 1, 'why' => 'The server runs PHP; the browser only receives the output.'],
                ['q' => 'What happens to your variables when a request finishes?', 'options' => ['They are kept for the next request', 'They are thrown away', 'They are saved to disk automatically'], 'answer' => 1, 'why' => 'PHP is "shared nothing": every request starts fresh. Use sessions, cookies or a database to remember data.'],
                ['q' => 'Why should a pure-PHP file leave out the closing `?>`?', 'options' => ['It is faster', 'Whitespace after it would be sent as output', 'It is required by PHP 8'], 'answer' => 1, 'why' => 'Accidental output breaks `header()` calls, sessions and file downloads.'],
            ],
        ],
        [
            'id' => 'echo-comments',
            'title' => 'echo, print, comments and statements',
            'minutes' => 7,
            'body' => <<<'__MD'
## Output

`echo` writes output. It can take several values separated by commas. `print` does the same for one value (and returns 1, which you almost never need).

```php run
<?php
echo "One", " ", "two", "\n";
print "Three\n";
echo 'Numbers work too: ', 42, "\n";
echo 'Joined with a dot: ' . 'a' . 'b' . 'c' . "\n";
```

`"\n"` is a **newline** (only inside double quotes). `PHP_EOL` is the newline of the current operating system.

## Looking inside values while you learn

| Function | Use it for |
|---|---|
| `echo` | Text for the user |
| `print_r($x)` | Readable dump of arrays and objects |
| `var_dump($x)` | Type **and** value — the most honest view |
| `var_export($x)` | Valid PHP code representing the value |

```php run
<?php
$scores = ['Plant A' => 92.5, 'Plant B' => 78];
print_r($scores);
var_dump($scores);
var_dump(true, null, "5", 5);
```

## Comments

```php run
<?php
// A single-line comment
# Also a single-line comment
/*
   A block comment can span
   several lines.
*/

/**
 * A "doc block" describes functions and classes.
 * Editors and tools like PHPStan read the @tags.
 *
 * @param float $actual the value entered
 */
echo "Comments are ignored when the code runs.";
```

:::kpi Good comments explain *why*
The KPI360 rules say: *"No comments unless they explain a non-obvious why."* For example, in `ScoringService.php` a comment explains why floating point comparisons need a tolerance — something you could not guess from the code alone. Comments that repeat what the code says just go out of date.
:::

## Statements and whitespace

- Each statement ends with `;`.
- Whitespace and line breaks don't matter to PHP — use them to make code readable.
- Keywords and function names are case-insensitive (`ECHO` works), but **variable names are case-sensitive** (`$name` ≠ `$Name`). Always write keywords in lower case.
__MD,
            'exercises' => [
                [
                    'title' => 'Three lines',
                    'task' => "Print these three lines exactly:\n\n```text\nPHP\nis\nfun\n```",
                    'starter' => "<?php\n",
                    'solution' => "<?php\necho \"PHP\\n\";\necho \"is\\n\";\necho \"fun\\n\";\n",
                    'hint' => 'End each line with `"\n"` — remember it only works in double quotes.',
                    'check' => ['value' => "PHP\nis\nfun"],
                ],
            ],
            'quiz' => [
                ['q' => 'Which shows both the type and the value of a variable?', 'options' => ['`echo`', '`print_r`', '`var_dump`'], 'answer' => 2, 'why' => '`var_dump` prints e.g. `string(1) "5"` versus `int(5)`.'],
                ['q' => 'Are variable names case-sensitive?', 'options' => ['Yes', 'No'], 'answer' => 0, 'why' => '`$total` and `$Total` are two different variables.'],
            ],
        ],
        [
            'id' => 'strict-types',
            'title' => 'declare(strict_types=1) and the PHP manual',
            'minutes' => 6,
            'body' => <<<'__MD'
Almost every file in a modern PHP project starts like this:

```php
<?php
declare(strict_types=1);
```

Without it, PHP quietly **converts** values to the type a function expects. With it, passing the wrong type throws a `TypeError` — bugs show up immediately instead of producing wrong numbers.

```php run
<?php
// No strict types here: "5 apples" is quietly turned into 5 (with a warning)
function double(int $n): int
{
    return $n * 2;
}

echo double("5"), "\n";      // "5" becomes 5
echo double(5.0), "\n";      // 5.0 becomes 5
```

Now the same code with strict types:

```php run error
<?php
declare(strict_types=1);

function double(int $n): int
{
    return $n * 2;
}

echo double(5), "\n";        // fine
echo double("5"), "\n";      // TypeError!
```

:::warn
`declare(strict_types=1);` must be the **very first statement** of the file and only affects calls made **from that file**.
:::

:::kpi
Every PHP file in KPI360 begins with `declare(strict_types=1);` — `src/Core/Router.php`, `src/Service/ScoringService.php`, the tests, even `public/index.php`. Do the same in your own projects.
:::

## The manual is your best friend

Every function has a page at `https://www.php.net/<function-name>`, for example [php.net/str_contains](https://www.php.net/str_contains). Each page shows the **signature** — parameter types and return type:

```text
str_contains(string $haystack, string $needle): bool
```

Read it as: *takes two strings, returns true or false*.
__MD,
            'quiz' => [
                ['q' => 'With `strict_types=1`, what does `double("5")` do when `double` expects an `int`?', 'options' => ['Returns 10', 'Returns 0', 'Throws a TypeError'], 'answer' => 2, 'why' => 'Strict mode refuses to convert strings to ints.'],
                ['q' => 'Where must `declare(strict_types=1);` go?', 'options' => ['Anywhere in the file', 'First statement of the file', 'In php.ini'], 'answer' => 1, 'why' => 'It must be the first statement and applies per file.'],
            ],
        ],
    ],
];
