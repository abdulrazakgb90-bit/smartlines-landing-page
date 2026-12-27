<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();

// The site icon the admins uploaded (or the SmartLines default), shared by the server.
const page = usePage();
</script>

<template>
    <img
        :src="page.props.siteIcon"
        alt=""
        width="64"
        height="64"
        :class="['rounded-md object-cover', className]"
        v-bind="$attrs"
    />
</template>
