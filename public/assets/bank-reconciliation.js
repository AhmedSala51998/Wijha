(() => {
  const en = document.documentElement.lang === 'en';
  const words = en ? {
    drop: 'Drop a file here or click to choose', empty: 'No file selected',
    unsupported: 'Unsupported file type', tooLarge: 'The file exceeds 10 MB',
    previewing: 'Preparing preview…', preview: 'Preview statement',
    noPreview: 'Could not preview the file.', date: 'Date', description: 'Description',
    reference: 'Reference', amount: 'Amount', review: 'Review the data, then select “Import transactions”.'
  } : {
    drop: 'اسحب الملف هنا أو اضغط للاختيار', empty: 'لم يتم اختيار ملف',
    unsupported: 'صيغة غير مدعومة', tooLarge: 'حجم الملف أكبر من 10 ميجابايت',
    previewing: 'جارٍ تجهيز المعاينة…', preview: 'معاينة الكشف',
    noPreview: 'تعذر معاينة الملف.', date: 'التاريخ', description: 'البيان',
    reference: 'المرجع', amount: 'المبلغ', review: 'راجع البيانات ثم اضغط «استيراد الحركات».'
  };
  const serverMessages = {
    'تعذر معاينة الملف.': words.noPreview,
    'صيغة الملف غير مدعومة.': words.unsupported,
    'حجم الملف أكبر من 10 ميجابايت.': words.tooLarge
  };
  const form = document.querySelector('[data-bankrec-upload-form]');
  if (!form)
    return;
  const input = form.querySelector('[data-bankrec-file]');
  const dropzone = form.querySelector('[data-bankrec-dropzone]');
  const name = form.querySelector('[data-bankrec-file-name]');
  const meta = form.querySelector('[data-bankrec-file-meta]');
  const previewButton = form.querySelector('[data-bankrec-preview]');
  const importButton = form.querySelector('[data-bankrec-import]');
  const preview = form.querySelector('[data-bankrec-preview-box]');
  const formatBytes = size => size < 1024 * 1024
    ? Math.max(1, Math.round(size / 1024)) + (en ? ' KB' : ' كيلوبايت')
    : (size / (1024 * 1024)).toFixed(1) + (en ? ' MB' : ' ميجابايت');
  const clearPreview = () => {
    preview.hidden = true;
    preview.replaceChildren();
    importButton.disabled = true;
  };
  const setFile = file => {
    clearPreview();
    if (!file) {
      name.textContent = words.drop;
      meta.textContent = words.empty;
      previewButton.disabled = true;
      dropzone.classList.remove('has-file');
      return;
    }
    const ext = file.name.split('.').pop().toLowerCase();
    if (!['csv', 'xlsx'].includes(ext) || file.size > 10 * 1024 * 1024) {
      name.textContent = file.name;
      meta.textContent = ext !== 'csv' && ext !== 'xlsx' ? words.unsupported : words.tooLarge;
      previewButton.disabled = true;
      dropzone.classList.add('has-file', 'is-invalid');
      return;
    }
    name.textContent = file.name;
    meta.textContent = `${ext.toUpperCase()} · ${formatBytes(file.size)}`;
    previewButton.disabled = false;
    dropzone.classList.add('has-file');
    dropzone.classList.remove('is-invalid');
  };
  input.addEventListener('change', () => setFile(input.files[0]));
  ['dragenter', 'dragover'].forEach(eventName => dropzone.addEventListener(eventName, event => {
    event.preventDefault();
    dropzone.classList.add('is-dragging');
  }));
  ['dragleave', 'drop'].forEach(eventName => dropzone.addEventListener(eventName, event => {
    event.preventDefault();
    dropzone.classList.remove('is-dragging');
  }));
  dropzone.addEventListener('drop', event => {
    const file = event.dataTransfer?.files?.[0];
    if (!file)
      return;
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
    setFile(file);
  });
  previewButton.addEventListener('click', async () => {
    if (!input.files[0])
      return;
    previewButton.disabled = true;
    previewButton.textContent = words.previewing;
    clearPreview();
    try {
      const data = new FormData(form);
      data.set('action', 'accounting_bankrec_preview');
      const response = await fetch(window.location.pathname, {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json'
        }
      });
      const result = await response.json();
      if (!response.ok || !result.ok)
        throw new Error(serverMessages[result.message] || result.message || words.noPreview);
      const title = document.createElement('div');
      title.className = 'bankrec-preview-title';
      const label = document.createElement('strong');
      label.textContent = (en ? 'Preview ' : 'معاينة ') + result.name;
      const summary = document.createElement('span');
      summary.textContent = en ? result.count + ' transactions · ' + formatBytes(result.size)
        : result.count + ' حركة · ' + formatBytes(result.size);
      title.append(label, summary);
      const tableWrap = document.createElement('div');
      tableWrap.className = 'bankrec-preview-table-wrap';
      const table = document.createElement('table');
      const headers = [words.date, words.description, words.reference, words.amount];
      const head = table.createTHead().insertRow();
      headers.forEach(value => {
        const cell = document.createElement('th');
        cell.textContent = value;
        head.append(cell);
      });
      const body = table.createTBody();
      result.rows.forEach(row => {
        const tr = body.insertRow();
        row.forEach(value => {
          const td = tr.insertCell();
          td.textContent = value == null ? '—' : String(value);
        });
      });
      tableWrap.append(table);
      const foot = document.createElement('small');
      foot.textContent = result.count > result.rows.length
        ? en
          ? 'Showing the first ' + result.rows.length + ' transactions. ' + result.count
            + ' transactions will be imported after confirmation.'
          : 'تظهر أول ' + result.rows.length + ' حركات فقط. سيتم استيراد ' + result.count + ' حركة عند التأكيد.'
        : words.review;
      preview.append(title, tableWrap, foot);
      preview.hidden = false;
      importButton.disabled = false;
    } catch (error) {
      const message = document.createElement('p');
      message.className = 'bankrec-preview-error';
      message.textContent = error.message || words.noPreview;
      preview.append(message);
      preview.hidden = false;
    } finally {
      previewButton.textContent = words.preview;
      previewButton.disabled = !input.files[0];
    }
  });
})();
