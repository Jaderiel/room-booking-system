<script setup>
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    booking: { type: Object, required: true },
});
const emit = defineEmits(['close']);

const page = usePage();
const currentUser = page.props.auth.user;
const canManage = computed(() =>
    currentUser.role === 'administrator' || currentUser.id === props.booking.user_id
);

const formatTime = (t) => {
    const [h, m] = t.split(':');
    return `${((h % 12) || 12)}:${m} ${h < 12 ? 'AM' : 'PM'}`;
};

const confirmCancel = () => {
    if (confirm('Are you sure you want to cancel this booking?')) {
        router.delete(`/bookings/${props.booking.id}`, {
            onSuccess: () => emit('close'),
        });
    }
};
</script>

<template>
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/30" @click="emit('close')" />
        <div class="relative z-10 w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="font-semibold text-gray-900">{{ booking.title }}</h3>
                    <p class="text-sm text-gray-500">{{ booking.room.name }} (Room {{ booking.room.room_number }})</p>
                </div>
                <BookingStatusBadge :status="booking.status" />
            </div>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Date</dt><dd class="text-gray-900">{{ booking.booking_date.slice(0, 10) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Time</dt><dd class="text-gray-900">{{ formatTime(booking.start_time) }}–{{ formatTime(booking.end_time) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Attendees</dt><dd class="text-gray-900">{{ booking.attendees }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Requested by</dt><dd class="text-gray-900">{{ booking.user.name }}</dd></div>
                <div v-if="booking.purpose"><dt class="text-gray-500">Purpose</dt><dd class="mt-0.5 text-gray-900">{{ booking.purpose }}</dd></div>
            </dl>

            <div class="mt-6 flex flex-wrap gap-2">
                <Link :href="`/bookings/${booking.id}`" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    View Booking
                </Link>
                <Link v-if="canManage && booking.status === 'confirmed'" :href="`/bookings/${booking.id}/edit`"
                      class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Edit
                </Link>
                <button v-if="canManage && booking.status === 'confirmed'" @click="confirmCancel"
                        class="rounded-lg border border-red-200 px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50">
                    Cancel
                </button>
                <button @click="emit('close')" class="ml-auto rounded-lg px-3 py-1.5 text-sm font-medium text-gray-500 hover:bg-gray-50">
                    Close
                </button>
            </div>
        </div>
    </div>
</template>