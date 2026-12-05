/**
 * Lokal 3D showroom.
 *
 * Everything is built from data: one booth per category (any number), each booth dressed with
 * that category's real products (cut-out photos on racks and shelves, folded stacks in their
 * colours) and its real product count. The camera walks in from the shop door, through the
 * hall and into a booth — the booth itself is the product showroom. (The street outside is a
 * 2D photo layer drawn by the page.)
 */
import {
    ACESFilmicToneMapping, AmbientLight, TorusGeometry, EquirectangularReflectionMapping, PCFSoftShadowMap, BoxGeometry, BufferAttribute, BufferGeometry, CanvasTexture, CatmullRomCurve3,
    CircleGeometry, Color, CylinderGeometry, DoubleSide, ExtrudeGeometry, Fog, Group, HemisphereLight, 
    MathUtils, Mesh, MeshBasicMaterial, MeshStandardMaterial, Object3D, PerspectiveCamera, PlaneGeometry,
    PMREMGenerator, PointLight, Quaternion, Raycaster, RepeatWrapping, Scene, Shape, SpotLight,
    SRGBColorSpace, Texture, TextureLoader, LoadingManager, Vector2, Vector3, WebGLRenderer, type Material,
} from 'three';
import { EffectComposer } from 'three/examples/jsm/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/examples/jsm/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/examples/jsm/postprocessing/UnrealBloomPass.js';
import { BokehPass } from 'three/examples/jsm/postprocessing/BokehPass.js';
import { OutputPass } from 'three/examples/jsm/postprocessing/OutputPass.js';
import { SavePass } from 'three/examples/jsm/postprocessing/SavePass.js';
import { TexturePass } from 'three/examples/jsm/postprocessing/TexturePass.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { Reflector } from 'three/examples/jsm/objects/Reflector.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { HDRLoader } from 'three/examples/jsm/loaders/HDRLoader.js';

// ───────────────────────────── Data ─────────────────────────────

export type ShowroomColor = { name: string; hex: string; image: string; /** Light WebP copy for the 3D scene. */ thumb?: string | null };
export type ShowroomProduct = {
    id: number; name: string; image: string | null; /** Light WebP copy for the 3D scene. */ thumb?: string | null; section: string;
    price: number; was: number | null; colors: ShowroomColor[];
    /** Rack photos (tops & pants) with the garment on its own hanger: facing front, and turned side-on. */
    front?: string | null; side?: string | null;
    /** Sellable size/colour combinations (colour is the swatch hex, size the option name). */
    variants?: ShowroomVariant[];
};
export type ShowroomVariant = { id: number; color: string | null; size: string | null; sizeSort?: number; price: number; available: boolean };
export type ShowroomCategory = { id: number; name: string; products: ShowroomProduct[]; accent?: string; shape?: 'flat' | 'arch' };
export type ShowroomData = { categories: ShowroomCategory[]; arabic?: boolean; /** Folder with the Poly Haven models, textures and HDRI. */ assets?: string };
export type Mode = 'street' | 'hall' | 'booth' | 'fixture' | 'product';
export type ShowroomEvents = {
    mode?(mode: Mode, booth: ShowroomCategory | null): void;
    hover?(booth: ShowroomCategory | null): void;
    /** Portrait screens: which booth the hall is looking at (swipe or tabs change it). */
    hall?(index: number): void;
    /** A product was opened (or closed with `null`); `color` is the colour in front, `total` how many colours it has. */
    product?(product: ShowroomProduct | null, color: number, total: number): void;
};
export type Showroom = {
    /** Walk in from the door; `delay` lets the 2D street layer finish its shutter first. */
    /** `instant`: appear straight in the hall (e.g. coming back from checkout), no walk-in. */
    enter(delay?: number, instant?: boolean): Promise<void>;
    /** Start-up assets loaded (or gave up waiting). */
    ready: Promise<void>;
    openBooth(index: number): Promise<void>;
    /** Portrait screens: glide the hall view to another booth. */
    focusBooth(index: number): Promise<void>;
    backToHall(): Promise<void>;
    /** One level up: colour carousel → fixture → booth → hall. */
    back(): Promise<void>;
    step(delta: number): void;
    closeProduct(): void;
    pickColor(index: number): void;
    resize(): void;
    dispose(): void;
    /** Scene graph, for debugging tools only. */
    debug: Scene;
};

type Fixture = 'shelf' | 'rack' | 'table';
const fixtureOf = (section: string): Fixture =>
    /shoe|footwear|sneaker|أحذية/i.test(section) ? 'shelf' : 'rack';
const kindOf = (section: string) =>
    /shoe|footwear|sneaker|أحذية/i.test(section) ? 'shoe' : /trouser|pants|jeans|بنطلون/i.test(section) ? 'pants' : 'top';

const FALLBACK_COLORS = ['#1f2329', '#e9e4d8', '#55613f', '#1e3a5f', '#c9b38f', '#8f2f3a', '#d97f9a', '#6b7280'];

// ───────────────────────── Procedural textures ─────────────────────────

function canvas(w: number, h: number) {
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    return [c, c.getContext('2d')!] as const;
}
function rand(seed: number) {
    let s = seed >>> 0;
    return () => ((s = (s * 1664525 + 1013904223) >>> 0) / 4294967296);
}
/** Blotchy plaster / concrete: layered soft spots + fine grain. */
function surface(base: string, spread: number, grain: number, seed: number, size = 512) {
    const [c, g] = canvas(size, size);
    const r = rand(seed);
    g.fillStyle = base; g.fillRect(0, 0, size, size);
    for (let i = 0; i < 900; i++) {
        const x = r() * size, y = r() * size, rad = 6 + r() * 60;
        const light = r() > .5;
        const grad = g.createRadialGradient(x, y, 0, x, y, rad);
        grad.addColorStop(0, light ? `rgba(255,240,220,${spread * r()})` : `rgba(40,20,5,${spread * r()})`);
        grad.addColorStop(1, 'rgba(0,0,0,0)');
        g.fillStyle = grad; g.fillRect(x - rad, y - rad, rad * 2, rad * 2);
    }
    const img = g.getImageData(0, 0, size, size);
    for (let i = 0; i < img.data.length; i += 4) {
        const n = (r() - .5) * grain;
        img.data[i] += n; img.data[i + 1] += n; img.data[i + 2] += n;
    }
    g.putImageData(img, 0, 0);
    const t = new CanvasTexture(c);
    t.colorSpace = SRGBColorSpace; t.wrapS = t.wrapT = RepeatWrapping; t.anisotropy = 8;
    return t;
}
function bumpFrom(tex: CanvasTexture) {
    const t = new CanvasTexture(tex.image as HTMLCanvasElement);
    t.wrapS = t.wrapT = RepeatWrapping;
    return t;
}
/** Booth sign: hanger icon, name and live product count, drawn to glow. */
function signTexture(name: string, count: number, arabic: boolean) {
    const [c, g] = canvas(1024, 384);
    g.strokeStyle = '#fff'; g.fillStyle = '#fff'; g.lineWidth = 9; g.lineCap = 'round'; g.lineJoin = 'round';
    // hanger
    g.beginPath(); g.arc(512, 52, 16, Math.PI, Math.PI * 2.35); g.moveTo(512, 68); g.lineTo(440, 118); g.lineTo(584, 118); g.closePath(); g.stroke();
    g.textAlign = 'center'; g.textBaseline = 'middle';
    g.font = `700 ${name.length > 9 ? 104 : 128}px system-ui, sans-serif`;
    (g as CanvasRenderingContext2D & { letterSpacing?: string }).letterSpacing = arabic ? '0px' : '6px';
    g.fillText(arabic ? name : name.toUpperCase(), 512, 214);
    g.font = '600 46px system-ui, sans-serif';
    (g as CanvasRenderingContext2D & { letterSpacing?: string }).letterSpacing = arabic ? '0px' : '10px';
    g.globalAlpha = .75;
    g.fillText(arabic ? `${count} منتج` : `${count} ITEMS`, 512, 324);
    const t = new CanvasTexture(c); t.colorSpace = SRGBColorSpace; t.anisotropy = 8;
    return t;
}
/** Stand-in garment for products without a photo yet: a shaded silhouette in a real colour. */
function silhouette(kind: string, hex: string) {
    const [c, g] = canvas(512, 512);
    const path = new Path2D(
        kind === 'shoe'
            ? 'M60 330 C60 280 120 250 180 240 L250 200 C290 180 330 190 350 220 L380 260 C420 270 470 290 470 330 L470 360 L60 360 Z'
            : kind === 'pants'
                ? 'M170 40 L342 40 L360 470 L280 470 L256 170 L232 470 L152 470 Z'
                : 'M190 50 C220 80 292 80 322 50 L430 100 L470 210 L400 235 L390 470 L122 470 L112 235 L42 210 L82 100 Z',
    );
    const base = new Color(hex);
    const light = base.clone().lerp(new Color('#ffffff'), .18).getStyle();
    const dark = base.clone().lerp(new Color('#000000'), .35).getStyle();
    const grad = g.createLinearGradient(0, 0, 512, 512);
    grad.addColorStop(0, light); grad.addColorStop(1, dark);
    g.fillStyle = grad; g.fill(path);
    g.globalCompositeOperation = 'source-atop';
    g.fillStyle = 'rgba(0,0,0,.18)';
    for (let i = 0; i < 6; i++) g.fillRect(120 + i * 50, 0, 3, 512); // folds
    const t = new CanvasTexture(c); t.colorSpace = SRGBColorSpace;
    return t;
}
function glowDot() {
    const [c, g] = canvas(128, 128);
    const grad = g.createRadialGradient(64, 64, 0, 64, 64, 64);
    grad.addColorStop(0, 'rgba(0,0,0,.55)'); grad.addColorStop(1, 'rgba(0,0,0,0)');
    g.fillStyle = grad; g.fillRect(0, 0, 128, 128);
    return new CanvasTexture(c);
}

// ───────────────────────────── Easing / tweens ─────────────────────────────

const ease = {
    inOut: (t: number) => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2,
    walk: (t: number) => t < .5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2,
    out: (t: number) => 1 - Math.pow(1 - t, 3),
    outSoft: (t: number) => 1 - Math.pow(1 - t, 4),
};
type Tween = { start: number; duration: number; tick: (t: number) => void; done: () => void };

