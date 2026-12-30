<?php

namespace Abshammeri\LaravelBloodPdf;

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

        // Run from the app root so the script finds the app's node_modules.
        return Process::path(base_path())
            ->timeout(config('bloodpdf.timeout'))
            ->input(json_encode($payload + ['fonts' => config('bloodpdf.fonts')], JSON_THROW_ON_ERROR))
            ->run([config('bloodpdf.runtime'), __DIR__.'/../resources/js/render.mjs'])
            ->throw()
            ->output();
    }
}
