<!doctype html>
<html lang="{{ ($language ?? 'ar') === 'en' ? 'en' : 'ar' }}" dir="{{ ($language ?? 'ar') === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="utf-8">
    <title>{{ ($language ?? 'ar') === 'en' ? 'Wijha tax invoice' : 'فاتورة وجهة الضريبية' }}</title>
    <style>
        /* Mirrors the customer invoice page styles; table layout is the print-engine fallback only. */
        @page{size:A4 portrait;margin:9mm}
        *{box-sizing:border-box}
        body{margin:0;background:#fff;color:#173b4c;font-family:dejavusans,Arial,Tahoma,sans-serif;font-size:10pt}
        .customer-tax-invoice{width:100%;max-width:1000px;margin:0 auto;padding:22px;border:1px solid #d4e2e8;border-radius:18px;background:#fff;color:#173b4c}
        .customer-tax-invoice-head{display:table;width:100%;table-layout:fixed;padding:18px;border:1px solid #d4e2e8;border-bottom:4px solid #07879a;border-radius:14px;background:#edf5f7;color:#123b4c}
        .customer-tax-invoice-company,.customer-tax-invoice-identifiers{display:table-cell;vertical-align:middle;color:#123b4c}
        .customer-tax-invoice-head>.customer-tax-invoice-company{width:39%;padding:0 8px}
        .customer-tax-invoice-head>.customer-tax-invoice-qrbox{display:table-cell;width:154px;min-width:154px;padding:5px;border:1px solid #a9c4ce;border-radius:12px;background:#fff;color:#123b4c;text-align:center;vertical-align:middle}
        .customer-tax-invoice-head>.customer-tax-invoice-identifiers{width:31%;padding:0 8px}
        .customer-tax-invoice-company>* ,.customer-tax-invoice-identifiers>*{display:block;margin:0 0 6px}
        .customer-tax-invoice-brand{color:#087e8b;font-size:12pt;font-weight:900}
        .customer-tax-invoice h1{margin:0;color:#123b4c;font-size:18pt}
        .customer-tax-invoice-head small,.customer-tax-parties p,.customer-tax-booking-facts small{color:#4a6674;font-size:9pt}
        .customer-tax-invoice-qrbox img{display:block;width:132px;height:132px;margin:0 auto 4px;border-radius:5px;background:#fff}
        .customer-tax-invoice-qr-caption{display:block;padding:5px 4px;border-radius:6px;background:#e8f2f5;color:#123b4c;font-size:8pt;font-weight:800;line-height:1.4;text-align:center}
        .customer-tax-invoice-status{display:inline-block;width:auto;padding:6px 11px;border:1px solid #a8dfc8;border-radius:20px;background:#eaf7f0;color:#146444;font-weight:800;text-align:center}
        .customer-tax-parties{display:table;width:100%;table-layout:fixed;margin-top:16px;border-spacing:14px 0}
        .customer-tax-parties section{display:table-cell;width:50%;padding:16px;border:1px solid #d4e2e8;border-radius:12px;background:#f6f9fa;color:#173b4c;vertical-align:top}
        .customer-tax-parties h2,.customer-tax-booking h2{margin:0 0 7px;color:#123b4c;font-size:12pt}
        .customer-tax-parties strong,.customer-tax-booking strong{color:#173b4c}
        .customer-tax-parties p{margin:5px 0}
        .customer-tax-booking{margin-top:14px;padding:16px;border:1px solid #d4e2e8;border-radius:12px;background:#f6f9fa;color:#173b4c}
        .customer-tax-booking-facts{display:table;width:100%;table-layout:fixed}
        .customer-tax-booking-facts>div{display:inline-block;width:48%;margin:0 0 12px;padding:0 5px;vertical-align:top}
        .customer-tax-booking-facts small,.customer-tax-booking-facts strong{display:block;margin-bottom:4px}
        html body .customer-tax-flight-legs{display:block;margin-top:12px}
        html body .customer-tax-flight-leg{margin-top:9px;padding:12px;border:1px solid #d4e2e8;border-radius:10px;background:#fff;page-break-inside:avoid}
        html body .customer-tax-flight-leg h3{margin:0 0 8px;color:#123b4c;font-size:11pt}
        html body .customer-tax-flight-route{display:table;width:100%;table-layout:fixed;border-spacing:10px 0}
        html body .customer-tax-flight-point{display:table-cell;width:50%;vertical-align:top}
        html body .customer-tax-flight-point>*{display:block;margin-bottom:4px}
        html body .customer-tax-flight-point small,html body .customer-tax-flight-terminal{color:#4a6674;font-size:9pt}
        .customer-tax-lines{margin-top:16px;overflow:hidden;border:1px solid #cadbe2;border-radius:12px}
        .customer-tax-lines table{width:100%;border-collapse:collapse;table-layout:fixed}
        .customer-tax-lines th{padding:11px 8px;background:#eaf2f5;color:#244c5e;font-size:8pt;text-align:{{ ($language ?? 'ar') === 'en' ? 'left' : 'right' }};line-height:1.35}
        .customer-tax-lines td{padding:12px 8px;border-top:1px solid #d9e5e9;background:#fff;color:#294d5c;font-size:8pt;line-height:1.4;overflow-wrap:anywhere}
        .customer-tax-lines th:first-child,.customer-tax-lines td:first-child{width:5%}
        .customer-tax-lines th:nth-child(2),.customer-tax-lines td:nth-child(2){width:25%}
        .customer-tax-lines th:nth-child(3),.customer-tax-lines td:nth-child(3){width:8%}
        .customer-tax-lines th:nth-child(4),.customer-tax-lines td:nth-child(4){width:15%}
        .customer-tax-lines th:nth-child(5),.customer-tax-lines td:nth-child(5){width:15%}
        .customer-tax-lines th:nth-child(6),.customer-tax-lines td:nth-child(6){width:12%}
        .customer-tax-lines th:nth-child(7),.customer-tax-lines td:nth-child(7){width:20%}
        .customer-tax-bottom{display:table;width:100%;table-layout:fixed;margin-top:16px;border-spacing:18px 0}
        .customer-tax-bottom>.customer-tax-note,.customer-tax-bottom>.customer-tax-totals{display:table-cell;vertical-align:top}
        .customer-tax-bottom>.customer-tax-note{width:55%;padding:0;color:#55717e;font-size:9pt;line-height:1.7}
        .customer-tax-bottom>.customer-tax-totals{width:45%;overflow:hidden;border:1px solid #d4e2e8;border-radius:12px;background:#fff}
        .customer-tax-totals>div{display:table;width:100%;table-layout:fixed;padding:12px 14px;border-bottom:1px solid #d4e2e8;color:#173b4c}
        .customer-tax-totals>div:last-child{border-bottom:0}
        .customer-tax-totals>div>span,.customer-tax-totals>div>strong{display:table-cell;width:50%;vertical-align:top}
        .customer-tax-totals>div>strong{white-space:nowrap;text-align:{{ ($language ?? 'ar') === 'en' ? 'right' : 'left' }}}
        .customer-tax-totals .customer-tax-grand{background:#e8f3f5;color:#123b4c;font-size:12pt;font-weight:900}
        .customer-tax-grand>strong{font-size:11pt}
        .customer-tax-invoice,.customer-tax-invoice-head,.customer-tax-parties section,.customer-tax-booking,.customer-tax-lines,.customer-tax-totals{page-break-inside:avoid}
    </style>
</head>
<body>
    @include('site.customer-invoice.document', ['invoice' => $invoice, 'qrUrl' => $qrSvgDataUri, 'language' => $language])
</body>
</html>
