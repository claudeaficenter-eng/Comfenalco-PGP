import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Vite 6 + Tailwind 3 (vía PostCSS): compatibles con el Node 18 de Laragon.
// Compilar: npm run build  → public/build (en producción no hace falta Node).
export default defineConfig(({ command }) => ({
    // Permite que el CSS encuentre las fuentes incluso al servir Laravel en una subcarpeta.
    base: command === 'build' ? './' : undefined,
    plugins: [
        laravel({
            input: ['resources/css/app.css'],
            refresh: true,
        }),
    ],
}));
