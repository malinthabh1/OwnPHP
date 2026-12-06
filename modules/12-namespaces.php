<?php
return [
    'id' => 'namespaces',
    'title' => 'Namespaces, Autoloading & Composer',
    'level' => 'Intermediate',
    'summary' => 'Organise code with namespaces, load classes automatically with PSR-4, manage packages with Composer, and follow PSR standards.',
    'lessons' => [
        [
            'id' => 'namespaces',
            'title' => 'Namespaces and use',
            'minutes' => 10,
            'body' => <<<'__MD'
A **namespace** is a folder-like prefix for class, function and constant names, so your `Router` doesn't clash with a library's `Router`.

```php run
<?php
declare(strict_types=1);

namespace KpiV2\Core {
    final class Router
    {
        public function name(): string { return __CLASS__; }
    }
}

namespace Vendor\Http {
    final class Router
    {
        public function name(): string { return __CLASS__; }
    }
}

namespace App {
    use KpiV2\Core\Router;                    // import
    use Vendor\Http\Router as HttpRouter;     // import with an alias

    echo (new Router())->name(), "\n";
    echo (new HttpRouter())->name(), "\n";
    echo Router::class, "\n";
    echo \strlen('global function'), "\n";    // leading \ = global namespace
    echo (new \DateTimeImmutable('2026-01-01'))->format('Y'), "\n";
}
```

(Several `namespace { }` blocks in one file are only for this demo. Real code: **one class per file**, one `namespace` line at the top.)

```php
<?php
declare(strict_types=1);

namespace KpiV2\Controller;

use KpiV2\Core\Csrf;
use KpiV2\Core\View;
use KpiV2\Repository\KpiRepository;
use KpiV2\Service\ScoringService;

final class KpiController
{
    public function __construct(
        private KpiRepository $kpis,
        private ScoringService $scoring,
    ) {}
}
```

## Name resolution rules

- `Router` → looked up in the current namespace (or a `use` import).
- `\DateTime` → fully qualified, from the global namespace.
- Inside a namespace, **functions and constants** fall back to the global one if not found (`strlen` works), but **classes do not** — `new DateTime()` inside `namespace App;` looks for `App\DateTime` and fails. Write `\DateTime` or `use DateTime;`.

:::kpi A real namespace bug
KPI360's `src/helpers.php` comment tells this story: the `e()` helper was briefly declared at the bottom of `Core/View.php`, which starts with `namespace KpiV2\Core;`. So it silently became `KpiV2\Core\e()` while every template called the global `e()`. The `function_exists('e')` check looked for the global name, found nothing, and defined the namespaced one — and nothing complained until a page rendered. Fix: global helpers live in their own file with **no** namespace.
:::
__MD,
            'quiz' => [
                ['q' => 'Inside `namespace App;`, what does `new DateTime()` look for?', 'options' => ['`\DateTime`', '`App\DateTime`'], 'answer' => 1, 'why' => 'Classes don\'t fall back to global. Use `\DateTime` or `use DateTime;`.'],
                ['q' => 'What does `Foo::class` give you?', 'options' => ['An instance of Foo', 'The fully qualified class name as a string', 'The parent class'], 'answer' => 1],
            ],
        ],
        [
            'id' => 'autoloading',
            'title' => 'Autoloading and PSR-4',
            'minutes' => 10,
            'body' => <<<'__MD'
Writing `require` for every class is tedious and fragile. An **autoloader** is a function PHP calls the first time an unknown class is used; it finds and requires the file.

**PSR-4** is the standard mapping: a namespace prefix maps to a folder, and the rest of the class name maps to sub-folders and the file name.

```text
KpiV2\Core\Router          →  src/Core/Router.php
KpiV2\Domain\Direction     →  src/Domain/Direction.php
KpiV2\Service\ScoringService → src/Service/ScoringService.php
```

This editor writes three class files into the sandbox, then autoloads them:

```php run
<?php
declare(strict_types=1);

// --- create a tiny project on disk -------------------------------------
@mkdir('src/Domain', 0777, true);
@mkdir('src/Service', 0777, true);
file_put_contents('src/Domain/Direction.php', <<<'PHP'
<?php
namespace KpiV2\Domain;
enum Direction: string { case HigherBetter = 'HIGHER_BETTER'; case LowerBetter = 'LOWER_BETTER'; }
PHP);
file_put_contents('src/Service/Checker.php', <<<'PHP'
<?php
namespace KpiV2\Service;
use KpiV2\Domain\Direction;
final class Checker {
    public function met(Direction $d, float $actual, float $target): bool {
        return $d === Direction::HigherBetter ? $actual >= $target : $actual <= $target;
    }
}
PHP);

// --- the autoloader (same as KPI360's src/bootstrap.php) -----------------
spl_autoload_register(static function (string $class): void {
    $prefix = 'KpiV2\\';
    if (!str_starts_with($class, $prefix)) {
        return;                                  // not ours - let other loaders try
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    echo "  [autoload] $class -> src/", str_replace('\\', '/', $relative), ".php\n";
    if (is_file($file)) {
        require $file;
    }
});

// --- use the classes: no require needed ---------------------------------
use KpiV2\Domain\Direction;
use KpiV2\Service\Checker;

$checker = new Checker();
var_dump($checker->met(Direction::LowerBetter, 450, 500));
var_dump(class_exists('KpiV2\Service\Missing'));
```

:::kpi
`src/bootstrap.php` in KPI360 is exactly that loader — *"Deliberately dependency-free so migrations and CLI scripts can run without composer"* — and it additionally requires `vendor/autoload.php` if Composer has been used, so both can coexist.
:::
__MD,
        ],
        [
            'id' => 'composer',
            'title' => 'Composer and packages',
            'minutes' => 10,
            'body' => <<<'__MD'
[Composer](https://getcomposer.org) is PHP's dependency manager. It downloads libraries from [Packagist](https://packagist.org) and generates an autoloader for them **and** for your own code.

```bash
composer init                         # create composer.json interactively
composer require phpoffice/phpspreadsheet   # add a library
composer require --dev phpunit/phpunit phpstan/phpstan   # dev-only tools
composer install                      # install exactly what composer.lock says
composer update vendor/package        # upgrade a package (changes composer.lock)
composer dump-autoload -o             # rebuild an optimised autoloader
composer audit                        # check installed packages for known vulnerabilities
```

```json title="composer.json"
{
    "name": "mas/kpi360",
    "require": {
        "php": ">=8.4",
        "ext-sqlsrv": "*",
        "phpoffice/phpspreadsheet": "^3.0"
    },
    "require-dev": {
        "phpunit/phpunit": "^11.0",
        "phpstan/phpstan": "^2.0"
    },
    "autoload": {
        "psr-4": { "KpiV2\\": "src/" },
        "files": ["src/helpers.php"]
    },
    "scripts": {
        "test": "phpunit",
        "analyse": "phpstan analyse src --level=8"
    }
}
```

Then the front controller needs only:

```php
require dirname(__DIR__) . '/vendor/autoload.php';
```

## Versions: `^3.0` means…

| Constraint | Allows |
|---|---|
| `^3.0` | `>=3.0 <4.0` (no breaking changes, by semantic versioning) |
| `~3.2.1` | `>=3.2.1 <3.3` |
| `3.2.*` | any 3.2.x |
| `>=3.0` | anything newer — risky |

:::tip Commit `composer.lock`
`composer.lock` records the **exact** versions installed. Commit it for applications so every machine and server runs the same code. Don't commit `vendor/`; run `composer install --no-dev -o` when deploying.
:::

## The PSR standards (PHP-FIG)

| PSR | What |
|---|---|
| PSR-1 / PSR-12 / PER-CS | coding style (braces, spacing, naming) |
| PSR-4 | autoloading |
| PSR-3 | `LoggerInterface` (Monolog implements it) |
| PSR-7 / PSR-17 | HTTP request/response objects |
| PSR-11 | dependency-injection containers |
| PSR-15 | HTTP middleware |
| PSR-18 | HTTP client |

Tools enforce style automatically: `php-cs-fixer` or `phpcs`.

## Popular libraries and frameworks

| Need | Package |
|---|---|
| Full framework | Laravel, Symfony, Slim (micro) |
| Excel import/export | phpoffice/phpspreadsheet |
| Logging | monolog/monolog |
| HTTP client | guzzlehttp/guzzle, symfony/http-client |
| Email | symfony/mailer, phpmailer/phpmailer |
| Templates | twig/twig |
| Database | doctrine/dbal, doctrine/orm, Laravel Eloquent |
| Testing | phpunit/phpunit, pestphp/pest |
| Static analysis | phpstan/phpstan, vimeo/psalm |
| .env files | vlucas/phpdotenv |

:::kpi Framework or no framework?
KPI360 is deliberately framework-free: ~20 small core classes (Router, View, Database, Auth, Csrf, Input…) the team fully understands, with no dependency updates to chase. A framework gives you more out of the box (ORM, queues, migrations, validation) at the cost of learning and upgrading it. Knowing plain PHP well — what this training teaches — is what makes either choice work.
:::
__MD,
            'quiz' => [
                ['q' => 'Which file should be committed for an application?', 'options' => ['`vendor/`', '`composer.lock`', 'Neither'], 'answer' => 1],
                ['q' => 'What does `^2.1` allow?', 'options' => ['Only 2.1.0', '>=2.1 <3.0', 'Any version'], 'answer' => 1],
            ],
        ],
    ],
];
