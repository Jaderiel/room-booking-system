<script setup>
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    room: { type: Object, default: null },
    submitUrl: { type: String, required: true },
    method: { type: String, default: 'post' }, // 'post' or 'put'
});

const featureOptions = ['Projector', 'TV', 'Whiteboard', 'Air Conditioning', 'Computer', 'Sound System'];

const form = useForm({
    name: props.room?.name ?? '',
    room_number: props.room?.room_number ?? '',
    building: props.room?.building ?? '',
    floor: props.room?.floor ?? '',
    capacity: props.room?.capacity ?? '',
    description: props.room?.description ?? '',
    status: props.room?.status ?? 'available',
    features: props.room?.features ?? [],
});

const submit = () => {
    if (props.method === 'put') {
        form.put(props.submitUrl);
    } else {
        form.post(props.submitUrl);
    }
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-6">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-gray-700" for="name">Room Name</label>
                <input id="name" v-model="form.name" type="text"
                       class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700" for="room_number">Room Number</label>
                <input id="room_number" v-model="form.room_number" type="text"
                       class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                <p v-if="form.errors.room_number" class="mt-1 text-sm text-red-600">{{ form.errors.room_number }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700" for="building">Building</label>
                <input id="building" v-model="form.building" type="text"
                       class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                <p v-if="form.errors.building" class="mt-1 text-sm text-red-600">{{ form.errors.building }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700" for="floor">Floor</label>
                <input id="floor" v-model="form.floor" type="text"
                       class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                <p v-if="form.errors.floor" class="mt-1 text-sm text-red-600">{{ form.errors.floor }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700" for="capacity">Capacity</label>
                <input id="capacity" v-model.number="form.capacity" type="number" min="1"
                       class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                <p v-if="form.errors.capacity" class="mt-1 text-sm text-red-600">{{ form.errors.capacity }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700" for="status">Status</label>
                <select id="status" v-model="form.status"
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="available">Available</option>
                    <option value="unavailable">Unavailable</option>
                    <option value="maintenance">Maintenance</option>
                </select>
                <p v-if="form.errors.status" class="mt-1 text-sm text-red-600">{{ form.errors.status }}</p>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700" for="description">Description</label>
            <textarea id="description" v-model="form.description" rows="3"
                      class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
            <p v-if="form.errors.description" class="mt-1 text-sm text-red-600">{{ form.errors.description }}</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Features</label>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                <label v-for="feature in featureOptions" :key="feature"
                       class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm">
                    <input type="checkbox" :value="feature" v-model="form.features"
                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    {{ feature }}
                </label>
            </div>
            <p v-if="form.errors.features" class="mt-1 text-sm text-red-600">{{ form.errors.features }}</p>
        </div>

        <div class="flex justify-end gap-3">
            <a href="/rooms" class="rounded-lg px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">
                Cancel
            </a>
            <button type="submit" :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
                {{ room ? 'Save Changes' : 'Create Room' }}
            </button>
        </div>
    </form>
</template>