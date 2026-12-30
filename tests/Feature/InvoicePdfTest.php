<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvoicePdfTest extends TestCase
{
    public function test_invoice_is_served_as_a_pdf(): void
    {
        $response = $this->get('/invoices/INV-0042')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="invoice-INV-0042.pdf"');

        $this->assertStringStartsWith('%PDF-1.7', $response->getContent());
    }

    public function test_invoice_can_be_downloaded(): void
    {
        $this->get('/invoices/INV-0042?download=1')
            ->assertHeader('Content-Disposition', 'attachment; filename="invoice-INV-0042.pdf"');
    }

    public function test_unsafe_invoice_numbers_are_rejected(): void
    {
        $this->get('/invoices/a%22b')->assertNotFound();
    }
}
