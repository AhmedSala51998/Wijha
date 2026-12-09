<!doctype html>
<html lang="{{ ($language ?? 'ar') === 'en' ? 'en' : 'ar' }}" dir="{{ ($language ?? 'ar') === 'en' ? 'ltr' : 'rtl' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ ($language ?? 'ar') === 'en' ? 'Wijha tax invoice' : 'فاتورة وجهة الضريبية' }}</title>
<style>
@page{size:A4;margin:14mm}*{box-sizing:border-box}body{margin:0;background:#fff;color:#163b4d;font-family:Arial,Tahoma,sans-serif;font-size:14px}.customer-tax-invoice{max-width:1000px;margin:18px auto;padding:26px;border:1px solid #d4e2e8;border-radius:16px;background:#fff}.customer-tax-invoice-head{display:grid;grid-template-columns:minmax(0,1fr) 154px minmax(190px,.8fr);align-items:center;gap:18px;padding:18px;border:1px solid #d4e2e8;border-bottom:4px solid #07879a;border-radius:14px;background:#edf5f7}.customer-tax-invoice-company,.customer-tax-invoice-identifiers{display:grid;gap:7px}.customer-tax-invoice-brand{color:#087e8b;font-size:15px;font-weight:bold}.customer-tax-invoice h1{margin:0;font-size:24px;color:#123b4c}.customer-tax-invoice-head small,.customer-tax-invoice-parties p,.customer-tax-booking-facts small{color:#4a6674}.customer-tax-invoice-qrbox{width:150px;min-height:150px;display:grid;justify-items:center;align-content:center;gap:3px;padding:2px;border:1px solid #b9ced7;border-radius:12px;background:#fff;color:#123b4c}.customer-tax-invoice-qrbox img{display:block;width:142px;height:142px;object-fit:contain}.customer-tax-invoice-qrbox small{color:#123b4c;font-size:11px;font-weight:bold}.customer-tax-invoice-status{display:inline-block;width:max-content;padding:6px 11px;border:1px solid #a8dfc8;border-radius:20px;background:#eaf7f0;color:#146444;font-weight:bold}.customer-tax-parties{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:16px}.customer-tax-parties section,.customer-tax-booking{padding:16px;border:1px solid #d4e2e8;border-radius:12px;background:#f6f9fa}.customer-tax-parties h2,.customer-tax-booking h2{margin:0 0 10px;font-size:16px}.customer-tax-parties p{margin:7px 0}.customer-tax-booking{margin-top:14px}.customer-tax-booking-facts{display:grid;grid-template-columns:1fr 1fr;gap:12px}.customer-tax-booking-facts>div{display:grid;gap:5px}.customer-tax-lines{margin-top:16px;overflow:hidden;border:1px solid #cbdce3;border-radius:12px}.customer-tax-lines table{width:100%;border-collapse:collapse}.customer-tax-lines th{padding:11px 8px;background:#eaf2f5;color:#244c5e;font-size:12px;text-align:start}.customer-tax-lines td{padding:12px 8px;border-top:1px solid #d9e5e9;color:#294d5c;font-size:12px}.customer-tax-bottom{display:grid;grid-template-columns:1fr minmax(280px,.8fr);gap:18px;align-items:start;margin-top:18px}.customer-tax-totals{overflow:hidden;border:1px solid #d4e2e8;border-radius:12px}.customer-tax-totals>div{display:flex;justify-content:space-between;gap:12px;padding:12px 14px;border-bottom:1px solid #d4e2e8}.customer-tax-totals>div:last-child{border-bottom:0}.customer-tax-grand{background:#e8f3f5;color:#123b4c;font-size:16px;font-weight:bold}.customer-tax-note{color:#55717e;font-size:12px;line-height:1.7}
@media(max-width:700px){.customer-tax-invoice{padding:12px}.customer-tax-invoice-head{grid-template-columns:1fr 120px}.customer-tax-invoice-qrbox{grid-column:2;grid-row:1/3;width:120px;min-height:120px}.customer-tax-invoice-qrbox img{width:112px;height:112px}.customer-tax-parties,.customer-tax-booking-facts,.customer-tax-bottom{grid-template-columns:1fr}.customer-tax-lines{overflow-x:auto}.customer-tax-lines table{min-width:740px}}
@media print{body{background:#fff}.customer-tax-invoice{max-width:none;margin:0;border:0;padding:0}.customer-tax-invoice-head,.customer-tax-parties section,.customer-tax-booking,.customer-tax-lines,.customer-tax-totals{break-inside:avoid}}
/* mPDF does not implement CSS Grid/Flex consistently; keep the web document's content and colors in a stable print layout. */
.customer-tax-invoice-head{display:table;width:100%;table-layout:fixed;border-spacing:0;padding:14px}
.customer-tax-invoice-head>.customer-tax-invoice-company,.customer-tax-invoice-head>.customer-tax-invoice-qrbox,.customer-tax-invoice-head>.customer-tax-invoice-identifiers{display:table-cell;vertical-align:middle}
.customer-tax-invoice-head>.customer-tax-invoice-company{width:39%;padding:0 8px}
.customer-tax-invoice-head>.customer-tax-invoice-qrbox{width:154px;min-width:154px;padding:6px;text-align:center}
.customer-tax-invoice-head>.customer-tax-invoice-identifiers{width:31%;padding:0 8px}
.customer-tax-invoice-company,.customer-tax-invoice-identifiers{display:block}
.customer-tax-invoice-company>*{display:block;margin:0 0 5px}
.customer-tax-invoice-identifiers>*{display:block;margin:0 0 5px}
.customer-tax-invoice-qrbox img{width:136px;height:136px}
.customer-tax-parties{display:table;width:100%;table-layout:fixed;border-spacing:10px 0}
.customer-tax-parties section{display:table-cell;width:50%;vertical-align:top}
.customer-tax-booking-facts{display:block}
.customer-tax-booking-facts>div{display:inline-block;width:48%;vertical-align:top;margin:0 0 10px;padding:0 5px}
.customer-tax-flight-route{display:table;width:100%;table-layout:fixed;border-spacing:8px 0}
.customer-tax-flight-point{display:table-cell;width:50%;vertical-align:top}
.customer-tax-bottom{display:table;width:100%;table-layout:fixed;border-spacing:12px 0}
.customer-tax-bottom>.customer-tax-note,.customer-tax-bottom>.customer-tax-totals{display:table-cell;vertical-align:top}
.customer-tax-bottom>.customer-tax-note{width:54%}
.customer-tax-bottom>.customer-tax-totals{width:46%}
.customer-tax-totals>div{display:table;width:100%;table-layout:fixed}
.customer-tax-totals>div>span,.customer-tax-totals>div>strong{display:table-cell;vertical-align:top}
.customer-tax-totals>div>strong{text-align:left;white-space:nowrap}
html[dir="ltr"] .customer-tax-totals>div>strong{text-align:right}
html[dir="ltr"] .customer-tax-invoice-head>.customer-tax-invoice-company{text-align:left}
html[dir="ltr"] .customer-tax-invoice-head>.customer-tax-invoice-identifiers{text-align:left}
</style></head><body>
@include('site.customer-invoice.document', ['invoice' => $invoice, 'qrUrl' => $qrSvgDataUri, 'language' => $language])
</body></html>
