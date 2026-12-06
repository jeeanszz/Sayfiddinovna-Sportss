/* Fallback renderer for GitHub Pages: keeps the product catalogue visible
   even if another storefront script fails to initialize. */
(() => {
  const grid = document.getElementById('produk');
  const products = window.HOCKEY_PRODUCTS || [];
  const photos = window.HOCKEY_PHOTOS || {};
  const icons = window.HOCKEY_ICONS || {};
  if (!grid || !products.length) return;

  const money = (value) => 'Rp' + Number(value).toLocaleString('id-ID');
  const renderFallback = () => {
    if (grid.querySelector('.product-card')) return;
    grid.innerHTML = products.map((p) => {
      const photo = photos[p.id]?.src || '';
      const icon = icons[p.type] || '🏑';
      return `<article class="product-card">
        <button class="product-image product-open" data-product="${p.id}" aria-label="Lihat ${p.name}">
          ${p.badge ? `<span class="product-badge">${p.badge}</span>` : ''}
          ${photo ? `<img class="product-photo" src="${photo}" alt="${p.name}" loading="lazy" onerror="this.hidden=true;this.insertAdjacentHTML('afterend','<span class=&quot;photo-fallback&quot;>${icon}</span>')">` : `<span class="photo-fallback">${icon}</span>`}
          <span class="quick-view">Pilih varian +</span>
        </button>
        <div class="product-info"><div><h3>${p.name}</h3><span>${p.category} · ${p.material}</span></div><strong>${money(p.price)}</strong></div>
      </article>`;
    }).join('');
    const count = document.getElementById('result-count');
    if (count) count.textContent = `Menampilkan ${products.length} dari ${products.length} produk`;
  };

  renderFallback();
  grid.addEventListener('click', (event) => {
    const button = event.target.closest('[data-product]');
    if (button) window.location.href = `produk.html?id=${button.dataset.product}`;
  });
})();
