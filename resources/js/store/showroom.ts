import type { Mode, Showroom as Room, ShowroomCategory, ShowroomProduct, ShowroomVariant } from '../showroom3d/engine';
import type { Magic } from './alpine';

type Boot = {
    locale: string; currency: string; categories: ShowroomCategory[]; count: number; checkout: string;
    store: { name: string; logo: string | null };
};
type State = ReturnType<typeof state>;

const webglOk = () => {
    try { const c = document.createElement('canvas'); return !!(c.getContext('webgl2') || c.getContext('webgl')); } catch { return false; }
};

function state(boot: Boot) {
    const ar = boot.locale === 'ar';
    const hour = new Date().getHours();
    return {
        ...boot,
        ar,
        webgl: webglOk(),
        mode: 'street' as Mode,
        product: null as ShowroomProduct | null,
        total: 0,
        color: 0,
        sizing: false,
        busy: null as number | null,
        notice: null as { ok: boolean; text: string } | null,
        // `?in` (checkout's back links) skips the street and the walk-in: straight into the hall.
        direct: new URLSearchParams(window.location.search).has('in'),
        outside: true,
        night: hour >= 18 || hour < 4,
        narrow: window.matchMedia('(max-aspect-ratio: 19/20)').matches,
        touch: window.matchMedia('(pointer: coarse)').matches,
        hallAt: 0,
        entering: false,
        /** Cover shown until the 3D shop has its textures (only when skipping the street). */
        loading: false,
    };
}

/**
 * The 3D shop overlay (Alpine). The three.js engine is loaded on demand, so the other
 * storefront pages never download it. "Add to bag" is the Livewire `add` action.
 */
