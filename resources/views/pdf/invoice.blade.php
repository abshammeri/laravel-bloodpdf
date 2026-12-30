<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>فاتورة {{ $number }}</title>
    <style>
        body { font-family: 'IBM Plex Sans', 'Noto Sans Arabic'; font-size: 11pt; color: #111827; margin: 0; direction: rtl; }
        header { display: flex; justify-content: space-between; border-bottom: 2px solid #111827; padding-bottom: 8px; }
        h1 { margin: 0; font-size: 22pt; font-family: 'Tajawal', 'IBM Plex Sans'; }
        h2 { font-size: 13pt; margin: 20px 0 6px; font-family: 'Tajawal', 'IBM Plex Sans'; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 7px 6px; border-bottom: 1px solid #e5e7eb; text-align: right; }
        .num { text-align: left; }
        .ltr { direction: ltr; unicode-bidi: isolate; display: inline-block; }
        .sub { color: #6b7280; font-size: 10pt; }
        tfoot td { font-weight: 700; border-bottom: none; }
        .plex { font-family: 'IBM Plex Sans', 'Noto Sans Arabic'; }
        .amiri { font-family: 'Amiri'; font-size: 13pt; }
        .tajawal { font-family: 'Tajawal'; }
        .mono { font-family: 'IBM Plex Mono', 'Noto Sans Arabic'; }
        p { margin: 4px 0; line-height: 1.7; }
        .box { border: 1px solid #d1d5db; border-right: 4px solid #111827; padding: 8px 12px; }
    </style>
</head>
<body>
    <header>
        <h1>فاتورة Invoice</h1>
        <div><span class="mono ltr">{{ $number }}</span><br>{{ $date->format('d/m/Y') }}</div>
    </header>

    <table>
        <thead>
            <tr><th>الوصف Description</th><th class="num">الكمية</th><th class="num">السعر</th><th class="num">المبلغ</th></tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item['name_ar'] }}<div class="sub"><span class="ltr">{{ $item['name'] }}</span></div></td>
                    <td class="num">{{ $item['qty'] }}</td>
                    <td class="num"><span class="ltr">€{{ number_format($item['price'], 2) }}</span></td>
                    <td class="num"><span class="ltr">€{{ number_format($item['qty'] * $item['price'], 2) }}</span></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="3">الإجمالي Total</td><td class="num"><span class="ltr">€{{ number_format($total, 2) }}</span></td></tr>
        </tfoot>
    </table>

    <h2>اختبار الخطوط · Font test</h2>
    @foreach (['plex' => 'Plex + Noto', 'amiri' => 'Amiri', 'tajawal' => 'Tajawal', 'mono' => 'Plex Mono + Noto'] as $class => $label)
        <p class="{{ $class }}">{{ $label }}: نستخدم Laravel 13 مع bloodpdf لإنشاء ملفات PDF بسرعة، <b>وبخط عريض Bold</b> أيضاً.</p>
    @endforeach

    <h2>حالات صعبة · Edge cases</h2>
    <div class="box">
        <p>أقواس (مثل React و Vue) وعلامات ترقيم: هل يعمل؟ نعم!</p>
        <p>البريد <span class="ltr">billing@example.com</span> والهاتف <span class="ltr">+965 1234 5678</span></p>
        <p>خصم 15% على المبلغ 1,250.500 KWD بتاريخ 2026-12-30</p>
        <p>أرقام هندية: ٠١٢٣٤٥٦٧٨٩ · لام ألف: لا، لأ، لإ، لآ · تطويل: مـــرحـــبـــاً</p>
        <p class="amiri">تشكيل: العَرَبِيَّةُ لُغَةٌ جَمِيلَةٌ — بِسْمِ اللَّهِ</p>
        <p><i>Italic English</i> داخل جملة عربية، ثم <span class="mono">npm install bloodpdf</span> في المنتصف.</p>
        <p>This line starts in English ثم يكمل بالعربية and ends in English.</p>
        <p>فقرة طويلة لاختبار التفاف الأسطر: يدعم النظام اللغة العربية من اليمين إلى اليسار مع كلمات إنجليزية مثل Server-Side Rendering و WebAssembly داخل النص، ويجب أن يبقى ترتيب الكلمات صحيحاً عند الانتقال إلى السطر التالي دون أن تنعكس العبارات الإنجليزية.</p>
    </div>
</body>
</html>
