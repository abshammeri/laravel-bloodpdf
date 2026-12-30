<?php

namespace App\Http\Controllers;

use App\Services\InvoicePdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    public function __invoke(Request $request, InvoicePdf $invoice, string $number): Response
    {
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($invoice->render($number), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"invoice-{$number}.pdf\"",
        ]);
    }
}
