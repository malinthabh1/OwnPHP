<?php
return [
    'id' => 'web',
    'title' => 'PHP for the Web',
    'level' => 'Intermediate',
    'summary' => 'Requests and superglobals, forms and validation, escaping output, sessions and cookies, redirects, JSON APIs, routing, templates and uploads.',
    'lessons' => [
        [
            'id' => 'request',
            'title' => 'The request: $_GET, $_POST, $_SERVER',
            'minutes' => 10,
            'body' => <<<'__MD'
PHP fills **superglobal** arrays from each HTTP request. They are available everywhere.

| Superglobal | Contains |
|---|---|
| `$_GET` | query string values (`?plant=2&page=3`) |
| `$_POST` | form fields sent with method POST |
| `$_REQUEST` | GET + POST (+ cookies) mixed — avoid |
| `$_COOKIE` | cookies the browser sent |
| `$_SESSION` | your per-user session data (after `session_start()`) |
| `$_FILES` | uploaded files |
| `$_SERVER` | method, URI, headers, client IP, script path… |
| `$_ENV` / `getenv()` | environment variables |

The editors in this module simulate a browser request. Edit the **Simulated request** bar, then run:

```php run get="plant=2&page=3&tags[]=a&tags[]=b" path="/kpi/browse"
<?php
echo $_SERVER['REQUEST_METHOD'], ' ', $_SERVER['REQUEST_URI'], "\n";
print_r($_GET);

$plant = (int) ($_GET['plant'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
echo "Plant $plant, page $page\n";

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
echo "Path only: $path\n";
```

```php run method="POST" post="kpi_id=7&actual=88.5&comment=Line+stopped"
<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Send this form with POST\n");
}
print_r($_POST);
```

:::danger Every value in a request is untrusted
Values can be missing, the wrong type (`?id[]=1` makes `$_GET['id']` an **array**), huge, or crafted by an attacker. Never assume. KPI360's router checks `is_string($token)` before validating the CSRF token because a posted `_csrf[]` array would otherwise crash `hash_equals()`.
:::

```php run get="id[]=1&id[]=2"
<?php
$id = $_GET['id'] ?? null;
var_dump($id);                        // an array - not what you expected!

$safeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
// (filter_input reads the real request, so in this simulated runner we use filter_var)
$safeId = is_string($id) ? filter_var($id, FILTER_VALIDATE_INT) : false;
var_dump($safeId);
```
__MD,
            'exercises' => [
                [
                    'title' => 'Safe pagination',
                    'task' => "Read `page` from `\$_GET`. If it is missing, not a whole number, or less than 1, use 1. Print `Page N`. With the given query string `page=abc` it must print `Page 1`. (Try other values too.)",
                    'starter' => "<?php\n\n",
                    'solution' => "<?php\n\$raw = \$_GET['page'] ?? '1';\n\$page = is_string(\$raw) ? filter_var(\$raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;\necho 'Page ' . (\$page === false ? 1 : \$page);\n",
                    'check' => ['value' => 'Page 1'],
                    'request' => ['get' => 'page=abc'],
                ],
            ],
        ],
        [
            'id' => 'forms',
            'title' => 'Forms and validation',
            'minutes' => 14,
            'body' => <<<'__MD'
A typical form page: show the form on GET, validate on POST, re-show with errors and the user's values, or save and redirect.

```php run method="POST" post="name=Amaya&email=amaya%40mas.lk&target=abc&direction=HIGHER_BETTER"
<?php
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$errors = [];
$old = ['name' => '', 'email' => '', 'target' => '', 'direction' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    }
    if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
        $errors['name'] = 'Name is required (max 100 characters).';
    }
    if (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!is_numeric($old['target'])) {
        $errors['target'] = 'Target must be a number.';
    }
    if (!in_array($old['direction'], ['HIGHER_BETTER', 'LOWER_BETTER', 'BAND'], true)) {
        $errors['direction'] = 'Choose a direction.';
    }
    if ($errors === []) {
        // save ... then redirect (see the next lessons)
        echo '<p style="color:green">Saved!</p>';
    }
}
?>
<form method="post">
  <p><label>Name <input name="name" value="<?= $e($old['name']) ?>"></label>
     <?php if (isset($errors['name'])): ?><br><small style="color:#b4232b"><?= $e($errors['name']) ?></small><?php endif ?></p>
  <p><label>Email <input name="email" value="<?= $e($old['email']) ?>"></label>
     <?php if (isset($errors['email'])): ?><br><small style="color:#b4232b"><?= $e($errors['email']) ?></small><?php endif ?></p>
  <p><label>Target <input name="target" value="<?= $e($old['target']) ?>"></label>
     <?php if (isset($errors['target'])): ?><br><small style="color:#b4232b"><?= $e($errors['target']) ?></small><?php endif ?></p>
  <p><select name="direction">
     <?php foreach (['HIGHER_BETTER' => 'Higher is better', 'LOWER_BETTER' => 'Lower is better', 'BAND' => 'Closest to target'] as $val => $label): ?>
       <option value="<?= $e($val) ?>" <?= $old['direction'] === $val ? 'selected' : '' ?>><?= $e($label) ?></option>
     <?php endforeach ?>
  </select></p>
  <button>Save</button>
</form>
```

Change the POST body in the bar (e.g. `target=85`) and run again.

## filter_var cheat list

```php run
<?php
var_dump(filter_var('42', FILTER_VALIDATE_INT));
var_dump(filter_var('4.2', FILTER_VALIDATE_FLOAT));
var_dump(filter_var('0', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]));
var_dump(filter_var('yes', FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE));
var_dump(filter_var('a@b.lk', FILTER_VALIDATE_EMAIL));
var_dump(filter_var('javascript:alert(1)', FILTER_VALIDATE_URL));   // valid URL syntax!
var_dump(filter_var('10.0.0.1', FILTER_VALIDATE_IP));
```

:::kpi Validate in one place
KPI360 has `src/Core/Input.php` with `text($value, $max)`, `number()`, `date()`, `time()` and `emailInDomains()`. Each returns the clean value or **null**, so a controller reads like:

```php
$name = Input::text($_POST['kpi_name'] ?? null, 200);
if ($name === null || $name === '') {
    Flash::error('KPI name is required (max 200 characters).');
    return $this->redirectBack();
}
```

`emailInDomains()` matches the domain **exactly** — `user@mas.lk.evil.com` and `user@notmas.lk` both fail.
:::

:::warn Client-side validation is a convenience, not security
`required`, `type="number"` and JavaScript checks help users, but anyone can send any request with curl or the browser dev tools. Always validate on the server.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Validate a registration',
                    'task' => "Validate `\$_POST`: `email` must be a valid email and `age` an integer from 18 to 99. Print each error on its own line, or `OK`. With the given request the expected output is:\n\n```text\nInvalid email\nInvalid age\n```",
                    'starter' => "<?php\n\$data = ['email' => \$_POST['email'] ?? '', 'age' => \$_POST['age'] ?? ''];\n\n",
                    'solution' => "<?php\n\$data = ['email' => \$_POST['email'] ?? '', 'age' => \$_POST['age'] ?? ''];\n\n\$errors = [];\nif (filter_var(\$data['email'], FILTER_VALIDATE_EMAIL) === false) {\n    \$errors[] = 'Invalid email';\n}\nif (filter_var(\$data['age'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 18, 'max_range' => 99]]) === false) {\n    \$errors[] = 'Invalid age';\n}\necho \$errors ? implode(\"\\n\", \$errors) : 'OK';\n",
                    'check' => ['value' => "Invalid email\nInvalid age"],
                    'request' => ['method' => 'POST', 'post' => 'email=not-an-email&age=12'],
                ],
            ],
        ],
        [
            'id' => 'escaping',
            'title' => 'Escaping output and XSS',
            'minutes' => 11,
            'body' => <<<'__MD'
**Cross-site scripting (XSS)** happens when user-supplied text is printed into a page as HTML. The attacker's text becomes *code* running in other users' browsers — it can steal sessions or act as them.

```php run get="q=<img src=x onerror=alert('XSS')>"
<?php
$q = $_GET['q'] ?? '';
?>
<p>Unsafe: You searched for <?= $q ?></p>
<p>Safe: You searched for <?= htmlspecialchars($q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
```

Look at the **Text** output: the safe line turned `<` into `&lt;`. (The preview iframe here is sandboxed so scripts cannot run.)

## The `e()` helper

```php run
<?php
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$name = 'O\'Brien <b>"Bob"</b> & co';
echo e($name), "\n";
echo '<input value="' . e($name) . '">', "\n";
```

- `ENT_QUOTES` escapes both `"` and `'` — needed inside attributes.
- `ENT_SUBSTITUTE` replaces invalid UTF-8 instead of returning an empty string.

## Context matters

| Where the value goes | How to escape |
|---|---|
| HTML text and quoted attributes | `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` |
| Inside `<script>` / JS | `json_encode($v, JSON_HEX_TAG \| JSON_HEX_AMP \| JSON_HEX_APOS \| JSON_HEX_QUOT)` |
| URL query parameter | `urlencode()` / `http_build_query()` |
| `href` / `src` from users | check the scheme is http/https first |
| SQL | **prepared statements**, never escaping by hand |

```php run
<?php
function safe_url(?string $url): ?string
{
    if ($url === null || $url === '') {
        return null;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : null;
}

foreach (['https://sharepoint.example.com/a3.pdf', 'javascript:alert(document.cookie)', 'JaVaScRiPt:alert(1)', 'data:text/html,hi'] as $u) {
    echo str_pad($u, 42), ' -> ', var_export(safe_url($u), true), "\n";
}
echo '<a href="?' . http_build_query(['q' => 'a&b=c', 'page' => 2]) . '">next</a>', "\n";
```

:::kpi Escape by default
KPI360's rule: *"output only through `e()`"*. v1 echoed database values raw everywhere, so any stored `<` became markup. The problem-solving URL a user pastes is checked three times: by a database CHECK constraint, by the controller on input, and by `safe_url()` when rendering — so even old rows can't produce a `javascript:` link aimed at reviewers.
:::
__MD,
            'exercises' => [
                [
                    'title' => 'Escape a table',
                    'task' => "Print an HTML list of the comments, escaping each one. Expected **text** output:\n\n```text\n<ul><li>Good &amp; fast</li><li>&lt;script&gt;alert(1)&lt;/script&gt;</li></ul>\n```",
                    'starter' => "<?php\n\$comments = ['Good & fast', '<script>alert(1)</script>'];\n\n",
                    'solution' => "<?php\n\$comments = ['Good & fast', '<script>alert(1)</script>'];\n\necho '<ul>';\nforeach (\$comments as \$c) {\n    echo '<li>' . htmlspecialchars(\$c, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</li>';\n}\necho '</ul>';\n",
                    'check' => ['value' => '<ul><li>Good &amp; fast</li><li>&lt;script&gt;alert(1)&lt;/script&gt;</li></ul>'],
                    'mustUse' => ['htmlspecialchars'],
                ],
            ],
            'quiz' => [
                ['q' => 'When should you escape for HTML?', 'options' => ['When saving to the database', 'When printing into the page', 'Both, to be safe'], 'answer' => 1, 'why' => 'Store the original text; escape at output for the specific context. Escaping on input double-escapes and still misses other contexts.'],
                ['q' => 'Does `FILTER_VALIDATE_URL` block `javascript:` links?', 'options' => ['Yes', 'No — check the scheme yourself'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'sessions-cookies',
            'title' => 'Cookies and sessions',
            'minutes' => 12,
            'body' => <<<'__MD'
HTTP is stateless. To remember a user between requests, the server gives the browser a **cookie**; the browser sends it back on every request.

```php run cookie="theme=dark; lang=si"
<?php
print_r($_COOKIE);

// Setting a cookie (sent as a Set-Cookie header - in a real browser)
setcookie('theme', 'light', [
    'expires'  => time() + 60 * 60 * 24 * 30,
    'path'     => '/',
    'secure'   => true,       // HTTPS only
    'httponly' => true,       // not readable from JavaScript
    'samesite' => 'Lax',      // not sent on most cross-site requests
]);
echo "Cookie queued\n";
```

## Sessions

A **session** keeps data on the server; the browser only holds a random session ID cookie (`PHPSESSID`).

```php run
<?php
session_start();

$_SESSION['user_id'] = 42;
$_SESSION['role'] = 'REVIEWER';
$_SESSION['visits'] = ($_SESSION['visits'] ?? 0) + 1;

echo 'Session id: ', substr(session_id(), 0, 8), "...\n";
print_r($_SESSION);

// Log out
$_SESSION = [];
session_destroy();
echo "Logged out\n";
```

## Secure session settings

```php
ini_set('session.use_strict_mode', '1');      // reject made-up session IDs
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', '1');        // HTTPS
ini_set('session.cookie_samesite', 'Lax');
session_start();

// After a successful login: new ID, so a stolen pre-login ID is useless
session_regenerate_id(true);
```

:::kpi
On sign-in KPI360 calls `session_regenerate_id(true)` (prevents **session fixation**) and `Csrf::rotate()` so a token issued before login can't be replayed. Flash messages ("KPI saved") are stored in `$_SESSION` by `src/Core/Flash.php` and removed after they're shown once.
:::

## Flash messages

```php run
<?php
session_start();

final class Flash
{
    public static function add(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type:string,message:string}> */
    public static function take(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);       // shown once
        return $messages;
    }
}

Flash::add('success', 'KPI saved.');
Flash::add('error', 'Target is required.');
foreach (Flash::take() as $f) {
    echo strtoupper($f['type']), ': ', $f['message'], "\n";
}
var_dump(Flash::take());   // empty now
```
__MD,
            'quiz' => [
                ['q' => 'Where is session data stored?', 'options' => ['In the cookie', 'On the server; the cookie only holds the ID', 'In localStorage'], 'answer' => 1],
                ['q' => 'Why call `session_regenerate_id(true)` after login?', 'options' => ['To log the user out', 'To prevent session fixation', 'To speed up sessions'], 'answer' => 1],
                ['q' => 'What does the `HttpOnly` cookie flag do?', 'options' => ['Sends it only over HTTP', 'Hides it from JavaScript', 'Makes it expire'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'responses',
            'title' => 'Headers, redirects, status codes and JSON APIs',
            'minutes' => 11,
            'body' => <<<'__MD'
## Headers must come before output

`header()` adds an HTTP header. Headers are sent the moment the first byte of output goes out, so call `header()`, `setcookie()` and `session_start()` **before** any `echo` (or stray whitespace before `<?php`).

```php
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
http_response_code(404);
```

## Post/Redirect/Get (PRG)

After a successful POST, **redirect** instead of rendering. Otherwise refreshing the page re-submits the form.

```php
if ($saved) {
    $_SESSION['_flash'][] = ['success', 'KPI saved'];
    header('Location: /kpi/browse', true, 303);   // 303 See Other => browser does a GET
    exit;                                          // ALWAYS exit after a redirect header
}
```

## Status codes you will use

| Code | Meaning | Example |
|---|---|---|
| 200 | OK | normal page |
| 201 | Created | API created a record |
| 204 | No Content | API delete |
| 301 / 302 / 303 | Redirects | after login, PRG |
| 400 | Bad Request | malformed input |
| 401 / 403 | Not signed in / not allowed | |
| 404 | Not Found | |
| 405 | Method Not Allowed | GET on a POST-only URL |
| 419 | (Laravel/KPI360 convention) Page expired | CSRF token invalid |
| 422 | Unprocessable | validation failed (APIs) |
| 500 | Server Error | uncaught exception |

## A small JSON API endpoint

```php run method="POST" post="kpi_id=7&actual=91"
<?php
function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'Use POST'], 405);
}

$id = filter_var($_POST['kpi_id'] ?? '', FILTER_VALIDATE_INT);
$actual = filter_var($_POST['actual'] ?? '', FILTER_VALIDATE_FLOAT);
if ($id === false || $actual === false) {
    respond(['error' => 'kpi_id and actual are required numbers'], 422);
}

respond(['ok' => true, 'kpi_id' => $id, 'actual' => $actual, 'status' => $actual >= 95 ? 'ON_TARGET' : 'DEVIATED']);
```

Reading a JSON request body (what `fetch()` sends):

```php
$data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
```

:::kpi Security headers
`public/index.php` in KPI360 sends these on every response:

```php
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; "
    . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
```

The router returns **405** when the path exists but not for that method, and **419** for an expired CSRF token — real status codes, not just error text.
:::
__MD,
            'quiz' => [
                ['q' => 'Why must `exit` follow `header("Location: ...")`?', 'options' => ['It sends the header', 'Otherwise the script keeps running and may do or show things it shouldn\'t', 'It is required syntax'], 'answer' => 1],
                ['q' => 'What does Post/Redirect/Get prevent?', 'options' => ['XSS', 'Double submission on refresh', 'SQL injection'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'routing',
            'title' => 'Front controller and routing',
            'minutes' => 14,
            'body' => <<<'__MD'
Old-style PHP sites have one file per page (`update.php`, `delete.php`…). Each file must remember to check login, permissions and CSRF — and one forgotten check is a hole.

A **front controller** sends *every* request through one file (`public/index.php`). It runs the shared checks once, then a **router** picks the handler for the URL.

```php run method="GET" path="/kpi/42/edit"
<?php
declare(strict_types=1);

final class Router
{
    /** @var list<array{method:string, segments:list<string>, handler:callable}> */
    private array $routes = [];

    public function get(string $path, callable $handler): void  { $this->add('GET', $path, $handler); }
    public function post(string $path, callable $handler): void { $this->add('POST', $path, $handler); }

    private function add(string $method, string $path, callable $handler): void
    {
        $this->routes[] = ['method' => $method, 'segments' => $this->split($path), 'handler' => $handler];
    }

    public function dispatch(string $method, string $uri): string
    {
        $requested = $this->split($uri);
        $pathMatched = false;

        foreach ($this->routes as $route) {
            $params = $this->match($route['segments'], $requested);
            if ($params === null) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }
            return (string) ($route['handler'])($params);
        }

        http_response_code($pathMatched ? 405 : 404);
        return $pathMatched ? '405 Method not allowed' : '404 Page not found';
    }

    /** @return list<string> */
    private function split(string $path): array
    {
        $trimmed = trim(parse_url($path, PHP_URL_PATH) ?: '', '/');
        return $trimmed === '' ? [] : explode('/', $trimmed);
    }

    /** @return array<string,string>|null */
    private function match(array $pattern, array $actual): ?array
    {
        if (count($pattern) !== count($actual)) {
            return null;
        }
        $params = [];
        foreach ($pattern as $i => $segment) {
            if (str_starts_with($segment, '{') && str_ends_with($segment, '}')) {
                $params[trim($segment, '{}')] = $actual[$i];
                continue;
            }
            if (strcasecmp($segment, $actual[$i]) !== 0) {
                return null;
            }
        }
        return $params;
    }
}

$router = new Router();
$router->get('/', fn() => 'Home page');
$router->get('/kpi/browse', fn() => 'List of KPIs');
$router->get('/kpi/{id}/edit', fn(array $p) => "Edit form for KPI #{$p['id']}");
$router->post('/kpi/{id}/edit', fn(array $p) => "Saving KPI #{$p['id']}");

echo $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']), "\n";
```

Change the path to `/kpi/browse`, `/nope`, or switch the method to POST and run again. Try `/kpi/42/delete`.

:::kpi This is KPI360's router
The class above is a trimmed copy of `src/Core/Router.php`. The real one also takes a **guard** name per route (e.g. `'kpi.manage'`) and, before calling any handler:

1. rejects any POST without a valid CSRF token (status 419) — *"checked here rather than in each controller so it cannot be skipped"*;
2. calls `$authorise($route['guard'])` and returns 403 if it fails.

The file's comment explains the history: v1 exposed ~40 PHP files as URLs and `update.php` checked neither session nor token.
:::

## Pretty URLs need a rewrite rule

The web server must send unknown paths to `index.php`:

```text title="Apache .htaccess"
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [QSA,L]
```

```text title="Nginx"
location / { try_files $uri /index.php?$query_string; }
```

IIS uses a `web.config` rewrite rule (KPI360 ships one), and `php -S localhost:8000 -t public` does this automatically for paths that aren't files.
__MD,
            'exercises' => [
                [
                    'title' => 'Match a route',
                    'task' => "Write `matchRoute(string \$pattern, string \$path): ?array` that returns placeholder values or null. Expected:\n\n```text\n{\"id\":\"42\"}\nnull\n{\"plant\":\"3\",\"week\":\"49\"}\n```",
                    'starter' => "<?php\ndeclare(strict_types=1);\n\nfunction matchRoute(string \$pattern, string \$path): ?array\n{\n    // split both on '/', compare segment by segment\n}\n\necho json_encode(matchRoute('/kpi/{id}', '/kpi/42')), \"\\n\";\necho json_encode(matchRoute('/kpi/{id}', '/kpi/42/edit')), \"\\n\";\necho json_encode(matchRoute('/lstw/{plant}/week/{week}', '/lstw/3/week/49')), \"\\n\";\n",
                    'solution' => "<?php\ndeclare(strict_types=1);\n\nfunction matchRoute(string \$pattern, string \$path): ?array\n{\n    \$p = explode('/', trim(\$pattern, '/'));\n    \$a = explode('/', trim(\$path, '/'));\n    if (count(\$p) !== count(\$a)) {\n        return null;\n    }\n    \$params = [];\n    foreach (\$p as \$i => \$seg) {\n        if (str_starts_with(\$seg, '{') && str_ends_with(\$seg, '}')) {\n            \$params[trim(\$seg, '{}')] = \$a[\$i];\n        } elseif (\$seg !== \$a[\$i]) {\n            return null;\n        }\n    }\n    return \$params;\n}\n\necho json_encode(matchRoute('/kpi/{id}', '/kpi/42')), \"\\n\";\necho json_encode(matchRoute('/kpi/{id}', '/kpi/42/edit')), \"\\n\";\necho json_encode(matchRoute('/lstw/{plant}/week/{week}', '/lstw/3/week/49')), \"\\n\";\n",
                    'check' => ['value' => "{\"id\":\"42\"}\nnull\n{\"plant\":\"3\",\"week\":\"49\"}"],
                ],
            ],
        ],
        [
            'id' => 'templates',
            'title' => 'Templates, layouts and output buffering',
            'minutes' => 10,
            'body' => <<<'__MD'
**Output buffering** captures everything a script echoes into a string instead of sending it. That's how a template can be rendered first and then placed inside a layout.

```php run
<?php
ob_start();
echo "Hello ";
echo "from a buffer";
$captured = ob_get_clean();      // stop buffering, return the text

echo strtoupper($captured), "\n";
```

## A tiny View class (based on KPI360's)

```php run
<?php
declare(strict_types=1);

function e(mixed $v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

final class View
{
    /** @var array<string,string> template name => source (files in real life) */
    public static array $templates = [];

    public static function render(string $template, array $data = [], string $layout = 'layout'): string
    {
        $content = self::capture($template, $data);
        return self::capture($layout, array_merge($data, ['content' => $content]));
    }

    private static function capture(string $template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            eval('?>' . self::$templates[$template]);   // real code: require $file;
        } catch (Throwable $e) {
            ob_end_clean();                              // don't leak half a page
            throw $e;
        }
        return (string) ob_get_clean();
    }
}

View::$templates['layout'] = <<<'HTML'
<!DOCTYPE html>
<html><head><title><?= e($title) ?></title></head>
<body style="font-family:sans-serif">
  <header style="background:#1b5e20;color:#fff;padding:8px">KPI360 · <?= e($title) ?></header>
  <main><?= $content /* already escaped by the inner template */ ?></main>
</body></html>
HTML;

View::$templates['kpi.browse'] = <<<'HTML'
<h1><?= e($title) ?></h1>
<ul>
<?php foreach ($kpis as $k): ?>
  <li><strong><?= e($k['code']) ?></strong> <?= e($k['name']) ?></li>
<?php endforeach; ?>
</ul>
HTML;

echo View::render('kpi.browse', [
    'title' => 'Browse KPIs',
    'kpis' => [['code' => 'EFF-01', 'name' => 'Line efficiency'], ['code' => 'DEF-02', 'name' => 'Defects <ppm>']],
]);
```

:::warn
`eval()` is used here only because the sandbox runs a single file. In real code templates are files loaded with `require` — never `eval()` anything built from user input.
:::

:::kpi
`View::render()` / `View::capture()` in `src/Core/View.php` work exactly like this with `require $file;`. The `try/catch` with `ob_end_clean()` matters: without it, an exception in a template would leave an open buffer and dump half a page into the error response. `View::share('scope', ...)` adds data every template can see, and `View::partial()` renders without the layout (for AJAX fragments).
:::
__MD,
        ],
        [
            'id' => 'uploads',
            'title' => 'File uploads',
            'minutes' => 9,
            'body' => <<<'__MD'
A form needs `method="post"` **and** `enctype="multipart/form-data"`:

```html
<form method="post" action="/kpi/upload" enctype="multipart/form-data">
  <input type="file" name="sheet" accept=".csv,.xlsx">
  <button>Upload</button>
</form>
```

PHP puts each file in `$_FILES`:

```php
$_FILES['sheet'] = [
    'name'     => 'targets.csv',          // from the browser - untrusted!
    'type'     => 'text/csv',             // from the browser - untrusted!
    'tmp_name' => '/tmp/php7Fa9',         // where PHP stored it
    'error'    => UPLOAD_ERR_OK,          // 0 = success
    'size'     => 1834,
];
```

## Handling an upload safely

```php run
<?php
// Simulate what PHP gives you (the sandbox can't receive real uploads)
file_put_contents('upload.tmp', "code,target\nEFF-01,85\n");
$file = ['name' => '../../evil.php.csv', 'tmp_name' => 'upload.tmp', 'error' => UPLOAD_ERR_OK, 'size' => filesize('upload.tmp')];

$errors = [
    UPLOAD_ERR_INI_SIZE => 'File too large (server limit).',
    UPLOAD_ERR_FORM_SIZE => 'File too large.',
    UPLOAD_ERR_PARTIAL => 'Upload interrupted.',
    UPLOAD_ERR_NO_FILE => 'Choose a file.',
];
if ($file['error'] !== UPLOAD_ERR_OK) {
    exit($errors[$file['error']] ?? 'Upload failed.');
}
if ($file['size'] > 2 * 1024 * 1024) {
    exit('Max 2 MB.');
}

// 1. Check the real content type, not the browser's claim
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
echo "Detected type: $mime\n";
if (!in_array($mime, ['text/csv', 'text/plain'], true)) {
    exit('Only CSV files.');
}

// 2. Never trust the original name - make your own
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$safeName = bin2hex(random_bytes(8)) . '.csv';
echo "Original name: {$file['name']} (ignored)\nStored as: $safeName\n";

// 3. Real code: move_uploaded_file($file['tmp_name'], $uploadDirOutsideWebRoot . '/' . $safeName)
rename($file['tmp_name'], $safeName);
echo file_get_contents($safeName);
```

:::danger Upload checklist
- Store uploads **outside the web root** (or where PHP can't execute), and serve them through a script that checks permissions.
- Generate the file name yourself; never use `$_FILES[...]['name']` as a path.
- Check size, the real MIME type (`finfo`) and an extension whitelist.
- `move_uploaded_file()` only accepts genuine uploads — use it, not `copy()`.
- Limits live in php.ini: `upload_max_filesize`, `post_max_size`, `max_file_uploads`.
:::
__MD,
            'quiz' => [
                ['q' => 'Which `$_FILES` fields can the user fake?', 'options' => ['`tmp_name` and `error`', '`name` and `type`', 'None'], 'answer' => 1],
                ['q' => 'Which form attribute is required for uploads?', 'options' => ['`enctype="multipart/form-data"`', '`accept="*"`', '`method="get"`'], 'answer' => 0],
            ],
        ],
    ],
];
