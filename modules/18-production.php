<?php
return [
    'id' => 'production',
    'title' => 'Performance, CLI & Deployment',
    'level' => 'Advanced',
    'summary' => 'Measure and speed up PHP, cache wisely, write CLI scripts, configure php.ini per environment, and deploy safely.',
    'lessons' => [
        [
            'id' => 'performance',
            'title' => 'Measuring and improving performance',
            'minutes' => 11,
            'body' => <<<'__MD'
**Measure first.** Most slow PHP pages are slow because of the database (too many or unindexed queries), not PHP itself.

```php run
<?php
function bench(string $label, callable $fn, int $runs = 200_000): void
{
    $t = hrtime(true);
    for ($i = 0; $i < $runs; $i++) $fn($i);
    printf("%-28s %6.1f ms\n", $label, (hrtime(true) - $t) / 1e6);
}

$list = range(1, 1000);
$set = array_flip($list);

bench('in_array (scan 1000)', fn($i) => in_array(999, $list, true), 20_000);
bench('isset on flipped array', fn($i) => isset($set[999]), 20_000);
bench('string concat', fn($i) => 'KPI-' . $i);
bench('sprintf', fn($i) => sprintf('KPI-%d', $i));
printf("peak memory: %.1f MB\n", memory_get_peak_usage() / 1048576);
```

Looking up a key (`isset($set[$x])`) is O(1); scanning (`in_array`) is O(n). That difference matters inside loops.

## The N+1 query problem

```php run
<?php
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE kpi (id INTEGER PRIMARY KEY, code TEXT); CREATE TABLE entry (kpi_id INT, actual REAL)');
for ($i = 1; $i <= 200; $i++) {
    $pdo->exec("INSERT INTO kpi (code) VALUES ('K$i')");
    $pdo->exec("INSERT INTO entry VALUES ($i, " . ($i % 100) . ")");
}

$queries = 0;
$t = hrtime(true);
foreach ($pdo->query('SELECT id FROM kpi')->fetchAll(PDO::FETCH_COLUMN) as $id) {   // 1 query...
    $st = $pdo->prepare('SELECT actual FROM entry WHERE kpi_id = ?');                // ...+ N queries
    $st->execute([$id]);
    $queries++;
}
printf("N+1: %d queries, %.1f ms\n", $queries + 1, (hrtime(true) - $t) / 1e6);

$t = hrtime(true);
$rows = $pdo->query('SELECT k.code, e.actual FROM kpi k LEFT JOIN entry e ON e.kpi_id = k.id')->fetchAll();
printf("JOIN: 1 query,  %.1f ms (%d rows)\n", (hrtime(true) - $t) / 1e6, count($rows));
```

Against a real network database each query costs ~1 ms of round trip, so 200 queries = 200 ms before any work happens.

## The usual wins, in order

1. **OPcache** on in production (`opcache.enable=1`, `opcache.validate_timestamps=0` with a reload on deploy). It caches compiled code — often 2-3× faster.
2. **Fix queries**: indexes on WHERE/JOIN columns, no N+1, fetch only needed columns, paginate.
3. **Cache** expensive results (see below).
4. **Composer**: `composer install --no-dev -o` (optimised class map).
5. **Profile** with Xdebug's profiler, Blackfire or Tideways to find the real hot spots.
6. Only then micro-optimise PHP code.

## Caching

```php run
<?php
function cached(string $key, int $ttl, callable $compute): mixed
{
    $file = 'cache_' . md5($key) . '.json';
    if (is_file($file) && filemtime($file) > time() - $ttl) {
        echo "  (cache hit)\n";
        return json_decode(file_get_contents($file), true);
    }
    echo "  (computing...)\n";
    $value = $compute();
    file_put_contents($file, json_encode($value), LOCK_EX);
    return $value;
}

$slowDashboard = function (): array { usleep(300_000); return ['deviated' => 3, 'on_target' => 41]; };

foreach ([1, 2] as $n) {
    $t = hrtime(true);
    $data = cached('dashboard:plant:1:week:49', 60, $slowDashboard);
    printf("run %d: %s in %.0f ms\n", $n, json_encode($data), (hrtime(true) - $t) / 1e6);
}
```

In production use APCu (in-process), Redis or Memcached. The hard part is **invalidation**: clear or version the key when the underlying data changes.

:::kpi
KPI360's `asset()` helper is a tiny caching trick in reverse: it appends `?v=<file mtime>` to CSS/JS URLs so browsers can cache them forever, yet get the new file the moment it changes — *"with no build step, nothing else would change the URL when the content does"*.
:::
__MD,
            'quiz' => [
                ['q' => 'What is usually the first thing to check on a slow PHP page?', 'options' => ['Use single quotes', 'Database queries', 'Remove comments'], 'answer' => 1],
                ['q' => 'What does OPcache cache?', 'options' => ['Database results', 'Compiled PHP bytecode', 'HTML pages'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'cli',
            'title' => 'Command-line scripts',
            'minutes' => 8,
            'body' => <<<'__MD'
PHP isn't just for web pages: migrations, imports, reminders, reports and test runners are CLI scripts.

```php title="scripts/seed_periods.php"
<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("This is a CLI script.\n");            // never runnable from the web
}

require dirname(__DIR__) . '/src/bootstrap.php';

$opts = getopt('', ['year:', 'dry-run']);       // php seed_periods.php --year=2027 --dry-run
$year = (int) ($opts['year'] ?? date('Y'));
$dryRun = isset($opts['dry-run']);

fwrite(STDOUT, "Seeding periods for $year" . ($dryRun ? ' (dry run)' : '') . "\n");
// ...
exit(0);                                        // 0 = success, anything else = failure
```

```php run error
<?php
// What a CLI script sees (simulated)
echo PHP_SAPI, "\n";
$argv = ['seed_periods.php', '--year=2027', '--dry-run'];
$args = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([\w-]+)(?:=(.*))?$/', $a, $m)) {
        $args[$m[1]] = $m[2] ?? true;
    }
}
print_r($args);

// Coloured output and progress
$total = 5;
for ($i = 1; $i <= $total; $i++) {
    echo "\r[" . str_repeat('#', $i) . str_repeat('.', $total - $i) . "] $i/$total";
}
echo "\n\033[32mok\033[0m done (green in a real terminal)\n";
fwrite(STDERR, "warnings go to STDERR\n");
```

:::kpi
KPI360's `scripts/` folder: `migrate.php`, `seed_admin.php`, `seed_periods.php`, `doctor.php` (checks the setup and *"stops being useful only once every line is a tick"*), and `build_lstw_3w_schema.php`, which **generates** a deployment SQL script from the migrations. `doctor.php` starts with `if (PHP_SAPI !== 'cli') { exit(...); }`.
:::

Scheduling: `cron` on Linux (`0 6 * * 1-5 php /app/scripts/send_reminders.php`) or **Task Scheduler** on Windows.
__MD,
        ],
        [
            'id' => 'deployment',
            'title' => 'Configuration and deployment',
            'minutes' => 11,
            'body' => <<<'__MD'
## php.ini: development vs production

| Setting | Development | Production |
|---|---|---|
| `display_errors` | On | **Off** |
| `error_reporting` | E_ALL | E_ALL |
| `log_errors` / `error_log` | On / a file | On / a file |
| `opcache.enable` | 1 (validate timestamps) | 1, `validate_timestamps=0` |
| `expose_php` | – | **Off** (hide the PHP version header) |
| `session.cookie_secure` | 0 on http://localhost | **1** |
| `session.cookie_httponly` / `samesite` | 1 / Lax | 1 / Lax |
| `upload_max_filesize` / `post_max_size` | as needed | as needed |
| `memory_limit` / `max_execution_time` | generous | sensible |
| `date.timezone` | set it | set it |

PHP ships `php.ini-development` and `php.ini-production` as starting points. `php --ini` shows which file is loaded; `phpinfo()` shows everything (never leave it on a public page).

## Environment-specific config without secrets in git

```php run
<?php
// config/app.php - values come from the environment, with safe defaults
$env = getenv('APP_ENV') ?: 'production';      // default to the SAFE option
$config = [
    'env'   => $env,
    'debug' => $env === 'dev' && getenv('APP_DEBUG') === '1',
    'db'    => [
        'dsn'      => getenv('DB_DSN') ?: 'sqlsrv:Server=localhost;Database=kpiv2',
        'user'     => getenv('DB_USER') ?: '',
        'password' => getenv('DB_PASSWORD') ?: '',
    ],
];
$safe = $config;
$safe['db']['password'] = $safe['db']['password'] === '' ? '(not set)' : '***';
print_r($safe);
```

## Web servers

| Server | How PHP runs |
|---|---|
| Built-in `php -S` | development only, one process |
| Apache | `mod_php` or PHP-FPM via `proxy_fcgi` |
| Nginx | PHP-FPM (FastCGI) |
| IIS (Windows) | FastCGI with `php-cgi.exe`, URL Rewrite module, `web.config` |
| Caddy / FrankenPHP | modern, automatic HTTPS |

Whatever the server: **document root = `public/`**, everything else outside it; HTTPS everywhere (plus HSTS); deny access to dotfiles.

## A deployment checklist

1. Tests and static analysis pass in CI.
2. Deploy only what runs: KPI360's *"Deployment set: `index.php`, `web.config`, `config/`, `public/`, `src/`, `views/` only"* — no tests, scripts, docs, `.git` or `.env` on the server.
3. `composer install --no-dev -o` (if Composer is used).
4. Run database migrations — backed up, ideally rehearsed on a copy first (KPI360 rehearsed its Azure scripts before the real run).
5. Clear/reload OPcache and application caches.
6. Smoke test: sign in, open the main screens, check the error log.
7. Know how to roll back (previous release folder / previous package + a DB restore plan).

:::kpi Real-world deployment notes
KPI360 targets IIS on Windows with SQL Server/Azure SQL. Its `deploy/azure/` folder contains a `DEPLOYMENT_GUIDE.md`, numbered SQL scripts and a hand-over zip that's rebuilt after each migration. The rules *"never run `migrate.php` there"* and *"Ask before using the Windows sysadmin login"* show that deployment is about process and safety as much as code.
:::
__MD,
            'quiz' => [
                ['q' => 'What should `display_errors` be in production?', 'options' => ['On', 'Off'], 'answer' => 1],
                ['q' => 'Which folder should be the web server\'s document root?', 'options' => ['The project root', '`public/`', '`src/`'], 'answer' => 1],
            ],
        ],
    ],
];
