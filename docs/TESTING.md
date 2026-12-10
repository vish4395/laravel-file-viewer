# Testing

## Suites

| Suite | Where | Runs | What it covers |
|---|---|---|---|
| PHP unit and feature | `tests/Unit`, `tests/Feature` | `composer test` | 217 tests: renderer resolution for every format, streaming (ranges, ETag, 304, 416), path and disk rules, the gate on every route, signed options, events, file sources, remote URL SSRF rules (44 tests), conversion with stand-in programs, thumbnails, translations, assets |
| Static analysis | `src/`, `routes/` | `composer analyse` | PHPStan level 6 with Larastan |
| Code style | PHP | `composer lint` | Pint (`composer format` fixes) |
| TypeScript | `build/file-viewer` | `npm run check` | Type check of the first-party frontend |
| Browser | `build/browser-tests/specs` | `npx playwright test` | Every viewer opens without errors and its main controls work, in Chromium, Firefox, WebKit and an iPhone profile |
| Performance baseline | `build/browser-tests/perf.mjs` | manual | See [PERFORMANCE.md](PERFORMANCE.md) |

## Running

```bash
composer test
vendor/bin/phpunit --filter test_fluent_api     # one test or class
composer analyse
composer lint

# Browser tests: copy the fixtures into the demo, start it, run Playwright
cp tests/Browser/fixtures/* workbench/samples/
composer serve &
cd build/browser-tests && npm ci && npx playwright install && npx playwright test
```

## Notable guard tests

| Test | Protects |
|---|---|
| `AssetsTest` | Every asset a view references exists; vendored CSS has no missing or remote `url()`; PPTXjs patches are present; every pdf.js `getDocument()` passes `isEvalSupported: false` |
| `TranslationsTest` | Every shipped language has every key used in views and `viewer.js` |
| `StreamAndSecurityTest` | Traversal, hidden files, denied extensions, disk allowlist, `nosniff`, sandbox CSP |
| `RemoteSourceTest` | Private, loopback, link-local, metadata, NAT64, IPv4-mapped and numeric host forms are refused; redirects re-checked; size caps |
| `ConversionTest` | Arguments, isolation, timeouts and clean-up, using stand-in scripts for the real programs |

## Fixtures

`tests/Browser/fixtures` holds 21 small generated files that are safe to commit (no third-party content). The workbench demo reads `workbench/samples` (git-ignored) for your own files.

## CI (`.github/workflows/tests.yml`)

| Job | What |
|---|---|
| `tests` | PHPUnit on PHP 8.2–8.5 × Laravel 11–13 (valid combinations) plus prefer-lowest |
| `quality` | Pint and PHPStan |
| `frontend` | TypeScript check (`npm run check`) |
| `browser` | Playwright in Chromium, Firefox, WebKit and iPhone |
| `coverage` | PHP line coverage with PCOV (no threshold yet; set one after the first measured run) |

## Not covered by automated tests

- Real LibreOffice, FFmpeg and ImageMagick (stand-ins only); GD and `pdftoppm` were run for real
- Real S3, R2, MinIO, SFTP, FTP, Azure and GCS
- A real Outlook `.msg` file
- Real phones (touch gestures); the iPhone profile is emulated
- Screen-reader testing; accessibility follows WCAG 2.2 AA practices but has not been formally assessed
