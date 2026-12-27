import type { Ref } from 'vue';
import { onBeforeUnmount, onMounted } from 'vue';

/**
 * Words orbit in three rings; far words are smaller and fainter and pass
 * behind near ones. Ported from the approved reference. The loop only runs
 * while the galaxy is on screen and the tab is visible; with
 * prefers-reduced-motion the words are placed once (and again on resize).
 */
export function useWordGalaxy(
    orb: Ref<HTMLElement | null>,
    onReady: () => void,
) {
    let frame = 0;
    let seen = true;
    let io: IntersectionObserver | null = null;
    let calm = false;
    let lite = false;
    let last = 0;
    let stars: { el: HTMLElement; ring: number; a: number; v: number }[] = [];

    function place(t: number): void {
        const el = orb.value;

        if (!el) {
            return;
        }

        const w = el.clientWidth;
        const h = el.clientHeight;

        if (!w) {
            return;
        }

        for (const s of stars) {
            const a = s.a + (calm ? 0 : t * s.v);
            const depth = (Math.sin(a) + 1) / 2;
            const rx = Math.max(70, w / 2 - 70) * [0.55, 0.8, 1][s.ring];
            const ry = h * [0.2, 0.3, 0.4][s.ring];
            const x = Math.cos(a) * rx;
            const y = Math.sin(a) * ry + Math.cos(a) * (s.ring - 1) * h * 0.07;

            s.el.style.transform = `translate(-50%,-50%) translate(${x}px,${y}px) scale(${0.6 + depth * 0.6})`;
            s.el.style.opacity = String(0.3 + depth * 0.7);
            s.el.style.zIndex = String(Math.round(depth * 100));
            // A blur filter per word per frame is costly on phones.
            s.el.style.filter = !lite && depth < 0.3 ? 'blur(1px)' : '';
        }
    }

    // The loop stops itself while the galaxy is off screen or the tab is hidden (no idle wake-ups
    // draining the battery) and wake() restarts it. Phones run at about 30 fps.
    const loop = (t: number): void => {
        frame = 0;

        if (!seen || document.hidden) {
            return;
        }

        if (!lite || t - last >= 32) {
            last = t;
            place(t);
        }

        frame = requestAnimationFrame(loop);
    };
    const wake = (): void => {
        if (!calm && !frame && seen && !document.hidden) {
            frame = requestAnimationFrame(loop);
        }
    };
    const replace = (): void => void setTimeout(() => place(0), 60);

    onMounted(() => {
        const el = orb.value;

        if (!el) {
            return;
        }

        onReady();
        calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        lite = window.matchMedia(
            '(max-width: 767px), (pointer: coarse)',
        ).matches;
        stars = Array.from(el.children).map((child, i) => {
            const ring = i % 3;

            return {
                el: child as HTMLElement,
                ring,
                a: i * 2.4 + ring,
                v: [0.00022, 0.00016, 0.00012][ring],
            };
        });
        io = new IntersectionObserver((e) => {
            seen = e[e.length - 1].isIntersecting;
            wake();
        });
        io.observe(el);
        place(0);

        if (calm) {
            window.addEventListener('resize', replace);
        } else {
            document.addEventListener('visibilitychange', wake);
            frame = requestAnimationFrame(loop);
        }
    });

    onBeforeUnmount(() => {
        cancelAnimationFrame(frame);
        io?.disconnect();
        window.removeEventListener('resize', replace);
        document.removeEventListener('visibilitychange', wake);
    });
}
