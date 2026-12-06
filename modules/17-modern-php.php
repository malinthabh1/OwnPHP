<?php
return [
    'id' => 'modern',
    'title' => 'Advanced & Modern PHP',
    'level' => 'Advanced',
    'summary' => 'Generators, iterators and SPL, attributes and reflection, fibers, streams and HTTP, and a tour of what changed from PHP 7 to 8.4.',
    'lessons' => [
        [
            'id' => 'generators',
            'title' => 'Generators and iterators',
            'minutes' => 12,
            'body' => <<<'__MD'
A **generator** is a function that `yield`s values one at a time instead of building a whole array. It uses almost no memory, however many items it produces — ideal for big files, exports and database cursors.

```php run
<?php
function numbers(int $max): Generator
{
    for ($i = 1; $i <= $max; $i++) {
        yield $i;                     // pause here, hand out $i, resume on the next loop
    }
}

foreach (numbers(5) as $n) {
    echo $n, ' ';
}
echo "\n";

// Memory: an array of 1,000,000 ints vs a generator
$before = memory_get_usage();
$arr = range(1, 1_000_000);
printf("array:     %5.1f MB\n", (memory_get_usage() - $before) / 1048576);
unset($arr);

$before = memory_get_usage();
$sum = 0;
foreach (numbers(1_000_000) as $n) { $sum += $n; }
printf("generator: %5.1f MB (sum %d)\n", (memory_get_usage() - $before) / 1048576, $sum);
```

## Reading a large CSV lazily

```php run
<?php
function readCsv(string $file): Generator
{
    $h = fopen($file, 'r');
    try {
        $header = fgetcsv($h, escape: '');
        while (($row = fgetcsv($h, escape: '')) !== false) {
            yield array_combine($header, $row);       // one row in memory at a time
        }
    } finally {
        fclose($h);                                  // runs even if the loop stops early
    }
}

function onlyDeviated(iterable $rows): Generator      // generators compose like pipes
{
    foreach ($rows as $r) {
        $met = $r['direction'] === 'LOWER_BETTER' ? $r['actual'] <= $r['target'] : $r['actual'] >= $r['target'];
        if (!$met && $r['direction'] !== 'BAND') {
            yield $r['code'] => $r['name'];
        }
    }
}

foreach (onlyDeviated(readCsv('kpi.csv')) as $code => $name) {
    echo "$code $name\n";
}
```

## Keys, yield from, send and return

```php run
<?php
function inner(): Generator { yield 1; yield 2; return 'inner done'; }

function outer(): Generator
{
    $result = yield from inner();       // delegate
    echo "($result)\n";
    yield 3;
}
foreach (outer() as $v) echo $v, "\n";

function logger(): Generator
{
    while (true) {
        $line = yield;                  // receive values
        echo "LOG: $line\n";
    }
}
$log = logger();
$log->current();
$log->send('first');
$log->send('second');

print_r(iterator_to_array((function () { yield 'a' => 1; yield 'b' => 2; })()));
```

## SPL: ready-made data structures and iterators

```php run
<?php
$queue = new SplQueue();
$queue->enqueue('task A'); $queue->enqueue('task B');
echo $queue->dequeue(), "\n";

$heap = new SplPriorityQueue();
$heap->insert('low', 1); $heap->insert('urgent', 10); $heap->insert('medium', 5);
while (!$heap->isEmpty()) echo $heap->extract(), ' ';
echo "\n";

$fixed = new SplFixedArray(3);
$fixed[0] = 'x';
echo $fixed->getSize(), "\n";

$it = new LimitIterator(new ArrayIterator(range(1, 100)), 10, 3);
echo implode(',', iterator_to_array($it, false)), "\n";

$storage = new SplObjectStorage();          // objects as keys
$a = new stdClass();
$storage[$a] = 'metadata for a';
echo $storage[$a], "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Fibonacci generator',
                    'task' => "Write a generator `fib()` that yields Fibonacci numbers forever (0, 1, 1, 2, 3, 5…). Print the first 10, comma-separated: `0,1,1,2,3,5,8,13,21,34`",
                    'starter' => "<?php\nfunction fib(): Generator\n{\n    // your code\n}\n\n\$out = [];\nforeach (fib() as \$i => \$n) {\n    if (\$i >= 10) break;\n    \$out[] = \$n;\n}\necho implode(',', \$out);\n",
                    'solution' => "<?php\nfunction fib(): Generator\n{\n    [\$a, \$b] = [0, 1];\n    while (true) {\n        yield \$a;\n        [\$a, \$b] = [\$b, \$a + \$b];\n    }\n}\n\n\$out = [];\nforeach (fib() as \$i => \$n) {\n    if (\$i >= 10) break;\n    \$out[] = \$n;\n}\necho implode(',', \$out);\n",
                    'check' => ['value' => '0,1,1,2,3,5,8,13,21,34'],
                    'mustUse' => ['yield'],
                ],
            ],
            'quiz' => [
                ['q' => 'Main benefit of a generator over returning an array?', 'options' => ['Faster CPU', 'Constant memory: values are produced one at a time', 'Sorted output'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'attributes-reflection',
            'title' => 'Attributes and reflection',
            'minutes' => 11,
            'since' => '8.0',
            'body' => <<<'__MD'
**Reflection** lets code inspect classes, methods, parameters and types at runtime. **Attributes** (`#[...]`) attach structured metadata that reflection can read. Frameworks use them for routes, validation, ORM mapping and DI.

```php run
<?php
declare(strict_types=1);

#[Attribute(Attribute::TARGET_METHOD)]
final class Route
{
    public function __construct(public string $method, public string $path, public ?string $guard = null) {}
}

final class KpiController
{
    #[Route('GET', '/kpi/browse', guard: 'kpi.view')]
    public function browse(): string { return 'list'; }

    #[Route('POST', '/kpi/{id}/update', guard: 'kpi.update')]
    public function update(string $id): string { return "update $id"; }

    public function helper(): void {}
}

// Build a route table by reading the attributes
foreach ((new ReflectionClass(KpiController::class))->getMethods() as $method) {
    foreach ($method->getAttributes(Route::class) as $attr) {
        $route = $attr->newInstance();
        printf("%-5s %-20s -> %s::%s()  [guard: %s]\n", $route->method, $route->path, $method->class, $method->name, $route->guard);
    }
}
```

## Validation with attributes

```php run
<?php
declare(strict_types=1);

#[Attribute(Attribute::TARGET_PROPERTY)]
final class Length { public function __construct(public int $max) {} }

#[Attribute(Attribute::TARGET_PROPERTY)]
final class Range { public function __construct(public float $min, public float $max) {} }

final class KpiInput
{
    public function __construct(
        #[Length(max: 10)] public string $code,
        #[Length(max: 200)] public string $name,
        #[Range(min: 0, max: 1_000_000)] public float $target,
    ) {}
}

function validate(object $o): array
{
    $errors = [];
    foreach ((new ReflectionObject($o))->getProperties() as $p) {
        $value = $p->getValue($o);
        foreach ($p->getAttributes() as $a) {
            $rule = $a->newInstance();
            if ($rule instanceof Length && mb_strlen($value) > $rule->max) {
                $errors[$p->getName()] = "max {$rule->max} characters";
            }
            if ($rule instanceof Range && ($value < $rule->min || $value > $rule->max)) {
                $errors[$p->getName()] = "must be between {$rule->min} and {$rule->max}";
            }
        }
    }
    return $errors;
}

print_r(validate(new KpiInput('EFF-01-TOO-LONG', 'Efficiency', -5)));
```

## Reflection for wiring (a tiny DI container)

```php run
<?php
final class Database {}
final class KpiRepository { public function __construct(public Database $db) {} }
final class ScoringService {}
final class KpiController { public function __construct(public KpiRepository $kpis, public ScoringService $scoring) {} }

final class Container
{
    private array $instances = [];

    public function get(string $class): object
    {
        if (isset($this->instances[$class])) {
            return $this->instances[$class];
        }
        $ctor = (new ReflectionClass($class))->getConstructor();
        $args = [];
        foreach ($ctor?->getParameters() ?? [] as $param) {
            $args[] = $this->get($param->getType()->getName());   // resolve dependencies recursively
        }
        echo "  built $class\n";
        return $this->instances[$class] = new $class(...$args);
    }
}

$c = new Container();
$controller = $c->get(KpiController::class);
var_dump($controller->kpis->db === $c->get(Database::class));
```
__MD,
        ],
        [
            'id' => 'http-streams',
            'title' => 'Streams, HTTP clients and talking to APIs',
            'minutes' => 9,
            'body' => <<<'__MD'
PHP treats files, memory, network connections and compression the same way: as **streams** with wrappers like `file://`, `php://`, `https://`, `compress.zlib://`.

```php run
<?php
// php://memory and php://temp: in-memory files (great for building CSVs)
$h = fopen('php://temp', 'w+');
fwrite($h, "line 1\nline 2\n");
rewind($h);
echo stream_get_contents($h);

// php://output writes straight to the response; php://input reads the raw request body
file_put_contents('php://output', "written via php://output\n");

// compression wrapper
file_put_contents('compress.zlib://data.gz', str_repeat('KPI360 ', 1000));
echo filesize('data.gz'), " bytes compressed\n";
echo strlen(file_get_contents('compress.zlib://data.gz')), " bytes uncompressed\n";
```

## Calling an HTTP API

(Network access is disabled in this sandbox; run these on your own machine.)

```php title="cURL - full control"
$ch = curl_init('https://api.example.com/v1/events');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode(['title' => 'LSTW huddle', 'start' => '2026-12-07T07:30:00']),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: Bearer ' . getenv('API_TOKEN')],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,           // ALWAYS set a timeout
    CURLOPT_CONNECTTIMEOUT => 5,
]);
$body = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
if ($body === false || $status >= 400) {
    throw new RuntimeException('API call failed: ' . curl_error($ch) . " (HTTP $status)");
}
$data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
```

```php title="Streams - quick GET"
$context = stream_context_create(['http' => ['timeout' => 10, 'header' => "Accept: application/json\r\n"]]);
$json = file_get_contents('https://api.example.com/v1/status', false, $context);
```

```php title="Guzzle (composer require guzzlehttp/guzzle)"
$client = new GuzzleHttp\Client(['base_uri' => 'https://api.example.com/v1/', 'timeout' => 10]);
$res = $client->post('events', ['json' => ['title' => 'LSTW huddle']]);
$data = json_decode((string) $res->getBody(), true);
```

:::kpi Slow external calls and the session lock
KPI360 creates Outlook events through a Power Automate flow. PHP's file sessions are **locked** while a request runs, so a slow HTTP call would freeze the user's other tabs. `Auth::withoutSessionLock(callable $work)` calls `session_write_close()`, runs the slow call, then `session_start()` again in a `finally` block. Timeouts, error handling and a fake client for tests (`LstwCalendarClient`) complete the picture.
:::
__MD,
        ],
        [
            'id' => 'fibers',
            'title' => 'Fibers and concurrency basics',
            'minutes' => 7,
            'since' => '8.1',
            'body' => <<<'__MD'
PHP runs one request in one thread, top to bottom. **Fibers** (PHP 8.1) are pausable functions: code can suspend in the middle and be resumed later. They're the building block for async libraries (ReactPHP, AMPHP, Revolt) — you'll rarely write them directly.

```php run
<?php
$fiber = new Fiber(function (string $name): string {
    echo "[$name] step 1\n";
    $got = Fiber::suspend('paused after step 1');   // hand control back
    echo "[$name] resumed with '$got'\n";
    Fiber::suspend('paused after step 2');
    echo "[$name] step 3\n";
    return 'finished';
});

$v = $fiber->start('job');
echo "main got: $v\n";
$v = $fiber->resume('hello');
echo "main got: $v\n";
$fiber->resume();
echo "main got return: ", $fiber->getReturn(), "\n";
```

## A tiny round-robin scheduler

```php run
<?php
function task(string $name, int $steps): Fiber
{
    return new Fiber(function () use ($name, $steps) {
        for ($i = 1; $i <= $steps; $i++) {
            echo "$name $i/$steps\n";
            Fiber::suspend();
        }
    });
}

$tasks = [task('import', 3), task('email', 2), task('report', 1)];
foreach ($tasks as $t) $t->start();
while ($tasks = array_filter($tasks, fn(Fiber $t) => !$t->isTerminated())) {
    foreach ($tasks as $t) $t->resume();
}
```

## How PHP apps really scale

- **Many processes**: PHP-FPM / IIS FastCGI run many PHP workers in parallel; each request is independent (shared-nothing).
- **Queues** for slow work: put a job in a queue (database table, Redis, RabbitMQ) and process it with a CLI worker or a scheduled task, so the web request returns fast.
- **Scheduled tasks**: cron / Windows Task Scheduler running `php scripts/send_reminders.php`.
- **Long-running servers** (FrankenPHP, RoadRunner, Swoole) keep the app in memory between requests — fast, but you must reset state yourself.
__MD,
        ],
        [
            'id' => 'versions',
            'title' => 'What changed: PHP 7.4 → 8.4',
            'minutes' => 10,
            'body' => <<<'__MD'
Much PHP code and many tutorials online are older. This table helps you modernise them.

| Version | Feature | Example |
|---|---|---|
| 7.4 | typed properties | `public int $id;` |
| 7.4 | arrow functions | `fn($x) => $x * 2` |
| 7.4 | `??=` | `$opts['page'] ??= 1;` |
| 8.0 | named arguments | `str_pad(string: 'x', length: 5)` |
| 8.0 | `match` | `match ($s) { 'A' => 1, default => 0 }` |
| 8.0 | nullsafe `?->` | `$user?->address?->city` |
| 8.0 | constructor promotion | `__construct(private Db $db) {}` |
| 8.0 | union types, `mixed`, `static` return | `int\|float` |
| 8.0 | attributes | `#[Route('/x')]` |
| 8.0 | `str_contains`, `str_starts_with` | |
| 8.0 | saner string ↔ number comparison | `0 == "a"` is now false |
| 8.0 | JIT compiler | `opcache.jit` |
| 8.1 | enums | `enum Status: string { ... }` |
| 8.1 | readonly properties | `public readonly int $id` |
| 8.1 | first-class callables | `strlen(...)` |
| 8.1 | `never` type, fibers, `new` in initializers | |
| 8.1 | `array_is_list()`, pure intersection types | |
| 8.2 | readonly classes | `readonly class Money {}` |
| 8.2 | DNF types, `true`/`false`/`null` standalone types | `(A&B)\|null` |
| 8.2 | `#[\SensitiveParameter]` (hides values in traces) | |
| 8.3 | typed class constants | `const string TABLE = 'kpi';` |
| 8.3 | `#[\Override]`, `json_validate()` | |
| 8.3 | dynamic class constant fetch | `Status::{$name}` |
| 8.4 | property hooks | `public string $x { get => ...; }` |
| 8.4 | asymmetric visibility | `public private(set) int $n` |
| 8.4 | `array_find`, `array_any`, `array_all` | |
| 8.4 | `new Foo()->method()` without extra parentheses | |
| 8.4 | `#[\Deprecated]`, lazy objects, `mb_trim` | |

```php run
<?php
// A few in action
final class Kpi
{
    const string TABLE = 'kpi';                                   // 8.3 typed constant
    public function __construct(
        public readonly string $code,                             // 8.1 readonly
        private DateTimeImmutable $created = new DateTimeImmutable('2026-01-01'), // 8.1 new in initializer
    ) {}
    public function year(): int { return (int) $this->created->format('Y'); }
}

function login(string $user, #[\SensitiveParameter] string $password): never
{
    throw new RuntimeException('Login failed');
}

echo Kpi::TABLE, ' ', new Kpi('EFF-01')->year(), "\n";      // 8.4 new without parentheses
try { login('amaya', 'hunter2'); } catch (RuntimeException $e) {
    echo str_contains($e->getTraceAsString(), 'hunter2') ? "password leaked!\n" : "password hidden in the trace\n";
}
$name = 'TABLE';
echo constant(Kpi::class . '::' . $name), ' ', Kpi::{$name}, "\n";   // 8.3 dynamic constant fetch
```

:::warn Supported versions
Each PHP version gets ~2 years of bug fixes plus 2 years of security fixes. Running an unsupported version means unpatched vulnerabilities. Check [php.net/supported-versions](https://www.php.net/supported-versions.php). KPI360 targets PHP 8.4 (its `doctor.php` requires at least 8.2).
:::
__MD,
            'quiz' => [
                ['q' => 'In which version did `match` arrive?', 'options' => ['7.4', '8.0', '8.2'], 'answer' => 1],
                ['q' => 'What does `#[\SensitiveParameter]` do?', 'options' => ['Encrypts the parameter', 'Hides its value in stack traces', 'Makes it required'], 'answer' => 1],
            ],
        ],
    ],
];
