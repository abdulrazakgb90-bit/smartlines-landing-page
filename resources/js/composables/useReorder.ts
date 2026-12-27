import { router } from '@inertiajs/vue3';
import type { RouteDefinition } from '@/wayfinder';

/** Moves one row up or down and saves the full order. */
export function useReorder(
    getIds: () => number[],
    target: () => RouteDefinition<'post'>,
) {
    function move(id: number, direction: -1 | 1): void {
        const ids = getIds();
        const from = ids.indexOf(id);
        const to = from + direction;

        if (from < 0 || to < 0 || to >= ids.length) {
            return;
        }

        [ids[from], ids[to]] = [ids[to], ids[from]];
        router.post(target(), { ids }, { preserveScroll: true });
    }

    return { move };
}
