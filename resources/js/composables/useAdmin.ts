import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

type Params = Record<string, string | number>;

/** Admin UI text comes from lang/ar/admin.php (shared as the `admin` prop), never from the components. */
export function useAdmin() {
    const page = usePage();
    const dictionary = computed(() => page.props.admin ?? {});
    const can = computed(() => page.props.auth.can);

    function t(key: string, params: Params = {}): string {
        let value: unknown = dictionary.value;

        for (const part of key.split('.')) {
            value =
                value && typeof value === 'object'
                    ? (value as Record<string, unknown>)[part]
                    : undefined;
        }

        if (typeof value !== 'string') {
            return key;
        }

        return Object.entries(params).reduce(
            (text, [name, replacement]) =>
                text.replaceAll(`:${name}`, String(replacement)),
            value,
        );
    }

    /** A list from the dictionary (for example the CSV headers). */
    function list(key: string): string[] {
        let value: unknown = dictionary.value;

        for (const part of key.split('.')) {
            value =
                value && typeof value === 'object'
                    ? (value as Record<string, unknown>)[part]
                    : undefined;
        }

        return Array.isArray(value) ? (value as string[]) : [];
    }

    /** Dates and times in Arabic wording with Latin digits, matching phone numbers and emails. */
    function formatDate(iso: string | null, withTime = true): string {
        if (!iso) {
            return '';
        }

        return new Intl.DateTimeFormat('ar-u-nu-latn', {
            dateStyle: 'medium',
            ...(withTime ? { timeStyle: 'short' } : {}),
        }).format(new Date(iso));
    }

    function formatBytes(bytes: number): string {
        return bytes >= 1024 * 1024
            ? `${(bytes / 1024 / 1024).toFixed(1)} MB`
            : `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return { t, list, can, formatDate, formatBytes };
}
