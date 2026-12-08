(() => {
  'use strict';

  const en = document.documentElement.lang === 'en';
  const words = en ? {
    title: 'Confirm deletion', cancel: 'Cancel', remove: 'Delete', restore: 'Confirm reset',
    restoreMessage: 'Restore the general settings? Custom settings for this item will be removed.',
    deletePrompt: item => `Delete “${item}”? This action cannot be undone.`,
    deleteRecord: 'Delete this record? This action cannot be undone.'
  } : {
    title: 'تأكيد الحذف', cancel: 'إلغاء', remove: 'حذف', restore: 'تأكيد استعادة الإعدادات',
    restoreMessage: 'هل تريد استعادة الإعدادات العامة؟ ستُزال الإعدادات المخصصة لهذا العنصر.',
    deletePrompt: item => `هل تريد حذف «${item}»؟ لا يمكن التراجع عن هذا الإجراء.`,
    deleteRecord: 'هل تريد حذف هذا السجل؟ لا يمكن التراجع عن هذا الإجراء.'
  };
  const deleteWords = /^(?:حذف|إزالة|مسح)|^(?:delete|remove|trash)\b/i;
  const actionWords = /^(?:حذف|إزالة|مسح|delete|remove|trash)(?:\s|$)/i;
  const resultWords = en ? {
    successTitle: 'Deleted successfully', successMessage: 'The item was deleted.',
    failureTitle: 'Deletion failed', failureMessage: 'The item could not be deleted.',
    keepTwo: 'At least two journal lines must remain in the entry.',
    keepInvoiceOne: 'At least one invoice line must remain.',
    processingTitle: 'Deleting…', processingMessage: 'Please wait.'
  } : {
    successTitle: 'تم الحذف بنجاح', successMessage: 'تم حذف العنصر.',
    failureTitle: 'تعذر الحذف', failureMessage: 'لم يتم حذف العنصر.',
    keepTwo: 'يجب الإبقاء على سطرين على الأقل في القيد.',
    keepInvoiceOne: 'يجب الإبقاء على بند واحد على الأقل في الفاتورة.',
    processingTitle: 'جارٍ الحذف…', processingMessage: 'يرجى الانتظار.'
  };
  const trashIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>';
  const successIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>';
  const failureIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 6 12 12M18 6 6 18"/></svg>';
  let activeButton = null,
    previousFocus = null,
    closeTimer = null;
  const backdrop = document.createElement('div');
  backdrop.className = 'admin-confirm-backdrop';
  backdrop.hidden = true;
  backdrop.innerHTML = ("<section class=\"admin-confirm-dialog\" role=\"alertdialog\" "
    + "aria-modal=\"true\" aria-labelledby=\"admin-confirm-title\" "
    + "aria-describedby=\"admin-confirm-message\" dir=\"rtl\"><span "
    + "class=\"admin-confirm-icon\" aria-hidden=\"true\"><svg viewBox=\"0 0 24 "
    + "24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" "
    + "stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M4 7h16M10 "
    + "11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3\"/></svg></span><h2 "
    + `id="admin-confirm-title">${words.title}</h2><p `
    + "id=\"admin-confirm-message\"></p><div class=\"admin-confirm-actions\">"
    + `<button type="button" class="admin-confirm-cancel">${words.cancel}</button>`
    + `<button type="button" class="admin-confirm-accept">${words.remove}</button></div>`
    + "</section>");
  backdrop.querySelector('.admin-confirm-dialog').dir = en ? 'ltr' : 'rtl';
  document.body.append(backdrop);
  const dialog = backdrop.querySelector('.admin-confirm-dialog');
  const message = backdrop.querySelector('#admin-confirm-message');
  const title = backdrop.querySelector('#admin-confirm-title');
  const cancelButton = backdrop.querySelector('.admin-confirm-cancel');
  const acceptButton = backdrop.querySelector('.admin-confirm-accept');
  const icon = backdrop.querySelector('.admin-confirm-icon');
  const actions = backdrop.querySelector('.admin-confirm-actions');
  function buttonLabel(button) {
    return [button.getAttribute('aria-label'), button.getAttribute('title'),
      button.innerText].filter(Boolean).join(' ').replace(
      /\s+/g,
      ' '
    ).trim();
  }
  function isDeleteAction(button) {
    if (button.matches((".accounting-remove-line,.admin-faq-delete,.bankrec-delete-line button,"
      + "[data-confirm-delete]")))
      return true;
    if (button.matches(("[name=\"operation\"][value=\"remove\"],[name=\"operation\"][value=\"delete\"],"
      + "[name=\"action\"][value*=\"delete\" i],[name=\"remove\"]")))
      return true;
    return deleteWords.test(buttonLabel(button));
  }
  function textWithoutControls(node) {
    const copy = node.cloneNode(true);
    copy.querySelectorAll('button,input,select,textarea,form,svg,script,style,[aria-hidden="true"]').forEach
      (el => el.remove());
    return (copy.innerText || copy.textContent || '').replace(/\s+/g, ' ').trim();
  }
  function deleteItemLabel(button) {
    const explicit = button.dataset.confirmDelete || button.dataset.deleteLabel;
    if (explicit && explicit.trim())
      return explicit.trim();
    if (button.closest('.accounting-invoice-row'))
      return en ? 'this invoice line' : 'بند الفاتورة';
    if (button.closest('.accounting-journal-row'))
      return en ? 'this journal line' : 'سطر القيد';
    const row = button.closest((".admin-faq-item,.admin-slide-item,.accounting-journal-row,"
      + ".accounting-invoice-row,tr,.admin-list-item,.admin-record,.row,"
      + ".result,article"));
    if (!row)
      return '';
    const preferred = row.querySelector((".admin-faq-question strong,.admin-slide-copy strong,"
      + "[data-delete-label],h1,h2,h3,h4,strong,td"));
    const text = preferred ? (preferred.innerText || preferred.textContent || '').replace(/\s+/g, ' ').trim()
      : textWithoutControls(row);
    return text.replace(/^(?:حذف|إزالة|مسح)\s*/, '').trim();
  }
  function closeDialog() {
    clearTimeout(closeTimer);
    backdrop.hidden = true;
    document.body.classList.remove('admin-confirm-open');
    dialog.classList.remove('is-result');
    dialog.setAttribute('role', 'alertdialog');
    dialog.setAttribute('aria-modal', 'true');
    const restore = previousFocus;
    previousFocus = null;
    activeButton = null;
    restore?.focus({
      preventScroll: true
    });
  }
  function showResult(success, detail) {
    dialog.classList.add('is-result');
    dialog.setAttribute('role', 'status');
    dialog.setAttribute('aria-modal', 'false');
    title.textContent = success ? resultWords.successTitle : resultWords.failureTitle;
    message.textContent = detail || (success ? resultWords.successMessage : resultWords.failureMessage);
    icon.innerHTML = success ? successIcon : failureIcon;
    icon.classList.toggle('is-success', success);
    icon.classList.toggle('is-failure', !success);
    actions.hidden = true;
    closeTimer = setTimeout(() => {
      closeDialog();
      if (success && dialog.dataset.reloadAfterDelete === '1') {
        delete dialog.dataset.reloadAfterDelete;
        window.location.reload();
      }
    }, 1500);
  }
  async function performDelete(button) {
    if (button?.matches('.accounting-remove-line')) {
      if (!button.isConnected)
        return { success: false };
      const invoiceRow = button.closest('.accounting-invoice-row');
      if (invoiceRow) {
        const invoiceLines = invoiceRow.closest('[data-invoice-lines]');
        const invoiceRows = invoiceLines?.querySelectorAll('.accounting-invoice-row');
        if (invoiceRows?.length > 1) {
          invoiceRow.remove();
          invoiceLines.dispatchEvent(new Event('input', { bubbles: true }));
          return { success: !invoiceLines.contains(invoiceRow) };
        }
        return { success: false, detail: resultWords.keepInvoiceOne };
      }
      const list = button.closest('[data-journal-lines]');
      const rows = list?.querySelectorAll('.accounting-journal-row');
      if (rows?.length > 2) {
        const row = button.closest('.accounting-journal-row');
        if (!row)
          return { success: false };
        row.remove();
        return { success: !list.contains(row) };
      }
      return { success: false, detail: resultWords.keepTwo };
    }
    if (!button?.isConnected)
      return;
    const form = button.form || button.closest('form');
    if (form && (button.type === 'submit' || button.matches('input[type="submit"],input[type="image"]'))) {
      try {
        let formData;
        try {
          formData = new FormData(form, button);
        } catch (_) {
          formData = new FormData(form);
          if (button.name)
            formData.append(button.name, button.value);
        }
        const response = await fetch(form.action || window.location.href, {
          method: (form.method || 'POST').toUpperCase(),
          body: formData,
          credentials: 'same-origin',
          redirect: 'follow',
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const html = await response.text();
        const page = new DOMParser().parseFromString(html, 'text/html');
        const notice = page.querySelector('[data-notification],.admin-notification,.error,[role="alert"]');
        const detail = (notice?.textContent || '').replace(/\s+/g, ' ').trim();
        const failedMessage = /cannot|can't|could not|failed|not found|protected|invalid|error|unable|not allowed|unauthorized|only .* can|permission|لا يمكن|غير موجود|تعذر|فشل|خطأ|غير مسموح|لا يحق|ليس لديك|ممنوع|محمي|يجب|اختر|فقط/i.test(detail);
        const loginRedirect = /\/admin\/(?:login|sign-in)(?:[/?#]|$)/i.test(response.url);
        return { success: response.ok && !loginRedirect && !failedMessage && notice?.dataset.type !== 'error', detail: detail || undefined };
      } catch (_) {
        return { success: false };
      }
    }
    button.dataset.adminDeleteApproved = '1';
    button.click();
  }
  function openDialog(button) {
    clearTimeout(closeTimer);
    dialog.classList.remove('is-result');
    dialog.setAttribute('role', 'alertdialog');
    dialog.setAttribute('aria-modal', 'true');
    actions.hidden = false;
    icon.classList.remove('is-success', 'is-failure');
    icon.innerHTML = trashIcon;
    activeButton = button;
    previousFocus = document.activeElement;
    const label = buttonLabel(button);
    const isReset = button.matches('[name="remove"]') && !deleteWords.test(label);
    if (isReset) {
      title.textContent = words.restore;
      message.textContent = words.restoreMessage;
      acceptButton.textContent = en ? 'Restore' : 'استعادة';
      acceptButton.classList.add('is-reset');
    } else {
      title.textContent = words.title;
      const item = deleteItemLabel(button);
      message.textContent = item ? words.deletePrompt(item) : words.deleteRecord;
      acceptButton.textContent = words.remove;
      acceptButton.classList.remove('is-reset');
    }
    backdrop.hidden = false;
    document.body.classList.add('admin-confirm-open');
    cancelButton.focus({
      preventScroll: true
    });
  }
  document.addEventListener('click', event => {
    const button = event.target.closest?.('button,input[type="submit"],input[type="image"]');
    if (!button)
      return;
    // Let the confirmation dialog's own Cancel/Delete buttons reach their
    // handlers; otherwise the capture listener intercepts Delete recursively.
    if (button.closest('.admin-confirm-dialog'))
      return;
    if (button.dataset.adminDeleteApproved === '1') {
      delete button.dataset.adminDeleteApproved;
      return;
    }
    if (!isDeleteAction(button))
      return;
    event.preventDefault();
    event.stopImmediatePropagation();
    openDialog(button);
  }, true);
  cancelButton.addEventListener('click', closeDialog);
  acceptButton.addEventListener('click', () => {
    const button = activeButton;
    if (button?.matches('.accounting-remove-line')) {
      const result = performDelete(button);
      result.then(outcome => showResult(outcome?.success === true, outcome?.detail));
      return;
    }
    if (button?.form && (button.type === 'submit' || button.matches('input[type="submit"],input[type="image"]'))) {
      title.textContent = resultWords.processingTitle;
      message.textContent = resultWords.processingMessage;
      actions.hidden = true;
      dialog.dataset.reloadAfterDelete = '1';
      performDelete(button).then(outcome => {
        if (!outcome?.success)
          delete dialog.dataset.reloadAfterDelete;
        showResult(outcome?.success === true, outcome?.detail);
      });
      return;
    }
    closeDialog();
    performDelete(button).then(outcome => showResult(outcome?.success === true, outcome?.detail));
  });
  backdrop.addEventListener('click', event => {
    if (event.target === backdrop)
      closeDialog();
  });
  document.addEventListener('keydown', event => {
    if (backdrop.hidden)
      return;
    if (event.key === 'Escape') {
      event.preventDefault();
      closeDialog();
    } else if (event.key === 'Tab') {
      const controls = [cancelButton, acceptButton],
        current = controls.indexOf(document.activeElement);
      if (event.shiftKey && current <= 0) {
        event.preventDefault();
        acceptButton.focus();
      } else if (!event.shiftKey && current === controls.length - 1) {
        event.preventDefault();
        cancelButton.focus();
      }
    }
  });
})();
