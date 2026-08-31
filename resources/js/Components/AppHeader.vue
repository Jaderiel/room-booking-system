<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    title: { type: String, default: 'Dashboard' },
});

const page = usePage();
const user = page.props.auth.user;
const menuOpen = ref(false);
</script>

<template>
    <header class="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-6">
        <h1 class="text-xl font-semibold text-gray-900">{{ title }}</h1>

        <div class="relative">
            <button
                @click="menuOpen = !menuOpen"
                class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
            >
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-indigo-700 font-semibold">
                    {{ user.name.charAt(0).toUpperCase() }}
                </div>
                {{ user.name }}
            </button>

            <div
                v-if="menuOpen"
                @click.away="menuOpen = false"
                class="absolute right-0 mt-2 w-48 rounded-lg border border-gray-200 bg-white py-1 shadow-lg"
            >
                <Link href="/profile" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Profile
                </Link>
                <Link href="/logout" method="post" as="button" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Log Out
                </Link>
            </div>
        </div>
    </header>
</template>