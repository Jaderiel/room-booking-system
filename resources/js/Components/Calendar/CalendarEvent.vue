<script setup>
defineProps({
    booking: { type: Object, required: true },
    compact: { type: Boolean, default: false },
});

const styles = {
    confirmed: 'bg-indigo-50 text-indigo-700 border-indigo-200',
    completed: 'bg-gray-50 text-gray-600 border-gray-200',
    cancelled: 'bg-red-50/60 text-red-400 border-red-100 line-through',
};

const formatTime = (t) => {
    const [h, m] = t.split(':');
    return `${((h % 12) || 12)}:${m} ${h < 12 ? 'AM' : 'PM'}`;
};
</script>

<template>
    <button
        type="button"
        class="w-full text-left rounded-md border px-2 py-1 text-xs transition-shadow hover:shadow-sm"
        :class="styles[booking.status]"
    >
        <p v-if="!compact" class="font-medium">{{ formatTime(booking.start_time) }}–{{ formatTime(booking.end_time) }}</p>
        <p class="truncate font-medium">{{ booking.title }}</p>
        <p class="truncate opacity-75">{{ booking.room.name }}</p>
    </button>
</template>