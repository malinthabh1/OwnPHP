<?php
return [
    'id' => 'errors',
    'title' => 'Errors, Exceptions & Debugging',
    'level' => 'Intermediate',
    'summary' => 'Error levels, try/catch/finally, the Throwable hierarchy, custom exceptions, global handlers, logging and debugging habits.',
    'lessons' => [
        [
            'id' => 'exceptions',
            'title' => 'try, catch, finally',
            'minutes' => 11,
            'body' => <<<'__MD'
An **exception** stops normal execution and jumps to the nearest matching `catch`. If nothing catches it, the script dies with "Uncaught …".

```php run
<?php
declare(strict_types=1);

function divide(float $a, float $b): float
{
    if ($b == 0.0) {
        throw new DivisionByZeroError('Cannot divide by zero.');
    }
    return $a / $b;
}

try {
    echo divide(10, 4), "\n";
    echo divide(1, 0), "\n";          // throws
    echo "never reached\n";
} catch (DivisionByZeroError $e) {
    echo 'Caught: ', $e->getMessage(), "\n";
} finally {
    echo "finally always runs (close files, release locks...)\n";
}
echo "Script continues\n";
```

## The hierarchy

```text
Throwable
├── Error                      (engine problems - usually bugs)
│   ├── TypeError, ValueError, ArgumentCountError
│   ├── ArithmeticError → DivisionByZeroError
│   └── UnhandledMatchError, ...
└── Exception                  (things your code can anticipate)
    ├── RuntimeException → OutOfBoundsException, UnexpectedValueException, ...
    ├── LogicException → InvalidArgumentException, DomainException, ...
    ├── JsonException, PDOException, ...
```

```php run
<?php
declare(strict_types=1);

$tests = [
    fn() => strlen([]),                                  // TypeError
    fn() => json_decode('{', flags: JSON_THROW_ON_ERROR), // JsonException
    fn() => intdiv(1, 0),                                // DivisionByZeroError
    fn() => new DateTimeImmutable('not a date'),         // Exception
    fn() => throw new InvalidArgumentException('bad input'),
];

foreach ($tests as $t) {
    try {
        $t();
    } catch (InvalidArgumentException | JsonException $e) {    // multi-catch
        echo 'Expected problem: ', $e::class, "\n";
    } catch (Error $e) {
        echo 'Bug: ', $e::class, ' - ', $e->getMessage(), "\n";
    } catch (Exception $e) {
        echo 'Other: ', $e::class, "\n";
    }
}
```

## What an exception knows

```php run
<?php
function inner(): void { throw new RuntimeException('Disk full', 507); }
function outer(): void
{
    try {
        inner();
    } catch (RuntimeException $e) {
        // wrap with context, keep the original as "previous"
        throw new LogicException('Could not save report', 0, $e);
    }
}

try {
    outer();
} catch (Exception $e) {
    echo $e->getMessage(), ' (line ', $e->getLine(), ")\n";
    echo 'Caused by: ', $e->getPrevious()->getMessage(), ' code ', $e->getPrevious()->getCode(), "\n";
    echo $e->getTraceAsString(), "\n";
}
```

:::kpi `transaction()` rolls back and rethrows
```php
try {
    $result = $work($this);
} catch (\Throwable $e) {
    $this->transactionDepth--;
    if ($this->transactionDepth === 0) {
        sqlsrv_rollback($this->conn);
    }
    throw $e;                    // let the caller (and the error page) know
}
```
It catches `\Throwable` (so even a `TypeError` triggers the rollback), undoes the work, then **rethrows** — the error is never swallowed. The comment notes that v1's importer called rollback and then fell through to commit; this shape makes that impossible.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Safe division report',
                    'task' => "Call `ratio()` for each pair. Catch `DivisionByZeroError` and print `n/a` instead. Expected:\n\n```text\n0.5\nn/a\n2\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction ratio(int \$a, int \$b): float\n{\n    return intdiv(\$a * 10, \$b) / 10;\n}\n\nforeach ([[1, 2], [5, 0], [4, 2]] as [\$a, \$b]) {\n    // print ratio(\$a, \$b) or n/a\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction ratio(int \$a, int \$b): float\n{\n    return intdiv(\$a * 10, \$b) / 10;\n}\n\nforeach ([[1, 2], [5, 0], [4, 2]] as [\$a, \$b]) {\n    try {\n        echo ratio(\$a, \$b), \"\\n\";\n    } catch (DivisionByZeroError) {\n        echo \"n/a\\n\";\n    }\n}\n",
                    'check' => ['value' => "0.5\nn/a\n2"],
                    'mustUse' => ['catch'],
                ],
            ],
            'quiz' => [
                ['q' => 'Which catches absolutely everything that can be thrown?', 'options' => ['`catch (Exception $e)`', '`catch (Throwable $e)`', '`catch (Error $e)`'], 'answer' => 1],
                ['q' => 'When does `finally` run?', 'options' => ['Only on success', 'Only on error', 'Always'], 'answer' => 2],
            ],
        ],
        [
            'id' => 'custom-exceptions',
            'title' => 'Custom exceptions and global handlers',
            'minutes' => 10,
            'body' => <<<'__MD'
Your own exception classes let callers catch *your* problems specifically, and carry extra data.

```php run
<?php
declare(strict_types=1);

final class ValidationException extends RuntimeException
{
    /** @param array<string,string> $errors field => message */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('The submitted data is invalid.');
    }
}

final class NotPermittedException extends RuntimeException {}

function saveKpi(array $input, string $role): void
{
    if (!in_array($role, ['ADMIN', 'KPI_MANAGER'], true)) {
        throw new NotPermittedException('Your account cannot create KPIs.');
    }
    $errors = [];
    if (trim($input['name'] ?? '') === '') $errors['name'] = 'Name is required.';
    if (!is_numeric($input['target'] ?? null)) $errors['target'] = 'Target must be a number.';
    if ($errors) throw new ValidationException($errors);
    echo "Saved\n";
}

foreach ([[['name' => 'EFF', 'target' => '85'], 'ADMIN'], [['name' => ''], 'ADMIN'], [[], 'USER']] as [$input, $role]) {
    try {
        saveKpi($input, $role);
    } catch (ValidationException $e) {
        echo "422: ", json_encode($e->errors), "\n";
    } catch (NotPermittedException $e) {
        echo "403: ", $e->getMessage(), "\n";
    }
}
```

## The last line of defence: a global exception handler

In production, users must never see stack traces, file paths or SQL — that information helps attackers. Log the details and show a friendly page:

```php run error
<?php
$debug = false;

set_exception_handler(function (Throwable $e) use ($debug): void {
    $ref = bin2hex(random_bytes(4));
    error_log("[app $ref] " . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo $debug
        ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : "The page could not be displayed. The error has been logged (ref $ref).";
});

// Turn old-style warnings into exceptions too
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

echo "Working...\n";
$x = [] ['missing'];      // warning -> ErrorException -> handler
```

:::kpi
`public/index.php` in KPI360 defines a `$fail` closure exactly like this: `error_log('[kpiv2] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());`, status 500, and the detailed message only when `$config['debug']` is true. `Database::formatErrors()` likewise logs SQL errors with a random reference and returns only *"database error (ref …)"* outside dev — v1 printed `print_r(sqlsrv_errors())` straight into the browser.
:::

## Error reporting settings

| Setting | Development | Production |
|---|---|---|
| `error_reporting` | `E_ALL` | `E_ALL` |
| `display_errors` | `On` | **`Off`** |
| `log_errors` | `On` | `On` |
| `error_log` | a file | a file / the system log |
__MD,
            'exercises' => [
                [
                    'title' => 'InsufficientStock',
                    'task' => "Create `InsufficientStockException extends RuntimeException` with readonly `int \$requested` and `int \$available`, and the message `Only N left`. Make `take()` throw it, catch it, and print `Only 3 left (asked for 5)`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your exception class\n\nfunction take(int \$requested, int \$available): void\n{\n    // throw when requested > available\n}\n\ntry {\n    take(5, 3);\n} catch (InsufficientStockException \$e) {\n    echo \$e->getMessage(), \" (asked for {\$e->requested})\";\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfinal class InsufficientStockException extends RuntimeException\n{\n    public function __construct(public readonly int \$requested, public readonly int \$available)\n    {\n        parent::__construct(\"Only \$available left\");\n    }\n}\n\nfunction take(int \$requested, int \$available): void\n{\n    if (\$requested > \$available) {\n        throw new InsufficientStockException(\$requested, \$available);\n    }\n}\n\ntry {\n    take(5, 3);\n} catch (InsufficientStockException \$e) {\n    echo \$e->getMessage(), \" (asked for {\$e->requested})\";\n}\n",
                    'check' => ['value' => 'Only 3 left (asked for 5)'],
                    'mustUse' => ['extends'],
                ],
            ],
        ],
        [
            'id' => 'debugging',
            'title' => 'Debugging techniques',
            'minutes' => 8,
            'body' => <<<'__MD'
## Read the error message — all of it

```text
Fatal error: Uncaught TypeError: score(): Argument #1 ($actual) must be of type ?float,
string given, called in /app/src/Controller/KpiController.php on line 214
and defined in /app/src/Service/ScoringService.php:38
```

It tells you **what** (TypeError), **which argument**, **what it got**, **who called** and **where**. Most bugs are solved by reading this slowly.

## Quick inspection tools

```php run error
<?php
$row = ['id' => 7, 'actual' => '88.5', 'target' => null];

var_dump($row);                                   // types matter: '88.5' is a string!
echo json_encode($row, JSON_PRETTY_PRINT), "\n";
error_log('row = ' . var_export($row, true));     // goes to the log, not the page
debug_print_backtrace();
assert($row['id'] > 0, 'id must be positive');   // dev-only sanity checks
echo "memory: ", round(memory_get_usage() / 1024), " KB\n";

$t = hrtime(true);
usleep(20000);
echo "took ", round((hrtime(true) - $t) / 1e6, 1), " ms\n";
```

## Habits that find bugs faster

1. **Reproduce** it reliably first — ideally as a small test.
2. **Check your assumptions** with `var_dump` (is it null? a string? an array?).
3. **Binary search**: comment out half the code / add a dump in the middle.
4. **Use a debugger**: Xdebug with VS Code or PhpStorm lets you set breakpoints and step through lines, inspecting every variable.
5. **Read the logs**: PHP's `error_log`, the web server log, the database log.
6. **Static analysis** (PHPStan / Psalm) finds many bugs without running anything.
7. **Write a regression test** once fixed, so it never returns.

:::kpi
KPI360's `scripts/doctor.php` checks the environment (PHP version, extensions, DB connection, writable folders) and the `CLAUDE.md` notes known tool pitfalls — a cheap way to save the next developer hours. Its rule *"Report real numbers; if a part is missing from the output, it did not run"* is a good debugging mindset in general.
:::
__MD,
        ],
    ],
];
