<?php

namespace App\Providers;

use App\Pdf\BloodPdfDriver;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelPdf\Drivers\PdfDriver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Lets you call Pdf::...->driver('bloodpdf').
        $this->app->singleton('laravel-pdf.driver.bloodpdf', BloodPdfDriver::class);

        // The package only knows its built-in names, so bind ours when it is the default.
        if (config('laravel-pdf.driver') === 'bloodpdf') {
            $this->app->singleton(PdfDriver::class, fn ($app) => $app->make('laravel-pdf.driver.bloodpdf'));
        }
    }

    public function boot(): void {}
}
