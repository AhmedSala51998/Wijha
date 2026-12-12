(() => {
  const en = document.documentElement.lang === "en";
  document.querySelectorAll(".hotel-search-controls").forEach(group => {
    if (group.dataset.ready)
      return;
    group.dataset.ready = "1";
    const input = group.querySelector("[data-hotel-city]"),
      list = group.querySelector(".hotel-city-options"),
      id = group.querySelector("[name=city_id]");
    let request = 0,
      timer,
      active = -1,
      rows = [];
    function close() {
      list.hidden = true;
      input.setAttribute("aria-expanded", "false");
      input.removeAttribute("aria-activedescendant");
    }
    function choose(index) {
      const row = rows[index];
      if (!row)
        return;
      input.value = row.name;
      id.value = row.id;
      close();
    }
    async function fetchCities() {
      const serial = ++request;
      const base = input.closest("form").action || location.href;
      const endpoint = new URL("hotel-cities", base);
      endpoint.searchParams.set("q", input.value);
      try {
        const response = await fetch(endpoint);
        if (!response.ok)
          throw Error();
        const data = await response.json();
        if (serial !== request || document.activeElement !== input)
          return;
        rows = data;
        list.replaceChildren();
        active = -1;
        rows.forEach((row, index) => {
          const button = document.createElement("button");
          button.type = "button";
          button.setAttribute("role", "option");
          button.id = "hotel-city-" + serial + "-" + index;
          button.textContent = row.name + " · " + row.english + " · " + row.country;
          button.addEventListener("mousedown", e => e.preventDefault());
          button.addEventListener("click", () => choose(index));
          list.appendChild(button);
        });
        if (!rows.length) {
          const empty = document.createElement("p");
          empty.textContent = en ? "No matching city. You can enter a city manually."
            : "لا توجد مدينة مطابقة؛ يمكنك كتابة المدينة يدويًا.";
          list.appendChild(empty);
        }
        list.hidden = false;
        input.setAttribute("aria-expanded", "true");
      } catch {
        close();
      }
    }
    input.addEventListener("focus", fetchCities);
    input.addEventListener("input", () => {
      id.value = "";
      clearTimeout(timer);
      timer = setTimeout(fetchCities, 180);
    });
    input.addEventListener("keydown", event => {
      if (event.key === "Escape")
        close();
      if (["ArrowDown", "ArrowUp"].includes(event.key) && rows.length) {
        event.preventDefault();
        active = (active + (event.key === "ArrowDown" ? 1 : -1) + rows.length) % rows.length;
        [...list.querySelectorAll("button")].forEach((button, index) => {
          button.classList.toggle("active", index === active);
          button.setAttribute("aria-selected", String(index === active));
        });
        const selected = list.children[active];
        input.setAttribute("aria-activedescendant", selected.id);
        selected.scrollIntoView({
          block: "nearest"
        });
      }
      if (event.key === "Enter" && !list.hidden && active >= 0) {
        event.preventDefault();
        choose(active);
      }
    });
    document.addEventListener("click", event => {
      if (!input.parentElement.contains(event.target))
        close();
    });
    const children = group.querySelector("[data-hotel-children]"),
      ages = group.querySelector(".hotel-child-ages");
    if (children && ages) {
      let saved = JSON.parse(ages.dataset.savedAges || "[]");
      function drawAges() {
        const old = [...ages.querySelectorAll("select")].map(field => field.value);
        ages.replaceChildren();
        for (let i = 0; i < Number(children.value); i++) {
          const label = document.createElement("label");
          label.textContent = (en ? "Child " : "عمر الطفل ") + (i + 1) + (en ? " age at check-in"
            : " وقت الوصول");
          const select = document.createElement("select");
          select.name = "child_ages[]";
          select.required = true;
          const blank = document.createElement("option");
          blank.value = "";
          blank.textContent = en ? "Select age" : "اختر العمر";
          select.appendChild(blank);
          for (let n = 0; n <= 17; n++) {
            const option = document.createElement("option");
            option.value = n;
            option.textContent = en ? n === 0 ? "Under 1 year" : n + (n === 1 ? " year" : " years") : n === 0
              ? "أقل من سنة" : n + " سنة";
            select.appendChild(option);
          }
          select.value = old[i] ?? saved[i] ?? "";
          label.appendChild(select);
          ages.appendChild(label);
        }
        saved = [];
      }
      children.addEventListener("change", drawAges);
      drawAges();
    }
    const allocation = group.querySelector(".hotel-room-allocation"),
      roomsField = group.querySelector("[name=rooms]"),
      adultsField = group.querySelector("[name=adults]");
    if (allocation && roomsField && adultsField && children) {
      let saved = JSON.parse(allocation.dataset.savedAllocation || "{}");
      function allocate(useSaved = false) {
        const rooms = Number(roomsField.value),
          adults = Number(adultsField.value),
          kids = Number(children.value);
        allocation.replaceChildren();
        const title = document.createElement("h3");
        title.textContent = en ? "Guests per room" : "توزيع الضيوف على الغرف";
        allocation.append(title);
        for (let i = 0; i < rooms; i++) {
          const box = document.createElement("div");
          box.className = "hotel-allocation-row";
          const heading = document.createElement("strong");
          heading.textContent = (en ? "Room " : "الغرفة ") + (i + 1);
          box.append(heading);
          for (const [key, total, min] of [["adults", adults, 1], ["children", kids, 0]]) {
            const label = document.createElement("label");
            label.textContent = key === "adults" ? en ? "Adults" : "البالغون" : en ? "Children" : "الأطفال";
            const field = document.createElement("input");
            field.type = "number";
            field.min = min;
            field.max = key === "adults" ? 12 : 10;
            field.required = true;
            field.name = "room_" + key + "[]";
            field.value = useSaved && saved[key]?.[i] != null ? saved[key][i]
              : Math.floor(total / rooms) + (i < total % rooms ? 1 : 0);
            label.append(field);
            box.append(label);
          }
          allocation.append(box);
        }
      }
      [roomsField, adultsField, children].forEach(field => field.addEventListener("change", () => allocate()));
      allocate(true);
    }
    const form = group.closest("form");
    form.addEventListener("submit", event => {
      if (group.closest("fieldset")?.disabled)
        return;
      const start = group.querySelector("[name=date]")?.value,
        end = group.querySelector("[name=end]")?.value;
      if (start && end && end <= start) {
        event.preventDefault();
        alert(en ? "Check-out must be after check-in." : "المغادرة يجب أن تكون بعد الوصول.");
      }
      if (allocation) {
        for (const key of ["adults", "children"]) {
          const total = [...allocation.querySelectorAll('[name="room_' + key + '[]"]')].reduce(
            (sum, x) => sum + Number(x.value),
            0
          );
          if (total !== Number(group.querySelector("[name=" + key + "]").value)) {
            event.preventDefault();
            alert(en ? "Room allocation does not match the total guest count."
              : "توزيع الغرف لا يطابق العدد الإجمالي للضيوف.");
            return;
          }
        }
      }
      if (Number(group.querySelector("[name=adults]")?.value) < Number(group.querySelector("[name=rooms]")
        ?.value)) {
        event.preventDefault();
        alert("حدد بالغًا واحدًا على الأقل لكل غرفة.");
      }
    });
  });
  if (!window.wijhaHotelPhotosReady) {
    window.wijhaHotelPhotosReady = true;
    document.addEventListener("click", event => {
      const button = event.target.closest("[data-hotel-photo]");
      if (!button)
        return;
      let dialog = document.getElementById("hotel-photo-viewer");
      if (!dialog) {
        dialog = document.createElement("dialog");
        dialog.id = "hotel-photo-viewer";
        dialog.className = "hotel-photo-viewer";
        const close = document.createElement("button");
        close.type = "button";
        close.className = "hotel-photo-close";
        close.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
        close.setAttribute(
          "aria-label",
          document.documentElement.lang === "en" ? "Close photo" : "إغلاق الصورة"
        );
        close.addEventListener("click", () => dialog.close());
        const img = document.createElement("img");
        dialog.append(close, img);
        dialog.addEventListener("click", e => {
          if (e.target === dialog)
            dialog.close();
        });
        document.body.append(dialog);
      }
      dialog.querySelector("img").src = button.dataset.hotelPhoto;
      dialog.querySelector("img").alt = button.querySelector("img")?.alt || "";
      dialog.showModal();
    });
  }
})();
