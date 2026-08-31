<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    booking: { type: Object, required: true },
});

const page = usePage();
const isOwnerOrAdmin = page.props.auth.user.role === 'administrator' || page.props.auth.user.id === props.booking.user_id;

const formatTime = (t) => {
    const [h, m] = t.split(':');
    return `${((h % 12) || 12)}:${m} ${h < 12 ? 'AM' : 'PM'}`;
};

const confirmCancel = () => {
    if (confirm('Are you sure you want to cancel this booking?')) {
        router.delete(`/bookings/${props.booking.id}`);
    }
};
</script>

<template>
    <Head :title="booking.title" />
    <AuthenticatedLayout :title="booking.title">
        <div class="max-w-2xl rounded-xl border border-gray-200 bg-white p-6">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">{{ booking.title }}</h2>
                    <p class="text-sm text-gray-500">{{ booking.room.name }} (Room {{ booking.room.room_number }})</p>
                </div>
                <BookingStatusBadge :status="booking.status" />
            </div>

            <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
                <div><dt class="text-gray-500">Date</dt><dd class="font-medium text-gray-900">{{ booking.booking_date }}</dd></div>
                <div><dt class="text-gray-500">Time</dt><dd class="font-medium text-gray-900">{{ formatTime(booking.start_time) }}–{{ formatTime(booking.end_time) }}</dd></div>
                <div><dt class="text-gray-500">Attendees</dt><dd class="font-medium text-gray-900">{{ booking.attendees }}</dd></div>
                <div><dt class="text-gray-500">Requested by</dt><dd class="font-medium text-gray-900">{{ booking.user.name }}</dd></div>
                <div class="col-span-2" v-if="booking.purpose"><dt class="text-gray-500">Purpose</dt><dd class="text-gray-900">{{ booking.purpose }}</dd></div>
                <div class="col-span-2" v-if="booking.notes"><dt class="text-gray-500">Notes</dt><dd class="text-gray-900">{{ booking.notes }}</dd></div>
            </dl>

            <div class="mt-6 flex gap-3">
                <Link href="/bookings/mine" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Back
                </Link>
                <Link v-if="isOwnerOrAdmin && booking.status === 'confirmed'" :href="`/bookings/${booking.id}/edit`"
                      class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Edit
                </Link>
                <button v-if="isOwnerOrAdmin && booking.status === 'confirmed'" @click="confirmCancel"
                        class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                    Cancel Booking
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>