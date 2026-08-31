<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserForm from '@/Components/Users/UserForm.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Add User" />
    <AuthenticatedLayout title="Add User">
        <div class="max-w-2xl rounded-xl border border-gray-200 bg-white p-6">
            <UserForm submit-url="/users" method="post" />
        </div>
    </AuthenticatedLayout>
</template>