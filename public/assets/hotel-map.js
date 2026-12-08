(() => {
  const container = document.getElementById('hotel-results-map'),
    details = container?.closest('details');
  if (!container || !details)
    return;
  let map;
  details.addEventListener('toggle', () => {
    if (!details.open)
      return;
    if (!window.L) {
      container.textContent = document.documentElement.lang === 'en' ? 'Map unavailable. Please try again.'
        : 'تعذر عرض الخريطة. حاول مجددًا.';
      return;
    }
    if (map) {
      map.invalidateSize();
      return;
    }
    const data = JSON.parse(document.getElementById('hotel-map-data').textContent);
    map = L.map(container, {
      scrollWheelZoom: false
    });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: ("© <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a> "
        + "contributors")
    }).addTo(map);
    const group = L.featureGroup().addTo(map);
    for (const hotel of data) {
      const box = document.createElement('div'),
        name = document.createElement('strong'),
        price = document.createElement('p'),
        link = document.createElement('a');
      name.textContent = hotel.name;
      price.textContent = hotel.price;
      link.href = hotel.url;
      link.textContent = document.documentElement.lang === 'en' ? 'View hotel' : 'عرض الفندق';
      box.append(name, price, link);
      L.circleMarker([hotel.lat, hotel.lng], {
        radius: 9,
        color: '#176581',
        fillColor: '#176581',
        fillOpacity: .85
      }).bindPopup(box).bindTooltip(hotel.price).addTo(group);
    }
    map.fitBounds(group.getBounds().pad(.2), {
      maxZoom: 13
    });
  });
})();
