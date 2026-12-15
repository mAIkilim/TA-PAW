import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { rupiah } from '../api.js';
import Icon from '../components/Icon.jsx';
import { useDiscovery } from '../context/DiscoveryContext.jsx';

function tanggal(value) {
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '-' : date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
}

function Poster({ item, index }) {
    return (
        <article className="event-card">
            <Link className={`event-poster poster-${Number(item.id) % 5}`} to={`/konser/${item.id}`} aria-label={`Lihat detail ${item.nama}`}>
                <span className={`poster-ribbon ${item.sisa < 1 ? 'is-sold-out' : ''}`}>{!item.ticket_types?.length ? 'Belum tersedia' : item.sisa > 0 ? 'Tiket tersedia' : 'Tiket habis'}</span>
                <span className="poster-photo-note">Foto ilustrasi</span>
                <span className="poster-number">{String(index + 1).padStart(2, '0')}</span>
                <div className="poster-heading"><span>TIKETWAR PRESENTS</span><strong>{item.nama}</strong><small>LIVE IN {item.kota}</small></div>
                <div className="poster-stage" aria-hidden="true"><i /><i /><i /><i /><i /><i /><i /></div>
                <span className="poster-bottom">{tanggal(item.tanggal)}<span>LIVE / ON STAGE</span></span>
                <span className="poster-action">Lihat detail konser<Icon name="arrow" /></span>
            </Link>
            <div className="event-card-info"><h3><Link to={`/konser/${item.id}`}>{item.nama}</Link></h3><p><Icon name="pin" />{item.kota}<span>&middot;</span>{tanggal(item.tanggal)}</p><div className="event-card-price"><span>Mulai dari <strong>{item.harga === null ? 'Belum tersedia' : rupiah(item.harga)}</strong></span><Link to={`/konser/${item.id}`} aria-label={`Pilih tiket ${item.nama}`}><Icon name="arrow" /></Link></div></div>
        </article>
    );
}

