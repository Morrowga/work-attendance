<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h, ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import { Download, Filter, TrendingUp, TrendingDown, Clock, CalendarRange } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Comparison',
        href: '/comparisons',
    },
];

// Filter states - removed employee filter
const filters = ref({
    project_id: 'all',
    start_date: '2024-01-01',
    end_date: '2024-01-31',
});

// Mock data
// Mock data - removed employees array
const projects = ref([
    { id: '1', code: 'PRJ-2024-001', name: 'E-commerce Website Development' },
    { id: '2', code: 'PRJ-2024-002', name: 'Mobile App Redesign' },
    { id: '3', code: 'PRJ-2024-003', name: 'Data Analytics Dashboard' },
]);

interface ComparisonData {
    id: number;
    date: string;
    project_code: string;
    project_name: string;
    planned_hours: number;
    actual_hours: number;
    variance_hours: number;
}

// Mock comparison data - removed employee and cost data
const comparisonData = ref<ComparisonData[]>([
    {
        id: 1,
        date: '2024-01-15',
        project_code: 'PRJ-2024-001',
        project_name: 'E-commerce Website Development',
        planned_hours: 8,
        actual_hours: 7.5,
        variance_hours: -0.5,
    },
    {
        id: 2,
        date: '2024-01-15',
        project_code: 'PRJ-2024-002',
        project_name: 'Mobile App Redesign',
        planned_hours: 6,
        actual_hours: 8,
        variance_hours: 2,
    },
    {
        id: 3,
        date: '2024-01-16',
        project_code: 'PRJ-2024-001',
        project_name: 'E-commerce Website Development',
        planned_hours: 8,
        actual_hours: 9,
        variance_hours: 1,
    },
    {
        id: 4,
        date: '2024-01-16',
        project_code: 'PRJ-2024-003',
        project_name: 'Data Analytics Dashboard',
        planned_hours: 7,
        actual_hours: 6.5,
        variance_hours: -0.5,
    },
    {
        id: 5,
        date: '2024-01-17',
        project_code: 'PRJ-2024-002',
        project_name: 'Mobile App Redesign',
        planned_hours: 6,
        actual_hours: 5.5,
        variance_hours: -0.5,
    },
]);

// Summary calculations - simplified for hours only
// const summary = computed(() => {
//     const totalPlannedHours = comparisonData.value.reduce((sum, item) => sum + item.planned_hours, 0);
//     const totalActualHours = comparisonData.value.reduce((sum, item) => sum + item.actual_hours, 0);

//     return {
//         totalPlannedHours,
//         totalActualHours,
//         varianceHours: totalActualHours - totalPlannedHours,
//     };
// });

// Define columns - simplified without role-based logic
// const columns: TableColumn<ComparisonData>[] = [
//     {
//         key: 'date',
//         label: 'Date',
//         class: 'w-28',
//         render: (item: ComparisonData) => {
//             return h('span', {
//                 class: 'text-sm',
//             }, new Date(item.date).toLocaleDateString('en-US', {
//                 month: 'short',
//                 day: 'numeric',
//             }));
//         },
//     },
//     {
//         key: 'project_code',
//         label: 'Project',
//         class: 'w-48',
//         render: (item: ComparisonData) => {
//             return h('div', {}, [
//                 h('div', {
//                     class: 'font-mono text-sm',
//                 }, item.project_code),
//                 h('div', {
//                     class: 'text-xs text-muted-foreground truncate',
//                     title: item.project_name,
//                 }, item.project_name),
//             ]);
//         },
//     },
//     {
//         key: 'planned_hours',
//         label: 'Planned Hours',
//         class: 'w-24 text-center',
//         render: (item: ComparisonData) => {
//             return h('span', {
//                 class: 'font-medium',
//             }, `${item.planned_hours}h`);
//         },
//     },
//     {
//         key: 'actual_hours',
//         label: 'Actual Hours',
//         class: 'w-24 text-center',
//         render: (item: ComparisonData) => {
//             return h('span', {
//                 class: 'font-medium',
//             }, `${item.actual_hours}h`);
//         },
//     },
//     {
//         key: 'variance_hours',
//         label: 'Variance',
//         class: 'w-28 text-center',
//         render: (item: ComparisonData) => {
//             const isPositive = item.variance_hours > 0;
//             const isNegative = item.variance_hours < 0;
//             return h('div', {
//                 class: 'flex items-center justify-center gap-1',
//             }, [
//                 isPositive ? h(TrendingUp, { class: 'h-4 w-4 text-red-500' }) :
//                 isNegative ? h(TrendingDown, { class: 'h-4 w-4 text-green-500' }) :
//                 h(Clock, { class: 'h-4 w-4 text-gray-500' }),
//                 h('span', {
//                     class: `font-medium ${isPositive ? 'text-red-600' : isNegative ? 'text-green-600' : 'text-gray-600'}`,
//                 }, `${item.variance_hours > 0 ? '+' : ''}${item.variance_hours}h`),
//             ]);
//         },
//     },
// ];

