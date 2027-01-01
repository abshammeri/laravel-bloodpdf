<?php

namespace Abshammeri\LaravelBloodPdf\Tests;

use Abshammeri\LaravelBloodPdf\BloodPdfDriver;
use Abshammeri\LaravelBloodPdf\BloodPdfServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use Spatie\LaravelPdf\Drivers\PdfDriver;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfServiceProvider;

class DriverTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        // Ours first, to prove the order doesn't matter.
        return [BloodPdfServiceProvider::class, PdfServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('laravel-pdf.driver', 'bloodpdf');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Testbench's app has no node_modules; use the package's own.
        $this->app->setBasePath(dirname(__DIR__));
    }

    public function test_it_becomes_the_default_driver(): void
    {
        $this->assertInstanceOf(BloodPdfDriver::class, app(PdfDriver::class));
    }

    public function test_it_renders_a_real_pdf(): void
    {
        $pdf = base64_decode(Pdf::html('<p style="font-family: \'Noto Sans Arabic\'">مرحبا</p>')
            ->format('a5')->landscape()->margins(10, 10, 10, 10)->base64());

        $this->assertStringStartsWith('%PDF-1.7', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595.92 420]', $pdf);
        $this->assertStringContainsString('NotoSansArabic', $pdf);
    }

    public function test_it_posts_to_the_service_and_retries_a_dropped_connection(): void
    {
        config(['bloodpdf.url' => 'http://127.0.0.1:3900']);
        Http::fake(['127.0.0.1:3900/render' => Http::sequence()->pushFailedConnection()->push('%PDF-fake')]);

        $this->assertSame('%PDF-fake', base64_decode(Pdf::html('<p>Hi</p>')->base64()));

        Http::assertSent(fn (Request $request) => $request['html'] === '<p>Hi</p>');
    }

    public function test_unsupported_options_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pdf::html('<p>Hi</p>')->pageRanges('1')->base64();
    }

    public function test_warnings_from_a_process_render_are_logged(): void
    {
        Log::spy();

        Pdf::html('<img src="https://example.com/a.png">')->base64();

        Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'img source unresolved'));
    }

    public function test_warnings_from_the_service_are_logged(): void
    {
        Log::spy();
        config(['bloodpdf.url' => 'http://127.0.0.1:3900']);
        Http::fake(['*' => Http::response('%PDF-fake', 200, ['X-BloodPdf-Warnings' => rawurlencode(json_encode(['صورة missing']))])]);

        Pdf::html('<p>Hi</p>')->base64();

        Log::shouldHaveReceived('warning')->with('bloodpdf: صورة missing');
    }
}
