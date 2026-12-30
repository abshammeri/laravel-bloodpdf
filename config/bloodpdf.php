<?php

use Abshammeri\LaravelBloodPdf\BloodPdf;

// The fonts shipped with the package, wherever this config file has been published to.
$fonts = dirname((new ReflectionClass(BloodPdf::class))->getFileName(), 2).'/resources/fonts';

return [
    // Address of `php artisan bloodpdf:serve`, e.g. http://127.0.0.1:3900.
    // Empty starts one process per PDF.
    'url' => env('BLOODPDF_URL'),

    // bun or node. The service (bloodpdf:serve) always needs bun.
    'runtime' => env('BLOODPDF_RUNTIME', 'bun'),

    'timeout' => (int) env('BLOODPDF_TIMEOUT', 30),

    // bloodpdf only draws with the fonts listed here. Add your own, e.g.
    // ['family' => 'Tajawal', 'weight' => 400, 'path' => resource_path('fonts/Tajawal-Regular.ttf')],
    'fonts' => [
        ['family' => 'IBM Plex Sans', 'weight' => 400, 'path' => "{$fonts}/IBMPlexSans-Regular.ttf"],
        ['family' => 'IBM Plex Sans', 'weight' => 700, 'path' => "{$fonts}/IBMPlexSans-Bold.ttf"],
        ['family' => 'IBM Plex Sans', 'weight' => 400, 'style' => 'italic', 'path' => "{$fonts}/IBMPlexSans-Italic.ttf"],
        ['family' => 'IBM Plex Mono', 'weight' => 400, 'path' => "{$fonts}/IBMPlexMono-Regular.ttf"],
        ['family' => 'Noto Sans Arabic', 'weight' => 400, 'path' => "{$fonts}/NotoSansArabic-Regular.ttf"],
        ['family' => 'Noto Sans Arabic', 'weight' => 700, 'path' => "{$fonts}/NotoSansArabic-Bold.ttf"],
    ],
];
