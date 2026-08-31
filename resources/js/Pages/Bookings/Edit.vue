<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    booking: { type: Object, required: true },
    rooms: { type: Array, required: true },
});

const form = useForm({
    room_id: props.booking.room_id,
    booking_date: props.booking.booking_date,
    start_time: props.booking.start_time.slice(0, 5),
    end_time: props.booking.end_time.slice(0, 5),
    title: props.booking.title,
    purpose: props.booking.purpose,
    attendees: props.booking.attendees,
    notes: props.booking.notes,
});

const submit = () => form.put(`/bookings/${props.booking.id}`);
</script>

<template>
    <Head title="Edit Booking" />
    <AuthenticatedLayout title="Edit Booking">
        <form @submit.prevent="submit" class="max-w-2xl space-y-6 rounded-xl border border-gray-200 bg-white p-6">
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Date</label>
                    <input v-model="form.booking_date" type="date" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm" />
                    <p v-if="form.errors.booking_date" class="mt-1 text-sm text-red-600">{{ form.errors.booking_date }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Room</label>
                    <select v-model="form.room_id" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                        <option v-for="room in rooms" :key="room.id" :value="room.id">{{ room.name }} (Room {{ room.room_number }})</option>
                    </select>
                    <p v-if="form.errors.room_id" class="mt-1 text-sm text-red-600">{{ form.errors.room_id }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Start Time</label>
                    <input v-model="form.start_time" type="time" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm" />
                    <p v-if="form.errors.start_time" class="mt-1 text-sm text-red-600">{{ form.errors.start_time }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">End Time</label>
                    <input v-model="form.end_time" type="time" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm" />
                    <p v-if="form.errors.end_time" class="mt-1 text-sm text-red-600">{{ form.errors.end_time }}</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Title</label>
                <input v-model="form.title" type="text" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm" />
                <p v-if="form.errors.title" class="mt-1 text-sm text-red-600">{{ form.errors.title }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Purpose</label>
                <input v-model="form.purpose" type="text" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm" />
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Attendees</label>
                <input v-model.number="form.attendees" type="number" min="1" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm" />
                <p v-if="form.errors.attendees" class="mt-1 text-sm text-red-600">{{ form.errors.attendees }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Notes</label>
                <textarea v-model="form.notes" rows="3" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm" />
            </div>

            <div class="flex justify-end gap-3">
                <a href="/bookings/mine" class="rounded-lg px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">Cancel</a>
                <button type="submit" :disabled="form.processing"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
                    Save Changes
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>