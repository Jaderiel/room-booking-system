<script setup>
import { computed } from 'vue';

const props = defineProps({
    data: { type: Array, required: true }, // [{ label, value }]
    height: { type: Number, default: 160 },
});

const max = computed(() => Math.max(1, ...props.data.map(d => d.value)));
</script>

<template>
    <div v-if="data.length === 0" class="flex h-40 items-center justify-center text-sm text-gray-400">
        No data to display.
    </div>
    <div v-else class="flex items-end gap-1.5 overflow-x-auto" :style="{ height: height + 'px' }">
        <div v-for="(d, i) in data" :key="i" class="flex min-w-[28px] flex-1 flex-col items-center justify-end gap-1">
            <span class="text-[10px] text-gray-400">{{ d.value > 0 ? d.value : '' }}</span>
            <div class="w-full rounded-t bg-indigo-500 transition-all"
                 :style="{ height: Math.max(2, (d.value / max) * (height - 36)) + 'px' }" />
            <span class="text-[10px] text-gray-400 truncate w-full text-center">{{ d.label }}</span>
        </div>
    </div>
</template>