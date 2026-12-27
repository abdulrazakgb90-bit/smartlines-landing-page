import type { Ref } from 'vue';
import { onBeforeUnmount, onMounted, toValue, watch } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import type { NetworkCorner } from '@/types/site';

/**
 * Canvas logic of the SmartLines digital footprint, ported from the approved
 * reference. One canvas per section draws two layers:
 *   1. a still triangle mesh anchored in the section corners (with a pulse that
 *      travels along one edge), and
 *   2. floating dots that link to each other and to the pointer.
 *
 * Behaviour:
 *   - one shared animation loop for every network on the page, started only
 *     while at least one network is on screen and the tab is visible;
 *   - a network is skipped while its section is off screen;
 *   - with prefers-reduced-motion it paints a single still frame (and repaints
 *     on resize, theme change and visibility) instead of animating;
 *   - everything is released when the component unmounts (page leave).
 */

type Mesh = {
    nodes: MeshNode[];
    edges: [number, number][];
    path: number[];
};
type MeshNode = {
    bx: number;
    by: number;
    x: number;
    y: number;
    f: number;
    k: number;
    hub: boolean;
    near: number;
};
type Floater = {
    x: number;
    y: number;
    vx: number;
    vy: number;
    r: number;
    big: boolean;
};
type Network = {
    host: HTMLElement;
    canvas: HTMLCanvasElement;
    ctx: CanvasRenderingContext2D;
    corners: () => readonly NetworkCorner[];
    floating: () => boolean;
    visible: boolean;
    dirty: boolean;
    w: number;
    h: number;
    meshes: Mesh[];
    floaters: Floater[];
    last: number;
};

const networks = new Set<Network>();

/**
 * Phones and tablets: fewer dots, a lower pixel ratio, no glow, 30 fps. The O(n²) dot links and
 * the full-screen canvas are what drain a phone's battery, and nobody sees the difference there.
 */
const lite = (): boolean =>
    matchMedia('(max-width: 767px), (pointer: coarse)').matches;
const LITE_FRAME_MS = 32;
let lastPaint = 0;
const pointer = { x: -1e4, y: -1e4 };
let frame = 0;
let listening = false;
let motionQuery: MediaQueryList | null = null;
let classWatcher: MutationObserver | null = null;

const calm = (): boolean => motionQuery?.matches ?? false;
const isDark = (): boolean =>
    document.documentElement.classList.contains('dark');

function buildMesh(w: number, h: number, [cx, cy]: NetworkCorner): Mesh {
    const S = w < 600 ? 54 : 76;
    const H = (S * Math.sqrt(3)) / 2;
    const R = Math.min(
        w < 600 ? 190 : 370,
        Math.max(w * 0.3, 190),
        Math.max(h * 0.9, 200),
    );
    const map = new Map<string, number>();
    const nodes: MeshNode[] = [];
    const edges: [number, number][] = [];

    for (let j = 0; j * H < R; j++) {
        for (let i = 0; i * S < R + S; i++) {
            const dx = i * S + (j % 2 ? S / 2 : 0);
            const dy = j * H;
            const d = Math.hypot(dx, dy) / R;

            if (d > 1) {
                continue;
            }

            map.set(`${i},${j}`, nodes.length);
            nodes.push({
                bx: cx ? w - dx : dx,
                by: cy ? h - dy : dy,
                x: 0,
                y: 0,
                f: 1 - d,
                k: (dx + dy) / 130,
                hub: (i + 2 * j) % 5 === 0,
                near: 0,
            });
        }
    }

    map.forEach((n, key) => {
        const [i, j] = key.split(',').map(Number);
        const o = j % 2 ? 1 : 0;

        for (const [a, b] of [
            [i + 1, j],
            [i + o, j + 1],
            [i + o - 1, j + 1],
        ]) {
            const m = map.get(`${a},${b}`);

            if (m !== undefined) {
                edges.push([n, m]);
            }
        }
    });

    // Pulse path: along one side of the mesh.
    const path: number[] = [];

    for (let j = 0, i = 2; map.has(`${i},${j}`); j++) {
        path.push(map.get(`${i},${j}`) as number);

        if (j % 2) {
            i++;
        }
    }

    return { nodes, edges, path };
}

function measure(n: Network): void {
    const w = n.host.clientWidth;
    const h = n.host.clientHeight;
    const dpr = Math.min(window.devicePixelRatio || 1, lite() ? 1.25 : 2);

    n.dirty = false;

    if (!w || !h || (w === n.w && h === n.h)) {
        return;
    }

    n.w = w;
    n.h = h;
    n.canvas.width = w * dpr;
    n.canvas.height = h * dpr;
    n.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    n.meshes = h < 220 ? [] : n.corners().map((c) => buildMesh(w, h, c));

    // Floating dots: even cells with a random offset and heading each.
    const count =
        h < 220 || !n.floating()
            ? 0
            : Math.min(
                  lite() ? 36 : 110,
                  Math.max(18, Math.round((w * h) / (w < 600 ? 17000 : 30000))),
              );
    const cols = Math.max(1, Math.round(Math.sqrt((count * w) / h)));
    const rows = Math.ceil(count / cols);

    n.floaters = Array.from({ length: count }, (_, i) => {
        const big = Math.random() < 0.14;
        const angle = Math.random() * 6.283;
        const speed = 0.07 + Math.random() * 0.11;

        return {
            x: ((i % cols) + Math.random()) * (w / cols),
            y: (Math.floor(i / cols) + Math.random()) * (h / rows),
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed,
            r: big ? 2.4 + Math.random() * 0.9 : 0.9 + Math.random() * 0.9,
            big,
        };
    });
}

