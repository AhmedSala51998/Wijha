(() => {
  'use strict';

  const en = document.documentElement.lang === 'en';
  const text = en ? {
    searching: 'Searching for places…',
    noResults: 'No matching place. Try a nearby address or paste a Google Maps link.',
    failure: 'Could not search right now. Check your connection and try again.',
    selected: 'Location selected',
    pick: 'Search for a place or paste a Google Maps link',
    search: 'Search',
    shortLink: ("Could not read this short link. Search by the place name or use a "
      + "full Google Maps link."),
    outside: 'Use an HTTPS Google Maps link.'
  } : {
    searching: 'جارٍ البحث عن المكان…',
    noResults: 'لم نجد المكان. جرّب عنوانًا قريبًا أو الصق رابط Google Maps.',
    failure: 'تعذر البحث الآن. تحقق من الاتصال وحاول مجددًا.',
    selected: 'تم تحديد الموقع',
    pick: 'ابحث عن المكان أو الصق رابط Google Maps',
    search: 'بحث',
    shortLink: ("تعذر قراءة الرابط المختصر. ابحث باسم المكان أو الصق رابط Google Maps "
      + "كاملًا."),
    outside: 'استخدم رابط Google Maps يبدأ بـ HTTPS.'
  };
  const resolverUrl = new URL('../hotel-location', location.href);
  function validPoint(lat, lng) {
    return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
  }
  function parsePoint(value) {
    let decoded = String(value || '').replace(/&amp;/g, '&').replace(/%2C/gi, ',');
    try {
      decoded = decodeURIComponent(decoded);
    } catch {/* keep the original URL text */}
    const patterns = [
      /!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/i,
      /@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/,
      /(?:[?&#](?:q|query|ll|center|destination|daddr)=)(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/i
    ];
    for (const pattern of patterns) {
      const match = decoded.match(pattern);
      if (match) {
        const point = [Number(match[1]), Number(match[2])];
        if (validPoint(...point))
          return point;
      }
    }
    return null;
  }
  function isGoogleMapsUrl(raw) {
    try {
      const url = new URL(raw);
      const host = url.hostname.toLowerCase();
      return url.protocol === 'https:' && (host === 'goo.gl' || host === 'maps.app.goo.gl'
        || /^(?:[a-z0-9-]+\.)*google\.(?:com|[a-z]{2,3}|co\.[a-z]{2})$/.test(host));
    } catch {
      return false;
    }
  }
  function queryFromUrl(raw) {
    try {
      const url = new URL(raw);
      for (const key of ['q', 'query', 'destination', 'daddr']) {
        const value = url.searchParams.get(key);
        if (value && !parsePoint(value))
          return value.replace(/\+/g, ' ');
      }
      const match = url.pathname.match(/\/maps\/place\/([^/]+)/i);
      if (match)
        return decodeURIComponent(match[1].replace(/\+/g, ' '));
    } catch {/* handled by the caller */}
    return '';
  }
  document.querySelectorAll('[data-hotel-location-picker]').forEach(root => {
    if (root.dataset.ready === '1' || !window.L)
      return;
    root.dataset.ready = '1';
    const search = root.querySelector('[data-hotel-map-search-input]');
    const searchButton = root.querySelector('[data-hotel-map-search]');
    const searchSpinner = root.querySelector('[data-hotel-map-search-spinner]');
    const results = root.querySelector('[data-hotel-map-results]');
    const status = root.querySelector('[data-hotel-map-status]');
    const mapElement = root.querySelector('[data-hotel-map-canvas]');
    const latInput = document.querySelector('[name="extra_latitude"]');
    const lngInput = document.querySelector('[name="extra_longitude"]');
    if (!search || !results || !mapElement || !latInput || !lngInput)
      return;
    const savedLat = Number(latInput.value);
    const savedLng = Number(lngInput.value);
    const hasSaved = latInput.value !== '' && lngInput.value !== '' && validPoint(savedLat, savedLng);
    const map = L.map(mapElement, {
      scrollWheelZoom: false,
      zoomControl: false
    }).setView(hasSaved ? [savedLat, savedLng] : [24.7136, 46.6753], hasSaved ? 15 : 5);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: ("© <a href=\"https://www.openstreetmap.org/copyright\" target=\"_blank\" "
        + "rel=\"noopener\">OpenStreetMap</a>")
    }).addTo(map);
    L.control.zoom({
      position: 'bottomright'
    }).addTo(map);
    const markerIcon = L.divIcon({
      className: 'wijha-admin-hotel-marker',
      html: ("<span><svg viewBox=\"0 0 24 24\" aria-hidden=\"true\" "
        + "style=\"display:block!important;width:20px!important;"
        + "height:20px!important;fill:none!important;stroke:#17384b!important;"
        + "stroke-width:1.8!important;stroke-linecap:round!important;"
        + "stroke-linejoin:round!important\"><path d=\"M12 21s7-6.1 7-12a7 7 0 1 "
        + "0-14 0c0 5.9 7 12 7 12Z\"/><circle cx=\"12\" cy=\"9\" r=\"2.2\"/></svg></span>"),
      iconSize: [38, 46],
      iconAnchor: [19, 43]
    });
    let marker = null;
    let debounceTimer = 0;
    let searchSequence = 0;
    let activeSearchController = null;
    function setBusy(busy) {
      root.classList.toggle('is-searching', busy);
      search.setAttribute('aria-busy', busy ? 'true' : 'false');
      if (searchSpinner)
        searchSpinner.hidden = !busy;
      if (searchButton)
        searchButton.disabled = busy;
    }
    function syncCoordinateFields(lat, lng) {
      latInput.value = Number(lat).toFixed(6);
      lngInput.value = Number(lng).toFixed(6);
    }
    function ensureMarker(point) {
      if (!marker) {
        marker = L.marker(point, {
          icon: markerIcon,
          draggable: true,
          keyboard: true,
          title: en ? 'Drag to set hotel location' : 'اسحب الدبوس لتحديد موقع الفندق'
        }).addTo(map);
        marker.on('drag', () => {
          const position = marker.getLatLng();
          syncCoordinateFields(position.lat, position.lng);
          status.textContent = `${text.selected} · ${position.lat.toFixed(6)}, ${position.lng.toFixed(6)}`;
        });
        marker.on('dragend', () => {
          const position = marker.getLatLng();
          setPoint(position.lat, position.lng);
        });
      } else {
        marker.setLatLng(point);
      }
    }
    function setPoint(lat, lng, label = '', clearResults = true) {
      lat = Number(lat);
      lng = Number(lng);
      if (!validPoint(lat, lng))
        return;
      const point = [lat, lng];
      syncCoordinateFields(lat, lng);
      ensureMarker(point);
      map.setView(point, Math.max(map.getZoom(), 15));
      status.textContent = label ? `${text.selected}: ${label}`
        : `${text.selected} · ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
      if (clearResults) {
        results.replaceChildren();
        results.hidden = true;
      }
    }
    if (hasSaved) {
      ensureMarker([savedLat, savedLng]);
      status.textContent = `${text.selected} · ${savedLat.toFixed(6)}, ${savedLng.toFixed(6)}`;
    } else {
      // Always show a draggable Wijha pin so the map is usable before a search.
      ensureMarker(map.getCenter());
      status.textContent = en ? 'Drag the Wijha pin to the hotel, click the map, or search for a place.'
        : 'اسحب دبوس وجهة إلى موقع الفندق، أو انقر على الخريطة، أو ابحث عن المكان.';
    }
    map.on('click', event => setPoint(event.latlng.lat, event.latlng.lng));
    function addResult(title, lat, lng, detail = '') {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'hotel-map-result';
      button.setAttribute('role', 'option');
      const name = document.createElement('strong');
      name.textContent = title;
      button.append(name);
      if (detail) {
        const description = document.createElement('span');
        description.textContent = detail;
        button.append(description);
      }
      button.addEventListener('click', () => setPoint(lat, lng, title));
      results.hidden = false;
      results.append(button);
    }
    async function resolveGoogleShortUrl(raw, signal) {
      const endpoint = new URL(resolverUrl);
      endpoint.searchParams.set('url', raw);
      const response = await fetch(endpoint, {
        headers: {
          Accept: 'application/json'
        },
        signal
      });
      if (!response.ok)
        throw new Error('short-link');
      const payload = await response.json();
      return payload.url || raw;
    }
    async function findPlace() {
      const sequence = ++searchSequence;
      if (activeSearchController)
        activeSearchController.abort();
      const controller = new AbortController();
      activeSearchController = controller;
      const raw = search.value.trim();
      if (!raw) {
        status.textContent = text.pick;
        setBusy(false);
        return;
      }
      setBusy(true);
      status.textContent = text.searching;
      results.replaceChildren();
      results.hidden = true;
      let query = raw;
      try {
        if (/^https?:\/\//i.test(raw)) {
          if (!isGoogleMapsUrl(raw))
            throw new Error('domain');
          let resolved = raw;
          if (/goo\.gl/i.test(new URL(raw).hostname))
            resolved = await resolveGoogleShortUrl(raw, controller.signal);
          if (sequence !== searchSequence)
            return;
          const point = parsePoint(resolved) || parsePoint(raw);
          if (point) {
            setPoint(point[0], point[1], raw);
            return;
          }
          query = queryFromUrl(resolved) || queryFromUrl(raw);
          if (!query)
            throw new Error('short-link');
        }
        const endpoint = new URL('https://nominatim.openstreetmap.org/search');
        endpoint.searchParams.set('format', 'jsonv2');
        endpoint.searchParams.set('limit', '6');
        endpoint.searchParams.set('q', query);
        endpoint.searchParams.set('accept-language', en ? 'en' : 'ar');
        const timeout = window.setTimeout(() => controller.abort(), 15000);
        let response;
        try {
          response = await fetch(endpoint, {
            headers: {
              Accept: 'application/json'
            },
            signal: controller.signal
          });
        } finally {
          window.clearTimeout(timeout);
        }
        if (sequence !== searchSequence)
          return;
        if (!response.ok)
          throw new Error('search');
        const places = await response.json();
        places.forEach(place => addResult(
          place.name || place.display_name.split(',')[0],
          Number(place.lat),
          Number(place.lon),
          place.display_name
        ));
        if (places.length) {
          const first = places[0];
          setPoint(
            Number(first.lat),
            Number(first.lon),
            first.name || first.display_name.split(',')[0],
            false
          );
          status.textContent = en ? ("The closest match is pinned. Choose another result below if needed, "
            + "or drag the pin to refine the location.")
              : ("تم وضع الدبوس على أقرب نتيجة. اختر نتيجة أخرى أدناه عند الحاجة، أو "
            + "اسحب الدبوس لضبط الموقع.");
        } else {
          results.hidden = true;
          status.textContent = text.noResults;
        }
      } catch (error) {
        if (sequence === searchSequence)
          status.textContent = error.message === 'domain' ? text.outside : error.message === 'short-link'
            ? text.shortLink : text.failure;
      } finally {
        if (sequence === searchSequence) {
          activeSearchController = null;
          setBusy(false);
        }
      }
    }
    search.addEventListener('input', () => {
      window.clearTimeout(debounceTimer);
      searchSequence++;
      if (activeSearchController)
        activeSearchController.abort();
      activeSearchController = null;
      setBusy(false);
      results.replaceChildren();
      results.hidden = true;
      if (!search.value.trim()) {
        status.textContent = text.pick;
        return;
      }
      status.textContent = en ? 'Searching starts automatically when you pause typing.'
        : 'سيبدأ البحث تلقائيًا بعد التوقف عن الكتابة.';
      debounceTimer = window.setTimeout(findPlace, 1000);
    });
    search.addEventListener('keydown', event => {
      if (event.key === 'Enter') {
        event.preventDefault();
        event.stopPropagation();
        window.clearTimeout(debounceTimer);
        findPlace();
      }
    });
    search.closest('form')?.addEventListener('submit', event => {
      if (document.activeElement !== search)
        return;
      event.preventDefault();
      event.stopPropagation();
      window.clearTimeout(debounceTimer);
      findPlace();
    }, true);
    requestAnimationFrame(() => map.invalidateSize());
  });
})();
