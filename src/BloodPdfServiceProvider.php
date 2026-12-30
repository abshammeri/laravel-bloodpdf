<?php

namespace Abshammeri\LaravelBloodPdf;

use Abshammeri\LaravelBloodPdf\Console\InstallCommand;
use Abshammeri\LaravelBloodPdf\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelPdf\Drivers\PdfDriver;

class BloodPdfServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bloodpdf.php', 'bloodpdf');

        // Enables Pdf::...->driver('bloodpdf').
        $this->app->singleton('laravel-pdf.driver.bloodpdf', BloodPdfDriver::class);
    }

    public function boot(): void
    {
        // laravel-pdf only knows its built-in names. Binding in boot() runs after
        // its own register(), whatever order the providers load in.
        if (config('laravel-pdf.driver') === 'bloodpdf') {
            $this->app->singleton(PdfDriver::class, fn ($app) => $app->make('laravel-pdf.driver.bloodpdf'));
        }

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class, ServeCommand::class]);

            $this->publishes([__DIR__.'/../config/bloodpdf.php' => config_path('bloodpdf.php')], 'bloodpdf-config');
        }
    }
}
