<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RoomForm from '@/Components/Rooms/RoomForm.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    room: { type: Object, required: true },
});
</script>

<template>
    <Head title="Edit Room" />
    <AuthenticatedLayout title="Edit Room">
        <div class="max-w-2xl rounded-xl border border-gray-200 bg-white p-6">
            <RoomForm :room="room" :submit-url="`/rooms/${room.id}`" method="put" />
        </div>
    </AuthenticatedLayout>
</template>