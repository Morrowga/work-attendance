<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/composables/useTranslation';
import { Calendar, Clock, AlertCircle } from 'lucide-vue-next';

const { t } = useTranslation();

// Holiday info interface
interface HolidayInfo {
    total_days: number;
    holidays: Array<{
        date: string;
        name: string;
        formatted_date: string;
    }>;
    weekends: Array<{
        date: string;
        day_name: string;
        formatted_date: string;
    }>;
    working_days: Array<{
        date: string;
        formatted_date: string;
    }>;
    holiday_count: number;
    weekend_count: number;
    working_day_count: number;
}

// Overtime Request interface
interface OverTimeRequest {
    id: number;
    from: any;
    to: any;
    created_at: string;
    status: string;
}

interface Props {
    overtimeRequest: OverTimeRequest;
    holidayInfo: HolidayInfo;
}

// Define props to receive data from Laravel controller
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Overtime Requests',
        href: '/overtime-requests',
    },
    {
        title: 'Details',
        href: `/overtime-requests/${props.overtimeRequest.id}`,
    },
];

const handleBackToList = () => {
    router.get('/overtime-requests');
};

// Form for status updates
const form = useForm({
    status: ''
});

const handleApprove = () => {
    form.status = 'approved';
    form.post(`/overtime-requests/${props.overtimeRequest.id}/status`, {
        onSuccess: () => {
            console.log('Overtime request approved successfully!');
        },
        onError: (errors) => {
            console.error('Error approving overtime request:', errors);
        }
    });
};

const handleCancel = () => {
    form.status = 'rejected';
    form.post(`/overtime-requests/${props.overtimeRequest.id}/status`, {
        onSuccess: () => {
            console.log('Overtime request cancelled successfully!');
        },
        onError: (errors) => {
            console.error('Error cancelling overtime request:', errors);
        }
    });
};

// Calculate duration
const getDuration = () => {
    const from = new Date(props.overtimeRequest.from);
    const to = new Date(props.overtimeRequest.to);
    const diffMs = to.getTime() - from.getTime();
    const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
    const diffMinutes = Math.floor((diffMs % (1000 * 60 * 60)) / (1000 * 60));
    return `${diffHours}h ${diffMinutes}m`;
};
</script>

