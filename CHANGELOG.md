# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- Numbered lists (`1.` → `-#`), `*` and `+` bullets, nested lists (`-**`, `-##`), horizontal rules (`---` → `----`) and tables (header row in bold, separator row removed)
- Images become a link to the image, and link titles are dropped
- Autolinks (`<https://…>` → `[->https://…]`)
- Guide page (`/guide`, `/en/guide`): use cases, every converted syntax with a worked example, limits, privacy, FAQ; linked from the footer and the help modal, listed in the sitemap
- Clearing the text can be undone for 8 seconds
- "Try an example" button and a note that the server does not keep the text, in the empty output pane
- Copy shortcut `Alt+Shift+C`; the output pane can be focused and scrolled with the keyboard
- A "Converting…" hint while a conversion is in flight and an "Offline" hint when the connection drops
- `/?example` opens the converter with the guide's example loaded; an existing draft can be restored from the undo bar
- Guide: copy buttons on the SPIP example and the `curl` command, a "Try this example" link, a closing "Convert a text" button, the API error responses (400, 413, 429), a skip link, and a collapsible table of contents on mobile
- Footer link back to the converter on every page but the converter itself
- Footer marks the current page and gives its links a focus ring and larger touch targets on mobile
- `/stats.json` serves the public counters (start date, totals, every recorded day)
- Stats page: 7, 30 or 90 day period, a day-by-day figures table, a tooltip per day, and links to what is stored and to the counter code

### Changed

- The `FAQPage` structured data moves from the home page to the guide, where the FAQ is visible
- The help modal title is an `h2`, which keeps the heading order
- API responses carry the `X-RateLimit-Limit` and `X-RateLimit-Remaining` headers
- The `HowTo` structured data is removed, Google no longer shows this rich result; `WebSite` gets an `alternateName` and pages an `og:site_name`
- Errors (text too long, conversion paused) show as an alert above the output instead of replacing it; the last result stays visible, dimmed, and cannot be copied while the error shows
- The Copy button has a visible label and reports a failed copy, selecting the text instead
- The character counter reads "/ 100 000 caractères", counts like the server and turns amber at 90 %
- Screen readers hear one "Conversion up to date" status after a pause instead of the whole output on every keystroke
- The help modal traps focus, has a translucent backdrop, follows the light and dark palettes and states the heading and image limits
- Larger touch targets for the header controls, clear and copy buttons; stronger contrast for the placeholder and feedback colours
- The theme button tells which theme comes next; the layout uses the dynamic viewport height on mobile
- The footer no longer lists the author's job title and expertise, and the `Person` structured data drops `jobTitle` and `knowsAbout` accordingly
- Fenced code blocks on several lines become a SPIP `<cadre>` instead of `<code>`
- Consecutive `>` lines make a single `<quote>` instead of one per line
- The guide's syntax table is grouped by family and lists every accepted variant (`__bold__`, `+ item`, `1) item`…), each one checked against the converter by a test
- The FAQ comes first with "What is SPIP?", states the anonymous counters as on the privacy section, and takes the length limit from the code; the guide calls the counted characters "characters copied", like the stats page
- Guide prose is capped at 68 characters a line; FAQ answers lose their green rule; the mobile table of contents button is a labelled neutral chip
- Stats page: each counter states what it counts and since when; the chart becomes one bar chart per counter with readable axes on mobile and today's bar marked as unfinished; API conversions are attached to the conversions tile; exact figures instead of `705.5k`; the page follows the reading-page width and spacing
- The legal notice is a single document: publisher and publication director, host, data, rights (with the CNIL), named cookies, free software and liability. It shares its privacy text with the guide, explains the hashed IP used for rate limiting, the truncated IP kept one year in the access logs and what the browser keeps, and shows a fixed update date

### Fixed

- Emphasis no longer spans several lines, underscores inside a word (`snake_case`) and isolated asterisks (`2 * 3`) are no longer read as italics
- `![alt](url)` no longer produces a broken `![alt->url]`
- Structured data strings are JSON-encoded, so apostrophes no longer show up as `&#039;` entities
- The legal notice no longer claims there is no traffic analysis or personal data, and its update date no longer changes on every visit
- A footnote definition no longer leaves blank lines at the end of the output
- The guide's table of contents marks the section clicked, including the last one, and the first section on load
- The statistics chart no longer repeats value-axis labels (`0, 0, 1, 1, 1`) when counts are small: ticks use a whole 1, 2 or 5 step
- `/contact` answers 404 when no contact address is configured, instead of an empty `mailto:` link, and the legal notice no longer falls back to the mail sender address

