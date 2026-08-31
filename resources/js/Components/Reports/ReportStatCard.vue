<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    hint: { type: String, default: '' },
});
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-5">
        <p class="text-sm text-gray-500">{{ label }}</p>
        <p class="mt-2 text-2xl font-semibold text-gray-900">{{ value }}</p>
        <p v-if="hint" class="mt-1 text-xs text-gray-400">{{ hint }}</p>
    </div>
</template>