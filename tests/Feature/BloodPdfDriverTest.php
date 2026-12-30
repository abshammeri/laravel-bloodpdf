<?php

namespace Tests\Feature;

use InvalidArgumentException;
use Spatie\LaravelPdf\Facades\Pdf;
use Tests\TestCase;

class BloodPdfDriverTest extends TestCase
{
    public function test_it_renders_with_the_named_driver(): void
    {
        $pdf = base64_decode(Pdf::html('<p style="font-family: \'IBM Plex Sans\'">Hello</p>')
            ->driver('bloodpdf')
            ->format('a5')
            ->landscape()
            ->margins(10, 10, 10, 10)
            ->base64());

        $this->assertStringStartsWith('%PDF-1.7', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595.92 420]', $pdf);
    }

    public function test_unsupported_options_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Pdf::html('<p>Hi</p>')->driver('bloodpdf')->pageRanges('1')->base64();
    }
}
