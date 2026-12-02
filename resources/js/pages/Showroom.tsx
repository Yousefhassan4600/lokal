import { Head } from '@inertiajs/react';
import { useEffect, useRef, useState, type CSSProperties } from 'react';
import { flushSync } from 'react-dom';
import { ArrowLeft } from 'lucide-react';
import ProductRoom, { roomIntro, type Category } from '../showroom/ProductRoom';
import Showroom3D from '../showroom3d/Showroom3D';
import '../showroom/visit.css';

type Props = { store: { name: string; transparent_logo: string | null }; categories: Category[]; locale: string; currency: string; cart?: { count: number } };
type Phase = 'closed' | 'enter' | 'door' | 'inside' | 'exit' | 'outside';
type DoorGeometry = { door: string; through: string; k: number; fromScene: string; scene: HTMLElement | null };

// Glowing floor zones in /showroom/categories-floor.jpg (percent of the 1448x1086 image).
const ZONES = [
    { left: '5%', top: '48.5%', width: '31.8%', height: '29.5%', '--glow': '#a9c8ff' },
    { left: '37.3%', top: '48.5%', width: '33.9%', height: '30.5%', '--glow': '#ffb4b4' },
    { left: '71.5%', top: '48.5%', width: '25.5%', height: '29.5%', '--glow': '#ffcd63' },
] as unknown as CSSProperties[];

// One "camera" curve for every move: slow start, long glide, soft landing.
const EASE = 'cubic-bezier(.65,.02,.24,1)';

/** Runs a Web Animation; `hold` keeps the end frame (for layers that end hidden or displaced). */
function play(el: Element | null | undefined, keyframes: Keyframe[], options: KeyframeAnimationOptions = {}, hold = false) {
    if (!el) return Promise.resolve();
    el.getAnimations().forEach(animation => animation.cancel());
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const animation = el.animate(keyframes, { easing: EASE, fill: 'both', ...options, ...(still ? { duration: 0, delay: 0 } : {}) });
    return animation.finished.then(() => { if (!hold) animation.cancel(); }, () => undefined);
}

function centerOf(target: Element, frame: Element) {
    const t = target.getBoundingClientRect();
    const f = frame.getBoundingClientRect();
    return `${t.left - f.left + t.width / 2}px ${t.top - f.top + t.height / 2}px`;
}

