<?php
return [
    'id' => 'database',
    'title' => 'Databases with PDO',
    'level' => 'Advanced',
    'summary' => 'Connect with PDO, prepared statements vs SQL injection, CRUD, transactions, safe dynamic SQL, the repository pattern and migrations.',
    'lessons' => [
        [
            'id' => 'pdo-basics',
            'title' => 'Connecting and querying with PDO',
            'minutes' => 12,
            'body' => <<<'__MD'
**PDO** (PHP Data Objects) is one API for many databases: MySQL/MariaDB, PostgreSQL, SQLite, SQL Server (`pdo_sqlsrv`), Oracle… The examples use **SQLite in memory**, so each run starts with an empty database.

```php run
<?php
declare(strict_types=1);

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw on SQL errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows as ['col' => value]
    PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
]);

$pdo->exec(<<<'SQL'
    CREATE TABLE kpi (
        kpi_id    INTEGER PRIMARY KEY AUTOINCREMENT,
        code      TEXT NOT NULL UNIQUE,
        name      TEXT NOT NULL,
        direction TEXT NOT NULL CHECK (direction IN ('HIGHER_BETTER','LOWER_BETTER','BAND')),
        target    REAL NOT NULL,
        is_active INTEGER NOT NULL DEFAULT 1
    )
    SQL);

$pdo->exec("INSERT INTO kpi (code, name, direction, target) VALUES
    ('EFF-01', 'Line efficiency %', 'HIGHER_BETTER', 85),
    ('DEF-02', 'Defects ppm', 'LOWER_BETTER', 500),
    ('OTD-03', 'On-time delivery %', 'HIGHER_BETTER', 95)");

foreach ($pdo->query('SELECT code, name, target FROM kpi ORDER BY code') as $row) {
    echo implode(' | ', $row), "\n";
}

echo $pdo->query('SELECT COUNT(*) FROM kpi')->fetchColumn(), " KPIs\n";
```

## Connection strings (DSN) for other databases

```php
new PDO('mysql:host=localhost;dbname=kpi;charset=utf8mb4', $user, $pass, $options);
new PDO('pgsql:host=localhost;dbname=kpi', $user, $pass, $options);
new PDO('sqlsrv:Server=localhost;Database=kpiv2', $user, $pass, $options);
new PDO('sqlite:' . __DIR__ . '/app.db');
```

:::danger Credentials never go in code
Read them from environment variables or a config file **outside** version control: `getenv('DB_PASSWORD')`. KPI360's rule: *"nothing secret in any file"* — dev DB credentials are passed as environment variables for a single command, never written to files.
:::

## Fetching

```php run
<?php
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE u (id INTEGER PRIMARY KEY, name TEXT, plant TEXT)");
$pdo->exec("INSERT INTO u (name, plant) VALUES ('Amaya','A'),('Kasun','B'),('Ravi','A')");

$st = $pdo->query('SELECT id, name, plant FROM u');
print_r($st->fetchAll(PDO::FETCH_ASSOC));

print_r($pdo->query('SELECT id, name FROM u')->fetchAll(PDO::FETCH_KEY_PAIR));    // id => name
print_r($pdo->query('SELECT plant, name FROM u')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN));
print_r($pdo->query('SELECT name FROM u')->fetchAll(PDO::FETCH_COLUMN));

$one = $pdo->query('SELECT * FROM u WHERE id = 2')->fetch(PDO::FETCH_ASSOC);   // one row or false
print_r($one);

final class UserRow { public int $id; public string $name; public string $plant; }
$objs = $pdo->query('SELECT * FROM u')->fetchAll(PDO::FETCH_CLASS, UserRow::class);
echo $objs[0]->name, "\n";
```
__MD,
            'exercises' => [
                [
                    'title' => 'Your first query',
                    'task' => "Create a table `plant(id INTEGER PRIMARY KEY, name TEXT)`, insert `Plant A`, `Plant B`, `Plant C`, then print the names in **reverse** alphabetical order, one per line.",
                    'starter' => "<?php\n\$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);\n\n",
                    'solution' => "<?php\n\$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);\n\n\$pdo->exec('CREATE TABLE plant (id INTEGER PRIMARY KEY, name TEXT)');\n\$pdo->exec(\"INSERT INTO plant (name) VALUES ('Plant A'), ('Plant B'), ('Plant C')\");\nforeach (\$pdo->query('SELECT name FROM plant ORDER BY name DESC') as \$row) {\n    echo \$row['name'], \"\\n\";\n}\n",
                    'check' => ['value' => "Plant C\nPlant B\nPlant A"],
                ],
            ],
        ],
        [
            'id' => 'prepared',
            'title' => 'Prepared statements and SQL injection',
            'minutes' => 12,
            'body' => <<<'__MD'
**SQL injection** happens when user input is pasted into SQL text: the input becomes part of the *command*. It's one of the most damaging web vulnerabilities — attackers read or delete whole databases.

```php run get="code=x' OR '1'='1"
<?php
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE kpi (code TEXT, name TEXT, secret_note TEXT)");
$pdo->exec("INSERT INTO kpi VALUES ('EFF-01','Efficiency','x'), ('SAL-99','Salaries','CONFIDENTIAL')");

$code = $_GET['code'] ?? '';

// ❌ VULNERABLE: the input is part of the SQL text
$sql = "SELECT code, name FROM kpi WHERE code = '$code'";
echo "SQL sent: $sql\n";
print_r($pdo->query($sql)->fetchAll());

// ✅ SAFE: the SQL and the data travel separately
$st = $pdo->prepare('SELECT code, name FROM kpi WHERE code = ?');
$st->execute([$code]);
echo "Prepared result:\n";
print_r($st->fetchAll());
```

The attacker's `' OR '1'='1` turned the WHERE into "always true" and returned every row. With a prepared statement the database receives the query shape first and the value separately — the value can **never** become SQL.

## Placeholders

```php run
<?php
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE entry (kpi_id INT, week INT, actual REAL)");
$ins = $pdo->prepare('INSERT INTO entry (kpi_id, week, actual) VALUES (?, ?, ?)');
foreach ([[1, 48, 82.0], [1, 49, 88.5], [2, 49, 640]] as $row) {
    $ins->execute($row);                    // prepare once, execute many times
}

// named placeholders
$st = $pdo->prepare('SELECT * FROM entry WHERE kpi_id = :kpi AND week >= :from');
$st->execute(['kpi' => 1, 'from' => 49]);
print_r($st->fetchAll());

// explicit types
$st = $pdo->prepare('SELECT * FROM entry LIMIT :lim');
$st->bindValue('lim', 2, PDO::PARAM_INT);
$st->execute();
echo count($st->fetchAll()), " rows\n";

// IN (...) with a variable number of values
$ids = [1, 2];
$marks = implode(',', array_fill(0, count($ids), '?'));
$st = $pdo->prepare("SELECT COUNT(*) FROM entry WHERE kpi_id IN ($marks)");
$st->execute($ids);
echo $st->fetchColumn(), " entries\n";
```

:::kpi "SQL only with `?` parameters"
`Database::query()` in KPI360 is documented: *"There is no variant that accepts raw SQL with interpolated values"*. Every repository method passes values as the `$params` array, e.g. `$db->select('SELECT ... WHERE plant_id = ? AND is_active = 1', [$scope->plantId])`. Placeholders can only stand for **values** — never for table or column names. For those, see the next lesson.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Safe search',
                    'task' => "Use a **prepared statement** to find users whose name contains the search text from `\$_GET['q']` (use `LIKE ?` with `%` added to the value). Print the matching names one per line, ordered by name. SQLite's `LIKE` ignores case, so with `q=ra` the expected output is:

```text
Amaya Perera
Kasun Rathnayake
Ravi Kumar
```",
                    'starter' => "<?php\n\$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);\n\$pdo->exec('CREATE TABLE u (name TEXT)');\n\$pdo->exec(\"INSERT INTO u VALUES ('Amaya Perera'), ('Kasun Rathnayake'), ('Ravi Kumar'), ('Nimali Fernando')\");\n\n\$q = \$_GET['q'] ?? '';\n// your prepared query\n",
                    'solution' => "<?php\n\$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);\n\$pdo->exec('CREATE TABLE u (name TEXT)');\n\$pdo->exec(\"INSERT INTO u VALUES ('Amaya Perera'), ('Kasun Rathnayake'), ('Ravi Kumar'), ('Nimali Fernando')\");\n\n\$q = \$_GET['q'] ?? '';\n\$st = \$pdo->prepare('SELECT name FROM u WHERE name LIKE ? ORDER BY name');\n\$st->execute(['%' . \$q . '%']);\nforeach (\$st->fetchAll(PDO::FETCH_COLUMN) as \$name) {\n    echo \$name, \"\\n\";\n}\n",
                    'check' => ['value' => "Amaya Perera
Kasun Rathnayake
Ravi Kumar"],
                    'mustUse' => ['prepare'],
                    'request' => ['get' => 'q=ra'],
                ],
            ],
            'quiz' => [
                ['q' => 'Can a `?` placeholder be used for a column name?', 'options' => ['Yes', 'No — only for values'], 'answer' => 1],
                ['q' => 'What stops SQL injection?', 'options' => ['`addslashes()`', 'Prepared statements with bound parameters', 'Hiding error messages'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'crud-transactions',
            'title' => 'CRUD and transactions',
            'minutes' => 12,
            'body' => <<<'__MD'
```php run
<?php
declare(strict_types=1);

$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('CREATE TABLE action (id INTEGER PRIMARY KEY, what TEXT NOT NULL, who TEXT, status TEXT DEFAULT \'OPEN\')');

// CREATE
$st = $pdo->prepare('INSERT INTO action (what, who) VALUES (?, ?)');
$st->execute(['Replace worn feed dog', 'Ravi']);
$id = (int) $pdo->lastInsertId();
$st->execute(['Train new operators', 'Nimali']);
echo "Created #$id\n";

// READ
$find = $pdo->prepare('SELECT * FROM action WHERE id = ?');
$find->execute([$id]);
print_r($find->fetch());

// UPDATE - rowCount() tells you if anything matched
$upd = $pdo->prepare('UPDATE action SET status = ? WHERE id = ? AND status = ?');
$upd->execute(['DONE', $id, 'OPEN']);
echo 'Updated rows: ', $upd->rowCount(), "\n";
$upd->execute(['DONE', $id, 'OPEN']);           // already DONE -> 0 rows
echo 'Updated again: ', $upd->rowCount(), "\n";

// DELETE
$pdo->prepare('DELETE FROM action WHERE id = ?')->execute([999]);
print_r($pdo->query('SELECT id, what, status FROM action')->fetchAll());
```

## Transactions: all or nothing

When several writes belong together (create a week plus its 40 tasks; move stock from one place to another), wrap them in a transaction. If anything fails, **roll back** and the database is as if nothing happened.

```php run
<?php
declare(strict_types=1);

$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE stock (item TEXT PRIMARY KEY, qty INT NOT NULL CHECK (qty >= 0))');
$pdo->exec("INSERT INTO stock VALUES ('needles', 10), ('line3', 0)");

function transaction(PDO $pdo, callable $work): mixed
{
    $pdo->beginTransaction();
    try {
        $result = $work($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function move(PDO $pdo, int $qty): void
{
    transaction($pdo, function (PDO $pdo) use ($qty): void {
        $pdo->prepare("UPDATE stock SET qty = qty + ? WHERE item = 'line3'")->execute([$qty]);
        $pdo->prepare("UPDATE stock SET qty = qty - ? WHERE item = 'needles'")->execute([$qty]);  // CHECK fails if < 0
    });
}

move($pdo, 4);
echo json_encode($pdo->query('SELECT * FROM stock')->fetchAll(PDO::FETCH_KEY_PAIR)), "\n";

try {
    move($pdo, 50);          // second UPDATE violates the CHECK
} catch (PDOException $e) {
    echo "Failed, rolled back: ", $e->getMessage(), "\n";
}
echo json_encode($pdo->query('SELECT * FROM stock')->fetchAll(PDO::FETCH_KEY_PAIR)), "\n";
```

Without the transaction, line3 would have received 50 needles that never left stock.

:::kpi
`Database::transaction(callable $work)` in KPI360 is this pattern plus **nesting**: an inner `transaction()` call joins the outer one (tracked with `$transactionDepth`) because sqlsrv has no savepoints — only the outermost call commits or rolls back. The project's testing rule: *"Verify with a transaction that is rolled back, then check for leftover `E2E%` rows."*
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Insert many in one transaction',
                    'task' => "Insert all `\$rows` into `entry(week, actual)` inside one transaction using one prepared statement, then print the row count and the average actual rounded to 1 decimal: `4 rows, avg 85.1`",
                    'starter' => "<?php\n\$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);\n\$pdo->exec('CREATE TABLE entry (week INT, actual REAL)');\n\$rows = [[46, 80.5], [47, 84], [48, 88.2], [49, 87.6]];\n\n",
                    'solution' => "<?php\n\$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);\n\$pdo->exec('CREATE TABLE entry (week INT, actual REAL)');\n\$rows = [[46, 80.5], [47, 84], [48, 88.2], [49, 87.6]];\n\n\$pdo->beginTransaction();\n\$st = \$pdo->prepare('INSERT INTO entry (week, actual) VALUES (?, ?)');\nforeach (\$rows as \$r) {\n    \$st->execute(\$r);\n}\n\$pdo->commit();\n\n[\$n, \$avg] = \$pdo->query('SELECT COUNT(*), AVG(actual) FROM entry')->fetch(PDO::FETCH_NUM);\necho \"\$n rows, avg \" . round((float) \$avg, 1);\n",
                    'check' => ['value' => '4 rows, avg 85.1'],
                    'mustUse' => ['beginTransaction', 'commit'],
                ],
            ],
        ],
        [
            'id' => 'dynamic-sql',
            'title' => 'Dynamic SQL safely: whitelists and query builders',
            'minutes' => 9,
            'body' => <<<'__MD'
Sometimes the *shape* of a query depends on the user: sort by a chosen column, filter only on fields that were filled in, update a single edited cell. Values still go through placeholders; **identifiers come from a whitelist**.

```php run get="sort=name&dir=desc&plant=A&search="
<?php
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE kpi (code TEXT, name TEXT, plant TEXT, target REAL)");
$pdo->exec("INSERT INTO kpi VALUES ('EFF-01','Efficiency','A',85),('DEF-02','Defects','A',500),('OTD-03','Delivery','B',95)");

$sortable = ['code' => 'code', 'name' => 'name', 'target' => 'target'];   // user value => real column
$sort = $sortable[$_GET['sort'] ?? ''] ?? 'code';
$dir = strtolower($_GET['dir'] ?? '') === 'desc' ? 'DESC' : 'ASC';

$where = [];
$params = [];
if (($_GET['plant'] ?? '') !== '') {
    $where[] = 'plant = ?';
    $params[] = $_GET['plant'];
}
if (($_GET['search'] ?? '') !== '') {
    $where[] = '(code LIKE ? OR name LIKE ?)';
    array_push($params, "%{$_GET['search']}%", "%{$_GET['search']}%");
}

$sql = 'SELECT code, name FROM kpi'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " ORDER BY $sort $dir";
echo $sql, "\n", json_encode($params), "\n";

$st = $pdo->prepare($sql);
$st->execute($params);
print_r($st->fetchAll());
```

Try `sort=password; DROP TABLE kpi` in the query bar — the whitelist ignores it.

:::kpi `Database::assertColumn()`
v1 spliced client-supplied field names into `"UPDATE ... SET $field = ?"` in four places. v2 allows a dynamic column only through:

```php
public static function assertColumn(string $column, array $allowed): string
{
    if (!in_array($column, $allowed, true)) {
        throw new RuntimeException(sprintf('Column "%s" is not updatable.', $column));
    }
    // Belt and braces: the whitelist already guarantees safety, but a
    // column name can never legally contain a closing bracket.
    return '[' . str_replace(']', ']]', $column) . ']';
}
```
:::
__MD,
        ],
        [
            'id' => 'repository',
            'title' => 'The repository pattern and migrations',
            'minutes' => 12,
            'body' => <<<'__MD'
Scattering SQL through controllers and templates makes it hard to find, test and secure. A **repository** is a class that owns all queries for one area; the rest of the app calls methods like `findForPlant()`.

```php run
<?php
declare(strict_types=1);

final class Database
{
    public function __construct(private PDO $pdo) {}

    public function select(string $sql, array $params = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function selectOne(string $sql, array $params = []): ?array
    {
        return $this->select($sql, $params)[0] ?? null;
    }

    public function insertReturningId(string $sql, array $params = []): int
    {
        $this->pdo->prepare($sql)->execute($params);
        return (int) $this->pdo->lastInsertId();
    }
}

final class KpiRepository
{
    public function __construct(private Database $db) {}

    /** @return list<array<string,mixed>> */
    public function activeForPlant(int $plantId): array
    {
        return $this->db->select(
            'SELECT kpi_id, code, name, target FROM kpi WHERE plant_id = ? AND is_active = 1 ORDER BY code',
            [$plantId]
        );
    }

    public function find(int $kpiId, int $plantId): ?array
    {
        // plant_id in EVERY query: a user can never load another plant's KPI by guessing an id
        return $this->db->selectOne('SELECT * FROM kpi WHERE kpi_id = ? AND plant_id = ?', [$kpiId, $plantId]);
    }

    public function create(int $plantId, string $code, string $name, float $target): int
    {
        return $this->db->insertReturningId(
            'INSERT INTO kpi (plant_id, code, name, target, is_active) VALUES (?, ?, ?, ?, 1)',
            [$plantId, $code, $name, $target]
        );
    }
}

// --- wiring -----------------------------------------------------------
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE kpi (kpi_id INTEGER PRIMARY KEY, plant_id INT, code TEXT, name TEXT, target REAL, is_active INT)');
$repo = new KpiRepository(new Database($pdo));

$id = $repo->create(1, 'EFF-01', 'Line efficiency', 85);
$repo->create(1, 'DEF-02', 'Defects ppm', 500);
$other = $repo->create(2, 'OTD-03', 'On-time', 95);

print_r(array_column($repo->activeForPlant(1), 'code'));
var_dump($repo->find($other, plantId: 1));        // other plant: null
echo $repo->find($id, 1)['name'], "\n";
```

:::kpi Layers in KPI360
`Controller` (reads the request, checks permissions) → `Repository` (SQL, always filtered by the user's `Scope`) → `Database` (the only class that touches `sqlsrv_*`). The `Scope` class's comment: *"Every repository read takes one of these and appends the plant filter, so no screen can forget it. v1 had no equivalent — any page could query any row."*
:::

## Migrations: versioned schema changes

Database structure changes are code too. Each change is a numbered SQL file, applied once, in order; a table remembers which ran.

```text
migrations/
  000_migration_history.sql
  001_core_org.sql
  002_calendar.sql
  003_kpi.sql
  ...
  047_lstw_active_status.sql
```

```php run
<?php
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$migrations = [
    '001_plant.sql' => 'CREATE TABLE plant (plant_id INTEGER PRIMARY KEY, name TEXT NOT NULL)',
    '002_kpi.sql'   => 'CREATE TABLE kpi (kpi_id INTEGER PRIMARY KEY, plant_id INT REFERENCES plant(plant_id), code TEXT)',
    '003_kpi_active.sql' => 'ALTER TABLE kpi ADD COLUMN is_active INT NOT NULL DEFAULT 1',
];

$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (name TEXT PRIMARY KEY, applied_at TEXT)');

function migrate(PDO $pdo, array $migrations): void
{
    $done = $pdo->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    ksort($migrations);
    foreach ($migrations as $name => $sql) {
        if (in_array($name, $done, true)) {
            continue;
        }
        $pdo->beginTransaction();
        $pdo->exec($sql);
        $pdo->prepare('INSERT INTO schema_migrations VALUES (?, ?)')->execute([$name, date('c')]);
        $pdo->commit();
        echo "applied $name\n";
    }
}

migrate($pdo, $migrations);
migrate($pdo, $migrations);         // second run: nothing to do
echo $pdo->query("SELECT sql FROM sqlite_master WHERE name = 'kpi'")->fetchColumn(), "\n";
```

:::kpi Forward-only
KPI360's rule: *"Migrations are forward-only: add a new number, never edit an applied one."* Editing `012_…sql` after it ran somewhere means that database never gets the change. `scripts/migrate.php` runs them locally; for Azure a generated combined script is used instead.
:::
__MD,
            'quiz' => [
                ['q' => 'Why does every KpiRepository query include `plant_id = ?`?', 'options' => ['Performance', 'So users can\'t read other plants\' data by guessing ids', 'SQLite requires it'], 'answer' => 1, 'why' => 'This defends against IDOR (insecure direct object reference).'],
                ['q' => 'A migration already ran in production and has a mistake. What do you do?', 'options' => ['Edit the file', 'Add a new migration that fixes it'], 'answer' => 1],
            ],
        ],
    ],
];
