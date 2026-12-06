<?php
// Quick-reference cards shown on the Cheat sheet page.
return [
    ['title' => 'File start & output', 'code' => <<<'__C'
<?php
declare(strict_types=1);

echo "Text\n", 42, PHP_EOL;
print_r($array);     // readable dump
var_dump($value);    // type + value
?>
<p>Hello <?= e($name) ?></p>
__C],
    ['title' => 'Variables & types', 'code' => <<<'__C'
$i = 42;            // int
$f = 3.14;          // float
$s = "text";        // string
$b = true;          // bool
$n = null;          // null
$a = [1, 2, 3];     // array
gettype($x); get_debug_type($x);
(int) "12"; (float) "1.5"; (string) 5; (bool) 0;
is_int() is_string() is_array() is_numeric() is_null()
const MAX = 10; define('MIN', 1);
__C],
    ['title' => 'Operators', 'code' => <<<'__C'
+ - * / % **          // arithmetic, ** = power
intdiv(7, 2)          // 3
.  .=                 // string concat
== !=  === !==        // loose vs STRICT compare
<=>                   // spaceship: -1, 0, 1
&& || ! and or xor    // logical
$x ?? 'default'       // null coalescing
$x ??= 'default'      // assign if null
$ok ? 'yes' : 'no'    // ternary
$x ?: 'fallback'      // "Elvis" (falsy check)
$user?->address?->city // nullsafe
__C],
    ['title' => 'Control flow', 'code' => <<<'__C'
if ($a > $b) { ... } elseif ($a === $b) { ... } else { ... }

$label = match ($status) {
    'OPEN', 'NEW' => 'Open',
    'DONE'        => 'Closed',
    default       => 'Unknown',
};

for ($i = 0; $i < 10; $i++) { ... }
foreach ($items as $key => $value) { ... }
while ($cond) { ... }   do { ... } while ($cond);
break; continue;
__C],
    ['title' => 'Strings', 'code' => <<<'__C'
"Hi $name, {$user['name']}"   // interpolation
'No $interpolation here'
strlen() mb_strlen()  strtolower() strtoupper() ucfirst()
str_contains($h, $n) str_starts_with() str_ends_with()
substr($s, 0, 5)  strpos($h, $n)  str_replace($a, $b, $s)
trim() ltrim() rtrim()  str_pad($s, 8, '0', STR_PAD_LEFT)
explode(',', $csv)  implode(', ', $arr)
sprintf('%05.2f %s %d', 3.14159, 'x', 7)
number_format(1234.5, 2)  // 1,234.50
preg_match('/^\d+$/', $s, $m)  preg_replace() preg_split()
__C],
    ['title' => 'Arrays', 'code' => <<<'__C'
$list = ['a', 'b'];  $map = ['id' => 1, 'name' => 'Ann'];
count($a) in_array($v, $a, true) array_key_exists($k, $a)
array_keys() array_values() array_merge() array_slice()
array_map(fn($x) => $x * 2, $a)
array_filter($a, fn($x) => $x > 0)
array_reduce($a, fn($c, $x) => $c + $x, 0)
array_column($rows, 'name', 'id')
array_sum() array_unique() array_combine() array_flip()
sort() rsort() asort() ksort() usort($a, fn($x, $y) => $x <=> $y)
[$first, $second] = $list;  ['id' => $id] = $map;
[...$a, ...$b]
__C],
    ['title' => 'Functions', 'code' => <<<'__C'
function total(float ...$nums): float { return array_sum($nums); }
function greet(string $name, ?string $title = null): string { ... }
greet(title: 'Dr', name: 'Lee');        // named arguments
function addOne(array &$list): void { $list[] = 1; }  // by reference
$tax = fn(float $p): float => $p * 1.15;           // arrow fn
$f = function ($x) use ($rate) { return $x * $rate; };
$len = strlen(...);                                // first-class callable
function fail(): never { throw new Exception(); }
__C],
    ['title' => 'Classes', 'code' => <<<'__C'
final class Score
{
    public const MAX = 5;
    public function __construct(
        public readonly int $level,
        private ?string $note = null,
    ) {}
    public static function unscored(): self { return new self(0); }
    public function isGood(): bool { return $this->level >= 4; }
}
interface Repo { public function find(int $id): ?array; }
abstract class Base { abstract protected function run(): void; }
trait Logs { public function log(string $m): void { echo $m; } }
class A extends Base implements Repo { use Logs; ... }
enum Direction: string { case Up = 'UP'; case Down = 'DOWN'; }
Direction::from('UP'); Direction::tryFrom('x'); Direction::cases();
__C],
    ['title' => 'Errors & exceptions', 'code' => <<<'__C'
try {
    riskyThing();
} catch (InvalidArgumentException | TypeError $e) {
    echo $e->getMessage();
} catch (Throwable $e) {
    error_log($e->getMessage());
    throw $e;                    // rethrow
} finally {
    cleanUp();
}
class NotFound extends RuntimeException {}
set_exception_handler(fn(Throwable $e) => ...);
__C],
    ['title' => 'Web basics', 'code' => <<<'__C'
$_GET['q'] ?? ''    $_POST['name']    $_SERVER['REQUEST_METHOD']
$_COOKIE  $_SESSION  $_FILES
session_start(); session_regenerate_id(true);
header('Location: /done', true, 303); exit;
http_response_code(404);
header('Content-Type: application/json');
echo json_encode($data, JSON_THROW_ON_ERROR);
htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
filter_var($email, FILTER_VALIDATE_EMAIL);
password_hash($pw, PASSWORD_DEFAULT); password_verify($pw, $hash);
hash_equals($known, $given); bin2hex(random_bytes(32));
__C],
    ['title' => 'PDO database', 'code' => <<<'__C'
$pdo = new PDO('sqlite:app.db', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$st = $pdo->prepare('SELECT * FROM kpi WHERE plant_id = ? AND active = ?');
$st->execute([$plantId, 1]);
$rows = $st->fetchAll();
$one  = $st->fetch();         $val = $st->fetchColumn();
$pdo->lastInsertId();
$pdo->beginTransaction(); ... $pdo->commit(); / $pdo->rollBack();
__C],
    ['title' => 'Files, JSON & dates', 'code' => <<<'__C'
file_get_contents('a.txt');  file_put_contents('a.txt', $s, FILE_APPEND);
file('a.txt', FILE_IGNORE_NEW_LINES);
$h = fopen('a.csv', 'r'); while (($row = fgetcsv($h)) !== false) {...}
json_encode($v, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
json_decode($json, true, 512, JSON_THROW_ON_ERROR);
$d = new DateTimeImmutable('2026-12-06');
$d->modify('+1 month')->format('Y-m-d');
DateTimeImmutable::createFromFormat('!Y-m-d', $s);
$a->diff($b)->days;
__C],
];
