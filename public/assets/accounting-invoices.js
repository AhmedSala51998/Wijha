(() => {
  const en = document.documentElement.lang === 'en';
  const form = document.querySelector('[data-invoice-form]');
  if (!form)
    return;
  const lines = form.querySelector('[data-invoice-lines]');
  const template = form.querySelector('[data-invoice-line-template]');
  const addButton = form.querySelector('[data-add-invoice-line]');
  const vatRate = Number(form.dataset.vatRate || 15);
  const type = form.querySelector('[data-invoice-type]');
  const booking = form.querySelector('[data-booking-select]');
  const party = form.querySelector('[name="counterparty_name"]');
  const categoryWrap = form.querySelector('[data-sales-category]');
  const bookingWrap = form.querySelector('[data-sales-booking]');
  const supplierWrap = form.querySelector('[data-sales-supplier]');
  const supplier = form.querySelector('[data-supplier-input]');
  const supplierWarning = form.querySelector('[data-supplier-warning]');
  const supplierWarningText = supplierWarning?.querySelector('[data-supplier-warning-text]');
  const openSupplierButton = supplierWarning?.querySelector('[data-open-supplier-modal]');
  const supplierModal = document.querySelector('[data-supplier-modal]');
  let supplierSaveController = null;
  let supplierSaving = false;
  // The admin main area clips overflow; keep the fixed dialog at body level so it can cover the page.
  if (supplierModal && supplierModal.parentElement !== document.body)
    document.body.append(supplierModal);
  let supplierRuleForm = supplierModal?.querySelector('[data-supplier-rule-form]');
  if (supplierModal) {
    supplierModal.querySelectorAll('[data-close-supplier-modal]').forEach(button => {
      button.type = 'button';
      button.removeAttribute('form');
      button.removeAttribute('formmethod');
      button.removeAttribute('onclick');
      button.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();
        closeSupplierModal();
      });
    });
    supplierModal.addEventListener('close', () => {
      if (supplierSaveController) {
        try { supplierSaveController.abort(); } catch (_error) {}
        supplierSaveController = null;
      }
      supplierSaving = false;
      try { window.wijhaLoading?.reset?.(); } catch (_error) {}
      if (ruleSaveButton) {
        ruleSaveButton.disabled = false;
        ruleSaveButton.removeAttribute('aria-busy');
        ruleSaveButton.textContent = en ? 'Save supplier and rate' : 'حفظ وإضافة المورد';
      }
    });
  }
  const ruleKindDisplay = supplierModal?.querySelector('[data-rule-kind-display]');
  const ruleKindValue = supplierModal?.querySelector('[data-rule-kind-value]');
  const ruleBookingId = supplierModal?.querySelector('[data-rule-booking-id]');
  const ruleSupplierName = supplierModal?.querySelector('[data-rule-supplier-name]');
  const rulePercent = supplierModal?.querySelector('[data-rule-percent]');
  const ruleError = supplierModal?.querySelector('[data-rule-error]');
  const ruleErrorMessage = ruleError?.querySelector('[data-rule-error-message]');
  const ruleErrorTitle = ruleError?.querySelector('[data-rule-error-title]');
  const ruleSaveButton = supplierModal?.querySelector('[data-save-supplier-rule]');
  const ruleTitle = supplierModal?.querySelector('[data-supplier-modal-title]');
  const ruleSubtitle = supplierModal?.querySelector('[data-supplier-modal-subtitle]');
  // Bind Save directly to the actual control so other click handlers cannot
  // swallow the modal action before it reaches the dialog.
  ruleSaveButton?.addEventListener('click', event => {
    event.preventDefault();
    event.stopPropagation();
    if (supplierRuleForm?.requestSubmit) {
      supplierRuleForm.requestSubmit();
    } else if (ruleError) {
      setSupplierRuleError(en
        ? 'The supplier form could not be started. Reload the page and try again.'
        : 'تعذر بدء نموذج المورد. أعد تحميل الصفحة وحاول مرة أخرى.');
    }
  });
  const autoToggle = form.querySelector('[data-auto-commission]');
  const autoWrap = form.querySelector('[data-auto-commission-wrap]');
  const autoPreview = form.querySelector('[data-auto-preview]');
  const manualLines = form.querySelector('[data-manual-lines]');
  const receiptToggle = form.querySelector('[data-issue-receipt]');
  const receiptWrap = form.querySelector('[data-sales-receipt-wrap]');
  const receiptCashWrap = form.querySelector('[data-receipt-cash-wrap]');
  const receiptCash = form.querySelector('[data-receipt-cash]');
  let rules = {};
  let configuredRates = {};
  let inactiveSuppliers = {flight: [], hotel: []};
  try {
    rules = JSON.parse(form.dataset.commissionRules || '{}');
  } catch (_e) {}
  try {
    configuredRates = JSON.parse(form.dataset.supplierRates || '{}');
  } catch (_e) {}
  try {
    inactiveSuppliers = JSON.parse(form.dataset.inactiveSuppliers || '{"flight":[],"hotel":[]}');
  } catch (_e) {}
  supplierModal?.addEventListener('click', event => {
    if (event.target === supplierModal)
      closeSupplierModal();
  });
  supplierModal?.addEventListener('cancel', event => {
    event.preventDefault();
    closeSupplierModal();
  });
  supplierRuleForm?.addEventListener('submit', async event => {
    if (event.submitter?.formMethod === 'dialog') {
      event.preventDefault();
      closeSupplierModal();
      return;
    }
    event.preventDefault();
    if (supplierSaving)
      return;
    if (!ruleKindValue?.value || !ruleSupplierName?.value.trim() || !rulePercent?.value
      || !supplierRuleForm.querySelector('[name="active"]')?.checked) {
      if (ruleError) {
        setSupplierRuleError(!ruleSupplierName?.value.trim()
          ? (en ? 'Enter the supplier name exactly as shown on the ticket.' : 'أدخل اسم المورد كما هو مكتوب في التذكرة.')
          : (en ? 'Enter a commission rate and keep this rule active.'
            : 'أدخل نسبة العمولة واترك القاعدة مفعّلة حتى يظهر المورد في الفاتورة.'));
      }
      return;
    }
    supplierSaving = true;
    const saveController = new AbortController();
    supplierSaveController = saveController;
    const previousText = ruleSaveButton?.textContent;
    if (ruleSaveButton) {
      ruleSaveButton.disabled = true;
      ruleSaveButton.setAttribute('aria-busy', 'true');
      ruleSaveButton.innerHTML = `<span class="accounting-supplier-spinner" aria-hidden="true"></span><span>${en ? 'Saving supplier…' : 'جارٍ حفظ المورد…'}</span>`;
    }
    setSupplierRuleError('');
    try {
      // Use a same-origin path. APP_URL may omit the active dev-server port
      // (for example localhost:8000), which sends route() URLs to the wrong host.
      const requestOptions = () => ({
        method: 'POST',
        body: new FormData(supplierRuleForm),
        signal: saveController.signal,
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-Wijha-Silent-Request': '1'
        }
      });
      let requestUrl = new URL(supplierRuleForm.action || form.dataset.inlineRuleUrl, window.location.href);
      // Route helpers may render APP_URL without the active localhost port.
      // Keep the route path, but always post to this page's same origin.
      if (requestUrl.origin !== window.location.origin)
        requestUrl = new URL(`${requestUrl.pathname}${requestUrl.search}`, window.location.origin);
      let response = await fetch(requestUrl, requestOptions());
      // Some local installs retain the older route table; retry the already
      // registered inline endpoint when that route responds with Method Not Allowed.
      const fallbackUrl = form.dataset.inlineRuleFallbackUrl;
      if (response.status === 405 && fallbackUrl) {
        const candidate = new URL(fallbackUrl, window.location.href);
        if (candidate.href !== requestUrl.href) {
          requestUrl = candidate;
          response = await fetch(requestUrl, requestOptions());
        }
      }
      const responseText = await response.text();
      let result = {};
      try { result = JSON.parse(responseText); } catch (_error) {}
      if (!response.ok || !result.ok) {
        const message = response.status === 405
          ? (en ? 'The server rejected the save request (405). The commission route cache may be stale.'
            : 'الخادم رفض طلب الحفظ (405). قد تكون مسارات النظام المخزنة قديمة.')
          : (result.message || (en ? 'Could not save the commission rule.' : 'تعذر حفظ قاعدة العمولة.'));
        throw new Error(message);
      }
      const kind = result.service_kind,
        name = result.supplier_name,
        rate = Number(result.commission_percent),
        normalizedName = normalizedSupplier(name);
      let option = Array.from(supplier.options).find(item => item.dataset.supplierKind === kind
        && normalizedSupplier(item.value) === normalizedName);
      if (!option) {
        const group = supplier.querySelector(`optgroup[data-supplier-kind="${kind}"]`);
        option = document.createElement('option');
        option.value = name;
        option.dataset.supplierKind = kind;
        group?.append(option);
      }
      option.textContent = `${name} · ${rate.toFixed(2)}%`;
      if (booking.selectedOptions[0])
        booking.selectedOptions[0].dataset.bookingSupplier = name;
      if (!rules[kind])
        rules[kind] = {default: null, suppliers: {}};
      rules[kind].suppliers[normalizedSupplier(name)] = rate;
      inactiveSuppliers[kind] = (inactiveSuppliers[kind] || []).filter(rule =>
        normalizedSupplier(rule.name) !== normalizedName);
      form.dataset.commissionRules = JSON.stringify(rules);
      configuredRates[kind] ||= {};
      configuredRates[kind][normalizedSupplier(name)] = rate;
      form.dataset.supplierRates = JSON.stringify(configuredRates);
      supplier.value = name;
      supplier.dispatchEvent(new Event('change', {bubbles: true}));
      if (autoToggle)
        autoToggle.checked = true;
      syncType();
      updateSupplierWarning();
      closeSupplierModal();
      showSupplierToast(result.reactivated
        ? (en ? `${name} was reactivated in commissions and selected for this invoice.`
          : `تم تفعيل المورد ${name} واختياره تلقائيًا للفاتورة.`)
        : result.created
          ? (en ? `${name} was added to commissions and selected for this invoice.`
            : `تمت إضافة المورد ${name} إلى العمولات واختياره تلقائيًا للفاتورة.`)
          : (en ? `${name} is active in commissions and selected for this invoice.`
            : `المورد ${name} مفعّل في العمولات وتم اختياره تلقائيًا للفاتورة.`));
    } catch (error) {
      if (!(error instanceof DOMException && error.name === 'AbortError') && ruleError) {
        const message = error instanceof Error ? error.message
          : (en ? 'Could not save the commission rule.' : 'تعذر حفظ قاعدة العمولة.');
        setSupplierRuleError(message);
        ruleError.focus();
        ruleError.scrollIntoView?.({behavior: 'smooth', block: 'nearest'});
        showSupplierToast(message, true);
      }
    } finally {
      const ownsSaveState = supplierSaveController === saveController;
      if (ownsSaveState) {
        supplierSaving = false;
        supplierSaveController = null;
        window.wijhaLoading?.reset?.();
        if (ruleSaveButton) {
          ruleSaveButton.disabled = false;
          ruleSaveButton.removeAttribute('aria-busy');
          ruleSaveButton.textContent = previousText || (en ? 'Save supplier and rate' : 'حفظ وإضافة المورد');
        }
      }
    }
  });
  if (!lines || !template || !addButton || !type || !booking || !party || !categoryWrap || !bookingWrap)
    return;
  try {
    window.wijhaEnhanceAdminSelects?.(form);
  } catch (error) {
    // A malformed/custom select must not stop invoice validation or the supplier dialog.
    console.error('Could not enhance one or more invoice selects.', error);
  }
  const money = value => Number(value || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
  function syncType() {
    const sales = type.value === 'sales';
    categoryWrap.hidden = !sales;
    bookingWrap.hidden = !sales;
    booking.disabled = !sales;
    if (supplierWrap)
      supplierWrap.hidden = !sales;
    if (supplier) {
      supplier.disabled = !sales;
      if (!sales && supplier.value) {
        supplier.value = '';
        supplier.dispatchEvent(new Event('change', {
          bubbles: true
        }));
      }
    }
    if (receiptWrap)
      receiptWrap.hidden = !sales;
    if (receiptToggle) {
      receiptToggle.disabled = !sales;
      if (!sales)
        receiptToggle.checked = false;
    }
    const hasBooking = sales && Number(booking.value) > 0;
    if (autoWrap)
      autoWrap.hidden = !hasBooking;
    if (autoToggle) {
      autoToggle.disabled = !hasBooking;
      if (!hasBooking)
        autoToggle.checked = false;
    }
    for (const select of lines.querySelectorAll('[name="lines[account_id][]"]')) {
      for (const option of select.options) {
        const kind = option.dataset.accountType;
        option.hidden = Boolean(kind && (sales ? !(kind === 'revenue' || hasBooking && kind === 'liability')
          : kind !== 'expense'));
        if (option.selected && option.hidden)
          select.value = '';
      }
    }
    syncAuto();
    syncReceipt();
    updateSupplierWarning();
  }
  function syncReceipt() {
    const enabled = type.value === 'sales' && Boolean(receiptToggle?.checked);
    if (receiptCashWrap)
      receiptCashWrap.hidden = !enabled;
    if (receiptCash) {
      receiptCash.disabled = !enabled;
      receiptCash.required = enabled;
    }
  }
  function normalizedSupplier(value) {
    return String(value || '').normalize('NFKD').replace(/[\u064B-\u065F\u0670\u0640]/g, '')
      .replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').trim().replace(/\s+/g, ' ').toLocaleLowerCase();
  }
  function supplierMatchesBooking(selected = booking.selectedOptions[0]) {
    const kind = selected?.dataset.bookingKind || '',
      expected = normalizedSupplier(selected?.dataset.bookingSupplier || ''),
      actual = normalizedSupplier(supplier?.value || '');
    return Boolean(expected && actual && Array.from(supplier?.options || []).some(option =>
      option.dataset.supplierKind === kind && normalizedSupplier(option.value) === expected
        && normalizedSupplier(option.value) === actual));
  }
  function commissionSupplierExists(kind, name) {
    const wanted = normalizedSupplier(name);
    return Boolean(wanted && Array.from(supplier?.options || []).some(option =>
      option.dataset.supplierKind === kind && normalizedSupplier(option.value) === wanted));
  }
  function configuredSupplierRate(kind, name) {
    const wanted = normalizedSupplier(name),
      entries = Object.entries(configuredRates[kind] || {});
    const match = entries.find(([key]) => normalizedSupplier(key) === wanted);
    return match ? Number(match[1]) : Number(rules[kind]?.default || 0);
  }
  function inactiveSupplierRule(kind, name) {
    const wanted = normalizedSupplier(name);
    return (inactiveSuppliers[kind] || []).find(rule => normalizedSupplier(rule.name) === wanted) || null;
  }
  function bookingSupplierName(selected) {
    return String(selected?.dataset.bookingSupplier || selected?.dataset.bookingProvider || '').trim();
  }
  function openSupplierModal(selected = booking.selectedOptions[0], force = false) {
    if (!supplierModal || !supplierRuleForm)
      return;
    if (!force && (type.value !== 'sales' || Number(booking.value) < 1))
      return;
    const kind = selected?.dataset.bookingKind || '',
      name = bookingSupplierName(selected);
    const inactiveRule = name && !commissionSupplierExists(kind, name)
      ? inactiveSupplierRule(kind, name) : null;
    // The invoice link can arrive with a booking already selected. Open the
    // supplier form immediately when its provider has no active commission rule.
    if (name && commissionSupplierExists(kind, name) && !force) {
      closeSupplierModal();
      return;
    }
    if (ruleKindDisplay) {
      ruleKindDisplay.disabled = Boolean(Number(booking.value) > 0 && kind);
      ruleKindDisplay.value = kind || ruleKindDisplay.value || 'flight';
    }
    ruleKindDisplay?.dispatchEvent(new Event('change', {bubbles: true}));
    ruleKindValue.value = kind || ruleKindDisplay?.value || 'flight';
    ruleBookingId.value = booking.value || '';
    ruleSupplierName.value = name;
    const defaultRate = Number(inactiveRule?.rate || configuredSupplierRate(kind, name));
    rulePercent.value = defaultRate > 0 ? defaultRate.toFixed(2) : '';
    if (ruleTitle) {
      ruleTitle.textContent = inactiveRule
        ? (en ? 'Reactivate supplier commission' : 'تفعيل المورد في قواعد العمولات')
        : (en ? 'Add supplier to commission rules' : 'إضافة مورد إلى قواعد العمولات');
    }
    if (ruleSubtitle) {
      ruleSubtitle.textContent = inactiveRule
        ? (en ? 'This supplier already has a commission rate. Save to reactivate it and select it for this invoice.'
          : 'هذا المورد مضاف من قبل لكن تم إيقافه. فعّله ليظهر ويُختار تلقائيًا لهذه الفاتورة.')
        : (en ? 'The booking supplier has no active commission rule. Add its rate here to select it for the invoice.'
          : 'المورد الصحيح للحجز غير مضاف كنسبة فعّالة. أضف النسبة هنا ليتم اختياره للفاتورة.');
    }
    if (ruleSaveButton) {
      ruleSaveButton.textContent = inactiveRule
        ? (en ? 'Reactivate supplier' : 'تفعيل المورد')
        : (en ? 'Save and add supplier' : 'حفظ وإضافة المورد');
    }
    setSupplierRuleError('');
    if (!supplierModal.open) {
      if (typeof supplierModal.showModal === 'function')
        supplierModal.showModal();
      else
        supplierModal.setAttribute('open', '');
    }
    window.setTimeout(() => (name ? rulePercent : ruleSupplierName)?.focus?.(), 80);
  }
  function closeSupplierModal() {
    if (!supplierModal)
      return;
    try {
      if (supplierModal.open && typeof supplierModal.close === 'function')
        supplierModal.close();
    } catch (_error) {
      // Removing the open state below is the fallback for unusual dialog polyfills.
    }
    supplierModal.removeAttribute('open');
    if (supplierSaveController) {
      try { supplierSaveController.abort(); } catch (_error) {}
      supplierSaveController = null;
    }
    supplierSaving = false;
    try { window.wijhaLoading?.reset?.(); } catch (_error) {}
    if (ruleSaveButton) {
      ruleSaveButton.disabled = false;
      ruleSaveButton.removeAttribute('aria-busy');
      ruleSaveButton.textContent = en ? 'Save supplier and rate' : 'حفظ وإضافة المورد';
    }
  }
  function showSupplierToast(message, failed = false) {
    window.wijhaNotify?.(message, failed ? 'error' : 'success');
  }
  function setSupplierRuleError(message) {
    if (!ruleError)
      return;
    const text = String(message || '');
    if (ruleErrorMessage)
      ruleErrorMessage.textContent = text;
    else
      ruleError.textContent = text;
    if (ruleErrorTitle)
      ruleErrorTitle.textContent = en ? 'Something needs attention' : 'تنبيه';
    ruleError.hidden = !text;
  }
  function updateSupplierWarning() {
    if (!supplierWarning)
      return;
    const selected = booking.selectedOptions[0];
    if (type.value !== 'sales' || Number(booking.value) < 1) {
      supplierWarning.hidden = true;
      if (supplierWarningText)
        supplierWarningText.textContent = '';
      if (openSupplierButton)
        openSupplierButton.hidden = true;
      return;
    }
    const kind = selected?.dataset.bookingKind || '',
      expected = normalizedSupplier(selected?.dataset.bookingSupplier || ''),
      hasCommissionRule = expected && Array.from(supplier?.options || []).some(option =>
        option.dataset.supplierKind === kind && normalizedSupplier(option.value) === expected);
    if (!expected || !hasCommissionRule) {
      if (supplierWarningText)
        supplierWarningText.textContent = en
        ? (expected
          ? 'The booking supplier is missing from active commission rules. Add it here.'
          : 'The supplier name is not saved on this booking. Enter it exactly as shown on the ticket.')
        : (expected
          ? 'مورد الحجز غير موجود في قواعد العمولات النشطة. أضفه من هنا.'
          : 'اسم المورد غير محفوظ في الحجز؛ أدخله كما هو مكتوب في التذكرة.');
      supplierWarning.hidden = false;
      if (openSupplierButton)
        openSupplierButton.hidden = false;
    } else if (!supplierMatchesBooking(selected)) {
      if (supplierWarningText)
        supplierWarningText.textContent = en
        ? 'This supplier does not match the booking. Choose the airline or hotel shown on the ticket.'
        : 'المورد المختار غير مطابق للمورد الموجود في التذكرة أو الفندق. اختر المورد الصحيح.';
      supplierWarning.hidden = false;
      if (openSupplierButton)
        openSupplierButton.hidden = true;
    } else {
      supplierWarning.hidden = true;
      if (supplierWarningText)
        supplierWarningText.textContent = '';
      if (openSupplierButton)
        openSupplierButton.hidden = true;
    }
  }
  function syncSupplierFromBooking(selected) {
    if (!supplier)
      return;
    const kind = selected?.dataset.bookingKind || '',
      name = normalizedSupplier(bookingSupplierName(selected));
    const match = name ? Array.from(supplier.options).find(option => option.dataset.supplierKind === kind
      && normalizedSupplier(option.value) === name) : null;
    supplier.value = match ? match.value : '';
    supplier.dispatchEvent(new Event('change', {
      bubbles: true
    }));
    updateSupplierWarning();
  }
  openSupplierButton?.addEventListener('click', event => {
    event.preventDefault();
    event.stopPropagation();
    openSupplierModal(booking.selectedOptions[0], true);
  });
  ruleSupplierName?.addEventListener('input', () => {
    setSupplierRuleError('');
  });
  rulePercent?.addEventListener('input', () => setSupplierRuleError(''));
  supplierModal?.querySelector('[data-clear-supplier-error]')?.addEventListener('click', () =>
    setSupplierRuleError(''));
  ruleKindDisplay?.addEventListener('change', () => {
    if (ruleKindValue && !ruleKindDisplay.disabled)
      ruleKindValue.value = ruleKindDisplay.value;
  });
  function calculateManual() {
    let net = 0,
      tax = 0;
    for (const row of lines.querySelectorAll('.accounting-invoice-row')) {
      const qty = Number(row.querySelector('[name="lines[quantity][]"]')?.value || 0);
      const price = Number(row.querySelector('[name="lines[unit_price][]"]')?.value || 0);
      const category = row.querySelector('[name="lines[tax_category][]"]')?.value;
      const rowNet = Math.round(qty * price * 100) / 100;
      net += rowNet;
      if (category === 'standard')
        tax += Math.round(rowNet * vatRate) / 100;
    }
    showTotals(net, tax);
  }
  function showTotals(net, tax) {
    const netNode = form.querySelector('[data-invoice-net]'),
      vatNode = form.querySelector('[data-invoice-vat]'),
      totalNode = form.querySelector('[data-invoice-total]');
    if (netNode)
      netNode.textContent = money(net);
    if (vatNode)
      vatNode.textContent = money(tax);
    if (totalNode)
      totalNode.textContent = money(net + tax);
  }
  function syncAuto() {
    const enabled = Boolean(autoToggle?.checked) && type.value === 'sales' && Number(booking.value) > 0;
    if (supplier)
      supplier.required = enabled;
    if (manualLines)
      manualLines.hidden = enabled;
    if (manualLines)
      for (const control of manualLines.querySelectorAll('input,select,textarea'))
      control.disabled = enabled;
    if (addButton)
      addButton.hidden = enabled;
    if (autoPreview)
      autoPreview.hidden = !enabled;
    if (!enabled) {
      calculateManual();
      return;
    }
    const option = booking.selectedOptions[0],
      kind = option?.dataset.bookingKind || '',
      gross = Number(option?.dataset.bookingTotal || 0),
      name = normalizedSupplier(supplier?.value || '');
    const group = rules[kind];
    let rate = group?.suppliers?.[name];
    if (rate === undefined)
      rate = group?.default;
    if (!group || rate === null || rate === undefined || !name || gross <= 0) {
      if (autoPreview)
        autoPreview.innerHTML = en
          ? '<strong>Automatic allocation is ready after selecting a booking and supplier.</strong>'
            + '<span>Enable a commission rule for this supplier or service type.</span>'
          : '<strong>توزيع تلقائي جاهز بعد اختيار الحجز والمورد</strong><span>تأكد من تفعيل قاعدة عمولة لهذا المورد أو لهذا النوع من الخدمة.</span>';
      showTotals(0, 0);
      return;
    }
    const commissionGross = Math.round(gross * Number(rate)) / 100;
    const commissionNet = vatRate > 0 ? Math.round(commissionGross / (1 + vatRate / 100) * 100) / 100
      : commissionGross;
    const commissionVat = Math.round((commissionGross - commissionNet) * 100) / 100;
    const payable = Math.round((gross - commissionGross) * 100) / 100;
    const invoiceNet = payable + commissionNet;
    if (autoPreview)
      autoPreview.innerHTML = en
        ? '<strong>Booking allocation · ' + rate + '% commission</strong><div><span>Wijha commission before VAT</span><b>'
          + money(commissionNet) + ' SAR</b></div><div><span>Commission VAT</span><b>'
          + money(commissionVat) + ' SAR</b></div><div><span>Supplier payable</span><b>' + money(payable) + ' SAR</b></div>'
        : '<strong>توزيع الحجز · عمولة ' + rate
          + '%</strong><div><span>عمولة وجهة قبل VAT</span><b>' + money(commissionNet)
          + ' ر.س</b></div><div><span>VAT العمولة</span><b>' + money(commissionVat)
          + ' ر.س</b></div><div><span>مستحق المورد</span><b>' + money(payable) + ' ر.س</b></div>';
    showTotals(invoiceNet, commissionVat);
  }
  addButton.addEventListener('click', () => {
    const fragment = template.content.cloneNode(true);
    try {
      window.wijhaEnhanceAdminSelects?.(fragment);
    } catch (error) {
      console.error('Could not enhance invoice line selects.', error);
    }
    lines.appendChild(fragment);
    syncType();
    calculateManual();
    lines.querySelector('.accounting-invoice-row:last-child [name="lines[description][]"]')?.focus();
  });
  lines.addEventListener('input', calculateManual);
  lines.addEventListener('change', event => {
    if (event.target.name === 'lines[account_id][]')
      syncType();
    calculateManual();
  });
  lines.addEventListener('click', event => {
    const button = event.target.closest('.accounting-remove-line');
    if (button && lines.contains(button)) {
      button.closest('.accounting-invoice-row')?.remove();
      calculateManual();
    }
  });
  type.addEventListener('change', syncType);
  booking.addEventListener('change', () => {
    const selected = booking.selectedOptions[0];
    syncSupplierFromBooking(Number(booking.value) > 0 ? selected : null);
    if (selected && Number(booking.value) > 0) {
      party.value = selected.dataset.bookingName || '';
      const notes = form.querySelector('[name="notes"]');
      if (notes && !notes.value)
        notes.value = selected.dataset.bookingTitle || '';
      if (autoToggle)
        autoToggle.checked = true;
    }
    syncType();
    updateSupplierWarning();
    openSupplierModal(selected);
  });
  supplier?.addEventListener('input', syncAuto);
  supplier?.addEventListener('change', () => {
    syncAuto();
    updateSupplierWarning();
  });
  autoToggle?.addEventListener('change', syncAuto);
  receiptToggle?.addEventListener('change', syncReceipt);
  form.addEventListener('submit', event => {
    if (type.value === 'sales' && Number(booking.value) > 0 && !supplierMatchesBooking()) {
      event.preventDefault();
      updateSupplierWarning();
      supplier?.nextElementSibling?.querySelector('.admin-select-trigger')?.focus();
    }
  });
  if (Number(booking.value) > 0) {
    const selected = booking.selectedOptions[0];
    if (selected) {
      syncSupplierFromBooking(selected);
      party.value = selected.dataset.bookingName || '';
      const notes = form.querySelector('[name="notes"]');
      if (notes && !notes.value)
        notes.value = selected.dataset.bookingTitle || '';
      window.setTimeout(() => openSupplierModal(selected), 80);
    }
  } else {
    syncSupplierFromBooking(null);
  }
  syncType();
})();
