<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import Deletion from '@/components/Deletion.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Cog, Trash2, Eye, Plus } from 'lucide-vue-next';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
// Project interface
interface Project {
    id: number;
    project_code: string;
    project_name: string;
    budget_amount: number;
    status: string;
    created_at: string;
}

// Schedule Registration data interface
interface ScheduleRegistration {
    id: number;
    project_id: number;
    start_date: string;
    end_date: string;
    planned_hours: number;
    working_days: number;
    total_holidays: number;
    total_hours: number;
    created_at: string;
    project: Project;
}

interface Props {
    schedules: {
        data: ScheduleRegistration[];
        pagination: PaginationMeta;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('schedule.Schedule'),
        href: '/schedules',
    },
];

const handleDeleteSuccess = () => {
    console.log('Schedule deleted successfully');
    // Optionally refresh the page or update the data
    // router.reload({ only: ['schedules'] });
};

const handleDeleteError = (error: any) => {
    console.error('Failed to delete schedule:', error);
    // Optionally show a toast notification
};

// Define columns
const columns: TableColumn<ScheduleRegistration>[] = [
    {
        key: 'id',
        label: 'ID',
        class: 'w-16',
    },
    {
        key: 'project_code',
        label: t('project.Project Code'),
        sortable: true,
        class: 'w-32',
        render: (schedule: ScheduleRegistration) => {
            return h('span', {
                class: 'font-mono text-sm',
            }, schedule.project.project_code);
        },
    },
    {
        key: 'start_date',
        label: t('schedule.Start Date'),
        class: 'w-28',
        render: (schedule: ScheduleRegistration) => {
            return h('span', {
                class: 'text-sm',
            }, new Date(schedule.start_date).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
            }));
        },
    },
    {
        key: 'end_date',
        label: t('schedule.End Date'),
        class: 'w-28',
        render: (schedule: ScheduleRegistration) => {
            return h('span', {
                class: 'text-sm',
            }, new Date(schedule.end_date).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
            }));
        },
    },
    {
        key: 'planned_hours',
        label: t('schedule.Planned Hours Per Day'),
        class: 'w-32 text-center',
        render: (schedule: ScheduleRegistration) => {
            return h('span', {
                class: 'font-medium',
            }, `${schedule.planned_hours}h`);
        },
    },
    {
        key: 'working_days',
        label: t('schedule.Working Days'),
        class: 'w-24 text-center',
        render: (schedule: ScheduleRegistration) => {
            return h('span', {
                class: 'font-medium text-blue-600',
            }, `${schedule.working_days} days`);
        },
    },
    {
        key: 'total_hours',
        label: t('schedule.Total Hours'),
        class: 'w-24 text-center',
        render: (schedule: ScheduleRegistration) => {
            return h('span', {
                class: 'font-medium text-green-600',
            }, `${schedule.total_hours}h`);
        },
    },
    {
        key: 'status',
        label: t('project.Status'),
        class: 'w-24',
        render: (schedule: ScheduleRegistration) => {
            const statusColors = {
                'active': 'bg-blue-100 text-blue-800',
                'planning': 'bg-yellow-100 text-yellow-800',
                'on_hold': 'bg-orange-100 text-orange-800',
                'completed': 'bg-green-100 text-green-800',
            };

            return h('span', {
                class: `inline-flex items-center px-2.5 py-0.5 rounded-full capitalize text-xs font-medium ${statusColors[schedule.project.status?.trim() as keyof typeof statusColors] || 'bg-gray-100 text-gray-800'}`,
            }, schedule.project.status);
        },
    },
    {
        key: 'actions',
        label: 'Actions',
        class: 'w-32 text-center',
        render: (schedule: ScheduleRegistration) => {
            return h('div', {
                class: 'flex items-center justify-center gap-1',
            }, [
                // h(Button, {
                //     size: 'sm',
                //     variant: 'ghost',
                //     onClick: (e: Event) => {
                //         e.stopPropagation();
                //         router.get(`/schedule-registrations/${schedule.id}`);
                //     },
                //     title: 'View Schedule Details',
                // }, () => h(Eye, { class: 'h-4 w-4' })),
                h(Button, {
                    size: 'sm',
                    variant: 'ghost',
                    onClick: (e: Event) => {
                        e.stopPropagation();
                        router.get(`/schedule-registrations/${schedule.id}/edit`);
                    },
                    title: t('schedule.Edit Schedule'),
                }, () => h(Cog, { class: 'h-4 w-4' })),
                h(Deletion, {
                    id: schedule.id,
                    url: '/schedule-registrations',
                    title: 'Delete Schedule Registration',
                    description: 'Are you sure you want to delete this schedule registration? This action cannot be undone.',
                    onSuccess: handleDeleteSuccess,
                    onError: handleDeleteError,
                }),
            ]);
        },
    },
];

const handleRowClick = (schedule: ScheduleRegistration) => {
    router.get(`/schedule-registrations/${schedule.id}/edit`);
};

const handleCreate = () => {
    router.get('/schedule-registrations/create');
};

</script>

<template>
    <Head title="Schedule Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <div class="flex justify-end items-center gap-4">
                <div>
                    <Button
                        @click="handleCreate"
                    >
                        <Plus class="h-4 w-4" />
                        {{ t('schedule.Register Schedule') }}
                    </Button>
                </div>
            </div>

            <ServerTable
                :data="props.schedules.data"
                :columns="columns"
                :pagination="props.schedules.pagination"
                @row-click="handleRowClick"
            />
        </div>
    </AppLayout>
</template>