### Security

- Usage counters count one copy and one conversion per conversion the server actually performed, for the length it converted; the Livewire actions no longer trust values sent by the browser
- Requests for a host other than the one in `APP_URL` are refused in production, so the sitemap, `robots.txt`, canonical and Open Graph URLs can no longer carry a foreign host
- Deployment only runs after a push to this repository's `main`, or manually; a fork pull request can no longer trigger it
- Both workflows run with a read-only `GITHUB_TOKEN`, and the deploy job runs in a `production` environment
- JSON-LD values are encoded with the `JSON_HEX_*` flags, so no value can close the script block
- A long line of unclosed `**`, `__`, `***`, `___` or `~~` markers no longer takes seconds of CPU to convert: each opener stops at the next marker instead of scanning the rest of the line
- Requests for a Livewire JS or CSS component module return a 404 instead of logging a stack trace on each call
- `.gitignore` covers every `.env.*` file and key material (`*.key`, `*.pem`, `*.p12`)

### Changed

- New assets are uploaded to `public/build.new` and swapped in once the site is in maintenance: the live site no longer runs without a Vite manifest during a deploy
- The stats file is written to a temporary file then renamed, under a separate lock: `/stats` no longer reads a truncated file, and an interrupted write no longer erases the history
- The session is counted after the size and rate-limit checks
- `Permissions-Policy` restricts fullscreen to the site itself
- The cache store defaults to `file`, and the unused local disk no longer registers the `/storage/{path}` routes
- PHP 8.5 is now the minimum version; CI runs Pint and PHPStan in a single job and no longer tests against PHP 8.4

### Fixed

- The browser draft is also dropped when its timestamp is unreadable
- The legal page only links the social website when it is an http(s) URL
- The pre-commit hook handles file names containing spaces

## [1.3.1] - 2026-09-16

### Changed

- License changed from GPL-3.0-only to AGPL-3.0-or-later
- Laravel 13.31 required as a minimum, for its security fixes
- Stack updated to Laravel 13.32, PHPUnit 13.3.4, Symfony 8.1.7

## [1.3.0] - 2026-09-15

### Added

- Console banner with a link to the author's site
- The draft kept in the browser is dropped 7 days after the last edit

### Changed

- The draft restored from localStorage is converted immediately, instead of waiting for the next keystroke
- Conversion rules declared in a single table, each preceded by a comment showing the Markdown input and the SPIP output
- Rate-limit checks factored into a single helper in the Livewire component; the help modal example words now come from the translation files
- Stack updated to Laravel 13.31, Livewire 4.4.5, PHPUnit 13.3.3, Vite 8.3, TailwindCSS 4.3
- `humans.txt` points to the current domain and lists the current stack

### Removed

- `axios` and `alpinejs` npm packages, never imported by the front-end (Alpine ships with Livewire); the JavaScript bundle drops from 52 KB to 2 KB
- Sample application key in `.env.example`

## [1.2.0] - 2026-08-20

### Added

- System theme option following the OS preference, now the default (light and dark remain selectable)
- Favicon

### Changed

- CI/CD split into two workflows: `ci.yml` runs the test suite, `cd.yml` deploys after a green run on `main`
- Numbers are formatted by `Number::format()` following the application locale, replacing hand-written
  separators; French thousands now use a narrow no-break space (U+202F)
- Stats reading and writing extracted into `App\Support\Stats`, giving a single typed access point and
  removing the decoding logic duplicated across the controller, the command and the Livewire component
- Static analysis raised from PHPStan level 8 to level 10
- CI now tests against both PHP 8.4 and 8.5
- `.env.production` renamed to `.env.production.example`
- Stack updated to Laravel 13.26, Livewire 4.4, Guzzle 8, PHPUnit 13.3, Vite 8.2, TailwindCSS 4.3
- `actions/checkout` and `actions/setup-node` bumped to v7

### Removed

- Dependabot configuration and its open pull requests; dependencies are updated manually

### Fixed

- White flash when navigating between pages
- Blank values no longer break the statistics aggregation
- The 30-day grid is only drawn once data exists
- All PHP-FPM pools are restarted after deployment, so OPcache no longer serves stale code
- Outdated claims in `README.md` and `public/llms.txt`: the deployment workflow name, the default theme,
  the PHPStan level, and the privacy wording, which stated that no data was stored server-side while
  anonymous aggregate counters are

