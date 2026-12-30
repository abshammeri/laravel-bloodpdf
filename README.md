# Laravel + bloodpdf

Renders a Blade view to PDF with [bloodpdf](https://github.com/ilyasakin/bloodpdf).
bloodpdf has no PHP SDK, so Laravel pipes the HTML to a small script, run by Bun, that uses the npm package.

Needs PHP 8.3+, Composer and Bun. To use Node 20+ instead, set `BLOODPDF_RUNTIME=node`.

```sh
composer install
bun install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
bun resources/pdf/server.mjs   # terminal 1
php artisan serve             # terminal 2
```

- View: http://127.0.0.1:8000/invoices/INV-0001
- Download: add `?download=1`
- CLI: `php artisan invoice:pdf INV-0001`
- Tests: `php artisan test` (no service needed)

## Long-running service (recommended)

```sh
bun resources/pdf/server.mjs      # listens on 127.0.0.1:3900
```

`.env` (already in `.env.example`): `BLOODPDF_URL=http://127.0.0.1:3900`. Leave it empty to start one Bun process per PDF instead.

- For production run `bun resources/pdf/cluster.mjs` instead (Linux): one worker per core, replaced if it exits, stops responding for 30 s, or passes 512 MB. Tune with `BLOODPDF_WORKERS`, `BLOODPDF_HANG_MS`, `BLOODPDF_MAX_MB`.
- `deploy/bloodpdf.service` keeps the cluster running under systemd (not tested here).
- After deploying or changing fonts: `sudo systemctl restart bloodpdf`.
- It has no authentication, so keep it on 127.0.0.1.

On a 4-core container (nginx + php-fpm, 8 workers, `ab` on the same machine):

| Mode | 1 request at a time | 32 at a time |
| --- | --- | --- |
| Process per PDF | ~9/s | ~15/s |
| 1 service | ~110/s | ~225/s |
| 4 services | ~100/s | ~400/s |

## spatie/laravel-pdf driver

With `LARAVEL_PDF_DRIVER=bloodpdf` in `.env`:

```php
use Spatie\LaravelPdf\Facades\Pdf;

return Pdf::view('pdf.invoice', $data)->format('a4')->margins(15, 15, 20, 15)->name('invoice.pdf');
```

Try http://127.0.0.1:8000/pdf-test (local environment only).

- Supported: `format`, `paperSize`, `margins`, `landscape`, `scale`, `tagged`, header and footer.
- `pageRanges` and `documentOutline` throw an exception.
- A CSS `@page { size }` rule overrides `format`.

## Files

| File | Role |
| --- | --- |
| `resources/pdf/server.mjs` | Long-running Bun service |
| `resources/pdf/cluster.mjs` | Starts and watches the workers |
| `resources/pdf/render.mjs` | One-shot mode: JSON on stdin, PDF on stdout |
| `resources/pdf/engine.mjs`, `fonts.json` | Engine setup and font list, shared by both |
| `app/Services/BloodPdf.php` | `render($html, $options)` |
| `app/Services/InvoicePdf.php` | Sample invoice data, page options, footer |
| `resources/views/pdf/invoice.blade.php` | Template |
| `config/bloodpdf.php` | Service URL, runtime, timeout |

Add every font you use to `resources/pdf/fonts.json`. The bundled fonts are under the SIL OFL 1.1.
