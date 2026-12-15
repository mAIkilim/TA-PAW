import test from 'node:test';
import assert from 'node:assert/strict';
import { httpUrl, laravelUrl, apiBase } from '../src/config.mjs';
import viteConfig from '../vite.config.js';

test('public Laravel navigation has a safe local default and rejects unsafe protocols', () => {
    assert.equal(laravelUrl, 'http://127.0.0.1:8000');
    assert.equal(httpUrl('http://localhost:9000/', 'fallback'), 'http://localhost:9000');
    for (const value of ['javascript:alert(1)', 'https://user:password@example.test', 'invalid', 'https://example.test/?token=secret']) {
        assert.equal(httpUrl(value, 'fallback'), 'fallback');
    }
});

test('Vite dev and preview both proxy relative API calls', () => {
    const config = viteConfig({ mode: 'development' });
    assert.equal(config.server.port, 5173);
    assert.equal(config.preview.port, 4173);
    assert.equal(config.server.proxy['/api'].target, 'http://127.0.0.1:8000');
    assert.deepEqual(config.server.proxy, config.preview.proxy);
});

test('API base supports relative and absolute URLs without duplicate trailing slashes', () => {
    assert.equal(apiBase(undefined), '/api');
    assert.equal(apiBase('/api/'), '/api');
    assert.equal(apiBase('http://localhost:9000/api/'), 'http://localhost:9000/api');
    assert.equal(apiBase('javascript:alert(1)'), '/api');
    assert.equal(apiBase('//untrusted.example/api'), '/api');
});
