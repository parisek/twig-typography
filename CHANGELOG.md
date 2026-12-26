# Changelog

All notable changes to `parisek/twig-typography` are documented here.
Format based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- **Breaking:** `|typography` escapes its input. A plain-text value that carries
  markup now prints as text. Before, `<img onerror=…>` in a title ran in the
  browser, also with Twig's `autoescape: 'html'`. Rich text needs `|raw` directly
  before the filter: `{{ body|raw|typography }}`, which prints the same HTML on
  1.x. Clear the compiled templates after the upgrade. Steps: README, "Upgrade
  from 1.x" (#32).

### Added

- `TypographyExtension` takes a third argument, `escape_input` (default `true`).
  `false` keeps the behavior of 1.x for a project whose templates are not ready.

## [1.5.0] - 2026-10-09

### Changed

- `mundschenk-at/php-typography` constraint widened from `^6.0` to
  `^6.0 || ^7.0`. 7.0.0 needs PHP >= 8.1, so the PHP ^8.3 floor does not move.
  Typeset output is identical on 6.7.0 and 7.0.0 for every bundled setting and
  language table, with one exception: with `set_url_wrap` (opt in, off by
  default) 7.x inserts fewer break points inside URL paths. It no longer breaks
  between every letter of a path segment.
- Composer now resolves PHP-Typography 7.x on a fresh install, because the range
  allows both majors and takes the newest. 7.x checks setting types strictly:
  a boolean setter given `1` or `"x"`, or an array setter given a scalar, throws
  `TypeError`, where 6.x converted the value. A project that passes its own
  settings must use real booleans and arrays. A project that needs 6.x pins
  `mundschenk-at/php-typography` to `^6.0`.
- `typography.yml` now sets `set_initial_quote_tags: []` instead of `false`.
  7.0 accepts an array only. The result is the same on both majors.

### Fixed

- A settings key that 7.0 renamed no longer breaks the render. 7.0 handles
  setters through `__call()`, which made an unknown or renamed key throw
  `BadMethodCallException` instead of being skipped. `set_url_wrap` and
  `set_email_wrap` now map to `set_wrap_urls` and `set_wrap_emails` on 7.x, and
  the new names map back on 6.x. Both spellings work on both majors.
- A number outside the allowed range (for example
  `set_min_length_hyphenation: 0`) is skipped on 7.x, as 6.x did by falling back
  to the default, instead of throwing `OutOfRangeException`.
- `set_initial_quote_tags` still accepts a comma separated string and `false`
  on 7.x, where the library takes an array only.

### Added

- Golden-output tests (`PhpTypographyCharacterisationTest`) that pin the typeset
  output for every key in `typography.yml` across Czech, Slovak, English, German,
  French, Polish and Russian input, on both supported majors.

## [1.4.0] - 2026-08-27

### Changed

- `applyTypography()` no longer rebuilds the typography apparatus on every
  call. It built a fresh `Settings` object, re-read and re-merged every
  settings layer, and constructed a fresh `PHP_Typography` — which then built a
  fresh fix registry — once per filtered string. Measured on a five-language
  WordPress page that filters **1727 strings per render**: 1727 registry
  builds, 1727 `Settings` constructions, and about a quarter of the page's
  render time.

  The upstream library was already built for reuse — `get_registry()` caches
  the registry on the instance and `process()` takes the settings per call — so
  the fix is to stop throwing that away. One processor per process; `Settings`
  memoized per instance, keyed by locale candidates, `$use_defaults` and the
  per-call `$arguments`.

  Measured A/B/A, ten requests each, on the page above: **1.07 s → 0.75 s**,
  about **-26 %**. The two baselines agreed, and seven pages across five
  languages render byte-identically with the cache in place.

### Added

- `TypographyExtension::flushCaches()` and `SettingsLoader::flushMemo()`. A web
  request ends before a settings file can change, so it never needs them; a
  long-running process — WP-CLI, a persistent worker, a test suite — does.
  `SettingsLoader` already memoized parsed files with no way to clear them,
  which predates this change and would have made `flushCaches()` a promise it
  could not keep.

## [1.3.0] - 2026-08-05

### Changed

- **Rendered output changes.** The package now ships a house typographic
  policy — in its bundled `typography.yml` — and applies it on every render,
  including where a consumer passes a settings path that does not exist.
  Previously that case fell through to php-typography's own defaults. The API
  is unchanged and additive, but review a page before deploying: ampersands
  lose their `<span class="amp">` wrapper, widow protection is off, and
  quotes follow the resolved language.
