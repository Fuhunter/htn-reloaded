# Plan: upgrading HTN-Reloaded to PHP 8.5

The code was written for PHP 5.2 and MySQL 4 (see `README.md`). PHP 7.0 removed the
`mysql_*` extension, and later versions removed most of the other legacy features the
code uses, so today the game does not start on any supported PHP version.
This plan lists what breaks and how to fix it, in phases that can each be merged and
tested on their own.

All work happens on a dev branch (`claude/gallant-shannon-kxwyxe`, or a `dev` branch
cut from it). `master` is not touched until the whole upgrade has been tested.

## Status (branch `dev`)

The plan has been carried out on the `dev` branch. There is no live installation, so
no data migration was needed: a fresh install with `install.php` is the upgrade path.

- Runs on PHP 8.5 with MySQL 8.4 (Docker: `docker compose up -d --build`).
  MySQL 8 specifics: `rank` is a reserved word and is quoted in SQL, and the
  table statistics cache is switched off per connection (`SHOW TABLE STATUS`).
- `include/db.php` replaces the `mysql_*` functions with PDO (`db_*` helpers with
  the same behaviour; `db_prepared()` for new code). The schema is in
  `sql/schema.sql` (InnoDB, utf8mb4, numeric columns `NOT NULL DEFAULT 0`,
  timestamps as `INT`).
- All removed features (`ereg`, `each`, `/e` regex modifier, `__autoload`, `{}`
  string offsets, old casts, `strftime`, short open tags, bareword array keys,
  `eval()`) are replaced. Files are UTF-8.
- Undefined variables/indexes, `null` passed to string functions and `''` used in
  arithmetic were fixed where the game reaches them.
- Bugs found along the way were fixed (cluster founding, cluster settings, battle
  log, transfers to clusters, user-image URL, login "Ignorieren" button, admin
  area options/news/fill pages, ...).
- Tests: `tests/e2e` (Playwright, 31 tests) and `.github/workflows/php85.yml`.

Passwords are stored with `password_hash()` (Argon2id, or bcrypt where PHP lacks
Argon2). Old unsalted MD5 hashes are still accepted and are rehashed when the user
next logs in; hashes with outdated parameters are rehashed the same way. The
"Login speichern" cookie now holds only the server and nickname (it used to hold
the MD5 of the password), and failed logins no longer log the typed password.

Known limitations, not changed: the IRC chat uses a Java applet that browsers no longer run, and
mails are sent with `mail()`, which needs a configured mail server.

## 1. What the audit found

Every `.php` file was scanned with grep and linted with `php -l` (PHP 8.3 in this
container. 8.5 will show the same errors plus the 8.4/8.5 deprecations listed below).

### Fatal errors: the code cannot run at all

| Problem | Removed in | Where | Size |
|---|---|---|---|
| `mysql_*` functions (`mysql_query`, `mysql_escape_string`, `mysql_num_rows`, `mysql_result`, `mysql_db_query`, …) | 7.0 | 34 files | ~560 calls (353 of them are `mysql_escape_string`) |
| `ereg()` / `eregi()` / `eregi_replace()` | 7.0 | `user.php`, `cluster.php`, `pub.php`, `battle.php`, `distrattack.php`, `derefer.php`, `admin/gres.php`, `include/mail.php`, `include/pub.php` | 22 calls |
| `preg_replace()` with the `/e` modifier | 7.0 | `include/template.php` lines 57, 60, 87 | 3 calls |
| `__autoload()` | 8.0 | `include/startup.php:9` | 1 |
| `each()` | 8.0 | `user.php`, `cluster.php`, `game.php`, `secret.php`, `admin/gres.php`, `admin/fill.php`, `include/ingame.php`, `include/points.php`, `include/cluster.php`, `include/get.php` | 19 loops |
| `$str{0}` curly-brace string offsets | 8.0 | `ingame.php:41`, `login.php:233`, `verify.php:17`, `admin/gres.php:52`, `include/pub.php:128,130` | 6 |
| `get_magic_quotes_gpc()` | 8.0 | `install.php:129` | 1 |
| `strftime()` (deprecated in 8.1, will be removed in 9) | (8.1) | 9 files | 27 calls |

### Errors that only show up when the code runs

* **A required parameter after an optional one**: `include/layout.php:190`
  `showdoc($te = '', $fn)`. This is deprecated in 8.0, and 8.4/8.5 handle it more
  strictly.
* **`count()` on something that is not an array** throws a `TypeError` since 8.0. There
  are 36 calls in 17 files, and each one that might get `false` or `null` needs checking.
* **Undefined variables, array keys and offsets** are warnings since 8.0. The code relies
  heavily on undefined variables (for example `$_query_cnt++`, and globals that are never
  initialised).
* **Arithmetic and string functions given `null` or `""`**: passing `null` to an internal
  function's string parameter is deprecated (8.1), and `"abc" * 1` throws a `TypeError`.