export default function DaftarKonser() {
    const { konser, memuat, galat, cobaLagi } = useDiscovery();
    const [params, setParams] = useSearchParams();
    const kataKunci = params.get('q') || '';
    const kota = params.get('kota') || '';
    const [draft, setDraft] = useState(kataKunci);
    const [tab, setTab] = useState('semua');
    const [urutan, setUrutan] = useState('tanggal');
    const [tampilan, setTampilan] = useState('grid');
    useEffect(() => setDraft(kataKunci), [kataKunci]);

    function ubahPencarian(value) {
        const next = new URLSearchParams(params);
        value ? next.set('q', value) : next.delete('q');
        setParams(next, { replace: true, preventScrollReset: true });
    }

    const tampil = konser.filter(item => {
        const cocok = `${item.nama} ${item.kota}`.toLocaleLowerCase('id').includes(kataKunci.trim().toLocaleLowerCase('id'));
        return cocok && (!kota || item.kota === kota) && (tab === 'semua' || (tab === 'tersedia' ? item.sisa > 0 : item.sisa < 1 && item.ticket_types?.length > 0));
    }).sort((a, b) => urutan === 'nama' ? a.nama.localeCompare(b.nama, 'id') : urutan === 'harga' ? (a.harga ?? Infinity) - (b.harga ?? Infinity) : new Date(a.tanggal) - new Date(b.tanggal));

    return (
        <>
            <section className="discovery-hero" aria-labelledby="discovery-title">
                <div className="venue-backdrop" aria-hidden="true" />
                <p className="discovery-eyebrow">SATU TIKET, RIBUAN CERITA</p>
                <h1 id="discovery-title">Rasakan musiknya.<br className="mobile-break" /> <span>Hidupkan momennya.</span></h1>
                <form className="discovery-search" onSubmit={event => { event.preventDefault(); ubahPencarian(draft); document.getElementById('daftar-konser')?.scrollIntoView({ behavior: 'smooth' }); }}>
                    <Icon name="search" /><input type="search" aria-label="Cari konser atau kota" placeholder="Cari konser atau kota favoritmu" value={draft} onChange={event => setDraft(event.target.value)} /><button type="submit" aria-label="Cari konser"><Icon name="arrow" /></button>
                </form>
                <nav className="discovery-shortcuts" aria-label="Pintasan pelanggan">
                    <a href="#daftar-konser"><span><Icon name="music" /></span>Konser</a>
                    <a href="#pilihan"><span><Icon name="calendar" /></span>Sorotan</a>
                    <Link to="/cek-pesanan"><span><Icon name="ticket" /></span>Pesanan</Link>
                    <a href="#cara-pesan"><span><Icon name="help" /></span>Cara pesan</a>
                </nav>
            </section>

            <section id="pilihan" className="promotion-grid" aria-label="Sorotan TiketWar">
                <a className="promotion-card promotion-live" href="#daftar-konser"><span className="promotion-kicker">THE LIVE EXPERIENCE</span><strong>Dekat dengan musik.<br />Lebih dekat dengan idolamu.</strong><span className="promotion-link">Temukan konser<Icon name="arrow" /></span><span className="promo-orbit" aria-hidden="true" /></a>
                <a className="promotion-card promotion-ticket" href="#daftar-konser"><span className="promotion-kicker">YOUR SEAT IS WAITING</span><strong>Pilih kategorinya.<br />Amankan tiketmu.</strong><span className="promotion-link">Pilih tiket<Icon name="arrow" /></span><span className="promo-ticket-art" aria-hidden="true"><Icon name="ticket" /><small>ADMIT ONE</small></span></a>
                <Link className="promotion-card promotion-order" to="/cek-pesanan"><span className="promotion-kicker">READY FOR THE SHOW?</span><strong>Sudah pesan?<br />Cek status tiketmu di sini.</strong><span className="promotion-link">Cek pesanan<Icon name="arrow" /></span><span className="promo-waves" aria-hidden="true"><i /><i /><i /><i /><i /><i /><i /></span></Link>
            </section>

            <section id="daftar-konser" className="concert-catalogue" aria-labelledby="catalogue-title">
                <div className="catalogue-heading"><div><p className="discovery-eyebrow">TEMUKAN PANGGUNGMU</p><h2 id="catalogue-title">Konser pilihan{ kota ? ` di ${kota}` : ' untukmu'}</h2></div><a className="pill-link" href="#daftar-konser" onClick={() => { setTab('semua'); setParams({}); }}>Lihat semua<Icon name="arrow" /></a></div>
                <div className="catalogue-toolbar">
                    <div className="catalogue-tabs" role="group" aria-label="Filter ketersediaan">{[['semua', 'Semua konser'], ['tersedia', 'Tiket tersedia'], ['habis', 'Tiket habis']].map(([value, label]) => <button key={value} type="button" aria-pressed={tab === value} className={tab === value ? 'active' : ''} onClick={() => setTab(value)}>{label}</button>)}</div>
                    <div className="catalogue-controls">
                        <label className="catalogue-search"><Icon name="search" /><input type="search" aria-label="Cari di daftar konser" placeholder="Cari konser" value={kataKunci} onChange={event => ubahPencarian(event.target.value)} /></label>
                        <select aria-label="Urutkan konser" value={urutan} onChange={event => setUrutan(event.target.value)}><option value="tanggal">Tanggal terdekat</option><option value="nama">Nama: A–Z</option><option value="harga">Harga terendah</option></select>
                        <div className="view-switch" role="group" aria-label="Tampilan konser"><button type="button" aria-label="Tampilan grid" aria-pressed={tampilan === 'grid'} onClick={() => setTampilan('grid')}><Icon name="grid" /></button><button type="button" aria-label="Tampilan daftar" aria-pressed={tampilan === 'list'} onClick={() => setTampilan('list')}><Icon name="list" /></button></div>
                    </div>
                </div>
                {memuat ? <div role="status" aria-label="Memuat daftar konser"><p className="meta">Menyiapkan panggung untukmu...</p><div className="poster-grid skeleton-grid">{[1, 2, 3, 4].map(n => <div key={n} className="skeleton-card" />)}</div></div>
                    : galat ? <div className="state state-error" role="alert"><h3>Konser belum dapat dimuat</h3><p>{galat}</p><button type="button" className="tombol" onClick={cobaLagi}>Coba lagi</button></div>
                    : tampil.length === 0 ? <div className="empty-state"><Icon name="music" /><h3>Konser tidak ditemukan</h3><p>{kataKunci || kota || tab !== 'semua' ? 'Coba kota, kata kunci, atau pilihan tiket lainnya.' : 'Nantikan konser berikutnya di TiketWar.'}</p>{(kataKunci || kota || tab !== 'semua') && <button type="button" className="tombol" onClick={() => { setParams({}); setTab('semua'); }}>Reset filter</button>}</div>
                    : <><p className="catalogue-count" role="status">{tampil.length} konser ditemukan</p><div className={`poster-grid ${tampilan === 'list' ? 'poster-list' : ''}`}>{tampil.map((item, index) => <Poster key={item.id} item={item} index={index} />)}</div></>}
            </section>

            <section className="booking-feature" aria-labelledby="feature-title"><div><p className="discovery-eyebrow">DARI LAYAR KE DEPAN PANGGUNG</p><h2 id="feature-title">Momen terbaik<br />dimulai dari satu tiket.</h2><p>Temukan konser, pilih kategori yang pas, dan bersiap menikmati pertunjukan favoritmu.</p><a className="tombol" href="#daftar-konser">Jelajahi konser<Icon name="arrow" /></a></div><div className="feature-ticket" aria-hidden="true"><Icon name="ticket" /><span>TIKETWAR / LIVE</span><strong>SEE YOU<br />AT THE SHOW.</strong><span className="ticket-perforation" /></div></section>
            <section id="cara-pesan" className="how-to-book" aria-labelledby="how-title"><h2 id="how-title">Siap untuk konser berikutnya?</h2><div className="how-grid">{[['01', 'Temukan konsermu', 'Cari konser berdasarkan nama atau kota favoritmu.', 'music'], ['02', 'Pilih kategori tiket', 'Lihat harga dan ketersediaan, lalu isi data pemesan.', 'ticket'], ['03', 'Simpan kode pesanan', 'Gunakan kode pesanan untuk memantau status pembayaran.', 'calendar']].map(([n, title, text, icon]) => <article key={n}><span className="how-number">{n}</span><Icon name={icon} /><h3>{title}</h3><p>{text}</p></article>)}</div></section>
        </>
    );
}
