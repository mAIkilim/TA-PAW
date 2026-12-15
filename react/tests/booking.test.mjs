import test from 'node:test';
import assert from 'node:assert/strict';
import { bookingAttempt, checkoutState, newActionKey, quantityLimit, saveCheckout } from '../src/booking.js';
import { ambilJson } from '../src/api.js';

const form = { ticket_type_id: '7', nama_pemesan: 'Fixture buyer', email: 'buyer@example.test', jumlah: '2' };
const storage = () => {
    const values = new Map();
    return { getItem: key => values.get(key) ?? null, setItem: (key, value) => values.set(key, value) };
};

test('quantity policy is limited by both current server cap and category stock', () => {
    assert.equal(quantityLimit(5, 40), 5);
    assert.equal(quantityLimit(5, 2), 2);
    assert.equal(quantityLimit(2, 40), 2);
    assert.equal(quantityLimit(5, 0), 0);
    assert.equal(quantityLimit(undefined, 50), 0);
});

test('a retry retains an immutable payload even if the editable form object changes', () => {
    const editable = { ...form };
    const key = newActionKey();
    const attempt = bookingAttempt(editable, key);
    editable.jumlah = 4;
    assert.equal(JSON.parse(attempt.body).jumlah, 2);
    assert.equal(JSON.parse(attempt.body).action_key, key);
    assert.throws(() => { attempt.payload.jumlah = 9; }, TypeError);
});

test('a pending checkout key survives tab reload; a new intentional action gets a new key', () => {
    const memory = storage();
    const initial = checkoutState(1, memory);
    saveCheckout(1, { key: initial.key, state: 'pending' }, memory);
    assert.equal(checkoutState(1, memory).key, initial.key);
    const next = newActionKey();
    saveCheckout(1, { key: next, state: 'new' }, memory);
    assert.notEqual(checkoutState(1, memory).key, initial.key);
});

test('stored receipts omit name, email, raw form payload and internal IDs', () => {
    const memory = storage();
    const key = newActionKey();
    saveCheckout(1, { key, state: 'complete', result: { kode_pesanan: 'ABCDEF123456', total: 400000,
        nama_pemesan: form.nama_pemesan, email: form.email, id: 1, ticket_type_id: 7 } }, memory);
    const saved = checkoutState(1, memory);
    assert.equal(saved.result.kode_pesanan, 'ABCDEF123456');
    assert.equal(saved.result.total, 400000);
    assert.equal('nama_pemesan' in saved.result, false);
    assert.equal('email' in saved.result, false);
    assert.equal('id' in saved.result, false);
    assert.equal('ticket_type_id' in saved.result, false);
});

test('transport retry after lost response sends exactly the same key and request body', async () => {
    const previous = globalThis.fetch;
    const attempt = bookingAttempt(form, newActionKey());
    const sent = [];
    globalThis.fetch = async (url, options) => {
        sent.push(options.body);
        if (sent.length === 1) throw new TypeError('Fixture response lost after commit');
        return new Response(JSON.stringify({ data: { kode_pesanan: 'ABCDEF123456' } }), { status: 201 });
    };
    try {
        await assert.rejects(ambilJson('/konser/1/pesanan', { method: 'POST', body: attempt.body }));
        const result = await ambilJson('/konser/1/pesanan', { method: 'POST', body: attempt.body });
        assert.equal(result.data.kode_pesanan, 'ABCDEF123456');
        assert.equal(sent[0], sent[1]);
    } finally { globalThis.fetch = previous; }
});

test('validation and conflict status are retained for checkout retry decisions', async () => {
    const previous = globalThis.fetch;
    try {
        for (const status of [422, 409]) {
            globalThis.fetch = async () => new Response(JSON.stringify({ message: 'Fixture error' }), { status });
            await assert.rejects(ambilJson('/konser/1/pesanan'), error => error.status === status);
        }
    } finally { globalThis.fetch = previous; }
});

test('a successful HTML/malformed response is not treated as booking success', async () => {
    const previous = globalThis.fetch;
    globalThis.fetch = async () => new Response('<html>wrong endpoint</html>', { status: 200 });
    try { await assert.rejects(ambilJson('/konser/1/pesanan'), /Respons server tidak valid/); }
    finally { globalThis.fetch = previous; }
});
