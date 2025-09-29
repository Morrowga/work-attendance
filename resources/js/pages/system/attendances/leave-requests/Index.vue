<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Cog } from 'lucide-vue-next';
import LeaveRequestApprovalDialog from '@/components/LeaveRequestApprovalDialog.vue';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();

// Leave Request data interface
interface User {
    id: number;
    name: string;
    email: string;
    employee_id?: string;
}

interface LeaveRequest {
    id: number;
    user_id: number;
    user: User;
    type: 'day' | 'hour';
    leave_start?: string;
    leave_end?: string;
    leave_start_hour?: string;
    leave_end_hour?: string;
    reason: string;
    description?: string;  // Added description field
    status: 'pending' | 'approved' | 'rejected' | 'canceled';
    requested_at: string;
    approved_at?: string;
}

interface Props {
    leave_requests: {
        data: LeaveRequest[];
        pagination: PaginationMeta;
    };
}

// Define props to receive data from Laravel controller
const props = defineProps<Props>();

// Dialog state
const showApprovalDialog = ref(false);
const selectedLeaveRequest = ref<LeaveRequest | null>(null);

// Form for updating leave request status
const statusForm = useForm({
    status: '',
    reason: '', // For rejection reason
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('attendances.Leave Requests'),
        href: '/leave-requests',
    },
];

// Status badge colors
const getStatusVariant = (status: string) => {
    switch (status) {
        case 'approved':
            return 'default'; // Use default variant with custom green styling
        case 'pending':
            return 'secondary';
        case 'rejected':
            return 'destructive';
        case 'canceled':
            return 'destructive';
        default:
            return 'outline';
    }
};

// Reason mapping
const getReasonLabel = (reason: string) => {
    const reasons: Record<string, string> = {
        'sick_leave': t('attendances.Sick Leave'),
        'annual_leave': t('attendances.Annual Leave'),
        'personal_leave': t('attendances.Personal Leave'),
        'emergency_leave': t('attendances.Emergency Leave'),
        'maternity_leave': t('attendances.Maternity Leave'),
        'paternity_leave': t('attendances.Paternity Leave'),
        'bereavement_leave': t('attendances.Bereavement Leave'),
        'compensatory_leave': t('attendances.Compensatory Leave'),
        'other': t('attendances.Other'),
    };

    return reasons[reason] || reason; // Return original if not found in mapping
};