// ───────────────────────────── Engine ─────────────────────────────

export function createShowroom(host: HTMLElement, data: ShowroomData, events: ShowroomEvents = {}): Showroom {
    const arabic = !!data.arabic;
    const categories = data.categories;
    const single = categories.length <= 1;
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Renderer ------------------------------------------------------------
    // Phones and tablets get a lighter pipeline (lower resolution, no bloom).
    const lowPower = window.matchMedia('(pointer: coarse)').matches || Math.min(window.innerWidth, window.innerHeight) < 600;
    // Post-processing draws into its own buffers, so canvas MSAA would only cost memory.
    const renderer = new WebGLRenderer({ antialias: false, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, lowPower ? 1.25 : 1.5));
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.12;
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFSoftShadowMap;
    // Shadow maps are redrawn only when something that casts them moves (not when the camera moves).
    renderer.shadowMap.autoUpdate = false;
    renderer.shadowMap.needsUpdate = true;
    // Frames are drawn only while something changes (camera move, product animation, a texture arriving).
    // A still scene costs nothing, which keeps laptops cool and phones from throttling.
    let redraw = 2;
    const invalidate = (shadows = false) => { redraw = Math.max(redraw, 2); if (shadows) renderer.shadowMap.needsUpdate = true; };
    const assets = new LoadingManager();
    assets.onProgress = () => invalidate(true);
    // Resolves once every texture, model and the HDRI queued at start-up has loaded (or after 8 s at most),
    // so the page can keep its cover up instead of showing untextured, over-lit rooms.
    let markReady = () => {};
    const ready = new Promise<void>(resolve => { markReady = resolve; });
    assets.onLoad = () => { invalidate(true); markReady(); };
    window.setTimeout(() => markReady(), 8000);
    host.appendChild(renderer.domElement);
    Object.assign(renderer.domElement.style, { position: 'absolute', inset: '0', width: '100%', height: '100%', display: 'block' });

    const scene = new Scene();
    scene.background = new Color('#07080a');
    scene.fog = new Fog('#07080a', 22, 48);
    const pmrem = new PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), .04).texture;
    scene.environmentIntensity = .35;

    const camera = new PerspectiveCamera(42, 1, .05, 120);

    // Layout ----------------------------------------------------------------
    const BOOTH_W = single ? 7.6 : 4.7;
    const PILASTER = .5, MARGIN = 1.1, WALL_H = 4.3, CEIL = 4.7, BOOTH_D = 3.3;
    const N = Math.max(1, categories.length);
    // Each booth is as wide as its own fixtures need (from its real shoe/top/trouser counts).
    // Fixture sizes (metres). Booths are wide enough for their fixtures and never narrower than a screen-filling minimum.
    const SPACING = { top: single ? .24 : .21, pants: single ? .21 : .18 }, FIXTURE_GAP = .45;
    /** Extra rail so the garment turned to face you has room: its neighbours slide this far aside. */
    const SPREAD = { tops: .27, pants: .22 }, RAIL_END = .9;
    const SHOE_STEP = .62;
    const MIN_BOOTH = 6.4;
    const layout = categories.map((category, i) => {
        // Every booth gets the same flat wall; an arch only if a category explicitly asks for one.
        const shape: 'flat' | 'arch' = category.shape ?? 'flat';
        const shoes = category.products.filter(p => fixtureOf(p.section) === 'shelf').length;
        const tops = category.products.filter(p => kindOf(p.section) === 'top').length;
        const pants = category.products.filter(p => kindOf(p.section) === 'pants').length;
        // Shoes sit in one high wall row (two rows only past the widest booth); racks stand on the floor below.
        const rails = [tops ? tops * SPACING.top + RAIL_END : 0, pants ? pants * SPACING.pants + RAIL_END : 0].filter(Boolean);
        const floor = rails.reduce((a, b) => a + b, 0) + Math.max(0, rails.length - 1) * FIXTURE_GAP;
        // Racks stand ~1 m in front of the wall, where the camera sees less width, so they get more side margin.
        const innerNeed = Math.max(floor ? floor + 1.7 : 0, shoes ? shoes * SHOE_STEP + .3 + .8 : 0, 1);
        const width = MathUtils.clamp(shape === 'arch' ? innerNeed + 1.25 : innerNeed, MIN_BOOTH, single ? 14 : 10);
        return { shape, width };
    });
    if (!layout.length) layout.push({ shape: 'flat', width: BOOTH_W });
    const HALL_W = layout.reduce((a, b) => a + b.width, 0) + (N + 1) * PILASTER + 2 * MARGIN;
    const boothX = (i: number) => -HALL_W / 2 + MARGIN + PILASTER + layout.slice(0, i).reduce((a, b) => a + b.width + PILASTER, 0) + layout[i].width / 2;
    const fitDistance = (width: number, aspect: number) => {
        const hfov = 2 * Math.atan(Math.tan(MathUtils.degToRad(camera.fov / 2)) * aspect);
        return (width / 2) / Math.tan(hfov / 2);
    };
    const aspectGuess = Math.max(host.clientWidth / Math.max(1, host.clientHeight), 1.25);
    const HALL_D = Math.max(9.5, fitDistance(HALL_W * .96, aspectGuess) + 1.4);
    const DOOR_W = 3.4, DOOR_H = 3.3;

    // Materials: photo-scanned Poly Haven surfaces (CC0) -----------------------------
    const BASE = data.assets ?? '/showroom/assets';
    const texLoader = new TextureLoader(assets);
    const surfaces = new Map<string, Texture>();
    const scanned = (name: string, tint: string, roughness = 1, extra: Partial<MeshStandardMaterial> = {}) => {
        // Materials that reuse a surface (e.g. two plaster tints) share its textures instead of uploading them twice.
        const load = (suffix: string, color: boolean) => {
            const url = `${BASE}/textures/${name}/${name}_${suffix}_2k.jpg`;
            const cached = surfaces.get(url);
            if (cached) return cached;
            const t = texLoader.load(url);
            t.wrapS = t.wrapT = RepeatWrapping; t.anisotropy = 4;
            if (color) t.colorSpace = SRGBColorSpace;
            surfaces.set(url, t);
            return t;
        };
        const m = new MeshStandardMaterial({ color: tint, roughness, map: load('diff', true), normalMap: load('nor', false), roughnessMap: load('rough', false), ...extra });
        m.normalScale.set(.8, .8);
        return m;
    };
    const plaster = scanned('clay_plaster', '#fff0dc');
    const plasterDark = scanned('clay_plaster', '#f2dcc4');
    const concrete = scanned('brushed_concrete', '#f2eee8', .9);
    const ceilingMat = scanned('rough_concrete', '#8d867f');
    const black = new MeshStandardMaterial({ color: '#141210', roughness: .55, metalness: .4 });
    // Brushed steel: soft, even sheen (polished chrome mirrored coloured surroundings and shimmered).
    const chrome = new MeshStandardMaterial({ color: '#c9c9c6', roughness: .42, metalness: .85, envMapIntensity: .6 });
    const wood = scanned('oak_veneer_01', '#ffffff', .7);
    const ledWarm = new MeshBasicMaterial({ color: new Color(1.9, 1.25, .62), toneMapped: false });
    const lens = new MeshBasicMaterial({ color: new Color(3.2, 2.6, 1.9), toneMapped: false });
    const shadowTex = glowDot();
    const shadowMat = new MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false });
    const box = (w: number, h: number, d: number, mat: Material, x = 0, y = 0, z = 0, parent: Object3D = scene) => {
        const m = new Mesh(new BoxGeometry(w, h, d), mat);
        m.position.set(x, y, z); parent.add(m);
        return m;
    };
    const repeat = (mesh: Mesh, sx: number, sy: number) => {
        const geo = mesh.geometry as BufferGeometry;
        const uv = geo.getAttribute('uv') as BufferAttribute;
        for (let i = 0; i < uv.count; i++) uv.setXY(i, uv.getX(i) * sx, uv.getY(i) * sy);
        uv.needsUpdate = true;
    };
    /**
     * A garment's soft shadow on the booth wall: its own photo drawn in black at low opacity, a little lower
     * and larger (as the spotlights would throw it). Follows colour changes; costs one quad per product.
     */
    const softCache = new WeakMap<Texture, Texture>();
    /** A tiny blurred copy of a photo's silhouette (128 px), made once per photo: soft-edged shadows for free. */
    const soft = (map: Texture) => {
        let t = softCache.get(map);
        const img = map.image as CanvasImageSource & { width?: number };
        if (t || !img || !img.width) return t ?? null;
        const [c, g2] = canvas(128, 128);
        g2.filter = 'blur(5px)'; g2.drawImage(img, 6, 6, 116, 116);
        t = new CanvasTexture(c); t.flipY = map.flipY;
        softCache.set(map, t);
        return t;
    };
    const wallShadow = (garment: Mesh) => {
        const mat = new MeshBasicMaterial({ color: '#000000', transparent: true, opacity: .42, depthWrite: false });
        mat.opacity = 0;
        const shade = new Mesh(garment.geometry, mat);
        shade.renderOrder = -1;
        let seen: Texture | null = null;
        shade.onBeforeRender = () => {
            const map = (garment.material as MeshStandardMaterial).map;
            if (map && (map !== seen || !mat.map)) {
                const t = soft(map);
                if (t) { seen = map; mat.map = t; mat.opacity = .42; mat.needsUpdate = true; }
            }
            if (shade.geometry !== garment.geometry) shade.geometry = garment.geometry;
        };
        garment.userData.wallShadow = shade;
        return shade;
    };
    const contactShadow = (w: number, d: number, x: number, z: number, parent: Object3D, opacity = 1) => {
        const m = new Mesh(new PlaneGeometry(w, d), opacity === 1 ? shadowMat : new MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false, opacity }));
        m.rotation.x = -Math.PI / 2; m.position.set(x, .004, z); m.renderOrder = 4; parent.add(m);
    };

    // Floor: mirror underneath a semi-transparent concrete skin = polished concrete.
    const floorW = HALL_W + 40, floorD = HALL_D + 40;
    const mirror = new Reflector(new PlaneGeometry(floorW, floorD), {
        textureWidth: Math.round(window.innerWidth * .35), textureHeight: Math.round(window.innerHeight * .35), color: new Color('#7f7f7f'),
    });
    mirror.rotation.x = -Math.PI / 2; mirror.position.set(0, -.001, HALL_D / 2);
    scene.add(mirror);
    const floorSkin = new Mesh(new PlaneGeometry(HALL_W, HALL_D), scanned('brushed_concrete', '#cfc7bf', .6, { transparent: true, opacity: .9 }));
    floorSkin.receiveShadow = true;
    floorSkin.rotation.x = -Math.PI / 2; floorSkin.position.set(0, 0, HALL_D / 2); repeat(floorSkin, HALL_W / 3, HALL_D / 3);
    scene.add(floorSkin);
    // Hall shell ---------------------------------------------------------------
    const backWall = box(HALL_W, WALL_H + .4, .3, plasterDark, 0, (WALL_H + .4) / 2, -.6); repeat(backWall, HALL_W / 4, 1.2);
    const sideL = box(.3, CEIL, HALL_D + .6, plasterDark, -HALL_W / 2 - .15, CEIL / 2, HALL_D / 2); repeat(sideL, HALL_D / 4, 1.2);
    const sideR = box(.3, CEIL, HALL_D + .6, plasterDark, HALL_W / 2 + .15, CEIL / 2, HALL_D / 2); repeat(sideR, HALL_D / 4, 1.2);
    const ceiling = box(HALL_W + .6, .2, HALL_D + 1, ceilingMat, 0, CEIL + .1, HALL_D / 2 - .5); repeat(ceiling, HALL_W / 3, HALL_D / 3);
    // ducts + track rails + spotlight cans
    for (const side of [-1, 1]) {
        const duct = new Mesh(new CylinderGeometry(.24, .24, HALL_D, 24, 1, true), chrome);
        duct.rotation.x = Math.PI / 2; duct.position.set(side * (HALL_W / 2 - .7), CEIL - .35, HALL_D / 2); scene.add(duct);
    }
    const can = new CylinderGeometry(.06, .075, .2, 16);
    const lensGeo = new CircleGeometry(.05, 16);
    const spotCan = (x: number, z: number, tilt = 0) => {
        const g = new Group();
        const body = new Mesh(can, black); g.add(body);
        const l = new Mesh(lensGeo, lens); l.rotation.x = Math.PI / 2; l.position.y = -.101; g.add(l);
        g.position.set(x, CEIL - .3, z); g.rotation.x = tilt; scene.add(g);
    };
    for (const z of [1.1, 3.2, 5.6, 8].filter(z => z < HALL_D - .6)) {
        box(HALL_W - 1.2, .04, .05, black, 0, CEIL - .16, z);
        const count = Math.round((HALL_W - 1.6) / 1.9);
        for (let i = 0; i <= count; i++) spotCan(-HALL_W / 2 + .8 + i * (HALL_W - 1.6) / count, z, z < 2 ? -.5 : 0);
    }

    // Front wall (inside face) around the entrance; the street outside is the 2D photo layer.
    const sideWidth = (HALL_W - DOOR_W) / 2;
    for (const dir of [-1, 1]) {
        const inner = box(sideWidth, CEIL, .3, plasterDark, dir * (DOOR_W / 2 + sideWidth / 2), CEIL / 2, HALL_D + .15); repeat(inner, sideWidth / 4, 1.2);
    }
    box(DOOR_W, CEIL - DOOR_H, .3, plasterDark, 0, DOOR_H + (CEIL - DOOR_H) / 2, HALL_D + .15);

    // Lighting inside -----------------------------------------------------------
    scene.add(new AmbientLight('#ffdcb8', .22));
    scene.add(new HemisphereLight('#ffe2c2', '#3a2a1e', .6));
    const fill = new PointLight('#ffc98f', 18, 14, 1.4); fill.position.set(0, 3.6, HALL_D * .55); scene.add(fill);

    // Photo-scanned models (Poly Haven, CC0), loaded once and cloned per booth.
    const gltf = new GLTFLoader(assets);
    const models = new Map<string, Promise<Object3D>>();
    /** `variant` picks one item from files that ship several side by side (e.g. pachira _a.._d). */
    const place = (name: string, parent: Object3D, x: number, y: number, z: number, rotY = 0, scale = 1, variant = 'a') => {
        if (!models.has(name)) models.set(name, gltf.loadAsync(`${BASE}/models/${name}/${name}.gltf`).then(res => {
            res.scene.traverse(o => { const m = o as Mesh; if (m.isMesh) { m.castShadow = true; m.receiveShadow = true; } });
            return res.scene;
        }));
        models.get(name)!.then(src => {
            const o = src.clone(true);
            const variants = new Map<string, Object3D[]>();
            o.traverse(c => { const v = /_([a-z])$/.exec(c.name); if (v && c.parent === o) variants.set(v[1], [...(variants.get(v[1]) ?? []), c]); });
            if (variants.size > 1) {
                const keep = variants.get(variant) ?? [...variants.values()][0];
                [...o.children].forEach(c => { if (!keep.includes(c)) o.remove(c); });
                const ref = keep[0].position.clone();
                keep.forEach(c => { c.position.x -= ref.x; c.position.z -= ref.z; });
            }
            o.position.set(x, y, z); o.rotation.y = rotY; o.scale.setScalar(scale);
            parent.add(o);
        }).catch(() => undefined);
    };

    // Booths ----------------------------------------------------------------------
    type ProductSlot = {
        product: ShowroomProduct; booth: number; mesh: Mesh; base: Vector3; baseQuat: Quaternion; baseScale: Vector3;
        hover: number; hoverTarget: number; colorIndex: number; phase: number;
        /** Fixture (sub-category) it sits on and its position along it. */
        zone: Zone; order: number;
    };
    /** A garment on a rail: `turn` 0 = side-on, 1 = facing you; `shift` slides it aside for a turned neighbour. */
    type RackState = {
        turn: number; target: number; shift: number; shiftTarget: number; spread: number;
        /** Rack photos (front / side view on their own hanger); `real` = this product has them. */
        front: Texture | null; side: Texture | null; real: boolean;
        /** The 3D hanger that turns along with a garment that has no rack photos. */
        rig: Object3D | null; rigBase: Vector3;
    };
    /** One clickable sub-category fixture: the shoe shelf, the tops rack or the trousers rack. */
    type Zone = { kind: 'shoes' | 'tops' | 'pants'; hit: Mesh; center: Vector3; width: number; height: number; slots: ProductSlot[] };
    type Booth = { category: ShowroomCategory; x: number; width: number; signScale: number; hit: Mesh; sign: Mesh; hover: number; hoverTarget: number; slots: ProductSlot[]; zones: Zone[] };
    const booths: Booth[] = [];
    const loader = new TextureLoader(assets);
    loader.setCrossOrigin('anonymous');
    const textureCache = new Map<string, Promise<Texture>>();
    const loadTexture = (url: string) => {
        if (!textureCache.has(url)) textureCache.set(url, loader.loadAsync(url).then(t => {
            t.colorSpace = SRGBColorSpace; t.anisotropy = Math.min(4, renderer.capabilities.getMaxAnisotropy()); return t;
        }));
        return textureCache.get(url)!;
    };
    const clipGeo = new BoxGeometry(.3, .012, .012);
    // Real hanger parts: wire hook over the rail, neck into the collar, angled wooden shoulders.
    const hookArcGeo = new TorusGeometry(.03, .0045, 8, 28, Math.PI * 1.35);
    const neckGeo = new CylinderGeometry(.0045, .0045, 1, 8);
    const shoulderGeo = new BoxGeometry(.23, .024, .03);
    const metalPanel = new MeshStandardMaterial({ color: '#6f6f6c', roughness: .42, metalness: .75 });
    const shelfMetal = new MeshStandardMaterial({ color: '#9a9a96', roughness: .3, metalness: .85 });
    /** Every product photo: no lighting or reflections at all, so its true colours show on the fixture and in the colour view alike. */
    const flatMat = (map: Texture | null) => new MeshBasicMaterial({ map, transparent: true, alphaTest: .45, side: DoubleSide });

    categories.forEach((category, i) => {
        const x = boothX(i);
        const g = new Group(); g.position.x = x; scene.add(g);
        const { shape, width: BW } = layout[i];

        // Wall panel (arch booths get a recess behind an arched frame).
        const wallZ = shape === 'arch' ? -.45 : 0;
        // Fixtures live inside the arch opening on arch booths.
        const archR = (BW - 1.1) / 2;
        const inner = shape === 'arch' ? archR * 2 - .15 : BW;
        const wall = box(BW, WALL_H, .2, plaster, 0, WALL_H / 2, wallZ - .1, g); repeat(wall, BW / 3.5, WALL_H / 3.5);
        if (shape === 'arch') {
            const frame = new Shape();
            frame.moveTo(-BW / 2, 0); frame.lineTo(BW / 2, 0); frame.lineTo(BW / 2, WALL_H); frame.lineTo(-BW / 2, WALL_H); frame.lineTo(-BW / 2, 0);
            // Opening with rounded top corners, so it works at any booth width.
            const hw = archR, top = WALL_H - .35, r = Math.min(1.4, hw * .9);
            const hole = new Shape();
            hole.moveTo(-hw, 0); hole.lineTo(hw, 0); hole.lineTo(hw, top - r);
            hole.absarc(hw - r, top - r, r, 0, Math.PI / 2, false);
            hole.lineTo(-hw + r, top);
            hole.absarc(-hw + r, top - r, r, Math.PI / 2, Math.PI, false);
            hole.lineTo(-hw, 0);
            frame.holes.push(hole);
            const arch = new Mesh(new ExtrudeGeometry(frame, { depth: .45, bevelEnabled: false, curveSegments: 48 }), plaster);
            arch.position.set(0, 0, -.45); g.add(arch);
        }
        // Pilasters between booths
        repeat(box(PILASTER, WALL_H, .7, plasterDark, -BW / 2 - PILASTER / 2, WALL_H / 2, .2, g), .18, 1.2);
        if (i === N - 1) repeat(box(PILASTER, WALL_H, .7, plasterDark, BW / 2 + PILASTER / 2, WALL_H / 2, .2, g), .18, 1.2);
        // Wall washers
        // Every light costs every lit pixel, so one or two wide washers replace the old row of narrow ones.
        const washerCount = Math.max(1, Math.round(BW / 4.8));
        const washerAngle = Math.min(1.05, .5 * Math.max(2, Math.round(BW / 2.4)) / washerCount);
        const washers = Array.from({ length: washerCount }, (_, k) => (k - (washerCount - 1) / 2) * (BW / washerCount));
        for (const wx of washers) {
            const s = new SpotLight('#ffb36b', 44, 8, washerAngle, .6, 1.6);
            s.position.set(wx, CEIL - .35, 1.35); s.target.position.set(wx, 2.1, wallZ);
            g.add(s, s.target);
        }
        // Key light from the front: the one that casts soft shadows of products and fixtures.
        const key = new SpotLight('#ffd8ab', 26, 10, .72, .9, 1.4);
        key.position.set(0, CEIL - .25, 3.3); key.target.position.set(0, 1.5, wallZ);
        key.castShadow = true; key.shadow.mapSize.set(1024, 1024); key.shadow.bias = -.0004; key.shadow.normalBias = .03; key.shadow.radius = 5;
        key.shadow.camera.near = .5; key.shadow.camera.far = 9;
        g.add(key, key.target);

        // Sign with the live count
        const sign = new Mesh(new PlaneGeometry(2.5, .94), new MeshBasicMaterial({ map: signTexture(category.name, category.products.length, arabic), transparent: true, toneMapped: false, color: new Color(.96, .93, .88), depthWrite: false })); // plain painted lettering: no glow
        sign.position.set(0, shape === 'arch' ? WALL_H - .85 : 3.65, wallZ + .02);
        sign.scale.setScalar(.86);
        if (shape === 'arch') sign.scale.setScalar(.78);
        g.add(sign);


        // Fixtures from the products themselves
        const shoes = category.products.filter(p => fixtureOf(p.section) === 'shelf');
        const slots: ProductSlot[] = [];
        const zones: Zone[] = [];
        const addZone = (kind: Zone['kind'], cx: number, cy: number, cz: number, width: number, height: number) => {
            const hit = new Mesh(new BoxGeometry(width + .2, height + .2, .8), new MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false, colorWrite: false }));
            hit.position.set(x + cx, cy, cz); hit.visible = false; scene.add(hit);
            const zone: Zone = { kind, hit, center: new Vector3(x + cx, cy, cz), width, height, slots: [] };
            zones.push(zone);
            return zone;
        };
        const addProduct = (product: ShowroomProduct, mesh: Mesh, zone: Zone) => {
            g.updateMatrixWorld(true);
            const base = new Vector3(), q = new Quaternion(), s = new Vector3();
            mesh.matrixWorld.decompose(base, q, s);
            g.remove(mesh); scene.add(mesh); mesh.position.copy(base); mesh.quaternion.copy(q); mesh.scale.copy(s);
            {
                // On the wall behind, a little lower and larger, as the booth spotlights would throw it.
                const shoe = zone.kind === 'shoes';
                const shade = wallShadow(mesh);
                shade.position.set(base.x + (shoe ? .06 : .1), base.y - (shoe ? .03 : .34), wallZ + .025);
                shade.quaternion.copy(q); shade.scale.copy(s).multiplyScalar(shoe ? 1.08 : 1.07);
                scene.add(shade);
            }
            const slot: ProductSlot = {
                product, booth: i, mesh, base, baseQuat: q, baseScale: s, hover: 0, hoverTarget: 0, colorIndex: 0, phase: 0,
                zone, order: zone.slots.length,
            };
            slots.push(slot); zone.slots.push(slot);
        };
        const garment = (product: ShowroomProduct, w: number, h: number, kind: string, idx: number) => {
            const fallback = product.colors[0]?.hex ?? FALLBACK_COLORS[(product.id + idx) % FALLBACK_COLORS.length];
            const mat = flatMat(product.image ? null : silhouette(kind, fallback));
            const mesh = new Mesh(new PlaneGeometry(w, h), mat);
            const photo = product.thumb || product.image;
            if (photo) loadTexture(photo).then(t => {
                mat.map = t; mat.needsUpdate = true; invalidate(true);
                // Keep the photo's own proportions (same height, width from the image), so nothing is stretched.
                const img = t.image as { width: number; height: number };
                const aspect = img.width / img.height;
                if (Math.abs(aspect - w / h) > .02) { mesh.geometry.dispose(); mesh.geometry = new PlaneGeometry(h * Math.min(aspect, w / h * 1.6), h); }
            }).catch(() => { mat.map = silhouette(kind, fallback); mat.needsUpdate = true; });
            return mesh;
        };

        // ── Fixtures sized to the real counts: one shelf spot per pair, one hanger per garment ──
        // Nothing is built for a sub-category with no products, so there are never empty shelves or hangers.
        const tops = category.products.filter(p => kindOf(p.section) === 'top');
        const pants = category.products.filter(p => kindOf(p.section) === 'pants');
        const fixtureZ = wallZ + (shape === 'arch' ? .8 : 1.0);
        const usable = inner - .5;
        // Racks on the floor: comfortable spacing, squeezed only at the widest booth, capped to what fits.
        const minGap = .45;
        const rackUsable = inner - 1.7;
        const free = rackUsable - (tops.length && pants.length ? minGap : 0);
        const railLen = (n: number, sp: number) => n ? n * sp + RAIL_END : 0;
        let spTop = SPACING.top, spPants = SPACING.pants;
        if (railLen(tops.length, spTop) + railLen(pants.length, spPants) > free) {
            const k = Math.max(free - (tops.length ? RAIL_END : 0) - (pants.length ? RAIL_END : 0), .5) / (tops.length * SPACING.top + pants.length * SPACING.pants || 1);
            spTop = Math.max(.13, SPACING.top * k); spPants = Math.max(.11, SPACING.pants * k);
        }
        const fitCount = (n: number, sp: number, room: number) => Math.min(n, Math.max(0, Math.floor((room - RAIL_END) / sp)));
        const topRoom = pants.length ? free * (tops.length * spTop) / (tops.length * spTop + pants.length * spPants) : free;
        const shownTops = tops.slice(0, fitCount(tops.length, spTop, topRoom));
        const shownPants = pants.slice(0, fitCount(pants.length, spPants, free - railLen(shownTops.length, spTop)));
        // Spare room: open the hanger spacing a little (up to 35%), then spread the racks evenly
        // across the booth so there is no empty floor on either side.
        const railsNow = railLen(shownTops.length, spTop) + railLen(shownPants.length, spPants);
        if (railsNow && railsNow < free) {
            const grow = Math.min(1.15, 1 + (free - railsNow) / (shownTops.length * spTop + shownPants.length * spPants));
            spTop *= grow; spPants *= grow;
        }
        const lenTop = railLen(shownTops.length, spTop), lenPants = railLen(shownPants.length, spPants);
        const widths = [lenTop, lenPants].filter(Boolean);
        const even = (rackUsable - widths.reduce((a, b) => a + b, 0)) / (widths.length + 1);
        let cursor = -rackUsable / 2 + even;
        const nextX = (width: number) => { const x = cursor + width / 2; cursor += width + even; return x; };

        // Shoes up high: one long floating shelf above the racks, exactly as long as the pairs on it
        // (a second row above only when the widest booth still can't fit them all).
        const perRow = Math.max(1, Math.floor((usable - .3) / SHOE_STEP));
        const rows = Math.min(2, Math.ceil(shoes.length / perRow));
        const shownShoes = shoes.slice(0, rows * perRow);
        const SHELF_Y = 2.2;
        const row0 = Math.min(perRow, shownShoes.length);
        const shoeZone = row0 ? addZone('shoes', 0, SHELF_Y + .22 + (rows - 1) * .26, wallZ + .22,
            row0 * Math.min(SHOE_STEP * 1.3, (usable - .3) / row0) + .3, rows * .52 + .1) : null;
        if (rows > 1) { sign.position.y += .22; sign.scale.setScalar(.7); }
        for (let r = 0; r < rows; r++) {
            const row = shownShoes.slice(r * perRow, (r + 1) * perRow);
            const step = Math.min(SHOE_STEP * 1.3, (usable - .3) / row.length);
            const shelfLen = row.length * step + .3;
            const y = SHELF_Y + r * .52;
            // A real shelf: 4.5 cm oak plank, 32 cm deep, on two black steel wall brackets, LED under the front lip.
            const plank = box(shelfLen, .045, .32, wood, 0, y, wallZ + .17, g); repeat(plank, shelfLen / 1.2, .3);
            box(shelfLen - .06, .008, .012, ledWarm, 0, y - .027, wallZ + .3, g);
            for (const end of [-1, 1]) {
                const bx = end * (shelfLen / 2 - .22);
                // Steel L-bracket: plate on the wall, arm under the plank, diagonal strut between them.
                box(.025, .26, .012, black, bx, y - .15, wallZ + .006, g);
                box(.022, .02, .28, black, bx, y - .0325, wallZ + .15, g);
                const strut = box(.016, .3, .016, black, bx, y - .15, wallZ + .13, g);
                strut.rotation.x = .84;
            }
            // Soft shadow the shelf throws on the wall under it (instead of a jagged shadow-map edge).
            const under = new Mesh(new PlaneGeometry(shelfLen + .3, .5), new MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false, opacity: .8 }));
            under.position.set(0, y - .16, wallZ + .004); under.renderOrder = -1; g.add(under);
            plank.userData.noShadow = true;
            row.forEach((product, k) => {
                const sx = (k - (row.length - 1) / 2) * step;
                const m = garment(product, .64, .42, 'shoe', k);
                // Soles on the plank: the photo's sole line sits ~8% above its bottom edge.
                // Sunk 6 mm so the plank's front edge hides the sole line: reads as resting on it, not hovering.
                m.position.set(sx, y + .0225 - .42 * .08 + .21 - .006, wallZ + .2);
                g.add(m); addProduct(product, m, shoeZone!);
                const foot = new Mesh(new PlaneGeometry(.56, .2), new MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false, opacity: .85 }));
                foot.rotation.x = -Math.PI / 2; foot.position.set(sx, y + .0235, wallZ + .2); foot.renderOrder = 4; g.add(foot);
            });
        }

        const LAYER = .014;
        /** Hook over the rail and a wire neck down to `to`; tops also get wooden shoulders inside the garment. */
        const hangOn = (hx: number, barY: number, z: number, to: number, shoulders: boolean, parent: Object3D = g) => {
            const hook = new Mesh(hookArcGeo, chrome);
            hook.position.set(hx, barY, z); hook.rotation.set(0, Math.PI / 2, -Math.PI * .2); parent.add(hook);
            const len = Math.max(.02, barY - .03 - to);
            hook.userData.noShadow = true;
            const neck = new Mesh(neckGeo, chrome); neck.userData.noShadow = true; neck.scale.y = len; neck.position.set(hx, barY - .03 - len / 2, z + .02); parent.add(neck);
            if (shoulders) {
                // Hanger head where the neck meets the wood, then the shoulders just behind the fabric:
                // only their top edge shows inside the neckline, like a real hanger.
                const head = new Mesh(shoulderGeo, wood); head.scale.set(.16, 1.3, 1); head.position.set(hx, to - .04, z - .004); head.userData.noShadow = true; parent.add(head);
                for (const side of [-1, 1]) {
                    const arm = new Mesh(shoulderGeo, wood); arm.userData.noShadow = true;
                    arm.position.set(hx + side * .095, to - .082, z - .006); arm.rotation.z = side * -.3; parent.add(arm);
                }
            }
        };
        // Freestanding steel rail, like a showroom garment rack: two uprights, top bar, floor feet.
        const rack = (x: number, length: number, barY: number) => {
            const tube = (len: number, r = .019) => new Mesh(new CylinderGeometry(r, r, len, 20), chrome);
            const bar = tube(length); bar.rotation.z = Math.PI / 2; bar.position.set(x, barY, fixtureZ); g.add(bar);
            for (const end of [-1, 1]) {
                const ux = x + end * length / 2;
                const up = tube(barY); up.position.set(ux, barY / 2, fixtureZ); g.add(up);
                const foot = tube(.6, .017); foot.rotation.x = Math.PI / 2; foot.position.set(ux, .02, fixtureZ); g.add(foot);
            }
            contactShadow(length + .5, .8, x, fixtureZ, g, .7);
        };
        /**
         * One garment on the rail, side-on like a real clothing rail; it turns to face you when chosen.
         * With rack photos (garment on its own hanger, front + side) the photo's hook sits on the bar;
         * without them, the old photo hangs from a 3D hanger and turns as a whole.
         */
        const hang = (product: ShowroomProduct, kind: 'top' | 'pants', k: number, hx: number, barY: number, z: number, zone: Zone) => {
            const state: RackState = { turn: 0, target: 0, shift: 0, shiftTarget: 0, spread: SPREAD[zone.kind as 'tops' | 'pants'], front: null, side: null, real: !!product.front, rig: null, rigBase: new Vector3() };
            let m: Mesh;
            if (state.real) {
                const mat = flatMat(null); mat.visible = false;
                m = new Mesh(new PlaneGeometry(1, 1), mat);
                // Square photo = 1 m; the hanger's straight rod runs up to the top edge, which meets the
                // middle of the bar, so the rod disappears into the rail (as on a real display rail).
                m.position.set(hx, barY - .5, z);
                const fit = (t: Texture) => {
                    const img = t.image as { width: number; height: number };
                    const aspect = img.width / img.height;
                    if (Math.abs(aspect - 1) > .02) { m.geometry.dispose(); m.geometry = new PlaneGeometry(aspect, 1); }
                };
                loadTexture(product.front!).then(t => { state.front = t; fit(t); if (!mat.map || state.turn >= .5 || !state.side) { mat.map = t; } mat.visible = true; mat.needsUpdate = true; invalidate(true); }).catch(() => undefined);
                if (product.side) loadTexture(product.side).then(t => { state.side = t; if (state.turn < .5) { mat.map = t; mat.visible = true; mat.needsUpdate = true; } invalidate(true); }).catch(() => undefined);
            } else {
                const rig = new Group(); rig.position.set(hx, 0, z); g.add(rig);
                state.rig = rig; state.rigBase.copy(rig.position);
                if (kind === 'top') {
                    const collarY = barY - .085;
                    hangOn(0, barY, 0, collarY, true, rig);
                    m = garment(product, 1.08, 1.08, 'top', k);
                    m.position.set(hx, collarY - .54 + .015, z + .006);
                } else {
                    const clipY = barY - .13;
                    hangOn(0, barY, 0, clipY, false, rig);
                    const clipBar = new Mesh(clipGeo, chrome); clipBar.position.set(0, clipY, 0); rig.add(clipBar);
                    for (const c of [-1, 1]) box(.022, .07, .02, black, c * .13, clipY - .03, .01, rig);
                    m = garment(product, 1.04, 1.04, 'pants', k);
                    m.position.set(hx, clipY - .52 + .005, z);
                }
            }
            m.userData.rack = state;
            g.add(m); addProduct(product, m, zone);
        };
        if (shownTops.length) {
            const x = nextX(lenTop), barY = 1.85;
            rack(x, lenTop, barY);
            const zone = addZone('tops', x, barY - .6, fixtureZ, lenTop, 1.3);
            const start = x - (shownTops.length - 1) * spTop / 2;
            shownTops.forEach((product, k) => {
                // Side-on garments overlap like on a real rail; each a little in front of the one before (mirrored for Arabic).
                hang(product, 'top', k, start + k * spTop, barY, fixtureZ + LAYER * (arabic ? shownTops.length - 1 - k : k), zone);
            });
        }
        if (shownPants.length) {
            const x = nextX(lenPants), barY = 1.7;
            rack(x, lenPants, barY);
            const zone = addZone('pants', x, barY - .6, fixtureZ, lenPants, 1.3);
            const start = x - (shownPants.length - 1) * spPants / 2;
            shownPants.forEach((product, k) => {
                hang(product, 'pants', k, start + k * spPants, barY, fixtureZ + LAYER * (arabic ? shownPants.length - 1 - k : k), zone);
            });
        }

        // Invisible volume for picking the booth from the hall
        const hit = new Mesh(new BoxGeometry(BW, WALL_H, BOOTH_D + .5), new MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false, colorWrite: false }));
        hit.position.set(x, WALL_H / 2, BOOTH_D / 2); hit.visible = false; scene.add(hit);
        booths.push({ category, x, width: BW, signScale: sign.scale.x, hit, sign, hover: 0, hoverTarget: 0, slots, zones });
    });
    const allSlots = () => booths.flatMap(b => b.slots);

    // Shadows: lit surfaces cast and receive; glowing/unlit parts (signs, LEDs, outlines) don't.
    scene.traverse(o => {
        const m = o as Mesh;
        if (!m.isMesh) return;
        const lit = m.material instanceof MeshStandardMaterial;
        m.castShadow = lit && m !== floorSkin && m.geometry.type !== 'PlaneGeometry' && m.material !== black && !m.userData.noShadow;
        m.receiveShadow = lit;
    });

    // Real interior lighting environment for reflections (a shop photographed in HDR).
    new HDRLoader(assets).load(`${BASE}/hdri/decor_shop_1k.hdr`, hdr => {
        hdr.mapping = EquirectangularReflectionMapping;
        scene.environment?.dispose();
        scene.environment = pmrem.fromEquirectangular(hdr).texture;
        scene.environmentIntensity = .4;
        hdr.dispose();
    });

    // Post-processing ---------------------------------------------------------------
    const composer = new EffectComposer(renderer);
    const roomRender = new RenderPass(scene, camera);
    composer.addPass(roomRender);
    // Glow only on actual light sources (LED strips, signs, spot lenses), never on reflections.
    const bloom = new UnrealBloomPass(new Vector2(1, 1), .3, .4, 1.4);
    bloom.enabled = !lowPower;
    composer.addPass(bloom);
    const bokeh = new BokehPass(scene, camera, { focus: 1.4, aperture: .006, maxblur: .0 });
    bokeh.enabled = false;
    composer.addPass(bokeh);
    // Freeze-frame: once the room behind an opened product is fully blurred it can't change, so it is kept
    // as a picture and only the colour cards are drawn each frame. Scrolling colours then costs almost
    // nothing (no room, floor mirror, bloom or blur re-rendered), so it stays smooth on any screen.
    const roomShot = new SavePass(); roomShot.enabled = false; composer.addPass(roomShot);
    const roomPicture = new TexturePass(roomShot.renderTarget.texture); roomPicture.enabled = false; composer.addPass(roomPicture);
    let frozen = false, shotTaken = false;
    const setFrozen = (on: boolean) => {
        if (on === frozen) return;
        frozen = on;
        roomRender.enabled = !on; bloom.enabled = !on && !lowPower; bokeh.enabled = !on; roomPicture.enabled = on;
        invalidate();
    };
    // The opened product (and its colours) is drawn after the blur, so it stays sharp over a blurred room.
    const cardScene = new Scene();
    cardScene.add(new HemisphereLight('#fff3e2', '#5a4030', 2.1));
    const cardPass = new RenderPass(cardScene, camera);
    cardPass.clear = false; cardPass.clearDepth = true; cardPass.enabled = false;
    composer.addPass(cardPass);
    composer.addPass(new OutputPass());

    // Camera poses --------------------------------------------------------------------
    const pose = (pos: Vector3, target: Vector3) => ({ pos, target });
    const aspect = () => host.clientWidth / Math.max(1, host.clientHeight);
    // Portrait screens (phones, upright tablets) can't fit a whole booth: they frame part of it and swipe.
    const narrow = () => aspect() < .95;
    const visibleWidth = (distance: number) => 2 * distance * Math.tan(MathUtils.degToRad(camera.fov / 2)) * aspect();
    let hallIndex = 0, hallDrag = 0, boothPan = 0;
    // Standing just inside the door, looking into the hall (seen through the street photo's doorway).
    const startPose = () => pose(new Vector3(0, 1.68, HALL_D - .3), new Vector3(0, 1.8, 0));
    const hallPose = () => {
        if (narrow() && booths.length) {
            const b = booths[MathUtils.clamp(hallIndex, 0, booths.length - 1)];
            // Always wider than the booth view (5.4 m): the whole booth plus a glimpse of its neighbours.
            const d = MathUtils.clamp(fitDistance(Math.max(b.width * 1.15, 7.5), aspect()), 6, HALL_D - .9);
            const x = b.x + hallDrag;
            return pose(new Vector3(x, 1.8, d), new Vector3(x, 2, 0));
        }
        const d = Math.min(HALL_D - .9, Math.max(fitDistance(HALL_W * .94, aspect()), 5));
        return pose(new Vector3(0, 1.75, d), new Vector3(0, 1.85, 0));
    };
    const boothPose = (i: number) => {
        if (narrow()) {
            // Floor to just above the sign, panned sideways by swiping.
            const d = Math.min(Math.max(2.45 / Math.tan(MathUtils.degToRad(camera.fov / 2)), fitDistance(5.4, aspect())), HALL_D - .9);
            const half = Math.max(0, booths[i].width / 2 - visibleWidth(d) / 2 + .2);
            boothPan = MathUtils.clamp(boothPan, -half, half);
            const x = booths[i].x + boothPan;
            return pose(new Vector3(x, 1.9, d), new Vector3(x, 2.05, -.1));
        }
        // Wide establishing view of the booth: floor to ceiling spots, with a little room each side.
        const fitHeight = 5.3 / 2 / Math.tan(MathUtils.degToRad(camera.fov / 2));
        const d = Math.max(fitDistance(booths[i].width + PILASTER * 2 + .8, aspect()), fitHeight, 4);
        return pose(new Vector3(booths[i].x, 1.72, Math.min(d, HALL_D - .9)), new Vector3(booths[i].x, 1.98, -.1));
    };

    /** Close-up of one fixture: its whole width with a little room around it. */
    // Long fixtures (a wide shoe row) zoom into a ~3 m window around where you clicked.
    const fixturePose = (z: Zone, around = z.center.x) => {
        const w = Math.min(z.width + .3, narrow() ? 1.25 : 3);
        const slack = Math.max(0, (z.width + .3 - w) / 2);
        const cx = MathUtils.clamp(around, z.center.x - slack, z.center.x + slack);
        const d = Math.max(fitDistance(w * 1.15, aspect()), (z.height * 1.7 / 2) / Math.tan(MathUtils.degToRad(camera.fov / 2)), 1.5);
        // Shoes: look down onto the shelf a little, so the plank top and the shadows under the soles show.
        const lift = z.kind === 'shoes' ? d * .2 : .05;
        return pose(new Vector3(cx, z.center.y + lift, z.center.z + d), new Vector3(cx, z.center.y - (z.kind === 'shoes' ? .05 : 0), z.center.z - .3));
    };

    // State + camera motion -------------------------------------------------------------
    let mode: Mode = 'street';
    let current = -1;
    /** Colour carousel: the opened product, one floating card per colour, and the colour in front. */
    type ColorCard = { slot: ProductSlot; index: number; mesh: Mesh; car: number; slide: Vector3; slideScale: Vector3; ready: boolean };
    let chosen: ProductSlot | null = null;
    let cards: ColorCard[] = [];
    let colorFocus = 0;
    let activeZone: Zone | null = null;
    let zoneX = 0;
    // Rails: the one garment turned to face you; its neighbours slide aside to make room.
    let rackFocus: ProductSlot | null = null;
    let lastPointer = typeof matchMedia === 'function' && matchMedia('(hover: none)').matches ? 'touch' : 'mouse';
    const isRail = (z: Zone | null) => !!z && z.kind !== 'shoes';
    const rackOf = (s: ProductSlot) => s.mesh.userData.rack as RackState | undefined;
    function setFocus(next: ProductSlot | null) {
        if (next === rackFocus) return;
        rackFocus = next;
        for (const s of allSlots()) {
            const r = rackOf(s);
            if (!r) continue;
            r.target = s === next ? 1 : 0;
            r.shiftTarget = next && s.zone === next.zone && s !== next ? Math.sign(s.order - next.order) * r.spread : 0;
        }
        if (next && lastPointer === 'touch') navigator.vibrate?.(6);
        invalidate();
    }
    const nearestSlot = (zone: Zone, x: number) => zone.slots.reduce<ProductSlot | null>((best, s) => !best || Math.abs(s.base.x - x) < Math.abs(best.base.x - x) ? s : best, null);
    /** Glide the open rail so this garment is in the middle (touch: swipe snapping, taps, wheel). */
    function centerOn(slot: ProductSlot) {
        if (!activeZone) return;
        const p = fixturePose(activeZone, slot.base.x);
        zoneX = p.target.x;
        glide(p, 300);
    }
    function stepRail(delta: number) {
        if (!activeZone || !isRail(activeZone)) return;
        const list = activeZone.slots;
        const from = rackFocus && rackFocus.zone === activeZone ? rackFocus.order : (nearestSlot(activeZone, zoneX)?.order ?? 0) - Math.sign(delta);
        const next = list[MathUtils.clamp(from + delta, 0, list.length - 1)];
        if (next) { setFocus(next); centerOn(next); }
    }
        const camPos = startPose().pos.clone(), camTarget = startPose().target.clone();
    const tweens: Tween[] = [];
    let now = 0;
    const tween = (duration: number, tick: (t: number) => void) => new Promise<void>(done => {
        if (still) { tick(1); invalidate(); done(); return; }
        tweens.push({ start: now, duration, tick, done });
    });
    const travel = (path: Vector3[], targets: Vector3[], duration: number, curve = ease.walk) => {
        const p = new CatmullRomCurve3(path, false, 'centripetal');
        const t = new CatmullRomCurve3(targets, false, 'centripetal');
        return tween(duration, k => { const e = curve(k); p.getPoint(e, camPos); t.getPoint(e, camTarget); });
    };
    const setMode = (m: Mode) => { mode = m; events.mode?.(m, current >= 0 ? booths[current].category : null); };

    /** Walk from the door into the hall (or straight into the only booth). */
    async function enter(delay = 0, instant = false) {
        if (mode !== 'street') return;
        mode = 'hall';
        if (delay && !still && !instant) await new Promise(r => setTimeout(r, delay));
        const start = startPose();
        const end = single ? boothPose(0) : hallPose();
        const mid = start.pos.clone().lerp(end.pos, .5); mid.y += .03;
        if (instant) { camPos.copy(end.pos); camTarget.copy(end.target); invalidate(true); }
        else await travel(
            [start.pos.clone(), mid, end.pos.clone()],
            [start.target.clone(), start.target.clone().lerp(end.target, .6), end.target.clone()],
            single ? 2100 : 1800, ease.outSoft,
        );
        if (single) { current = 0; setMode('booth'); }
        else setMode('hall');
    }

    async function openBooth(i: number) {
        if (mode !== 'hall' || !booths[i]) return;
        current = i; booths[i].hoverTarget = 1;
        hallIndex = i; hallDrag = 0; boothPan = 0; events.hall?.(i);
        setMode('booth');
        const from = pose(camPos.clone(), camTarget.clone());
        const to = boothPose(i);
        const mid = from.pos.clone().lerp(to.pos, .5); mid.y += .05;
        await travel([from.pos, mid, to.pos], [from.target, from.target.clone().lerp(to.target, .65), to.target], 1250, ease.out);
    }

    /** Portrait hall: glide to another booth. */
    async function focusBooth(i: number) {
        if (!booths.length) return;
        hallIndex = MathUtils.clamp(i, 0, booths.length - 1); hallDrag = 0;
        events.hall?.(hallIndex);
        if (mode === 'hall') await glide(hallPose(), 450);
    }
    const glide = (to: { pos: Vector3; target: Vector3 }, duration: number) => {
        const from = pose(camPos.clone(), camTarget.clone());
        return travel([from.pos, from.pos.clone().lerp(to.pos, .5), to.pos], [from.target, from.target.clone().lerp(to.target, .5), to.target], duration, ease.out);
    };

    async function backToHall() {
        if (current < 0 || single) return;
        closeProduct();
        setFocus(null);
        activeZone = null;
        current = -1;
        setMode('hall');
        await glide(hallPose(), 1100);
    }

    /** Zoom in on a sub-category fixture (shoe shelf / tops rack / trousers rack). */
    async function openFixture(zone: Zone, around = zone.center.x) {
        if (current < 0) return;
        closeProduct();
        setFocus(null);
        if (lastPointer === 'touch' && isRail(zone)) {
            // Touch: the garment nearest the middle turns to face you straight away.
            const s = nearestSlot(zone, around);
            if (s) { around = s.base.x; setFocus(s); }
        }
        activeZone = zone; zoneX = around;
        setMode('fixture');
        await glide(fixturePose(zone, around), 800);
    }

    async function backToBooth() {
        if (current < 0) return;
        closeProduct();
        setFocus(null);
        activeZone = null;
        setMode('booth');
        await glide(boothPose(current), 800);
    }

    const colorsOf = (p: ShowroomProduct) => p.colors.length ? p.colors : [null];
    /** Drop the cards of a product and put it back on its fixture, wearing the colour last chosen. */
    function clearCards() {
        for (const c of cards) { cardScene.remove(c.mesh); c.mesh.geometry.dispose(); (c.mesh.material as Material).dispose(); }
        for (const c of cards) c.slot.mesh.visible = true;
        cards = []; cardPass.enabled = false;
    }
    /** Tap a product: it floats out in front of the camera with its other colours beside it. */
    function openProduct(slot: ProductSlot) {
        clearCards();
        chosen = slot;
        colorFocus = Math.min(slot.colorIndex, colorsOf(slot.product).length - 1);
        const src = slot.mesh.material as MeshStandardMaterial;
        const h = (slot.mesh.geometry as PlaneGeometry).parameters.height;
        cards = colorsOf(slot.product).map((color, index) => {
            const front = (slot.mesh.userData.rack as RackState | undefined)?.front ?? src.map;
            const mat = flatMat(index === slot.colorIndex || !color ? front : null);
            mat.visible = !!mat.map; // a colour whose photo hasn't arrived keeps its place empty (no white card)
            const mesh = new Mesh(slot.mesh.geometry.clone(), mat);
            mesh.visible = false;
            if (color && index !== slot.colorIndex) loadTexture(color.thumb || color.image).then(t => {
                mat.map = t; mat.visible = true; mat.needsUpdate = true; invalidate();
                const img = t.image as { width: number; height: number };
                mesh.geometry.dispose(); mesh.geometry = new PlaneGeometry(h * MathUtils.clamp(img.width / img.height, .4, 2.6), h);
            }).catch(() => undefined);
            cardScene.add(mesh);
            return { slot, index, mesh, car: 0, slide: slot.base.clone(), slideScale: slot.baseScale.clone(), ready: false };
        });
        cardScene.environment = scene.environment; cardScene.environmentIntensity = scene.environmentIntensity;
        cardPass.enabled = true;
        bokeh.enabled = true;
        if (mode !== 'product') setMode('product');
        events.product?.(slot.product, colorFocus, cards.length);
    }
    function focusColor(index: number) {
        if (!chosen || mode !== 'product') return;
        const next = MathUtils.clamp(index, 0, cards.length - 1);
        if (next === colorFocus) return;
        colorFocus = next;
        events.product?.(chosen.product, colorFocus, cards.length);
    }
    /** Back to the whole fixture: the cards fly home and the product keeps the colour that was in front. */
    function closeProduct() {
        if (!chosen) return;
        const slot = chosen, card = cards[colorFocus];
        chosen = null;
        if (card && colorsOf(slot.product)[colorFocus]) {
            slot.colorIndex = colorFocus;
            const m = slot.mesh.material as MeshStandardMaterial;
            const map = (card.mesh.material as MeshStandardMaterial).map;
            if (map && map !== m.map && !rackOf(slot)?.real) { m.map = map; m.needsUpdate = true; slot.mesh.geometry.dispose(); slot.mesh.geometry = card.mesh.geometry.clone(); }
        }
        if (mode === 'product') setMode('fixture');
        events.product?.(null, -1, 0);
    }
    function step(delta: number) {
        if (mode === 'product') focusColor(colorFocus + delta);
        else if (mode === 'fixture' && isRail(activeZone)) stepRail(delta);
    }
    async function back() {
        if (mode === 'product') closeProduct();
        else if (mode === 'fixture') await backToBooth();
        else if (mode === 'booth') await backToHall();
    }
    function pickColor(index: number) { focusColor(index); }

    // Input ---------------------------------------------------------------------------
    const ray = new Raycaster();
    const pointer = new Vector2();
    let hovered: Booth | null = null;
    let hoveredSlot: ProductSlot | null = null;
    let hoveredZone: Zone | null = null;
    let hoverX = 0;
    const pick = (e: PointerEvent | MouseEvent) => {
        const r = renderer.domElement.getBoundingClientRect();
        pointer.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
        ray.setFromCamera(pointer, camera);
    };
    let hoveredCard: ColorCard | null = null;
    // Product photos are cut-outs on rectangles: a tap only counts where the photo is actually opaque.
    const alphaMaps = new WeakMap<object, { data: Uint8ClampedArray; w: number; h: number } | null>();
    const opaque = (hit: { object: Object3D; uv?: Vector2 }) => {
        const map = ((hit.object as Mesh).material as MeshStandardMaterial).map;
        const image = map?.image as CanvasImageSource & { width: number; height: number } | undefined;
        if (!map || !image || !hit.uv) return true;
        if (!alphaMaps.has(image)) {
            try {
                const w = 96, h = Math.max(1, Math.round(96 * image.height / image.width));
                const [, ctx] = canvas(w, h);
                ctx.drawImage(image, 0, 0, w, h);
                alphaMaps.set(image, { data: ctx.getImageData(0, 0, w, h).data, w, h });
            } catch { alphaMaps.set(image, null); }
        }
        const a = alphaMaps.get(image);
        if (!a) return true;
        const x = Math.min(a.w - 1, Math.floor(hit.uv.x * a.w)), y = Math.min(a.h - 1, Math.floor((map.flipY ? 1 - hit.uv.y : hit.uv.y) * a.h));
        return a.data[(y * a.w + x) * 4 + 3] > 40;
    };
    const solid = <T extends { object: Object3D; uv?: Vector2 }>(hits: T[]) => hits.find(opaque);
    const onMove = (e: PointerEvent) => {
        pick(e);
        hoveredSlot = null; hoveredZone = null; hoveredCard = null;
        if (mode === 'hall') {
            const hit = ray.intersectObjects(booths.map(b => b.hit))[0];
            const b = hit ? booths.find(x => x.hit === hit.object)! : null;
            if (b !== hovered) { hovered = b; events.hover?.(b?.category ?? null); }
        } else if (current >= 0) {
            const booth = booths[current];
            if (mode === 'product') {
                const hit = solid(ray.intersectObjects(cards.filter(c => c.mesh.visible).map(c => c.mesh)));
                hoveredCard = hit ? cards.find(c => c.mesh === hit.object)! : null;
            } else {
                const candidates = mode === 'fixture' && activeZone ? activeZone.slots : booth.slots;
                const hit = solid(ray.intersectObjects(candidates.map(s => s.mesh)));
                hoveredSlot = hit ? candidates.find(s => s.mesh === hit.object)! : null;
                const zoneHit = ray.intersectObjects(booth.zones.map(z => z.hit))[0];
                hoveredZone = hoveredSlot?.zone ?? (zoneHit ? booth.zones.find(z => z.hit === zoneHit.object)! : null);
                hoverX = hit?.point.x ?? zoneHit?.point.x ?? hoverX;
            }
            // Products step forward on hover only once their fixture is open.
            booth.slots.forEach(s => { s.hoverTarget = mode === 'fixture' && s === hoveredSlot && !rackOf(s) ? 1 : 0; });
            // Mouse on an open rail: the garment under the pointer turns to face you; leaving the rail turns it back.
            if (mode === 'fixture' && isRail(activeZone) && lastPointer === 'mouse') {
                if (hoveredSlot && hoveredSlot.zone === activeZone) setFocus(hoveredSlot);
                else if (!ray.intersectObject(activeZone!.hit).length) setFocus(null);
            }
        }
        const clickable = (mode === 'hall' && hovered) || hoveredSlot || hoveredZone || (hoveredCard && hoveredCard.index !== colorFocus);
        renderer.domElement.style.cursor = clickable ? 'pointer' : '';
    };
    const onClick = (e: MouseEvent) => {
        if (swiped) { swiped = false; return; }
        onMove(e as PointerEvent);
        if (mode === 'hall' && hovered) { openBooth(booths.indexOf(hovered)); return; }
        if (mode === 'booth' && hoveredZone) { openFixture(hoveredZone, hoverX); return; }
        if (mode === 'fixture') {
            if (hoveredSlot && hoveredSlot.zone === activeZone) {
                // Rails: the first tap turns a side-on garment to face you, the next one opens it.
                if (isRail(activeZone) && hoveredSlot !== rackFocus) { setFocus(hoveredSlot); if (lastPointer === 'touch') centerOn(hoveredSlot); }
                else openProduct(hoveredSlot);
            }
            else if (hoveredZone && hoveredZone !== activeZone) openFixture(hoveredZone, hoverX);
            return;
        }
        if (mode === 'product') {
            // Tap a side colour to bring it to the front; tap anywhere else to go back to the fixture.
            if (hoveredCard) focusColor(hoveredCard.index);
            else closeProduct();
        }
    };
    let wheelLock = 0, wheelSum = 0;
    const onWheel = (e: WheelEvent) => {
        if (mode !== 'fixture' && mode !== 'product') return;
        e.preventDefault();
        if (mode !== 'product' && !(mode === 'fixture' && isRail(activeZone))) return;
        if (now < wheelLock) return;
        wheelSum += Math.abs(e.deltaY) > Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
        if (Math.abs(wheelSum) < 30) return;
        step(Math.sign(wheelSum)); wheelSum = 0; wheelLock = now + 170;
    };
    const onKey = (e: KeyboardEvent) => {
        if (e.key === 'Escape') back();
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') step(arabic ? -1 : 1);
        if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') step(arabic ? 1 : -1);
    };
    // Swipe / drag: pans the hall, booth or fixture on portrait screens (fixtures everywhere);
    // in the product view a swipe changes colour. A drag never counts as a tap.
    let drag: { id: number; x: number; start: number; moved: boolean } | null = null;
    let swiped = false;
    const onDown = (e: PointerEvent) => {
        swiped = false;
        lastPointer = e.pointerType === 'mouse' ? 'mouse' : 'touch';
        if (tweens.length || (e.pointerType === 'mouse' && e.button !== 0)) return;
        drag = { id: e.pointerId, x: e.clientX, start: mode === 'hall' ? hallDrag : mode === 'booth' ? boothPan : zoneX, moved: false };
    };
    const onDrag = (e: PointerEvent) => {
        if (!drag || e.pointerId !== drag.id) return;
        const dx = e.clientX - drag.x;
        if (!drag.moved && Math.abs(dx) < 8) return;
        if (!drag.moved) { drag.moved = true; renderer.domElement.setPointerCapture?.(e.pointerId); }
        if (tweens.length || mode === 'product') return;
        const panning = mode === 'fixture' ? !!activeZone : narrow() && (mode === 'hall' || (mode === 'booth' && current >= 0));
        if (!panning) return;
        const depth = mode === 'fixture' && activeZone ? camPos.z - activeZone.center.z : camPos.z;
        const value = drag.start - dx / Math.max(1, host.clientWidth) * visibleWidth(depth);
        let p;
        if (mode === 'hall') { hallDrag = MathUtils.clamp(value, -6, 6); p = hallPose(); }
        else if (mode === 'booth') { boothPan = value; p = boothPose(current); }
        else {
            zoneX = value; p = fixturePose(activeZone!, zoneX); zoneX = p.target.x;
            // Swiping a rail: whichever garment passes the middle turns to face you.
            if (lastPointer === 'touch' && isRail(activeZone)) setFocus(nearestSlot(activeZone!, zoneX));
        }
        camPos.copy(p.pos); camTarget.copy(p.target); invalidate();
    };
    const onUp = (e: PointerEvent) => {
        if (!drag || e.pointerId !== drag.id) return;
        const dx = e.clientX - drag.x, moved = drag.moved;
        drag = null;
        if (!moved) return;
        swiped = true;
        if (mode === 'product') { if (Math.abs(dx) > 40) step((dx < 0 ? 1 : -1) * (arabic ? -1 : 1)); return; }
        if (mode === 'fixture' && isRail(activeZone) && lastPointer === 'touch') {
            // Settle with one garment exactly in the middle, facing you.
            const s = nearestSlot(activeZone!, zoneX);
            if (s) { setFocus(s); centerOn(s); }
            return;
        }
        if (mode === 'hall' && narrow() && booths.length) {
            // Settle on the booth now nearest the middle; a quick flick moves one booth.
            const x = booths[hallIndex].x + hallDrag;
            let best = hallIndex;
            booths.forEach((b, i) => { if (Math.abs(b.x - x) < Math.abs(booths[best].x - x)) best = i; });
            if (best === hallIndex && Math.abs(dx) > 50) best += dx < 0 ? 1 : -1;
            focusBooth(best);
        }
    };
    renderer.domElement.addEventListener('pointerdown', onDown);
    renderer.domElement.addEventListener('pointermove', onDrag);
    renderer.domElement.addEventListener('pointerup', onUp);
    renderer.domElement.addEventListener('pointercancel', onUp);
    renderer.domElement.addEventListener('pointermove', onMove);
    renderer.domElement.addEventListener('click', onClick);
    renderer.domElement.addEventListener('wheel', onWheel, { passive: false });
    window.addEventListener('keydown', onKey);

    // Frame loop ------------------------------------------------------------------------
    const tmp = new Vector3(), side = new Vector3(), goal = new Vector3(), goalScale = new Vector3(), lift = new Vector3();
    let last = performance.now(), frame = 0;
    const loop = () => {
        frame = requestAnimationFrame(loop);
        const t = performance.now(); const dt = Math.min(.05, (t - last) / 1000); last = t; now = t;
        let moving = tweens.length > 0, shading = false;
        for (let i = tweens.length - 1; i >= 0; i--) {
            const tw = tweens[i];
            const k = Math.min(1, (now - tw.start) / tw.duration);
            tw.tick(k);
            if (k >= 1) { tweens.splice(i, 1); tw.done(); }
        }
        // Camera stays exactly where it is put: no sway, so lights and reflections never drift.
        camera.position.copy(camPos);
        camera.lookAt(camTarget);


        // Products: small hover step on an open fixture.
        for (const s of allSlots()) {
            if (Math.abs(s.hoverTarget - s.hover) > 1e-4) shading = true;
            s.hover += (s.hoverTarget - s.hover) * (1 - Math.exp(-dt * 14));
            // Hover only lifts the product a touch on its hanger; it keeps its place in the overlap.
            s.mesh.position.copy(s.base).add(lift.set(0, s.hover * .035, 0));
            const r = rackOf(s);
            if (r) {
                if (Math.abs(r.target - r.turn) > 1e-3 || Math.abs(r.shiftTarget - r.shift) > 1e-4) moving = true;
                r.turn += (r.target - r.turn) * (1 - Math.exp(-dt * 11));
                r.shift += (r.shiftTarget - r.shift) * (1 - Math.exp(-dt * 12));
                // With a side photo: swivel on the hook through edge-on, swapping side ↔ front photo halfway.
                // Without one: the front photo simply turns away to show its edge.
                const swivel = r.side ? (r.turn < .5 ? r.turn : r.turn - 1) * Math.PI * (arabic ? -1 : 1) : (1 - r.turn) * 1.2 * (arabic ? -1 : 1);
                const mat = s.mesh.material as MeshStandardMaterial;
                if (r.side && r.front) { const want = r.turn < .5 ? r.side : r.front; if (mat.map !== want) mat.map = want; }
                s.mesh.position.x += r.shift; s.mesh.position.z += .06 * r.turn;
                s.mesh.quaternion.copy(s.baseQuat); s.mesh.rotateY(swivel);
                if (r.rig) { r.rig.position.set(r.rigBase.x + r.shift, r.rigBase.y, r.rigBase.z + .06 * r.turn); r.rig.rotation.y = swivel; }
                const shade = s.mesh.userData.wallShadow as Mesh | undefined;
                if (shade) shade.position.x = s.base.x + .1 + r.shift;
            }
        }
        // Colour carousel: the opened product in front, its other colours to the sides.
        const fwd = tmp.subVectors(camTarget, camera.position).normalize();
        const right = side.crossVectors(fwd, camera.up).normalize();
        const flip = arabic ? -1 : 1;
        let focusCar = 0, flying = false;
        const phone = narrow() && host.clientWidth <= 700;
        for (const c of cards) {
            const s = c.slot;
            const d = c.index - colorFocus, ad = Math.abs(d);
            const target = chosen === s && ad <= 2 ? 1 : 0;
            if (Math.abs(target - c.car) > 1e-4) moving = true;
            c.car += (target - c.car) * (1 - Math.exp(-dt * (target ? 8.5 : 11)));
            if (target) {
                if (!c.ready) { c.slide.copy(s.mesh.position); c.slideScale.copy(s.baseScale); c.ready = true; }
                const planeH = (c.mesh.geometry as PlaneGeometry).parameters.height;
                const height = (s.zone.kind === 'shoes' ? .42 : .66) * (1 - ad * .26) * (phone ? .72 : 1);
                // Side colours stay on screen on narrow (portrait) viewports too.
                const halfW = Math.tan(MathUtils.degToRad(camera.fov / 2)) * 2 * camera.aspect;
                const gap = Math.min(s.zone.kind === 'shoes' ? .78 : .72, halfW * .62);
                goal.copy(camera.position).addScaledVector(fwd, 1.5 + ad * .5).addScaledVector(right, d * flip * gap);
                goal.y -= .05 + ad * .03 - (phone ? .07 : 0); // phones: between the hint and the bottom sheet
                if (c.slide.distanceToSquared(goal) > 1e-8) moving = true;
                const glide = 1 - Math.exp(-dt * (c.car > .95 ? 18 : 10)); // fly out at the old pace, then switch colours quickly
                c.slide.lerp(goal, glide);
                c.slideScale.lerp(goalScale.copy(s.baseScale).multiplyScalar(height / planeH), glide);
            }
            const k = ease.outSoft(Math.min(1, c.car));
            c.mesh.position.copy(s.mesh.position).lerp(c.slide, k);
            c.mesh.quaternion.copy(s.baseQuat).slerp(camera.quaternion, k);
            c.mesh.scale.copy(s.baseScale).lerp(c.slideScale, k);
            c.mesh.renderOrder = 10 - ad;
            c.mesh.visible = c.car > (chosen ? .01 : .035);
            if (c.mesh.visible) flying = true;
            if (d === 0) focusCar = c.car;
        }
        // The product leaves its fixture while its cards are out, and returns once they are home.
        for (const c of cards) if (c.slot.mesh.visible === flying) { c.slot.mesh.visible = !flying; shading = true; }
        if (!chosen && cards.length && !flying) { clearCards(); shading = true; }
        if (chosen && !frozen) bokeh.enabled = true;
        const blur = bokeh.uniforms as unknown as Record<string, { value: number }>;
        blur.maxblur.value = .018 * focusCar;
        blur.focus.value = .6;
        if (!chosen && focusCar < .002) bokeh.enabled = false;
        // Product open, room fully blurred and the camera still: photograph the room once, then reuse it.
        const still2 = !!chosen && focusCar > .995 && !tweens.length && !shading;
        roomShot.enabled = false;
        if (!still2) { shotTaken = false; setFrozen(false); }
        else if (!shotTaken && redraw > 0) { roomShot.enabled = true; shotTaken = true; }
        else if (shotTaken && !frozen) setFrozen(true);

        if (moving || shading) invalidate(shading);
        if (redraw <= 0) return;
        redraw--;
        composer.render();
    };

    function resize() {
        const w = host.clientWidth, h = host.clientHeight;
        renderer.setSize(w, h, false);
        composer.setSize(w, h);
        bloom.resolution.set(w, h);
        camera.aspect = w / h; camera.updateProjectionMatrix();
        shotTaken = false; setFrozen(false);
        mirror.getRenderTarget().setSize(Math.max(1, Math.round(w * .25)), Math.max(1, Math.round(h * .25)));
        if (mode === 'hall' && !tweens.length) { const p = hallPose(); camPos.copy(p.pos); camTarget.copy(p.target); }
        if (mode === 'booth' && !tweens.length && current >= 0) { const p = boothPose(current); camPos.copy(p.pos); camTarget.copy(p.target); }
        if ((mode === 'fixture' || mode === 'product') && !tweens.length && activeZone) { const p = fixturePose(activeZone, zoneX); camPos.copy(p.pos); camTarget.copy(p.target); }
        invalidate();
    }
    const observer = new ResizeObserver(resize);
    observer.observe(host);
    resize();
    loop();

    return {
        enter, ready, openBooth, focusBooth, backToHall, back, step, closeProduct, pickColor, resize, debug: scene,
        dispose() {
            cancelAnimationFrame(frame);
            observer.disconnect();
            renderer.domElement.removeEventListener('pointermove', onMove);
            renderer.domElement.removeEventListener('pointerdown', onDown);
            renderer.domElement.removeEventListener('pointermove', onDrag);
            renderer.domElement.removeEventListener('pointerup', onUp);
            renderer.domElement.removeEventListener('pointercancel', onUp);
            renderer.domElement.removeEventListener('click', onClick);
            renderer.domElement.removeEventListener('wheel', onWheel);
            window.removeEventListener('keydown', onKey);
            scene.traverse(o => {
                const m = o as Mesh;
                m.geometry?.dispose?.();
                const mat = m.material as Material | Material[] | undefined;
                (Array.isArray(mat) ? mat : mat ? [mat] : []).forEach(x => x.dispose());
            });
            composer.dispose(); pmrem.dispose(); renderer.dispose();
            renderer.domElement.remove();
        },
    };
}
