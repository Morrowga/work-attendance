<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h, ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import SearchComponent from '@/components/SearchComponent.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { type SearchField } from '@/composables/useSearch';
import { Head, router } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Clock, File, UserMinus, Cog, Plus, ClockArrowUp } from 'lucide-vue-next';
import AttendanceModificationDialog from '@/components/AttendanceModificationDialog.vue';
import { usePermissions } from '@/composables/usePermissions';
import { useTranslation } from '@/composables/useTranslation';
import AttendanceCSVFilterDialog from '@/components/AttendanceCSVFilterDialog.vue';

const { t } = useTranslation();
const { hasPermission, canCreate, canEdit, canDelete, canView } = usePermissions();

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
    users?: User[]; // For autocomplete options
}

const props = defineProps<Props>();

// Dialog state
const dialogOpen = ref(false);
const dialogMode = ref<'create' | 'modify'>('modify');
const selectedAttendance = ref<Attendance | null>(null);
const csvDialogOpen = ref(false);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('attendances.Attendance'),
        href: '/attendances',
    },
];

// Search configuration
const searchFields: SearchField[] = [
    {
        key: 'start_date',
        type: 'date',
        label: 'Start Date',
        placeholder: 'Select start date'
    },
    {
        key: 'end_date',
        type: 'date',
        label: 'End Date',
        placeholder: 'Select end date'
    },
    {
        key: 'user_id',        // This should pass user_id to URL
        type: 'select',        // Keep as select
        label: t('attendances.Employee'),
        placeholder: 'Select employee',
        options: props.users?.map(user => ({
            label: user.name,
            value: user.id      // This is the user_id value
        })) || []
    },
    {
        key: 'status',
        type: 'select',
        label: t('attendances.Status'),
        placeholder: 'Select status',
        options: [
            { label: t('attendances.Working'), value: 'work' },
            { label: t('attendances.On Break'), value: 'break' },
            { label: t('attendances.Clocked Out'), value: 'off' },
            { label: 'Not Started', value: 'not_started' }
        ]
    }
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
            return t('attendances.Working');
        case 'break':
            return t('attendances.On Break');
        case 'off':
            return t('attendances.Clocked Out');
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
        // Handle time-only strings (HH:MM:SS) - data is already in JST
        const [hours, minutes, seconds] = timeString.split(':');
        date = new Date();
        date.setHours(parseInt(hours), parseInt(minutes), parseInt(seconds || '0'));

        // Format as JST time
        return date.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    } else {
        // Handle full datetime strings - convert UTC to JST
        date = new Date(timeString);

        // Convert to JST and format
        return date.toLocaleTimeString('en-US', {
            timeZone: 'Asia/Tokyo',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    }
};

const formatDate = (dateString: string) => {
    if (!dateString) return '--';

    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        timeZone: 'Asia/Tokyo',
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

// Format work hours from minutes to H:mm format
const formatWorkHours = (totalMinutes: number) => {
    if (totalMinutes === 0) return '0:00';

    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    return `${hours}:${minutes.toString().padStart(2, '0')}`;
};

// Handle dialog actions
const handleModifyAttendance = (attendance: Attendance) => {
    selectedAttendance.value = attendance;
    dialogMode.value = 'modify';
    dialogOpen.value = true;
};

const handleCreateAttendance = () => {
    selectedAttendance.value = null;
    dialogMode.value = 'create';
    dialogOpen.value = true;
};

const handleUpdateAttendance = (data: any) => {
    console.log('Updating attendance:', data);
    // Here you would make the API call to update/create attendance
    // For modify mode: PUT/PATCH request
    // For create mode: POST request
    router.post('/attendances/manual', data, {
        onSuccess: () => {
            console.log('Attendance created successfully');
        },
        onError: (errors) => {
            console.error('Create failed:', errors);
        }
    });
};

// Define columns with actions
const columns: TableColumn<Attendance>[] = [
    {
        key: 'user',
        label: t('attendances.Employee'),
        class: 'font-medium w-48',
        render: (attendance: Attendance) => {
            return h('div', { class: 'flex flex-col' }, [
                h('span', { class: 'font-medium' }, attendance.user?.name || 'Unknown'),
                // h('span', { class: 'text-sm text-muted-foreground' }, attendance.user?.employee_id || attendance.user_id)
            ]);
        },
    },
    {
        key: 'date',
        label: t('attendances.Date'),
        class: 'w-32',
        render: (attendance: Attendance) => {
            return h('span', { class: 'font-medium' }, formatDate(attendance.date));
        },
    },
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
        class: 'w-28 text-center',
        render: (attendance: Attendance) => {
            return h('span', {
                class: 'font-medium',
            }, formatWorkHours(attendance.total_hours)); // Now formats minutes to H:mm
        },
    },
    {
        key: 'total_breaks',
        label: t('attendances.Total Breaks'),
        class: 'w-28 text-center',
        render: (attendance: Attendance) => {
            return h('span', {
                class: 'font-medium',
            }, attendance.total_breaks.toString());
        },
    },
    {
        key: 'actions',
        label: '',
        class: 'w-24 text-center',
        render: (attendance: Attendance) => {
             const actions = [];

            if (canEdit('attendance')) {
                actions.push(
                    h(Button, {
                    size: 'sm',
                    variant: 'ghost',
                    title: t('attendances.Edit Attendance'),
                    onClick: (e: Event) => {
                        e.stopPropagation();
                        handleModifyAttendance(attendance);
                    },
                }, () => h(Cog, { class: 'h-4 w-4' }))
                );
            }

            if (actions.length === 0) {
                return h('div', { class: 'text-center text-gray-400 text-sm' }, '-');
            }

            return h('div', {
                class: 'flex items-center justify-center gap-1',
            }, actions);
        },
        // render: (attendance: Attendance) => {
        //     return h(Button, {
        //         size: 'sm',
        //         variant: 'ghost',
        //         title: 'Edit Attendance',
        //         onClick: (e: Event) => {
        //             e.stopPropagation();
        //             handleModifyAttendance(attendance);
        //         },
        //     }, () => h(Cog, { class: 'h-4 w-4' }));
        // },
    },
];

// Handle row expansion
const handleRowClick = (attendance: Attendance) => {
    console.log('Expanding attendance for:', attendance.user?.name);
};

const goToOTRequest = () => {
    router.visit('/overtime-requests')
}

const handleCSV = () => {
    csvDialogOpen.value = true;
};

// Handle leave requests button click
const handleLeaveRequests = () => {
    router.visit('/leave-requests')
    console.log('Navigate to leave requests');
};

</script>

<template>
    <Head :title="t('attendances.Attendance')" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <div class="flex-1 flex flex-col min-h-0 relative">
            <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto overflow-y-auto custom-scrollbar">
                <!-- Header with Search and buttons -->
                <div class="flex justify-between items-center gap-4">
                    <div class="flex-1 max-w-md">
                        <SearchComponent
                            search-url="/attendances"
                            :fields="searchFields"
                            placeholder="Search attendances..."
                        />
                    </div>

                    <div class="flex gap-2">
                        <Button
                        v-if="canEdit('attendance')"
                        @click="handleCreateAttendance" variant="default">
                            <Plus class="h-4 w-4" />
                            {{ t('attendances.Add Attendance') }}
                        </Button>
                        <Button
                        @click="goToOTRequest()" variant="default">
                            <ClockArrowUp class="h-4 w-4" />
                            OT Requests
                        </Button>
                        <!-- Updated CSV button to open dialog -->
                        <Button
                        v-if="canEdit('attendance')"
                        @click="handleCSV" variant="outline">
                            <File class="h-4 w-4" />
                            CSV
                        </Button>
                         <Button
                         v-if="canCreate('leaverequest')"
                         @click="handleLeaveRequests" variant="outline">
                            <UserMinus class="h-4 w-4" />
                            {{ t('attendances.Leave Requests') }}
                        </Button>
                    </div>
                </div>

                <ServerTable
                    :data="attendances.data"
                    :columns="columns"
                    :pagination="attendances.pagination"
                    create-url=""
                    create-label=""
                    :create="false"
                    :expandable="true"
                    @row-click="handleRowClick"
                />
            </div>
        </div>

        <!-- Attendance Dialog -->
        <AttendanceModificationDialog
            v-model:open="dialogOpen"
            :mode="dialogMode"
            :attendance="selectedAttendance"
            :users="users"
            @update="handleUpdateAttendance"
        />

        <!-- CSV Filter Dialog -->
        <AttendanceCSVFilterDialog
            v-model:open="csvDialogOpen"
            :users="users"
        />
    </AppLayout>
</template>