<template>
    <Head :title="'Overtime Request Details'" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4 space-y-6">
                    <!-- Basic Information Card -->
                    <Card class="border-0 shadow-sm">
                        <CardHeader>
                            <CardTitle class="text-2xl font-bold flex items-center gap-2">
                                <Clock class="h-6 w-6" />
                                Overtime Request Details
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6 pb-8">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">From</Label>
                                    <div class="text-base font-medium">
                                        {{ new Date(props.overtimeRequest.from).toLocaleString('en-US', {
                                            year: 'numeric',
                                            month: 'short',
                                            day: 'numeric',
                                            hour: '2-digit',
                                            minute: '2-digit'
                                        }) }}
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">To</Label>
                                    <div class="text-base font-medium">
                                        {{ new Date(props.overtimeRequest.to).toLocaleString('en-US', {
                                            year: 'numeric',
                                            month: 'short',
                                            day: 'numeric',
                                            hour: '2-digit',
                                            minute: '2-digit'
                                        }) }}
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">Duration</Label>
                                    <div class="text-base font-medium">{{ getDuration() }}</div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">Status</Label>
                                    <Badge
                                        :variant="props.overtimeRequest.status === 'rejected' ? 'destructive' : 'secondary'"
                                        :class="{
                                            'bg-green-100 text-green-800 border-green-200 hover:bg-green-200': props.overtimeRequest.status === 'approved',
                                            'w-fit': true
                                        }"
                                    >
                                        {{ props.overtimeRequest.status.charAt(0).toUpperCase() + props.overtimeRequest.status.slice(1) }}
                                    </Badge>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <Label class="text-sm font-medium text-muted-foreground">{{ t('attendances.Created Date') }}</Label>
                                <div class="text-base">
                                    {{ new Date(props.overtimeRequest.created_at).toLocaleDateString('en-US', {
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric'
                                    }) }}
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Holiday and Weekend Information Card -->
                    <Card class="border-0 shadow-sm">
                        <CardHeader>
                            <CardTitle class="text-xl font-bold flex items-center gap-2">
                                <Calendar class="h-5 w-5" />
                                Period Analysis ({{ props.holidayInfo.total_days }} {{ props.holidayInfo.total_days === 1 ? 'day' : 'days' }})
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6">
                            <!-- Summary Stats -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="text-center p-4 bg-green-50 rounded-lg border border-green-200">
                                    <div class="text-2xl font-bold text-green-700">{{ props.holidayInfo.working_day_count }}</div>
                                    <div class="text-sm text-green-600">Working Days</div>
                                </div>
                                <div class="text-center p-4 bg-blue-50 rounded-lg border border-blue-200">
                                    <div class="text-2xl font-bold text-blue-700">{{ props.holidayInfo.weekend_count }}</div>
                                    <div class="text-sm text-blue-600">Weekend Days</div>
                                </div>
                                <div class="text-center p-4 bg-orange-50 rounded-lg border border-orange-200">
                                    <div class="text-2xl font-bold text-orange-700">{{ props.holidayInfo.holiday_count }}</div>
                                    <div class="text-sm text-orange-600">Public Holidays</div>
                                </div>
                            </div>

                            <!-- Weekends -->
                            <div v-if="props.holidayInfo.weekends.length > 0" class="space-y-3">
                                <div class="flex items-center gap-2">
                                    <AlertCircle class="h-4 w-4 text-blue-600" />
                                    <Label class="font-medium text-blue-700">Weekend Days</Label>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                    <div
                                        v-for="weekend in props.holidayInfo.weekends"
                                        :key="weekend.date"
                                        class="p-3 bg-blue-50 rounded-md border border-blue-200"
                                    >
                                        <div class="font-medium text-blue-800">{{ weekend.day_name }}</div>
                                        <div class="text-sm text-blue-600">{{ weekend.formatted_date }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Public Holidays -->
                            <div v-if="props.holidayInfo.holidays.length > 0" class="space-y-3">
                                <div class="flex items-center gap-2">
                                    <AlertCircle class="h-4 w-4 text-orange-600" />
                                    <Label class="font-medium text-orange-700">Public Holidays</Label>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                    <div
                                        v-for="holiday in props.holidayInfo.holidays"
                                        :key="holiday.date"
                                        class="p-3 bg-orange-50 rounded-md border border-orange-200"
                                    >
                                        <div class="font-medium text-orange-800">{{ holiday.name }}</div>
                                        <div class="text-sm text-orange-600">{{ holiday.formatted_date }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Working Days -->
                            <div v-if="props.holidayInfo.working_days.length > 0" class="space-y-3">
                                <div class="flex items-center gap-2">
                                    <AlertCircle class="h-4 w-4 text-green-600" />
                                    <Label class="font-medium text-green-700">Working Days</Label>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2">
                                    <div
                                        v-for="workday in props.holidayInfo.working_days"
                                        :key="workday.date"
                                        class="p-2 bg-green-50 rounded-sm border border-green-200 text-center"
                                    >
                                        <div class="text-xs text-green-700">{{ workday.formatted_date }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Note if period includes non-working days -->
                            <div v-if="props.holidayInfo.holiday_count > 0 || props.holidayInfo.weekend_count > 0"
                                 class="p-4 bg-amber-50 border border-amber-200 rounded-lg">
                                <div class="flex items-start gap-3">
                                    <AlertCircle class="h-5 w-5 text-amber-600 mt-0.5" />
                                    <div>
                                        <div class="font-medium text-amber-800">Overtime Period Notice</div>
                                        <div class="text-sm text-amber-700 mt-1">
                                            This overtime request includes
                                            <span v-if="props.holidayInfo.weekend_count > 0">
                                                {{ props.holidayInfo.weekend_count }} weekend day{{ props.holidayInfo.weekend_count > 1 ? 's' : '' }}
                                            </span>
                                            <span v-if="props.holidayInfo.weekend_count > 0 && props.holidayInfo.holiday_count > 0"> and </span>
                                            <span v-if="props.holidayInfo.holiday_count > 0">
                                                {{ props.holidayInfo.holiday_count }} public holiday{{ props.holidayInfo.holiday_count > 1 ? 's' : '' }}
                                            </span>
                                            . Please verify if overtime work on these days is authorized.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Fixed buttons area -->
            <div class="shrink-0 border-t bg-background p-4">
                <div class="flex gap-3 max-w-lg mx-auto">
                    <Button
                        v-if="props.overtimeRequest.status !== 'approved'"
                        @click="handleApprove"
                        class="flex-1 bg-green-500"
                        :disabled="form.processing"
                    >
                        <span v-if="form.processing">Processing...</span>
                        <span v-else>{{ t('attendances.Approve') }}</span>
                    </Button>
                    <Button
                        variant="destructive"
                        @click="handleCancel"
                        v-if="props.overtimeRequest.status !== 'rejected'"
                        class="flex-1"
                        :disabled="form.processing"
                    >
                        <span v-if="form.processing">Processing...</span>
                        <span v-else>{{ t('general.Cancel') }}</span>
                    </Button>
                    <Button
                        variant="outline"
                        class="flex-1"
                        @click="handleBackToList"
                        :disabled="form.processing"
                    >
                        {{ t('general.Back To List') }}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
