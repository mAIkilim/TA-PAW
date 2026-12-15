
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { ambilJson, rupiah } from '../api.js';
import Icon from '../components/Icon.jsx';

const labelStatus = {
    menunggu_bayar: 'Menunggu pembayaran',
    lunas: 'Lunas',
    batal: 'Dibatalkan',
};

export default function CekPesanan() {
    const [kode, setKode] = useState('');
    const [hasil, setHasil] = useState(null);
    const [galat, setGalat] = useState(null);
    const [mencari, setMencari] = useState(false);

    async function cari(e) {
        e.preventDefault();

        if (mencari) return;

        const kodeBersih = kode.trim().toUpperCase();

        setHasil(null);
        setGalat(null);
        setMencari(true);

        try {
            const data = await ambilJson(
                `/pesanan/cek/${encodeURIComponent(kodeBersih)}`
            );

            setHasil(data.data);
        } catch (err) {
            setGalat(err.message);
        } finally {
            setMencari(false);
        }
    }

    return (
        <div className="tracking-page">
            <section className="tracking-hero">
                <div className="tracking-icon">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.6"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="10" cy="10" r="6" />
                        <path d="m15 15 5 5" />
                        <path d="M10 7v6M7 10h6" />
                    </svg>
                </div>

                <div className="eyebrow">
                    Track your order
                </div>

                <h1>Cek Pesanan</h1>

                <p>
                    Pantau status pemesanan tiket konsermu
                    dengan mudah menggunakan kode pesanan.
                </p>
            </section>

            <section className="form-pesanan tracking-form">
                <h2>Temukan pesananmu</h2>

                <p className="meta">
                    Masukkan kode 12 karakter yang kamu
                    terima setelah melakukan pemesanan.
                </p>

                <form onSubmit={cari}>
                    <label>
                        Kode pesanan

                        <input
                            className="tracking-input"
                            type="text"
                            value={kode}
                            onChange={(e) =>
                                setKode(e.target.value.toUpperCase())
                            }
                            placeholder="A1B2C3D4E5F6"
                            minLength={12}
                            maxLength={12}
                            pattern="[A-Za-z0-9]{12}"
                            autoComplete="off"
                            spellCheck={false}
                            disabled={mencari}
                            required
                        />
                    </label>

                    <button
                        type="submit"
                        className="tombol tombol-full"
                        disabled={mencari}
                    >
                        {mencari
                            ? 'Mencari pesanan...'
                            : 'Cek Status Pesanan'}
                    </button>
                </form>

                {galat && (
                    <div
                        className="state state-error"
                        role="alert"
                    >
                        <strong>Pencarian gagal</strong>
                        <p>{galat}</p>
                    </div>
                )}

                {mencari && (
                    <p className="state" role="status">
                        Sedang mencari pesananmu...
                    </p>
                )}

                {!hasil && !galat && !mencari && (
                    <div className="tracking-help">
                        <strong>Di mana kode pesananku?</strong>

                        <p>
                            Kode pesanan ditampilkan setelah
                            kamu berhasil memesan tiket konser.
                            Gunakan kode tersebut untuk melihat
                            detail dan status pesanan.
                        </p>
                    </div>
                )}
            </section>

            {hasil && (
                <article className="hasil-cek result-ticket">
                    <div className="result-header">
                        <div className="eyebrow">
                            Order information
                        </div>

                        <h2>{hasil.konser || 'Konser'}</h2>

                        <span
                            className={`order-status status-${hasil.status}`}
                        >
                            {labelStatus[hasil.status] || hasil.status}
                        </span>
                    </div>

                    <div className="result-body">
                        <ol className="order-progress" aria-label="Progres pesanan">
                            <li className="complete"><span><Icon name="check" /></span>Pesanan dibuat</li>
                            <li className={hasil.status === 'lunas' ? 'complete' : hasil.status === 'batal' ? 'cancelled' : 'current'}><span aria-hidden="true">{hasil.status === 'batal' ? <Icon name="close" /> : hasil.status === 'lunas' ? <Icon name="check" /> : '2'}</span>{hasil.status === 'batal' ? 'Dibatalkan' : 'Pembayaran'}</li>
                            <li className={hasil.status === 'lunas' ? 'complete' : ''}><span aria-hidden="true">{hasil.status === 'lunas' ? <Icon name="check" /> : '3'}</span>Lunas</li>
                        </ol>
                        <div className="result-code">
                            <span>Kode pesanan</span>
                            <strong className="kode">
                                {hasil.kode_pesanan}
                            </strong>
                        </div>

                        <div className="result-details">
                            <div className="summary-row">
                                <span>Jenis tiket</span>
                                <strong>
                                    {hasil.jenis_tiket || '-'}
                                </strong>
                            </div>

                            <div className="summary-row">
                                <span>Jumlah tiket</span>
                                <strong>
                                    {hasil.jumlah} tiket
                                </strong>
                            </div>

                            <div className="summary-row">
                                <span>Tanggal pemesanan</span>
                                <strong>{hasil.dibuat}</strong>
                            </div>
                        </div>

                        <div className="summary-total">
                            <span>Total pesanan</span>
                            <strong>{rupiah(hasil.total)}</strong>
                        </div>

                        <div
                            className={
                                hasil.status === 'batal'
                                    ? 'state state-error'
                                    : hasil.status === 'lunas'
                                      ? 'state state-sukses'
                                      : 'state state-pending'
                            }
                            role="status"
                        >
                            {hasil.status === 'lunas'
                                ? 'Pesananmu telah lunas.'
                                : hasil.status === 'batal'
                                  ? 'Pesanan ini telah dibatalkan.'
                                  : hasil.status === 'menunggu_bayar'
                                    ? 'Pesananmu masih menunggu pembayaran.'
                                    : `Status: ${labelStatus[hasil.status] || hasil.status}`}
                        </div>
                    </div>
                </article>
            )}

            <div className="tracking-back">
                <Link to="/" className="tautan-kembali">
                    &larr; Kembali ke daftar konser
                </Link>
            </div>
        </div>
    );
}
