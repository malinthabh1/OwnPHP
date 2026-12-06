<?php
return [
    'id' => 'oop2',
    'title' => 'Object-Oriented PHP: Beyond the Basics',
    'level' => 'Intermediate',
    'summary' => 'Enums, traits, magic methods, cloning, property hooks (8.4), object comparison and value objects.',
    'lessons' => [
        [
            'id' => 'enums',
            'title' => 'Enums',
            'minutes' => 12,
            'since' => '8.1',
            'body' => <<<'__MD'
An **enum** is a type with a fixed set of possible values. Instead of passing the string `'HIGHER_BETTER'` around (and hoping nobody types `'HIGHER-BETTER'`), you pass `Direction::HigherBetter`.

## Pure enums

```php run
<?php
enum Suit
{
    case Hearts;
    case Spades;
}

function color(Suit $s): string
{
    return match ($s) {
        Suit::Hearts => 'Red',
        Suit::Spades => 'Black',
    };
}
echo color(Suit::Hearts), "\n";
var_dump(Suit::Hearts === Suit::Hearts);
echo Suit::Spades->name, "\n";
```

## Backed enums: mapped to a string or int (e.g. a database column)

```php run
<?php
declare(strict_types=1);

enum Direction: string
{
    /** Bigger is better. Efficiency %, OEE, on-time delivery. */
    case HigherBetter = 'HIGHER_BETTER';

    /** Smaller is better. Defect ppm, downtime hours, scrap cost. */
    case LowerBetter = 'LOWER_BETTER';

    /** Closest to nominal is better. Moisture 4.0% +/- 0.3. */
    case Band = 'BAND';

    public function label(): string
    {
        return match ($this) {
            self::HigherBetter => 'Higher is better',
            self::LowerBetter  => 'Lower is better',
            self::Band         => 'Closest to target',
        };
    }

    public function isMet(float $actual, float $target, float $tolerance = 0): bool
    {
        return match ($this) {
            self::HigherBetter => $actual >= $target,
            self::LowerBetter  => $actual <= $target,
            self::Band         => abs($actual - $target) <= $tolerance + 1e-9,
        };
    }
}

$row = ['direction' => 'LOWER_BETTER'];               // from the database
$dir = Direction::from($row['direction']);
echo $dir->name, ' / ', $dir->value, ' / ', $dir->label(), "\n";
var_dump($dir->isMet(450, 500));

var_dump(Direction::tryFrom('SIDEWAYS'));              // null instead of an exception
try {
    Direction::from('SIDEWAYS');
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}

foreach (Direction::cases() as $case) {               // build a <select>
    echo "<option value=\"{$case->value}\">{$case->label()}</option>\n";
}
```

:::kpi
This is (an extended) `src/Domain/Direction.php`. KPI360 has nine enums in `src/Domain/`: `Direction`, `ScopeLevel` (PLANT / DEPARTMENT / INDIVIDUAL), `LstwTaskStatus`, `LstwWeekStatus`, `MeetingActionStatus`, `MeetingConductStatus`, `MeetingFrequency`, `PsMethod`… The comment on `Direction` says it *"Mirrors the CK_kpi_direction check constraint in migration 004"* — the database and PHP enforce the same list.
:::

## Enums can implement interfaces and have constants and static methods

```php run
<?php
interface HasColor { public function color(): string; }

enum Status: string implements HasColor
{
    case Open = 'OPEN';
    case InProgress = 'IN_PROGRESS';
    case Done = 'DONE';

    const DEFAULT = self::Open;

    public function color(): string
    {
        return match ($this) { self::Open => 'grey', self::InProgress => 'amber', self::Done => 'green' };
    }

    /** @return list<self> */
    public static function active(): array
    {
        return array_filter(self::cases(), fn(self $s) => $s !== self::Done);
    }

    public function canMoveTo(self $next): bool
    {
        return match ($this) {
            self::Open       => $next === self::InProgress,
            self::InProgress => $next === self::Done || $next === self::Open,
            self::Done       => false,
        };
    }
}

echo Status::DEFAULT->color(), "\n";
echo implode(', ', array_map(fn($s) => $s->value, Status::active())), "\n";
var_dump(Status::Open->canMoveTo(Status::Done));
var_dump(Status::InProgress->canMoveTo(Status::Done));
```
__MD,
            'exercises' => [
                [
                    'title' => 'A Priority enum',
                    'task' => "Create a backed `enum Priority: int` with `Low = 1`, `Medium = 2`, `High = 3` and a method `label(): string` returning `🟢 Low`, `🟡 Medium`, `🔴 High`. Then sort the given values highest first and print their labels. Expected:\n\n```text\n🔴 High\n🟡 Medium\n🟢 Low\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\n// your enum\n\n\$items = [Priority::from(2), Priority::from(1), Priority::from(3)];\n// sort highest first, print labels\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nenum Priority: int\n{\n    case Low = 1;\n    case Medium = 2;\n    case High = 3;\n\n    public function label(): string\n    {\n        return match (\$this) {\n            self::Low => '🟢 Low',\n            self::Medium => '🟡 Medium',\n            self::High => '🔴 High',\n        };\n    }\n}\n\n\$items = [Priority::from(2), Priority::from(1), Priority::from(3)];\nusort(\$items, fn(Priority \$a, Priority \$b) => \$b->value <=> \$a->value);\nforeach (\$items as \$p) {\n    echo \$p->label(), \"\\n\";\n}\n",
                    'check' => ['value' => "🔴 High\n🟡 Medium\n🟢 Low"],
                    'mustUse' => ['enum'],
                ],
            ],
            'quiz' => [
                ['q' => 'What does `Direction::tryFrom("X")` return for an unknown value?', 'options' => ['An exception', 'null', 'The first case'], 'answer' => 1],
                ['q' => 'Which gives the stored value of a backed enum case?', 'options' => ['`->name`', '`->value`', '`->label`'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'traits',
            'title' => 'Traits',
            'minutes' => 7,
            'body' => <<<'__MD'
A **trait** is a reusable bundle of methods (and properties) copied into classes with `use`. It solves "these unrelated classes need the same helper" without inheritance.

```php run
<?php
declare(strict_types=1);

trait Timestamps
{
    private ?DateTimeImmutable $createdAt = null;
    private ?DateTimeImmutable $updatedAt = null;

    public function touch(): void
    {
        $now = new DateTimeImmutable('2026-12-06 09:00');
        $this->createdAt ??= $now;
        $this->updatedAt = $now;
    }

    public function updatedLabel(): string
    {
        return $this->updatedAt?->format('Y-m-d H:i') ?? 'never';
    }
}

trait SoftDeletes
{
    private bool $deleted = false;
    public function delete(): void { $this->deleted = true; }
    public function isDeleted(): bool { return $this->deleted; }
}

final class MeetingAction
{
    use Timestamps, SoftDeletes;
    public function __construct(public string $what) {}
}

$a = new MeetingAction('Fix needle breakage on line 3');
echo $a->updatedLabel(), "\n";
$a->touch();
$a->delete();
echo $a->updatedLabel(), ' deleted=', var_export($a->isDeleted(), true), "\n";
print_r(class_uses($a));
```

## Conflicts and abstract members

```php run
<?php
trait Hello { public function say(): string { return 'Hello'; } }
trait World { public function say(): string { return 'World'; } }

class Greeter
{
    use Hello, World {
        Hello::say insteadof World;
        World::say as sayWorld;
    }
}
$g = new Greeter();
echo $g->say(), ' ', $g->sayWorld(), "\n";
```

:::tip Use traits sparingly
Traits are handy for small, cross-cutting helpers. If a trait needs lots of state or many abstract methods, a separate class passed in through the constructor (composition) is usually clearer and easier to test.
:::
__MD,
        ],
        [
            'id' => 'magic-methods',
            'title' => 'Magic methods',
            'minutes' => 10,
            'body' => <<<'__MD'
Methods starting with `__` are called by PHP automatically in special situations.

| Method | Called when… |
|---|---|
| `__construct()` | `new` creates the object |
| `__destruct()` | the object is destroyed |
| `__toString()` | the object is used as a string |
| `__get($name)` / `__set($name, $v)` | reading/writing an inaccessible property |
| `__isset()` / `__unset()` | `isset()` / `unset()` on an inaccessible property |
| `__call($name, $args)` | calling an inaccessible method |
| `__callStatic()` | same, statically |
| `__invoke(...)` | the object is called like a function |
| `__clone()` | after `clone` copies the object |
| `__serialize()` / `__unserialize()` | `serialize()` / `unserialize()` |
| `__debugInfo()` | `var_dump()` |

```php run
<?php
declare(strict_types=1);

final class Money implements Stringable
{
    public function __construct(private int $cents, private string $currency = 'LKR') {}

    public function __toString(): string
    {
        return sprintf('%s %s', $this->currency, number_format($this->cents / 100, 2));
    }
}
echo new Money(125050), "\n";
echo 'Total: ' . new Money(99), "\n";

final class Config
{
    public function __construct(private array $values) {}
    public function __get(string $name): mixed
    {
        if (!array_key_exists($name, $this->values)) {
            throw new OutOfRangeException("No config key '$name'");
        }
        return $this->values[$name];
    }
    public function __isset(string $name): bool { return isset($this->values[$name]); }
}
$cfg = new Config(['debug' => true, 'plant' => 'Plant A']);
var_dump($cfg->plant, isset($cfg->debug), isset($cfg->nope));

final class Multiplier
{
    public function __construct(private float $by) {}
    public function __invoke(float $x): float { return $x * $this->by; }
}
print_r(array_map(new Multiplier(1.1), [100, 200]));    // an invokable object is a callable

final class Secret
{
    public function __construct(private string $password) {}
    public function __debugInfo(): array { return ['password' => '***']; }
}
var_dump(new Secret('hunter2'));
```

## Deep copies with `__clone`

```php run
<?php
final class Order
{
    public function __construct(public DateTime $createdAt, public array $lines = []) {}
    public function __clone()
    {
        $this->createdAt = clone $this->createdAt;   // copy the inner object too
    }
}
$a = new Order(new DateTime('2026-01-01'));
$b = clone $a;
$b->createdAt->modify('+1 year');
echo $a->createdAt->format('Y'), ' ', $b->createdAt->format('Y'), "\n";
```

:::warn
`__get`/`__call` "magic" hides what an object can do from your editor and static analysis. Prefer real methods; reach for magic only in small infrastructure classes.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'A printable Kpi',
                    'task' => "Give `KpiValue` a `__toString()` that returns e.g. `EFF-01: 88.5%`. The test prints `Latest: EFF-01: 88.5%`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfinal class KpiValue\n{\n    public function __construct(private string \$code, private float \$value) {}\n    // add __toString\n}\n\necho 'Latest: ' . new KpiValue('EFF-01', 88.5);\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfinal class KpiValue\n{\n    public function __construct(private string \$code, private float \$value) {}\n\n    public function __toString(): string\n    {\n        return \"{\$this->code}: {\$this->value}%\";\n    }\n}\n\necho 'Latest: ' . new KpiValue('EFF-01', 88.5);\n",
                    'check' => ['value' => 'Latest: EFF-01: 88.5%'],
                    'mustUse' => ['__toString'],
                ],
            ],
        ],
        [
            'id' => 'property-hooks',
            'title' => 'Property hooks and lazy objects (PHP 8.4)',
            'minutes' => 8,
            'since' => '8.4',
            'body' => <<<'__MD'
PHP 8.4 lets a property run code when it is read (`get`) or written (`set`) — no more boilerplate getters and setters.

```php run
<?php
declare(strict_types=1);

final class User
{
    public string $email {
        set(string $value) {
            $value = strtolower(trim($value));
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException("Invalid email: $value");
            }
            $this->email = $value;
        }
    }

    // a "virtual" property: computed, no storage
    public string $domain {
        get => substr($this->email, strrpos($this->email, '@') + 1);
    }

    public function __construct(string $email, public string $firstName, public string $lastName)
    {
        $this->email = $email;      // goes through the set hook
    }

    public string $fullName {
        get => "{$this->firstName} {$this->lastName}";
    }
}

$u = new User('  Amaya.Perera@MAS.lk ', 'Amaya', 'Perera');
echo $u->email, "\n", $u->domain, "\n", $u->fullName, "\n";

try {
    $u->email = 'not an email';
} catch (InvalidArgumentException $e) {
    echo $e->getMessage(), "\n";
}
```

## Interfaces can require properties now

```php run
<?php
interface HasLabel
{
    public string $label { get; }
}

final class Plant implements HasLabel
{
    public function __construct(private string $code, private string $name) {}
    public string $label { get => "{$this->code} – {$this->name}"; }
}

echo (new Plant('ASF', 'Al-Safi'))->label, "\n";
```

## Other PHP 8.4 additions in one place

```php run
<?php
// new without extra parentheses
echo new DateTimeImmutable('2026-12-06')->format('l'), "\n";

// array_find / array_any / array_all (see the Arrays module)
var_dump(array_any([1, 2, 3], fn($n) => $n > 2));

// mb_trim, mb_ucfirst
echo mb_ucfirst('élan'), "|", mb_trim("  ශ්‍රී  "), "|\n";

// #[\Deprecated] for your own functions
#[\Deprecated(message: 'use newName()', since: '2.0')]
function oldName(): string { return 'old'; }
echo @oldName(), "\n";
```
__MD,
            'quiz' => [
                ['q' => 'What does a `get =>` hook without a `set` create?', 'options' => ['A read-only virtual (computed) property', 'A static property', 'An error'], 'answer' => 0],
            ],
        ],
        [
            'id' => 'comparing-objects',
            'title' => 'Comparing objects, instanceof and type checks',
            'minutes' => 6,
            'body' => <<<'__MD'
```php run
<?php
class Point { public function __construct(public int $x, public int $y) {} }

$a = new Point(1, 2);
$b = new Point(1, 2);
$c = $a;

var_dump($a == $b);     // true: same class, equal properties
var_dump($a === $b);    // false: different objects
var_dump($a === $c);    // true: the very same object

var_dump($a instanceof Point);
var_dump($a instanceof Stringable);
echo get_class($a), ' ', $a::class, ' ', get_debug_type($a), "\n";
var_dump(spl_object_id($a) === spl_object_id($c));
```

## Value objects define their own equality

```php run
<?php
final class Email
{
    private function __construct(public readonly string $value) {}

    public static function from(string $raw): self
    {
        $v = strtolower(trim($raw));
        if (!filter_var($v, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid email '$raw'");
        }
        return new self($v);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}

var_dump(Email::from('Ann@MAS.lk')->equals(Email::from(' ann@mas.lk')));
```

:::tip Value objects vs entities
A **value object** (Money, Email, Score, DateRange) is defined by its values, is immutable, and two with the same values are equal. An **entity** (User #42, KPI #7) has an identity that persists while its data changes. Modelling small concepts as value objects moves validation to one place and removes whole classes of bugs.
:::
__MD,
        ],
    ],
];
