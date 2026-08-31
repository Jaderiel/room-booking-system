<script setup>
defineProps({ status: { type: String, required: true } });

const styles = {
    active: 'bg-green-50 text-green-700 ring-green-600/20',
    inactive: 'bg-gray-100 text-gray-600 ring-gray-500/20',
};
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset capitalize" :class="styles[status]">
        {{ status }}
    </span>
</template>