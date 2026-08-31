<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserStatusBadge from '@/Components/UserStatusBadge.vue';
import UserRoleBadge from '@/Components/UserRoleBadge.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search ?? '');
const role = ref(props.filters.role ?? 'all');
const status = ref(props.filters.status ?? 'all');

let debounceTimer = null;
watch([search, role, status], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get('/users', { search: search.value, role: role.value, status: status.value }, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});
</script>

<template>
    <Head title="Users" />
    <AuthenticatedLayout title="Users">
        <div class="mb-1">
            <p class="text-sm text-gray-500">Manage system users and their access.</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between my-4">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <input v-model="search" type="text" placeholder="Search users..."
                       class="w-full sm:max-w-sm rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                <select v-model="role" class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="all">All Roles</option>
                    <option value="administrator">Administrator</option>
                    <option value="staff">Staff</option>
                </select>
                <select v-model="status" class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="all">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <Link href="/users/create" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                + Add User
            </Link>
        </div>

        <div v-if="users.data.length === 0" class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center">
            <p class="text-base font-medium text-gray-900">No users found</p>
            <p class="mt-1 text-sm text-gray-500">No users match your current search or filters.</p>
        </div>

        <div v-else class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">User</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Email</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Role</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Created</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="user in users.data" :key="user.id">
                        <td class="px-4 py-3 font-medium text-gray-900">{{ user.name }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ user.email }}</td>
                        <td class="px-4 py-3"><UserRoleBadge :role="user.role" /></td>
                        <td class="px-4 py-3"><UserStatusBadge :status="user.status" /></td>
                        <td class="px-4 py-3 text-gray-500">{{ user.created_at.slice(0, 10) }}</td>
                        <td class="px-4 py-3 text-right space-x-3">
                            <Link :href="`/users/${user.id}`" class="text-indigo-600 hover:text-indigo-800">View</Link>
                            <Link :href="`/users/${user.id}/edit`" class="text-indigo-600 hover:text-indigo-800">Edit</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="users.links.length > 3" class="mt-4 flex flex-wrap gap-1">
            <Link v-for="link in users.links" :key="link.label" :href="link.url ?? '#'"
                  v-html="link.label"
                  class="rounded-lg px-3 py-1.5 text-sm"
                  :class="link.active ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-50'" />
        </div>
    </AuthenticatedLayout>
</template>