
import { useEffect, useRef, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ambilJson, rupiah } from '../api.js';
import { bookingAttempt, checkoutState, newActionKey, quantityLimit, saveCheckout } from '../booking.js';
import { useDiscovery } from '../context/DiscoveryContext.jsx';

const formAwal = {
    ticket_type_id: '',
    nama_pemesan: '',
    email: '',
    jumlah: 1,
};

function formatTanggal(tanggal) {
    if (!tanggal) return '-';

    const date = new Date(tanggal);

    if (Number.isNaN(date.getTime())) return tanggal;

    return date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    });
}

const labelStatus = {
    menunggu_bayar: 'Menunggu pembayaran',
    lunas: 'Lunas',
    batal: 'Dibatalkan',
};

export default function DetailKonser() {
    const { id } = useParams();
    const { cobaLagi: refreshCatalogue } = useDiscovery();
    const actionKey = useRef(null);
    const attempt = useRef(null);
    const inFlight = useRef(false);
    const activeConcert = useRef(id);
    const [retryPending, setRetryPending] = useState(false);
    const [recovery, setRecovery] = useState(false);
    const [refreshWarning, setRefreshWarning] = useState(null);
    const [conflict, setConflict] = useState(false);

    const [konser, setKonser] = useState(null);
    const [memuat, setMemuat] = useState(true);
    const [galat, setGalat] = useState(null);

    const [form, setForm] = useState(formAwal);
    const [mengirim, setMengirim] = useState(false);
    const [pesanSukses, setPesanSukses] = useState(null);
    const [pesanGalat, setPesanGalat] = useState(null);

    useEffect(() => {
        let batal = false;
        activeConcert.current = id;
        inFlight.current = false;
        setMengirim(false);
        setConflict(false);

        setMemuat(true);
        setGalat(null);
        setForm(formAwal);
        setPesanSukses(null);
        setPesanGalat(null);
        setRefreshWarning(null);
        attempt.current = null;
        const saved = checkoutState(id);
        actionKey.current = saved.key;
        setPesanSukses(saved.state === 'complete' ? saved.result : null);
        setRecovery(saved.state === 'pending');
        setRetryPending(false);

        ambilJson(`/konser/${id}`)
            .then((hasil) => {
                if (batal) return;

                setKonser(hasil.data);

                const categories = hasil.data.ticket_types || [];
                const tersedia = categories.find((tipe) => tipe.sisa > 0) || (saved.state === 'pending' ? categories[0] : null);

                if (tersedia) {
                    setForm({
                        ...formAwal,
                        ticket_type_id: tersedia.id,
                    });
                }
            })
            .catch((e) => {
                if (!batal) setGalat(e.message);
            })
            .finally(() => {
                if (!batal) setMemuat(false);
            });

        return () => {
            batal = true;
            activeConcert.current = null;
        };
    }, [id]);

    function ubah(perubahan) {
        setForm((lama) => ({
            ...lama,
            ...perubahan,
        }));
    }

    async function kirim(e) {
        e.preventDefault();

        if (inFlight.current) return;

        const flight = {};
        inFlight.current = flight;
        const checkoutId = id;
        const key = actionKey.current;
        if (!attempt.current) attempt.current = bookingAttempt(form, actionKey.current);
        const body = attempt.current.body;
        saveCheckout(id, { key: actionKey.current, state: 'pending' });
        setRetryPending(true);
        setMengirim(true);
        setPesanSukses(null);
        setPesanGalat(null);

        try {
            const hasil = await ambilJson(
                `/konser/${id}/pesanan`,
                {
                    method: 'POST',
                    body,
                }
            );

            saveCheckout(checkoutId, { key, state: 'complete', result: hasil.data });
            refreshCatalogue();
            if (activeConcert.current !== checkoutId || inFlight.current !== flight) return;
            setPesanSukses(hasil.data);
            attempt.current = null;
            setRetryPending(false);
            setRecovery(false);
            // Replay must never subtract stock locally a second time.
            try {
                const latest = await ambilJson(`/konser/${id}`);
                if (activeConcert.current === checkoutId && inFlight.current === flight) setKonser(latest.data);
            } catch {
                if (activeConcert.current === checkoutId && inFlight.current === flight) setRefreshWarning('Pesanan berhasil. Stok terbaru belum dapat dimuat; muat ulang sebelum memesan lagi.');
            }
        } catch (err) {
            if (activeConcert.current !== checkoutId || inFlight.current !== flight) return;
            setPesanGalat(err.message);
            setConflict(err.status === 409);
            if ([422, 404, 429].includes(err.status)) {
                attempt.current = null;
                setRetryPending(false);
                saveCheckout(id, { key: actionKey.current, state: 'new' });
            }
        } finally {
            if (inFlight.current === flight) {
                inFlight.current = false;
                if (activeConcert.current === checkoutId) setMengirim(false);
            }
        }
    }

    function mulaiBaru() {
        actionKey.current = newActionKey();
        saveCheckout(id, { key: actionKey.current, state: 'new' });
        attempt.current = null;
        setRetryPending(false);
        setRecovery(false);
        setPesanSukses(null);
        setPesanGalat(null);
        setConflict(false);
        const available = (konser?.ticket_types || []).find(type => type.sisa > 0);
        setForm({ ...formAwal, ticket_type_id: available?.id || '' });
    }

    function perbaikiPemulihan() {
        // Correct the original payload without discarding its durable action key.
        attempt.current = null;
        setRetryPending(false);
        setRecovery(true);
        setConflict(false);
    }

    if (memuat) {
        return (
            <p className="state" role="status">
                Memuat detail konser...
            </p>
        );
    }

    if (galat || !konser) {
        return (
            <>
                <Link to="/" className="tautan-kembali">
                    &larr; Kembali ke daftar konser
                </Link>

                <p className="state state-error" role="alert">
                    Konser tidak ditemukan atau gagal dimuat.
                    {galat && ` ${galat}`}
                </p>
            </>
        );
    }

    const daftarTipe = konser.ticket_types || [];

    const tipeTerpilih = daftarTipe.find(
        (tipe) => Number(tipe.id) === Number(form.ticket_type_id)
    );

    const bisaPesan = daftarTipe.some(
        (tipe) => tipe.sisa > 0
    );

    const jumlah = Number(form.jumlah);
    const batas = quantityLimit(konser.batas_pembelian, tipeTerpilih?.sisa);

    const estimasi =
        tipeTerpilih && jumlah > 0
            ? Number(tipeTerpilih.harga) * jumlah
            : 0;

    return (
        <>
            <Link to="/" className="tautan-kembali">
                &larr; Kembali ke daftar konser
            </Link>

            <div className="detail-layout">
                <div className="detail-main">
                    <div
                        className={`card-art detail-art art-${Number(konser.id) % 5}`}
                    >
                        <span className="art-label">
                            TIKETWAR / LIVE EXPERIENCE
                        </span>

                        <div className="art-title">
                            {konser.nama}
                        </div>
                    </div>

                    <article className="detail">
                        <div className="eyebrow">
                            Live concert
                        </div>

                        <h1>{konser.nama}</h1>

                        <p
                            className={
                                konser.sisa > 0
                                    ? 'stok'
                                    : 'stok stok-habis'
                            }
                        >
                            {konser.sisa > 0
                                ? `${konser.sisa} tiket tersedia`
                                : daftarTipe.length === 0 ? 'Belum tersedia' : 'Tiket habis'}
                        </p>

                        <div className="info-divider" />

                        <h2>Informasi acara</h2>

                        <div className="event-info-list">
                            <div className="event-info-item">
                                <div className="info-icon">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.7"
                                        aria-hidden="true"
                                    >
                                        <path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0z" />
                                        <circle cx="12" cy="10" r="2.5" />
                                    </svg>
                                </div>

                                <div>
                                    <span className="meta">
                                        Lokasi
                                    </span>
                                    <strong>{konser.kota}</strong>
                                </div>
                            </div>

                            <div className="event-info-item">
                                <div className="info-icon">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.7"
                                        aria-hidden="true"
                                    >
                                        <rect
                                            x="3"
                                            y="5"
                                            width="18"
                                            height="16"
                                            rx="3"
                                        />
                                        <path d="M3 10h18M8 3v4m8-4v4" />
                                    </svg>
                                </div>

                                <div>
                                    <span className="meta">
                                        Tanggal konser
                                    </span>
                                    <strong>
                                        {formatTanggal(konser.tanggal)}
                                    </strong>
                                </div>
                            </div>

                            <div className="event-info-item">
                                <div className="info-icon">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.7"
                                        aria-hidden="true"
                                    >
                                        <circle cx="12" cy="8" r="4" />
                                        <path d="M4 21v-2a8 8 0 0 1 16 0v2" />
                                    </svg>
                                </div>

                                <div>
                                    <span className="meta">
                                        Promotor
                                    </span>
                                    <strong>
                                        {konser.promotor || '-'}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </article>

                    <article className="detail">
                        <h2>Kategori tiket</h2>

                        <p className="meta">
                            Pilihan tiket yang tersedia untuk konser ini.
                        </p>

                        {daftarTipe.length === 0 ? (
                            <p className="state">
                                Belum ada kategori tiket.
                            </p>
                        ) : (
                            <div className="ticket-list">
                                {daftarTipe.map((tipe) => (
                                    <button
                                        type="button"
                                        disabled={mengirim || retryPending || (tipe.sisa < 1 && !recovery)}
                                        aria-pressed={Number(form.ticket_type_id) === Number(tipe.id)}
                                        onClick={() => ubah({ ticket_type_id: tipe.id, jumlah: 1 })}
                                        className={`ticket-option ${Number(form.ticket_type_id) === Number(tipe.id) ? 'selected' : ''}`}
                                        key={tipe.id}
                                    >
                                        <span className="ticket-option-info">
                                            <strong>{tipe.nama}</strong>

                                            <span className="ticket-option-info">
                                                <span
                                                    className={
                                                        tipe.sisa > 0
                                                            ? 'stok'
                                                            : 'stok stok-habis'
                                                    }
                                                >
                                                    {tipe.sisa > 0
                                                        ? `Sisa ${tipe.sisa} tiket`
                                                        : 'Habis'}
                                                </span>
                                            </span>
                                        </span>

                                        <strong className="ticket-price">
                                            {rupiah(tipe.harga)}
                                        </strong>
                                    </button>
                                ))}
                            </div>
                        )}
                    </article>
                </div>

                <section className="form-pesanan booking-panel">
                    <div className="eyebrow">
                        Reservation
                    </div>

                    <h2>Pesan Tiket</h2>

                    <p className="meta">
                        Lengkapi informasi berikut untuk memesan tiket.
                    </p>

                    {pesanSukses && (
                        <div
                            className="state state-sukses order-success"
                            role="status"
                        >
                            <h3>Pesanan berhasil dibuat!</h3>

                            <p>Simpan kode pesanan berikut.</p>

                            <div className="order-code">
                                {pesanSukses.kode_pesanan}
                            </div>

                            <p>
                                Jenis tiket:{' '}
                                {pesanSukses.jenis_tiket || '-'}
                            </p>

                            <p>
                                Status:{' '}
                                {labelStatus[pesanSukses.status] ||
                                    pesanSukses.status}
                            </p>

                            <p>
                                Total:{' '}
                                <strong>
                                    {rupiah(pesanSukses.total)}
                                </strong>
                            </p>

                            <Link to="/cek-pesanan">
                                Cek status pesanan &rarr;
                            </Link>
                        </div>
                    )}

                    {pesanGalat && (
                        <p className="state state-error" role="alert">
                            {pesanGalat}
                        </p>
                    )}

                    {refreshWarning && <p className="state state-pending" role="status">{refreshWarning}</p>}
                    {recovery && <p className="state state-pending">Pemesanan sebelumnya mungkin sudah diproses. Isi data yang sama untuk memulihkan hasil dengan kunci aksi yang tersimpan.</p>}
                    {retryPending && !mengirim && <div className="state state-pending" role="status"><p>Hasil belum dapat dipastikan. Coba lagi untuk mengirim data dan kunci aksi yang sama; jangan membuat checkout baru untuk mengulang pesanan ini.</p>{conflict && <button type="button" className="tombol" onClick={perbaikiPemulihan}>Perbaiki data pemesanan sebelumnya</button>} <button type="button" className="tombol" onClick={mulaiBaru}>Mulai pembelian berbeda</button></div>}
                    {pesanSukses ? (
                        <button type="button" className="tombol tombol-full" onClick={mulaiBaru} disabled={mengirim || Boolean(refreshWarning)}>Pesan tiket lagi</button>
                    ) : !bisaPesan && !retryPending && !recovery ? (
                        <div className="state state-error">
                            {daftarTipe.length === 0
                                ? 'Konser ini belum memiliki jenis tiket.'
                                : 'Seluruh tiket konser ini telah habis.'}
                        </div>
                    ) : (
                        <form onSubmit={kirim}>
                            <label>
                                Jenis tiket
                                <select
                                    value={form.ticket_type_id}
                                    onChange={(e) =>
                                        ubah({
                                            ticket_type_id: e.target.value,
                                            jumlah: 1,
                                        })
                                    }
                                    disabled={mengirim || retryPending}
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih kategori tiket
                                    </option>

                                    {daftarTipe.map((tipe) => (
                                        <option
                                            key={tipe.id}
                                            value={tipe.id}
                                            disabled={tipe.sisa < 1 && !recovery}
                                        >
                                            {tipe.nama} -{' '}
                                            {rupiah(tipe.harga)}
                                            {' '}(sisa {tipe.sisa})
                                        </option>
                                    ))}
                                </select>
                            </label>

                            <label>
                                Nama lengkap
                                <input
                                    type="text"
                                    placeholder="Masukkan nama lengkap"
                                    autoComplete="name"
                                    value={form.nama_pemesan}
                                    onChange={(e) =>
                                        ubah({
                                            nama_pemesan: e.target.value,
                                        })
                                    }
                                    disabled={mengirim || retryPending}
                                    required
                                    maxLength={100}
                                />
                            </label>

                            <label>
                                Email
                                <input
                                    type="email"
                                    placeholder="nama@email.com"
                                    autoComplete="email"
                                    value={form.email}
                                    onChange={(e) =>
                                        ubah({
                                            email: e.target.value,
                                        })
                                    }
                                    disabled={mengirim || retryPending}
                                    required
                                    maxLength={100}
                                />
                            </label>

                            <label>
                                Jumlah tiket
                                <input
                                    type="number"
                                    min="1"
                                    max={recovery ? undefined : batas}
                                    value={form.jumlah}
                                    onChange={(e) =>
                                        ubah({
                                            jumlah: e.target.value,
                                        })
                                    }
                                    disabled={mengirim || retryPending}
                                    required
                                />
                            </label>

                            <p className="booking-note">Maksimal {konser.batas_pembelian} tiket per pesanan. {recovery ? 'Data lama digunakan untuk memulihkan hasil.' : `Kategori terpilih: maksimal ${batas} tiket sesuai stok.`}</p>
                            <div className="booking-summary">
                                <h3>Ringkasan pemesanan</h3>

                                <div className="summary-row">
                                    <span>Harga satuan</span>
                                    <strong>
                                        {rupiah(tipeTerpilih?.harga ?? 0)}
                                    </strong>
                                </div>

                                <div className="summary-row">
                                    <span>Jumlah tiket</span>
                                    <strong>
                                        {jumlah > 0 ? jumlah : 0}
                                    </strong>
                                </div>

                                <div className="summary-total">
                                    <span>Estimasi total</span>
                                    <strong>{rupiah(estimasi)}</strong>
                                </div>
                            </div>

                            <button
                                type="submit"
                                className="tombol tombol-full"
                                disabled={
                                    mengirim ||
                                    (!retryPending && !recovery && (!bisaPesan || batas < 1 || jumlah > batas))
                                }
                            >
                                {mengirim
                                    ? 'Memproses pesanan...'
                                    : retryPending ? 'Coba lagi dengan aksi yang sama' : recovery ? 'Pulihkan hasil pemesanan' : 'Pesan Sekarang'}
                            </button>

                            <p className="booking-note">
                                Simpan kode pesanan setelah pemesanan
                                berhasil untuk mengecek status tiketmu.
                            </p>
                        </form>
                    )}
                </section>
            </div>
        </>
    );
}
