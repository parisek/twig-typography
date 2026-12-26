# Twig Typography Extension

[![Packagist Version](https://img.shields.io/packagist/v/parisek/twig-typography.svg)](https://packagist.org/packages/parisek/twig-typography)
[![PHP Version](https://img.shields.io/packagist/php-v/parisek/twig-typography.svg)](https://packagist.org/packages/parisek/twig-typography)
[![Tests](https://github.com/parisek/twig-typography/actions/workflows/tests.yml/badge.svg)](https://github.com/parisek/twig-typography/actions/workflows/tests.yml)
[![License](https://img.shields.io/packagist/l/parisek/twig-typography.svg)](https://github.com/parisek/twig-typography/blob/main/LICENSE.txt)
[![Twig](https://img.shields.io/badge/Twig-3.27%2B%20%7C%204-blue.svg)](https://twig.symfony.com/)

Twig adapter for [PHP-Typography](https://github.com/mundschenk-at/php-typography) —
smart quotes, dashes, ellipses, hyphenation, widow protection, fraction
glyphs, ordinal suffixes, math symbols, CSS hooks for styling.

## Requirements

- PHP 8.3+
- Twig 3 or 4
- Symfony YAML 6, 7, or 8 (always installed as a hard dependency, parsing the bundled `typography.yml` — memoised per path, so it costs at most one parse per file no matter how many times the filter runs — plus, when the constructor receives a project `.yml` file path, that file too. The package's own settings apply on every render either way; parsing is lazy, applying is not)

## Installation

```bash
composer require parisek/twig-typography
```

## Usage

### Register on a Twig environment

```php
use Parisek\Twig\TypographyExtension;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$twig = new Environment(new FilesystemLoader('/path/to/templates'));

// House policy only — no per-language typesetting.
$twig->addExtension(new TypographyExtension());

// — or — house policy + per-language typesetting, resolved fresh on every call:
$twig->addExtension(new TypographyExtension('', fn () => $currentLocale));

// — or — layer a project settings file on top:
$twig->addExtension(new TypographyExtension(__DIR__ . '/typography.yml', fn () => $currentLocale));

// — or — layer a PHP array on top instead (no filesystem):
$twig->addExtension(new TypographyExtension([
    'set_smart_quotes' => true,
    'set_smart_dashes' => true,
], fn () => $currentLocale));
```

The second constructor argument is a locale resolver — a callable returning the
current locale as a string (`cs_CZ`, `de-CH`, a bare `cs`, …). It is invoked on
**every** `|typography` call, not cached, so a request that changes locale
mid-render (e.g. rendering two languages of the same page) always typesets each
call in the right one. Pass `null` (the default) to skip the language layer
entirely. A resolver that throws degrades to no language layer for that call
rather than breaking the render.

### In templates

```twig
{{ title|typography }}

{{ "Lorem ipsum"|typography }}

{# Override constructor defaults for one call: #}
{{ title|typography({ set_smart_dashes: false }) }}
```

The filter is `is_safe: html` — its output may contain `<sup>`, `<span class="…">`,
and similar markup, and is emitted unescaped.

### The input is escaped

`is_safe` describes the output. Twig does not escape the input of such a filter
on its own, also not with `autoescape: 'html'`. The package does it, so a
plain-text value that carries markup prints as text:

```twig
{{ title|typography }}          {# plain text: escaped, then typeset #}
{{ body|raw|typography }}       {# rich text: markup stays #}
```

`|raw` does not clean a value. Use it only for HTML that your CMS or your code
has sanitised.

- Twig applies it when it compiles a template. A direct PHP call of
  `applyTypography()` does not escape.
- It does not depend on Twig's `autoescape` option. Keep both on.
- `|raw` must come directly before `|typography`. A string literal, a
  `Twig\Markup` object and the output of an HTML-safe function or filter need
  no `|raw`.
- Do not use the filter in an attribute, with or without the option. Its output
  can hold a plain `"`. Print an attribute value without `|typography`.
- A value that already holds entities (`Q&amp;A`) is escaped twice. Decode it
  before the template, or print it with `|raw` after you sanitise it.
- Clear the compiled templates after you change the option. Twig does not
  include it in the cache key, so an old compiled template keeps the old
  behavior. For the same reason, two environments in one process must not render
  the same template with different values of the option.

### Upgrade from 1.x

1.x did not escape the input. Before you require `^2.0`:

1. Find every `|typography` on a value that holds HTML (a WYSIWYG field, a text
   with a link) and add `|raw` before it. `{{ body|raw|typography }}` prints the
   same HTML on 1.x, so you can do this step first.
2. Decode values that already hold entities.
3. Upgrade and clear the compiled templates.

A project that cannot do step 1 yet passes `escape_input: false` and keeps the
output of 1.x, with its hole:

```php
$twig->addExtension(new TypographyExtension('', fn () => $currentLocale, escape_input: false));
```

## Configuration

The package ships one bundled settings file — `typography.yml`, at the
package root — beyond the `Settings` class defaults. It carries:

- **A house policy** — top-level keys that are a house decision rather than a
  property of any one language (e.g. unit spacing on, dewidowing off,
  language-neutral smart-quote/dash defaults). Applied on every render,
  regardless of what you pass in.
- **Thirteen per-language tables**, under its `languages:` key — quote styles,
  dash conventions, single-character word spacing, and other settings that
  genuinely vary by language. Covers `cs`, `sk`, `pl`, `de`, `de-CH`, `en`,
  `en-GB`, `fr`, `ru`, `sl`, `hr`, `hu`, `tr`. Looked up from the locale resolver (see above) via
  `LocaleResolver::candidates()`, which resolves the region/script-qualified
  tag *and* the bare language, then layers them — e.g. `de_CH` merges `de-CH`
  over `de` over the global section, so `de-CH` only needs to state the keys
  that genuinely differ from `de`. An unrecognised language yields no
  language-specific overrides; the house policy's own neutral defaults still
  apply. Dutch and Portuguese are
  deliberately not included: their quote conventions are not settled enough to
  ship (mixed practice in Dutch; European vs. Brazilian Portuguese disagree) —
  see the CHANGELOG for the full rationale.

A project's own settings — passed as `$config`, either a YAML file path or a
PHP array — use the **exact same shape**: global keys at the top level, plus
an optional `languages:` map keyed by language tag. This is what makes a
single-language override possible without touching any other language:

```yaml
# typography.yml — project override, layered on top of the house policy and
# the resolved language table
set_hyphenation: true   # this project wants CSS-independent hyphenation, applies to every language

languages:
  cs:
    set_smart_quotes_primary: "doubleGuillemets"   # this project prefers «…» for Czech specifically
    # every other cs setting (secondary quotes, single-character word
    # spacing, dashes, …) still comes from the package's own cs table —
    # languages: is merged per key, not replaced wholesale
  # every other language (en, de, pl, …) is completely unaffected by the cs
  # override above
```

Every key — in your own file/array, and in the bundled table — becomes a
method call on
[PHP-Typography's `Settings` class](https://github.com/mundschenk-at/php-typography/blob/main/src/class-settings.php).
A key that doesn't match a `Settings` method (a typo, or a key from a newer
PHP-Typography version this package hasn't caught up to) is silently skipped
rather than fataling the render; `languages` itself is never passed through —
it's a document-structure key, not a setting.

The package supports PHP-Typography 6.x and 7.x. 7.0 renamed two setters, and
this package accepts either name on either major:

| 6.x name         | 7.x name           |
|------------------|--------------------|
| `set_url_wrap`   | `set_wrap_urls`    |
| `set_email_wrap` | `set_wrap_emails`  |

### Merge order

Later layers win on a per-key basis; a layer that doesn't touch a key leaves
the earlier value in place. `languages:` overrides are themselves additive
per key — an entry only needs to state what departs from the global section
above it. That extends across the language/region boundary too: for a
regional locale like `de_CH`, step 3 below resolves as its *own* two-layer
merge — `de` first, `de-CH` layered on top — before the rest of the chain
continues, so a regional entry only needs the keys that differ from its
base language.

```
1. PHP-Typography's own Settings(true) defaults
2. typography.yml (bundled)            — global section, house policy, every render
3. typography.yml (bundled) languages  — resolved from the locale resolver, base language then region
4. $config                             — your constructor argument, global section
5. $config languages                   — your constructor argument, resolved the same base-then-region way
6. |typography({ ... })                — per-call arguments
```

You do **not** need to write a settings file just to typeset one of the
thirteen covered languages — pass a locale resolver and steps 1–3 already
produce a correct result. Write your own file (or array) only when your
project departs from the house style: a different quote character, hyphenation
switched on, a language the table doesn't cover, or a one-off override that
should apply to every call rather than just one.

## What's not included

This extension exposes PHP-Typography as **one Twig filter**, `|typography`.
There's no `{% typography %}` block tag (despite earlier versions of this
README claiming one — the tag was never implemented in code). To apply
typography to a block of HTML, wrap it in an element and apply the filter
to the rendered string, or define a [Twig macro](https://twig.symfony.com/doc/3.x/tags/macro.html)
that encapsulates the pattern you want.

## License

GPL-2.0-or-later, see `LICENSE.txt`.

## Inspiration

- [Twig Extension Symfony Bundle](https://github.com/debach/typography-bundle)
- [Twig Typography Drupal Module](https://www.drupal.org/project/twig_typography)
