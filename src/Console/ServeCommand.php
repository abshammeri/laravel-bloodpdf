<?php

namespace Abshammeri\LaravelBloodPdf\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\ExecutableFinder;

class ServeCommand extends Command
{
    protected $signature = 'bloodpdf:serve {--port= : Defaults to the port in BLOODPDF_URL, or 3900} {--workers= : Defaults to one per CPU core}';

    protected $description = 'Run the long-running bloodpdf service';

    public function handle(): int
    {
        $runtime = config('bloodpdf.runtime');
        $bun = str_contains(basename($runtime), 'bun') ? $runtime : 'bun';
        $bun = str_contains($bun, DIRECTORY_SEPARATOR) ? $bun : (new ExecutableFinder)->find($bun);

        if (! $bun) {
            $this->error('Bun was not found. Install it, or set BLOODPDF_RUNTIME to its full path.');

            return self::FAILURE;
        }

        $environment = array_filter([
            'BLOODPDF_FONTS' => json_encode(config('bloodpdf.fonts'), JSON_THROW_ON_ERROR),
            'BLOODPDF_PORT' => (string) ($this->option('port') ?? parse_url((string) config('bloodpdf.url'), PHP_URL_PORT) ?? 3900),
            'BLOODPDF_WORKERS' => $this->option('workers'),
        ]);

        $script = dirname(__DIR__, 2).'/resources/js/cluster.mjs';

        chdir(base_path());

        // Become the Bun process, so systemd and Ctrl+C signal it directly.
        if (function_exists('pcntl_exec')) {
            pcntl_exec($bun, [$script], $environment + getenv());
        }

        return Process::path(base_path())
            ->env($environment)
            ->forever()
            ->run([$bun, $script], fn (string $type, string $output) => $this->output->write($output))
            ->exitCode();
    }
}
