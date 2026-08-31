<script setup>
defineProps({
    status: { type: String, required: true },
});

const styles = {
    available: 'bg-green-50 text-green-700 ring-green-600/20',
    unavailable: 'bg-gray-100 text-gray-600 ring-gray-500/20',
    maintenance: 'bg-amber-50 text-amber-700 ring-amber-600/20',
};

const labels = {
    available: 'Available',
    unavailable: 'Unavailable',
    maintenance: 'Maintenance',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
        :class="styles[status]"
    >
        <span class="h-1.5 w-1.5 rounded-full"
              :class="{
                  'bg-green-500': status === 'available',
                  'bg-gray-400': status === 'unavailable',
                  'bg-amber-500': status === 'maintenance',
              }" />
        {{ labels[status] }}
    </span>
</template>