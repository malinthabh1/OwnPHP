<?php
return [
    'id' => 'oop',
    'title' => 'Object-Oriented PHP: Fundamentals',
    'level' => 'Intermediate',
    'summary' => 'Classes and objects, constructors, promotion, readonly, visibility, static members, constants, inheritance, abstract classes and interfaces.',
    'lessons' => [
        [
            'id' => 'classes',
            'title' => 'Classes, objects, properties and methods',
            'minutes' => 12,
            'body' => <<<'__MD'
A **class** is a blueprint; an **object** is one thing built from it. A class bundles **data** (properties) with the **behaviour** that uses it (methods).

```php run
<?php
declare(strict_types=1);

class Kpi
{
    public string $code;
    public string $name;
    public float $target;
    public ?float $actual = null;

    public function __construct(string $code, string $name, float $target)
    {
        $this->code = $code;          // $this = "the object this method was called on"
        $this->name = $name;
        $this->target = $target;
    }

    public function record(float $actual): void
    {
        $this->actual = $actual;
    }

    public function isMet(): bool
    {
        return $this->actual !== null && $this->actual >= $this->target;
    }

    public function summary(): string
    {
        $actual = $this->actual ?? '—';
        return "{$this->code} {$this->name}: $actual / {$this->target}" . ($this->isMet() ? ' ✓' : '');
    }
}

$eff = new Kpi('EFF-01', 'Line efficiency', 85);
$otd = new Kpi('OTD-03', 'On-time delivery', 95);

$eff->record(88.5);
$otd->record(91);

echo $eff->summary(), "\n";
echo $otd->summary(), "\n";
var_dump($eff instanceof Kpi);
```

## Objects are passed by handle

```php run
<?php
class Counter { public int $n = 0; }

function bump(Counter $c): void { $c->n++; }

$a = new Counter();
bump($a);
bump($a);
echo $a->n, "\n";          // 2 - the function changed the same object

$b = $a;                   // same object, two variables
$b->n = 100;
echo $a->n, "\n";          // 100

$c = clone $a;             // a real copy
$c->n = 1;
echo $a->n, ' ', $c->n, "\n";
```

## Chaining: methods that return `$this` or a new object

```php run
<?php
class QueryBuilder
{
    private array $where = [];
    private ?int $limit = null;

    public function __construct(private string $table) {}

    public function where(string $condition): static
    {
        $this->where[] = $condition;
        return $this;
    }

    public function limit(int $n): static
    {
        $this->limit = $n;
        return $this;
    }

    public function toSql(): string
    {
        $sql = "SELECT * FROM {$this->table}";
        if ($this->where) $sql .= ' WHERE ' . implode(' AND ', $this->where);
        if ($this->limit) $sql .= " LIMIT {$this->limit}";
        return $sql;
    }
}

echo (new QueryBuilder('kpi'))->where('plant_id = ?')->where('is_active = 1')->limit(20)->toSql(), "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'A BankAccount class',
                    'task' => "Create `BankAccount` with a `balance` (float, starts at 0), `deposit(float \$amount): void` and `withdraw(float \$amount): bool` (returns false and changes nothing if there isn't enough money). The test prints:\n\n```text\n70\nfalse\n70\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your class\n\n\$acc = new BankAccount();\n\$acc->deposit(100);\n\$acc->withdraw(30);\necho \$acc->balance, \"\\n\";\nvar_export(\$acc->withdraw(500));\necho \"\\n\", \$acc->balance;\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nclass BankAccount\n{\n    public float \$balance = 0;\n\n    public function deposit(float \$amount): void\n    {\n        \$this->balance += \$amount;\n    }\n\n    public function withdraw(float \$amount): bool\n    {\n        if (\$amount > \$this->balance) {\n            return false;\n        }\n        \$this->balance -= \$amount;\n        return true;\n    }\n}\n\n\$acc = new BankAccount();\n\$acc->deposit(100);\n\$acc->withdraw(30);\necho \$acc->balance, \"\\n\";\nvar_export(\$acc->withdraw(500));\necho \"\\n\", \$acc->balance;\n",
                    'check' => ['value' => "70\nfalse\n70"],
                ],
            ],
            'quiz' => [
                ['q' => 'What does `$this` refer to inside a method?', 'options' => ['The class', 'The object the method was called on', 'The parent class'], 'answer' => 1],
                ['q' => 'After `$b = $a;` (objects), changing `$b->x` changes…', 'options' => ['Only $b', 'The same object $a refers to'], 'answer' => 1, 'why' => 'Use `clone` for a separate copy.'],
            ],
        ],
        [
            'id' => 'visibility',
            'title' => 'Visibility, encapsulation and readonly',
            'minutes' => 12,
            'since' => '8.1',
            'body' => <<<'__MD'
| Keyword | Accessible from |
|---|---|
| `public` | anywhere |
| `protected` | the class and its subclasses |
| `private` | only this class |

**Encapsulation**: keep data private and expose methods that keep it valid.

```php run
<?php
declare(strict_types=1);

class Target
{
    private float $value;

    public function __construct(float $value)
    {
        $this->setValue($value);
    }

    public function setValue(float $value): void
    {
        if ($value < 0) {
            throw new InvalidArgumentException('Target cannot be negative.');
        }
        $this->value = $value;
    }

    public function value(): float
    {
        return $this->value;
    }
}

$t = new Target(85);
echo $t->value(), "\n";
try {
    $t->setValue(-5);
} catch (InvalidArgumentException $e) {
    echo 'Rejected: ', $e->getMessage(), "\n";
}
try {
    echo $t->value;
} catch (Error $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
```

## Constructor property promotion (PHP 8.0) and readonly (8.1)

```php run
<?php
declare(strict_types=1);

final class Score
{
    public function __construct(
        /** 1..5, or null when no actual value has been entered yet. */
        public readonly ?int $achievedLevel,
        public readonly ?float $deviationPct,
        public readonly bool $isDeviated,
    ) {
    }

    public static function unscored(): self
    {
        return new self(null, null, false);
    }

    public function isScored(): bool
    {
        return $this->achievedLevel !== null;
    }

    public function entryStatus(): string
    {
        if (!$this->isScored()) {
            return 'DRAFT';
        }
        return $this->isDeviated ? 'DEVIATED' : 'ON_TARGET';
    }
}

$s = new Score(achievedLevel: 2, deviationPct: -12.5, isDeviated: true);
echo $s->achievedLevel, ' ', $s->entryStatus(), "\n";
echo Score::unscored()->entryStatus(), "\n";

try {
    $s->achievedLevel = 5;            // readonly: set once, in the constructor
} catch (Error $e) {
    echo $e->getMessage(), "\n";
}
```

:::kpi Immutable value objects
That is `src/Domain/Score.php` from KPI360, trimmed. Its doc comment says *"The outcome of scoring one actual value. Immutable."* Because the properties are `readonly`, a Score can be passed around the app and nobody can change the result after the scorer computed it. `TargetSet` (the five target levels of a KPI) is built the same way.
:::

## Readonly classes (PHP 8.2) and asymmetric visibility (PHP 8.4)

```php run
<?php
declare(strict_types=1);

readonly class Money
{
    public function __construct(public int $cents, public string $currency) {}

    public function add(Money $other): static
    {
        return new static($this->cents + $other->cents, $this->currency);  // "wither": return a new object
    }
}
$total = (new Money(1050, 'LKR'))->add(new Money(250, 'LKR'));
echo $total->cents, " {$total->currency}\n";

// PHP 8.4: readable everywhere, writable only inside the class
class Counter
{
    public private(set) int $count = 0;
    public function hit(): void { $this->count++; }
}
$c = new Counter();
$c->hit(); $c->hit();
echo $c->count, "\n";
try { $c->count = 99; } catch (Error $e) { echo $e->getMessage(), "\n"; }
```
__MD,
            'exercises' => [
                [
                    'title' => 'An immutable Period',
                    'task' => "Create a `final class Period` with promoted `public readonly int \$year` and `public readonly int \$week`, a method `label(): string` returning e.g. `2026-W05` (week padded to 2 digits) and `next(): Period` returning the following week (week 52 → week 1 of the next year). Expected:\n\n```text\n2026-W05\n2026-W06\n2027-W01\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your class\n\n\$p = new Period(2026, 5);\necho \$p->label(), \"\\n\";\necho \$p->next()->label(), \"\\n\";\necho (new Period(2026, 52))->next()->label(), \"\\n\";\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfinal class Period\n{\n    public function __construct(\n        public readonly int \$year,\n        public readonly int \$week,\n    ) {\n    }\n\n    public function label(): string\n    {\n        return sprintf('%d-W%02d', \$this->year, \$this->week);\n    }\n\n    public function next(): Period\n    {\n        return \$this->week >= 52\n            ? new Period(\$this->year + 1, 1)\n            : new Period(\$this->year, \$this->week + 1);\n    }\n}\n\n\$p = new Period(2026, 5);\necho \$p->label(), \"\\n\";\necho \$p->next()->label(), \"\\n\";\necho (new Period(2026, 52))->next()->label(), \"\\n\";\n",
                    'check' => ['value' => "2026-W05\n2026-W06\n2027-W01"],
                    'mustUse' => ['readonly'],
                ],
            ],
            'quiz' => [
                ['q' => 'A `private` property can be read from…', 'options' => ['Anywhere', 'Subclasses', 'Only inside its own class'], 'answer' => 2],
                ['q' => 'When can a `readonly` property be assigned?', 'options' => ['Any time', 'Once, from inside the class (normally the constructor)', 'Never'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'static-constants',
            'title' => 'Static members, class constants and named constructors',
            'minutes' => 10,
            'body' => <<<'__MD'
`static` properties and methods belong to the **class**, not an object. Call them with `ClassName::method()`. Inside the class use `self::` (or `static::` for late static binding).

```php run
<?php
declare(strict_types=1);

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES) . '">';
    }

    public static function isValid(?string $submitted): bool
    {
        if ($submitted === null || empty($_SESSION[self::SESSION_KEY])) {
            return false;
        }
        return hash_equals($_SESSION[self::SESSION_KEY], $submitted);
    }
}

session_start();
echo Csrf::field(), "\n";
var_dump(Csrf::isValid(Csrf::token()));
var_dump(Csrf::isValid('guess'));
```

:::kpi
This is `src/Core/Csrf.php` from KPI360. Static methods suit it because there's exactly one token per session. Constants (`private const SESSION_KEY`) avoid typos of a magic string repeated in four places.
:::

## Named constructors

A `static` method that returns a new instance gives creation a **meaningful name**:

```php run
<?php
declare(strict_types=1);

final class DateRange
{
    private function __construct(          // private: use the named constructors
        public readonly DateTimeImmutable $from,
        public readonly DateTimeImmutable $to,
    ) {}

    public static function week(DateTimeImmutable $day): self
    {
        $monday = $day->modify('monday this week');
        return new self($monday, $monday->modify('+6 days'));
    }

    public static function month(int $year, int $month): self
    {
        $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        return new self($first, $first->modify('last day of this month'));
    }

    public function label(): string
    {
        return $this->from->format('d M') . ' – ' . $this->to->format('d M Y');
    }
}

echo DateRange::week(new DateTimeImmutable('2026-12-06'))->label(), "\n";
echo DateRange::month(2026, 2)->label(), "\n";
```

## self vs static, and class constants with visibility

```php run
<?php
class Model
{
    public const TABLE = 'model';
    public static function create(): static { return new static(); }   // late static binding
    public static function table(): string { return static::TABLE; }
}
class Kpi extends Model { public const TABLE = 'kpi'; }

echo get_class(Kpi::create()), ' ', Kpi::table(), "\n";
echo Kpi::class, "\n";             // ::class gives the full class name as a string
```

:::warn Static state is global state
Static *methods* that compute things are fine. Static *properties* that hold changing data (caches, connections) behave like globals: shared everywhere and hard to reset in tests. Use them sparingly.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Temperature with named constructors',
                    'task' => "Create `Temperature` with a private constructor taking celsius, named constructors `fromCelsius(float)` and `fromFahrenheit(float)`, and `celsius(): float`. `Temperature::fromFahrenheit(212)->celsius()` prints `100`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your class\n\necho Temperature::fromFahrenheit(212)->celsius();\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfinal class Temperature\n{\n    private function __construct(private float \$celsius) {}\n\n    public static function fromCelsius(float \$c): self\n    {\n        return new self(\$c);\n    }\n\n    public static function fromFahrenheit(float \$f): self\n    {\n        return new self((\$f - 32) * 5 / 9);\n    }\n\n    public function celsius(): float\n    {\n        return \$this->celsius;\n    }\n}\n\necho Temperature::fromFahrenheit(212)->celsius();\n",
                    'check' => ['value' => '100'],
                    'mustUse' => ['static function'],
                ],
            ],
        ],
        [
            'id' => 'inheritance',
            'title' => 'Inheritance, abstract classes and final',
            'minutes' => 11,
            'body' => <<<'__MD'
A class can `extend` one parent and inherit its public and protected members. It can **override** methods and call the parent's version with `parent::`.

```php run
<?php
declare(strict_types=1);

abstract class Notification
{
    public function __construct(protected string $recipient) {}

    // every subclass MUST implement this
    abstract protected function deliver(string $message): string;

    // shared behaviour (a "template method")
    public function send(string $message): string
    {
        $message = trim($message);
        if ($message === '') {
            throw new InvalidArgumentException('Empty message');
        }
        return $this->deliver($message);
    }
}

final class EmailNotification extends Notification
{
    protected function deliver(string $message): string
    {
        return "Email to {$this->recipient}: $message";
    }
}

final class TeamsNotification extends Notification
{
    public function __construct(string $recipient, private string $channel)
    {
        parent::__construct($recipient);
    }

    protected function deliver(string $message): string
    {
        return "Teams #{$this->channel} @{$this->recipient}: $message";
    }
}

$all = [new EmailNotification('amaya@mas.lk'), new TeamsNotification('kasun', 'lstw-plant-a')];
foreach ($all as $n) {
    echo $n->send('  3 KPIs deviated this week  '), "\n";
}

try { new Notification('x'); } catch (Error $e) { echo $e->getMessage(), "\n"; }
```

## final

`final class` can't be extended; `final public function` can't be overridden.

:::kpi Favour `final` and composition
Almost every class in KPI360 is `final`: `Router`, `Database`, `Csrf`, `View`, `Score`, `ScoringService`. That's deliberate — inheritance couples classes tightly, and a final class can be changed freely without breaking a subclass somewhere. Code is shared by **composition** (passing objects in) rather than by deep class hierarchies.
:::

## Covariance and overriding rules

An override may return a *more specific* type and accept a *more general* parameter type — never the other way round. PHP 8.3 adds `#[\Override]` so a typo in an overriding method's name becomes an error:

```php run
<?php
class Shape
{
    public function area(): float { return 0; }
}
class Square extends Shape
{
    public function __construct(private float $side) {}

    #[\Override]
    public function area(): float { return $this->side ** 2; }
}
echo (new Square(3))->area(), "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Shapes',
                    'task' => "Create an `abstract class Shape` with `abstract public function area(): float` and a concrete `describe(): string` returning e.g. `Circle area 3.14`. Make `Circle(float \$r)` and `Rectangle(float \$w, float \$h)`. Round area to 2 decimals. Use `static::class` or `(new \\ReflectionClass(\$this))->getShortName()` for the name. Expected:\n\n```text\nCircle area 3.14\nRectangle area 6\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your classes\n\nforeach ([new Circle(1), new Rectangle(2, 3)] as \$s) {\n    echo \$s->describe(), \"\\n\";\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nabstract class Shape\n{\n    abstract public function area(): float;\n\n    public function describe(): string\n    {\n        return static::class . ' area ' . round(\$this->area(), 2);\n    }\n}\n\nfinal class Circle extends Shape\n{\n    public function __construct(private float \$r) {}\n    public function area(): float { return M_PI * \$this->r ** 2; }\n}\n\nfinal class Rectangle extends Shape\n{\n    public function __construct(private float \$w, private float \$h) {}\n    public function area(): float { return \$this->w * \$this->h; }\n}\n\nforeach ([new Circle(1), new Rectangle(2, 3)] as \$s) {\n    echo \$s->describe(), \"\\n\";\n}\n",
                    'check' => ['value' => "Circle area 3.14\nRectangle area 6"],
                    'mustUse' => ['abstract'],
                ],
            ],
            'quiz' => [
                ['q' => 'Can you create an object of an abstract class?', 'options' => ['Yes', 'No'], 'answer' => 1],
                ['q' => 'How many classes can a PHP class extend?', 'options' => ['One', 'Any number'], 'answer' => 0, 'why' => 'Single inheritance. Use interfaces and traits for more.'],
            ],
        ],
        [
            'id' => 'interfaces',
            'title' => 'Interfaces and polymorphism',
            'minutes' => 10,
            'body' => <<<'__MD'
An **interface** is a contract: a list of methods a class promises to have, without any code. A class can implement **many** interfaces. Code that depends on the interface works with **any** implementation — that's polymorphism.

```php run
<?php
declare(strict_types=1);

interface CalendarClient
{
    /** @return string the created event id */
    public function createEvent(string $title, DateTimeImmutable $start, int $minutes): string;
}

final class OutlookCalendarClient implements CalendarClient
{
    public function createEvent(string $title, DateTimeImmutable $start, int $minutes): string
    {
        // real code: HTTP call to Power Automate / Microsoft Graph
        return 'outlook-' . substr(md5($title), 0, 6);
    }
}

final class FakeCalendarClient implements CalendarClient
{
    /** @var list<string> */
    public array $created = [];

    public function createEvent(string $title, DateTimeImmutable $start, int $minutes): string
    {
        $this->created[] = $start->format('D H:i') . " $title ({$minutes}m)";
        return 'fake-' . count($this->created);
    }
}

final class EventCreator
{
    public function __construct(private CalendarClient $calendar) {}   // depends on the interface

    public function planDaily(string $title, DateTimeImmutable $monday): array
    {
        $ids = [];
        for ($d = 0; $d < 5; $d++) {
            $ids[] = $this->calendar->createEvent($title, $monday->modify("+$d days 07:30"), 30);
        }
        return $ids;
    }
}

$fake = new FakeCalendarClient();
$creator = new EventCreator($fake);
print_r($creator->planDaily('LSTW daily huddle', new DateTimeImmutable('2026-12-07')));
print_r($fake->created);

$real = new EventCreator(new OutlookCalendarClient());
print_r($real->planDaily('LSTW daily huddle', new DateTimeImmutable('2026-12-07')));
```

:::kpi
KPI360 has `src/Service/LstwCalendarClient.php`, `LstwCalendarMapper.php` and `LstwEventCreator.php` for sending LSTW meetings to Outlook through Power Automate. Separating the *client* (talks HTTP) from the *creator* (decides what to create) is what lets the e2e tests run without sending real calendar invites.
:::

## Built-in interfaces worth knowing

| Interface | Lets your object… |
|---|---|
| `Countable` | work with `count($obj)` |
| `IteratorAggregate` / `Iterator` | be used in `foreach` |
| `ArrayAccess` | be used like `$obj['key']` |
| `JsonSerializable` | control `json_encode($obj)` |
| `Stringable` | be used as a string (`__toString`) |
| `Throwable` | be thrown (via `Exception` / `Error`) |

```php run
<?php
final class KpiList implements Countable, IteratorAggregate, JsonSerializable
{
    public function __construct(private array $items) {}
    public function count(): int { return count($this->items); }
    public function getIterator(): ArrayIterator { return new ArrayIterator($this->items); }
    public function jsonSerialize(): array { return ['count' => $this->count(), 'items' => $this->items]; }
}

$list = new KpiList(['EFF-01', 'DEF-02']);
echo count($list), "\n";
foreach ($list as $code) echo $code, "\n";
echo json_encode($list), "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Payment methods',
                    'task' => "Define `interface PaymentMethod { public function pay(float \$amount): string; }`, then `Card` and `Cash` classes implementing it. Loop over both and print:\n\n```text\nPaid 50.00 by card\nPaid 50.00 in cash\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// interface + classes\n\nforeach ([new Card(), new Cash()] as \$method) {\n    echo \$method->pay(50), \"\\n\";\n}\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\ninterface PaymentMethod\n{\n    public function pay(float \$amount): string;\n}\n\nfinal class Card implements PaymentMethod\n{\n    public function pay(float \$amount): string\n    {\n        return sprintf('Paid %.2f by card', \$amount);\n    }\n}\n\nfinal class Cash implements PaymentMethod\n{\n    public function pay(float \$amount): string\n    {\n        return sprintf('Paid %.2f in cash', \$amount);\n    }\n}\n\nforeach ([new Card(), new Cash()] as \$method) {\n    echo \$method->pay(50), \"\\n\";\n}\n",
                    'check' => ['value' => "Paid 50.00 by card\nPaid 50.00 in cash"],
                    'mustUse' => ['interface', 'implements'],
                ],
            ],
            'quiz' => [
                ['q' => 'What can an interface contain?', 'options' => ['Method signatures and constants', 'Properties with values', 'Method bodies'], 'answer' => 0],
                ['q' => 'Why type-hint an interface instead of a concrete class?', 'options' => ['It is faster', 'Any implementation (e.g. a fake in tests) can be passed in', 'PHP requires it'], 'answer' => 1],
            ],
        ],
    ],
];