- **Consuming-project settings files now use the same shape as the bundled
  table.** A project's own settings (a YAML file path or a PHP array, passed
  as `$config`) can carry an optional `languages:` map alongside its global
  keys, keyed by language tag — the same shape the bundled `typography.yml`
  uses for its own thirteen tables. This is what makes a single-language
  override possible: a project can override, say, just Czech's primary quote
  character without touching any other language and without restating the
  rest of Czech's own settings — `languages:` overrides are merged per key,
  not per block, so an entry only needs to state what it actually changes.
- **An unrecognised settings key is now skipped instead of fataling the
  render.** Previously any key without a matching method on
  PHP-Typography's `Settings` class (a typo'd option name, for instance)
  raised `Error: Call to undefined method Settings::...()` and took the whole
  page down. It is now checked against `Settings` via a `set_`-prefix check
  plus `is_callable()` (not `method_exists()`, which also matches
  non-`set_` and non-public members) and silently ignored — no logging, no exception — while every other key in the
  same call still applies. This also closes the path that made the
  `languages:` map itself unsafe to introduce: without this fix, passing it
  through to `Settings` unfiltered would have hit the identical fatal.

### Added

- Per-locale language tables for `cs`, `de`, `de-CH`, `en`, `en-GB`, `fr`,
  `hr`, `hu`, `pl`, `ru`, `sk`, `sl`, `tr`, bundled in `typography.yml`'s
  `languages:` map —
  selected by an optional `$locale_resolver` constructor argument, invoked on
  every filter call so a language switch mid-request is honoured. Dutch and
  Portuguese are deliberately not included yet — Dutch quote practice is
  genuinely mixed rather than settled, and European vs. Brazilian Portuguese
  disagree on the primary pair, so a single table would be wrong for one of
  them. A missing table degrades to the house policy's own language-neutral
  defaults, not a wrong language, so this is a safe omission rather than a
  gap to work around.
- `LocaleResolver` and `SettingsLoader`, both public.

### Fixed

- Czech and German rendered `„…”`, the Polish pair, instead of `„…“`. The
  setting that produced it was the only one available to a consumer, so every
  project carrying it was wrong the same way.
- A consumer with a flat (single-language) settings file had no way to
  override just one language without it applying to every language — the
  settings file predated the per-language table entirely. The `languages:`
  shape above closes this.
- Croatian rendered `„…“`, the Czech/German pair, instead of `„…”`. Fixed
  against pravopis.hr (Institut za hrvatski jezik i jezikoslovlje) rule 8.16;
  nested quotes corrected from a low-9 variant to `‘…’` per rule 8.17.
- `en` mixed American dashes (`set_smart_dashes_style: "traditionalUS"`) with
  British hyphenation (`set_diacritic_language: "en-GB"`). `en` now commits to
  American throughout; a new `en-GB` table carries the British dash
  convention (spaced en-dash) on top of the shared quote/ordinal settings.
- Swiss German had no table of its own and silently fell back to the `de`
  pair (`„…“`), which Swiss orthography does not use. Added `de-CH`
  (`«…»`, nested `‹…›`), per the Bundeskanzlei Schreibweisungen.
- A regional entry (`de-CH`, `en-GB`) replaced its base language's entry
  outright instead of layering on top of it, contradicting the documented
  "additive, merged per key" contract for `languages:`. `en-GB` lost `en`'s
  `set_smart_ordinal_suffix` this way, silently. Region now merges over base
  over global, so a regional entry only needs the keys that genuinely
  differ — `de-CH` no longer has to restate `de`'s settings it doesn't
  change.

### Upgrading from 1.2.x

- Pass a locale resolver to the constructor (`new TypographyExtension('',
  fn () => $currentLocale)`) to get per-language typesetting instead of the
  single hardcoded pair. The callable should return the locale currently
  being rendered, in either `cs_CZ` or `cs` form.
- A project settings file/array passed as the constructor's `$config`
  argument is still read and still applied on top of the bundled language
  table, exactly as before; it is simply optional now rather than required.
  If it only restates what the house policy already sets, it can go. If it
  carries a real override, keep it — and consider moving any single-language
  overrides into a `languages:` sub-map so they stop leaking onto other
  languages.

## [1.2.3] - 2026-06-01

