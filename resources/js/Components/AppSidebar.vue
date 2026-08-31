<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const currentUrl = computed(() => page.url);

const isActive = (path) => currentUrl.value.startsWith(path);

const navGroups = [
    {
        label: 'Overview',
        items: [
            { name: 'Dashboard', href: '/dashboard', icon: 'home' },
            { name: 'Calendar', href: '/calendar', icon: 'calendar' },
        ],
    },
    {
        label: 'Booking',
        items: [
            { name: 'New Booking', href: '/bookings/create', icon: 'plus' },
            { name: 'My Bookings', href: '/bookings/mine', icon: 'list' },
            { name: 'All Bookings', href: '/bookings', icon: 'clipboard' },
        ],
    },
    {
        label: 'Management',
        items: [
            { name: 'Rooms', href: '/rooms', icon: 'building' },
            { name: 'Users', href: '/users', icon: 'users' },
        ],
    },
    {
        label: 'Reports',
        items: [
            { name: 'Booking Reports', href: '/reports', icon: 'chart' },
        ],
    },
];
</script>

<template>
    <aside class="flex h-screen w-64 flex-col border-r border-gray-200 bg-white">
        <div class="flex h-16 items-center gap-2 border-b border-gray-200 px-6">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white font-bold">
                R
            </div>
            <span class="text-lg font-semibold text-gray-900">RoomBook</span>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
            <div v-for="group in navGroups" :key="group.label">
                <p class="px-3 text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">
                    {{ group.label }}
                </p>
                <div class="space-y-1">
                    <Link
                        v-for="item in group.items"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        :class="isActive(item.href)
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'"
                    >
                        <span class="h-2 w-2 rounded-full"
                              :class="isActive(item.href) ? 'bg-indigo-600' : 'bg-gray-300'" />
                        {{ item.name }}
                    </Link>
                </div>
            </div>
        </nav>
    </aside>
</template>