<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageHeading from '@/components/admin/PageHeading.vue';
import { useAdmin } from '@/composables/useAdmin';

const { t } = useAdmin();
</script>

<template>
    <Head :title="t('settings.title')" />

    <div class="flex flex-col gap-6 p-4">
        <PageHeading
            :title="t('settings.title')"
            :description="t('settings.soon')"
        />
    </div>
</template>