## [1.1.0] - 2026-05-13

### Added

- Public usage statistics page (`/stats`) with KPI cards and 30-day chart (visits / conversions / copies / characters)
- `stats:seed` Artisan command to populate fake statistics for local development
- English version of the site under `/en` with language switcher, `hreflang` alternates and bilingual JSON-LD
- Enriched Schema.org `@graph`: `WebSite`, `Person`, `WebApplication`, `FAQPage`, `HowTo`, `SoftwareSourceCode`
- Dynamic `/sitemap.xml` with XSL stylesheet for human reading
- Dynamic `/robots.txt` declaring sitemap and noindex paths
- Open Graph image and Twitter Card (`summary_large_image`)
- Continuous Deployment workflow (`.github/workflows/pipeline.yml`) with SSH push to the production server after green tests
- Pre-commit Git hook running Pint and PHPStan on staged PHP files
- Skip link for keyboard navigation and focus management on the help modal
- Server-side rate limiting and validation on copy/conversion tracking endpoints
- Custom scrollbar styling supporting Firefox and Chromium-based browsers
- `prefers-reduced-motion` CSS support
- `LEGAL_*` environment variables driving the legal notice content; sections hide automatically when their variables are empty
- English `README.md` and `CHANGELOG.md`

### Changed

- Upgraded the stack to Laravel 13, Livewire 4, PHPUnit 13, Vite 8, TailwindCSS 4
- Minimum PHP version bumped to 8.4
- Legal notice page is now always present (versioned Blade), driven by `config/legal.php`; the `EXAMPLE` template variant has been removed
- Contact email redirect moved to `/contact` (formerly `/contact-email`)
- All SVG icons extracted into reusable Blade components (`x-icon.*`)
- Stats storage refactored to use Laravel's `Storage` facade on a dedicated `stats` disk, with `flock` exclusive locking to prevent concurrent write loss
- Footer made responsive on mobile (stacks vertically below `sm` breakpoint)
- Language switcher restyled with a globe icon and emerald hover state
- Character count on the stats dashboard now abbreviated with k/M/G suffixes
- Code comments, PHPDoc and tests are now in English

### Security

- Production cookies enforced as `secure`, `httponly`, `samesite=strict`
- Anti-cache headers on the contact redirect (`Cache-Control: no-store`, `X-Robots-Tag: noindex`)
- Removed `php artisan optimize` from the deploy script to avoid config cache desync (caches are rebuilt on first request under the correct PHP-FPM user)

### Fixed

- Insufficient contrast on the empty-state placeholder of the SPIP output
- Stats KPI cards layout on tablet (now aligned from `md` breakpoint)
- JSON-LD validation warnings (`codeRepository`, `programmingLanguage`, invalid `ConvertAction` type)

## [1.0.0] - 2026-01-14

First stable release of the Markdown to SPIP converter.

### Markdown to SPIP conversion

- H1 headings (`# Title` → `{{{Title}}}`)
- H2-H6 subheadings (`## Subtitle` → `{{Subtitle}}`)
- Bold (`**bold**` → `{{bold}}`)
- Italic (`*italic*` → `{italic}`)
- Combined bold and italic (`***text***` → `{{{text}}}`)
- Strikethrough (`~~strike~~` → `<del>strike</del>`)
- Inline code and code blocks
- Links (`[text](url)` → `[text->url]`)
- Bullet lists (`- item` → `-* item`)
- Blockquotes (`> quote` → `<quote>quote</quote>`)
- Footnotes (`Text[^1]` + `[^1]: note` → `Text[[note]]`)

### User interface

- Two-column interface with real-time conversion
- One-click copy to clipboard
- Character counter
- Dark mode by default
- Automatic saving in the browser
- Help modal

### Accessibility

- Full ARIA support
- Keyboard navigation
- Screen reader compatibility

### SEO

- Schema.org structured data

### Privacy

- No data stored server-side

[1.3.1]: https://github.com/Gallyan/md2spip/compare/v1.3.0...v1.3.1
[1.3.0]: https://github.com/Gallyan/md2spip/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/Gallyan/md2spip/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Gallyan/md2spip/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Gallyan/md2spip/releases/tag/v1.0.0