### Security

- Raised the `twig/twig` floor to `^3.27` (alongside `^4.0`) so consumers can't resolve a version affected by [CVE-2026-46634](https://symfony.com/cve-2026-46634) — a sandbox escape via `template_from_string()`, fixed in twig 3.27.

### Changed

- Adopted the shared parisek QA tooling: `composer audit` + `composer normalize` CI gates and a PHP-CS-Fixer (`@PER-CS`) `cs` check (the codebase already matched it). Dev-only; no consumer impact.

## [1.2.2] - 2026-05-30

### Fixed

- Suppress `E_DEPRECATED` around the `mundschenk-at/php-typography` `process()`
  call. The upstream library's latest release (v6.7.0, Nov 2022) predates PHP
  8.4 and uses implicitly-nullable parameter signatures that 8.4+ deprecates;
  with `display_errors` on, those notices were written into the rendered output
  and corrupted the HTML. The suppression is scoped to the single upstream call
  and restores the previous `error_reporting()` level afterwards, so genuine
  errors are unaffected. Stopgap until php-typography ships the type-hint fix
  ([php-typography#189](https://github.com/mundschenk-at/php-typography/pull/189)).

## [1.2.0] - 2026-05-25

### Added

- PHP-array constructor overload: `new TypographyExtension([…])` accepts
  settings directly without going through the filesystem. The existing
  `string $path` overload is unchanged — backwards compatible.
- Test suite (PHPUnit 11/12) covering filter registration, smart-quote
  application, YAML config loading, array config loading, missing-file
  fallback, per-call argument override, and the `$use_defaults` flag.
- CI matrix: PHP 8.3 × Twig 3 × Symfony 7, PHP 8.4 × Twig 3 × Symfony 8,
  plus a signal-only PHP 8.4 × Twig 4 alpha job.
- PHPStan level 8 static analysis (`composer phpstan`).
- Explicit `composer.json` PHP constraint (`^8.3`) — previously the floor
  came transitively from `mundschenk-at/php-typography` and was effectively
  PHP 7.4.
- Symfony 8 support via `symfony/yaml: ^6.0 || ^7.0 || ^8.0`.
- Twig 4 forward-compat via `twig/twig: ^3.0 || ^4.0`.
- `Parisek\Twig\Tests\` autoload mapping for the test suite.
- `CHANGELOG.md` file (this one).

### Changed

- Source moved from repo root to `src/`. PSR-4 map updated; the public
  namespace `Parisek\Twig` and class `TypographyExtension` are unchanged,
  so all `use Parisek\Twig\TypographyExtension;` imports keep working.
- Coding style: strict types declared at the top of every PHP file,
  PSR-12 indentation (4 spaces), explicit type hints on all public method
  signatures (`applyTypography(string $string, array $arguments = [],
  bool $use_defaults = true): string`).
- Private helper renamed `getDefaults()` → `loadDefaults()` — it does
  filesystem I/O, not a property getter.
- Bundled `typography.yml` neutralised to a marker file; the previous
  Czech-leaning defaults moved into the README as a sample config snippet.
  The library's own `Settings(true)` defaults now apply when no
  constructor argument is supplied. Existing consumers that pass their
  own YAML path are unaffected.
- `TwigFilter` callable now uses the PHP 8.1+ first-class callable syntax
  (`$this->applyTypography(...)`) instead of the legacy
  `[$this, 'applyTypography']` array form — phpstan-friendly and
  idiomatic.

### Removed

- Dropped Twig 2 support (`twig/twig: ^2.4`). Twig 2 reached end-of-life
  in November 2022.
- Dropped Symfony 5 support (`symfony/yaml: ^5.0`). Symfony 5 reached
  end-of-life in November 2024.
- `{% typography %}` block-tag documentation removed from README. The
  block tag was never implemented in this package's code — only the
  filter form (`|typography`) ever worked. The README claim dated from
  the project's initial commit (2021).

### Fixed

- README's Usage snippet uses the Twig 3+ API (`new \Twig\Environment(…)`)
  instead of the long-removed Twig 1.x/2.x `Twig_Environment(…)` form.

## [1.1.0] - 2024-10-10

### Added

- Symfony 7 support (`symfony/yaml: ^5.0 || ^6.0 || ^7.0`).

## [1.0.0]

Initial stable release. See repo git history for early development
notes; no `CHANGELOG.md` existed before 1.2.0.
