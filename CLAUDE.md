# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Convertisseur Markdown → SPIP en temps réel (PHP 8.5, Laravel 13, Livewire 4, Tailwind v4 via Vite), en ligne sur `markdown2spip.orsal.fr`. Aucune base de données : les seules données persistées sont les compteurs anonymes de `storage/stats/stats.json`.

## Commandes

```bash
composer run setup          # install complète, active aussi le hook .githooks/pre-commit
composer run dev            # serve + queue + pail + vite
composer check              # pint --test, PHPStan, tests (ce que lance la CI)
composer format             # pint
composer stan               # PHPStan niveau 10, bleeding edge, sur app/, tests/, routes/, config/, resources/…
php artisan test --filter=MarkdownToSpipConverterTest   # un seul test
npm run build               # obligatoire après toute modif de classes Tailwind
php artisan stats:seed --days=30 --fresh                 # fausses stats pour /stats (refusé en production)
```

Le hook pre-commit lance Pint sur les fichiers PHP indexés, puis PHPStan. Les tests tournent en SQLite mémoire et cache `array` (`phpunit.xml`). `laravel/pao` condense leur sortie : `PAO_DISABLE=1 vendor/bin/phpunit` pour la sortie complète.

## Architecture

- **Conversion** : `App\Support\MarkdownToSpipConverter::convert()`, statique et sans état. Le pipeline est fixe : `protectCode` remplace le code (blocs puis inline) par des marqueurs, `resolveFootnotes`, `convertBlocks` traite ligne par ligne les règles horizontales, tableaux et listes (avant les règles inline, pour que les puces ne passent pas pour de l'emphase), puis les regex de `RULES` sont appliquées **dans l'ordre** (emphase combinée avant gras, gras avant italique), et `strtr` restaure le code. Toute nouvelle syntaxe se teste dans `tests/Unit/MarkdownToSpipConverterTest.php` et se documente dans le tableau du README.
- **Deux points d'entrée** partagent le convertisseur et la limite `MarkdownToSpipPage::MAX_LENGTH` (100 000 caractères) :
  - `App\Livewire\MarkdownToSpipPage`, page pleine Livewire : conversion à chaque frappe (`updatedMarkdown`), rate limit par IP et par action (`allow()`), événement `rate-limited` envoyé au navigateur ;
  - `POST /api/convert` (`Api\ConvertController`) : corps et réponse en `text/plain`, erreurs 400/413/429. Le rate limit (60 req/min/IP, 429 en `text/plain`) est le limiteur nommé `api-convert` défini dans `AppServiceProvider`, posé par `throttle:api-convert`. Sa description OpenAPI est le fichier statique `public/openapi.json`, vérifié par `ConvertApiTest` : à tenir à jour avec l'API.
- **Statistiques** : `App\Support\Stats` lit et écrit `stats.json` sur le disque `stats` (`storage/stats`, hors git), compteurs par jour (enum `StatsCounter`), verrou séparé et remplacement atomique. Le composant ne compte que ce que le serveur a réellement converti (clés de session `pending_conversion`, `pending_copy_chars`), jamais une valeur envoyée par le client. Aucun texte ni aucune IP n'est écrit sur disque : c'est un engagement public du README.
- **Bilingue fr/en** : les routes de `routes/web.php` sont dupliquées, le français à la racine avec des noms nus (`home`, `guide`…), l'anglais sous `/en` avec des noms préfixés `en.`. Le middleware `setlocale:xx` fixe la locale, et `App\Support\LocaleUrls` reconstruit l'URL de l'autre langue à partir du nom de route (une requête `livewire.update` retombe sur `home`). Les textes de l'application sont dans `lang/{fr,en}/messages.php` ; les tables Markdown/SPIP affichées (modale d'aide, `/guide`) viennent de `App\Support\SyntaxReference`.
- `sitemap.xml` est servi par `SitemapController` (vue `sitemap.blade.php`), son `lastmod` vient du fichier `VERSION` écrit par le CD ; `robots.txt` est une closure de `routes/web.php`. `bootstrap/app.php` transforme en 404 les requêtes vers des modules JS/CSS Livewire inexistants, pour que n'importe qui ne puisse pas écrire des traces d'erreur dans les logs.

## Déploiement

Un push sur `main` lance la CI (`ci.yml` : Pint, PHPStan, build, tests), puis le CD (`cd.yml`). Le CD compile les assets sur GitHub, il n'y a pas de Node en production. Les changements visibles s'ajoutent à la section `[Unreleased]` de `CHANGELOG.md` (format Keep a Changelog, en anglais).

## Traductions

`lang/` ne doit pas être republié par `php artisan lang:update` : le paquet français de laravel-lang 20.2 remet de l'anglais à la place de traductions existantes.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
