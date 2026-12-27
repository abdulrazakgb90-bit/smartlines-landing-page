<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Boxes,
    Briefcase,
    ExternalLink,
    FileText,
    Image,
    Newspaper,
    Search,
    Shuffle,
    Inbox,
    LayoutGrid,
    Settings,
    Users,
    Wrench,
    Building2,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useAdmin } from '@/composables/useAdmin';
import { home } from '@/routes';
import { index as clients } from '@/routes/admin/clients';
import { index as leads } from '@/routes/admin/leads';
import { index as media } from '@/routes/admin/media';
import { index as pages } from '@/routes/admin/pages';
import { index as posts } from '@/routes/admin/posts';
import { index as products } from '@/routes/admin/products';
import { index as redirects } from '@/routes/admin/redirects';
import { index as seo } from '@/routes/admin/seo';
import { index as services } from '@/routes/admin/services';
import { index as users } from '@/routes/admin/users';
import { index as works } from '@/routes/admin/works';
import { home as adminHome, settings } from '@/routes/admin';
import type { NavItem } from '@/types';

const { t, can } = useAdmin();

// Hiding an item is only a convenience: every one of these URLs is also refused by the server.
const mainItems = computed<NavItem[]>(() => [
    { title: t('nav.home'), href: adminHome(), icon: LayoutGrid, exact: true },
    ...(can.value?.leads
        ? [{ title: t('nav.leads'), href: leads(), icon: Inbox }]
        : []),
]);

const contentItems = computed<NavItem[]>(() => [
    { title: t('nav.pages'), href: pages(), icon: FileText },
    ...(can.value?.products
        ? [{ title: t('nav.products'), href: products(), icon: Boxes }]
        : []),
    ...(can.value?.services
        ? [{ title: t('nav.services'), href: services(), icon: Wrench }]
        : []),
    { title: t('nav.posts'), href: posts(), icon: Newspaper },
    { title: t('nav.works'), href: works(), icon: Briefcase },
    { title: t('nav.clients'), href: clients(), icon: Building2 },
    { title: t('nav.media'), href: media(), icon: Image },
]);

const adminItems = computed<NavItem[]>(() => [
    ...(can.value?.users
        ? [{ title: t('nav.users'), href: users(), icon: Users }]
        : []),
    ...(can.value?.settings
        ? [
              { title: t('nav.seo'), href: seo(), icon: Search },
              { title: t('nav.redirects'), href: redirects(), icon: Shuffle },
          ]
        : []),
    ...(can.value?.settings
        ? [{ title: t('nav.settings'), href: settings(), icon: Settings }]
        : []),
]);
</script>

<template>
    <Sidebar side="right" collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="adminHome()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainItems" :label="t('nav.section_main')" />
            <NavMain :items="contentItems" :label="t('nav.section_content')" />
            <NavMain
                v-if="adminItems.length"
                :items="adminItems"
                :label="t('nav.section_admin')"
            />
        </SidebarContent>

        <SidebarFooter>
            <SidebarGroup class="group-data-[collapsible=icon]:p-0">
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton as-child>
                                <a
                                    :href="home().url"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <ExternalLink />
                                    <span>{{ t('nav.view_site') }}</span>
                                </a>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
