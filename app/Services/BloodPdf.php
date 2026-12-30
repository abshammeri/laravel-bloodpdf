<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

class BloodPdf
{
    /**
     * @param  array<string, mixed>  $options  bloodpdf RenderOptions (pageSize, margin, footerTemplate, ...)
     * @return string Raw PDF bytes
     */
    public function render(string $html, array $options = []): string
    {
        $payload = ['html' => $html, 'options' => (object) $options];

        if ($url = config('bloodpdf.url')) {
            // Retry once if the connection drops, e.g. while a worker is being replaced.
            return Http::timeout(config('bloodpdf.timeout'))
                ->retry(2, 200, fn ($e) => $e instanceof ConnectionException)
                ->post(rtrim($url, '/').'/render', $payload)
                ->throw()
                ->body();
        }

        return Process::path(base_path())
            ->timeout(config('bloodpdf.timeout'))
            ->input(json_encode($payload, JSON_THROW_ON_ERROR))
            ->run([config('bloodpdf.runtime'), resource_path('pdf/render.mjs')])
            ->throw()
            ->output();
    }
}
