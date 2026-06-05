import { defineConfig, loadEnv } from 'vite';
import laravelPlugin from 'laravel-vite-plugin';
const laravel = laravelPlugin.default || laravelPlugin;

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const devHost = env.VITE_DEV_HOST || '0.0.0.0';
    const devPort = env.VITE_DEV_PORT ? Number(env.VITE_DEV_PORT) : 5173;
    const hmrHost = env.VITE_HMR_HOST || undefined;

    // When Vite binds to 0.0.0.0, Laravel's `public/hot` can end up with an
    // unusable URL (http://0.0.0.0:5173). Set an explicit origin so browsers
    // (including other devices on the LAN) can load assets correctly.
    const resolveOriginHost = () => {
        if (hmrHost) return hmrHost;
        if (devHost && devHost !== '0.0.0.0') return devHost;

        const appUrl = env.APP_URL || 'http://localhost';
        try {
            return new URL(appUrl).hostname || 'localhost';
        } catch {
            return 'localhost';
        }
    };

    const originHost = resolveOriginHost();
    const origin = env.VITE_DEV_SERVER_URL || `http://${originHost}:${devPort}`;

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            }),
        ],
        server: {
            host: devHost,
            port: devPort,
            origin,
            hmr: {
                host: originHost,
            },
        },
    };
});
