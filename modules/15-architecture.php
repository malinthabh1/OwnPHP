<?php
return [
    'id' => 'architecture',
    'title' => 'Architecture & Design Patterns',
    'level' => 'Advanced',
    'summary' => 'Layered (MVC-style) apps, pure services and domain objects, dependency injection, SOLID, and the patterns you will meet in real code.',
    'lessons' => [
        [
            'id' => 'layers',
            'title' => 'Layers: controller, service, repository, domain',
            'minutes' => 12,
            'body' => <<<'__MD'
As an app grows, *where* code lives matters as much as *what* it does. A common, proven layout:

```text
public/index.php        front controller: bootstrap, security headers, routes, error page
src/Core/               framework-ish plumbing: Router, View, Database, Auth, Csrf, Input, Flash
src/Controller/         one class per area: read request → check permission → call → respond
src/Service/            business rules that don't belong to one table (ScoringService)
src/Domain/             value objects & enums: Score, TargetSet, Direction, ScopeLevel
src/Repository/         all SQL, one class per area: KpiRepository, UserRepository...
views/                  templates only: loops, ifs, e() - no SQL, no business rules
migrations/             numbered schema changes
tests/                  unit tests (pure code) and end-to-end tests (real requests)
```

| Layer | May use | Must NOT |
|---|---|---|
| Controller | Input, Repositories, Services, View, Flash | contain SQL or scoring maths |
| Service | Domain objects | touch `$_POST`, sessions, the DB or the clock |
| Repository | Database | decide business rules or render HTML |
| Domain | nothing but PHP | depend on anything else |
| View | the data it was given, `e()` | query the database |

```php run
<?php
declare(strict_types=1);

// ---- Domain ---------------------------------------------------------
enum Direction: string { case HigherBetter = 'HIGHER_BETTER'; case LowerBetter = 'LOWER_BETTER'; }

final class Score
{
    public function __construct(public readonly int $level, public readonly bool $isDeviated) {}
}

// ---- Service: pure, no I/O ----------------------------------------
final class ScoringService
{
    /** @param array{1:float,2:float,3:float,4:float,5:float} $levels threshold per level */
    public function score(float $actual, Direction $dir, array $levels, int $trigger = 2): Score
    {
        $level = 1;
        for ($l = 5; $l >= 1; $l--) {
            $met = $dir === Direction::HigherBetter ? $actual >= $levels[$l] : $actual <= $levels[$l];
            if ($met) { $level = $l; break; }
        }
        return new Score($level, $level <= $trigger);
    }
}

// ---- Repository (fake, in memory) --------------------------------------
final class KpiRepository
{
    private array $rows = [7 => ['plant_id' => 1, 'name' => 'Line efficiency', 'direction' => 'HIGHER_BETTER',
        'levels' => [1 => 0, 2 => 70, 3 => 80, 4 => 85, 5 => 90]]];
    public array $saved = [];

    public function find(int $id, int $plantId): ?array
    {
        $r = $this->rows[$id] ?? null;
        return $r !== null && $r['plant_id'] === $plantId ? $r : null;
    }

    public function saveEntry(int $kpiId, float $actual, Score $s): void
    {
        $this->saved[] = compact('kpiId', 'actual') + ['level' => $s->level, 'deviated' => $s->isDeviated];
    }
}

// ---- Controller --------------------------------------------------------
final class KpiController
{
    public function __construct(private KpiRepository $kpis, private ScoringService $scoring) {}

    public function update(int $kpiId, array $post, int $userPlantId): string
    {
        $kpi = $this->kpis->find($kpiId, $userPlantId);           // scoped read
        if ($kpi === null) return '404 KPI not found';

        $actual = filter_var($post['actual'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($actual === false) return '422 Actual must be a number';

        $score = $this->scoring->score($actual, Direction::from($kpi['direction']), $kpi['levels']);
        $this->kpis->saveEntry($kpiId, $actual, $score);          // server computes the score, never the client
        return sprintf('303 Saved %s = %s (level %d%s)', $kpi['name'], $actual, $score->level, $score->isDeviated ? ', DEVIATED' : '');
    }
}

$repo = new KpiRepository();
$controller = new KpiController($repo, new ScoringService());
echo $controller->update(7, ['actual' => '88'], 1), "\n";
echo $controller->update(7, ['actual' => '65'], 1), "\n";
echo $controller->update(7, ['actual' => 'abc'], 1), "\n";
echo $controller->update(7, ['actual' => '99'], 2), "\n";
print_r($repo->saved);
```

:::kpi Why `ScoringService` is "pure"
Its doc comment: *"This is the single place the deviation rule exists. The result is written to kpi_entry by the server on submit and is NEVER accepted from the client — the red highlight in the grid, the 'problem solving required' gate and the scorecard roll-up all read the same computed columns, so they can never disagree. Pure: no database, no session, no clock. Fully unit tested."* Pure code is the easiest code to test and to trust.
:::
__MD,
            'quiz' => [
                ['q' => 'Where should the rule "level ≤ 2 means deviated" live?', 'options' => ['In the template', 'In JavaScript', 'In one domain service, computed on the server'], 'answer' => 2],
                ['q' => 'What makes a function "pure"?', 'options' => ['It has no parameters', 'Same input → same output, no side effects or hidden I/O', 'It is static'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'di',
            'title' => 'Dependency injection and SOLID',
            'minutes' => 11,
            'body' => <<<'__MD'
**Dependency injection (DI)**: a class receives the objects it needs (through its constructor) instead of creating or fetching them itself. That makes dependencies visible and swappable — especially in tests.

```php run
<?php
declare(strict_types=1);

interface Clock { public function now(): DateTimeImmutable; }

final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable { return new DateTimeImmutable(); }
}

final class FixedClock implements Clock
{
    public function __construct(private DateTimeImmutable $at) {}
    public function now(): DateTimeImmutable { return $this->at; }
}

final class ActionDueChecker
{
    public function __construct(private Clock $clock) {}      // injected

    public function isOverdue(string $due): bool
    {
        return new DateTimeImmutable($due) < $this->clock->now()->setTime(0, 0);
    }
}

// Production wiring
$checker = new ActionDueChecker(new SystemClock());
var_dump($checker->isOverdue('2000-01-01'));

// Test wiring: time is under our control, so the result never changes
$test = new ActionDueChecker(new FixedClock(new DateTimeImmutable('2026-12-06')));
var_dump($test->isOverdue('2026-12-05'), $test->isOverdue('2026-12-06'));
```

## Wiring it all together: a composition root

Somewhere (the front controller) objects are created and connected once:

```php
$db      = Database::instance();
$kpis    = new KpiRepository($db);
$users   = new UserRepository($db);
$auth    = new Auth($users);
$scoring = new ScoringService();
$kpiController = new KpiController($kpis, $scoring, $auth);
```

Big frameworks automate this with a **DI container** (PSR-11) that builds objects from their constructor types.

## SOLID in one table

| Principle | Means | Smell when broken |
|---|---|---|
| **S**ingle responsibility | one reason to change | a 3,000-line `functions.php` |
| **O**pen/closed | add behaviour by adding code, not editing old code | a growing `switch` on type everywhere |
| **L**iskov substitution | a subclass works wherever the parent does | overrides that throw "not supported" |
| **I**nterface segregation | small, focused interfaces | classes implementing methods they don't need |
| **D**ependency inversion | depend on abstractions (interfaces) | `new MySqlConnection()` deep inside business code |

:::tip Don't over-engineer
KPI360's style rule: *"No speculative abstractions."* Add an interface when you have a real second implementation (e.g. a fake for tests, or Outlook vs a test calendar) — not "just in case".
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Inject a notifier',
                    'task' => "Make `AlertService` receive a `Notifier` through its constructor. Write `ArrayNotifier` that stores messages in a public array. After `alertDeviated(['EFF-01', 'OTD-03'])` print the stored messages:\n\n```text\nKPI EFF-01 deviated\nKPI OTD-03 deviated\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\ninterface Notifier\n{\n    public function send(string \$message): void;\n}\n\n// ArrayNotifier + AlertService here\n\n\$notifier = new ArrayNotifier();\n(new AlertService(\$notifier))->alertDeviated(['EFF-01', 'OTD-03']);\necho implode(\"\\n\", \$notifier->messages);\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\ninterface Notifier\n{\n    public function send(string \$message): void;\n}\n\nfinal class ArrayNotifier implements Notifier\n{\n    public array \$messages = [];\n    public function send(string \$message): void\n    {\n        \$this->messages[] = \$message;\n    }\n}\n\nfinal class AlertService\n{\n    public function __construct(private Notifier \$notifier) {}\n\n    public function alertDeviated(array \$codes): void\n    {\n        foreach (\$codes as \$code) {\n            \$this->notifier->send(\"KPI \$code deviated\");\n        }\n    }\n}\n\n\$notifier = new ArrayNotifier();\n(new AlertService(\$notifier))->alertDeviated(['EFF-01', 'OTD-03']);\necho implode(\"\\n\", \$notifier->messages);\n",
                    'check' => ['value' => "KPI EFF-01 deviated\nKPI OTD-03 deviated"],
                    'mustUse' => ['__construct'],
                ],
            ],
        ],
        [
            'id' => 'patterns',
            'title' => 'Design patterns you will meet',
            'minutes' => 14,
            'body' => <<<'__MD'
Patterns are named solutions to recurring problems. Recognise them; don't force them.

## Singleton — one shared instance

```php run
<?php
final class Database
{
    private static ?self $instance = null;
    public int $queries = 0;

    private function __construct() { echo "connecting...\n"; }   // can't `new` from outside

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }
}

Database::instance()->queries++;
Database::instance()->queries++;
echo Database::instance()->queries, " queries on one connection\n";
```

KPI360's `Database::instance()` is a singleton so one request opens one connection. The trade-off: it's global state, so classes should *receive* the instance (repositories take `Database` in their constructor) rather than call `instance()` everywhere.

## Strategy — swap an algorithm

```php run
<?php
interface ScoringStrategy { public function met(float $actual, float $target): bool; }

final class HigherBetter implements ScoringStrategy { public function met(float $a, float $t): bool { return $a >= $t; } }
final class LowerBetter implements ScoringStrategy { public function met(float $a, float $t): bool { return $a <= $t; } }
final class WithinBand implements ScoringStrategy
{
    public function __construct(private float $tolerance) {}
    public function met(float $a, float $t): bool { return abs($a - $t) <= $this->tolerance + 1e-9; }
}

$kpis = [
    ['Efficiency', 88, 85, new HigherBetter()],
    ['Defects ppm', 640, 500, new LowerBetter()],
    ['Moisture %', 4.2, 4.0, new WithinBand(0.2)],
];
foreach ($kpis as [$name, $actual, $target, $strategy]) {
    printf("%-12s %s\n", $name, $strategy->met($actual, $target) ? 'met' : 'NOT met');
}
```

(A backed enum with a `match` — like KPI360's `Direction` — is a lightweight strategy when the variants are fixed.)

## Factory — centralise creation

```php run
<?php
interface Exporter { public function export(array $rows): string; }
final class CsvExporter implements Exporter
{
    public function export(array $rows): string
    {
        $h = fopen('php://memory', 'w+');
        foreach ($rows as $r) fputcsv($h, $r, escape: '');
        rewind($h);
        return stream_get_contents($h);
    }
}
final class JsonExporter implements Exporter
{
    public function export(array $rows): string { return json_encode($rows); }
}

final class ExporterFactory
{
    public static function for(string $format): Exporter
    {
        return match ($format) {
            'csv'  => new CsvExporter(),
            'json' => new JsonExporter(),
            default => throw new InvalidArgumentException("Unknown format $format"),
        };
    }
}

$rows = [['EFF-01', 88], ['DEF-02', 640]];
echo ExporterFactory::for('csv')->export($rows);
echo ExporterFactory::for('json')->export($rows), "\n";
```

## Observer / events — react without coupling

```php run
<?php
final class EventBus
{
    private array $listeners = [];
    public function on(string $event, callable $fn): void { $this->listeners[$event][] = $fn; }
    public function emit(string $event, array $payload = []): void
    {
        foreach ($this->listeners[$event] ?? [] as $fn) $fn($payload);
    }
}

$bus = new EventBus();
$bus->on('kpi.deviated', fn($p) => print("Email HOD about {$p['code']}\n"));
$bus->on('kpi.deviated', fn($p) => print("Open problem-solving case for {$p['code']}\n"));
$bus->on('kpi.deviated', fn($p) => print("Write audit log\n"));

$bus->emit('kpi.deviated', ['code' => 'OTD-03']);
```

## Decorator — add behaviour by wrapping

```php run
<?php
interface Rates { public function rate(string $currency): float; }

final class SlowApiRates implements Rates
{
    public int $calls = 0;
    public function rate(string $c): float { $this->calls++; return ['USD' => 300.5, 'EUR' => 325.1][$c]; }
}

final class CachedRates implements Rates                 // same interface, wraps another
{
    private array $cache = [];
    public function __construct(private Rates $inner) {}
    public function rate(string $c): float { return $this->cache[$c] ??= $this->inner->rate($c); }
}

$api = new SlowApiRates();
$rates = new CachedRates($api);
foreach (['USD', 'USD', 'EUR', 'USD'] as $c) $rates->rate($c);
echo "API called {$api->calls} times for 4 lookups\n";
```

## Others worth knowing by name

| Pattern | One-liner | Example |
|---|---|---|
| Repository | collection-like access to stored objects | `KpiRepository` |
| Value object | immutable, compared by value | `Score`, `Money` |
| Front controller | one entry point for all requests | `public/index.php` |
| Template method | base class defines steps, subclasses fill one in | abstract `Notification::send()` |
| Adapter | make one interface look like another | wrap `sqlsrv_*` or a SDK behind your interface |
| Middleware / pipeline | chain of handlers around a request | PSR-15, Laravel middleware |
| Null object | a do-nothing implementation instead of `null` checks | `NullLogger` |
__MD,
            'quiz' => [
                ['q' => 'Which pattern adds caching without changing the original class?', 'options' => ['Singleton', 'Decorator', 'Factory'], 'answer' => 1],
                ['q' => 'What is the main drawback of a Singleton?', 'options' => ['It is slow', 'It is global state that\'s hard to replace in tests', 'It uses more memory'], 'answer' => 1],
            ],
        ],
    ],
];
