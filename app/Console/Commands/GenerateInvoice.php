<?php

namespace App\Console\Commands;

use App\Services\InvoicePdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateInvoice extends Command
{
    protected $signature = 'invoice:pdf {number=INV-0001}';

    protected $description = 'Render a sample invoice to the local disk';

    public function handle(InvoicePdf $invoice): int
    {
        $number = $this->argument('number');

        if (! preg_match('/^[A-Za-z0-9-]+$/', $number)) {
            $this->error('The invoice number may only contain letters, digits and dashes.');

            return self::FAILURE;
        }

        Storage::disk('local')->put($path = "invoices/{$number}.pdf", $invoice->render($number));

        $this->info('Saved '.Storage::disk('local')->path($path));

        return self::SUCCESS;
    }
}
