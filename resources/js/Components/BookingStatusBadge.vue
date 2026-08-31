<script setup>
defineProps({
    status: { type: String, required: true },
});

const styles = {
    confirmed: 'bg-green-50 text-green-700 ring-green-600/20',
    cancelled: 'bg-red-50 text-red-700 ring-red-600/20',
    completed: 'bg-gray-100 text-gray-600 ring-gray-500/20',
};

const labels = {
    confirmed: 'Confirmed',
    cancelled: 'Cancelled',
    completed: 'Completed',
};
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
          :class="styles[status]">
        {{ labels[status] }}
    </span>
</template>