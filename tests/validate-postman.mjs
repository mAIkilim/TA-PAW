// Static contract validation only: sends no HTTP requests and runs no Postman assertions.
import fs from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';
const read = path => JSON.parse(fs.readFileSync(new URL(`../${path}`, import.meta.url), 'utf8'));
const collection = read('docs/postman/TiketWar.postman_collection.json');
const environment = read('docs/postman/TiketWar-Local.postman_environment.json');
assert.equal(collection.info.schema, 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json');
assert.equal(environment._postman_variable_scope, 'environment');
const keys = new Set(environment.values.map(value => value.key));
assert.equal(keys.size, environment.values.length);
for (const value of environment.values) if (value.type === 'secret') assert.equal(value.value, '', `Committed secret ${value.key}`);
// Feed actual routes: php artisan route:list --json --path=api | node tests/validate-postman.mjs
const routes = JSON.parse(fs.readFileSync(0, 'utf8').replace(/^\uFEFF/, ''));
let requests = 0, scripts = 0;
const names = new Set();
function validateScripts(events) {
    for (const event of events ?? []) {
        assert.ok(['test', 'prerequest'].includes(event.listen));
        new vm.Script(event.script.exec.join('\n')); scripts++;
    }
}
function walk(items) {
    for (const item of items) {
        if (item.item) { walk(item.item); continue; }
        requests++; assert.ok(!names.has(item.name)); names.add(item.name);
        const request = item.request;
        assert.ok(request.url.startsWith('{{base_url}}/'));
        const path = 'api' + request.url.replace('{{base_url}}', '').split('?')[0];
        const substituted = path.replace(/\{\{\w+\}\}/g, '123');
        const match = routes.find(route => route.method.split('|').includes(request.method)
            && new RegExp(`^${route.uri.replace(/\{[^}]+\}/g, '[^/]+')}$`).test(substituted));
        assert.ok(match, `${request.method} ${path} missing in actual API routes`);
        assert.ok(!path.includes('activity-log'), 'History has no API endpoint');
        validateScripts(item.event);
        if (request.body) {
            const body = JSON.parse(request.body.raw);
            if (path.endsWith('/pesanan') && request.method === 'POST') {
                for (const field of ['ticket_type_id', 'nama_pemesan', 'email', 'jumlah']) assert.ok(field in body);
                if (!item.name.includes('Required action key')) assert.ok('action_key' in body);
            }
        }
        for (const [, key] of JSON.stringify(request).matchAll(/\{\{(\w+)\}\}/g)) {
            assert.ok(keys.has(key) || key === 'negative_key', `Undefined placeholder ${key}`);
        }
    }
}
validateScripts(collection.event); walk(collection.item);
assert.equal(requests, 33);
console.log(`PASS STATIC: ${requests} requests match current Laravel routes; ${scripts} scripts compile; raw JSON bodies/placeholders/secret defaults valid. NOT EXECUTED in Postman; not official-schema/network assertion validation.`);