// Format date function
const formatDate = (dateString: string | null | undefined) => {
    if (!dateString) return '--';
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

// Format time function
const formatTime = (timeString: string | null | undefined) => {
    if (!timeString) return '--';
    return new Date(`1970-01-01T${timeString}`).toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
};

// Format datetime function
const formatDateTime = (dateString: string | null | undefined) => {
    if (!dateString) return '--';
    return new Date(dateString).toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Handle opening approval dialog
const handleOpenApprovalDialog = (leaveRequest: LeaveRequest) => {
    selectedLeaveRequest.value = leaveRequest;
    showApprovalDialog.value = true;
};

// Handle status update (approve/reject)
const handleStatusUpdate = async (leaveRequest: LeaveRequest, status: 'approved' | 'rejected', reason?: string) => {
    // Set form data
    statusForm.status = status;
    statusForm.reason = reason || '';

    statusForm.post(`/leave-requests/${leaveRequest.id}/update-status`, {
        onSuccess: () => {
            // Success - page will reload with updated data
            console.log(`Leave request ${status} successfully`);
        },
        onError: (errors) => {
            console.error(`Status update failed:`, errors);
        },
        onFinish: () => {
            // Reset form after request completes
            statusForm.reset();
        }
    });
};

// Handle approve action
const handleApprove = async (leaveRequest: LeaveRequest) => {
    await handleStatusUpdate(leaveRequest, 'approved');
};

// Handle reject action
const handleReject = async (leaveRequest: LeaveRequest, reason: string) => {
    await handleStatusUpdate(leaveRequest, 'rejected', reason);
};

// Define columns
const columns: TableColumn<LeaveRequest>[] = [
    {
        key: 'id',
        label: 'ID',
        class: 'w-16',
    },
    {
        key: 'user',
        label: t('attendances.Employee'),
        class: 'font-medium w-48',
        render: (leaveRequest: LeaveRequest) => {
            return h('div', { class: 'flex flex-col' }, [
                h('span', { class: 'font-medium' }, leaveRequest.user?.name || 'Unknown'),
                // h('span', { class: 'text-sm text-muted-foreground' }, leaveRequest.user?.employee_id || `ID: ${leaveRequest.user_id}`)
            ]);
        },
    },
    {
        key: 'type',
        label: t('attendances.Type'),
        class: 'w-20',
        render: (leaveRequest: LeaveRequest) => {
            return h('span', {
                class: 'capitalize font-medium',
            }, leaveRequest.type);
        },
    },
    {
        key: 'start',
        label: t('attendances.Start'),
        class: 'w-32',
        render: (leaveRequest: LeaveRequest) => {
            if (leaveRequest.type === 'day') {
                return h('span', {}, formatDate(leaveRequest.leave_start));
            } else {
                return h('span', {}, formatTime(leaveRequest.leave_start_hour));
            }
        },
    },
    {
        key: 'end',
        label: t('attendances.End'),
        class: 'w-32',
        render: (leaveRequest: LeaveRequest) => {
            if (leaveRequest.type === 'day') {
                return h('span', {}, formatDate(leaveRequest.leave_end));
            } else {
                return h('span', {}, formatTime(leaveRequest.leave_end_hour));
            }
        },
    },
    {
        key: 'reason',
        label: t('attendances.Reason'),
        class: 'max-w-xs',
        render: (leaveRequest: LeaveRequest) => {
            const reasonLabel = getReasonLabel(leaveRequest.reason);
            return h('span', {
                class: 'truncate block',
                title: reasonLabel,
            }, reasonLabel);
        },
    },
    {
        key: 'status',
        label: t('attendances.Status'),
        class: 'w-32',
        render: (leaveRequest: LeaveRequest) => {
            const variant = getStatusVariant(leaveRequest.status);
            const isApproved = leaveRequest.status === 'approved';

            return h(Badge, {
                variant: variant,
                class: isApproved
                    ? 'capitalize bg-green-100 text-green-800 border-green-200 hover:bg-green-200'
                    : 'capitalize',
            }, () => leaveRequest.status);
        },
    },
    {
        key: 'requested_at',
        label: t('attendances.Requested Date'),
        class: 'w-40',
        render: (leaveRequest: LeaveRequest) => {
            return h('span', {
                class: 'text-sm',
            }, formatDateTime(leaveRequest.requested_at));
        },
    },
    {
        key: 'approved_at',
        label: t('attendances.Approved Date'),
        class: 'w-40',
        render: (leaveRequest: LeaveRequest) => {
            return h('span', {
                class: 'text-sm',
            }, formatDateTime(leaveRequest.approved_at));
        },
    },
    {
        key: 'actions',
        label: '',
        class: 'w-24 text-center',
        render: (leaveRequest: LeaveRequest) => {
            return h(Button, {
                size: 'sm',
                variant: 'ghost',
                title: t('attendances.Leave Request Details'),
                disabled: statusForm.processing,
                onClick: (e: Event) => {
                    e.stopPropagation();
                    handleOpenApprovalDialog(leaveRequest);
                },
            }, () => h(Cog, { class: 'h-4 w-4' }));
        },
    },
];

const handleRowClick = (leaveRequest: LeaveRequest) => {
    console.log('Clicked leave request:', leaveRequest);
    // Optionally navigate to leave request detail page
    // router.get(`/leave-requests/${leaveRequest.id}`);
};
</script>

<template>
    <Head :title="t('attendances.Leave Requests')" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <ServerTable
                :data="props.leave_requests.data"
                :columns="columns"
                :pagination="props.leave_requests.pagination"
                create-url=""
                create-label=""
                :create="false"
                @row-click="handleRowClick"
            />
        </div>

        <!-- Leave Request Approval Dialog -->
        <LeaveRequestApprovalDialog
            :open="showApprovalDialog"
            :leave-request="selectedLeaveRequest"
            @update:open="showApprovalDialog = $event"
            @approve="handleApprove"
            @reject="handleReject"
        />
    </AppLayout>
</template>
