<?php

namespace App\Console\Commands;

use App\Services\InvoicePdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Spatie\LaravelPdf\Facades\Pdf;
use Throwable;

class BenchmarkPdf extends Command
{
    protected $signature = 'pdf:benchmark {--runs=30 : Timed renders per mode} {--save : Keep one PDF per mode}';

    protected $description = 'Time the sample invoice with bloodpdf and Browsershot, one render at a time';

    public function handle(InvoicePdf $invoice): int
    {
        $runs = max(1, (int) $this->option('runs'));
        $html = $invoice->html('INV-0001');
        $url = config('bloodpdf.url') ?: 'http://127.0.0.1:3900';

        $modes = [
            'bloodpdf (service)' => ['bloodpdf', $url],
            'bloodpdf (process per PDF)' => ['bloodpdf', null],
            'browsershot' => ['browsershot', null],
        ];

        $rows = [];

        foreach ($modes as $name => [$driver, $serviceUrl]) {
            config(['bloodpdf.url' => $serviceUrl]);

            try {
                if ($serviceUrl) {
                    Http::timeout(2)->get("{$serviceUrl}/health")->throw();
                }

                $this->render($driver, $html); // warm-up, not timed

                $times = [];

                for ($i = 0; $i < $runs; $i++) {
                    $start = hrtime(true);
                    $pdf = $this->render($driver, $html);
                    $times[] = (hrtime(true) - $start) / 1e6;
                }
            } catch (Throwable $e) {
                $this->warn("Skipped {$name}: ".strtok($e->getMessage(), "\n"));

                continue;
            }

            sort($times);

            if ($this->option('save')) {
                file_put_contents(storage_path('app/private/bench-'.str($name)->slug().'.pdf'), $pdf);
            }

            $rows[] = [
                $name,
                number_format($times[intdiv($runs, 2)], 1).' ms',
                number_format($times[(int) ceil($runs * 0.95) - 1], 1).' ms',
                number_format(strlen($pdf) / 1024).' KB',
            ];
        }

        $this->table(['Mode', 'Median', 'p95', 'PDF size'], $rows);

        return $rows === [] ? self::FAILURE : self::SUCCESS;
    }

    private function render(string $driver, string $html): string
    {
        return base64_decode(Pdf::html($html)
            ->driver($driver)
            ->format('a4')
            ->margins(15, 15, 20, 15)
            ->footerHtml('<div style="font-family: Tajawal; font-size: 9px; width: 100%; text-align: center">INV-0001</div>')
            ->base64());
    }
}
