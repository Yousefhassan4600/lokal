import { useCallback, useEffect, useMemo, useRef, useState, type CSSProperties, type PointerEvent } from 'react';
import { ChevronLeft, ChevronRight, X } from 'lucide-react';
import './room.css';

export type Color = { name: string; hex: string; image: string; thumb?: string | null };
export type Product = {
    id: number; name: string; image: string | null; thumb?: string | null; section: string;
    price: number; was: number | null; colors: Color[];
};
export type Category = { id: number; name: string; image: string | null; products: Product[] };

type Kind = 'shoes' | 'topwear' | 'trousers';
type Fixture = { kind: Kind; label: [string, string]; x: number; y: number; zoom: number; spot: CSSProperties };

// Fixtures in /showroom/room-wide.jpg (1678x937): camera target (x, y as 0–1) and the clickable area.
const FIXTURES: Fixture[] = [
    { kind: 'shoes', label: ['Shoes', 'الأحذية'], x: .274, y: .47, zoom: 2.2,
        spot: { left: '23.5%', top: '26%', width: '8%', height: '42%' } },
    { kind: 'topwear', label: ['Topwear', 'الملابس العلوية'], x: .48, y: .47, zoom: 1.9,
        spot: { left: '35.5%', top: '37%', width: '25%', height: '22%' } },
    { kind: 'trousers', label: ['Trousers', 'البناطيل'], x: .73, y: .5, zoom: 2.1,
        spot: { left: '66.5%', top: '38%', width: '13%', height: '28%' } },
];
const SCENE_RATIO = 1678 / 937;
// Resting view of the room: this crop of the wide photo fills the screen (fractions of the photo).
const HOME = { x: .149, y: .116, w: .681, h: .736 };
const STEP_LOCK = 720;

export function fixtureOf(section: string): Kind {
    if (/shoe|footwear|sneaker|أحذية/i.test(section)) return 'shoes';
    if (/trouser|pants|jeans|bottom|بنطلون/i.test(section)) return 'trousers';
    return 'topwear';
}

function useViewport() {
    const [size, setSize] = useState(() => ({ w: window.innerWidth, h: window.innerHeight }));
    useEffect(() => {
        const resize = () => setSize({ w: window.innerWidth, h: window.innerHeight });
        window.addEventListener('resize', resize);
        return () => window.removeEventListener('resize', resize);
    }, []);
    return size;
}

/** Resting view frames HOME; zooming centres a fixture without exposing the photo's edges. */
function camera(fixture: Fixture | undefined, w: number, h: number) {
    const width = Math.max(w / HOME.w, h * SCENE_RATIO / HOME.h), height = width / SCENE_RATIO;
    if (!fixture) return {
        width, height, s: 1,
        x: w / 2 - (HOME.x + HOME.w / 2) * width,
        y: h / 2 - (HOME.y + HOME.h / 2) * height,
    };
    const s = fixture.zoom;
    const clamp = (value: number, min: number, max: number) => Math.min(max, Math.max(min, value));
    return {
        width, height, s,
        x: clamp(w / 2 - fixture.x * width * s, w - width * s, 0),
        y: clamp(h * .45 - fixture.y * height * s, h - height * s, 0),
    };
}

/**
 * Arriving in a room: one continuous push-in on the wide photo, from the whole shop
 * to the resting view (HOME). Same photo throughout, no fades, never zooms back out.
 */
