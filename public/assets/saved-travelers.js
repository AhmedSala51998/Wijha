(() => {
  const data = document.getElementById('saved-traveler-list');
  if (!data)
    return;
  const people = JSON.parse(data.textContent),
    names = [...document.querySelectorAll('input[name="passenger_name[]"]')];
  names.forEach((input, i) => {
    const label = document.createElement('label'),
      select = document.createElement('select'),
      option = document.createElement('option');
    label.textContent = document.documentElement.lang === 'en' ? 'Saved traveler' : 'مسافر محفوظ';
    option.value = '';
    option.textContent = document.documentElement.lang === 'en' ? 'Enter manually' : 'إدخال يدوي';
    select.append(option);
    for (const person of people) {
      const o = document.createElement('option');
      o.value = person.id;
      o.textContent = person.full_name;
      select.append(o);
    }
    label.append(select);
    input.closest('label').before(label);
    select.addEventListener('change', async () => {
      if (!select.value)
        return;
      select.disabled = true;
      try {
        const form = input.closest('form'),
          body = new URLSearchParams({
            csrf: form.querySelector('[name=csrf]').value,
            id: select.value
          }),
          res = await fetch('traveler-data', {
            method: 'POST',
            body,
            credentials: 'same-origin'
          });
        if (!res.ok)
          throw Error(document.documentElement.lang === 'en' ? 'Unable to load traveler'
            : 'تعذر تحميل المسافر');
        const r = await res.json();
        for (const [key, value] of Object.entries({
          passenger_name: r.full_name,
          nationality: r.nationality,
          birth_date: r.birth_date,
          passport_number: r.passport_number,
          passport_expiry: r.passport_expiry
        })) {
          const field = form.querySelectorAll(`[name="${key}[]"]`)[i];
          if (field)
            field.value = value || '';
        }
      } catch (e) {
        if (window.wijhaNotify)
          window.wijhaNotify(e.message, 'error');
      } finally {
        select.disabled = false;
      }
    });
  });
})();
