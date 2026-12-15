import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';
import { httpUrl } from './src/config.mjs';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, import.meta.dirname, '');
    const target = httpUrl(env.LARAVEL_API_PROXY_TARGET, 'http://127.0.0.1:8000');
    const proxy = { '/api': { target, changeOrigin: true } };
    return { plugins: [react()], server: { port: 5173, proxy }, preview: { port: 4173, proxy } };
});
