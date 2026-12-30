<?php

namespace App\Pdf;

use App\Services\BloodPdf;
use InvalidArgumentException;
use RuntimeException;
use Spatie\LaravelPdf\Drivers\PdfDriver;
use Spatie\LaravelPdf\Enums\Orientation;
use Spatie\LaravelPdf\PdfOptions;

/** spatie/laravel-pdf driver that renders with bloodpdf. */
class BloodPdfDriver implements PdfDriver
{
    public function __construct(private BloodPdf $bloodPdf) {}

    public function generatePdf(string $html, ?string $headerHtml, ?string $footerHtml, PdfOptions $options): string
    {
        return $this->bloodPdf->render($html, $this->options($headerHtml, $footerHtml, $options));
    }

    public function savePdf(string $html, ?string $headerHtml, ?string $footerHtml, PdfOptions $options, string $path): void
    {
        if (file_put_contents($path, $this->generatePdf($html, $headerHtml, $footerHtml, $options)) === false) {
            throw new RuntimeException("Could not write the PDF to {$path}");
        }
    }

    /** @return array<string, mixed> */
    private function options(?string $headerHtml, ?string $footerHtml, PdfOptions $options): array
    {
        // Fail loudly rather than return a PDF that ignores what was asked for.
        if ($options->pageRanges !== null || $options->documentOutline) {
            throw new InvalidArgumentException('The bloodpdf driver does not support pageRanges() or documentOutline().');
        }

        $size = $options->paperSize;
        $margins = $options->margins;

        return array_filter([
            'pageSize' => $size
                ? ['width' => $size['width'].$size['unit'], 'height' => $size['height'].$size['unit']]
                : $options->format,
            'margin' => $margins ? [
                'top' => $margins['top'].$margins['unit'],
                'right' => $margins['right'].$margins['unit'],
                'bottom' => $margins['bottom'].$margins['unit'],
                'left' => $margins['left'].$margins['unit'],
            ] : null,
            'landscape' => $options->orientation === Orientation::Landscape->value,
            'scale' => $options->scale,
            'tagged' => $options->tagged,
            'headerTemplate' => $headerHtml,
            'footerTemplate' => $footerHtml,
        ], fn ($value) => $value !== null && $value !== false);
    }
}
