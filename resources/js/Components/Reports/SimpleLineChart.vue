<script setup>
import { computed } from 'vue';

const props = defineProps({
    data: { type: Array, required: true }, // [{ label, count }]
});

const width = 600;
const height = 160;
const padding = 24;

const points = computed(() => {
    if (props.data.length === 0) return '';
    const max = Math.max(1, ...props.data.map(d => d.count));
    const step = props.data.length > 1 ? (width - padding * 2) / (props.data.length - 1) : 0;

    return props.data.map((d, i) => {
        const x = padding + i * step;
        const y = height - padding - (d.count / max) * (height - padding * 2);
        return `${x},${y}`;
    }).join(' ');
});
</script>

<template>
    <div v-if="data.length === 0" class="flex h-40 items-center justify-center text-sm text-gray-400">
        No data to display.
    </div>
    <svg v-else :viewBox="`0 0 ${width} ${height}`" class="w-full" style="max-height: 200px">
        <polyline :points="points" fill="none" stroke="#4f46e5" stroke-width="2" />
        <circle v-for="(p, i) in points.split(' ')" :key="i"
                :cx="p.split(',')[0]" :cy="p.split(',')[1]" r="3" fill="#4f46e5" />
    </svg>
    <div v-if="data.length" class="mt-1 flex justify-between text-[10px] text-gray-400 px-6">
        <span>{{ data[0]?.label }}</span>
        <span v-if="data.length > 1">{{ data[data.length - 1]?.label }}</span>
    </div>
</template>