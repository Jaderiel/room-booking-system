<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CalendarEvent from '@/Components/Calendar/CalendarEvent.vue';
import BookingDetailsModal from '@/Components/Calendar/BookingDetailsModal.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    rooms: { type: Array, required: true },
});

const view = ref('month'); // 'month' | 'week' | 'day'
const currentDate = ref(new Date());
const roomFilter = ref('');
const statusFilter = ref(''); // '' = default (active-only)
const search = ref('');
const events = ref([]);
const loading = ref(false);
const selectedEvent = ref(null);

const pad = (n) => String(n).padStart(2, '0');
const toISODate = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const addDays = (d, n) => { const r = new Date(d); r.setDate(r.getDate() + n); return r; };
const startOfWeek = (d) => { const r = new Date(d); r.setDate(r.getDate() - r.getDay()); r.setHours(0,0,0,0); return r; };
const startOfMonth = (d) => new Date(d.getFullYear(), d.getMonth(), 1);
const endOfMonth = (d) => new Date(d.getFullYear(), d.getMonth() + 1, 0);

const rangeStart = computed(() => {
    if (view.value === 'day') return currentDate.value;
    if (view.value === 'week') return startOfWeek(currentDate.value);
    return startOfWeek(startOfMonth(currentDate.value));
});

const rangeEnd = computed(() => {
    if (view.value === 'day') return currentDate.value;
    if (view.value === 'week') return addDays(startOfWeek(currentDate.value), 6);
    return addDays(startOfWeek(startOfMonth(currentDate.value)), 41); // 6-row grid
});

const monthDays = computed(() => {
    const days = [];
    let d = new Date(rangeStart.value);
    for (let i = 0; i < 42; i++) {
        days.push(new Date(d));
        d = addDays(d, 1);
    }
    return days;
});

const weekDays = computed(() => {
    const days = [];
    let d = new Date(rangeStart.value);
    for (let i = 0; i < 7; i++) {
        days.push(new Date(d));
        d = addDays(d, 1);
    }
    return days;
});

const eventsByDate = computed(() => {
    const map = {};
    for (const e of events.value) {
        const key = e.booking_date.slice(0, 10);
        (map[key] ??= []).push(e);
    }
    return map;
});

const todaysEvents = computed(() => {
    const key = toISODate(new Date());
    return (eventsByDate.value[key] ?? []).filter(e => e.status !== 'cancelled');
});

const fetchEvents = async () => {
    loading.value = true;
    try {
        const { data } = await axios.get('/calendar/events', {
            params: {
                start: toISODate(rangeStart.value),
                end: toISODate(rangeEnd.value),
                room: roomFilter.value || undefined,
                status: statusFilter.value || undefined,
                search: search.value || undefined,
            },
        });
        events.value = data;
    } finally {
        loading.value = false;
    }
};

let debounceTimer = null;
watch([view, currentDate, roomFilter, statusFilter, search], () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchEvents, 200);
}, { deep: false });

onMounted(fetchEvents);

const goToday = () => { currentDate.value = new Date(); };
const goPrev = () => {
    if (view.value === 'day') currentDate.value = addDays(currentDate.value, -1);
    else if (view.value === 'week') currentDate.value = addDays(currentDate.value, -7);
    else currentDate.value = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() - 1, 1);
};
const goNext = () => {
    if (view.value === 'day') currentDate.value = addDays(currentDate.value, 1);
    else if (view.value === 'week') currentDate.value = addDays(currentDate.value, 7);
    else currentDate.value = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() + 1, 1);
};

const heading = computed(() => {
    const opts = { month: 'long', year: 'numeric' };
    if (view.value === 'day') return currentDate.value.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
    if (view.value === 'week') return `${rangeStart.value.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })} – ${rangeEnd.value.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })}`;
    return currentDate.value.toLocaleDateString(undefined, opts);
});

