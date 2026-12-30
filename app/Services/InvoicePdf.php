<?php

namespace App\Services;

class InvoicePdf
{
    public function __construct(private BloodPdf $pdf) {}

    public function html(string $number): string
    {
        // Sample data; load your own model here.
        $items = [
            ['name' => 'Design system audit', 'name_ar' => 'تدقيق نظام التصميم', 'qty' => 1, 'price' => 1200.00],
            ['name' => 'Component development', 'name_ar' => 'تطوير المكونات', 'qty' => 12, 'price' => 140.00],
            ['name' => 'Support (monthly)', 'name_ar' => 'الدعم الشهري', 'qty' => 3, 'price' => 100.00],
        ];

        return view('pdf.invoice', [
            'number' => $number,
            'date' => now(),
            'items' => $items,
            'total' => collect($items)->sum(fn (array $item) => $item['qty'] * $item['price']),
        ])->render();
    }

    public function render(string $number): string
    {
        return $this->pdf->render($this->html($number), [
            'pageSize' => 'A4',
            'margin' => ['top' => '15mm', 'right' => '15mm', 'bottom' => '20mm', 'left' => '15mm'],
            'creationDate' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            'footerTemplate' => '<div style="font-family: \'Tajawal\', \'IBM Plex Sans\'; direction: rtl; font-size: 9px; width: 100%; text-align: center; color: #6b7280">'
                .'صفحة <span class="pageNumber"></span> من <span class="totalPages"></span> · Page</div>',
        ]);
    }
}
