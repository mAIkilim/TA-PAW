export function httpUrl(value, fallback) {
    try {
        const url = new URL(value || fallback);
        if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password || url.search || url.hash) return fallback;
        return url.href.replace(/\/+$/, '');
    } catch { return fallback; }
}
export const laravelUrl = httpUrl(import.meta.env?.VITE_LARAVEL_URL, 'http://127.0.0.1:8000');

export function apiBase(value) {
    if (typeof value !== 'string' || !value.trim()) return '/api';
    if (value.startsWith('/') && !value.startsWith('//') && !/[?#\\]/.test(value)) return value.replace(/\/+$/, '');
    return httpUrl(value, '/api');
}