const isToday = (d) => toISODate(d) === toISODate(new Date());
const isCurrentMonth = (d) => d.getMonth() === currentDate.value.getMonth();

const HOURS = Array.from({ length: 14 }, (_, i) => i + 7); // 7am–8pm

const timeToOffset = (t) => {
    const [h, m] = t.split(':').map(Number);
    return Math.max(0, (h - 7) * 48 + (m / 60) * 48);
};
const durationHeight = (start, end) => {
    const [sh, sm] = start.split(':').map(Number);
    const [eh, em] = end.split(':').map(Number);
    return Math.max(20, ((eh * 60 + em) - (sh * 60 + sm)) / 60 * 48);
};

const createBookingUrl = (date, hour = null) => {
    const params = new URLSearchParams();
    if (roomFilter.value) params.set('room', roomFilter.value);
    params.set('date', toISODate(date));
    if (hour !== null) params.set('start', `${pad(hour)}:00`);
    return `/bookings/create?${params.toString()}`;
};
</script>

<template>
    <Head title="Calendar" />
    <AuthenticatedLayout title="Calendar">
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-4">
            <div class="xl:col-span-3 space-y-4">
                <!-- Toolbar -->
                <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <button @click="goPrev" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50">‹ Previous</button>
                        <button @click="goToday" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50">Today</button>
                        <button @click="goNext" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50">Next ›</button>
                        <span class="ml-2 font-semibold text-gray-900">{{ heading }}</span>
                    </div>
                    <div class="flex gap-1 rounded-lg border border-gray-200 p-1">
                        <button v-for="v in ['month', 'week', 'day']" :key="v" @click="view = v"
                                class="rounded-md px-3 py-1 text-sm font-medium capitalize"
                                :class="view === v ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-50'">
                            {{ v }}
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="flex flex-wrap gap-3 rounded-xl border border-gray-200 bg-white p-4">
                    <select v-model="roomFilter" class="rounded-lg border-gray-300 shadow-sm text-sm">
                        <option value="">All Rooms</option>
                        <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.name }}</option>
                    </select>
                    <select v-model="statusFilter" class="rounded-lg border-gray-300 shadow-sm text-sm">
                        <option value="">Active (Confirmed + Completed)</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="all">All</option>
                    </select>
                    <input v-model="search" type="text" placeholder="Search title, purpose, room, requester..."
                           class="flex-1 min-w-[200px] rounded-lg border-gray-300 shadow-sm text-sm" />
                    <Link :href="createBookingUrl(currentDate)" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        + New Booking
                    </Link>
                </div>

                <!-- Month view -->
                <div v-if="view === 'month'" class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="grid grid-cols-7 gap-px text-center text-xs font-medium text-gray-400 mb-1">
                        <div v-for="d in ['Sun','Mon','Tue','Wed','Thu','Fri','Sat']" :key="d">{{ d }}</div>
                    </div>
                    <div class="grid grid-cols-7 gap-px bg-gray-100 rounded-lg overflow-hidden">
                        <div v-for="day in monthDays" :key="toISODate(day)"
                             class="min-h-[100px] bg-white p-1.5"
                             :class="!isCurrentMonth(day) && 'bg-gray-50'">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium"
                                      :class="[isToday(day) ? 'flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-white' : (isCurrentMonth(day) ? 'text-gray-700' : 'text-gray-300')]">
                                    {{ day.getDate() }}
                                </span>
                            </div>
                            <div class="mt-1 space-y-1">
                                <CalendarEvent v-for="e in (eventsByDate[toISODate(day)] ?? []).slice(0, 3)" :key="e.id"
                                               :booking="e" compact @click="selectedEvent = e" />
                                <p v-if="(eventsByDate[toISODate(day)] ?? []).length > 3" class="text-xs text-gray-400 pl-1">
                                    +{{ (eventsByDate[toISODate(day)] ?? []).length - 3 }} more
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Week view -->
                <div v-else-if="view === 'week'" class="rounded-xl border border-gray-200 bg-white p-4 overflow-x-auto">
                    <div class="grid grid-cols-[50px_repeat(7,minmax(120px,1fr))] gap-px min-w-[900px]">
                        <div></div>
                        <div v-for="day in weekDays" :key="toISODate(day)" class="text-center text-xs font-medium pb-2"
                             :class="isToday(day) ? 'text-indigo-600' : 'text-gray-500'">
                            {{ day.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric' }) }}
                        </div>

                        <template v-for="hour in HOURS" :key="hour">
                            <div class="text-right pr-2 text-xs text-gray-400" style="height: 48px;">
                                {{ hour % 12 || 12 }}{{ hour < 12 ? 'AM' : 'PM' }}
                            </div>
                            <div v-for="day in weekDays" :key="`${hour}-${toISODate(day)}`"
                                 class="relative border-t border-gray-100 hover:bg-gray-50 cursor-pointer" style="height: 48px;"
                                 @click="$inertia.visit(createBookingUrl(day, hour))">
                            </div>
                        </template>

                        <!-- Event overlay per day column -->
                        <div class="col-span-8 grid grid-cols-[50px_repeat(7,minmax(120px,1fr))] gap-px" style="margin-top: -672px; pointer-events: none;">
                            <div></div>
                            <div v-for="day in weekDays" :key="'ov-' + toISODate(day)" class="relative" style="height: 672px;">
                                <div v-for="e in (eventsByDate[toISODate(day)] ?? [])" :key="e.id"
                                     class="absolute left-0.5 right-0.5 pointer-events-auto"
                                     :style="{ top: timeToOffset(e.start_time) + 'px', height: durationHeight(e.start_time, e.end_time) + 'px' }">
                                    <CalendarEvent :booking="e" compact @click="selectedEvent = e" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Day view -->
                <div v-else class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="grid grid-cols-[60px_1fr]">
                        <template v-for="hour in HOURS" :key="hour">
                            <div class="text-right pr-2 text-xs text-gray-400" style="height: 48px;">
                                {{ hour % 12 || 12 }}{{ hour < 12 ? 'AM' : 'PM' }}
                            </div>
                            <div class="relative border-t border-gray-100 hover:bg-gray-50 cursor-pointer" style="height: 48px;"
                                 @click="$inertia.visit(createBookingUrl(currentDate, hour))">
                            </div>
                        </template>
                    </div>
                    <div class="relative" style="margin-top: -672px; margin-left: 60px; height: 672px; pointer-events: none;">
                        <div v-for="e in (eventsByDate[toISODate(currentDate)] ?? [])" :key="e.id"
                             class="absolute left-1 right-1 pointer-events-auto"
                             :style="{ top: timeToOffset(e.start_time) + 'px', height: durationHeight(e.start_time, e.end_time) + 'px' }">
                            <CalendarEvent :booking="e" @click="selectedEvent = e" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Today's Schedule -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 h-fit">
                <h3 class="text-sm font-semibold text-gray-900 mb-3">Today's Schedule</h3>
                <div v-if="todaysEvents.length === 0" class="text-sm text-gray-500">
                    No bookings scheduled for today.
                </div>
                <ul v-else class="space-y-3">
                    <li v-for="e in todaysEvents" :key="e.id" class="border-b border-gray-100 pb-3 last:border-0 cursor-pointer" @click="selectedEvent = e">
                        <p class="text-xs text-gray-400">{{ (e.start_time.slice(0,5)) }}</p>
                        <p class="text-sm font-medium text-gray-900">{{ e.title }}</p>
                        <p class="text-xs text-gray-500">{{ e.room.name }}</p>
                    </li>
                </ul>
            </div>
        </div>

        <BookingDetailsModal v-if="selectedEvent" :booking="selectedEvent" @close="selectedEvent = null" />
    </AuthenticatedLayout>
</template>