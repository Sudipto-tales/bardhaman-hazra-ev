/* locator.js — find showrooms / service centres near a PIN code or the visitor's location.
   Data: HZ.SHOWROOMS (scripts/data.js). Backend later: GET /api/showrooms?pin=XXXXXX[&lat=&lng=][&type=]
   returning the same record shape plus distance_km — Locator.find() switches to it when Hazra.live.
   Without a geocoder a PIN alone cannot give kilometres, so PIN matches are ranked by Indian postal
   hierarchy (district → region → zone) and labelled that way. Real km appear when location is shared. */
window.Locator = (() => {
  const PIN = /^[1-9]\d{5}$/;
  const match = (a, b) => a.slice(0, 3) === b.slice(0, 3) ? 3 : a.slice(0, 2) === b.slice(0, 2) ? 2 : a[0] === b[0] ? 1 : 0;
  const LBL = { 3: 'Same postal district', 2: 'Same postal region', 1: 'Same postal zone' };
  async function find({ pin = '', geo = null, type = null, limit = 6 } = {}) {
    if (window.Hazra && Hazra.live) {
      const q = new URLSearchParams({ ...(pin && { pin }), ...(geo && { lat: geo.lat, lng: geo.lng }), ...(type && { type }) });
      const r = await Hazra.get('/api/showrooms?' + q); return (r.data.data || r.data).slice(0, limit);
    }
    let list = HZ.SHOWROOMS.filter(s => !type || s.type === type || (type === 'service'));
    list = list.map(s => ({ ...s, score: pin ? match(pin, s.pin || '') : 0, distance_km: geo ? Site.km(geo, s) : null }));
    if (geo) list.sort((a, b) => a.distance_km - b.distance_km);
    else list = list.filter(s => s.score > 0).sort((a, b) => b.score - a.score || a.name.localeCompare(b.name));
    return list.slice(0, limit).map(s => ({ ...s, near: s.distance_km != null ? null : LBL[s.score] }));
  }
  function locate() {
    return new Promise((res, rej) => {
      if (!navigator.geolocation) return rej(new Error('Location is not available in this browser.'));
      navigator.geolocation.getCurrentPosition(p => res({ lat: p.coords.latitude, lng: p.coords.longitude }),
        e => rej(new Error(e.code === 1 ? 'Location permission was denied. Enter your PIN code instead.' : 'Could not get your location. Enter your PIN code instead.')),
        { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 });
    });
  }
  const dir = s => s.maps || `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(s.lat + ',' + s.lng)}`;
  const tel = p => 'tel:' + String(p).replace(/[^\d+]/g, '');
  function card(s, { select = null } = {}) {
    const e = Site.esc, dist = s.distance_km != null ? `<span class="ccard__dist">${s.distance_km < 10 ? s.distance_km.toFixed(1) : Math.round(s.distance_km)}<small> KM</small></span>`
      : `<span class="badge badge--info">${e(s.near || 'Nearby')}</span>`;
    const typ = s.type === 'service' ? '<span class="badge badge--none">Service centre</span>' : '<span class="badge badge--ok">Showroom · sales &amp; service</span>';
    const body = `<div class="ccard__top"><div><h4>${e(s.name)}</h4><div style="margin-top:8px">${typ}</div></div>${dist}</div>
      <p><i data-lucide="map-pin" style="vertical-align:-2px"></i> ${e(s.address)}</p>
      <p><i data-lucide="clock" style="vertical-align:-2px"></i> ${s.hours ? e(s.hours) : 'Opening hours: call to confirm'}</p>`;
    const acts = `<div class="ccard__act"><a href="${tel(s.phone)}"><i data-lucide="phone"></i>${e(s.phone)}</a><a href="${dir(s)}" target="_blank" rel="noopener"><i data-lucide="navigation"></i>Directions</a></div>`;
    if (select) return `<label class="ocard"><input type="radio" name="${select}" value="${e(s.id)}" required data-msg="Please choose a showroom."${s.type === 'service' ? ' disabled' : ''}><span class="ocard__b">${body}${s.type === 'service' ? '<p class="mono" style="color:var(--flame)">No test rides here — service only</p>' : ''}${acts}</span></label>`;
    return `<article class="ccard">${body}${acts}</article>`;
  }
  return { PIN, find, locate, card, dir, tel };
})();