* **`eval()`** in `battle.php:476,487` (builds battle formulas), `ranking.php:247`,
  `include/abook.php:28` and `data/pubtxt/startseite.php:17`. These still run, but they
  are fragile and unsafe, so they should be replaced with plain variable or array logic.
* **`continue` inside `switch`** in `worm.php` (6 places) gives a compile warning. Use
  `continue 2` or `break`, whichever was meant.

### New deprecations in PHP 8.4 and 8.5

* Old cast names `(integer)`, `(boolean)`, `(double)`, `(binary)` are deprecated in 8.5.
  They appear in `cboard.php`, `secret.php`, `admin/gres.php` and `include/gres.php`.
  Replace them with `(int)`, `(bool)`, `(float)` and `(string)`.
* Implicitly nullable parameters (`function f(Foo $x = null)`) are deprecated in 8.4.
  None exist yet, but new typed code must not add any.
* The backtick shell operator is deprecated in 8.5. The audit found backticks only inside
  SQL strings (identifier quoting), which is fine. Recheck after the refactor.
* `case X;` with a semicolon is deprecated in 8.5. None were found. Recheck.
* Using `null` as an array offset is deprecated in 8.5. Check it during runtime testing.

### Other issues to fix along the way

* **Short open tags `<?`**: 18 places in `admin/option.php`, `admin/fill.php`,
  `admin/wartung.php` and others. `short_open_tag` is off by default, so these must
  become `<?php` / `<?=`.
* **Character encoding**: 33 PHP files are ISO-8859-1, and you can see the broken
  umlauts (`�`) in `include/dbpdo.php` and `config.php`. PHP 8 and current MySQL default
  to UTF-8. Convert every file to UTF-8 and set `charset=utf8mb4` on the connection,
  which also needs a data conversion (see phase 6).
* **Two database layers**: `include/dbc.php` (old `mysql_*`) and `include/dbpdo.php`
  (PDO, already used by `config.php`, `install.php`, `admin/option.php` and
  `admin/fill.php`).
* **Security**: all SQL is built by joining strings together. Every value sent to the
  database goes through `mysql_escape_string` (no charset awareness), and `$_REQUEST` is
  used 181 times. Passwords are stored as `md5`.
* **Bundled IRC Java applet** (`irc/*.jar`, `.cab`): browsers stopped supporting Java
  applets. This does not affect PHP, but it should be removed or replaced while we are at
  it.
* **`DATABASE.DUMP.SQL` / `install.php`** schema: check it against MySQL 8 / MariaDB 10.6+
  with strict SQL mode (for example zero dates, `TYPE=MyISAM` and implicit defaults).

## 2. Approach

Do the database move first, and do it in a way that keeps the many call sites as
unchanged as possible.

1. **Make PDO the only database layer.** Put a small set of wrapper methods on the
   existing `dbc` class (or extend `Dbpdo`): `db_query()`, `fetch_assoc()`,
   `num_rows()`, `result()`, `insert_id()`, `escape()`, `select_db()`. They use the
   shared PDO handle from `config.php`, with
   `PDO::ATTR_ERRMODE => ERRMODE_EXCEPTION` and `charset=utf8mb4`.
2. **Mechanical rewrite.** Rewrite the `mysql_*` calls into those wrapper calls with
   scripted search-and-replace (for example `mysql_fetch_assoc($r)` becomes
   `$r->fetch(PDO::FETCH_ASSOC)` or `db_fetch($r)`). Then go through the special cases
   (`mysql_result`, `mysql_data_seek`, `mysql_db_query`) one by one.
3. **Gradually move to prepared statements.** Replace `mysql_escape_string()` with
   parameter binding, one file at a time. Phase 2 uses a temporary `escape()` based on
   `PDO::quote()` so the game works again as soon as possible.

`mysqli` was considered and rejected: PDO is already in use and supports prepared
statements cleanly.

## 3. Phases

Each phase is a separate commit or PR on the dev branch. The game must still load
after each one.

### Phase 0: tooling and a baseline (½ day)
* Add `composer.json` (`"php": ">=8.5"`), PHPStan (level 0 at first, raised over time)
  and PHPCompatibility (`phpcs --runtime-set testVersion 8.5`).
* Add a `docker-compose.yml` with `php:8.5-apache` + `mysql:8.4` (or MariaDB 11), so
  everyone tests against the same setup.
* Add CI (GitHub Actions) that runs `php -l` on every file, phpcs-compat and PHPStan.
* Before changing anything, write down which pages and actions exist (login, register,
  game overview, upgrade, cluster, mail, battle, ranking, admin) and use that list as
  a manual test checklist.

### Phase 1: fix everything that stops the code from parsing (½ day)
* `__autoload` → `spl_autoload_register(function ($c) { … })` in `include/startup.php`.
* `$x{n}` → `$x[n]` (6 places).
* Short open tags → `<?php` / `<?=` (18 places).
* Replace the old cast names. Fix `continue` inside `switch` in `worm.php`.
* Fix the parameter order of `layout::showdoc()` and every call to it.
* Result: `php -l` passes on every file under 8.5.