export function roomIntro(stage: Element | null, delay: number, duration: number) {
    const sway = stage?.querySelector<HTMLElement>('.room-sway');
    const photo = stage?.querySelector<HTMLElement>('.room-camera');
    if (!sway || !photo || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return Promise.resolve();
    const vw = window.innerWidth, vh = window.innerHeight;
    const width = photo.offsetWidth, height = photo.offsetHeight;
    const left = (vw - width) / 2 + (.5 - (HOME.x + HOME.w / 2)) * width;
    const top = (vh - height) / 2 + (.5 - (HOME.y + HOME.h / 2)) * height;
    // Whole photo just covering the screen, centred on the photo's middle.
    const s0 = Math.max(vw / width, vh / height);
    const cx = left + width / 2, cy = top + height / 2;
    const from = `translate(${vw / 2 - s0 * cx}px, ${vh / 2 - s0 * cy}px) scale(${s0})`;
    sway.style.transformOrigin = '0 0';
    const push = sway.animate([
        { transform: from },
        { transform: 'translate(0px, 0px) scale(1)' },
    ], { duration, delay, easing: 'cubic-bezier(.42,0,.36,1)', fill: 'both' });
    return push.finished.then(() => { push.cancel(); }, () => undefined);
}

export default function ProductRoom({ category, arabic, currency }: { category: Category; arabic: boolean; currency: string }) {
    // One continuous rail: every shoe, then every top, then every pair of trousers.
    const rail = useMemo(() => FIXTURES.flatMap(fixture => category.products
        .filter(product => fixtureOf(product.section) === fixture.kind)
        .map(product => ({ product, fixture }))), [category]);
    const [focus, setFocus] = useState(-1);
    const [picked, setPicked] = useState<Record<number, number>>({});
    const rootRef = useRef<HTMLElement>(null);
    const { w, h } = useViewport();
    const current = rail[focus];
    const fixture = current?.fixture;
    const group = fixture ? rail.filter(entry => entry.fixture === fixture) : [];
    const local = current ? group.indexOf(current) : 0;
    const groupStart = focus - local;
    const flip = arabic ? -1 : 1;
    const cam = camera(fixture, w, h);
    const money = new Intl.NumberFormat(arabic ? 'ar-EG' : 'en-US', { maximumFractionDigits: 2 });

    const step = useCallback((delta: number) =>
        setFocus(value => Math.min(rail.length - 1, Math.max(-1, value + delta))), [rail.length]);

    // Wheel, swipe and arrow keys all move one product along the rail (scrolling up past the first returns to the room).
    useEffect(() => {
        const root = rootRef.current;
        if (!root) return;
        let total = 0, locked = false, timer = 0, startX = 0, startY = 0;
        const move = (delta: number) => {
            if (locked) return;
            step(delta);
            locked = true;
            timer = window.setTimeout(() => { locked = false; }, STEP_LOCK);
        };
        const wheel = (event: WheelEvent) => {
            event.preventDefault();
            if (locked) return;
            total += Math.abs(event.deltaY) >= Math.abs(event.deltaX) ? event.deltaY : event.deltaX * flip;
            if (Math.abs(total) < 40) return;
            move(Math.sign(total));
            total = 0;
        };
        const touchStart = (event: TouchEvent) => { startX = event.touches[0].clientX; startY = event.touches[0].clientY; };
        const touchEnd = (event: TouchEvent) => {
            const dx = event.changedTouches[0].clientX - startX, dy = event.changedTouches[0].clientY - startY;
            if (Math.max(Math.abs(dx), Math.abs(dy)) < 40) return;
            move(Math.abs(dx) > Math.abs(dy) ? (dx < 0 ? 1 : -1) * flip : (dy < 0 ? 1 : -1));
        };
        const key = (event: KeyboardEvent) => {
            if (root.closest('[inert]') || (event.target as HTMLElement).closest('input,textarea,select')) return;
            if (event.key === 'Escape') setFocus(-1);
            else if (event.key === 'ArrowDown' || event.key === (arabic ? 'ArrowLeft' : 'ArrowRight')) { event.preventDefault(); move(1); }
            else if (event.key === 'ArrowUp' || event.key === (arabic ? 'ArrowRight' : 'ArrowLeft')) { event.preventDefault(); move(-1); }
        };
        root.addEventListener('wheel', wheel, { passive: false });
        root.addEventListener('touchstart', touchStart, { passive: true });
        root.addEventListener('touchend', touchEnd);
        window.addEventListener('keydown', key);
        return () => {
            window.clearTimeout(timer);
            root.removeEventListener('wheel', wheel);
            root.removeEventListener('touchstart', touchStart);
            root.removeEventListener('touchend', touchEnd);
            window.removeEventListener('keydown', key);
        };
    }, [step, flip, arabic]);

    // The whole room drifts a little with the pointer, the floating products drift the other way.
    const sway = (event: PointerEvent<HTMLElement>) => {
        if (event.pointerType !== 'mouse') return;
        event.currentTarget.style.setProperty('--mx', String(event.clientX / w * 2 - 1));
        event.currentTarget.style.setProperty('--my', String(event.clientY / h * 2 - 1));
    };
    const tilt = (event: PointerEvent<HTMLElement>) => {
        const box = event.currentTarget.getBoundingClientRect();
        const px = (event.clientX - box.left) / box.width - .5, py = (event.clientY - box.top) / box.height - .5;
        event.currentTarget.style.setProperty('--ry', `${px * 20}deg`);
        event.currentTarget.style.setProperty('--rx', `${py * -14}deg`);
    };
    const untilt = (event: PointerEvent<HTMLElement>) => {
        event.currentTarget.style.removeProperty('--ry');
        event.currentTarget.style.removeProperty('--rx');
    };

    const product = current?.product;
    const shade = product ? product.colors[picked[product.id] ?? 0] : undefined;

    return <section ref={rootRef} className={'product-room' + (fixture ? ' is-browsing' : '')}
        aria-label={category.name} onPointerMove={sway}>
        <div className="room-sway">
            <div className="room-camera" style={{ width: cam.width, height: cam.height, transform: `translate(${cam.x}px, ${cam.y}px) scale(${cam.s})` }}>
                <img className="room-photo" src="/showroom/room-wide.webp" alt="" draggable={false}/>
                {FIXTURES.map(item => {
                    const first = rail.findIndex(entry => entry.fixture === item);
                    return first >= 0 && <button key={item.kind} type="button" className="fixture-spot" style={item.spot}
                        aria-label={item.label[arabic ? 1 : 0]} tabIndex={fixture ? -1 : 0} onClick={() => setFocus(first)}>
                        <i className="spot-dot"/>
                    </button>;
                })}
            </div>
        </div>

        {fixture && <div className="lineup" key={fixture.kind}>{group.map((entry, index) => {
            const d = index - local, a = Math.abs(d);
            const color = entry.product.colors[picked[entry.product.id] ?? 0];
            const src = color ? color.thumb || color.image : entry.product.thumb || entry.product.image;
            const style = {
                '--d': d * flip, '--a': a, '--i': index,
                '--k': d === 0 ? 1 : Math.max(.4, .62 - (a - 1) * .12),
                '--b': `${a * 5}px`, '--l': d === 0 ? 1 : .78, '--o': a > 2 ? 0 : 1,
            } as CSSProperties;
            return <button type="button" key={entry.product.id} style={style} aria-hidden={a > 2}
                className={'float-item' + (d === 0 ? ' is-focus' : '')} tabIndex={d === 0 ? 0 : -1}
                aria-label={entry.product.name} onClick={() => d !== 0 && setFocus(groupStart + index)}
                onPointerMove={d === 0 ? tilt : undefined} onPointerLeave={untilt}>
                <span className="float-pose">
                    <i className="float-shadow"/>
                    <span className="float-bob"><span className="float-tilt">
                        {src && <img key={src} src={src} alt="" draggable={false}/>}
                    </span></span>
                </span>
            </button>;
        })}</div>}

        {product && <aside className="product-panel" key={product.id} dir={arabic ? 'rtl' : 'ltr'}>
            <button type="button" className="panel-close" onClick={() => setFocus(-1)} aria-label={arabic ? 'العودة للغرفة' : 'Back to room'}>
                <X size={15}/>
            </button>
            <h2>{product.name}</h2>
            <p className="price">{money.format(product.price)} <small>{currency}</small>
                {product.was && <s>{money.format(product.was)}</s>}</p>
            {product.colors.length > 1 && <div className="swatches" role="radiogroup" aria-label={arabic ? 'اللون' : 'Colour'}>
                {product.colors.map((color, index) => <button type="button" key={color.hex} role="radio"
                    aria-checked={color === shade} aria-label={color.name} title={color.name}
                    style={{ '--swatch': color.hex } as CSSProperties}
                    onClick={() => setPicked(map => ({ ...map, [product.id]: index }))}/>)}
            </div>}
            <p className="rail-count">{String(focus + 1).padStart(2, '0')} / {String(rail.length).padStart(2, '0')}</p>
        </aside>}

        {fixture && <>
            <button type="button" className={'rail-arrow ' + (arabic ? 'at-right' : 'at-left')} onClick={() => step(-1)}
                aria-label={arabic ? 'السابق' : 'Previous'}>{arabic ? <ChevronRight/> : <ChevronLeft/>}</button>
            <button type="button" className={'rail-arrow ' + (arabic ? 'at-left' : 'at-right')} onClick={() => step(1)}
                disabled={focus >= rail.length - 1} aria-label={arabic ? 'التالي' : 'Next'}>{arabic ? <ChevronLeft/> : <ChevronRight/>}</button>
        </>}

        {!fixture && rail.length > 0 && <p className="browse-hint"><i aria-hidden="true"/>
            {arabic ? 'مرّر أو اضغط على أحد الأرفف' : 'Scroll or tap a fixture to browse'}</p>}
        {!rail.length && <p className="room-empty">{arabic ? 'لا توجد منتجات حالياً' : 'No products available'}</p>}
    </section>;
}
