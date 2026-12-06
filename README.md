# PHP Training — Zero to Advanced

An interactive PHP course with live editors that run real PHP on your computer.
Uses the KPI360 (kpiv2) project as the real-world reference throughout.

## Start

Double-click `start.bat`, or in this folder run:

```
php -S localhost:8080
```

then open http://localhost:8080. Needs PHP 8.4 (8.3 works for everything except the 8.4 lessons).

## What's inside

- 19 modules, 84 lessons, ~200 try-it editors, 59 auto-checked exercises, 88 quiz questions
- Beginner: basics, types & operators, control flow, strings & regex, arrays, functions
- Intermediate: files/CSV/JSON/dates, PHP for the web, OOP (two modules), errors, namespaces & Composer
- Advanced: PDO databases, security, architecture & patterns, testing, modern PHP (generators,
  attributes, fibers, 7.4→8.4 changes), performance/CLI/deployment
- Capstone: build a mini KPI tracker step by step
- Playground, cheat sheet, search (`/`), dark mode, progress saved in the browser

## How code runs

`run.php` runs each snippet in its own `php` process (5-second limit, 128 MB, no shell/process
functions, `open_basedir` locked to a temporary folder seeded from `seed/`). It only answers
requests from this computer. `runner/prepend.php` turns the editor's "Simulated request" bar
into `$_GET`, `$_POST`, `$_COOKIE` and `$_SERVER`.

## Adding lessons

Each `modules/NN-name.php` returns an array of lessons. A lesson's `body` is Markdown:

- ```` ```php run ```` makes a live editor; options: `get="a=1"`, `post="x=2"`, `method=POST`,
  `path="/kpi/1"`, `cookie="a=b"`, `title="..."`
- `:::tip`, `:::warn`, `:::danger`, `:::new`, `:::kpi` … `:::` make callout boxes
- `exercises`: `task`, `starter`, `solution`, `hint`, `check` (`value` exact output, or
  `type => regex`), `mustUse`, `request`
- `quiz`: `q`, `options`, `answer` (index), `why`