### Phase 2: database layer (2–3 days, the largest phase)
* Add the PDO-based wrappers to `include/dbc.php`. Remove
  `mysql_connect`/`mysql_select_db` from `gres.php`, `admin/gres.php`,
  `admin/fill.php` and `install.php`.
* Rewrite the ~560 `mysql_*` calls with scripted replacements, then review each diff by
  hand.
* Multi-server support (`$enable_multi_server_support`, `select_db`): implement with
  `USE <db>` or one PDO handle per server.
* Remove `get_magic_quotes_gpc()` from `install.php`.

### Phase 3: removed functions (1 day)
* `ereg`/`eregi`/`eregi_replace` → `preg_match`/`preg_replace` with `/…/i`, adding
  delimiters and escaping as needed. Where the code only checks URLs and email addresses,
  use `filter_var(…, FILTER_VALIDATE_URL|EMAIL)` instead, and accept `https://` as well.
* `while (list($k, $v) = each($a))` → `foreach ($a as $k => $v)`. Check each loop for
  code that relied on the array's internal pointer or reset it.
* `preg_replace /e` in `include/template.php` → `preg_replace_callback`.
* `strftime` → `IntlDateFormatter` (de_DE) or `date()` with German month names in a
  small helper. This needs the `intl` extension in the Docker image.

### Phase 4: runtime warnings and type errors (2–3 days)
* Set `error_reporting(E_ALL)` and `display_errors=1` in dev, then click through the
  whole checklist.
* Initialise variables (`$_query_cnt = 0`, …) and use `?? ` / `isset()` for array
  access on `$_GET`/`$_POST`/`$_REQUEST`.
* Guard `count()` calls (`count($x ?: [])` or check the type beforehand).
* Replace the `eval()` calls: `battle.php` → a whitelist-based formula evaluator or
  plain PHP arithmetic. `ranking.php`/`abook.php`/`startseite.php` → an array such as
  `$selected[$key] = ' selected'`.
* Check that `install.php` and `DATABASE.DUMP.SQL` import with `sql_mode` set to strict
  on MySQL 8.4.

### Phase 5: security hardening (recommended, 2–4 days)
* Convert the queries to prepared statements file by file, starting with login,
  registration, mail and cluster.
* Passwords: `password_hash()`/`password_verify()`, and upgrade existing md5 hashes
  when the user next logs in. **Done** (see the summary at the top).
* Encode output with `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` in templates and in
  places where `echo` prints user input.
* Make sessions and cookies `HttpOnly`/`SameSite`. Add CSRF tokens to forms in the admin
  area.
* Remove the default credentials from `config.php` (`root` with an empty password) and
  load them from environment variables or an ignored local config file.

### Phase 6: encoding and leftovers (1 day)
* Convert source files to UTF-8 with `iconv -f ISO-8859-1 -t UTF-8`, and the language
  files and templates as well.
* Convert the database to `utf8mb4` (`ALTER TABLE … CONVERT TO CHARACTER SET utf8mb4`).
  Include a migration script for existing installations.
* Remove or replace the IRC applet.
* Update the README: system requirements (PHP 8.5, MySQL 8.4 / MariaDB 10.11+,
  extensions `pdo_mysql`, `gd`, `intl`, `mbstring`) and the installation steps.

## 4. Testing

* CI: `php -l`, phpcs PHPCompatibility (testVersion 8.5) and PHPStan must pass.
* Manual: the phase 0 checklist with `E_ALL` in Docker. The error log must be empty.
* Data: import an old dump (if one is available) and check logins, rankings and battles
  against the expected results.
* Optional: Playwright smoke tests (register, log in, upgrade a PC, attack) that run in
  CI.

## 5. Risks and open questions

* **There are no tests.** Every change is checked by hand, so the click-through list from
  phase 0 is essential.
* **`mysql_result` and `mysql_data_seek`** do not map directly onto PDO. They need a
  `fetchAll` plus an array offset.
* **Battle formulas through `eval`**: the replacement has to give the same results.
  Write a few reference calculations under the old logic first.
* **Existing data in latin1**: converting it can break umlauts if the columns are already
  storing double-encoded text. Test the conversion on a copy first.
* **Open**: is there a production installation with real data that has to be migrated, or
  is a fresh install enough? Is PHP 8.5 the only target, or should 8.3/8.4 also be
  supported?

## 6. Rough effort

| Phase | Estimate |
|---|---|
| 0 Tooling | ½ day |
| 1 Syntax | ½ day |
| 2 Database | 2–3 days |
| 3 Removed functions | 1 day |
| 4 Runtime | 2–3 days |
| 5 Security (optional) | 2–4 days |
| 6 Encoding and cleanup | 1 day |
| **Total** | **~7–13 days** |
