<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    room: { type: Object, required: true },
});

const formatTime = (time) => {
    const [h, m] = time.split(':');
    const hour = ((h % 12) || 12);
    const suffix = h < 12 ? 'AM' : 'PM';
    return `${hour}:${m} ${suffix}`;
};
</script>

<template>
    <Head :title="room.name" />
    <AuthenticatedLayout :title="room.name">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">{{ room.name }}</h2>
                        <p class="text-sm text-gray-500">Room {{ room.room_number }} — {{ room.building }}, {{ room.floor }}</p>
                    </div>
                    <StatusBadge :status="room.status" />
                </div>

                <p v-if="room.description" class="mt-4 text-sm text-gray-600">{{ room.description }}</p>

                <div class="mt-4 grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">Capacity</p>
                        <p class="font-medium text-gray-900">{{ room.capacity }} people</p>
                    </div>
                </div>

                <div v-if="room.features?.length" class="mt-4">
                    <p class="text-sm text-gray-500 mb-2">Features</p>
                    <div class="flex flex-wrap gap-1.5">
                        <span v-for="feature in room.features" :key="feature"
                              class="rounded-md bg-gray-50 px-2 py-1 text-xs text-gray-600">
                            {{ feature }}
                        </span>
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <Link href="/rooms" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Back to Rooms
                    </Link>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Upcoming Bookings</h3>

                <div v-if="!room.bookings?.length" class="text-sm text-gray-500">
                    No upcoming bookings.
                </div>

                <ul v-else class="space-y-3">
                    <li v-for="booking in room.bookings" :key="booking.id" class="border-b border-gray-100 pb-3 last:border-0">
                        <p class="text-sm font-medium text-gray-900">{{ booking.title }}</p>
                        <p class="text-xs text-gray-500">
                            {{ booking.booking_date }} · {{ formatTime(booking.start_time) }}–{{ formatTime(booking.end_time) }}
                        </p>
                        <p class="text-xs text-gray-400">Booked by {{ booking.user?.name }}</p>
                    </li>
                </ul>
            </div>
        </div>
    </AuthenticatedLayout>
</template>