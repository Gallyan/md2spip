# Markdown to SPIP

[![CI](https://github.com/Gallyan/md2spip/actions/workflows/ci.yml/badge.svg)](https://github.com/Gallyan/md2spip/actions/workflows/ci.yml)
[![PHPStan](https://img.shields.io/badge/PHPStan-level_10-brightgreen.svg)](phpstan.neon)
[![Laravel Version](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![License: AGPL v3](https://img.shields.io/badge/License-AGPL_v3-blue.svg)](LICENSE)
[![OpenAPI 3.1](https://img.shields.io/badge/OpenAPI-3.1-6BA539?logo=openapiinitiative&logoColor=white)](https://markdown2spip.orsal.fr/openapi.json)

Real-time online converter from Markdown to SPIP syntax.

Stack: PHP 8.5, Laravel 13, Livewire 4, Tailwind CSS.

**[Live demo](https://markdown2spip.orsal.fr)**

![Desktop interface of the Markdown to SPIP converter](public/og-image.png)

## Features

- **Real-time conversion** (no "Convert" button)
- **Split-view interface**: Markdown on the left, SPIP on the right
- **One-click copy** to clipboard with visual feedback
- **Local persistence**: text saved to browser localStorage (no loss on navigation), kept 7 days after the last edit
- **Live character counter**
- **Contextual help**
- **Responsive** (mobile/desktop)
- **Theme**: light, dark or system (follows OS preference)

## Supported conversions

| Markdown | SPIP | Description |
|----------|------|-------------|
| `# Title` | `{{{Title}}}` | Main heading (h1 only) |
| `## Subtitle` | `{{Subtitle}}` | Subheadings (h2 to h6) in bold |
| `**bold**` or `__bold__` | `{{bold}}` | Bold text |
| `*italic*` or `_italic_` | `{italic}` | Italic text |
| `***bold+ita***` or `___bold+ita___` | `{{ { bold+ita } }}` | Combined bold and italic |
| `~~strike~~` | `<del>strike</del>` | Strikethrough text |
| `` `code` `` | `<code>code</code>` | Inline code |
| ` ```code``` ` on one line | `<code>code</code>` | One-line code fence |
| ` ```js ` … ` ``` ` on several lines | `<cadre>` … `</cadre>` | Code blocks (language name stripped) |
| `[link](url)` | `[link->url]` | Hyperlinks (title dropped) |
| `![alt](url)` | `[alt->url]` | Images, as a link (SPIP images are attached documents) |
| `- item`, `* item` or `+ item` | `-* item` | Bullet lists |
| `1. item` or `1) item` | `-# item` | Numbered lists |
| indented item | `-** item`, `-## item` | Nested lists, depth taken from the indentation |
| `---`, `***` or `___` | `----` | Horizontal rule |
| `\| a \| b \|` + `\|---\|---\|` | `\| {{a}} \| {{b}} \|` | Tables (header row in bold, separator row removed) |
| `> quote` | `<quote>quote</quote>` | Blockquotes; consecutive `>` lines make one `<quote>` |
| `Text[^1]` + `[^1]: note` | `Text[[note]]` | Footnotes |

**Notes:**
- Code block contents are protected and not transformed by other conversion rules.
- Code blocks may include a language name (```js, ```php, etc.) which is stripped automatically.
- The underscore `_` works like the asterisk `*` for formatting, except inside a word: `snake_case` stays as is.
- Emphasis never spans several lines, and an isolated `*` (as in `2 * 3`) is left untouched.

## API

`POST /api/convert` takes the raw Markdown as request body and answers with the SPIP text (`text/plain; charset=UTF-8`).
No authentication, no session, no cookie. Same 100,000-character limit as the page, 60 requests per minute per IP.

```bash
curl --data-binary @article.md https://markdown2spip.orsal.fr/api/convert
```

Errors come back as plain text: `400` invalid UTF-8, `413` text too long, `429` rate limit (with `Retry-After`).
API conversions are counted apart from the page ones, on `/stats`.
The OpenAPI 3.1 description is served at `/openapi.json`; the `/guide` page documents the API for visitors.

## Local installation

```bash
git clone https://github.com/Gallyan/md2spip.git
cd md2spip
composer run setup
php artisan serve
```

Customize the `LEGAL_*` variables in `.env` (editor, hosting, contact). See `.env.example`.

## Production deployment

The `.github/workflows/ci.yml` workflow runs the test suite on every push. On `main`, a green run triggers `cd.yml`, which builds the assets and ships them to the server over SSH. Required secrets and server prerequisites are documented in the comments at the top of `cd.yml`.

First-time server setup:

```bash
git clone <repo> /path/to/site
cd /path/to/site
composer install --no-dev --optimize-autoloader
cp .env.production .env
# edit APP_URL and LEGAL_* (editor, hosting, contact)
php artisan key:generate
npm ci && npm run build
php artisan optimize
```

## Tests

```bash
php artisan test
```

See the [CHANGELOG](CHANGELOG.md) for project history.

## Accessibility

- Full keyboard navigation
- ARIA support and screen readers

## Privacy

Your text is sent to the server to be converted, but it is never stored nor logged: it only lives in memory
for the duration of the request. Your browser keeps a copy in localStorage so you don't lose it on navigation, and drops it 7 days after the last edit.

The server stores anonymous aggregate counters only, with no IP address and no content: visits, conversions,
copies, a character total and API conversions, grouped by day. They are public on the `/stats` page and as JSON on `/stats.json`. IP addresses are used as
rate-limiting keys, stored in the cache only in hashed form, with counters that expire after one minute.

## License

AGPL-3.0 — see [LICENSE](LICENSE)
