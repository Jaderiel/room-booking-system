<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserForm from '@/Components/Users/UserForm.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    user: { type: Object, required: true },
    isSelf: { type: Boolean, default: false },
});
</script>

<template>
    <Head title="Edit User" />
    <AuthenticatedLayout title="Edit User">
        <div class="max-w-2xl rounded-xl border border-gray-200 bg-white p-6">
            <UserForm :user="user" :is-self="isSelf" :submit-url="`/users/${user.id}`" method="put" />
        </div>
    </AuthenticatedLayout>
</template>