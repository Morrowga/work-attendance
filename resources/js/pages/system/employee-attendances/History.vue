<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h, ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Clock } from 'lucide-vue-next';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
// Attendance data interface
interface BreakRecord {
    id: number;
    attendance_id: number;
    break_start: string;
    break_end: string | null;
}

interface User {
    id: number;
    name: string;
    email: string;
    employee_id?: string;
}

interface Attendance {
    id: number;
    user_id: string;
    date: string;
    clock_in: boolean;
    clock_in_time: string | null;
    clock_in_description: string | null;
    clock_out: boolean;
    clock_out_time: string | null;
    clock_out_description: string | null;
    status: 'work' | 'break' | 'off' | 'not_started';
    total_hours: number;
    total_breaks: number;
    user?: User;
    break_records?: BreakRecord[];
}

interface Props {
    attendances: {
        data: Attendance[];
        pagination: PaginationMeta;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('attendances.Attendance'),
        href: '/attendances',
    },
];

// Status badge colors
const getStatusVariant = (status: string) => {
    switch (status) {
        case 'work':
            return 'default';
        case 'break':
            return 'secondary';
        case 'off':
            return 'destructive';
        case 'not_started':
            return 'outline';
        default:
            return 'outline';
    }
};

const getStatusLabel = (status: string) => {
    switch (status) {
        case 'work':
            return 'Working';
        case 'break':
            return 'On Break';
        case 'off':
            return 'Clocked Out';
        case 'not_started':
            return 'Not Started';
        default:
            return status;
    }
};

// Format time function
const formatTime = (timeString: string | null) => {
    if (!timeString) return '--';

    let date: Date;
    if (timeString.includes(':') && !timeString.includes(' ') && !timeString.includes('T')) {
        const [hours, minutes, seconds] = timeString.split(':');
        date = new Date();
        date.setHours(parseInt(hours), parseInt(minutes), parseInt(seconds || '0'));
    } else {
        date = new Date(timeString);
    }

    return date.toLocaleTimeString('en-US', {
        timeZone: 'Asia/Tokyo',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
};

// Define columns (removed actions column)
const columns: TableColumn<Attendance>[] = [
    // {
    //     key: 'user',
    //     label: 'Employee',
    //     class: 'font-medium w-48',
    //     render: (attendance: Attendance) => {
    //         return h('div', { class: 'flex flex-col' }, [
    //             h('span', { class: 'font-medium' }, attendance.user?.name || 'Unknown'),
    //             // h('span', { class: 'text-sm text-muted-foreground' }, attendance.user?.employee_id || attendance.user_id)
    //         ]);
    //     },
    // },
    {
        key: 'clock_in_time',
        label: t('attendances.Clock In'),
        class: 'w-28',
        render: (attendance: Attendance) => {
            return h('span', {
                class: attendance.clock_in_time ? 'text-green-600 font-medium' : 'text-muted-foreground',
            }, formatTime(attendance.clock_in_time));
        },
    },
    {
        key: 'clock_out_time',
        label: t('attendances.Clock Out'),
        class: 'w-28',
        render: (attendance: Attendance) => {
            return h('span', {
                class: attendance.clock_out_time ? 'text-red-600 font-medium' : 'text-muted-foreground',
            }, formatTime(attendance.clock_out_time));
        },
    },
    {
        key: 'status',
        label: t('attendances.Status'),
        class: 'w-32',
        render: (attendance: Attendance) => {
            return h(Badge, {
                variant: getStatusVariant(attendance.status),
                class: 'capitalize',
            }, () => getStatusLabel(attendance.status));
        },
    },
    {
        key: 'total_hours',
        label: t('attendances.Total Hours'),
        class: 'w-28 text-left',
        render: (attendance: Attendance) => {
            return h('span', {
                class: 'font-medium',
            }, `${attendance.total_hours}h`);
        },
    },
    {
        key: 'total_breaks',
        label: t('attendances.Total Breaks'),
        class: 'w-28 text-left',
        render: (attendance: Attendance) => {
            return h('span', {
                class: 'font-medium',
            }, attendance.total_breaks.toString());
        },
    },
     {
        key: 'date',
        label: t('attendances.Date'),
        class: 'w-28 text-left',
        render: (attendance: Attendance) => {
            return h('span', {
                class: 'font-medium',
            }, attendance.date.toString());
        },
    },
];

// Handle row expansion
const handleRowClick = (attendance: Attendance) => {
    console.log('Expanding attendance for:', attendance.user?.name);
};

// Handle leave requests button click
const handleLeaveRequests = () => {
    router.visit('/leave-requests')
    // Add your navigation logic here
    console.log('Navigate to leave requests');
    // Example: router.visit('/leave-requests') or window.location.href = '/leave-requests'
};
</script>

<template>
    <Head title="Attendances" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <div class="flex-1 flex flex-col min-h-0 relative">
            <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto overflow-y-auto custom-scrollbar">
                <ServerTable
                    :data="attendances.data"
                    :columns="columns"
                    :pagination="attendances.pagination"
                    create-url=""
                    create-label=""
                    :create="false"
                    :expandable="false"
                    @row-click="handleRowClick"
                />
            </div>
        </div>
    </AppLayout>
</template>
