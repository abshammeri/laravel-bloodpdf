<?php

use App\Http\Controllers\InvoiceController;
use App\Services\InvoicePdf;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelPdf\Facades\Pdf;

Route::redirect('/', '/invoices/INV-0001');

Route::get('/invoices/{number}', InvoiceController::class)
    ->where('number', '[A-Za-z0-9-]+')
    ->name('invoices.pdf');

// Local playground for the spatie/laravel-pdf driver.
if (app()->isLocal()) {
    Route::get('/pdf-test', fn () => Pdf::html('<p dir="rtl" style="font-family: \'IBM Plex Sans\', \'Noto Sans Arabic\'">مرحبا Laravel</p>')
        ->format('a4')
        ->margins(15, 15, 20, 15)
        ->footerHtml('<div style="font-family: \'IBM Plex Sans\'; font-size: 9px; width: 100%; text-align: center"><span class="pageNumber"></span></div>')
        ->name('test.pdf'));
}

// Load-test target: /bench/bloodpdf or /bench/browsershot
if (app()->isLocal()) {
    Route::get('/bench/{driver}', fn (InvoicePdf $invoice, string $driver) => Pdf::html($invoice->html('INV-0001'))
        ->driver($driver)
        ->format('a4')
        ->margins(15, 15, 20, 15))
        ->whereIn('driver', ['bloodpdf', 'browsershot']);
}
