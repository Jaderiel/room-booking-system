<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RoomForm from '@/Components/Rooms/RoomForm.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Add Room" />
    <AuthenticatedLayout title="Add Room">
        <div class="max-w-2xl rounded-xl border border-gray-200 bg-white p-6">
            <RoomForm submit-url="/rooms" method="post" />
        </div>
    </AuthenticatedLayout>
</template>