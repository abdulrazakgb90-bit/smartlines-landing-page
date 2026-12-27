<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import { useSiteTheme } from '@/composables/useSiteTheme';

const page = usePage();
const site = computed(() => page.props.site);
const { isDark, toggle } = useSiteTheme();
const open = ref(false);

const path = computed(() => page.url.split('?')[0]);
const isCurrent = (href: string) =>
    href === '/' ? path.value === '/' : path.value.startsWith(href);

// Close the mobile menu after any navigation.
const stop = router.on('navigate', () => (open.value = false));

onBeforeUnmount(() => stop());
</script>

<template>
    <header class="sl-nav">
        <div class="sl-navbox">
            <Link href="/" class="sl-brand">
                <img
                    class="sl-logo"
                    src="/images/brand/logo.svg"
                    :alt="site.brand.name"
                    width="140"
                    height="42"
                />
            </Link>
            <button
                type="button"
                class="sl-theme"
                :title="site.ui.theme_title"
                :aria-label="
                    isDark ? site.ui.switch_to_light : site.ui.switch_to_dark
                "
                :aria-pressed="!isDark"
                @click="toggle"
            >
                <svg class="sun" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="4.2" />
                    <path
                        d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M19.1 4.9l-1.8 1.8M6.7 17.3l-1.8 1.8"
                    />
                </svg>
                <svg class="moon" viewBox="0 0 24 24" aria-hidden="true">
                    <path
                        d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"
                    />
                </svg>
            </button>
            <button
                type="button"
                class="sl-menu"
                aria-controls="site-links"
                :aria-expanded="open"
                @click="open = !open"
            >
                {{ site.ui.menu }}
            </button>
            <nav id="site-links" class="sl-links" :class="{ 'is-open': open }">
                <Link
                    v-for="item in site.nav"
                    :key="item.href"
                    :href="item.href"
                    class="sl-link"
                    :aria-current="isCurrent(item.href) ? 'page' : undefined"
                >
                    {{ item.label }}
                </Link>
                <Link :href="site.cta.href" class="sl-cta">
                    {{ site.cta.label }}
                </Link>
            </nav>
        </div>
    </header>
</template>
