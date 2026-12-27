import type { Directive } from 'vue';

/**
 * Fade an element in the first time it scrolls into view. Does nothing with
 * prefers-reduced-motion or without IntersectionObserver, and never runs on
 * the server (the element is simply visible).
 */
let observer: IntersectionObserver | null = null;

function shared(): IntersectionObserver {
    return (observer ??= new IntersectionObserver(
        (entries) =>
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    observer?.unobserve(entry.target);
                }
            }),
        { rootMargin: '0px 0px -60px' },
    ));
}

export const vReveal: Directive<HTMLElement> = {
    mounted(el) {
        if (
            typeof IntersectionObserver === 'undefined' ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }

        el.classList.add('sl-rv');
        shared().observe(el);
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};
