import { laravelUrl } from './config.mjs';
import { useEffect, useState } from 'react';
import { Link, NavLink, Route, Routes, useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import DaftarKonser from './pages/DaftarKonser.jsx';
import DetailKonser from './pages/DetailKonser.jsx';
import CekPesanan from './pages/CekPesanan.jsx';
import Icon from './components/Icon.jsx';
import { DiscoveryProvider, useDiscovery } from './context/DiscoveryContext.jsx';

function CustomerShell() {
    const { daftarKota } = useDiscovery();
    const [params] = useSearchParams();
    const navigate = useNavigate();
    const location = useLocation();
    const [headerQuery, setHeaderQuery] = useState('');
    const beranda = location.pathname === '/';
    useEffect(() => {
        if (location.hash) {
            const target = document.getElementById(location.hash.slice(1));
            target?.scrollIntoView({ behavior: 'auto' });
        } else {
            window.scrollTo({ top: 0, behavior: 'auto' });
        }
    }, [location.pathname, location.hash]);

    function pilihKota(event) {
        const next = new URLSearchParams(params);
        event.target.value ? next.set('kota', event.target.value) : next.delete('kota');
        navigate(`/?${next.toString()}#daftar-konser`);
    }

    return (
        <div className="app">
            <a className="skip-link" href="#main-content">Lewati ke konten</a>
            <header className="topbar cinema-header">
                <div className="topbar-inner">
                    <div className="header-identity">
                        <Link to="/" className="brand"><span className="brand-icon"><Icon name="ticket" /></span><span>TiketWar<span className="brand-accent">.</span></span></Link>
                        <label className="header-city"><Icon name="pin" /><select aria-label="Pilih kota konser" value={params.get('kota') || ''} onChange={pilihKota}><option value="">Semua kota</option>{daftarKota.map(kota => <option key={kota} value={kota}>{kota}</option>)}</select></label>
                    </div>
                    <nav className="topbar-nav" aria-label="Navigasi utama">
                        <a href="/#pilihan"><Icon name="music" />Sorotan</a>
                        <NavLink to="/cek-pesanan">Cek Pesanan</NavLink>
                        <a href={`${laravelUrl}/login`} className="admin-login-link">Login Admin<Icon name="arrow" /></a>
                    </nav>
                </div>
                {!beranda && <div className="header-second-row">
                    <form className="discovery-search compact-search" onSubmit={event => { event.preventDefault(); navigate(`/?q=${encodeURIComponent(headerQuery)}#daftar-konser`); }}>
                        <Icon name="search" /><input aria-label="Cari konser" placeholder="Cari konser atau kota" value={headerQuery} onChange={event => setHeaderQuery(event.target.value)} /><button type="submit" aria-label="Cari"><Icon name="arrow" /></button>
                    </form>
                    <nav className="header-shortcuts" aria-label="Jelajahi TiketWar"><Link to="/#daftar-konser"><Icon name="music" />Konser</Link><Link to="/cek-pesanan"><Icon name="ticket" />Pesanan</Link><Link to="/#cara-pesan"><Icon name="help" />Cara pesan</Link></nav>
                </div>}
            </header>

            <main id="main-content" className={`container ${beranda ? 'discovery-container' : ''}`}>
                <Routes>
                    <Route path="/" element={<DaftarKonser />} />
                    <Route path="/konser/:id" element={<DetailKonser />} />
                    <Route path="/cek-pesanan" element={<CekPesanan />} />
                    <Route path="*" element={<div className="empty-state"><h1>404</h1><h2>Halaman tidak ditemukan</h2><p>Halaman yang kamu cari tidak tersedia.</p><Link to="/" className="tombol">Kembali ke beranda</Link></div>} />
                </Routes>
            </main>

            <nav className="mobile-nav" aria-label="Navigasi mobile"><NavLink to="/" end><Icon name="home" />Beranda</NavLink><Link to="/#daftar-konser"><Icon name="music" />Konser</Link><NavLink to="/cek-pesanan"><Icon name="ticket" />Pesanan</NavLink></nav>
            <footer className="footer"><div className="footer-inner"><div><div className="footer-brand">TiketWar<span className="brand-accent">.</span></div><p>Temukan panggungmu. Rayakan momenmu.</p><p>&copy; {new Date().getFullYear()} TiketWar &middot; Praktikum PAW / Kelompok 1</p></div><nav className="footer-nav" aria-label="Navigasi footer"><Link to="/#daftar-konser">Jelajahi Konser</Link><Link to="/cek-pesanan">Cek Pesanan</Link><a href={`${laravelUrl}/login`}>Administrator</a></nav></div></footer>
        </div>
    );
}

export default function App() {
    return <DiscoveryProvider><CustomerShell /></DiscoveryProvider>;
}
