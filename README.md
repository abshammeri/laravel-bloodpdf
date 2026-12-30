# Laravel + bloodpdf

A Laravel 13 app with a [spatie/laravel-pdf](https://github.com/spatie/laravel-pdf) driver for [bloodpdf](https://github.com/ilyasakin/bloodpdf), an HTML-to-PDF engine that needs no browser. The sample is a right-to-left Arabic and English invoice.

## Step by step

### 1. Requirements

- PHP 8.3+ and Composer
- [Bun](https://bun.sh) (or Node 20+, see [Settings](#settings))

### 2. Install

```sh
git clone https://github.com/abshammeri/laravel-bloodpdf.git
cd laravel-bloodpdf
composer install
bun install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

### 3. Run

```sh
bun resources/pdf/server.mjs    # terminal 1: PDF service on 127.0.0.1:3900
php artisan serve               # terminal 2: Laravel
```

### 4. Try it

| URL or command | Result |
| --- | --- |
| http://127.0.0.1:8000/invoices/INV-0001 | Sample invoice (`?download=1` to download) |
| http://127.0.0.1:8000/pdf-test | One-line driver test (local environment only) |
| `php artisan invoice:pdf INV-0001` | Saves the invoice to local storage |
| `php artisan test` | Tests (no service needed) |

### 5. Use the driver

`.env` already has `LARAVEL_PDF_DRIVER=bloodpdf`.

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
- JavaScript in the page does not run.

### 6. Add fonts

bloodpdf only draws with registered fonts. Copy the TTF file to `resources/pdf/fonts/`, add it to `resources/pdf/fonts.json`, and restart the service.

```json
{"family": "Tajawal", "weight": 400, "file": "Tajawal-Regular.ttf"}
```

The bundled fonts are under the SIL OFL 1.1.

### 7. Production (Linux)

```sh
bun resources/pdf/cluster.mjs
```

One worker per CPU core, replaced if it exits, stops responding for 30 s, or passes 512 MB. To run it under systemd, edit the paths and user in `deploy/bloodpdf.service`, then:

```sh
sudo cp deploy/bloodpdf.service /etc/systemd/system/
sudo systemctl enable --now bloodpdf
sudo systemctl restart bloodpdf    # after each deploy
```

The service has no authentication: keep it on 127.0.0.1. The systemd file has not been tested.

## Migrate from Browsershot

This assumes your app already uses `spatie/laravel-pdf` with the `browsershot` driver.

### 1. Check for silent differences first

bloodpdf is not a browser and has no network access. None of these raise an error; the content is just missing or different.

| Your template or code uses | With bloodpdf | Change to |
| --- | --- | --- |
| Remote images (`<img src="https://…">`) | Not shown | `@inlinedImage($url)` or a `data:` URI |
| `<link rel="stylesheet">`, including `@vite` and CDN links | Not loaded | Put the CSS in a `<style>` block |
| JavaScript (charts, Tailwind CDN) | Does not run | Render on the server, or use inline SVG |
| System fonts, Google Fonts | Replaced by a registered font | Register the TTF ([Add fonts](#6-add-fonts)) |
| `->withBrowsershot(...)` | The closure is ignored | Replace with the options below |

To find candidates:

```sh
grep -rnE '<script|<link|@vite|src="https?:|withBrowsershot|Browsershot::|waitForReady|pageRanges' app resources/views
```

### 2. Copy the driver into your app

From this repository:

- `app/Pdf/BloodPdfDriver.php`
- `app/Services/BloodPdf.php`
- `config/bloodpdf.php`
- `resources/pdf/` (engine, service, fonts)
- `deploy/bloodpdf.service` (optional)

Add this to the `register()` method of your `AppServiceProvider`, keeping what is already there:

```php
$this->app->singleton('laravel-pdf.driver.bloodpdf', \App\Pdf\BloodPdfDriver::class);

if (config('laravel-pdf.driver') === 'bloodpdf') {
    $this->app->singleton(\Spatie\LaravelPdf\Drivers\PdfDriver::class, fn ($app) => $app->make('laravel-pdf.driver.bloodpdf'));
}
```

```sh
bun add bloodpdf
bun resources/pdf/server.mjs
```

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

Run `php artisan config:clear` (or `config:cache`), and run the service under systemd (see [Production](#7-production-linux)). To roll back, set `LARAVEL_PDF_DRIVER=browsershot`.

### 6. Clean up

Once nothing uses Browsershot:

```sh
composer remove spatie/browsershot
npm uninstall puppeteer
```

## Settings

| `.env` key | Meaning |
| --- | --- |
| `BLOODPDF_URL` | Service address. Empty starts one process per PDF. |
| `BLOODPDF_RUNTIME` | `bun` (default) or `node`, for process mode. Use a full path if PHP-FPM cannot find it. |
| `BLOODPDF_TIMEOUT` | Seconds, default 30 |
| `BLOODPDF_WORKERS`, `BLOODPDF_HANG_MS`, `BLOODPDF_MAX_MB` | Cluster tuning (environment of `cluster.mjs`) |

## Benchmark: bloodpdf vs Browsershot

Same one-page invoice and fonts through the same `Pdf` facade. Both outputs looked the same side by side.

4-core cloud container, PHP 8.3, Bun 1.4.5, Node 22, Browsershot 5.6.0, Chrome 159.

### One render at a time (`php artisan pdf:benchmark`, 30 runs, two passes)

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

### Reproduce it

Browsershot is not a dependency of this project. Install it for the benchmark:

```sh
composer require spatie/browsershot
bun add puppeteer                      # downloads Chrome if Bun runs its install script
cp resources/pdf/fonts/*.ttf ~/.fonts/ && fc-cache -f   # Linux: give Chrome the same fonts
```

If Puppeteer has no Chrome, set `LARAVEL_PDF_CHROME_PATH` in `.env`. As root you also need `LARAVEL_PDF_NO_SANDBOX=true`.

```sh
bun resources/pdf/server.mjs           # terminal 1
php artisan pdf:benchmark --runs=30    # terminal 2
```

For load testing, `/bench/bloodpdf` and `/bench/browsershot` exist in the local environment. Serve them with nginx and php-fpm (`artisan serve` handles one request at a time by default):

```sh
ab -l -n 200 -c 8 http://127.0.0.1:8001/bench/bloodpdf
```

## Files

| File | Role |
| --- | --- |
| `app/Pdf/BloodPdfDriver.php` | The laravel-pdf driver |
| `app/Providers/AppServiceProvider.php` | Registers it |
| `app/Services/BloodPdf.php` | Calls the service or starts a process |
| `app/Console/Commands/BenchmarkPdf.php` | `pdf:benchmark` |
| `resources/pdf/server.mjs`, `cluster.mjs` | Long-running service and its supervisor |
| `resources/pdf/render.mjs` | Process-per-PDF mode |
| `resources/pdf/engine.mjs`, `fonts.json` | Engine setup and fonts |
| `resources/views/pdf/invoice.blade.php` | Sample template |
