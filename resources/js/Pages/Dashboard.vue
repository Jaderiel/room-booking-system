<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stats: { type: Object, required: true },
});

const stats = computed(() => [
    { label: 'Total Rooms', value: props.stats.totalRooms },
    { label: 'Available Rooms', value: props.stats.availableRooms },
    { label: "Today's Bookings", value: props.stats.todaysBookings ?? '—' },
    { label: 'Upcoming Bookings', value: props.stats.upcomingBookings ?? '—' },
]);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout title="Dashboard">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="stat in stats"
                 :key="stat.label"
                 class="rounded-xl border border-gray-200 bg-white p-5">
                <p class="text-sm text-gray-500">{{ stat.label }}</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ stat.value }}</p>
            </div>
        </div>

        <div class="mt-8 rounded-xl border border-gray-200 bg-white p-6">
            <p class="text-gray-500">
                Dashboard content (today's schedule, available rooms, upcoming bookings) will be built in Phase 8.
                This is a placeholder confirming the layout, sidebar, and routing work end to end.
            </p>
        </div>
    </AuthenticatedLayout>
</template>