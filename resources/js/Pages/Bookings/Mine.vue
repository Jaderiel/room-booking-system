<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    bookings: { type: Array, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? 'all');
const date = ref(props.filters.date ?? '');

let debounceTimer = null;
watch([search, status, date], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get('/bookings/mine', { search: search.value, status: status.value, date: date.value }, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});

const formatTime = (t) => {
    const [h, m] = t.split(':');
    return `${((h % 12) || 12)}:${m} ${h < 12 ? 'AM' : 'PM'}`;
};

const confirmCancel = (booking) => {
    if (confirm('Are you sure you want to cancel this booking?')) {
        router.delete(`/bookings/${booking.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="My Bookings" />
    <AuthenticatedLayout title="My Bookings">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center mb-6">
            <input v-model="search" type="text" placeholder="Search bookings..."
                   class="w-full sm:max-w-sm rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            <select v-model="status" class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="all">All Statuses</option>
                <option value="confirmed">Confirmed</option>
                <option value="cancelled">Cancelled</option>
                <option value="completed">Completed</option>
            </select>
            <input v-model="date" type="date" class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500" />
        </div>

        <div v-if="bookings.length === 0" class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center">
            <p class="text-base font-medium text-gray-900">No bookings found</p>
            <p class="mt-1 text-sm text-gray-500">You haven't made any bookings matching this filter yet.</p>
            <Link href="/bookings/create" class="mt-4 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                + New Booking
            </Link>
        </div>

        <div v-else class="space-y-3">
            <div v-for="booking in bookings" :key="booking.id"
                 class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="font-medium text-gray-900">{{ booking.title }}</h3>
                        <BookingStatusBadge :status="booking.status" />
                    </div>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ booking.room.name }} (Room {{ booking.room.room_number }}) · {{ booking.booking_date }} ·
                        {{ formatTime(booking.start_time) }}–{{ formatTime(booking.end_time) }} · {{ booking.attendees }} attendees
                    </p>
                </div>
                <div class="flex gap-2">
                    <Link :href="`/bookings/${booking.id}`" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        View
                    </Link>
                    <Link v-if="booking.status === 'confirmed'" :href="`/bookings/${booking.id}/edit`"
                          class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Edit
                    </Link>
                    <button v-if="booking.status === 'confirmed'" @click="confirmCancel(booking)"
                            class="rounded-lg border border-red-200 px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>