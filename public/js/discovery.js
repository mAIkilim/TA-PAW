/* Public Blade discovery: presentation-only filtering against the existing concert API. */
(() => {
    const root = document.querySelector('[data-discovery]');
    const cityForm = document.getElementById('publicCityForm');
    const citySelect = document.getElementById('publicCitySelect');
    if (!root && !citySelect) return;

    const params = new URLSearchParams(window.location.search);
    let concerts = [];
    let stock = 'semua';
    let query = params.get('q') || '';
    let city = params.get('kota') || '';
    let sort = 'tanggal';
    const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    const dateLabel = value => {
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? '-' : date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
    };
    const find = selector => root?.querySelector(selector);

    function syncUrl() {
        const next = new URL(window.location.href);
        query ? next.searchParams.set('q', query) : next.searchParams.delete('q');
        city ? next.searchParams.set('kota', city) : next.searchParams.delete('kota');
        window.history.replaceState(null, '', next);
    }

    function poster(item, index) {
        const fragment = find('[data-poster-template]').content.cloneNode(true);
        const el = selector => fragment.querySelector(selector);
        const url = `${root.dataset.detailBase}/${encodeURIComponent(item.id)}`;
        const art = el('.event-poster');
        art.classList.add(`poster-${Number(item.id) % 5}`);
        art.href = url;
        art.setAttribute('aria-label', `Lihat detail ${item.nama}`);
        el('.poster-ribbon').textContent = !item.ticket_types?.length ? 'Belum tersedia' : item.sisa > 0 ? 'Tiket tersedia' : 'Tiket habis';
        el('.poster-ribbon').classList.toggle('is-sold-out', item.sisa < 1);
        el('.poster-number').textContent = String(index + 1).padStart(2, '0');
        el('.poster-heading strong').textContent = item.nama;
        el('.poster-heading small').textContent = `LIVE IN ${item.kota}`;
        el('[data-poster-date]').textContent = dateLabel(item.tanggal);
        const name = el('.event-card-info h3 a');
        name.textContent = item.nama;
        name.href = url;
        el('[data-city]').textContent = item.kota;
        el('[data-date]').textContent = dateLabel(item.tanggal);
        el('.event-card-price strong').textContent = item.harga === null ? 'Belum tersedia' : currency.format(item.harga);
        el('.event-card-price a').href = url;
        el('.event-card-price a').setAttribute('aria-label', `Pilih tiket ${item.nama}`);
        return fragment;
    }

    function render() {
        if (!root) return;
        const filtered = concerts.filter(item => `${item.nama} ${item.kota}`.toLocaleLowerCase('id').includes(query.trim().toLocaleLowerCase('id')) && (!city || item.kota === city) && (stock === 'semua' || (stock === 'tersedia' ? item.sisa > 0 : item.sisa < 1 && item.ticket_types?.length > 0)));
        filtered.sort((a, b) => sort === 'nama' ? a.nama.localeCompare(b.nama, 'id') : sort === 'harga' ? (a.harga ?? Infinity) - (b.harga ?? Infinity) : new Date(a.tanggal) - new Date(b.tanggal));
        const result = find('[data-results]');
        result.replaceChildren(...filtered.map(poster));
        result.hidden = filtered.length === 0;
        find('[data-empty]').hidden = filtered.length !== 0;
        find('[data-results-count]').textContent = `${filtered.length} konser ditemukan${city ? ` di ${city}` : ''}`;
        root.querySelectorAll('[data-stock]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.stock === stock));
            button.classList.toggle('active', button.dataset.stock === stock);
        });
        root.querySelectorAll('input[name="q"], [data-catalogue-query]').forEach(input => { if (input.value !== query) input.value = query; });
    }

    function reset() {
        stock = 'semua';
        city = '';
        query = '';
        if (citySelect) citySelect.value = '';
        syncUrl();
        render();
    }

    async function load() {
        if (root) {
            find('[data-loading]').hidden = false;
            find('[data-error]').hidden = true;
            find('[data-empty]').hidden = true;
            find('[data-results]').hidden = true;
            find('[data-results-count]').textContent = 'Memuat konser...';
        }
        try {
            const response = await fetch(root?.dataset.apiUrl || cityForm.dataset.apiUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Periksa koneksi, lalu coba kembali.');
            const data = await response.json();
            concerts = data.data;
            if (citySelect) {
                const cities = [...new Set(concerts.map(item => item.kota).filter(Boolean))].sort();
                if (city && !cities.includes(city)) cities.push(city);
                citySelect.replaceChildren(new Option('Semua kota', ''), ...cities.map(value => new Option(value, value, false, value === city)));
            }
            render();
        } catch (error) {
            if (root) {
                find('[data-error]').hidden = false;
                find('[data-error-message]').textContent = error.message;
                find('[data-results-count]').textContent = 'Daftar konser belum tersedia.';
            }
        } finally {
            if (root) find('[data-loading]').hidden = true;
        }
    }

    if (root) {
        cityForm?.addEventListener('submit', event => {
            event.preventDefault();
            city = citySelect.value;
            syncUrl();
            render();
            find('#daftar-konser').scrollIntoView({ behavior: 'smooth' });
        });
        root.querySelectorAll('[data-stock]').forEach(button => button.addEventListener('click', () => { stock = button.dataset.stock; render(); }));
        root.querySelectorAll('[data-reset-filters]').forEach(button => button.addEventListener('click', reset));
        find('[data-sort]').addEventListener('change', event => { sort = event.target.value; render(); });
        find('[data-catalogue-query]').addEventListener('input', event => { query = event.target.value; syncUrl(); render(); });
        find('[data-discovery-search]')?.addEventListener('submit', event => {
            event.preventDefault();
            query = new FormData(event.target).get('q') || '';
            syncUrl();
            render();
            find('#daftar-konser').scrollIntoView({ behavior: 'smooth' });
        });
        root.querySelectorAll('[data-view]').forEach(button => button.addEventListener('click', () => {
            const list = button.dataset.view === 'list';
            find('[data-results]').classList.toggle('poster-list', list);
            root.querySelectorAll('[data-view]').forEach(control => control.setAttribute('aria-pressed', String(control === button)));
        }));
        find('[data-retry]').addEventListener('click', load);
    }
    load();
})();