/** The 2D photo-based showroom, kept as the fallback for devices without WebGL. */
function Showroom2D({ store, categories, locale, currency }: Props) {
    const arabic = locale === 'ar';
    const hasLobby = categories.length > 1;
    const [phase, setPhase] = useState<Phase>('closed');
    const [shown, setShown] = useState<Category | undefined>(hasLobby ? undefined : categories[0]);
    const [busy, setBusy] = useState(false);
    const [hour] = useState(() => new Date().getHours());
    const night = hour >= 18 || hour < 4;

    const cameraRef = useRef<HTMLDivElement>(null);
    const thresholdRef = useRef<HTMLDivElement>(null);
    const doorRef = useRef<HTMLDivElement>(null);
    const rainRef = useRef<HTMLDivElement>(null);
    const flareRef = useRef<HTMLDivElement>(null);
    const floorRef = useRef<HTMLElement>(null);
    const roomRef = useRef<HTMLDivElement>(null);
    const zoneOrigin = useRef('50% 60%');
    const geometry = useRef<DoorGeometry | undefined>(undefined);

    // Whatever is behind the door right now: a category room, or the floor of zones.
    const interior = () => roomRef.current ?? floorRef.current;
    const flare = (delay: number, duration = 1600) => play(flareRef.current,
        [{ opacity: 0 }, { opacity: .6, offset: .45 }, { opacity: 0 }], { duration, delay, easing: 'ease-in-out' });

    /** Camera framings measured from the doorway at rest (origin 0 0, doorway centred on screen). */
    function measureDoor(camera: HTMLElement, threshold: HTMLElement): DoorGeometry {
        const f = camera.getBoundingClientRect(), d = threshold.getBoundingClientRect();
        const vw = f.width, vh = f.height, dw = d.width, dh = d.height;
        const dcx = d.left - f.left + dw / 2, dcy = d.top - f.top + dh / 2;
        const centred = (s: number) => `translate(${vw / 2 - s * dcx}px, ${vh / 2 - s * dcy}px) scale(${s})`;
        // At the door: the opening fills most of the screen, facade still visible all round.
        const sDoor = Math.min(.9 * vw / dw, .86 * vh / dh);
        // Through: every doorway edge well past the screen edges.
        const sThrough = 1.1 * Math.max(vw / dw, vh / dh);
        // The categories floor fills the opening edge to edge (the picture has the doorway's shape).
        const scene = floorRef.current?.querySelector<HTMLElement>('.floor-scene') ?? null;
        const k = scene ? Math.max(sDoor * dw / scene.offsetWidth, sDoor * dh / scene.offsetHeight) * 1.01 : 1;
        // Same picture seen from the street: as small as the opening, sitting where the opening is.
        const fromScene = `translate(${dcx - vw / 2}px, ${dcy - vh / 2}px) scale(${k / sDoor})`;
        return { door: centred(sDoor), through: centred(sThrough), k, fromScene, scene };
    }

    /**
     * Shutter snaps up and the camera pushes toward the doorway.
     * With category sections: it stops at the door, the whole floor of sections framed by the facade.
     * Straight into one room: it rushes through (street flies off every edge, no fading) while the
     * room keeps pushing in to its resting view.
     */
    async function enterShop() {
        const camera = cameraRef.current, threshold = thresholdRef.current;
        if (!camera || !threshold) return;
        camera.getAnimations().forEach(animation => animation.cancel());
        const g = measureDoor(camera, threshold);
        geometry.current = g;
        setPhase('enter');
        camera.style.transformOrigin = '0 0';
        const rush = 'cubic-bezier(.72,0,.28,1)';
        play(doorRef.current, [
            { transform: 'translateY(0)', easing: 'cubic-bezier(.3,0,.6,1)' },
            { transform: 'translateY(2%)', offset: .12, easing: 'cubic-bezier(.6,0,.2,1)' },
            { transform: 'translateY(-100%)' },
        ], { duration: 700, easing: 'linear' }, true);
        if (!roomRef.current && g.scene) {
            const approach = 'cubic-bezier(.55,0,.2,1)';
            play(g.scene, [{ transform: g.fromScene }, { transform: `translate(0px, 0px) scale(${g.k})` }],
                { duration: 1500, delay: 400, easing: approach }, true);
            await play(camera, [{ transform: 'translate(0px, 0px) scale(1)' }, { transform: g.door }],
                { duration: 1500, delay: 400, easing: approach }, true);
            setPhase('door');
            return;
        }
        // Behind the doorway the whole shop is in view; the camera keeps pushing in to the resting view.
        const walkIn = roomRef.current ? roomIntro(roomRef.current, 400, 2300) : Promise.resolve();
        await play(camera, [
            { transform: 'translate(0px, 0px) scale(1)', filter: 'blur(0px)', easing: rush },
            { transform: g.through, filter: 'blur(6px)' },
        ], { duration: 1150, delay: 400, easing: 'linear' }, true);
        // The street is fully off-screen now; hide it and hand control over while the room keeps settling.
        setPhase('inside');
        await walkIn;
    }

    /** From the door: carry on through the opening until the floor of sections fills the screen. */
    async function passDoor() {
        const camera = cameraRef.current, g = geometry.current;
        if (!camera || !g) return;
        flushSync(() => setBusy(true));
        const rush = 'cubic-bezier(.6,0,.3,1)';
        play(g.scene, [{ transform: `translate(0px, 0px) scale(${g.k})` }, { transform: 'translate(0px, 0px) scale(1)' }],
            { duration: 1000, easing: rush });
        await play(camera, [
            { transform: g.door, filter: 'blur(0px)' },
            { transform: g.through, filter: 'blur(6px)' },
        ], { duration: 1000, easing: rush }, true);
        flushSync(() => setPhase('inside'));
    }

    /** The exact reverse: back out through the doorway, then the shutter drops. */
    async function leaveShop() {
        const camera = cameraRef.current, target = interior();
        if (!camera) return;
        flushSync(() => setPhase('exit'));
        if (target) target.style.transformOrigin = camera.style.transformOrigin;
        flare(0, 1400);
        play(target, [
            { transform: 'scale(1)', filter: 'brightness(1) blur(0px)' },
            { filter: 'brightness(.95) blur(2px)', offset: .5 },
            { transform: 'scale(.55)', filter: 'brightness(.65) blur(0px)' },
        ], { duration: 1700 }, true);
        await play(camera, [
            { transform: 'scale(3.3)', filter: 'blur(9px)', opacity: 0 },
            { transform: 'scale(2.6)', filter: 'blur(3px)', opacity: 1, offset: .25 },
            { transform: 'scale(1)', filter: 'blur(0px)', opacity: 1 },
        ], { duration: 1700 }, true);
        play(rainRef.current, [{ opacity: 0 }, { opacity: 1 }], { duration: 800 }, true);
        await play(doorRef.current, [
            { transform: 'translateY(-100%)' },
            { transform: 'translateY(1.5%)', offset: .84 },
            { transform: 'translateY(0)' },
        ], { duration: 1000, easing: 'cubic-bezier(.5,0,.75,1)' }, true);
        if (hasLobby) setShown(undefined);
        setPhase('outside');
    }

    /** Dolly into the clicked zone; the category room resolves out of the blur. */
    async function openCategory(category: Category, zone: HTMLElement) {
        const floor = floorRef.current;
        if (!floor || busy) return;
        zoneOrigin.current = centerOf(zone, floor);
        floor.style.transformOrigin = zoneOrigin.current;
        flushSync(() => { setBusy(true); setShown(category); });
        const room = roomRef.current;
        flare(350);
        const arrive = roomIntro(room, 450, 2000);
        await play(floor, [
            { transform: 'scale(1)', filter: 'blur(0px)', opacity: 1 },
            { transform: 'scale(2)', filter: 'blur(2px)', opacity: 1, offset: .45 },
            { transform: 'scale(3.3)', filter: 'blur(12px)', opacity: 0 },
        ], { duration: 1550 }, true);
        await arrive;
        setBusy(false);
    }

    /** Pull the camera back out of the room until the whole floor is in view again. */
    async function backToFloor() {
        const room = roomRef.current;
        flushSync(() => setBusy(true));
        const floor = floorRef.current;
        if (floor) floor.style.transformOrigin = zoneOrigin.current;
        flare(150);
        const leave = play(room, [
            { transform: 'scale(1)', filter: 'blur(0px) brightness(1)' },
            { transform: 'scale(.82)', filter: 'blur(14px) brightness(.7)' },
        ], { duration: 1300 }, true);
        await play(floor, [
            { transform: 'scale(3.3)', filter: 'blur(12px)', opacity: 0 },
            { transform: 'scale(2)', filter: 'blur(2px)', opacity: 1, offset: .55 },
            { transform: 'scale(1)', filter: 'blur(0px)', opacity: 1 },
        ], { duration: 1600, delay: 100 });
        await leave;
        setShown(undefined);
        setBusy(false);
    }

    useEffect(() => {
        if (phase !== 'closed') return;
        const timer = window.setTimeout(enterShop, 2500);
        return () => window.clearTimeout(timer);
    }, [phase]);

    useEffect(() => {
        const floor = floorRef.current;
        if (floor) floor.scrollLeft = (floor.scrollWidth - floor.clientWidth) / 2;
    }, []);

    const zoneButton = (category: Category, extra: boolean, style?: CSSProperties) =>
        <button type="button" key={category.id} style={style} disabled={busy}
            className={'floor-zone' + (extra ? ' extra' : '') + (busy && shown?.id === category.id ? ' approaching' : '')}
            onClick={async event => {
                const zone = event.currentTarget;
                if (phase === 'door') await passDoor();
                openCategory(category, zone);
            }}>
            <span className="zone-name" dir={arabic ? 'rtl' : 'ltr'}>
                {category.name}
            </span>
        </button>;

    return <><Head title={store.name}/>
    <main className={'storefront visit ' + (night ? 'night' : 'day')}>
        {shown && <div ref={roomRef} className="room-stage" inert={phase !== 'inside' || busy}>
            <ProductRoom key={shown.id} category={shown} arabic={arabic} currency={currency}/>
        </div>}
        {hasLobby && <nav ref={floorRef} inert={(phase !== 'inside' && phase !== 'door') || busy || !!shown}
            className={'floor-map' + (shown && !busy ? ' layer-off' : '')} aria-label={arabic ? 'الأقسام' : 'Sections'}>
            <div className="floor-scene">
                {categories.slice(0, ZONES.length).map((category, index) => zoneButton(category, false, ZONES[index]))}
            </div>
            {categories.length > ZONES.length && <div className="floor-extra">
                {categories.slice(ZONES.length).map(category => zoneButton(category, true))}
            </div>}
        </nav>}
        <div ref={cameraRef} aria-hidden={phase === 'inside'} className={'camera camera-' + phase}>
            <div className="street-photo" aria-label={store.name}>
                <div ref={thresholdRef} className="threshold">
                    <div ref={doorRef} className="steel-door">
                        <div className="door-poster">{store.transparent_logo
                            ? <img src={store.transparent_logo} alt={store.name}/>
                            : <strong>{store.name}</strong>}</div>
                    </div>
                </div>
            </div>
            {night && <div ref={rainRef} className="rain" aria-hidden="true">{Array.from({ length: 65 }, (_, i) =>
                <i key={i} style={{ left: `${(i * 37) % 100}%`, animationDelay: `${-(i % 13) * .17}s`, animationDuration: `${.65 + (i % 5) * .12}s` }}/>)}</div>}
            {phase === 'outside' && <button className="reenter-shop" aria-label={arabic ? 'دخول المتجر' : 'Enter shop'} onClick={enterShop}/>}
        </div>
        <div ref={flareRef} className="lens-flare" aria-hidden="true"/>
        {phase === 'inside' && !busy && hasLobby && shown && <button className="return-sections" onClick={backToFloor}>
            <ArrowLeft size={16}/>{arabic ? 'الأقسام' : 'Sections'}
        </button>}
    </main></>;
}

function canUseWebGL() {
    try {
        const canvas = document.createElement('canvas');
        return !!(canvas.getContext('webgl2') || canvas.getContext('webgl'));
    } catch {
        return false;
    }
}

/** 3D showroom built from the store's categories and products; the photo version where WebGL is unavailable. */
export default function Showroom(props: Props) {
    const [webgl] = useState(canUseWebGL);
    if (!webgl) return <Showroom2D {...props}/>;
    return <><Head title={props.store.name}/>
        <Showroom3D store={props.store} categories={props.categories} arabic={props.locale === 'ar'} currency={props.currency} cartCount={props.cart?.count ?? 0}/>
    </>;
}
