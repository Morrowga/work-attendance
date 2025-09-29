<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Cog, MonitorCheck, Plus } from 'lucide-vue-next';
import SearchComponent from '@/components/SearchComponent.vue';
import { type SearchField } from '@/composables/useSearch';
import Badge from '@/components/ui/badge/Badge.vue';
import { usePermissions } from '@/composables/usePermissions';
import { useTranslation } from '@/composables/useTranslation';
import OTRequest from '@/components/OTRequest.vue';

const { t } = useTranslation();
const { hasPermission, canCreate, canEdit, canDelete, canView } = usePermissions();

// Your data interface
interface OvertimeRequest {
    id: number;
    user: any;
    from: any;
    to: any;
    status: string;
    created_at: string;
}

interface Props {
    overtimes: {
        data: OvertimeRequest[];
        pagination: PaginationMeta;
    };
}

// Define props to receive data from Laravel controller
const props = defineProps<Props>();

// Template ref for the dialog
const otRequestDialogRef = ref<InstanceType<typeof OTRequest>>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Overtime Requests',
        href: '/overtime-requests',
    },
];

const getStatusVariant = (status: string) => {
    switch (status) {
        case 'pending':
            return 'secondary';
        case 'approved':
            return 'default';
        case 'rejected':
            return 'destructive';
        default:
            return 'outline';
    }
};

// Define columns
const columns: TableColumn<OvertimeRequest>[] = [
    {
        key: 'id',
        label: 'ID',
        class: 'w-16',
    },
    {
        key: 'email',
        label: t('employees.Email'),
        sortable: true,
        class: 'w-48',
        render: (overtimeRequest: OvertimeRequest) => {
             return h('span', {
            class: 'font-medium',
        }, overtimeRequest.user.name);
        },
    },
     {
        key: 'from',
        label: 'From',
        sortable: true,
        class: 'w-48',
        render: (overtimeRequest: OvertimeRequest) => {
             return h('span', {
            class: 'font-medium',
        }, new Date(overtimeRequest.from).toLocaleString());
        },
    },
     {
        key: 'to',
        label: 'To',
        sortable: true,
        class: 'w-48',
        render: (overtimeRequest: OvertimeRequest) => {
             return h('span', {
            class: 'font-medium',
        }, new Date(overtimeRequest.to).toLocaleString());
        },
    },
    {
        key: 'status',
        label: t('attendances.Status'),
        class: 'w-32',
        render: (overtimeRequest: OvertimeRequest) => {
            const variant = getStatusVariant(overtimeRequest.status);
            const isApproved = overtimeRequest.status === 'approved';

            return h(Badge, {
                variant: variant,
                class: isApproved
                    ? 'capitalize bg-green-100 text-green-800 border-green-200 hover:bg-green-200'
                    : 'capitalize',
            }, () => overtimeRequest.status);
        },
    },
    {
        key: 'actions',
        label: '',
        class: 'w-32 text-center',
        render: (overtimeRequest: OvertimeRequest) => {
             const actions = [];

            if (canEdit('overtimerequests')) {
                actions.push(
                    h(Button, {
                    size: 'sm',
                    variant: 'ghost',
                    title: 'View Overtime Request',
                    onClick: () => handleRowClick(overtimeRequest),
                }, () => h(MonitorCheck, { class: 'h-4 w-4' }))
                );
            }

            if (actions.length === 0) {
                return h('div', { class: 'text-center text-gray-400 text-sm' }, '-');
            }

            return h('div', {
                class: 'flex items-center justify-center gap-1',
            }, actions);
        },
    },
];

const handleRowClick = (overtimeRequest: OvertimeRequest) => {
    console.log('Clicked overtime request:', overtimeRequest);
    // Optionally navigate to overtime request detail page
    router.get(`/overtime-requests/${overtimeRequest.id}`);
};

const handleCreate = () => {
    // Open the dialog using the template ref
    otRequestDialogRef.value?.open()
}

const handleOvertimeSubmitted = (data: { from: string; to: string }) => {
    console.log('Overtime request submitted:', data)
    // The form submission is handled internally by the dialog
    // You can add additional success handling here if needed
    // For example, show a success toast or refresh the table

    // Optionally refresh the page to show the new request
    router.reload({ only: ['overtimeRequests'] })
}

const handleOvertimeCancelled = () => {
    console.log('Overtime request cancelled')
    // Handle cancellation if needed
}
</script>

<template>
    <Head title="Overtime Requests" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <div class="flex justify-end items-start gap-4">
                <div>
                    <Button
                        @click="handleCreate"
                        v-if="canCreate('overtimerequests')"
                    >
                        <Plus class="h-4 w-4" />
                        Request OT
                    </Button>
                </div>
            </div>

            <ServerTable
                :data="props.overtimes.data"
                :columns="columns"
                :pagination="props.overtimes.pagination"
                @row-click="handleRowClick"
            />

            <!-- Updated dialog usage with template ref -->
            <OTRequest
                ref="otRequestDialogRef"
                @submitted="handleOvertimeSubmitted"
                @cancelled="handleOvertimeCancelled"
            />
        </div>
    </AppLayout>
</template>
