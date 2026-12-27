<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import SectionShell from '@/components/site/SectionShell.vue';
import type { Block, ClientItem, ClientsData } from '@/types/blocks';

defineProps<{ block: Block<ClientsData, ClientItem[]> }>();
</script>

<template>
    <SectionShell class="sl-clients" :floating="block.options.floating">
        <h2 v-reveal v-edit="'heading'" class="sl-xl">
            {{ block.data.heading }}
        </h2>
        <div class="sl-logos">
            <div class="sl-track">
                <div
                    v-for="g in 2"
                    :key="g"
                    class="sl-group"
                    :aria-hidden="g > 1 ? 'true' : undefined"
                >
                    <div
                        v-for="(c, i) in block.items"
                        :key="i"
                        class="sl-clogo"
                    >
                        <img
                            v-if="c.logo"
                            :src="c.logo.url"
                            :alt="c.logo.alt || c.name"
                        />
                        <template v-else>
                            <i /><span>{{ c.name }}</span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
        <Link
            v-if="block.data.more_link"
            v-edit="'more_link.label'"
            class="sl-more"
            :href="block.data.more_link.href"
            >{{ block.data.more_link.label }}</Link
        >
    </SectionShell>
</template>
