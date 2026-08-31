<script setup>
import { computed } from 'vue';

const props = defineProps({
    data: { type: Array, required: true }, // [{ status, count, percentage }]
});

const colors = {
    confirmed: '#4f46e5',
    completed: '#6b7280',
    cancelled: '#ef4444',
};

const total = computed(() => props.data.reduce((sum, d) => sum + d.count, 0));

const segments = computed(() => {
    let cumulative = 0;
    const circumference = 2 * Math.PI * 40;

    return props.data.map(d => {
        const fraction = total.value > 0 ? d.count / total.value : 0;
        const dash = fraction * circumference;
        const offset = cumulative;
        cumulative += dash;
        return { ...d, dash, gap: circumference - dash, offset, color: colors[d.status] };
    });
});
</script>

<template>
    <div v-if="total === 0" class="flex h-40 items-center justify-center text-sm text-gray-400">
        No data to display.
    </div>
    <div v-else class="flex items-center gap-6">
        <svg viewBox="0 0 100 100" class="h-32 w-32 -rotate-90">
            <circle
                v-for="(s, i) in segments" :key="i"
                cx="50" cy="50" r="40" fill="none" :stroke="s.color" stroke-width="16"
                :stroke-dasharray="`${s.dash} ${s.gap}`"
                :stroke-dashoffset="-s.offset"
            />
        </svg>
        <ul class="space-y-1.5 text-sm">
            <li v-for="s in segments" :key="s.status" class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: s.color }" />
                <span class="capitalize text-gray-700">{{ s.status }}</span>
                <span class="text-gray-400">{{ s.percentage }}%</span>
            </li>
        </ul>
    </div>
</template>