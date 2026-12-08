(() => {
  const container = document.getElementById("hotel-detail-map");
  const source = document.getElementById("hotel-detail-map-data");
  if (!container || !source)
    return;
  const language = document.documentElement.lang === "en" ? "en" : "ar";
  const data = JSON.parse(source.textContent);
  if (!window.L) {
    container.textContent = language === "en" ? "Map is temporarily unavailable." : "الخريطة غير متاحة مؤقتًا.";
    return;
  }
  const map = L.map(container, {
    center: [data.lat, data.lng],
    zoom: 15,
    zoomControl: false,
    scrollWheelZoom: false,
    tap: true
  });
  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: ("© <a href=\"https://www.openstreetmap.org/copyright\" target=\"_blank\" "
      + "rel=\"noopener\">OpenStreetMap</a>")
  }).addTo(map);
  L.control.zoom({
    position: "bottomright"
  }).addTo(map);
  const marker = L.divIcon({
    className: "wijha-hotel-map-marker",
    html: ("<span class=\"wijha-hotel-map-marker-pulse\"></span><span "
      + "class=\"wijha-hotel-map-marker-pin\"><svg viewBox=\"0 0 24 24\" "
      + "aria-hidden=\"true\"><path d=\"M12 21s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 "
      + "12 7 12Z\"/><circle cx=\"12\" cy=\"9\" r=\"2.2\"/></svg></span>"),
    iconSize: [48, 54],
    iconAnchor: [24, 50]
  });
  const point = L.marker([data.lat, data.lng], {
    icon: marker,
    keyboard: true,
    title: data.name
  }).addTo(map);
  const popup = document.createElement("div");
  popup.className = "wijha-hotel-map-popup";
  const title = document.createElement("strong");
  const address = document.createElement("span");
  const directions = document.createElement("a");
  title.textContent = data.name;
  address.textContent = data.address;
  directions.href = data.directions;
  directions.target = "_blank";
  directions.rel = "noopener";
  directions.textContent = language === "en" ? "Get directions" : "الاتجاهات إلى الفندق";
  popup.append(title, address, directions);
  point.bindPopup(popup, {
    closeButton: false,
    offset: [0, -12],
    maxWidth: 280
  }).openPopup();
  requestAnimationFrame(() => map.invalidateSize());
})();
