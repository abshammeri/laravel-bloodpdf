<?php

namespace Abshammeri\LaravelBloodPdf\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class InstallCommand extends Command
{
    protected $signature = 'bloodpdf:install {--npm : Install with npm instead of bun}';

    protected $description = 'Publish the config and install the bloodpdf JavaScript package';

    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'bloodpdf-config']);

        $command = $this->option('npm') ? ['npm', 'install'] : ['bun', 'add'];

        $result = Process::path(base_path())->timeout(300)->run([...$command, 'bloodpdf@^1.8.1']);

        if ($result->failed()) {
            $this->error(trim($result->errorOutput()) ?: "Could not run {$command[0]}.");

            return self::FAILURE;
        }

        $this->info('Installed. Set LARAVEL_PDF_DRIVER=bloodpdf in .env.');

        return self::SUCCESS;
    }
}
