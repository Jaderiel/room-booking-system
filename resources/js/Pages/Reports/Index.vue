<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ReportStatCard from '@/Components/Reports/ReportStatCard.vue';
import SimpleBarChart from '@/Components/Reports/SimpleBarChart.vue';
import SimpleLineChart from '@/Components/Reports/SimpleLineChart.vue';
import SimpleDonutChart from '@/Components/Reports/SimpleDonutChart.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    filters: { type: Object, required: true },
    rooms: { type: Array, required: true },
    users: { type: Array, required: true },
    summary: { type: Object, required: true },
    statusDistribution: { type: Array, required: true },
    bookingTrend: { type: Object, required: true },
    mostBookedRooms: { type: Array, required: true },
    roomUtilization: { type: Array, required: true },
    peakBookingTimes: { type: Array, required: true },
    busiestDays: { type: Array, required: true },
    mostActiveUsers: { type: Array, required: true },
    recentActivity: { type: Array, required: true },
});

const range = ref(props.filters.range);
const customStart = ref(props.filters.start);
const customEnd = ref(props.filters.end);
const room = ref(props.filters.room ?? '');
const user = ref(props.filters.user ?? '');
const status = ref(props.filters.status ?? 'all');

const applyFilters = () => {
    router.get('/reports', {
        range: range.value,
        start: range.value === 'custom' ? customStart.value : undefined,
        end: range.value === 'custom' ? customEnd.value : undefined,
        room: room.value || undefined,
        user: user.value || undefined,
        status: status.value,
    }, { preserveState: true, replace: true });
};

watch([room, user, status], applyFilters);
watch(range, () => {
    if (range.value !== 'custom') applyFilters();
});

const formatDuration = (minutes) => {
    const h = Math.floor(minutes / 60);
    const m = Math.round(minutes % 60);
    return h > 0 ? `${h}h ${m}m` : `${m}m`;
};

const hasAnyData = computed(() => props.summary.totalBookings > 0);

const trendChartData = computed(() => props.bookingTrend.points.map(p => ({ label: p.label, count: p.count, value: p.count })));
const peakChartData = computed(() => props.peakBookingTimes.map(p => ({
    label: `${p.hour % 12 || 12}${p.hour < 12 ? 'A' : 'P'}`,
    value: p.count,
})));
const busiestChartData = computed(() => props.busiestDays.map(d => ({ label: d.day.slice(0, 3), value: d.count })));
const roomsChartData = computed(() => props.mostBookedRooms.map(r => ({ label: r.room, value: r.count })));
</script>

<template>
    <Head title="Booking Reports" />
    <AuthenticatedLayout title="Booking Reports">
        <!-- Filters -->
        <div class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4 mb-6">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Date Range</label>
                <select v-model="range" class="rounded-lg border-gray-300 shadow-sm text-sm">
                    <option value="today">Today</option>
                    <option value="this-week">This Week</option>
                    <option value="this-month">This Month</option>
                    <option value="last-month">Last Month</option>
                    <option value="this-year">This Year</option>
                    <option value="custom">Custom Range</option>
                </select>
            </div>

            <template v-if="range === 'custom'">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Start</label>
                    <input v-model="customStart" type="date" class="rounded-lg border-gray-300 shadow-sm text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">End</label>
                    <input v-model="customEnd" type="date" class="rounded-lg border-gray-300 shadow-sm text-sm" />
                </div>
                <button @click="applyFilters" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Apply
                </button>
            </template>

            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Room</label>
                <select v-model="room" class="rounded-lg border-gray-300 shadow-sm text-sm">
                    <option value="">All Rooms</option>
                    <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.name }}</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">User</label>
                <select v-model="user" class="rounded-lg border-gray-300 shadow-sm text-sm">
                    <option value="">All Users</option>
                    <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                <select v-model="status" class="rounded-lg border-gray-300 shadow-sm text-sm">
                    <option value="all">All Statuses</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
        </div>

        <div v-if="!hasAnyData" class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center">
            <p class="text-base font-medium text-gray-900">No booking data available</p>
            <p class="mt-1 text-sm text-gray-500">There are no bookings matching the selected filters.</p>
        </div>

        <template v-else>
            <!-- Summary cards -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6 mb-6">
                <ReportStatCard label="Total Bookings" :value="summary.totalBookings" />
                <ReportStatCard label="Confirmed" :value="summary.confirmed" />
                <ReportStatCard label="Completed" :value="summary.completed" />
                <ReportStatCard label="Cancelled" :value="summary.cancelled" />
                <ReportStatCard label="Total Hours" :value="`${summary.totalHours} hrs`" />
                <ReportStatCard label="Avg Duration" :value="formatDuration(summary.averageDurationMinutes)" />
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-6">
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-gray-900 mb-4">Booking Trends</h3>
                    <SimpleLineChart :data="trendChartData" />
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-gray-900 mb-4">Booking Status</h3>
                    <SimpleDonutChart :data="statusDistribution" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-6">
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-gray-900 mb-4">Most Booked Rooms</h3>
                    <SimpleBarChart :data="roomsChartData" />
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-gray-900 mb-4">Peak Booking Times</h3>
                    <SimpleBarChart :data="peakChartData" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-6">
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-gray-900 mb-4">Busiest Days</h3>
                    <SimpleBarChart :data="busiestChartData" />
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-gray-900 mb-4">Most Active Users</h3>
                    <table class="w-full text-sm">
                        <tbody>
                            <tr v-for="u in mostActiveUsers" :key="u.name" class="border-b border-gray-100 last:border-0">
                                <td class="py-2 text-gray-700">{{ u.name }}</td>
                                <td class="py-2 text-right font-medium text-gray-900">{{ u.count }}</td>
                            </tr>
                            <tr v-if="mostActiveUsers.length === 0"><td class="py-4 text-center text-gray-400">No data.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Room Utilization -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 mb-6 overflow-x-auto">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Room Utilization</h3>
                <p class="text-xs text-gray-400 mb-3">
                    Based on assumed operating hours of 8:00 AM–6:00 PM, Monday–Friday. Confirmed and completed bookings only.
                </p>
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b border-gray-200">
                            <th class="py-2 font-medium">Room</th>
                            <th class="py-2 font-medium">Bookings</th>
                            <th class="py-2 font-medium">Hours</th>
                            <th class="py-2 font-medium">Utilization</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in roomUtilization" :key="r.room" class="border-b border-gray-100 last:border-0">
                            <td class="py-2 text-gray-900">{{ r.room }}</td>
                            <td class="py-2 text-gray-600">{{ r.bookings }}</td>
                            <td class="py-2 text-gray-600">{{ r.hours }} hrs</td>
                            <td class="py-2">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 rounded-full bg-gray-100">
                                        <div class="h-2 rounded-full bg-indigo-500" :style="{ width: r.utilization + '%' }" />
                                    </div>
                                    <span class="text-gray-600">{{ r.utilization }}%</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Recent Activity -->
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Recent Booking Activity</h3>
                <div v-if="recentActivity.length === 0" class="text-sm text-gray-400">No recent activity.</div>
                <ul v-else class="space-y-3">
                    <li v-for="a in recentActivity" :key="a.id" class="flex items-center justify-between border-b border-gray-100 pb-3 last:border-0">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ a.title }}</p>
                            <p class="text-xs text-gray-500">{{ a.room }} · {{ a.booking_date }}, {{ a.start_time.slice(0,5) }} · {{ a.user }}</p>
                        </div>
                        <BookingStatusBadge :status="a.status" />
                    </li>
                </ul>
            </div>
        </template>
    </AuthenticatedLayout>
</template>