<script setup>
import AppSidebar from '@/Components/AppSidebar.vue';
import AppHeader from '@/Components/AppHeader.vue';
import { ref } from 'vue';

defineProps({
    title: { type: String, default: 'Dashboard' },
});

const sidebarOpen = ref(false);
</script>

<template>
    <div class="flex h-screen bg-gray-50">
        <!-- Sidebar: desktop -->
        <div class="hidden lg:block">
            <AppSidebar />
        </div>

        <!-- Sidebar: mobile drawer -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-40 lg:hidden">
            <div class="fixed inset-0 bg-black/30" @click="sidebarOpen = false" />
            <div class="fixed inset-y-0 left-0 z-50">
                <AppSidebar />
            </div>
        </div>

        <div class="flex flex-1 flex-col overflow-hidden">
            <div class="flex items-center border-b border-gray-200 bg-white px-4 py-2 lg:hidden">
                <button @click="sidebarOpen = true" class="text-gray-600">
                    ☰
                </button>
            </div>

            <AppHeader :title="title" />

            <main class="flex-1 overflow-y-auto p-6">
                <slot />
            </main>
        </div>
    </div>
</template>