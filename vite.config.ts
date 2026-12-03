import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Storefront: Livewire + Alpine (store.ts, which lazy-loads the 3D engine). Admin: Filament theme.
export default defineConfig({ plugins: [laravel({ input: ['resources/css/filament/admin/theme.css', 'resources/js/store.ts'], refresh: true }), tailwindcss()] });
