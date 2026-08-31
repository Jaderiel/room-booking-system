<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    bookings: { type: Object, required: true }, // paginator
    filters: { type: Object, default: () => ({}) },
    rooms: { type: Array, required: true },
    users: { type: Array, required: true },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? 'all');
const roomId = ref(props.filters.room_id ?? '');
const userId = ref(props.filters.user_id ?? '');
const date = ref(props.filters.date ?? '');

let debounceTimer = null;
watch([search, status, roomId, userId, date], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get('/bookings', {
            search: search.value, status: status.value, room_id: roomId.value, user_id: userId.value, date: date.value,
        }, { preserveState: true, replace: true });
    }, 300);
});

const formatTime = (t) => {
    const [h, m] = t.split(':');
    return `${((h % 12) || 12)}:${m} ${h < 12 ? 'AM' : 'PM'}`;
};
</script>

<template>
    <Head title="All Bookings" />
    <AuthenticatedLayout title="All Bookings">
        <div class="flex flex-wrap gap-3 mb-6">
            <input v-model="search" type="text" placeholder="Search title..."
                   class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            <select v-model="status" class="rounded-lg border-gray-300 shadow-sm text-sm">
                <option value="all">All Statuses</option>
                <option value="confirmed">Confirmed</option>
                <option value="cancelled">Cancelled</option>
                <option value="completed">Completed</option>
            </select>
            <select v-model="roomId" class="rounded-lg border-gray-300 shadow-sm text-sm">
                <option value="">All Rooms</option>
                <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.name }}</option>
            </select>
            <select v-model="userId" class="rounded-lg border-gray-300 shadow-sm text-sm">
                <option value="">All Users</option>
                <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
            </select>
            <input v-model="date" type="date" class="rounded-lg border-gray-300 shadow-sm text-sm" />
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Title</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Room</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">User</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Date</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Time</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="booking in bookings.data" :key="booking.id">
                        <td class="px-4 py-3 font-medium text-gray-900">{{ booking.title }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ booking.room.name }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ booking.user.name }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ booking.booking_date }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ formatTime(booking.start_time) }}–{{ formatTime(booking.end_time) }}</td>
                        <td class="px-4 py-3"><BookingStatusBadge :status="booking.status" /></td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="`/bookings/${booking.id}`" class="text-indigo-600 hover:text-indigo-800">View</Link>
                        </td>
                    </tr>
                    <tr v-if="bookings.data.length === 0">
                        <td colspan="7" class="px-4 py-12 text-center text-gray-500">No bookings found.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="bookings.links.length > 3" class="mt-4 flex flex-wrap gap-1">
            <Link v-for="link in bookings.links" :key="link.label" :href="link.url ?? '#'"
                  v-html="link.label"
                  class="rounded-lg px-3 py-1.5 text-sm"
                  :class="link.active ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-50'" />
        </div>
    </AuthenticatedLayout>
</template>