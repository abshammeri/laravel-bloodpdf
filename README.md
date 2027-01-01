# laravel-bloodpdf

A [bloodpdf](https://github.com/ilyasakin/bloodpdf) driver for [spatie/laravel-pdf](https://github.com/spatie/laravel-pdf): HTML to PDF without a browser, with right-to-left and Arabic support.

This is a community package, not made by the bloodpdf or Spatie authors.

## Requirements

- PHP 8.2+, Laravel 11, 12 or 13
- bloodpdf 1.8.1 or newer (earlier versions lack security fixes). Upgrading an existing install: `bun update bloodpdf`, then restart the service.
- [Bun](https://bun.sh) (Node 20+ works for process-per-PDF mode only)

## Install

The package is not on Packagist, so add the repository first:

```sh
composer config repositories.laravel-bloodpdf vcs https://github.com/abshammeri/laravel-bloodpdf
composer require abshammeri/laravel-bloodpdf:^1.0
php artisan bloodpdf:install     # publishes config/bloodpdf.php and runs `bun add bloodpdf@^1.8.1`
```

```sh
# .env
LARAVEL_PDF_DRIVER=bloodpdf
```

## Use

```php
use Spatie\LaravelPdf\Facades\Pdf;

return Pdf::view('pdf.invoice', $data)
    ->format('a4')
    ->margins(15, 15, 20, 15)
    ->name('invoice.pdf');
```

For one PDF without changing the default, add `->driver('bloodpdf')`.

- Supported: `format`, `paperSize`, `margins`, `landscape`, `scale`, `tagged`, header and footer.
- `pageRanges` and `documentOutline` throw an exception.
- Not tested: password protection, metadata, queued PDFs.
- A CSS `@page { size }` rule overrides `format`.
- Warnings from bloodpdf, such as an image it could not load, go to your Laravel log. Not everything it drops produces one.
- No JavaScript and no network: see [the differences](#1-check-for-silent-differences-first).

## Faster: the long-running service

By default each PDF starts a new process. To load the engine and fonts once:

```sh
php artisan bloodpdf:serve --workers=1     # local
```

```sh
# .env
BLOODPDF_URL=http://127.0.0.1:3900
```

## Production (Linux)

`php artisan bloodpdf:serve` starts one worker per CPU core and replaces any that exit, stop responding for 30 s, or pass 512 MB. Keep it running with systemd (`/etc/systemd/system/bloodpdf.service`, not tested):

```ini
[Unit]
Description=bloodpdf PDF service
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/app
ExecStart=/usr/bin/php artisan bloodpdf:serve
Restart=always
RestartSec=2

[Install]
WantedBy=multi-user.target
```

```sh
sudo systemctl enable --now bloodpdf
sudo systemctl restart bloodpdf    # after each deploy or font change
```

The service has no authentication and listens on 127.0.0.1 only.

## Fonts

bloodpdf only draws with registered fonts. IBM Plex Sans, IBM Plex Mono and Noto Sans Arabic are included (SIL OFL 1.1). Add others to `config/bloodpdf.php` and restart the service:

```php
['family' => 'Tajawal', 'weight' => 400, 'path' => resource_path('fonts/Tajawal-Regular.ttf')],
```

## Settings

| `.env` key | Meaning |
| --- | --- |
| `BLOODPDF_URL` | Service address. Empty starts one process per PDF. |
| `BLOODPDF_RUNTIME` | `bun` (default) or `node`. Use a full path if PHP-FPM cannot find it. |
| `BLOODPDF_TIMEOUT` | Seconds, default 30 |
| `BLOODPDF_HANG_MS`, `BLOODPDF_MAX_MB` | Worker limits for `bloodpdf:serve` |

## Migrate from Browsershot

This assumes your app already uses `spatie/laravel-pdf` with the `browsershot` driver.

### 1. Check for silent differences first

bloodpdf is not a browser and has no network access. None of these raise an error; the content is just missing or different.

| Your template or code uses | With bloodpdf | Change to |
| --- | --- | --- |
| Remote images (`<img src="https://…">`) | Not shown | `@inlinedImage($url)` or a `data:` URI |
| `<link rel="stylesheet">`, including `@vite` and CDN links | Not loaded | Put the CSS in a `<style>` block |
| JavaScript (charts, Tailwind CDN) | Does not run | Render on the server, or use inline SVG |
| System fonts, Google Fonts | Replaced by a registered font | Register the TTF ([Fonts](#fonts)) |
| `->withBrowsershot(...)` | The closure is ignored | Replace with the options below |

To find candidates:

```sh
grep -rnE '<script|<link|@vite|src="https?:|withBrowsershot|Browsershot::|waitForReady|pageRanges' app resources/views
```

### 2. Install the package

Follow [Install](#install). Keep your default driver on Browsershot for now.

### 3. Move one document at a time

Leave the default on Browsershot and switch a single PDF:

```php
return Pdf::view('pdf.invoice', $data)
    ->driver('bloodpdf')          // the only change
    ->format('a4')
    ->name('invoice.pdf');
```

Compare it with the Browsershot version page by page: fonts, images, page breaks, header and footer.

### 4. Replace Browsershot calls

| Browsershot | bloodpdf driver |
| --- | --- |
| `Browsershot::html($html)->pdf()` | `base64_decode(Pdf::html($html)->base64())` |
| `->format('A4')`, `->landscape()`, `->scale(0.9)` | Same methods on `Pdf` |
| `->margins(15, 15, 20, 15)` | Same, on `Pdf` |
| `->showBrowserHeaderAndFooter()->footerHtml($html)` | `->footerHtml($html)` |
| `->showBackground()` | Remove it, then check backgrounds in your output |
| `->waitForReady()` | Not available: throws |
| `->pageRanges('1-2')` | Not available: throws |
| `->noSandbox()`, `->setChromePath()`, `->timeout()` | Remove; set `BLOODPDF_TIMEOUT` if needed |

### 5. Switch the default

```sh
LARAVEL_PDF_DRIVER=bloodpdf
BLOODPDF_URL=http://127.0.0.1:3900
```

Run `php artisan config:clear` (or `config:cache`), and run the service (see [Production](#production-linux)). To roll back, set `LARAVEL_PDF_DRIVER=browsershot`.

### 6. Clean up

Once nothing uses Browsershot:

```sh
composer remove spatie/browsershot
npm uninstall puppeteer
```

## Benchmark: bloodpdf vs Browsershot

Measured with the driver before it was packaged, in the example app at commit `cc93dd6`, which has the `pdf:benchmark` command.

Same one-page invoice and fonts through the same `Pdf` facade. Both outputs looked the same side by side.

4-core cloud container, PHP 8.3, Bun 1.4.5, Node 22, Browsershot 5.6.0, Chrome 159.

### One render at a time (30 runs, two passes)

| Mode | Median | p95 |
| --- | ---: | ---: |
| bloodpdf, service | 6 ms | 7–8 ms |
| bloodpdf, process per PDF | 92–93 ms | 96–99 ms |
| Browsershot | 574–581 ms | 604–619 ms |

### Under load (nginx + php-fpm with 8 workers, `ab`, two runs)

| Mode | Concurrency | PDFs/s | Median | Peak extra memory |
| --- | ---: | ---: | ---: | ---: |
| bloodpdf, 4 services | 1 | 102–112 | 9 ms | * |
| bloodpdf, 4 services | 8 | 414–424 | 18 ms | * |
| bloodpdf, process per PDF | 1 | 10.5 | 94–95 ms | ~55 MB |
| bloodpdf, process per PDF | 8 | 16.7 | 480 ms | ~290 MB |
| Browsershot | 1 | 1.7–1.8 | 550–590 ms | ~180 MB |
| Browsershot | 8 | 3.6–3.8 | 2.0–2.1 s | ~1.1 GB |

\* The four services stay loaded at about 75 MB each; load added little on top.

No requests failed. Read the numbers with this in mind:

- Browsershot ran with default settings, starting Chrome for every PDF. Reusing a running Chrome would likely be faster and was not tested.
- The closest like-for-like comparison is "process per PDF", where bloodpdf is about 4–6 times faster.
- The load tool ran on the same machine. Short tests, one small document.

## Development

```sh
composer install
bun install
composer test
```

## License

MIT, see [LICENSE](LICENSE). The bundled fonts are under the SIL OFL 1.1 (see `resources/fonts/`).
