import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/app.css';
createInertiaApp({ resolve: async (name) => { const pages = import.meta.glob<{ default: ComponentType }>('./pages/**/*.tsx'); const page = pages[`./pages/${name}.tsx`]; if (!page) throw new Error(`Page not found: ${name}`); return (await page()).default; }, setup({ el, App, props }) { createRoot(el).render(<App {...props} />); }, title: (title) => title ? `${title} — Lokal` : 'Lokal' });
