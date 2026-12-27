<script setup lang="ts">
import FormField from '@/components/admin/FormField.vue';
import { Input } from '@/components/ui/input';

defineProps<{ id: string; label: string; error?: string }>();
const model = defineModel<string>({ required: true });
</script>

<template>
    <FormField :label="label" :for="id" :error="error">
        <Input
            :id="id"
            v-model="model"
            type="url"
            dir="ltr"
            placeholder="https://"
        />
    </FormField>
</template>