function draw(n: Network, t: number, still: boolean): void {
    const { ctx: x, w, h } = n;
    const light = !isDark();
    const line = light ? '80,41,181' : '150,130,235';
    const dot = light ? '69,42,144' : '196,180,255';
    const link = light ? '92,62,190' : '157,128,255';
    // Reading the canvas position forces a layout, so only do it while a mouse is over the page.
    const hasPointer = pointer.x > -1e3;
    const box = hasPointer ? n.canvas.getBoundingClientRect() : null;
    const mx = box ? pointer.x - box.left : -1e4;
    const my = box ? pointer.y - box.top : -1e4;
    const glow = !lite();
    const T = still ? 0 : t;

    x.clearRect(0, 0, w, h);

    // Floating dots and their links.
    const F = n.floaters;
    const D = w < 600 ? 120 : 175;
    const step = still ? 0 : Math.min(3, (t - (n.last || t)) / 16.7);

    n.last = t;

    for (const p of F) {
        p.x += p.vx * step;
        p.y += p.vy * step;

        if (p.x < -10) {
            p.x = w + 10;
        } else if (p.x > w + 10) {
            p.x = -10;
        }

        if (p.y < -10) {
            p.y = h + 10;
        } else if (p.y > h + 10) {
            p.y = -10;
        }
    }

    x.lineWidth = 0.8;

    for (let i = 0; i < F.length; i++) {
        const p = F[i];

        for (let k = i + 1; k < F.length; k++) {
            const q = F[k];
            const d = Math.hypot(p.x - q.x, p.y - q.y);

            if (d < D) {
                x.strokeStyle = `rgba(${link},${(1 - d / D) * (light ? 0.42 : 0.34)})`;
                x.beginPath();
                x.moveTo(p.x, p.y);
                x.lineTo(q.x, q.y);
                x.stroke();
            }
        }

        const m = Math.hypot(p.x - mx, p.y - my);

        if (m < D) {
            x.strokeStyle = `rgba(${link},${(1 - m / D) * 0.45})`;
            x.beginPath();
            x.moveTo(p.x, p.y);
            x.lineTo(mx, my);
            x.stroke();
        }
    }

    for (const p of F) {
        x.fillStyle = light
            ? p.big
                ? '#5029b5'
                : '#7a68b8'
            : p.big
              ? '#d7baff'
              : '#a798df';
        x.shadowColor = light ? 'rgba(80,41,181,.5)' : '#b08cff';
        x.shadowBlur = glow && p.big ? 12 : 0;
        x.globalAlpha = 0.88;
        x.beginPath();
        x.arc(p.x, p.y, p.r, 0, 6.3);
        x.fill();
    }

    x.shadowBlur = 0;
    x.globalAlpha = 1;

    // Triangle mesh in the corners.
    for (const g of n.meshes) {
        for (const p of g.nodes) {
            p.x = p.bx + Math.sin(T / 5200 + p.k) * 4;
            p.y = p.by + Math.cos(T / 6400 + p.k) * 4;
            p.near = Math.max(0, 1 - Math.hypot(p.x - mx, p.y - my) / 150);
        }

        x.lineWidth = 1;

        for (const [a, b] of g.edges) {
            const p = g.nodes[a];
            const q = g.nodes[b];
            const f = Math.min(p.f, q.f);

            x.strokeStyle = `rgba(${line},${f * 0.34 + Math.max(p.near, q.near) * 0.28})`;
            x.beginPath();
            x.moveTo(p.x, p.y);
            x.lineTo(q.x, q.y);
            x.stroke();
        }

        for (const p of g.nodes) {
            const a = Math.min(1, p.f * 0.9 + 0.08 + p.near * 0.6);

            x.fillStyle = `rgba(${dot},${a})`;
            x.beginPath();
            x.arc(p.x, p.y, p.hub ? 2.6 : 1.3, 0, 6.3);
            x.fill();

            if (p.hub) {
                x.strokeStyle = `rgba(7,133,140,${a * 0.8})`;
                x.beginPath();
                x.arc(p.x, p.y, 7, 0, 6.3);
                x.stroke();
            }
        }

        if (!still && g.path.length > 1) {
            const L = g.path.length - 1;
            const s = (t / 2600) % L;
            const k = Math.floor(s);
            const p = g.nodes[g.path[k]];
            const q = g.nodes[g.path[k + 1]];
            const u = s - k;
            const px = p.x + (q.x - p.x) * u;
            const py = p.y + (q.y - p.y) * u;
            const glow = x.createRadialGradient(px, py, 0, px, py, 11);

            glow.addColorStop(
                0,
                `rgba(20,190,200,${Math.sin((Math.PI * s) / L)})`,
            );
            glow.addColorStop(1, 'rgba(20,190,200,0)');
            x.fillStyle = glow;
            x.beginPath();
            x.arc(px, py, 11, 0, 6.3);
            x.fill();
        }
    }
}

