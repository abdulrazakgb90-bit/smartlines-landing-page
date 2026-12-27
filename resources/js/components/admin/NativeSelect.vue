<script setup lang="ts">
// A native <select>: fully keyboard and screen-reader accessible, and right at home in RTL.
defineProps<{
    options: { value: string; label: string }[];
    placeholder?: string;
}>();
const model = defineModel<string>();
</script>

<template>
    <select
        v-model="model"
        class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30 dark:[&>option]:bg-background"
    >
        <option v-if="placeholder !== undefined" value="">
            {{ placeholder }}
        </option>
        <option v-for="o in options" :key="o.value" :value="o.value">
            {{ o.label }}
        </option>
    </select>
</template>
