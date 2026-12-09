# sy/project

A skeleton to start a new website. Build with [sy/bootstrap](https://github.com/syframework/bootstrap)

## Requirements

- PHP 8.1+
- Docker, for the asset build: `extra.sy.build` skips itself (exit 0) when the current
  user is not in the `docker` group or when the engine is unreachable, so a machine
  without Docker — or with Docker Desktop stopped — can still install and deploy. The
  shipped command is a POSIX pipeline (`id`, `sudo`, `chown`): on Windows, run it from
  WSL2 with the Docker integration enabled, otherwise the build is skipped

## Installation

Start a new project with

```
composer create-project sy/project [DIRECTORY]
```

## Composer scripts

The project lifecycle is one command, wired to the three Composer events that
can happen on an install or an update:

```json
"post-create-project-cmd": ["@sy install"],
"post-install-cmd": ["@sy install"],
"post-update-cmd": ["@sy install"]
```

`vendor/bin/sy` is shipped by `sy/bootstrap`. `sy install` is idempotent: every
configuration file that is missing is generated, the plugin files are copied
when absent and refreshed when their vendor copy is newer, and the Sass build
and the migrations run only when they are actually needed. Nothing is
remembered in a state file — every decision is derived from the filesystem.

| Command | Effect |
|---|---|
| `composer create-project sy/project [DIRECTORY]` | Installs the dependencies, then runs `sy install`: creates the writable directories, asks for the missing INI files, builds the assets, migrates the database. |
| `composer install` | Installs the dependencies, then `sy install`. |
| `composer update` | Updates the dependencies, then `sy install`. |
| `composer require sy/bootstrap-<plugin>[:version]` | Installs the plugin, then `sy install` runs through `post-update-cmd`. |
| `composer sy <verb>` | Any installer verb directly: `install`, `plan`, `sync`, `build`, `db`, `doctor`. |
| `composer sy plan` | Abbreviation of `composer sy install dry-run`: prints every command instead of running it. |
| `protected/vendor/bin/sy <verb>` | The same installer, without Composer: flags are not intercepted, which is what a deploy script needs. |
| `composer sy db [task]` | Flyway on the core schema and on every plugin schema. `migrate` by default; `info`, `repair`, `clean`, `validate` and `baseline` are accepted. |
| `composer sy build` | Rebuilds the CSS and JS assets on demand. |
| `composer sy doctor` | Exits non zero when a plugin file or `assets/css/app.css` is missing. A missing `protected/conf/*.ini`, or a declared writable directory that is missing or closed to the web server, is only a warning: the next install fixes it. |
| `composer format`, `composer check` | PHP_CodeSniffer fixer and checker. |
| `composer test` | Runs the project suite with PHPUnit: `composer test [FILE OR DIRECTORY]`. |

### Migration to 3.0

`sy/bootstrap 3.0.0` deletes the `Sy\Bootstrap\Plugin` class: the lifecycle only
runs through `bin/sy`, and the Composer hooks must call the script instead of a
PHP callback.

| 1.x / 2.x wiring | 3.0 wiring |
|---|---|
| `"post-install-cmd": ["Sy\Bootstrap\Plugin::installPlugins"]` | `"post-install-cmd": ["@sy install"]` |
| `"post-update-cmd": ["Sy\Bootstrap\Plugin::dbMigrateIfConfigured"]` | `"post-update-cmd": ["@sy install"]` |
| `"post-create-project-cmd": ["Sy\Bootstrap\Plugin::installProjectFirst"]` | `"post-create-project-cmd": ["@sy install"]` |
| `"post-package-install"` / `"post-package-update"` → `Plugin::postPackageInstall` | **remove both**, they no longer exist and copied nothing on a deploy where no version changed |
| `"sy": "@php protected/vendor/bin/sy"` | unchanged, and the only alias besides the developer tools |

Two things make the jump safe to prepare: a project on `^2` never receives `3.0`
through an ordinary `composer update`, and `composer install-plugin <name>`
becomes `composer require sy/bootstrap-<name>` (the hook then runs `@sy install`).
A project that still wires the per-package events will fail its next
`composer install` with a class-not-found error — that is the intended signal,
and the fix is the table above.

### Migration from 7.x

| 7.x command | 8.0.0 command |
|---|---|
| `composer install-project` | `composer sy install` |
| `composer install-plugin <plugin> [version]` | `composer require sy/bootstrap-<plugin>[:version]` |
| `composer db [task]` | `composer sy db [task]` |
| `composer build` | `composer sy build` |
| `composer doctor` | `composer sy doctor` |

The installer modifiers are **positional** and apply to every verb: `dry-run`,
`quiet`, `no-build`, `no-db`, `no-templates`. Composer would consume the `--`
form before it reaches the installer — `composer sy install --dry-run` silently
runs a real install — so it is only accepted on a direct call.

```bash
composer sy install dry-run               # print the commands, run nothing
composer sy db info dry-run               # same modifier, any verb
composer sy install quiet                 # no output, exit code only
composer sy plan                          # abbreviation of `install dry-run`
composer sy install no-build no-db        # files only
composer sy db info                       # positional task, no separator needed
protected/vendor/bin/sy install --dry-run # direct call: flags are kept as-is
```

## Theme

The navbar ships a dark / light / auto switch (`Project\Component\Nav\ThemeButton`).
The choice is a cookie, `theme`, and it has one server-side consumer:

```php
// protected/src/Application/Page.php
private function initTheme() {
	$theme = ThemeButton::current();          // light | dark | auto, validated
	if ($theme !== ThemeButton::DEFAULT_THEME) $this->setHtmlAttribute('data-bs-theme', $theme);
	$this->setMeta('theme-color', ThemeButton::color($theme));
}
```

The same method ships `theme-color`, the colour of the browser chrome on mobile:
`ThemeButton::COLORS` mirrors the Bootstrap defaults of the navbar background
(`--bs-tertiary-bg`, `#f8f9fa` / `#2b3035`) for the server-rendered value, and
both scripts repaint the meta from the computed CSS instead of a constant — a
project that rebrands its theme updates the constant, or nothing at all.

Two files repeat that light colour and cannot follow the theme, because a
browser reads them without a page: `site.webmanifest` (`theme_color`, while
`background_color` keeps the body white so the splash matches the first paint)
and `browserconfig.xml` (`TileColor`, mirrored in the `msapplication-TileColor`
meta, which reads `ThemeButton::COLORS['light']`). Rebranding means touching
those two files, the constant and the SCSS; a test fails when the manifest and
the constant disagree.

`light` and `dark` are rendered on `<html>` with the document, so the browser
never paints the other theme. `auto` follows the operating system, which only
the browser knows: the attribute is left out, and the inline rule at the end of
`protected/templates/Component/Nav/ThemeButton.html` fills it in before the
content below the navbar is painted. `ThemeButton.js` applies a click at once,
writes the same cookie and keeps `auto` current when the system preference
changes while the page is open. A cookie the menu cannot show falls back to
`auto`, so the value never reaches the attribute unchecked.

The dark side is Bootstrap 5.3's `[data-bs-theme=dark]` block, compiled because
`protected/scss/_variables.scss` sets `$enable-dark-mode: true`. The navbar uses
`bg-body-tertiary` instead of the fixed `bg-light` / `navbar-light` pair, so its
background and text follow the theme too. The brand logo is project-owned: an
SVG drawn with `fill="currentColor"` follows the theme, a fixed dark fill does
not. A project that themes its pages another way overrides the same attribute,
or drops the component from `Navbar.html`.

## Tests

The skeleton ships PHPUnit 13; a project only adds tests under `protected/tests/`.
The configuration lives in the `test` script itself, so there is no `phpunit.xml`
to keep in sync:

```json
"test": "XDEBUG_MODE=coverage phpunit --bootstrap protected/tests/bootstrap.php --coverage-text --coverage-filter protected/src protected/tests"
```

```bash
composer test                                 # the whole suite
composer test -- --filter SmokeTest           # one class
composer test -- --filter testTheAutoloader   # one method
```

Options go after `--`: Composer consumes the ones it knows before they reach
PHPUnit. The suite path is part of the script, so an extra path would be run **in
addition** to it — to run a single file, call PHPUnit directly:

```bash
protected/vendor/bin/phpunit --bootstrap protected/tests/bootstrap.php protected/tests/SmokeTest.php
```

`protected/tests/bootstrap.php` loads the Composer autoloader, plus
`protected/conf/conf.php` **once the project is installed**. A fresh clone — or a
CI job that runs before `sy install` — therefore still runs every test that does
not need the configuration, and the ones that do call `markTestSkipped()` with the
reason.

| Where | What belongs there |
|---|---|
| `protected/tests/` (`Project\Tests\`, PSR-4) | the behaviour this project wires: services, pages, forms, URL converters, components |
| the framework packages | the generic mechanism (routing, containers, cache, HTML policy…), each tested in its own repository |

Coverage is part of the script, filtered on `protected/src` — the code this
project owns. The `XDEBUG_MODE=coverage` prefix enables the driver for that one
process, so `composer test` is green without any shell preparation. On a machine
with no coverage driver at all, call PHPUnit without the coverage flags:

```bash
protected/vendor/bin/phpunit --bootstrap protected/tests/bootstrap.php protected/tests
```

## Configuration

Everything lives in `composer.json`, under `extra.sy`:

```json
"extra": {
	"sy": {
		"build": "if ! id -nG \"$USER\" | grep -qw docker; then echo \"build skipped: $USER is not in the docker group\" >&2; exit 0; fi; if ! docker info >/dev/null 2>&1; then echo \"build skipped: the docker engine is not reachable\" >&2; exit 0; fi; docker run --pull always --rm -v \"$PWD\":/syproject -w /syproject node:24-slim sh -c 'npm install --no-audit --no-fund && ./node_modules/.bin/gulp build' && sudo chown -R \"$USER\" assets && sudo find . -maxdepth 1 \\( -name node_modules -o -name package-lock.json \\) -exec chown -R \"$USER\" {} +",
		"writable": ["@LOG_DIR", "@UPLOAD_DIR"],
		"ini": {
			"database": { "file": "protected/conf/database.ini", "input": { … } },
			"smtp": { "file": "protected/conf/smtp.ini", "input": { … } }
		}
	}
}
```

- `build` is the shell command compiling the project assets; it runs in the
  project root on **every** `sy install`, with no freshness test: Composer keeps
  the dates of a dist archive, so a comparison made a freshly required plugin
  look older than the compiled CSS and its styles were never compiled. The
  build is cheap next to a missing stylesheet, and `sy doctor` still names a
  stale or missing `assets/css/app.css`.
  The shipped command skips itself with exit 0 when `$USER` is
  not in the `docker` group or when `docker info` fails — a stopped Docker Desktop
  answers on a `npipe://` socket and cannot run a POSIX `node:24-slim` container —
  pins `node:24-slim` instead of a moving tag, and gives the files Docker created
  back to the current user (`chown` on `assets/`, `node_modules`,
  `package-lock.json`). Since the build runs on every install, the command keeps
  it cheap: `npm install` does nothing when `node_modules` already matches, and
  `./node_modules/.bin/gulp build` replaces the global `gulp-cli` install — a few
  seconds on a warm tree, against a full download on the first run. `npm install`
  (not `npm ci`) is deliberate: it reconciles a partially deleted `node_modules`
  and a `package.json` edited without a regenerated lock, where `npm ci` would
  either wipe the tree or fail; it may therefore update `package-lock.json`, which
  shows up in `git status`. A build interrupted before that `chown` leaves root-owned
  files: reclaim them with
  `sudo chown -R "$USER" assets node_modules package-lock.json`. A failed build
  reaches `sy install` as a warning — the migrations still run and the next install
  retries — where `composer sy build` returns the failure. The old
  `composer chown` did the same over `.`, `protected/log` and `upload/` included,
  and took those back from `www-data`;
- `ini` lists the configuration files `genini` generates when they are missing, with
  the questions asked to the developer. The skeleton declares six database questions
  (`host`, `port`, `dbname`, `username`, `password`, `charset`) and five SMTP ones
  (`host`, `port`, `username`, `password`, `encryption`); the `input` maps are shortened
  above;
- `writable` lists the project directories the web server writes into. The
  installer runs as you while PHP-FPM runs as `www-data`: a directory it created
  would stay `0755`, and the application could not create `LOG_DIR/app.log`
  inside it — the first write then prints `Warning: mkdir(): Permission denied`
  into the page, followed by its `Cannot modify header information` cascade.
  `sy install` creates those directories `0777`, and only those: unlike the old
  `install-project` script, it never runs a recursive `chmod -R a+w .` and never
  opens `protected/conf/*.ini`;
- `@LOG_DIR` and `@UPLOAD_DIR` are not paths but project constants: `sy install`
  reads them from `protected/conf/conf.php`, where `index.php` and the upload
  code already read them. Move a constant (shared volume, nested directory, test
  layout) and the installer follows — no path is copied into `composer.json`.
  Anything that resolves outside the project is left to the server administrator;
- `install` — absent from the skeleton — lists shell commands run **once**, just after
  the INI generation, so a later `sy install` does nothing: the place for a seed script.

Add an entry to `ini` for a project-specific file, a path to `writable` for a
directory the web server writes into, and a command to `install` for anything
`genini` cannot express.

## Plugin files

`sy install` applies the same rules to every installed plugin
(`vendor/sy/bootstrap-*`):

- `assets/` are copied, or refreshed when the vendor copy is newer;
- `templates/` are copied only when the file is missing: once copied, a
  template belongs to the project and is never overwritten;
- the Sass build runs on every install, whether or not a package ships `scss/`:
  the skeleton alone needs `protected/scss/app.scss` compiled. `sy doctor`
  compares `assets/css/app.css` with the plugin and core SCSS files instead;
- the migrations run per plugin schema, each with its own
  `flyway_<plugin>_history` table.

`composer sy doctor` is the cheapest way to check a deployment: it exits non zero
when a plugin asset is missing from the project, which is exactly the failure a
`git clean` or a stale deploy produces.

## Create configuration files

The installer guides you through these files: each entry of `extra.sy.ini` is
asked for when the file is missing, on the first `composer install` (or
`composer sy install`).

Create the file [DOCUMENT ROOT]/protected/conf/database.ini

Example:
```
host = localhost
port = 3306
dbname = mydatabase
username = myuser
password = mypassword
charset = utf8mb4
```

Create the file [DOCUMENT ROOT]/protected/conf/smtp.ini

Example:
```
host = smtp.gmail.com
username = user@example.com
password = mypassword
port = 587
encryption = tls
```

## Create database

When a new project is created, the database is created with this SQL script: ```protected/sql/V1__init.sql```

We use [Flyway](https://flywaydb.org/) to manage database changes. Here is the composer custom command:
```
composer sy db [task]
```

Flyway commands:
- migrate
- info
- repair
- clean
- validate
- baseline

Example:
```
composer sy db migrate
```

## Build CSS & JS

We have a composer custom command for building CSS and JS assets:
```
composer sy build
```

But it's recommended to install NodeJS and Gulp if you have to rebuild frequently the CSS or JS.

Go to the project folder and install project dependencies
```
npm install
```

To build css (```protected/scss/app.scss``` -> ```assets/css/app.css```)
```
gulp css
```

To build js (```protected/js/*.js``` -> ```assets/js/app.js```)
```
gulp js
```

## Check/format PHP coding style

Check the coding style
```
composer check [FILE or DIRECTORY]
```

Format the coding style
```
composer format [FILE or DIRECTORY]
```

Example:
```
composer format protected/src
```

Coding standard ruleset used: [sy/coding-standard](https://github.com/syframework/coding-standard)