<?php

namespace Abshammeri\LaravelBloodPdf;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
            $response = Http::timeout(config('bloodpdf.timeout'))
                ->retry(2, 200, fn ($e) => $e instanceof ConnectionException)
                ->post(rtrim($url, '/').'/render', $payload)
                ->throw();

            $this->log(json_decode(rawurldecode($response->header('X-BloodPdf-Warnings')), true) ?: []);

            return $response->body();
        }

        // Run from the app root so the script finds the app's node_modules.
        $result = Process::path(base_path())
            ->timeout(config('bloodpdf.timeout'))
            ->input(json_encode($payload + ['fonts' => config('bloodpdf.fonts')], JSON_THROW_ON_ERROR))
            ->run([config('bloodpdf.runtime'), __DIR__.'/../resources/js/render.mjs'])
            ->throw();

        preg_match_all('/^bloodpdf-warning: (.+)$/m', $result->errorOutput(), $matches);
        $this->log($matches[1]);

        return $result->output();
    }

    /** @param  array<int, string>  $warnings  Content bloodpdf could not render as asked */
    private function log(array $warnings): void
    {
        foreach ($warnings as $warning) {
            Log::warning("bloodpdf: {$warning}");
        }
    }
}
