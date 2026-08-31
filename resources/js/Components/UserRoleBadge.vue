<script setup>
defineProps({ role: { type: String, required: true } });

const styles = {
    administrator: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    staff: 'bg-blue-50 text-blue-700 ring-blue-600/20',
};

const labels = {
    administrator: 'Administrator',
    staff: 'Staff',
};
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset" :class="styles[role]">
        {{ labels[role] }}
    </span>
</template>