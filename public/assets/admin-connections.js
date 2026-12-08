(() => {
  const editor = document.querySelector(".connection-editor");
  if (!editor)
    return;
  const form = editor.closest("form"),
    stops = form.querySelector("[name=stops]");
  function sync() {
    const count = Number(stops.value),
      active = form.querySelector("[name=kind]").value === "flight";
    editor.querySelectorAll("[data-segment-index],[data-connection-index]").forEach(row => {
      const show = active && (row.dataset.segmentIndex !== undefined
        ? Number(row.dataset.segmentIndex) <= count : Number(row.dataset.connectionIndex) < count);
      row.hidden = !show;
      row.querySelectorAll("input,select").forEach(input => input.disabled = !show);
    });
    const segments = [...editor.querySelectorAll('[name="segment_duration[]"]')].filter(input =>
      !input.disabled),
      waits = [...editor.querySelectorAll('[name="connection_wait[]"]')].filter(input => !input.disabled);
    form.querySelector("[name=duration_minutes]").value = segments.reduce((sum, input) => sum
      + Number(input.value), 0);
    form.querySelector("[name=layover_minutes]").value = waits.reduce((sum, input) => sum
      + Number(input.value), 0);
    for (const name of ["duration_minutes", "layover_minutes", "stop_airport", "airline", "flight_number"])
      form.querySelector(`[name=${name}]`).closest("label").hidden = true;
    form.querySelector("[name=airline]").value = editor.querySelector('[name="segment_airline[]"]').value;
  }
  stops.addEventListener("input", sync);
  editor.addEventListener("input", sync);
  form.querySelector("[name=kind]").addEventListener("change", sync);
  for (const name of ["duration_minutes", "layover_minutes", "stop_airport", "airline", "flight_number"])
    form.querySelector(`[name=${name}]`).closest("label").hidden = true;
  sync();
})();
