import { apiBase } from './config.mjs';

const BASE = apiBase(import.meta.env?.VITE_API_BASE);

// Satu pintu untuk semua permintaan API: header JSON, parsing respons, dan pesan error yang terbaca.
export async function ambilJson(path, opsi = {}) {
    const res = await fetch(`${BASE}${path}`, {
        ...opsi,
        headers: {
            Accept: 'application/json',
            ...(opsi.body ? { 'Content-Type': 'application/json' } : {}),
            ...opsi.headers,
        },
    });

    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
        // 422 Laravel mengirim {errors: {kolom: [pesan]}}; ambil semua pesan agar pengguna tahu penyebabnya.
        const pesanValidasi = data.errors ? Object.values(data.errors).flat().join(' ') : null;
        throw Object.assign(new Error(pesanValidasi || data.message || 'Terjadi kesalahan. Coba lagi dengan kunci aksi yang sama.'), { status: res.status });
    }

    if (!data || typeof data.data !== 'object' || data.data === null) {
        throw new Error('Respons server tidak valid. Ulangi permintaan dengan kunci aksi yang sama.');
    }

    return data;
}

export function rupiah(nilai) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(nilai);
}