export function showroom(boot: Boot) {
    let room: Room | null = null;
    let openId: number | null = null;
    const t = (en: string, ar: string) => boot.locale === 'ar' ? ar : en;
    const money = new Intl.NumberFormat(boot.locale === 'ar' ? 'ar-EG' : 'en-US', { maximumFractionDigits: 2 });

    const component = state(boot);
    const methods = {
        t,
        fmt: (value: number) => money.format(value),
        get multi(): boolean { return boot.categories.length > 1; },

        async init(this: State & Magic & { enter(): Promise<void> }) {
            this.outside = !this.direct || !this.webgl;
            const query = window.matchMedia('(max-aspect-ratio: 19/20)');
            query.addEventListener('change', () => { this.narrow = query.matches; });
            if (!this.webgl) { this.outside = false; return; }
            const { createShowroom } = await import('../showroom3d/engine');
            room = createShowroom(this.$refs.host, { categories: boot.categories, arabic: this.ar }, {
                mode: mode => { this.mode = mode; },
                hall: index => { this.hallAt = index; },
                product: (product, index, total) => {
                    // Same product (another colour came to the front): keep the size picker as it is.
                    if (!product || product.id !== openId) { this.sizing = false; this.notice = null; }
                    openId = product?.id ?? null;
                    this.product = product; this.total = total; this.color = Math.max(0, index);
                },
            });
            const ready = room.ready;
            if (this.direct) {
                // Straight into the hall, but behind a cover until textures and lighting are in.
                this.entering = true; this.loading = true;
                room.enter(0, true);
                window.history.replaceState(window.history.state, '', window.location.pathname); // a reload shows the street again
                await ready;
                this.loading = false;
            } else {
                // The street photo stays up at least 2.5 s, and until the shop behind it has loaded.
                await Promise.all([ready, new Promise(r => window.setTimeout(r, 2500))]);
                this.enter();
            }
        },
        destroy() { room?.dispose(); room = null; },

        /** Shutter snaps up, the street photo rushes past the screen edges while the camera walks in. */
        async enter(this: State & Magic) {
            const street = this.$refs.street, doorway = this.$refs.doorway;
            if (!street || !doorway || !room || this.entering) return;
            this.entering = true;
            await room.ready; // a tap on the street before the shop has loaded waits for it
            const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const run = (el: Element | undefined, frames: Keyframe[], options: KeyframeAnimationOptions) =>
                el ? el.animate(frames, { fill: 'forwards', ...options, ...(still ? { duration: 0, delay: 0 } : {}) }).finished.catch(() => undefined) : Promise.resolve();
            const f = street.getBoundingClientRect(), d = doorway.getBoundingClientRect();
            const cx = d.left - f.left + d.width / 2, cy = d.top - f.top + d.height / 2;
            const s = 1.1 * Math.max(f.width / d.width, f.height / d.height);
            street.style.transformOrigin = '0 0';
            run(this.$refs.shutter, [
                { transform: 'translateY(0)', easing: 'cubic-bezier(.3,0,.6,1)' },
                { transform: 'translateY(2%)', offset: .12, easing: 'cubic-bezier(.6,0,.2,1)' },
                { transform: 'translateY(-100%)' },
            ], { duration: 700, easing: 'linear' });
            room.enter(350);
            await run(street, [
                { transform: 'translate(0px, 0px) scale(1)', filter: 'blur(0px)', easing: 'cubic-bezier(.72,0,.28,1)' },
                { transform: `translate(${f.width / 2 - s * cx}px, ${f.height / 2 - s * cy}px) scale(${s})`, filter: 'blur(5px)' },
            ], { duration: 1150, delay: 400, easing: 'linear' });
            this.outside = false;
        },

        back() { room?.back(); },
        tab(this: State, index: number) { if (index === this.hallAt) room?.openBooth(index); else room?.focusBooth(index); },
        close(this: State) { if (room) room.closeProduct(); else this.product = null; },
        /** No-WebGL fallback: pick a product from the plain grid. */
        pick(this: State, product: ShowroomProduct) { this.product = product; this.total = product.colors.length; this.color = 0; this.sizing = false; this.notice = null; },
        pickColor(this: State, index: number) { this.color = index; room?.pickColor(index); },

        get showBack(): boolean { const s = this as unknown as State & { multi: boolean }; return (s.multi && s.mode === 'booth') || s.mode === 'fixture' || s.mode === 'product'; },
        get hint(): string {
            const s = this as unknown as State & { multi: boolean };
            if (!s.webgl) return '';
            if (s.outside) return t('Tap to enter', 'اضغط للدخول');
            switch (s.mode) {
                case 'hall': return s.narrow && s.multi ? t('Swipe · tap the booth to go in', 'اسحب · اضغط على القسم للدخول') : t('Choose a section', 'اختر قسماً');
                case 'booth': return s.narrow ? t('Swipe to look around · tap a rack', 'اسحب للتجول · اضغط على رف') : t('Tap the shoes or a rack to look closer', 'اضغط على الأحذية أو أحد الرفوف للاقتراب');
                case 'fixture': return s.narrow ? t('Swipe to browse · tap a product', 'اسحب للتصفح · اضغط على منتج') : t('Tap a product to see it up close', 'اضغط على منتج لتراه عن قرب');
                case 'product': return t('Tap outside to see all products', 'اضغط خارج المنتج لرؤية كل المنتجات');
                default: return '';
            }
        },
        get swatch() { const s = this as unknown as State; return s.product?.colors[s.color]; },
        /** Sizes of the colour in front (every variant when the product has no colours). */
        get sizes(): ShowroomVariant[] {
            const s = this as unknown as State & { swatch?: { hex: string } };
            return (s.product?.variants ?? [])
                .filter(v => !s.swatch || !v.color || v.color.toLowerCase() === s.swatch.hex.toLowerCase())
                .sort((a, b) => (a.sizeSort ?? 0) - (b.sizeSort ?? 0));
        },
        get live(): ShowroomVariant[] { return (this as unknown as { sizes: ShowroomVariant[] }).sizes.filter(v => v.available); },
        get shownPrice(): number {
            const s = this as unknown as State & { live: ShowroomVariant[] };
            const from = s.live.length ? Math.min(...s.live.map(v => v.price)) : s.product?.price ?? 0;
            return s.live.length && from !== s.product?.price ? from : s.product?.price ?? 0;
        },
        get addLabel(): string {
            const s = this as unknown as State & { live: ShowroomVariant[] };
            return !s.live.length ? t('Sold out', 'نفدت الكمية') : s.sizing ? t('Pick a size above', 'اختر مقاساً بالأعلى') : t('Add to bag', 'أضف إلى الحقيبة');
        },
        get countText(): string {
            const s = this as unknown as State;
            return `${String(s.color + 1).padStart(2, '0')} / ${String(s.total).padStart(2, '0')} · ${s.touch ? t('SWIPE FOR MORE COLOURS', 'اسحب لألوان أخرى') : t('SCROLL FOR MORE COLOURS', 'مرّر لألوان أخرى')}`;
        },

        /** Add to bag: one sellable option goes straight in; otherwise the shopper picks a size first. */
        addToBag(this: State & { live: ShowroomVariant[]; add(id: number): void }) {
            if (this.live.length === 1 && !this.live[0].size) { this.add(this.live[0].id); return; }
            this.sizing = !this.sizing; this.notice = null;
        },
        async add(this: State & Magic, id: number) {
            this.busy = id; this.notice = null;
            try {
                const result = await this.$wire.add(id) as { ok: boolean; count: number; message: string };
                this.count = result.count;
                this.notice = { ok: result.ok, text: result.message };
                if (result.ok) this.sizing = false;
            } catch {
                this.notice = { ok: false, text: t('Could not add it to the bag.', 'تعذّرت الإضافة إلى الحقيبة.') };
            } finally { this.busy = null; }
        },
    };
    // Getters must stay getters (Alpine reads them reactively), so merge with property descriptors.
    return Object.defineProperties(component, Object.getOwnPropertyDescriptors(methods)) as State & typeof methods;
}
