<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    title: { type: String, required: true },
});
</script>

<template>
    <Head :title="title" />
    <AuthenticatedLayout :title="title">
        <div class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center">
            <p class="text-gray-500">{{ title }} — coming in a later phase.</p>
        </div>
    </AuthenticatedLayout>
</template>