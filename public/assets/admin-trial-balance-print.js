(() => {
    const openTrialBalancePrint = (button) => {
        const box = button.closest('.box');
        const title = box?.querySelector('.accounting-box-heading h2')?.textContent.trim();
        const sourceTable = box?.querySelector('.accounting-table table');
        if (!title || !sourceTable) return;

        const printWindow = window.open('', '_blank', 'width=1200,height=850');
        if (!printWindow) {
            window.alert(document.documentElement.lang === 'en'
                ? 'Allow pop-ups to print the trial balance.'
                : 'اسمح بالنوافذ المنبثقة لطباعة ميزان المراجعة.');
            return;
        }

        const lang = document.documentElement.lang === 'en' ? 'en' : 'ar';
        const dir = lang === 'en' ? 'ltr' : 'rtl';
        const doc = printWindow.document;
        doc.open();
        doc.write(`<!doctype html><html lang="${lang}" dir="${dir}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title></title><style>
            @page{size:A4 landscape;margin:12mm}
            *{box-sizing:border-box}
            html,body{margin:0;background:#fff;color:#203447;font-family:Arial,"Tajawal",sans-serif}
            body{font-size:10pt;line-height:1.5}
            h1{margin:0 0 7mm;padding:0 0 4mm;border-bottom:1px solid #cbd8df;font-size:18pt;font-weight:700}
            table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:9.5pt}
            thead{display:table-header-group}
            tr{break-inside:avoid;page-break-inside:avoid}
            th,td{padding:2.2mm 1.4mm;border:1px solid #cbd8df;text-align:center;vertical-align:middle;overflow-wrap:anywhere}
            th{background:#eaf2f6;font-weight:700}
            tbody tr:nth-child(even){background:#f7fafb}
            @media print{html,body{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
        </style></head><body><h1></h1><main></main></body></html>`);
        doc.close();

        doc.querySelector('h1').textContent = title;
        doc.querySelector('main').appendChild(sourceTable.cloneNode(true));
        printWindow.addEventListener('afterprint', () => printWindow.close(), { once: true });
        window.setTimeout(() => {
            printWindow.focus();
            printWindow.print();
        }, 250);
    };

    document.addEventListener('click', (event) => {
        const target = event.target;
        const button = target instanceof Element ? target.closest('.accounting-trial-print') : null;
        if (!button) return;
        event.preventDefault();
        openTrialBalancePrint(button);
    });
})();