// const applyFilters = () => {
//     console.log('Applying filters:', filters.value);
//     // Filter logic would go here
//     // Handle 'all' value: if (filters.value.project_id === 'all') { /* show all projects */ }
// };

const goToCalendar = () => {
    router.get('/comparisons/calendar/view');
}

const exportCSV = () => {
    console.log('Exporting CSV with current filters');
    // CSV export logic would go here
};

// const clearFilters = () => {
//     filters.value = {
//         project_id: 'all',
//         start_date: '',
//         end_date: '',
//     };
// };
</script>

<template>
    <Head title="Budget vs Actual Comparison" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4 overflow-x-auto">

            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold">Budget vs Actual Comparison</h1>
                    <p class="text-muted-foreground">
                        Compare planned vs actual hours across projects and dates
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Button @click="exportCSV" variant="outline" size="sm">
                        <Download class="h-4 w-4 mr-2" />
                        Export CSV
                    </Button>
                        <Button @click="goToCalendar()" variant="outline" size="sm">
                        <CalendarRange class="h-4 w-4 mr-2" />
                        Calendar View
                    </Button>
                </div>
            </div>

            <!-- <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Filter class="h-5 w-5" />
                        Filters
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="space-y-2 min-w-[250px]">
                            <Label>Project</Label>
                            <Select v-model="filters.project_id">
                                <SelectTrigger>
                                    <SelectValue placeholder="All Projects" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">All Projects</SelectItem>
                                    <SelectItem v-for="project in projects" :key="project.id" :value="project.id">
                                        {{ project.code }} - {{ project.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="space-y-2 min-w-[140px]">
                            <Label>Start Date</Label>
                            <Input v-model="filters.start_date" type="date" />
                        </div>

                        <div class="space-y-2 min-w-[140px]">
                            <Label>End Date</Label>
                            <Input v-model="filters.end_date" type="date" />
                        </div>

                        <div class="flex gap-2 min-w-[180px]">
                            <Button @click="clearFilters" variant="outline" size="sm" class="flex-1">
                                Clear
                            </Button>
                            <Button @click="applyFilters" size="sm" class="flex-1">
                                Apply Filters
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card> -->

            <!-- <div class="flex gap-4">
                <Card class="flex-1 min-w-0">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium">Total Planned Hours</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ summary.totalPlannedHours }}h</div>
                    </CardContent>
                </Card>

                <Card class="flex-1 min-w-0">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium">Total Actual Hours</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ summary.totalActualHours }}h</div>
                    </CardContent>
                </Card>

                <Card class="flex-1 min-w-0">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium">Hours Variance</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="flex items-center gap-2">
                            <div :class="['text-2xl font-bold', summary.varianceHours > 0 ? 'text-red-600' : summary.varianceHours < 0 ? 'text-green-600' : 'text-gray-600']">
                                {{ summary.varianceHours > 0 ? '+' : '' }}{{ summary.varianceHours }}h
                            </div>
                            <component :is="summary.varianceHours > 0 ? TrendingUp : summary.varianceHours < 0 ? TrendingDown : Clock"
                                       :class="['h-5 w-5', summary.varianceHours > 0 ? 'text-red-500' : summary.varianceHours < 0 ? 'text-green-500' : 'text-gray-500']" />
                        </div>
                    </CardContent>
                </Card>
            </div> -->

            <!-- <Card>
                <CardHeader>
                    <CardTitle>Detailed Comparison</CardTitle>
                </CardHeader>
                <CardContent>
                    <ServerTable
                        :data="comparisonData"
                        :columns="columns"
                        :pagination="{
                            current_page: 1,
                            last_page: 1,
                            per_page: 10,
                            total: comparisonData.length,
                            from: 1,
                            to: comparisonData.length,
                        }"
                    />
                </CardContent>
            </Card> -->
        </div>
    </AppLayout>
</template>
