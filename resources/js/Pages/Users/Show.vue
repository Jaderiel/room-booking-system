<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserStatusBadge from '@/Components/UserStatusBadge.vue';
import UserRoleBadge from '@/Components/UserRoleBadge.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    user: { type: Object, required: true },
    recentBookings: { type: Array, required: true },
});
</script>

<template>
    <Head :title="user.name" />
    <AuthenticatedLayout :title="user.name">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-xl border border-gray-200 bg-white p-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">{{ user.name }}</h2>
                            <p class="text-sm text-gray-500">{{ user.email }}</p>
                        </div>
                        <div class="flex gap-2">
                            <UserRoleBadge :role="user.role" />
                            <UserStatusBadge :status="user.status" />
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-4 text-sm">
                        <div><dt class="text-gray-500">Email Verified</dt><dd class="text-gray-900">{{ user.email_verified_at ? 'Yes' : 'No' }}</dd></div>
                        <div><dt class="text-gray-500">Created</dt><dd class="text-gray-900">{{ user.created_at.slice(0, 10) }}</dd></div>
                    </dl>

                    <div class="mt-6">
                        <Link :href="`/users/${user.id}/edit`" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Edit User
                        </Link>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6">
                    <h3 class="text-sm font-semibold text-gray-900 mb-3">Recent Bookings</h3>
                    <div v-if="recentBookings.length === 0" class="text-sm text-gray-500">
                        This user has no booking history.
                    </div>
                    <ul v-else class="space-y-3">
                        <li v-for="b in recentBookings" :key="b.id" class="flex items-center justify-between border-b border-gray-100 pb-3 last:border-0">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ b.title }}</p>
                                <p class="text-xs text-gray-500">{{ b.room.name }} · {{ b.booking_date.slice(0, 10) }} · {{ b.start_time.slice(0,5) }}–{{ b.end_time.slice(0,5) }}</p>
                            </div>
                            <BookingStatusBadge :status="b.status" />
                        </li>
                    </ul>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 h-fit">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Booking Summary</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500">Total Bookings</dt><dd class="font-medium text-gray-900">{{ user.bookings_count }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Upcoming</dt><dd class="font-medium text-gray-900">{{ user.upcoming_bookings_count }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Completed</dt><dd class="font-medium text-gray-900">{{ user.completed_bookings_count }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Cancelled</dt><dd class="font-medium text-gray-900">{{ user.cancelled_bookings_count }}</dd></div>
                </dl>
            </div>
        </div>
    </AuthenticatedLayout>
</template>