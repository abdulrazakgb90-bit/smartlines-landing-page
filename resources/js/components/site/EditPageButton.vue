<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';

/** The "تحرير الصفحة" button. Loaded on demand, and only for signed-in people who may edit (see PublicLayout). */
defineProps<{ url: string; label: string }>();
</script>

<template>
    <Link
        :href="url"
        class="fixed end-6 bottom-6 z-[210] inline-flex items-center gap-2 rounded-full bg-gradient-to-l from-[#07858C] via-[#5029B5] to-[#7A1790] px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-[#5029b5]/40 transition outline-none hover:brightness-110 focus-visible:ring-4 focus-visible:ring-white/60"
    >
        <Pencil class="size-4" aria-hidden="true" />
        {{ label }}
    </Link>
</template>
