/* Leaflet maps: the global map, small detail maps and the location picker. */
(($) => {
  'use strict';
  const BASE = $('meta[name=base]').attr('content');
  const esc = (s) => $('<i>').text(s ?? '').html();
  const make = (el, view, zoom) => {
    const map = L.map(el, { scrollWheelZoom: false }).setView(view, zoom);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' }).addTo(map);
    map.on('focus', () => map.scrollWheelZoom.enable()).on('blur', () => map.scrollWheelZoom.disable());
    return map;
  };
  const ICONS = { report: 'bi-exclamation-lg', center: 'bi-recycle', campaign: 'bi-calendar-event' };
  const pin = (kind) => L.divIcon({ className: '', html: `<span class="pin pin-${kind}"><i class="bi ${ICONS[kind]}"></i></span>`, iconSize: [34, 34], iconAnchor: [17, 38], popupAnchor: [0, -36] });
  /** Place search through OpenStreetMap's Nominatim, only when the user asks. */
  const search = async (text) => {
    const r = await fetch(`https://nominatim.openstreetmap.org/search?${new URLSearchParams({ q: text, format: 'json', limit: '1' })}`);
    if (!r.ok) throw new Error(r.status);
    const [hit] = await r.json();
    return hit ? [Number(hit.lat), Number(hit.lon)] : null;
  };
  const goTo = async (text, then) => {
    if (!text.trim()) return;
    try {
      const at = await search(text);
      if (at) then(at); else GS.toast('info', 'No place matches that search.');
    } catch { GS.toast('error', 'Place search is unavailable. You can still move the map by hand.'); }
  };
  const locate = (then) => {
    if (!navigator.geolocation) { GS.toast('error', 'This browser cannot share a location.'); return; }
    navigator.geolocation.getCurrentPosition((p) => then([p.coords.latitude, p.coords.longitude]), () => GS.toast('info', 'Location was not shared. Search or click the map instead.'), { enableHighAccuracy: true, timeout: 10000 });
  };

  /* Main map */
  const $big = $('#map');
  if ($big.length) {
    const map = make($big[0], [30.4, 69.3], 5);
    const layer = L.featureGroup().addTo(map);
    const draw = () => {
      const params = $('.js-map-filter').serialize();
      $.getJSON(`${BASE}api/map.php?${params}`).done(({ points }) => {
        layer.clearLayers();
        points.forEach((p) => L.marker([p.lat, p.lng], { icon: pin(p.kind), title: p.title, alt: `${p.label}: ${p.title}` })
          .bindPopup(`<b>${esc(p.title)}</b>${esc(p.label)}<br>${esc(p.place)}${p.note ? `<br><em>${esc(p.note)}</em>` : ''}${p.link ? `<br><a href="${esc(BASE + p.link)}">View details</a>` : ''}`).addTo(layer));
        $('.js-map-count').text(`${points.length} ${points.length === 1 ? 'place' : 'places'} shown`);
        if (points.length) map.fitBounds(layer.getBounds(), { padding: [50, 50], maxZoom: 12 });
        else map.setView([30.4, 69.3], 5);
      }).fail(() => GS.toast('error', 'The map data could not be loaded.'));
    };
    $('.js-map-filter').on('change', 'select', draw);
    $('.js-map-search').on('submit', function (ev) { ev.preventDefault(); goTo($(this).find('input').val(), (at) => map.setView(at, 11)); });
    $('.js-map-locate').on('click', () => locate((at) => map.setView(at, 12)));
    $(document).on('gs:list', (ev, qs) => { if ($big.data('follow')) { $('.js-map-filter [name=area]').val(new URLSearchParams(qs).get('area') || ''); $('.js-map-filter [name=q]').val(new URLSearchParams(qs).get('q') || ''); $('.js-map-filter [name=material]').val(new URLSearchParams(qs).get('material') || ''); draw(); } });
    $(draw);
  }

  /* Small read-only maps */
  $('[data-point]').each((_, el) => {
    const [lat, lng, kind, approx] = el.dataset.point.split(',');
    const at = [Number(lat), Number(lng)];
    const map = make(el, at, approx === '1' ? 12 : 14);
    if (approx === '1') L.circle(at, { radius: 1000, color: '#15803D', weight: 2, fillOpacity: 0.15 }).addTo(map);
    else L.marker(at, { icon: pin(kind), alt: 'Location' }).addTo(map);
  });

  /* Location picker in forms */
  $('[data-picker]').each((_, el) => {
    const $form = $(el).closest('form');
    const $lat = $form.find('[name=latitude]');
    const $lng = $form.find('[name=longitude]');
    const map = make($(el).find('.picker-map')[0], [30.4, 69.3], 5);
    let mark;
    const place = (at, zoom) => {
      if (mark) mark.setLatLng(at);
      else mark = L.marker(at, { icon: pin('report'), draggable: true }).addTo(map).on('dragend', () => write(mark.getLatLng()));
      if (zoom) map.setView(at, zoom);
    };
    const write = ({ lat, lng }) => { $lat.val(lat.toFixed(6)); $lng.val(L.Util.wrapNum(lng, [-180, 180], true).toFixed(6)); };
    const set = (at, zoom) => { place(at, zoom); write(L.latLng(at)); };
    const read = () => {
      const at = [parseFloat($lat.val()), parseFloat($lng.val())];
      if (at.every(Number.isFinite) && Math.abs(at[0]) <= 90 && Math.abs(at[1]) <= 180) place(at, 13);
      else if (mark) { mark.remove(); mark = null; }
    };
    // Choosing a city moves the map there; the person still places the exact marker
    $form.on('gs:city', (ev, at) => { if (!mark) map.setView(at, 12); });
    map.on('click', (ev) => set([ev.latlng.lat, ev.latlng.lng]));
    $lat.add($lng).on('change', read);
    const $q = $(el).find('input[type=search]');
    const go = () => goTo($q.val(), (at) => set(at, 14));
    $(el).find('.js-find').on('click', go);
    $q.on('keydown', (ev) => { if (ev.key === 'Enter') { ev.preventDefault(); go(); } });
    $(el).find('.js-locate').on('click', () => locate((at) => set(at, 16)));
    $(el).closest('.modal').on('shown.bs.modal', () => { map.invalidateSize(); map.setView([30.4, 69.3], 5); read(); });
    read();
  });
})(jQuery);
