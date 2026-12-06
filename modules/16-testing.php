<?php
return [
    'id' => 'testing',
    'title' => 'Testing & Code Quality',
    'level' => 'Advanced',
    'summary' => 'Write unit tests (from a tiny harness to PHPUnit and Pest), test edge cases, use test doubles, and add static analysis and coding standards.',
    'lessons' => [
        [
            'id' => 'unit-tests',
            'title' => 'Unit tests from scratch',
            'minutes' => 13,
            'body' => <<<'__MD'
A **unit test** runs a small piece of code with known input and checks the output. Tests catch regressions, document behaviour, and let you refactor without fear.

You don't need a framework to start — here is a ~40-line harness modelled on KPI360's `tests/TinyTest.php`:

```php run
<?php
declare(strict_types=1);

final class TinyTest
{
    private int $passed = 0;
    private array $failures = [];

    public function group(string $name): void { echo "\n$name\n"; }

    public function is(mixed $expected, mixed $actual, string $what): void
    {
        $this->assert($expected === $actual, $what, 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }

    public function near(float $expected, ?float $actual, string $what): void
    {
        $this->assert($actual !== null && abs($expected - $actual) < 0.001, $what, "expected ~$expected, got " . var_export($actual, true));
    }

    public function throws(callable $fn, string $what): void
    {
        try { $fn(); $this->assert(false, $what, 'no exception thrown'); }
        catch (Throwable) { $this->assert(true, $what, ''); }
    }

    private function assert(bool $ok, string $what, string $detail): void
    {
        if ($ok) { $this->passed++; echo "  ok   $what\n"; return; }
        $this->failures[] = $what;
        echo "  FAIL $what\n       $detail\n";
    }

    public function done(): int
    {
        printf("\n%d passed, %d failed\n", $this->passed, count($this->failures));
        return $this->failures ? 1 : 0;      // exit code for CI pipelines
    }
}

// ---- code under test ---------------------------------------------------
function resolveLevel(float $actual, array $levels): int   // higher is better, thresholds for levels 2..5
{
    if (array_keys($levels) != [2, 3, 4, 5]) {
        throw new InvalidArgumentException('Thresholds for levels 2-5 are required.');
    }
    for ($level = 5; $level >= 2; $level--) {
        if ($actual >= $levels[$level] - 1e-9) {
            return $level;
        }
    }
    return 1;
}

// ---- tests ---------------------------------------------------------------
$t = new TinyTest();
$oee = [2 => 65, 3 => 70, 4 => 75, 5 => 80];

$t->group('HIGHER_BETTER levels');
$t->is(5, resolveLevel(85.0, $oee), 'well above the top threshold caps at 5');
$t->is(5, resolveLevel(80.0, $oee), 'exactly on a threshold takes the higher level');
$t->is(4, resolveLevel(79.99, $oee), 'just under level 5');
$t->is(1, resolveLevel(64.99, $oee), 'below level 2 falls to 1');
$t->is(1, resolveLevel(-50.0, $oee), 'negative actuals still clamp to 1');

$t->group('floating point');
$t->is(5, resolveLevel(0.1 + 0.2, [2 => 0, 3 => 0.1, 4 => 0.2, 5 => 0.3]), '0.1 + 0.2 reaches a 0.3 threshold');

$t->group('errors');
$t->throws(fn() => resolveLevel(50, []), 'missing thresholds throw');

exit($t->done());
```

The last two groups are the interesting ones: **edge cases** (exactly on a threshold, negatives, float rounding) are where bugs hide.

:::kpi
KPI360's `tests/ScoringServiceTest.php` has cases like *"exactly on a threshold takes the higher level"* and *"level 1 is the floor, however bad"* — each test name reads as a rule of the business. `php tests/run.php` runs every `*Test.php` file and exits non-zero on failure *"so it drops straight into the Azure pipeline as one step"*. There are also ~836 end-to-end checks (`tests/e2e/`) that drive real HTTP requests as different roles.
:::

## What to test

- **Pure logic first** (services, value objects, validation) — fast and reliable.
- **Boundaries**: 0, negative, empty, null, max length, exactly-on-the-limit, Feb 29, Unicode.
- **Every bug you fix** gets a test that would have caught it.
- **Permissions**: "user from plant B cannot open plant A's KPI" is a test, not a hope.
__MD,
            'exercises' => [
                [
                    'title' => 'Write the missing tests',
                    'task' => "The `isValidKpiCode()` function is given. Complete the tests so that **all 5 pass** and the last line prints `5 passed, 0 failed`. Test: a valid code, lowercase, missing dash, too many digits, and an empty string.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction isValidKpiCode(string \$s): bool\n{\n    return preg_match('/^[A-Z]{3}-\\d{2}\$/', \$s) === 1;\n}\n\n\$passed = \$failed = 0;\nfunction check(bool \$ok, string \$what): void\n{\n    global \$passed, \$failed;\n    \$ok ? \$passed++ : \$failed++;\n    echo (\$ok ? 'ok   ' : 'FAIL '), \$what, \"\\n\";\n}\n\ncheck(isValidKpiCode('EFF-01') === true, 'accepts a valid code');\n// add 4 more checks\n\necho \"\$passed passed, \$failed failed\";\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction isValidKpiCode(string \$s): bool\n{\n    return preg_match('/^[A-Z]{3}-\\d{2}\$/', \$s) === 1;\n}\n\n\$passed = \$failed = 0;\nfunction check(bool \$ok, string \$what): void\n{\n    global \$passed, \$failed;\n    \$ok ? \$passed++ : \$failed++;\n    echo (\$ok ? 'ok   ' : 'FAIL '), \$what, \"\\n\";\n}\n\ncheck(isValidKpiCode('EFF-01') === true, 'accepts a valid code');\ncheck(isValidKpiCode('eff-01') === false, 'rejects lowercase');\ncheck(isValidKpiCode('EFF01') === false, 'rejects a missing dash');\ncheck(isValidKpiCode('EFF-001') === false, 'rejects three digits');\ncheck(isValidKpiCode('') === false, 'rejects empty');\n\necho \"\$passed passed, \$failed failed\";\n",
                    'check' => ['type' => 'regex', 'value' => '5 passed, 0 failed$'],
                ],
            ],
        ],
        [
            'id' => 'phpunit',
            'title' => 'PHPUnit, Pest and test doubles',
            'minutes' => 10,
            'body' => <<<'__MD'
For larger projects use **PHPUnit** (the standard) or **Pest** (a friendlier syntax on top of it).

```bash
composer require --dev phpunit/phpunit
vendor/bin/phpunit tests
vendor/bin/phpunit --filter ScoringServiceTest
vendor/bin/phpunit --coverage-html coverage     # needs Xdebug or PCOV
```

```php title="tests/ScoringServiceTest.php (PHPUnit)"
<?php
declare(strict_types=1);

use KpiV2\Domain\Direction;
use KpiV2\Domain\TargetSet;
use KpiV2\Service\ScoringService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ScoringServiceTest extends TestCase
{
    private ScoringService $scoring;

    protected function setUp(): void
    {
        $this->scoring = new ScoringService();
    }

    #[DataProvider('oeeCases')]
    public function testHigherBetterLevels(float $actual, int $expected): void
    {
        $oee = new TargetSet(Direction::HigherBetter, 60, 65, 70, 75, 80);
        self::assertSame($expected, $this->scoring->resolveLevel($actual, $oee));
    }

    public static function oeeCases(): iterable
    {
        yield 'caps at 5'          => [85.0, 5];
        yield 'on threshold'       => [80.0, 5];
        yield 'just under level 5' => [79.99, 4];
        yield 'floor is 1'         => [-50.0, 1];
    }

    public function testNoActualIsUnscored(): void
    {
        $score = $this->scoring->score(null, new TargetSet(Direction::HigherBetter, 60, 65, 70, 75, 80));
        self::assertFalse($score->isScored());
        self::assertSame('DRAFT', $score->entryStatus());
    }
}
```

```php title="The same in Pest"
it('caps at level 5', function () {
    expect((new ScoringService)->resolveLevel(85.0, oee()))->toBe(5);
});
```

## Test doubles

When code depends on something slow or external (DB, email, HTTP, the clock), give it a **double** in tests:

| Double | Does |
|---|---|
| Dummy | fills a parameter, never used |
| Stub | returns canned answers |
| Fake | a working lightweight implementation (in-memory repository, SQLite instead of SQL Server) |
| Spy | records how it was called, checked afterwards |
| Mock | pre-programmed expectations, fails if not called as expected |

```php run
<?php
declare(strict_types=1);

interface Mailer { public function send(string $to, string $subject): void; }

final class SpyMailer implements Mailer
{
    public array $sent = [];
    public function send(string $to, string $subject): void { $this->sent[] = [$to, $subject]; }
}

final class DeviationNotifier
{
    public function __construct(private Mailer $mailer) {}
    public function notify(array $kpi): void
    {
        if ($kpi['level'] <= 2) {
            $this->mailer->send($kpi['owner_email'], "KPI {$kpi['code']} deviated");
        }
    }
}

$spy = new SpyMailer();
$n = new DeviationNotifier($spy);
$n->notify(['code' => 'EFF-01', 'level' => 4, 'owner_email' => 'a@mas.lk']);
$n->notify(['code' => 'OTD-03', 'level' => 2, 'owner_email' => 'k@mas.lk']);

assert(count($spy->sent) === 1, 'only the deviated KPI sends mail');
echo count($spy->sent) === 1 && $spy->sent[0] === ['k@mas.lk', 'KPI OTD-03 deviated'] ? "ok   sends exactly one mail to the owner\n" : "FAIL\n";
```
__MD,
            'quiz' => [
                ['q' => 'A class records calls so the test can inspect them afterwards. That is a…', 'options' => ['Stub', 'Spy', 'Dummy'], 'answer' => 1],
                ['q' => 'Why should a test runner exit with a non-zero code on failure?', 'options' => ['To look serious', 'So CI pipelines stop the deployment', 'PHP requires it'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'quality',
            'title' => 'Static analysis, style and documentation',
            'minutes' => 8,
            'body' => <<<'__MD'
## Static analysis finds bugs without running code

**PHPStan** and **Psalm** read your code and the types (including docblock types) and report things like calling a method on something that may be `null`, wrong argument types, dead code and undefined variables.

```bash
composer require --dev phpstan/phpstan
vendor/bin/phpstan analyse src --level=8     # levels 0 (lenient) .. 10 (strictest)
```

```php title="Typical PHPStan finding"
$kpi = $this->kpis->find($id, $plantId);   // returns ?array
echo $kpi['name'];                          // ✗ Offset 'name' might not exist on array|null
```

## Docblock types say more than PHP types can

```php
/** @return list<array{kpi_id:int, code:string, target:float|null}> */
public function activeForPlant(int $plantId): array

/** @param array<string,mixed> $data */
public static function render(string $template, array $data = []): string

/**
 * @template T
 * @param  callable(self):T $work
 * @return T
 */
public function transaction(callable $work): mixed
```

These are straight from KPI360: `list<...>`, array shapes `array{...}` and generics `@template T` tell both humans and PHPStan exactly what flows where.

## Coding style

- Follow **PSR-12 / PER Coding Style**: 4 spaces, braces on their own line for classes and methods, one class per file, `declare(strict_types=1)`.
- Automate it: `php-cs-fixer fix` or `phpcbf`. Style debates end when a tool decides.
- Naming: `PascalCase` classes, `camelCase` methods and variables, `UPPER_CASE` constants, `snake_case` database columns.

## Quality checklist before "done"

1. `php -l` / the IDE shows no syntax errors.
2. Tests pass — and you've **seen** them pass (KPI360: *"Report real numbers"*).
3. Static analysis is clean at your chosen level.
4. No `var_dump`, `die`, or commented-out code left behind.
5. Docs/README updated if behaviour changed (KPI360 keeps `docs/PROJECT_GUIDE.md` current).
6. Code review by someone else.
__MD,
        ],
    ],
];