function paint(t: number, still: boolean): void {
    for (const n of networks) {
        if (!n.visible) {
            continue;
        }

        if (n.dirty || !n.w) {
            measure(n);
        }

        if (n.w) {
            draw(n, t, still);
        }
    }
}

function tick(t: number): void {
    frame = 0;

    // 30 fps on phones: skip this frame, the next one is already queued by sync().
    if (lite() && t - lastPaint < LITE_FRAME_MS) {
        sync();

        return;
    }

    lastPaint = t;
    paint(t, false);
    sync();
}

/** Start or stop the shared loop, or paint one still frame, as needed. */
function sync(): void {
    const anyVisible = [...networks].some((n) => n.visible);

    if (calm()) {
        if (frame) {
            cancelAnimationFrame(frame);
            frame = 0;
        }

        if (anyVisible) {
            paint(0, true);
        }

        return;
    }

    if (anyVisible && !document.hidden) {
        frame ||= requestAnimationFrame(tick);
    } else if (frame) {
        cancelAnimationFrame(frame);
        frame = 0;
    }
}

const onPointerMove = (e: PointerEvent): void => {
    // A finger leaves no hover: its last position would keep drawing lines to an empty spot.
    if (e.pointerType === 'touch') {
        pointer.x = pointer.y = -1e4;

        return;
    }

    pointer.x = e.clientX;
    pointer.y = e.clientY;
};
const onPointerLeave = (): void => {
    pointer.x = pointer.y = -1e4;
};
const onMotionChange = (): void => sync();
const onVisibility = (): void => sync();
const onThemeOrResize = (): void => {
    if (calm()) {
        setTimeout(sync, 60);
    }
};

function listen(): void {
    if (listening) {
        return;
    }

    listening = true;
    motionQuery = matchMedia('(prefers-reduced-motion: reduce)');
    motionQuery.addEventListener('change', onMotionChange);
    addEventListener('pointermove', onPointerMove, { passive: true });
    document.addEventListener('pointerleave', onPointerLeave);
    document.addEventListener('visibilitychange', onVisibility);
    addEventListener('resize', onThemeOrResize);
    classWatcher = new MutationObserver(onThemeOrResize);
    classWatcher.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
}

function unlisten(): void {
    if (!listening) {
        return;
    }

    listening = false;
    motionQuery?.removeEventListener('change', onMotionChange);
    removeEventListener('pointermove', onPointerMove);
    document.removeEventListener('pointerleave', onPointerLeave);
    document.removeEventListener('visibilitychange', onVisibility);
    removeEventListener('resize', onThemeOrResize);
    classWatcher?.disconnect();
    classWatcher = null;

    if (frame) {
        cancelAnimationFrame(frame);
        frame = 0;
    }
}

export type BrandNetworkOptions = {
    /** Corners that get a triangle mesh. */
    corners: MaybeRefOrGetter<readonly NetworkCorner[]>;
    /** Show the floating, linked dots (the "floating network" section option). */
    floating?: MaybeRefOrGetter<boolean>;
};

/**
 * Draws the brand network on `canvas`. The canvas must be a direct child of the
 * section it decorates: its parent element is what gets measured and observed.
 */
export function useBrandNetwork(
    canvas: Ref<HTMLCanvasElement | null>,
    options: BrandNetworkOptions,
): void {
    let net: Network | null = null;
    let intersection: IntersectionObserver | null = null;
    let resize: ResizeObserver | null = null;

    function rebuild(): void {
        if (net) {
            net.w = 0;
            net.dirty = true;
            sync();
        }
    }

    onMounted(() => {
        const el = canvas.value;
        const host = el?.parentElement;
        const ctx = el?.getContext('2d');

        if (!el || !host || !ctx) {
            return;
        }

        net = {
            host,
            canvas: el,
            ctx,
            corners: () => toValue(options.corners),
            floating: () => toValue(options.floating ?? true),
            visible: false,
            dirty: true,
            w: 0,
            h: 0,
            meshes: [],
            floaters: [],
            last: 0,
        };

        networks.add(net);
        listen();

        intersection = new IntersectionObserver((entries) => {
            if (net) {
                net.visible = entries[entries.length - 1].isIntersecting;
                sync();
            }
        });
        intersection.observe(host);

        resize = new ResizeObserver(() => {
            if (net) {
                net.dirty = true;
                sync();
            }
        });
        resize.observe(host);
    });

    watch(
        () => [toValue(options.corners), toValue(options.floating ?? true)],
        rebuild,
        { deep: true },
    );

    onBeforeUnmount(() => {
        intersection?.disconnect();
        resize?.disconnect();

        if (net) {
            networks.delete(net);
            net = null;
        }

        if (networks.size === 0) {
            unlisten();
        } else {
            sync();
        }
    });
}
