<script setup lang="ts">
import { ref } from 'vue';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import LeaveRequestRejectionDialog from './LeaveRequestRejectDialog.vue';
import { useTranslation } from '@/composables/useTranslation';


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
    open: boolean;
    leaveRequest: LeaveRequest | null;
}

const { t } = useTranslation();

interface Emits {
    (e: 'update:open', value: boolean): void;
    (e: 'approve', leaveRequest: LeaveRequest): void;
    (e: 'reject', leaveRequest: LeaveRequest, reason: string): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const showRejectionDialog = ref(false);

// Status badge colors
const getStatusVariant = (status: string) => {
    switch (status) {
        case 'approved':
            return 'default';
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
        month: 'long',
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
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const handleClose = () => {
    emit('update:open', false);
};

const handleApprove = () => {
    if (props.leaveRequest) {
        emit('approve', props.leaveRequest);
        handleClose();
    }
};

const handleReject = () => {
    showRejectionDialog.value = true;
};

const handleRejectConfirm = (reason: string) => {
    if (props.leaveRequest) {
        emit('reject', props.leaveRequest, reason);
        showRejectionDialog.value = false;
        handleClose();
    }
};

const handleRejectCancel = () => {
    showRejectionDialog.value = false;
};
</script>

<template>
    <Dialog :open="open" @update:open="handleClose">
        <DialogContent class="!max-w-screen-xl max-h-[80vh] overflow-y-auto" :show-close="false">
            <DialogHeader>
                <DialogTitle class="text-xl font-semibold">
                    Leave Request Details
                </DialogTitle>
            </DialogHeader>

            <div v-if="leaveRequest" class="space-y-6">
                <!-- Leave Request Information -->
                <Card class="shadow-none border-none">
                    <CardContent class="space-y-4">
                        <!-- All main fields in one row -->
                        <div class="grid grid-cols-6 gap-4">
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Name</label>
                                <p class="text-sm font-medium capitalize">{{ leaveRequest.user?.name || 'Unknown' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Reason</label>
                                <p class="text-sm">{{ getReasonLabel(leaveRequest.reason) }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">
                                    {{ leaveRequest.type === 'day' ? 'Start Date' : 'Start Time' }}
                                </label>
                                <p class="text-sm">
                                    {{ leaveRequest.type === 'day'
                                        ? formatDate(leaveRequest.leave_start)
                                        : formatTime(leaveRequest.leave_start_hour)
                                    }}
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">
                                    {{ leaveRequest.type === 'day' ? 'End Date' : 'End Time' }}
                                </label>
                                <p class="text-sm">
                                    {{ leaveRequest.type === 'day'
                                        ? formatDate(leaveRequest.leave_end)
                                        : formatTime(leaveRequest.leave_end_hour)
                                    }}
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Status</label>
                                <div class="mt-1">
                                    <Badge
                                        :variant="getStatusVariant(leaveRequest.status)"
                                        :class="leaveRequest.status === 'approved'
                                            ? 'capitalize bg-green-100 text-green-800 border-green-200 hover:bg-green-200'
                                            : 'capitalize'"
                                    >
                                        {{ leaveRequest.status }}
                                    </Badge>
                                </div>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Requested At</label>
                                <p class="text-sm">{{ formatDateTime(leaveRequest.requested_at) }}</p>
                            </div>
                        </div>

                        <!-- Description Section (separate row if exists) -->
                        <div v-if="leaveRequest.description">
                            <label class="text-sm font-medium text-muted-foreground">Description</label>
                            <p class="text-sm mt-1 p-3 rounded-md whitespace-pre-wrap">{{ leaveRequest.description }}</p>
                        </div>

                        <!-- Approved At (separate row if exists) -->
                        <div v-if="leaveRequest.approved_at">
                            <label class="text-sm font-medium text-muted-foreground">Approved At</label>
                            <p class="text-sm">{{ formatDateTime(leaveRequest.approved_at) }}</p>
                        </div>
                    </CardContent>
                </Card>

                <Separator />

                <!-- Action Buttons -->
                <div class="flex justify-end space-x-3 pt-4">
                    <Button
                        variant="outline"
                        @click="handleClose"
                        class="text-gray-600 hover:text-gray-800"
                    >
                        Cancel
                    </Button>

                    <Button
                        variant="destructive"
                        @click="handleReject"
                        :disabled="leaveRequest.status !== 'pending'"
                        class="bg-red-600 hover:bg-red-700"
                    >
                        Reject
                    </Button>

                    <Button
                        @click="handleApprove"
                        :disabled="leaveRequest.status !== 'pending'"
                        class="bg-green-600 hover:bg-green-700 text-white"
                    >
                        Approve
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>

    <!-- Rejection Dialog -->
    <LeaveRequestRejectionDialog
        :open="showRejectionDialog"
        @update:open="showRejectionDialog = $event"
        @confirm="handleRejectConfirm"
        @cancel="handleRejectCancel"
    />
</template>
