import { Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { ArrowLeft, Check, X } from 'lucide-react';
import { createShowroom, type Mode, type Showroom, type ShowroomCategory, type ShowroomProduct } from './engine';
import { AccountIcon } from '../store/shared';
import './showroom3d.css';

type Props = {
    store: { name: string; transparent_logo: string | null };
    categories: ShowroomCategory[];
    arabic: boolean;
    currency: string;
    /** Pieces already in this visitor's bag. */
    cartCount?: number;
};

/** Laravel's XSRF cookie, sent back as a header on the JSON cart calls. */
const xsrf = () => decodeURIComponent(document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11) ?? '');

/** Mounts the 3D showroom and draws the HTML overlay (back button, hints, product card). */
export default function Showroom3D({ store, categories, arabic, currency, cartCount = 0 }: Props) {
    const hostRef = useRef<HTMLDivElement>(null);
    const roomRef = useRef<Showroom | null>(null);
    const [mode, setMode] = useState<Mode>('street');
    const [focus, setFocus] = useState<{ product: ShowroomProduct; total: number } | null>(null);
    const [color, setColor] = useState(0);
    const [count, setCount] = useState(cartCount);
    const [sizing, setSizing] = useState(false);
    const [busy, setBusy] = useState<number | null>(null);
    const [notice, setNotice] = useState<{ ok: boolean; text: string } | null>(null);
    const [bump, setBump] = useState(0);
    const openId = useRef<number | null>(null);
    // `?in` (set by the checkout's back links) skips the street and the walk-in: straight into the hall.
    const pageUrl = usePage().url;
    const [direct] = useState(() => new URLSearchParams(pageUrl.split('?')[1] ?? '').has('in'));
    const [outside, setOutside] = useState(!direct);
    const [hour] = useState(() => new Date().getHours());
    const night = hour >= 18 || hour < 4;
    const multi = categories.length > 1;
    // Portrait screens frame one booth at a time (swipe or tabs); touch screens get "swipe" wording.
    const [narrow, setNarrow] = useState(() => window.matchMedia('(max-aspect-ratio: 19/20)').matches);
    const [touch] = useState(() => window.matchMedia('(pointer: coarse)').matches);
    const [hallAt, setHallAt] = useState(0);
    useEffect(() => {
        const query = window.matchMedia('(max-aspect-ratio: 19/20)');
        const update = () => setNarrow(query.matches);
        query.addEventListener('change', update);
        return () => query.removeEventListener('change', update);
    }, []);
    const streetRef = useRef<HTMLDivElement>(null);
    const doorwayRef = useRef<HTMLDivElement>(null);
    const shutterRef = useRef<HTMLDivElement>(null);
    const entering = useRef(false);

    useEffect(() => {
        const host = hostRef.current;
        if (!host) return;
        const room = createShowroom(host, { categories, arabic }, {
            mode: setMode,
            hall: setHallAt,
            product: (product, index, total) => {
                // Same product (another colour came to the front): keep the size picker as it is.
                if (!product || product.id !== openId.current) { setSizing(false); setNotice(null); }
                openId.current = product?.id ?? null;
                setFocus(product ? { product, total } : null);
                setColor(Math.max(0, index));
            },
        });
        roomRef.current = room;
        entering.current = false;
        if (direct) {
            entering.current = true;
            setOutside(false);
            room.enter(0, true);
            // Clean the address so a reload still shows the street entrance.
            window.history.replaceState(window.history.state, '', window.location.pathname);
            return () => { room.dispose(); roomRef.current = null; };
        }
        setOutside(true);
        const timer = window.setTimeout(enter, 2500);
        return () => { window.clearTimeout(timer); room.dispose(); roomRef.current = null; };
    }, [categories, arabic, direct]);

    /**
     * The street is the 2D shop photo. Shutter snaps up (the 3D hall is already visible through the
     * opening), then the photo rushes past every screen edge while the 3D camera walks into the hall.
     */
    async function enter() {
        const street = streetRef.current, doorway = doorwayRef.current, room = roomRef.current;
        if (!street || !doorway || !room || entering.current) return;
        entering.current = true;
        const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const run = (el: Element | null, frames: Keyframe[], options: KeyframeAnimationOptions) =>
            el ? el.animate(frames, { fill: 'forwards', ...options, ...(still ? { duration: 0, delay: 0 } : {}) }).finished.catch(() => undefined) : Promise.resolve();
        const f = street.getBoundingClientRect(), d = doorway.getBoundingClientRect();
        const cx = d.left - f.left + d.width / 2, cy = d.top - f.top + d.height / 2;
        const s = 1.1 * Math.max(f.width / d.width, f.height / d.height);
        street.style.transformOrigin = '0 0';
        run(shutterRef.current, [
            { transform: 'translateY(0)', easing: 'cubic-bezier(.3,0,.6,1)' },
            { transform: 'translateY(2%)', offset: .12, easing: 'cubic-bezier(.6,0,.2,1)' },
            { transform: 'translateY(-100%)' },
        ], { duration: 700, easing: 'linear' });
        room.enter(350);
        await run(street, [
            { transform: 'translate(0px, 0px) scale(1)', filter: 'blur(0px)', easing: 'cubic-bezier(.72,0,.28,1)' },
            { transform: `translate(${f.width / 2 - s * cx}px, ${f.height / 2 - s * cy}px) scale(${s})`, filter: 'blur(5px)' },
        ], { duration: 1150, delay: 400, easing: 'linear' });
        setOutside(false);
    }

    const money = new Intl.NumberFormat(arabic ? 'ar-EG' : 'en-US', { maximumFractionDigits: 2 });
    const t = (en: string, ar: string) => arabic ? ar : en;
    const hint = outside ? t('Tap to enter', 'اضغط للدخول') : mode === 'street' ? ''
        : mode === 'hall' ? (narrow && multi ? t('Swipe · tap the booth to go in', 'اسحب · اضغط على القسم للدخول') : t('Choose a section', 'اختر قسماً'))
            : mode === 'booth' ? (narrow ? t('Swipe to look around · tap a rack', 'اسحب للتجول · اضغط على رف') : t('Tap the shoes or a rack to look closer', 'اضغط على الأحذية أو أحد الرفوف للاقتراب'))
                : mode === 'fixture' ? (narrow ? t('Swipe to browse · tap a product', 'اسحب للتصفح · اضغط على منتج') : t('Tap a product to see it up close', 'اضغط على منتج لتراه عن قرب'))
                    : mode === 'product' ? t('Tap outside to see all products', 'اضغط خارج المنتج لرؤية كل المنتجات') : '';
    const product = focus?.product;
    const swatch = product?.colors[color];
    // Sizes of the colour in front (every variant when the product has no colours).
    const sizes = (product?.variants ?? [])
        .filter(v => !swatch || !v.color || v.color.toLowerCase() === swatch.hex.toLowerCase())
        .sort((a, b) => (a.sizeSort ?? 0) - (b.sizeSort ?? 0));
    const live = sizes.filter(v => v.available);
    const from = live.length ? Math.min(...live.map(v => v.price)) : product?.price ?? 0;
    const shownPrice = live.length && from !== product?.price ? from : product?.price ?? 0;

    async function add(variantId: number) {
        setBusy(variantId); setNotice(null);
        try {
            const response = await fetch('/cart/items', {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
                body: JSON.stringify({ combination_id: variantId, quantity: 1 }),
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(body.message || t('Could not add it to the bag.', 'تعذّرت الإضافة إلى الحقيبة.'));
            setCount(body.count ?? count + 1); setBump(b => b + 1);
            setSizing(false);
            setNotice({ ok: true, text: t('Added to bag', 'أُضيف إلى الحقيبة') });
        } catch (error) {
            setNotice({ ok: false, text: error instanceof Error ? error.message : String(error) });
        } finally { setBusy(null); }
    }
    /** Add to bag: one sellable option goes straight in; otherwise the shopper picks a size first. */
    function addToBag() {
        if (live.length === 1 && !live[0].size) { add(live[0].id); return; }
        setSizing(open => !open); setNotice(null);
    }

    return <div className="showroom3d" dir={arabic ? 'rtl' : 'ltr'}>
        <div ref={hostRef} className="s3d-canvas"/>
        {outside && <div ref={streetRef} className={'s3d-street' + (night ? ' is-night' : '')} onClick={enter}
            role="button" tabIndex={0} aria-label={t('Enter the shop', 'ادخل المتجر')}
            onKeyDown={event => { if (event.key === 'Enter' || event.key === ' ') enter(); }}>
            <div className="s3d-facade">
                <div ref={doorwayRef} className="s3d-doorway">
                    <div ref={shutterRef} className="s3d-shutter">
                        <div className="s3d-poster">{store.transparent_logo
                            ? <img src={store.transparent_logo} alt={store.name}/>
                            : <strong>{store.name}</strong>}</div>
                    </div>
                </div>
            </div>
            {night && <div className="s3d-rain" aria-hidden="true">{Array.from({ length: 65 }, (_, i) =>
                <i key={i} style={{ left: `${(i * 37) % 100}%`, animationDelay: `${-(i % 13) * .17}s`, animationDuration: `${.65 + (i % 5) * .12}s` }}/>)}</div>}
        </div>}
        {((multi && mode === 'booth') || mode === 'fixture' || mode === 'product') && <button type="button" className="s3d-back" onClick={() => roomRef.current?.back()}>
            <ArrowLeft size={16}/>{mode === 'booth' ? t('Sections', 'الأقسام') : t('Back', 'رجوع')}
        </button>}
        {hint && <p className={'s3d-hint' + (mode === 'product' ? ' is-top' : '')} key={mode}>{hint}</p>}
        {narrow && multi && mode === 'hall' && <nav className="s3d-tabs" aria-label={t('Sections', 'الأقسام')}>
            {categories.map((c, i) => <button type="button" key={c.id} aria-current={i === hallAt || undefined}
                onClick={() => i === hallAt ? roomRef.current?.openBooth(i) : roomRef.current?.focusBooth(i)}>{c.name}</button>)}
        </nav>}
        {product && focus && <aside className="s3d-panel" key={product.id}>
            <button type="button" className="s3d-close" onClick={() => roomRef.current?.closeProduct()} aria-label={t('Close', 'إغلاق')}>
                <X size={15}/>
            </button>
            <h2>{product.name}</h2>
            <p className="s3d-price">{money.format(shownPrice)} <small>{currency}</small>
                {product.was && shownPrice === product.price && <s>{money.format(product.was)}</s>}</p>
            {product.colors.length > 0 && <>
                <p className="s3d-label">{t('Colour', 'اللون')} <span>{swatch?.name}</span></p>
                <div className="s3d-swatches" role="radiogroup" aria-label={t('Colour', 'اللون')}>
                    {product.colors.map((c, i) => <button type="button" key={c.hex} role="radio" aria-checked={i === color}
                        aria-label={c.name} title={c.name} style={{ background: c.hex }}
                        onClick={() => { setColor(i); roomRef.current?.pickColor(i); }}/>)}
                </div>
            </>}
            {sizing && <div className="s3d-sizes" key={color}>
                <p className="s3d-label">{t('Choose your size', 'اختر المقاس')}</p>
                <div>{sizes.map(v => <button type="button" key={v.id} disabled={!v.available || busy !== null}
                    className={busy === v.id ? 'is-busy' : ''} onClick={() => add(v.id)}
                    title={v.available ? undefined : t('Sold out', 'نفد')}>{v.size ?? t('One size', 'مقاس واحد')}</button>)}</div>
            </div>}
            <button type="button" className="s3d-add" disabled={!live.length || busy !== null} onClick={addToBag}>
                {!live.length ? t('Sold out', 'نفدت الكمية') : sizing ? t('Pick a size above', 'اختر مقاساً بالأعلى') : t('Add to bag', 'أضف إلى الحقيبة')}
            </button>
            {notice && <p className={'s3d-notice' + (notice.ok ? ' is-ok' : '')} role="status">{notice.ok && <Check size={14}/>}{notice.text}</p>}
            {focus.total > 1 && <p className="s3d-count">{String(color + 1).padStart(2, '0')} / {String(focus.total).padStart(2, '0')} · {touch ? t('SWIPE FOR MORE COLOURS', 'اسحب لألوان أخرى') : t('SCROLL FOR MORE COLOURS', 'مرّر لألوان أخرى')}</p>}
        </aside>}
        <AccountIcon locale={arabic ? 'ar' : 'en'} className="s3d-account"/>
        {!outside && count > 0 && <Link href={`/${arabic ? 'ar' : 'en'}/checkout`} className="s3d-bag" key={bump} aria-label={t(`Bag, ${count} items — checkout`, `الحقيبة، ${count} قطع — إتمام الطلب`)}>
            <img src="/showroom/bag.webp" alt="" width={64} height={93} decoding="async"/>
            <span>{count > 99 ? '99+' : count}</span>
        </Link>}
    </div>;
}
