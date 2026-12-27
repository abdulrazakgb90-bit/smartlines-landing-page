import { createInertiaApp, router } from '@inertiajs/vue3';
import { defineAsyncComponent } from 'vue';
import { initializeTheme, updateTheme } from '@/composables/useAppearance';
import type { Appearance } from '@/composables/useAppearance';
import { applyPublicTheme } from '@/composables/useSiteTheme';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { vEdit } from '@/directives/edit';
import { vReveal } from '@/directives/reveal';
import { initializeFlashToast } from '@/lib/flashToast';

// Visitors only ever need PublicLayout. The admin, auth and settings layouts pull in the whole
// sidebar and dialog UI kit, so they load on demand and never reach the public site's bundle.
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'));
const AuthLayout = defineAsyncComponent(
    () => import('@/layouts/AuthLayout.vue'),
);
const SettingsLayout = defineAsyncComponent(
    () => import('@/layouts/settings/Layout.vue'),
);

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    // Public pages send a finished title ("الرئيسية | سمارت لاينز"); other screens get the app name appended.
    title: (title) =>
        !title
            ? appName
            : title.includes(' | ')
              ? title
              : `${title} - ${appName}`,
    layout: (name) => {
        switch (true) {
            case name.startsWith('public/'):
                return PublicLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('reveal', vReveal);
        app.directive('edit', vEdit);
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});

// The public site has its own theme (dark default, saved in `sl-theme`);
// the admin and auth screens use the starter kit appearance setting.
// app.blade.php already set the right one before first paint.

function syncSurface(component: string): void {
    const isPublic = component.startsWith('public/');

    document.body.classList.toggle('sl-body', isPublic);

    if (isPublic) {
        applyPublicTheme();
    } else {
        updateTheme(
            (localStorage.getItem('appearance') as Appearance | null) ||
                'system',
        );
    }
}

// Browser-only: the server render (SSR) has no document, window or localStorage.
if (typeof window !== 'undefined') {
    if (!document.body.classList.contains('sl-body')) {
        initializeTheme();
    }

    router.on('navigate', (event) => syncSurface(event.detail.page.component));

    // This will listen for flash toast data from the server...
    initializeFlashToast();
}
