<?php
return [
    'id' => 'security',
    'title' => 'Security in Depth',
    'level' => 'Advanced',
    'summary' => 'Password hashing, authentication done right, CSRF tokens, authorization on every request, secrets, randomness and a full security checklist.',
    'lessons' => [
        [
            'id' => 'passwords',
            'title' => 'Password hashing and secure login',
            'minutes' => 12,
            'body' => <<<'__MD'
Never store passwords — store a **slow, salted hash**. PHP does all of it with two functions.

```php run
<?php
$hash = password_hash('S3cure!pass', PASSWORD_DEFAULT);   // bcrypt today, upgradable later
echo $hash, "\n";                                          // algorithm + cost + salt + hash in one string
echo strlen($hash), " chars (store in a VARCHAR(255))\n";

var_dump(password_verify('S3cure!pass', $hash));
var_dump(password_verify('wrong', $hash));

// same password, different hash every time (random salt)
var_dump(password_hash('x', PASSWORD_DEFAULT) === password_hash('x', PASSWORD_DEFAULT));

// After login: upgrade old hashes transparently
$old = password_hash('S3cure!pass', PASSWORD_BCRYPT, ['cost' => 10]);
var_dump(password_needs_rehash($old, PASSWORD_DEFAULT, ['cost' => 12]));
print_r(password_get_info($hash));
```

:::danger Never use these for passwords
`md5()`, `sha1()`, `hash('sha256', ...)` — they are designed to be **fast**, so attackers can try billions of guesses per second. `password_hash()` is deliberately slow and salted.
:::

## A login that doesn't leak information

```php run
<?php
declare(strict_types=1);

$users = [
    'amaya' => ['id' => 1, 'active' => true,  'locked_until' => null, 'hash' => password_hash('correct horse', PASSWORD_DEFAULT)],
    'kasun' => ['id' => 2, 'active' => false, 'locked_until' => null, 'hash' => password_hash('battery', PASSWORD_DEFAULT)],
];

function attempt(array $users, string $username, string $password): array
{
    $generic = ['ok' => false, 'error' => 'Incorrect username or password, or the account is temporarily locked.'];
    $user = $users[$username] ?? null;

    if ($user === null || !$user['active']) {
        // do the same expensive work so the response time doesn't reveal that the user doesn't exist
        password_verify($password, '$2y$12$usesomesillystringfor.eSalt.padding.to.equal.length.x');
        return $generic;
    }
    if (!password_verify($password, $user['hash'])) {
        // real code: record the failed attempt, lock after N failures
        return $generic;
    }
    // real code: session_regenerate_id(true); rotate the CSRF token; store user id in the session
    return ['ok' => true, 'user_id' => $user['id']];
}

foreach ([['amaya', 'correct horse'], ['amaya', 'nope'], ['ghost', 'x'], ['kasun', 'battery']] as [$u, $p]) {
    $t = hrtime(true);
    $r = attempt($users, $u, $p);
    printf("%-6s %-14s %-55s %4.0f ms\n", $u, $p, $r['ok'] ? 'OK, user ' . $r['user_id'] : $r['error'], (hrtime(true) - $t) / 1e6);
}
```

:::kpi
`Auth::attempt()` in KPI360 is this design: *"One failure message for every case, and the same work done for each: telling 'no such user', 'wrong password' and 'locked' apart tells an attacker which usernames are real."* It calls `spendHashTime()` (a dummy `password_verify`) for missing or locked users, records failed logins to lock the account, and on success calls `session_regenerate_id(true)` and `Csrf::rotate()`. It also re-validates a per-session token against the database on every request, so deactivating a user takes effect immediately.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Register and verify',
                    'task' => "Hash `\$password` with `password_hash()`, then print `match` if `password_verify('Pa55word!', \$hash)` is true and `no match` for `'pa55word!'`. Expected:\n\n```text\nmatch\nno match\n```",
                    'starter' => "<?php\n\$password = 'Pa55word!';\n\n",
                    'solution' => "<?php\n\$password = 'Pa55word!';\n\n\$hash = password_hash(\$password, PASSWORD_DEFAULT);\necho password_verify('Pa55word!', \$hash) ? 'match' : 'no match', \"\\n\";\necho password_verify('pa55word!', \$hash) ? 'match' : 'no match', \"\\n\";\n",
                    'check' => ['value' => "match\nno match"],
                    'mustUse' => ['password_hash', 'password_verify'],
                    'mustNotUse' => ['md5', 'sha1'],
                ],
            ],
            'quiz' => [
                ['q' => 'Why is a login error "Incorrect username or password" better than "No such user"?', 'options' => ['It is shorter', 'It doesn\'t tell attackers which usernames exist', 'Browsers require it'], 'answer' => 1],
                ['q' => 'Which is appropriate for storing passwords?', 'options' => ['`sha256`', '`md5` with a salt', '`password_hash()`'], 'answer' => 2],
            ],
        ],
        [
            'id' => 'csrf',
            'title' => 'CSRF protection',
            'minutes' => 10,
            'body' => <<<'__MD'
**Cross-Site Request Forgery**: while you're signed in to the KPI app, you visit an evil page containing

```html
<form action="https://kpi.example.com/kpi/7/update" method="post">
  <input name="actual" value="100">
</form>
<script>document.forms[0].submit()</script>
```

Your browser sends your session cookie along, so without protection the app thinks *you* submitted it.

**Defence**: every form includes a secret random token stored in the session; every POST must send it back. The evil page can't read the token, so it can't forge the request.

```php run method="POST" post="actual=100&_csrf=forged-by-attacker"
<?php
declare(strict_types=1);
session_start();

final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        return $_SESSION[self::KEY] ??= bin2hex(random_bytes(32));
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES) . '">';
    }

    public static function isValid(mixed $submitted): bool
    {
        return is_string($submitted)
            && !empty($_SESSION[self::KEY])
            && hash_equals($_SESSION[self::KEY], $submitted);   // constant-time comparison
    }

    public static function rotate(): void
    {
        unset($_SESSION[self::KEY]);
    }
}

// What the form page would render:
echo Csrf::field(), "\n";

// What the router does for every POST:
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::isValid($_POST['_csrf'] ?? null)) {
    http_response_code(419);
    exit("419 Session expired - the form was stale or forged.\n");
}
echo "Saved actual = {$_POST['actual']}\n";
```

Replace the `_csrf` value in the POST bar with the token printed above… it still fails, because every run is a new session. In a real app the same session issues and checks it.

:::tip Why `hash_equals()`?
A normal `===` stops at the first different byte, so the time it takes leaks how many leading characters were right. `hash_equals()` always takes the same time.
:::

## Extra layers

- `SameSite=Lax` cookies (the default in modern browsers) already block most cross-site POSTs — keep the token anyway.
- Never change data on **GET** requests (links, images and prefetchers trigger GETs).
- For JSON APIs called by your own JavaScript, send the token in a header (`X-CSRF-Token`).

:::kpi
KPI360 checks the token **in the router**, before any handler runs: *"Every state-changing request needs a valid CSRF token. Checked here rather than in each controller so it cannot be skipped."* Every POST form in `views/` contains `<?= Csrf::field() ?>`.
:::
__MD,
            'quiz' => [
                ['q' => 'Why can\'t the attacker\'s page include the right CSRF token?', 'options' => ['It is encrypted', 'The same-origin policy stops it reading your pages', 'Tokens expire every second'], 'answer' => 1],
                ['q' => 'Which HTTP method must never change data?', 'options' => ['POST', 'GET', 'DELETE'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'authorization',
            'title' => 'Authorization: check on every request',
            'minutes' => 10,
            'body' => <<<'__MD'
**Authentication** = who are you? **Authorization** = are you allowed to do *this*, to *this record*?

The most common real-world hole is **IDOR** (insecure direct object reference): `/kpi/42/edit` checks that you're logged in, but not that KPI 42 belongs to *your* plant. Change the URL to `/kpi/43/edit` and you're editing someone else's data.

```php run path="/kpi/43/edit"
<?php
declare(strict_types=1);

final class Scope
{
    public function __construct(
        public readonly int $userId,
        public readonly int $plantId,
        public readonly ?int $departmentId,
        public readonly bool $canEditPlantKpis,
        public readonly bool $canEditDepartmentKpis,
    ) {}
}

$kpis = [
    42 => ['plant_id' => 1, 'department_id' => 5, 'level' => 'DEPARTMENT', 'owner' => 7],
    43 => ['plant_id' => 2, 'department_id' => 9, 'level' => 'PLANT',      'owner' => 3],
    44 => ['plant_id' => 1, 'department_id' => 6, 'level' => 'DEPARTMENT', 'owner' => 8],
];

function canEdit(Scope $s, array $kpi): bool
{
    if ($kpi['plant_id'] !== $s->plantId) {
        return false;                                   // never across plants
    }
    return match ($kpi['level']) {
        'PLANT'      => $s->canEditPlantKpis,
        'DEPARTMENT' => $s->canEditDepartmentKpis && $kpi['department_id'] === $s->departmentId,
        default      => $kpi['owner'] === $s->userId,
    };
}

$me = new Scope(userId: 7, plantId: 1, departmentId: 5, canEditPlantKpis: false, canEditDepartmentKpis: true);

preg_match('#^/kpi/(\d+)/edit$#', $_SERVER['REQUEST_URI'], $m);
$id = (int) ($m[1] ?? 0);
$kpi = $kpis[$id] ?? null;

if ($kpi === null || !canEdit($me, $kpi)) {
    http_response_code(404);                             // 404, not 403: don't confirm it exists
    exit("KPI not found.\n");
}
echo "Edit form for KPI #$id\n";
```

Try paths `/kpi/42/edit`, `/kpi/43/edit` and `/kpi/44/edit`.

:::kpi "Every request is untrusted"
KPI360's first rule: *"re-check plant, department, owner and role in the controller even when the route guard passed"*. The route guard only says "this user may use the KPI edit screen"; the controller then loads the KPI **filtered by the user's plant** and checks the section-level capability (`addEditPlant`, `addEditDepartment`, `addEditIndividual`) in the `Scope` object. Capabilities are independent flags — one person can be an HOD who also owns individual KPIs.
:::

## Principles

1. **Deny by default** — start from "no" and grant explicitly.
2. **Check on the server, for every request** — hidden buttons are not security.
3. **Scope every query** by tenant/plant/owner.
4. **Least privilege** — DB users only get the rights they need; the web app's DB login shouldn't be able to `DROP TABLE`.
__MD,
            'exercises' => [
                [
                    'title' => 'Own records only',
                    'task' => "Complete `canView(array \$user, array \$doc): bool`: admins can view everything; others only documents of their own plant **and** either their own documents or documents marked `shared`. Expected: `yes no yes no`",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction canView(array \$user, array \$doc): bool\n{\n    // your code\n}\n\n\$u = ['id' => 1, 'plant' => 'A', 'admin' => false];\n\$docs = [\n    ['owner' => 1, 'plant' => 'A', 'shared' => false],\n    ['owner' => 2, 'plant' => 'A', 'shared' => false],\n    ['owner' => 2, 'plant' => 'A', 'shared' => true],\n    ['owner' => 1, 'plant' => 'B', 'shared' => true],\n];\necho implode(' ', array_map(fn(\$d) => canView(\$u, \$d) ? 'yes' : 'no', \$docs));\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction canView(array \$user, array \$doc): bool\n{\n    if (\$user['admin']) {\n        return true;\n    }\n    if (\$doc['plant'] !== \$user['plant']) {\n        return false;\n    }\n    return \$doc['owner'] === \$user['id'] || \$doc['shared'];\n}\n\n\$u = ['id' => 1, 'plant' => 'A', 'admin' => false];\n\$docs = [\n    ['owner' => 1, 'plant' => 'A', 'shared' => false],\n    ['owner' => 2, 'plant' => 'A', 'shared' => false],\n    ['owner' => 2, 'plant' => 'A', 'shared' => true],\n    ['owner' => 1, 'plant' => 'B', 'shared' => true],\n];\necho implode(' ', array_map(fn(\$d) => canView(\$u, \$d) ? 'yes' : 'no', \$docs));\n",
                    'check' => ['value' => 'yes no yes no'],
                ],
            ],
        ],
        [
            'id' => 'checklist',
            'title' => 'Secrets, randomness and the security checklist',
            'minutes' => 10,
            'body' => <<<'__MD'
## Randomness

```php run
<?php
echo bin2hex(random_bytes(16)), "  (tokens, reset links, session-like ids)\n";
echo random_int(100000, 999999), "  (a 6-digit code)\n";
echo base64_encode(random_bytes(9)), "\n";
// mt_rand() and rand() are NOT for security: they are predictable.
```

## Secrets

```php run
<?php
// Read secrets from the environment (set by the server / a .env loader), never from source code
$dsn = getenv('DB_DSN') ?: 'sqlite::memory:';
$key = getenv('FLOW_KEY');
var_dump($key);             // not set here - and that's how you'd notice early
echo $dsn, "\n";
```

- `.env` files are **git-ignored**; commit a `.env.example` with fake values.
- Rotate a secret immediately if it was ever committed — git history keeps it.
- URLs can be secrets too (KPI360's Power Automate URLs contain a `sig=` signature).

## Encrypting data (when you must read it back)

```php run
<?php
$key = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);   // store this securely, outside the database
$nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
$cipher = sodium_crypto_secretbox('NIC 199012345678', $nonce, $key);
$stored = base64_encode($nonce . $cipher);
echo $stored, "\n";

$raw = base64_decode($stored);
$plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
echo $plain, "\n";
```

(If `sodium` isn't enabled in your PHP, enable `extension=sodium` in php.ini. Hash passwords; encrypt only data you need to decrypt.)

## The checklist (OWASP Top 10, PHP edition)

| Risk | Defence in PHP |
|---|---|
| Injection (SQL, command) | Prepared statements; never `exec()`/`shell_exec()` with user input (if unavoidable, `escapeshellarg()`) |
| XSS | `htmlspecialchars()` on every output; CSP header; `JSON_HEX_*` in scripts; check URL schemes |
| Broken access control / IDOR | Authorize every request; scope every query |
| CSRF | Token on every POST; no state changes on GET; SameSite cookies |
| Broken authentication | `password_hash`; rate limits/lockout; `session_regenerate_id`; generic errors |
| Sensitive data exposure | HTTPS + HSTS; `display_errors=Off`; secrets in env; encrypt sensitive fields |
| Security misconfiguration | Web root = `public/` only; security headers; disable directory listing; remove `phpinfo()` |
| Vulnerable components | `composer audit`; keep PHP itself updated (supported versions only) |
| File upload / path traversal | Own file names; store outside web root; `basename()`; MIME check |
| Unsafe deserialization | Never `unserialize()` user input — use JSON |
| Open redirect | Only redirect to relative paths or a whitelist |
| SSRF | Validate/allow-list hosts before fetching user-given URLs |

:::kpi KPI360's own list
The project's `CLAUDE.md` summarises it in one paragraph: *re-check plant, department, owner and role in the controller; SQL only with `?` parameters; output only through `e()` (JSON with `JSON_HEX_*`); POST forms carry `Csrf::field()`; links via `url()`.* Plus: only `public/` is web-reachable, security headers on every response, generic error pages, and secrets never in files. Open items like per-IP sign-in limits and HSTS are tracked for the hosting team — security is never "finished".
:::
__MD,
            'quiz' => [
                ['q' => 'Which function is suitable for a password-reset token?', 'options' => ['`rand()`', '`uniqid()`', '`bin2hex(random_bytes(32))`'], 'answer' => 2],
                ['q' => 'Is it safe to `unserialize()` a cookie value?', 'options' => ['Yes, if base64-encoded', 'No — it can create arbitrary objects; use JSON'], 'answer' => 1],
            ],
        ],
    ],
];
