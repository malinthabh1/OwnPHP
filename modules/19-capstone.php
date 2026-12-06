<?php
return [
    'id' => 'capstone',
    'title' => 'Capstone: Build a Mini KPI Tracker',
    'level' => 'Project',
    'summary' => 'Put everything together: domain enums and value objects, a pure scoring service, a PDO repository, a validated controller, escaped views and a router.',
    'lessons' => [
        [
            'id' => 'plan',
            'title' => 'The plan',
            'minutes' => 5,
            'body' => <<<'__MD'
You'll build a small version of KPI360's core loop: **define a KPI with five target levels → enter an actual value → score it on the server → show a scorecard with deviations highlighted**.

| Step | You build | Skills used |
|---|---|---|
| 1 | `Direction` enum, `TargetSet` and `Score` value objects | enums, readonly, named constructors |
| 2 | `ScoringService::resolveLevel()` | match, loops, float tolerance, pure functions |
| 3 | `EntryRepository` over SQLite | PDO, prepared statements, scoping by plant |
| 4 | `EntryController::store()` | validation, CSRF, PRG, status codes |
| 5 | The scorecard view and the whole app wired together | templates, escaping, routing |

Each step has an auto-checked exercise. Step 5 is a complete, runnable mini application you can keep extending.

## The scoring rules (same as KPI360)

- Each KPI has thresholds for levels **2, 3, 4, 5** (level 1 is the floor).
- `HIGHER_BETTER`: level = the highest L where `actual >= threshold(L)`.
- `LOWER_BETTER`: the highest L where `actual <= threshold(L)`.
- `BAND`: thresholds are *tolerances* around a nominal value; level = the highest L where `|actual - nominal| <= tolerance(L)`.
- An entry is **deviated** when `level <= trigger` (trigger defaults to 2).
- All comparisons use a tolerance of `1e-9` so values exactly on a threshold count.
__MD,
        ],
        [
            'id' => 'step1-domain',
            'title' => 'Step 1 – Domain: enum and value objects',
            'minutes' => 15,
            'body' => <<<'__MD'
Model the vocabulary of the problem first. Here is the `Score` you'll produce later and a `Direction` enum:

```php run
<?php
declare(strict_types=1);

enum Direction: string
{
    case HigherBetter = 'HIGHER_BETTER';
    case LowerBetter = 'LOWER_BETTER';
    case Band = 'BAND';
}

final class Score
{
    public function __construct(
        public readonly ?int $level,
        public readonly bool $isDeviated,
    ) {}

    public static function unscored(): self { return new self(null, false); }

    public function status(): string
    {
        return match (true) {
            $this->level === null => 'DRAFT',
            $this->isDeviated     => 'DEVIATED',
            default               => 'ON_TARGET',
        };
    }
}

echo Score::unscored()->status(), ' ', (new Score(2, true))->status(), ' ', (new Score(5, false))->status(), "\n";
```

Your task: build `TargetSet`, which holds a direction and the four thresholds, and **validates** itself — impossible target sets must be rejected when created, so no other code ever has to worry about them.
__MD,
            'exercises' => [
                [
                    'title' => 'TargetSet',
                    'task' => "Create `final class TargetSet` with readonly `Direction \$direction`, `float \$nominal` (only used by BAND, default 0) and an array of thresholds for levels 2–5. Add a method `at(int \$level): float`.\n\nValidation in the constructor (throw `InvalidArgumentException`):\n- keys must be exactly 2, 3, 4, 5;\n- HIGHER_BETTER thresholds must **increase** from level 2 to 5;\n- LOWER_BETTER and BAND thresholds must **decrease** from level 2 to 5.\n\nThe test prints:\n\n```text\n80\nrejected\nrejected\n0.2\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nenum Direction: string\n{\n    case HigherBetter = 'HIGHER_BETTER';\n    case LowerBetter = 'LOWER_BETTER';\n    case Band = 'BAND';\n}\n\nfinal class TargetSet\n{\n    // constructor(Direction \$direction, array \$thresholds, float \$nominal = 0)\n    // at(int \$level): float\n}\n\n\$oee = new TargetSet(Direction::HigherBetter, [2 => 65, 3 => 70, 4 => 75, 5 => 80]);\necho \$oee->at(5), \"\\n\";\n\nforeach ([\n    fn() => new TargetSet(Direction::HigherBetter, [2 => 80, 3 => 70, 4 => 75, 5 => 90]),\n    fn() => new TargetSet(Direction::LowerBetter, [1 => 5, 2 => 4]),\n] as \$bad) {\n    try { \$bad(); echo \"accepted\\n\"; } catch (InvalidArgumentException) { echo \"rejected\\n\"; }\n}\n\n\$moisture = new TargetSet(Direction::Band, [2 => 0.8, 3 => 0.6, 4 => 0.4, 5 => 0.2], nominal: 4.0);\necho \$moisture->at(5), \"\\n\";\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nenum Direction: string\n{\n    case HigherBetter = 'HIGHER_BETTER';\n    case LowerBetter = 'LOWER_BETTER';\n    case Band = 'BAND';\n}\n\nfinal class TargetSet\n{\n    /** @param array<int,float> \$thresholds */\n    public function __construct(\n        public readonly Direction \$direction,\n        private readonly array \$thresholds,\n        public readonly float \$nominal = 0,\n    ) {\n        if (array_keys(\$thresholds) !== [2, 3, 4, 5]) {\n            throw new InvalidArgumentException('Thresholds for levels 2, 3, 4 and 5 are required.');\n        }\n        for (\$l = 2; \$l < 5; \$l++) {\n            \$ok = \$direction === Direction::HigherBetter\n                ? \$thresholds[\$l] < \$thresholds[\$l + 1]\n                : \$thresholds[\$l] > \$thresholds[\$l + 1];\n            if (!\$ok) {\n                throw new InvalidArgumentException('Thresholds are not in order for ' . \$direction->value);\n            }\n        }\n    }\n\n    public function at(int \$level): float\n    {\n        return (float) \$this->thresholds[\$level];\n    }\n}\n\n\$oee = new TargetSet(Direction::HigherBetter, [2 => 65, 3 => 70, 4 => 75, 5 => 80]);\necho \$oee->at(5), \"\\n\";\n\nforeach ([\n    fn() => new TargetSet(Direction::HigherBetter, [2 => 80, 3 => 70, 4 => 75, 5 => 90]),\n    fn() => new TargetSet(Direction::LowerBetter, [1 => 5, 2 => 4]),\n] as \$bad) {\n    try { \$bad(); echo \"accepted\\n\"; } catch (InvalidArgumentException) { echo \"rejected\\n\"; }\n}\n\n\$moisture = new TargetSet(Direction::Band, [2 => 0.8, 3 => 0.6, 4 => 0.4, 5 => 0.2], nominal: 4.0);\necho \$moisture->at(5), \"\\n\";\n",
                    'hint' => "`array_keys(\$thresholds) !== [2, 3, 4, 5]` checks the keys. Loop `\$l` from 2 to 4 and compare `\$thresholds[\$l]` with `\$thresholds[\$l + 1]`.",
                    'check' => ['value' => "80\nrejected\nrejected\n0.2"],
                    'mustUse' => ['readonly', 'InvalidArgumentException'],
                ],
            ],
        ],
        [
            'id' => 'step2-scoring',
            'title' => 'Step 2 – The scoring service',
            'minutes' => 15,
            'body' => <<<'__MD'
The scoring service is **pure**: data in, `Score` out, no database, no session, no clock. That makes it trivial to test — which is exactly what the exercise does: your implementation must pass 9 checks, including the floating-point trap from the Variables module (`abs(4.2 - 4.0)` is `0.20000000000000018`).

:::kpi
This mirrors `src/Service/ScoringService.php`, whose `levelAscending`, `levelDescending` and `levelBand` walk from level 5 down to 2 and return the first level met, falling back to 1: *"Level 1 is the floor — there is no 'level 0', however bad the number is."*
:::
__MD,
            'exercises' => [
                [
                    'title' => 'resolveLevel() and score()',
                    'task' => "Implement `resolveLevel()` and `score()` so all checks pass and the last line is `9/9 passed`.",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nenum Direction: string { case HigherBetter = 'HIGHER_BETTER'; case LowerBetter = 'LOWER_BETTER'; case Band = 'BAND'; }\n\nfinal class TargetSet\n{\n    public function __construct(public readonly Direction \$direction, private readonly array \$t, public readonly float \$nominal = 0) {}\n    public function at(int \$level): float { return (float) \$this->t[\$level]; }\n}\n\nfinal class Score\n{\n    public function __construct(public readonly ?int \$level, public readonly bool \$isDeviated) {}\n}\n\nfinal class ScoringService\n{\n    private const EPSILON = 1e-9;\n\n    public function resolveLevel(float \$actual, TargetSet \$targets): int\n    {\n        // walk levels 5..2, return the first one met; otherwise 1\n    }\n\n    public function score(?float \$actual, TargetSet \$targets, int \$trigger = 2): Score\n    {\n        // null actual => new Score(null, false)\n    }\n}\n\n// ---- tests (don't change) ----\n\$s = new ScoringService();\n\$oee = new TargetSet(Direction::HigherBetter, [2 => 65, 3 => 70, 4 => 75, 5 => 80]);\n\$ppm = new TargetSet(Direction::LowerBetter, [2 => 4000, 3 => 3000, 4 => 2000, 5 => 1000]);\n\$moi = new TargetSet(Direction::Band, [2 => 0.8, 3 => 0.6, 4 => 0.4, 5 => 0.2], 4.0);\n\$checks = [\n    'on threshold takes the level'   => \$s->resolveLevel(80, \$oee) === 5,\n    'just under level 5'             => \$s->resolveLevel(79.99, \$oee) === 4,\n    'floor is 1'                     => \$s->resolveLevel(-50, \$oee) === 1,\n    'lower better: 1500 is level 4'  => \$s->resolveLevel(1500, \$ppm) === 4,\n    'lower better: 4001 is level 1'  => \$s->resolveLevel(4001, \$ppm) === 1,\n    'band: 4.2 is level 5 (float!)'  => \$s->resolveLevel(4.2, \$moi) === 5,\n    'band: 3.5 is level 3'           => \$s->resolveLevel(3.5, \$moi) === 3,\n    'level 2 is deviated'            => \$s->score(66, \$oee)->isDeviated === true,\n    'null actual is unscored'        => \$s->score(null, \$oee)->level === null,\n];\n\$passed = 0;\nforeach (\$checks as \$name => \$ok) {\n    echo \$ok ? 'ok   ' : 'FAIL ', \$name, \"\\n\";\n    \$passed += (int) \$ok;\n}\necho \"\$passed/\" . count(\$checks) . ' passed';\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nenum Direction: string { case HigherBetter = 'HIGHER_BETTER'; case LowerBetter = 'LOWER_BETTER'; case Band = 'BAND'; }\n\nfinal class TargetSet\n{\n    public function __construct(public readonly Direction \$direction, private readonly array \$t, public readonly float \$nominal = 0) {}\n    public function at(int \$level): float { return (float) \$this->t[\$level]; }\n}\n\nfinal class Score\n{\n    public function __construct(public readonly ?int \$level, public readonly bool \$isDeviated) {}\n}\n\nfinal class ScoringService\n{\n    private const EPSILON = 1e-9;\n\n    public function resolveLevel(float \$actual, TargetSet \$targets): int\n    {\n        for (\$level = 5; \$level >= 2; \$level--) {\n            \$t = \$targets->at(\$level);\n            \$met = match (\$targets->direction) {\n                Direction::HigherBetter => \$actual >= \$t - self::EPSILON,\n                Direction::LowerBetter  => \$actual <= \$t + self::EPSILON,\n                Direction::Band         => abs(\$actual - \$targets->nominal) <= \$t + self::EPSILON,\n            };\n            if (\$met) {\n                return \$level;\n            }\n        }\n        return 1;\n    }\n\n    public function score(?float \$actual, TargetSet \$targets, int \$trigger = 2): Score\n    {\n        if (\$actual === null) {\n            return new Score(null, false);\n        }\n        \$level = \$this->resolveLevel(\$actual, \$targets);\n        return new Score(\$level, \$level <= \$trigger);\n    }\n}\n\n// ---- tests (don't change) ----\n\$s = new ScoringService();\n\$oee = new TargetSet(Direction::HigherBetter, [2 => 65, 3 => 70, 4 => 75, 5 => 80]);\n\$ppm = new TargetSet(Direction::LowerBetter, [2 => 4000, 3 => 3000, 4 => 2000, 5 => 1000]);\n\$moi = new TargetSet(Direction::Band, [2 => 0.8, 3 => 0.6, 4 => 0.4, 5 => 0.2], 4.0);\n\$checks = [\n    'on threshold takes the level'   => \$s->resolveLevel(80, \$oee) === 5,\n    'just under level 5'             => \$s->resolveLevel(79.99, \$oee) === 4,\n    'floor is 1'                     => \$s->resolveLevel(-50, \$oee) === 1,\n    'lower better: 1500 is level 4'  => \$s->resolveLevel(1500, \$ppm) === 4,\n    'lower better: 4001 is level 1'  => \$s->resolveLevel(4001, \$ppm) === 1,\n    'band: 4.2 is level 5 (float!)'  => \$s->resolveLevel(4.2, \$moi) === 5,\n    'band: 3.5 is level 3'           => \$s->resolveLevel(3.5, \$moi) === 3,\n    'level 2 is deviated'            => \$s->score(66, \$oee)->isDeviated === true,\n    'null actual is unscored'        => \$s->score(null, \$oee)->level === null,\n];\n\$passed = 0;\nforeach (\$checks as \$name => \$ok) {\n    echo \$ok ? 'ok   ' : 'FAIL ', \$name, \"\\n\";\n    \$passed += (int) \$ok;\n}\necho \"\$passed/\" . count(\$checks) . ' passed';\n",
                    'hint' => "Inside the loop use `match (\$targets->direction)`: higher → `\$actual >= \$t - EPSILON`; lower → `\$actual <= \$t + EPSILON`; band → `abs(\$actual - \$targets->nominal) <= \$t + EPSILON`.",
                    'check' => ['type' => 'regex', 'value' => '9/9 passed$'],
                ],
            ],
        ],
        [
            'id' => 'step3-repository',
            'title' => 'Step 3 – Repository with PDO',
            'minutes' => 15,
            'body' => <<<'__MD'
Persist entries in SQLite. Two rules from the security module apply: **only `?` parameters**, and **every query is scoped to the user's plant**.

```sql title="Schema used in this step"
CREATE TABLE kpi (
    kpi_id INTEGER PRIMARY KEY, plant_id INT NOT NULL, code TEXT NOT NULL, name TEXT NOT NULL,
    direction TEXT NOT NULL, t2 REAL, t3 REAL, t4 REAL, t5 REAL, nominal REAL DEFAULT 0
);
CREATE TABLE kpi_entry (
    entry_id INTEGER PRIMARY KEY, kpi_id INT NOT NULL REFERENCES kpi(kpi_id), week INT NOT NULL,
    actual REAL, level INT, is_deviated INT NOT NULL DEFAULT 0,
    UNIQUE (kpi_id, week)
);
```
__MD,
            'exercises' => [
                [
                    'title' => 'EntryRepository',
                    'task' => "Implement:\n\n- `findKpi(int \$kpiId, int \$plantId): ?array` — null when the KPI belongs to another plant;\n- `saveEntry(int \$kpiId, int \$week, float \$actual, int \$level, bool \$deviated): void` — insert, or update if that KPI/week already exists (SQLite: `INSERT ... ON CONFLICT(kpi_id, week) DO UPDATE SET ...`);\n- `deviatedForPlant(int \$plantId, int \$week): array` — codes of deviated KPIs for that plant and week, ordered by code.\n\nExpected output:\n\n```text\nEFF-01\nnull\n[\"DEF-02\"]\n1 entry for EFF-01 week 49\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfinal class EntryRepository\n{\n    public function __construct(private PDO \$pdo) {}\n\n    public function findKpi(int \$kpiId, int \$plantId): ?array\n    {\n    }\n\n    public function saveEntry(int \$kpiId, int \$week, float \$actual, int \$level, bool \$deviated): void\n    {\n    }\n\n    /** @return list<string> */\n    public function deviatedForPlant(int \$plantId, int \$week): array\n    {\n    }\n}\n\n// ---- setup & test (don't change) ----\n\$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);\n\$pdo->exec(\"CREATE TABLE kpi (kpi_id INTEGER PRIMARY KEY, plant_id INT NOT NULL, code TEXT NOT NULL, name TEXT NOT NULL, direction TEXT NOT NULL, t2 REAL, t3 REAL, t4 REAL, t5 REAL, nominal REAL DEFAULT 0)\");\n\$pdo->exec(\"CREATE TABLE kpi_entry (entry_id INTEGER PRIMARY KEY, kpi_id INT NOT NULL, week INT NOT NULL, actual REAL, level INT, is_deviated INT NOT NULL DEFAULT 0, UNIQUE (kpi_id, week))\");\n\$pdo->exec(\"INSERT INTO kpi VALUES (1, 1, 'EFF-01', 'Efficiency', 'HIGHER_BETTER', 65, 70, 75, 80, 0), (2, 1, 'DEF-02', 'Defects', 'LOWER_BETTER', 4000, 3000, 2000, 1000, 0), (3, 2, 'OTD-03', 'Delivery', 'HIGHER_BETTER', 80, 85, 90, 95, 0)\");\n\n\$repo = new EntryRepository(\$pdo);\necho \$repo->findKpi(1, 1)['code'] ?? 'null', \"\\n\";\necho \$repo->findKpi(3, 1)['code'] ?? 'null', \"\\n\";\n\$repo->saveEntry(1, 49, 60, 1, true);\n\$repo->saveEntry(1, 49, 82, 5, false);      // correction: same week, updates\n\$repo->saveEntry(2, 49, 4500, 1, true);\n\$repo->saveEntry(3, 49, 50, 1, true);       // other plant\necho json_encode(\$repo->deviatedForPlant(1, 49)), \"\\n\";\necho \$pdo->query('SELECT COUNT(*) FROM kpi_entry WHERE kpi_id = 1 AND week = 49')->fetchColumn(), \" entry for EFF-01 week 49\\n\";\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfinal class EntryRepository\n{\n    public function __construct(private PDO \$pdo) {}\n\n    public function findKpi(int \$kpiId, int \$plantId): ?array\n    {\n        \$st = \$this->pdo->prepare('SELECT * FROM kpi WHERE kpi_id = ? AND plant_id = ?');\n        \$st->execute([\$kpiId, \$plantId]);\n        return \$st->fetch() ?: null;\n    }\n\n    public function saveEntry(int \$kpiId, int \$week, float \$actual, int \$level, bool \$deviated): void\n    {\n        \$this->pdo->prepare(\n            'INSERT INTO kpi_entry (kpi_id, week, actual, level, is_deviated) VALUES (?, ?, ?, ?, ?)\n             ON CONFLICT(kpi_id, week) DO UPDATE SET actual = excluded.actual, level = excluded.level, is_deviated = excluded.is_deviated'\n        )->execute([\$kpiId, \$week, \$actual, \$level, (int) \$deviated]);\n    }\n\n    /** @return list<string> */\n    public function deviatedForPlant(int \$plantId, int \$week): array\n    {\n        \$st = \$this->pdo->prepare(\n            'SELECT k.code FROM kpi_entry e JOIN kpi k ON k.kpi_id = e.kpi_id\n             WHERE k.plant_id = ? AND e.week = ? AND e.is_deviated = 1 ORDER BY k.code'\n        );\n        \$st->execute([\$plantId, \$week]);\n        return \$st->fetchAll(PDO::FETCH_COLUMN);\n    }\n}\n\n// ---- setup & test (don't change) ----\n\$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);\n\$pdo->exec(\"CREATE TABLE kpi (kpi_id INTEGER PRIMARY KEY, plant_id INT NOT NULL, code TEXT NOT NULL, name TEXT NOT NULL, direction TEXT NOT NULL, t2 REAL, t3 REAL, t4 REAL, t5 REAL, nominal REAL DEFAULT 0)\");\n\$pdo->exec(\"CREATE TABLE kpi_entry (entry_id INTEGER PRIMARY KEY, kpi_id INT NOT NULL, week INT NOT NULL, actual REAL, level INT, is_deviated INT NOT NULL DEFAULT 0, UNIQUE (kpi_id, week))\");\n\$pdo->exec(\"INSERT INTO kpi VALUES (1, 1, 'EFF-01', 'Efficiency', 'HIGHER_BETTER', 65, 70, 75, 80, 0), (2, 1, 'DEF-02', 'Defects', 'LOWER_BETTER', 4000, 3000, 2000, 1000, 0), (3, 2, 'OTD-03', 'Delivery', 'HIGHER_BETTER', 80, 85, 90, 95, 0)\");\n\n\$repo = new EntryRepository(\$pdo);\necho \$repo->findKpi(1, 1)['code'] ?? 'null', \"\\n\";\necho \$repo->findKpi(3, 1)['code'] ?? 'null', \"\\n\";\n\$repo->saveEntry(1, 49, 60, 1, true);\n\$repo->saveEntry(1, 49, 82, 5, false);      // correction: same week, updates\n\$repo->saveEntry(2, 49, 4500, 1, true);\n\$repo->saveEntry(3, 49, 50, 1, true);       // other plant\necho json_encode(\$repo->deviatedForPlant(1, 49)), \"\\n\";\necho \$pdo->query('SELECT COUNT(*) FROM kpi_entry WHERE kpi_id = 1 AND week = 49')->fetchColumn(), \" entry for EFF-01 week 49\\n\";\n",
                    'check' => ['value' => "EFF-01\nnull\n[\"DEF-02\"]\n1 entry for EFF-01 week 49"],
                    'mustUse' => ['prepare'],
                ],
            ],
        ],
        [
            'id' => 'step4-controller',
            'title' => 'Step 4 – Controller: validate, authorize, save, redirect',
            'minutes' => 15,
            'body' => <<<'__MD'
The controller is where untrusted input meets your trusted domain. Its job, in order:

1. Check the CSRF token (in a real app the router does this for every POST).
2. Load the KPI **scoped to the user's plant** — 404 if not found.
3. Validate the input — 422 with a message if invalid.
4. Score on the server and save.
5. Redirect (303) to the scorecard, with a flash message.

The controller returns a small `Response` object instead of calling `header()` directly, which makes it testable.
__MD,
            'exercises' => [
                [
                    'title' => 'EntryController::store()',
                    'task' => "Complete `store()` following the five steps. The test sends four requests and must print:\n\n```text\n419 Session expired\n404 KPI not found\n422 Actual must be a plain number\n303 /scorecard?week=49 | Saved EFF-01: level 4\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfinal class Response\n{\n    public function __construct(public readonly int \$status, public readonly string \$body = '', public readonly ?string \$location = null) {}\n    public function __toString(): string { return \$this->status . ' ' . (\$this->location !== null ? \$this->location . ' | ' : '') . \$this->body; }\n}\n\n// Simple stand-ins for the pieces built in earlier steps\nfinal class FakeRepo\n{\n    public array \$saved = [];\n    private array \$kpis = [1 => ['kpi_id' => 1, 'plant_id' => 1, 'code' => 'EFF-01', 'levels' => [2 => 65, 3 => 70, 4 => 75, 5 => 80]]];\n    public function findKpi(int \$id, int \$plantId): ?array { \$k = \$this->kpis[\$id] ?? null; return \$k && \$k['plant_id'] === \$plantId ? \$k : null; }\n    public function saveEntry(int \$kpiId, int \$week, float \$actual, int \$level, bool \$deviated): void { \$this->saved[] = func_get_args(); }\n}\nfunction resolveLevel(float \$actual, array \$levels): int\n{\n    for (\$l = 5; \$l >= 2; \$l--) if (\$actual >= \$levels[\$l] - 1e-9) return \$l;\n    return 1;\n}\n\nfinal class EntryController\n{\n    public function __construct(private FakeRepo \$repo, private string \$sessionToken, private int \$userPlantId) {}\n\n    public function store(int \$kpiId, array \$post): Response\n    {\n        // 1. CSRF: \$post['_csrf'] must be a string equal to \$this->sessionToken (use hash_equals) -> 419 'Session expired'\n        // 2. findKpi scoped to \$this->userPlantId -> 404 'KPI not found'\n        // 3. 'actual' must match /^[+-]?(\\d+(\\.\\d*)?|\\.\\d+)\$/ and 'week' be an int 1-53 -> 422 'Actual must be a plain number'\n        // 4. \$level = resolveLevel(...); save with deviated = \$level <= 2\n        // 5. return new Response(303, \"Saved {code}: level {\$level}\", \"/scorecard?week={\$week}\")\n    }\n}\n\n// ---- test (don't change) ----\n\$c = new EntryController(\$repo = new FakeRepo(), 'tok123', userPlantId: 1);\necho \$c->store(1, ['_csrf' => 'forged', 'actual' => '77', 'week' => '49']), \"\\n\";\necho \$c->store(9, ['_csrf' => 'tok123', 'actual' => '77', 'week' => '49']), \"\\n\";\necho \$c->store(1, ['_csrf' => 'tok123', 'actual' => '1,250', 'week' => '49']), \"\\n\";\necho \$c->store(1, ['_csrf' => 'tok123', 'actual' => '77', 'week' => '49']), \"\\n\";\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfinal class Response\n{\n    public function __construct(public readonly int \$status, public readonly string \$body = '', public readonly ?string \$location = null) {}\n    public function __toString(): string { return \$this->status . ' ' . (\$this->location !== null ? \$this->location . ' | ' : '') . \$this->body; }\n}\n\n// Simple stand-ins for the pieces built in earlier steps\nfinal class FakeRepo\n{\n    public array \$saved = [];\n    private array \$kpis = [1 => ['kpi_id' => 1, 'plant_id' => 1, 'code' => 'EFF-01', 'levels' => [2 => 65, 3 => 70, 4 => 75, 5 => 80]]];\n    public function findKpi(int \$id, int \$plantId): ?array { \$k = \$this->kpis[\$id] ?? null; return \$k && \$k['plant_id'] === \$plantId ? \$k : null; }\n    public function saveEntry(int \$kpiId, int \$week, float \$actual, int \$level, bool \$deviated): void { \$this->saved[] = func_get_args(); }\n}\nfunction resolveLevel(float \$actual, array \$levels): int\n{\n    for (\$l = 5; \$l >= 2; \$l--) if (\$actual >= \$levels[\$l] - 1e-9) return \$l;\n    return 1;\n}\n\nfinal class EntryController\n{\n    public function __construct(private FakeRepo \$repo, private string \$sessionToken, private int \$userPlantId) {}\n\n    public function store(int \$kpiId, array \$post): Response\n    {\n        \$token = \$post['_csrf'] ?? null;\n        if (!is_string(\$token) || !hash_equals(\$this->sessionToken, \$token)) {\n            return new Response(419, 'Session expired');\n        }\n\n        \$kpi = \$this->repo->findKpi(\$kpiId, \$this->userPlantId);\n        if (\$kpi === null) {\n            return new Response(404, 'KPI not found');\n        }\n\n        \$raw = \$post['actual'] ?? null;\n        \$week = filter_var(\$post['week'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 53]]);\n        if (!is_string(\$raw) || !preg_match('/^[+-]?(\\d+(\\.\\d*)?|\\.\\d+)\$/', trim(\$raw)) || \$week === false) {\n            return new Response(422, 'Actual must be a plain number');\n        }\n        \$actual = (float) trim(\$raw);\n\n        \$level = resolveLevel(\$actual, \$kpi['levels']);\n        \$this->repo->saveEntry(\$kpiId, \$week, \$actual, \$level, \$level <= 2);\n\n        return new Response(303, \"Saved {\$kpi['code']}: level {\$level}\", \"/scorecard?week={\$week}\");\n    }\n}\n\n// ---- test (don't change) ----\n\$c = new EntryController(\$repo = new FakeRepo(), 'tok123', userPlantId: 1);\necho \$c->store(1, ['_csrf' => 'forged', 'actual' => '77', 'week' => '49']), \"\\n\";\necho \$c->store(9, ['_csrf' => 'tok123', 'actual' => '77', 'week' => '49']), \"\\n\";\necho \$c->store(1, ['_csrf' => 'tok123', 'actual' => '1,250', 'week' => '49']), \"\\n\";\necho \$c->store(1, ['_csrf' => 'tok123', 'actual' => '77', 'week' => '49']), \"\\n\";\n",
                    'check' => ['value' => "419 Session expired\n404 KPI not found\n422 Actual must be a plain number\n303 /scorecard?week=49 | Saved EFF-01: level 4"],
                    'mustUse' => ['hash_equals'],
                ],
            ],
        ],
        [
            'id' => 'step5-app',
            'title' => 'Step 5 – The complete mini application',
            'minutes' => 20,
            'body' => <<<'__MD'
Here everything is wired together in one file: enum, value objects, pure scoring service, PDO repository, controller, router, layout and escaped views. Use the **Simulated request** bar to drive it like a browser:

| Try | Method | Path | Query / POST |
|---|---|---|---|
| Scorecard | GET | `/scorecard` | `week=49` |
| Enter a value | POST | `/kpi/1/entry` | `week=49&actual=72` |
| A deviated value | POST | `/kpi/2/entry` | `week=49&actual=4600` |
| Bad input | POST | `/kpi/1/entry` | `week=49&actual=abc` |
| Another plant's KPI | POST | `/kpi/4/entry` | `week=49&actual=99` |
| XSS attempt | POST | `/kpi/3/entry` | `week=49&actual=4.1&note=<script>alert(1)</script>` |
| Unknown page | GET | `/nope` | |

(The sandbox starts with an empty database on every run, so the app seeds demo data first and a POST shows its result directly instead of redirecting. Switch the output to **HTML preview**.)

```php run path="/scorecard" get="week=49"
<?php
declare(strict_types=1);

// ============================ Domain ============================
enum Direction: string
{
    case HigherBetter = 'HIGHER_BETTER';
    case LowerBetter = 'LOWER_BETTER';
    case Band = 'BAND';

    public function label(): string
    {
        return match ($this) {
            self::HigherBetter => '▲ higher is better',
            self::LowerBetter => '▼ lower is better',
            self::Band => '◆ closest to target',
        };
    }
}

final class TargetSet
{
    public function __construct(public readonly Direction $direction, private readonly array $t, public readonly float $nominal = 0) {}
    public function at(int $level): float { return (float) $this->t[$level]; }
}

final class Score
{
    public function __construct(public readonly ?int $level, public readonly bool $isDeviated) {}
    public function cssClass(): string
    {
        return match (true) {
            $this->level === null => 'empty',
            $this->level === 1 => 'critical',
            $this->isDeviated => 'deviated',
            $this->level === 3 => 'marginal',
            default => 'ok',
        };
    }
}

final class ScoringService
{
    private const EPSILON = 1e-9;

    public function score(?float $actual, TargetSet $t, int $trigger = 2): Score
    {
        if ($actual === null) return new Score(null, false);
        $level = 1;
        for ($l = 5; $l >= 2; $l--) {
            $met = match ($t->direction) {
                Direction::HigherBetter => $actual >= $t->at($l) - self::EPSILON,
                Direction::LowerBetter => $actual <= $t->at($l) + self::EPSILON,
                Direction::Band => abs($actual - $t->nominal) <= $t->at($l) + self::EPSILON,
            };
            if ($met) { $level = $l; break; }
        }
        return new Score($level, $level <= $trigger);
    }
}

// ============================ Infrastructure ============================
function e(mixed $v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

final class Repository
{
    public function __construct(private PDO $pdo) {}

    public static function demo(): self
    {
        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('CREATE TABLE kpi (kpi_id INTEGER PRIMARY KEY, plant_id INT, code TEXT, name TEXT, direction TEXT, t2 REAL, t3 REAL, t4 REAL, t5 REAL, nominal REAL DEFAULT 0)');
        $pdo->exec('CREATE TABLE entry (kpi_id INT, week INT, actual REAL, level INT, deviated INT, note TEXT, UNIQUE (kpi_id, week))');
        $pdo->exec("INSERT INTO kpi VALUES
            (1, 1, 'EFF-01', 'Line efficiency %', 'HIGHER_BETTER', 65, 70, 75, 80, 0),
            (2, 1, 'DEF-02', 'Defects ppm', 'LOWER_BETTER', 4000, 3000, 2000, 1000, 0),
            (3, 1, 'MOI-04', 'Moisture %', 'BAND', 0.8, 0.6, 0.4, 0.2, 4.0),
            (4, 2, 'OTD-03', 'On-time delivery % (Plant 2)', 'HIGHER_BETTER', 80, 85, 90, 95, 0)");
        $pdo->exec("INSERT INTO entry VALUES (1, 49, 82, 5, 0, 'Good week'), (2, 49, 2500, 3, 0, NULL)");
        return new self($pdo);
    }

    public function kpis(int $plantId): array
    {
        $st = $this->pdo->prepare('SELECT * FROM kpi WHERE plant_id = ? ORDER BY code');
        $st->execute([$plantId]);
        return $st->fetchAll();
    }

    public function kpi(int $id, int $plantId): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM kpi WHERE kpi_id = ? AND plant_id = ?');
        $st->execute([$id, $plantId]);
        return $st->fetch() ?: null;
    }

    public function entries(int $plantId, int $week): array
    {
        $st = $this->pdo->prepare('SELECT e.* FROM entry e JOIN kpi k ON k.kpi_id = e.kpi_id WHERE k.plant_id = ? AND e.week = ?');
        $st->execute([$plantId, $week]);
        return array_column($st->fetchAll(), null, 'kpi_id');
    }

    public function save(int $kpiId, int $week, float $actual, Score $s, string $note): void
    {
        $this->pdo->prepare('INSERT INTO entry VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT(kpi_id, week) DO UPDATE SET actual = excluded.actual, level = excluded.level, deviated = excluded.deviated, note = excluded.note')
            ->execute([$kpiId, $week, $actual, $s->level, (int) $s->isDeviated, $note]);
    }
}

function targets(array $k): TargetSet
{
    return new TargetSet(Direction::from($k['direction']), [2 => $k['t2'], 3 => $k['t3'], 4 => $k['t4'], 5 => $k['t5']], (float) $k['nominal']);
}

function layout(string $title, string $content, ?array $flash = null): string
{
    $flashHtml = $flash ? '<p class="flash ' . e($flash[0]) . '">' . e($flash[1]) . '</p>' : '';
    return <<<HTML
    <!DOCTYPE html><html><head><meta charset="utf-8"><title>{$title}</title>
    <style>
      body{font:14px system-ui,sans-serif;margin:0;color:#1a1d23} header{background:#1b5e20;color:#fff;padding:10px 16px;font-weight:600}
      main{padding:16px} table{border-collapse:collapse;width:100%} th,td{border-bottom:1px solid #e2e5ea;padding:6px 10px;text-align:left}
      .lvl{display:inline-block;min-width:22px;text-align:center;border-radius:4px;color:#fff;font-weight:700}
      .critical .lvl{background:#b4232b}.deviated .lvl{background:#e07a1f}.marginal .lvl{background:#c9a227}.ok .lvl{background:#2c6e49}.empty .lvl{background:#9aa1ac}
      tr.critical,tr.deviated{background:#fdecea} .flash{padding:8px 12px;border-radius:6px}.flash.ok{background:#e8f5e9}.flash.error{background:#fdecea}
    </style></head><body><header>Mini KPI360 · {$title}</header><main>{$flashHtml}{$content}</main></body></html>
    HTML;
}

// ============================ Controllers ============================
final class App
{
    private int $plantId = 1;                       // "signed-in user's" plant

    public function __construct(private Repository $repo, private ScoringService $scoring) {}

    public function scorecard(int $week, ?array $flash = null): string
    {
        $entries = $this->repo->entries($this->plantId, $week);
        $rows = '';
        $deviated = 0;
        foreach ($this->repo->kpis($this->plantId) as $k) {
            $entry = $entries[$k['kpi_id']] ?? null;
            $score = $this->scoring->score($entry === null ? null : (float) $entry['actual'], targets($k));
            $deviated += (int) $score->isDeviated;
            $rows .= sprintf(
                '<tr class="%s"><td><b>%s</b></td><td>%s</td><td>%s</td><td>%s</td><td><span class="lvl">%s</span></td><td>%s</td></tr>',
                e($score->cssClass()), e($k['code']), e($k['name']), e(Direction::from($k['direction'])->label()),
                e($entry['actual'] ?? '—'), e($score->level ?? '–'), e($entry['note'] ?? '')
            );
        }
        $content = '<h2>Week ' . e($week) . '</h2><p>' . e($deviated) . ' deviated KPI(s)</p>'
            . '<table><tr><th>Code</th><th>KPI</th><th>Direction</th><th>Actual</th><th>Level</th><th>Note</th></tr>' . $rows . '</table>';
        return layout('Scorecard', $content, $flash);
    }

    public function storeEntry(int $kpiId, array $post): string
    {
        $kpi = $this->repo->kpi($kpiId, $this->plantId);
        if ($kpi === null) {
            http_response_code(404);
            return layout('Not found', '<p>KPI not found.</p>');
        }
        $week = filter_var($post['week'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 53]]);
        $raw = is_string($post['actual'] ?? null) ? trim($post['actual']) : '';
        $note = is_string($post['note'] ?? null) ? mb_substr(trim($post['note']), 0, 200) : '';
        if ($week === false || !preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/', $raw)) {
            http_response_code(422);
            return $this->scorecard($week ?: 49, ['error', 'Actual must be a plain number and week 1-53.']);
        }
        $score = $this->scoring->score((float) $raw, targets($kpi));
        $this->repo->save($kpiId, $week, (float) $raw, $score, $note);
        // Real app: Flash + header('Location: /scorecard?week=...', true, 303); exit;
        return $this->scorecard($week, ['ok', "Saved {$kpi['code']} = {$raw} → level {$score->level}" . ($score->isDeviated ? ' (DEVIATED: problem solving required)' : '')]);
    }
}

// ============================ Front controller ============================
$app = new App(Repository::demo(), new ScoringService());
$method = $_SERVER['REQUEST_METHOD'];
$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/');

echo match (true) {
    $method === 'GET' && in_array($path, ['', 'scorecard'], true)
        => $app->scorecard((int) ($_GET['week'] ?? 49)),
    $method === 'POST' && (bool) preg_match('#^kpi/(\d+)/entry$#', $path, $m)
        => $app->storeEntry((int) $m[1], $_POST),
    default => (function () { http_response_code(404); return layout('Not found', '<p>Page not found.</p>'); })(),
};
```

## Ideas to extend it

- Add a `GET /kpi/{id}/history` page listing all weeks with a simple bar chart (inline SVG).
- Add the CSRF check from Step 4 to every POST (store the token in `$_SESSION`).
- Replace the "show result" with real Post/Redirect/Get plus a flash message.
- Add a `deviation_pct` like KPI360's `ScoringService::deviationPct()`.
- Split the file into `src/Domain`, `src/Service`, `src/Repository`, `src/Controller`, `views/` with a PSR-4 autoloader — then run it with `php -S localhost:8000 -t public`.
- Write `tests/ScoringServiceTest.php` for every rule in "The plan".

:::kpi Where to go next
Open the real project and read the files in this order: `public/index.php` → `src/Core/Router.php` → `src/Controller/KpiController.php` → `src/Repository/KpiRepository.php` → `src/Service/ScoringService.php` → `src/Domain/` → `views/kpi/`. Then `docs/PROJECT_GUIDE.md` explains every module, table and role. You now know every PHP feature those files use.
:::
__MD,
        ],
    ],
];
