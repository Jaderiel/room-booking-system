<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    rooms: { type: Array, required: true },
    preselectedRoomId: { type: Number, default: null },
});

const form = useForm({
    room_id: props.preselectedRoomId ?? '',
    booking_date: '',
    start_time: '',
    end_time: '',
    title: '',
    purpose: '',
    attendees: 1,
    notes: '',
});

const selectedRoom = computed(() => props.rooms.find(r => r.id === Number(form.room_id)) ?? null);

const availability = ref(null); // null = not checked, true/false = result
const checkingAvailability = ref(false);

const canCheck = computed(() =>
    form.room_id && form.booking_date && form.start_time && form.end_time && form.end_time > form.start_time
);

let debounceTimer = null;
watch([() => form.room_id, () => form.booking_date, () => form.start_time, () => form.end_time], () => {
    availability.value = null;
    clearTimeout(debounceTimer);

    if (!canCheck.value) return;

    debounceTimer = setTimeout(async () => {
        checkingAvailability.value = true;
        try {
            const { data } = await axios.get('/bookings/availability', {
                params: {
                    room_id: form.room_id,
                    booking_date: form.booking_date,
                    start_time: form.start_time,
                    end_time: form.end_time,
                },
            });
            availability.value = data;
        } catch (e) {
            availability.value = null;
        } finally {
            checkingAvailability.value = false;
        }
    }, 400);
});

const submit = () => {
    form.post('/bookings');
};
</script>

<template>
    <Head title="New Booking" />
    <AuthenticatedLayout title="New Booking">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <form @submit.prevent="submit" class="lg:col-span-2 space-y-6 rounded-xl border border-gray-200 bg-white p-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date</label>
                        <input v-model="form.booking_date" type="date" :min="new Date().toISOString().split('T')[0]"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <p v-if="form.errors.booking_date" class="mt-1 text-sm text-red-600">{{ form.errors.booking_date }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Room</label>
                        <select v-model="form.room_id"
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="" disabled>Select a room</option>
                            <option v-for="room in rooms" :key="room.id" :value="room.id">
                                {{ room.name }} (Room {{ room.room_number }})
                            </option>
                        </select>
                        <p v-if="form.errors.room_id" class="mt-1 text-sm text-red-600">{{ form.errors.room_id }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Start Time</label>
                        <input v-model="form.start_time" type="time"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <p v-if="form.errors.start_time" class="mt-1 text-sm text-red-600">{{ form.errors.start_time }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">End Time</label>
                        <input v-model="form.end_time" type="time"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <p v-if="form.errors.end_time" class="mt-1 text-sm text-red-600">{{ form.errors.end_time }}</p>
                    </div>
                </div>

                <div v-if="canCheck" class="rounded-lg border px-4 py-3 text-sm"
                     :class="availability?.available === false ? 'border-red-200 bg-red-50 text-red-700' : availability?.available ? 'border-green-200 bg-green-50 text-green-700' : 'border-gray-200 bg-gray-50 text-gray-500'">
                    <span v-if="checkingAvailability">Checking availability...</span>
                    <span v-else-if="availability?.available">✓ Room available</span>
                    <span v-else-if="availability?.available === false">✕ Room unavailable — {{ availability.message }}</span>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Booking Title</label>
                    <input v-model="form.title" type="text" placeholder="e.g. Faculty Meeting"
                           class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <p v-if="form.errors.title" class="mt-1 text-sm text-red-600">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Purpose</label>
                    <input v-model="form.purpose" type="text" placeholder="e.g. Monthly department meeting"
                           class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <p v-if="form.errors.purpose" class="mt-1 text-sm text-red-600">{{ form.errors.purpose }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">
                        Number of Attendees
                        <span v-if="selectedRoom" class="text-gray-400 font-normal">(max {{ selectedRoom.capacity }})</span>
                    </label>
                    <input v-model.number="form.attendees" type="number" min="1" :max="selectedRoom?.capacity"
                           class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <p v-if="form.errors.attendees" class="mt-1 text-sm text-red-600">{{ form.errors.attendees }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Notes</label>
                    <textarea v-model="form.notes" rows="3"
                              class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                </div>

                <div class="flex justify-end gap-3">
                    <a href="/rooms" class="rounded-lg px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">Cancel</a>
                    <button type="submit" :disabled="form.processing"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
                        Confirm Booking
                    </button>
                </div>
            </form>

            <div v-if="selectedRoom" class="rounded-xl border border-gray-200 bg-white p-6 h-fit">
                <h3 class="text-sm font-semibold text-gray-900">{{ selectedRoom.name }}</h3>
                <p class="text-sm text-gray-500">Room {{ selectedRoom.room_number }} — {{ selectedRoom.building }}, {{ selectedRoom.floor }}</p>
                <p class="mt-3 text-sm text-gray-500">👥 Capacity: {{ selectedRoom.capacity }}</p>
                <div v-if="selectedRoom.features?.length" class="mt-3 flex flex-wrap gap-1.5">
                    <span v-for="f in selectedRoom.features" :key="f" class="rounded-md bg-gray-50 px-2 py-0.5 text-xs text-gray-600">{{ f }}</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>