<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SiteIcon from '@/components/site/SiteIcon.vue';

const page = usePage();
const site = computed(() => page.props.site);
const footer = computed(() => site.value.footer);
</script>

<template>
    <footer class="sl-footer">
        <div class="sl-fcard">
            <div class="sl-ftop">
                <div class="sl-fbrand">
                    <Link href="/" class="sl-brand">
                        <img
                            class="sl-logo"
                            src="/images/brand/logo.svg"
                            :alt="site.brand.name"
                            width="150"
                            height="46"
                        />
                    </Link>
                    <p>{{ footer.tagline }}</p>
                    <Link :href="site.cta.href" class="sl-fbtn">
                        <span>{{ site.cta.label }}</span>
                        <i aria-hidden="true">←</i>
                    </Link>
                </div>
                <nav class="sl-flinks" :aria-label="site.ui.footer_nav_label">
                    <Link
                        v-for="item in footer.links"
                        :key="item.href"
                        :href="item.href"
                        class="sl-link"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
                <div class="sl-finfo">
                    <a :href="`mailto:${footer.email}`" dir="ltr">{{
                        footer.email
                    }}</a>
                    <p>
                        <template v-for="(line, i) in footer.address" :key="i">
                            <br v-if="i" />{{ line }}
                        </template>
                    </p>
                </div>
                <div class="sl-fsocial">
                    <h3>{{ footer.social_title }}</h3>
                    <div>
                        <a
                            v-for="s in footer.socials"
                            :key="s.icon"
                            :href="s.url"
                            :aria-label="s.label"
                            target="_blank"
                            rel="noopener"
                        >
                            <SiteIcon :name="s.icon" />
                        </a>
                    </div>
                </div>
            </div>
            <div class="sl-fbottom">
                <p>{{ footer.copyright }}</p>
                <p>
                    <Link
                        v-for="item in footer.legal"
                        :key="item.href"
                        :href="item.href"
                    >
                        {{ item.label }}
                    </Link>
                </p>
            </div>
        </div>
    </footer>
</template>
