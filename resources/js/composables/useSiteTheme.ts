import { onMounted, readonly, ref } from 'vue';

const STORAGE_KEY = 'sl-theme';

// Dark is the default. The inline script in app.blade.php has already applied
// the saved choice before first paint; this keeps the state reactive.
const isDark = ref(true);

function readSaved(): 'light' | 'dark' {
    try {
        return localStorage.getItem(STORAGE_KEY) === 'light' ? 'light' : 'dark';
    } catch {
        return 'dark';
    }
}

/** Apply the visitor's saved public-site theme to <html>. */
export function applyPublicTheme(): void {
    if (typeof document === 'undefined') {
        return;
    }

    const dark = readSaved() === 'dark';

    document.documentElement.classList.toggle('dark', dark);
    isDark.value = dark;
}

export function useSiteTheme() {
    onMounted(() => {
        isDark.value = document.documentElement.classList.contains('dark');
    });

    function setTheme(dark: boolean): void {
        document.documentElement.classList.toggle('dark', dark);
        isDark.value = dark;

        try {
            localStorage.setItem(STORAGE_KEY, dark ? 'dark' : 'light');
        } catch {
            // Private mode: the choice just isn't remembered.
        }
    }

    return {
        isDark: readonly(isDark),
        setTheme,
        toggle: () => setTheme(!isDark.value),
    };
}
