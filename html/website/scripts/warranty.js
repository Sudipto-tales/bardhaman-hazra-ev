/* warranty.js — renders coverage visuals from HZ.WARRANTY so every page shows the same numbers.
   <div class="wbars" data-wbars></div>    duration bars (standard · free extended · paid extension)
   <tbody data-wtable></tbody>             component table rows */
(() => {
  const W = HZ.WARRANTY, MAX = Math.max(...W.components.map(c => c.std + c.free + c.paid)), e = Site.esc;
  const yrs = n => n ? `${n} yr${n > 1 ? 's' : ''}` : '—';
  document.querySelectorAll('[data-wbars]').forEach(el => {
    const only = el.dataset.wbars; // "free" hides paid layer
    el.innerHTML = W.components.map((c, i) => { const paid = only === 'free' ? 0 : c.paid, tot = c.std + c.free + paid;
      return `<div class="wbar"><div class="wbar__l">${e(c.k)}<small>${c.free ? 'Std + free ext.' : 'Standard'}${paid ? ' · paid option' : ''}</small></div>
      <div class="wbar__t" role="img" aria-label="${e(c.k)}: ${yrs(c.std)} standard${c.free ? ', plus ' + yrs(c.free) + ' free extended' : ''}${paid ? ', plus up to ' + yrs(paid) + ' paid' : ''}">
        <i style="--w:${c.std / MAX * 100}%;--d:${i * .08}s"></i>${c.free ? `<i class="x" style="--w:${c.free / MAX * 100}%;--d:${i * .08 + .3}s"></i>` : ''}${paid ? `<i class="p" style="--w:${paid / MAX * 100}%;--d:${i * .08 + .6}s"></i>` : ''}</div>
      <div class="wbar__v">${tot}<small style="font:600 11px var(--mono)"> YR</small></div></div>`; }).join('')
      + `<div class="wscale" aria-hidden="true"><span></span><div>${Array.from({ length: MAX + 1 }, (_, i) => `<span>${i}</span>`).join('')}</div><span></span></div>`;
    Site.reveal(el.parentElement);
  });
  document.querySelectorAll('[data-wtable]').forEach(tb => {
    tb.innerHTML = W.components.map(c => `<tr><td data-l="Component">${e(c.k)}</td><td data-l="Standard">${yrs(c.std)}</td>
      <td data-l="Free extended">${c.free ? `<span class="yes">+${yrs(c.free)}</span>` : 'Not applicable'}</td>
      <td data-l="Paid extension">${c.paid ? `Up to +${yrs(c.paid)}` : 'Not available'}</td>
      <td data-l="Maximum">${yrs(c.std + c.free + c.paid)}</td></tr>`).join('');
  });
  document.querySelectorAll('[data-price]').forEach(el => { const p = W.plans.find(x => x.id === el.dataset.price); if (p) el.textContent = '₹' + p.price.toLocaleString('en-IN'); });
})();
