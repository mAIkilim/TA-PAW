const UUID_V4 = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

export function newActionKey() {
    return crypto.randomUUID();
}

export function checkoutState(concertId, storage = globalThis.sessionStorage) {
    try {
        const saved = JSON.parse(storage.getItem(`tiketwar:checkout:${concertId}`));
        if (saved && UUID_V4.test(saved.key)) return saved;
    } catch { /* Storage may be disabled; the current component still retains its key. */ }
    const state = { key: newActionKey(), state: 'new' };
    saveCheckout(concertId, state, storage);
    return state;
}

export function saveCheckout(concertId, state, storage = globalThis.sessionStorage) {
    // Never persist customer names, email, form payloads, or internal database IDs.
    const result = state.result ? {
        kode_pesanan: state.result.kode_pesanan, konser: state.result.konser,
        jenis_tiket: state.result.jenis_tiket, jumlah: state.result.jumlah,
        harga_satuan: state.result.harga_satuan, total: state.result.total,
        status: state.result.status, dibuat: state.result.dibuat,
    } : undefined;
    try {
        storage.setItem(`tiketwar:checkout:${concertId}`, JSON.stringify({ key: state.key, state: state.state, result }));
    } catch { /* Server idempotency does not depend on browser storage. */ }
}

export function bookingAttempt(form, key) {
    const payload = Object.freeze({
        action_key: key, ticket_type_id: Number(form.ticket_type_id),
        nama_pemesan: form.nama_pemesan, email: form.email, jumlah: Number(form.jumlah),
    });
    return Object.freeze({ payload, body: JSON.stringify(payload) });
}

export function quantityLimit(policy, stock) {
    return Math.max(0, Math.min(Number(policy) || 0, Number(stock) || 0));
}
