<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    rooms: { type: Array, required: true },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const isAdmin = page.props.auth.user.role === 'administrator';

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? 'all');

let debounceTimer = null;
watch([search, status], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get('/rooms', { search: search.value, status: status.value }, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});

const confirmDeactivate = (room) => {
    if (confirm(`Deactivate "${room.name}"? It will no longer be available for new bookings.`)) {
        router.delete(`/rooms/${room.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Rooms" />

    <AuthenticatedLayout title="Rooms">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search by name, room number, or building..."
                    class="w-full sm:max-w-sm rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
                <select v-model="status" class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="all">All Statuses</option>
                    <option value="available">Available</option>
                    <option value="unavailable">Unavailable</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>

            <Link v-if="isAdmin" href="/rooms/create"
                  class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                + Add Room
            </Link>
        </div>

        <div v-if="rooms.length === 0" class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center">
            <p class="text-base font-medium text-gray-900">No rooms found</p>
            <p class="mt-1 text-sm text-gray-500">There are currently no rooms matching your search.</p>
            <Link v-if="isAdmin" href="/rooms/create"
                  class="mt-4 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                + Add Room
            </Link>
        </div>

        <div v-else class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <div v-for="room in rooms" :key="room.id"
                 class="flex flex-col rounded-xl border border-gray-200 bg-white p-5 transition-shadow hover:shadow-md">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="font-semibold text-gray-900">{{ room.name }}</h3>
                        <p class="text-sm text-gray-500">Room {{ room.room_number }}</p>
                    </div>
                    <StatusBadge :status="room.status" />
                </div>

                <p class="mt-2 text-sm text-gray-500">📍 {{ room.building }} — {{ room.floor }}</p>
                <p class="mt-1 text-sm text-gray-500">👥 Capacity: {{ room.capacity }}</p>

                <div v-if="room.features?.length" class="mt-3 flex flex-wrap gap-1.5">
                    <span v-for="feature in room.features" :key="feature"
                          class="rounded-md bg-gray-50 px-2 py-0.5 text-xs text-gray-600">
                        {{ feature }}
                    </span>
                </div>

                <div class="mt-4 flex gap-2 border-t border-gray-100 pt-4">
                    <Link :href="`/rooms/${room.id}`"
                        class="flex-1 rounded-lg border border-gray-200 px-3 py-1.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                        View
                    </Link>
                    <Link v-if="room.status === 'available'" :href="`/bookings/create?room=${room.id}`"
                        class="flex-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-center text-sm font-medium text-white hover:bg-indigo-700">
                        Book Room
                    </Link>
                    <Link v-if="isAdmin" :href="`/rooms/${room.id}/edit`"
                        class="rounded-lg border border-gray-200 px-3 py-1.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Edit
                    </Link>
                </div>
                <button v-if="isAdmin" @click="confirmDeactivate(room)"
                        class="mt-2 text-xs font-medium text-red-500 hover:text-red-700">
                    Deactivate
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>