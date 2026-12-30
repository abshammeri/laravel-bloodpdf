<?php

namespace Tests\Feature;

use App\Services\BloodPdf;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BloodPdfServiceTest extends TestCase
{
    public function test_html_is_posted_to_the_service_when_a_url_is_set(): void
    {
        config(['bloodpdf.url' => 'http://127.0.0.1:3900']);
        Http::fake(['127.0.0.1:3900/render' => Http::response('%PDF-fake')]);

        $this->assertSame('%PDF-fake', app(BloodPdf::class)->render('<p>Hi</p>'));

        Http::assertSent(fn (Request $request) => $request['html'] === '<p>Hi</p>');
    }

    public function test_a_dropped_connection_is_retried(): void
    {
        config(['bloodpdf.url' => 'http://127.0.0.1:3900']);
        Http::fake(['*' => Http::sequence()->pushFailedConnection()->push('%PDF-fake')]);

        $this->assertSame('%PDF-fake', app(BloodPdf::class)->render('<p>Hi</p>'));
    }
}
