<?php

return [
    // URL of the long-running Bun service, e.g. http://127.0.0.1:3900.
    // Leave empty to start a new process for every PDF.
    'url' => env('BLOODPDF_URL'),

    'runtime' => env('BLOODPDF_RUNTIME', 'bun'),

    'timeout' => (int) env('BLOODPDF_TIMEOUT', 30),
];
