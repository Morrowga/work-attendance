<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Calendar, UserMinus, AlertCircle, Clock } from 'lucide-vue-next';
import { useTranslation } from '@/composables/useTranslation';

interface Props {
    open: boolean;
    loading?: boolean;
    errors?: any;
}

interface Emits {
    (e: 'update:open', value: boolean): void;
    (e: 'submit', data: {
        type: string;
        leave_start?: string;
        leave_end?: string;
        leave_start_hour?: string;
        leave_end_hour?: string;
        reason: string;
        description: string;
    }): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

// Local state
const leaveType = ref('day'); // 'day' or 'hour'
const startDate = ref('');
const endDate = ref('');
const startHour = ref('');
const endHour = ref('');
const reason = ref('');
const description = ref('');
const { t } = useTranslation();

// ===== JST TIME HANDLING =====

// Helper function to get current JST date/time
const getCurrentJSTDateTime = () => {
    const now = new Date();
    return {
        date: now.toLocaleDateString('en-CA', { timeZone: 'Asia/Tokyo' }), // YYYY-MM-DD
        time: now.toLocaleTimeString('en-GB', {
            timeZone: 'Asia/Tokyo',
            hour12: false
        }), // HH:MM:SS
        timeFormatted: now.toLocaleTimeString('en-US', {
            timeZone: 'Asia/Tokyo',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        }),
        dateFormatted: now.toLocaleDateString('en-US', {
            timeZone: 'Asia/Tokyo',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            weekday: 'long'
        }),
        dateShort: now.toLocaleDateString('en-US', {
            timeZone: 'Asia/Tokyo',
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        })
    };
};

// Real-time JST time display
const currentJSTTime = ref(getCurrentJSTDateTime());

const updateCurrentTime = () => {
    currentJSTTime.value = getCurrentJSTDateTime();
};

// Update time every second when dialog is open
let timeInterval: number | null = null;

watch(() => props.open, (newValue) => {
    if (newValue) {
        // Start real-time updates when dialog opens
        updateCurrentTime();
        timeInterval = setInterval(updateCurrentTime, 1000) as number;
    } else {
        // Stop updates when dialog closes
        if (timeInterval) {
            clearInterval(timeInterval);
            timeInterval = null;
        }
        resetForm();
    }
});

// Cleanup on unmount
onUnmounted(() => {
    if (timeInterval) {
        clearInterval(timeInterval);
    }
});

// Leave type options
const leaveTypes = [
    { value: 'day', label: 'Full Day Leave' },
    { value: 'hour', label: 'Hourly Leave' }
];

// Leave reason options
const leaveReasons = [
    { value: 'sick_leave', label: t('attendances.Sick Leave'), },
    { value: 'annual_leave', label: t('attendances.Annual Leave') },
    { value: 'personal_leave', label: t('attendances.Personal Leave') },
    { value: 'emergency_leave', label: t('attendances.Emergency Leave') },
    { value: 'maternity_leave', label: t('attendances.Maternity Leave') },
    { value: 'paternity_leave', label: t('attendances.Paternity Leave') },
    { value: 'bereavement_leave', label: t('attendances.Bereavement Leave') },
    { value: 'compensatory_leave', label: t('attendances.Compensatory Leave') },
    { value: 'other', label: t('attendances.Other') }
];

// Get minimum date (today in Japan timezone)
const minDate = computed(() => {
    return currentJSTTime.value.date;
});

// Get current time in Japan timezone for time inputs
const getCurrentJapanTime = () => {
    return currentJSTTime.value.time.slice(0, 5); // HH:MM format
};

// Calculate total leave days (for day leave)
const totalLeaveDays = computed(() => {
    if (leaveType.value !== 'day' || !startDate.value || !endDate.value) return 0;

    const start = new Date(startDate.value + 'T00:00:00');
    const end = new Date(endDate.value + 'T00:00:00');

    if (start > end) return 0;

    const timeDiff = end.getTime() - start.getTime();
    const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;

    return daysDiff;
});

// Calculate total leave hours (for hour leave) - Enhanced JST version
const totalLeaveHours = computed(() => {
    if (leaveType.value !== 'hour' || !startHour.value || !endHour.value) return '0';

    const startMinutes = timeToMinutes(startHour.value);
    const endMinutes = timeToMinutes(endHour.value);

    if (startMinutes >= endMinutes) return '0';

    const totalMinutes = endMinutes - startMinutes;
    return (totalMinutes / 60).toFixed(1); // Return hours with 1 decimal place
});

// Form validation
const isValid = computed(() => {
    const baseValid = reason.value && description.value.trim().length >= 30;

    if (leaveType.value === 'day') {
        return baseValid &&
               startDate.value &&
               endDate.value &&
               new Date(startDate.value) <= new Date(endDate.value);
    } else {
        if (!baseValid || !startHour.value || !endHour.value) return false;

        // Convert times to minutes for comparison
        const startMinutes = timeToMinutes(startHour.value);
        const endMinutes = timeToMinutes(endHour.value);

        return startMinutes < endMinutes;
    }
});

// Helper function to convert HH:MM to total minutes
const timeToMinutes = (timeString: string) => {
    const [hours, minutes] = timeString.split(':').map(Number);
    return hours * 60 + minutes;
};

// Helper function to get error message for a field
const getError = (field: string) => {
    return props.errors?.[field]?.[0] || '';
};

// Helper function to check if field has error
const hasError = (field: string) => {
    return !!(props.errors?.[field]?.length);
};

// Watch for start date changes to update minimum end date
const minEndDate = computed(() => {
    return startDate.value || minDate.value;
});

// Watch leave type changes to reset form fields
watch(leaveType, (newType) => {
    startDate.value = '';
    endDate.value = '';

    // Set default times to current Japan time for hourly leave
    if (newType === 'hour') {
        const currentJapanTime = getCurrentJapanTime();
        startHour.value = currentJapanTime;

        // Set end time to 1 hour later
        const [hours, minutes] = currentJapanTime.split(':').map(Number);
        const endTime = new Date();
        endTime.setHours(hours + 1, minutes);
        const endHours = endTime.getHours().toString().padStart(2, '0');
        const endMinutes = endTime.getMinutes().toString().padStart(2, '0');
        endHour.value = `${endHours}:${endMinutes}`;
    } else {
        startHour.value = '';
        endHour.value = '';
    }
});

// Methods
const resetForm = () => {
    leaveType.value = 'day';
    startDate.value = '';
    endDate.value = '';
    startHour.value = '';
    endHour.value = '';
    reason.value = '';
    description.value = '';
};

const handleSubmit = () => {
    if (!isValid.value || props.loading) return;

    const submitData: any = {
        type: leaveType.value,
        reason: reason.value,
        description: description.value.trim()
    };

    if (leaveType.value === 'day') {
        submitData.leave_start = startDate.value;
        submitData.leave_end = endDate.value;
    } else {
        submitData.leave_start_hour = startHour.value;
        submitData.leave_end_hour = endHour.value;
    }

    emit('submit', submitData);
};

const handleCancel = () => {
    emit('update:open', false);
};

// Enhanced format date for display with JST context
const formatDate = (dateString: string) => {
    if (!dateString) return '';

    const date = new Date(dateString + 'T00:00:00');
    return date.toLocaleDateString('en-US', {
        timeZone: 'Asia/Tokyo',
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

// Enhanced format hour for display with JST context
const formatHour = (hourString: string) => {
    if (!hourString) return '';

    // hourString is in HH:MM format from time input
    const [hours, minutes] = hourString.split(':');
    const date = new Date();
    date.setHours(parseInt(hours), parseInt(minutes));

    return date.toLocaleTimeString('en-US', {
        timeZone: 'Asia/Tokyo',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
};

// Get weekend indicator for dates
const isWeekend = (dateString: string) => {
    if (!dateString) return false;
    const date = new Date(dateString + 'T00:00:00');
    const dayOfWeek = date.getUTCDay();
    return dayOfWeek === 0 || dayOfWeek === 6; // Sunday or Saturday
};

// Calculate business days (excluding weekends)
const businessDays = computed(() => {
    if (leaveType.value !== 'day' || !startDate.value || !endDate.value || totalLeaveDays.value === 0) return 0;

    let businessDayCount = 0;
    const start = new Date(startDate.value + 'T00:00:00');
    const end = new Date(endDate.value + 'T00:00:00');

    for (let date = new Date(start); date <= end; date.setDate(date.getDate() + 1)) {
        const dayOfWeek = date.getUTCDay();
        if (dayOfWeek !== 0 && dayOfWeek !== 6) { // Not Sunday (0) or Saturday (6)
            businessDayCount++;
        }
    }

    return businessDayCount;
});
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <div class="flex items-center gap-3 mb-2">
                    <div class="p-2 rounded-lg bg-gray-100 text-blue-600">
                        <UserMinus class="h-5 w-5" />
                    </div>
                    <DialogTitle class="text-lg">
                        {{ t('attendances.Request Leave') }}
                    </DialogTitle>
                </div>
                <DialogDescription>
                    {{ t('attendances.leave_request_text') }}
                </DialogDescription>
            </DialogHeader>

            <!-- Enhanced JST Time Display -->
            <div class="bg-blue-50 border border-blue-200 p-3 rounded-lg">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Clock class="h-4 w-4 text-blue-600" />
                        <span class="text-sm font-medium text-blue-800">{{t('attendances.Current')}}</span>
                    </div>
                    <div class="text-right">
                        <div class="font-mono font-bold text-blue-700">
                            {{ currentJSTTime.timeFormatted }}
                        </div>
                        <div class="text-xs text-blue-600">
                            {{ currentJSTTime.dateShort }}
                        </div>
                    </div>
                </div>
                <div class="mt-2 flex items-center justify-between text-xs">
                    <span class="text-blue-600 bg-blue-100 px-2 py-1 rounded-full">
                        {{ t('attendances.Japan Standard Time') }} (UTC+9)
                    </span>
                    <span class="text-blue-700">
                        {{ t('attendances.All dates and times use JST') }}
                    </span>
                </div>
            </div>

            <div class="space-y-4 py-4">
                <!-- General Error Alert -->
                <Alert v-if="props.errors && Object.keys(props.errors).length > 0" variant="destructive">
                    <AlertCircle class="h-4 w-4" />
                    <AlertDescription>
                        Please fix the following errors before submitting:
                    </AlertDescription>
                </Alert>

                <!-- Leave Type and Reason Selection - Side by Side -->
                <div class="grid grid-cols-2 gap-4">
                    <!-- Leave Type Selection -->
                    <div class="space-y-2">
                        <Label for="leave_type">
                            {{ t('attendances.Leave Type') }} <span class="text-red-500">*</span>
                        </Label>
                        <Select v-model="leaveType" class="w-full">
                            <SelectTrigger class="w-full" :class="{ 'border-red-500': hasError('type') }">
                                <SelectValue placeholder="Select leave type" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="type in leaveTypes"
                                    :key="type.value"
                                    :value="type.value"
                                >
                                    {{ type.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="hasError('type')" class="text-sm text-red-500">{{ getError('type') }}</p>
                    </div>

                    <!-- Reason Selection -->
                    <div class="space-y-2">
                        <Label for="reason">
                            {{t('attendances.Reason')}} <span class="text-red-500">*</span>
                        </Label>
                        <Select v-model="reason" class="w-full">
                            <SelectTrigger class="w-full" :class="{ 'border-red-500': hasError('reason') }">
                                <SelectValue placeholder="Select leave reason" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in leaveReasons"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="hasError('reason')" class="text-sm text-red-500">{{ getError('reason') }}</p>
                    </div>
                </div>

                <!-- Day Leave - Date Range -->
                <div v-if="leaveType === 'day'" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="start_date">
                                {{ t('attendances.Start Date') }} (JST) <span class="text-red-500">*</span>
                            </Label>
                            <Input
                                id="start_date"
                                type="date"
                                v-model="startDate"
                                :min="minDate"
                                :class="{ 'border-red-500': hasError('leave_start') }"
                                class="w-full"
                            />
                            <p v-if="hasError('leave_start')" class="text-sm text-red-500">{{ getError('leave_start') }}</p>
                            <p v-else-if="startDate && isWeekend(startDate)" class="text-xs text-amber-600">
                                📅 Weekend selected
                            </p>
                        </div>
                        <div class="space-y-2">
                            <Label for="end_date">
                                {{ t('attendances.End Date') }} (JST) <span class="text-red-500">*</span>
                            </Label>
                            <Input
                                id="end_date"
                                type="date"
                                v-model="endDate"
                                :min="minEndDate"
                                :class="{ 'border-red-500': hasError('leave_end') }"
                                class="w-full"
                            />
                            <p v-if="hasError('leave_end')" class="text-sm text-red-500">{{ getError('leave_end') }}</p>
                            <p v-else-if="endDate && isWeekend(endDate)" class="text-xs text-amber-600">
                                📅 Weekend selected
                            </p>
                        </div>
                    </div>

                    <!-- Enhanced Total Days Display -->
                    <div v-if="startDate && endDate && !hasError('leave_start') && !hasError('leave_end')" class="bg-green-50 border border-green-200 p-3 rounded-lg">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 text-green-800">
                                    <Calendar class="h-4 w-4" />
                                    <span class="font-medium">
                                        Total Leave: {{ totalLeaveDays }} {{ totalLeaveDays === 1 ? 'day' : 'days' }}
                                    </span>
                                </div>
                                <div class="text-sm text-green-700">
                                    Business days: {{ businessDays }}
                                </div>
                            </div>
                            <div class="text-green-600 text-xs">
                                From {{ formatDate(startDate) }} to {{ formatDate(endDate) }} (JST)
                            </div>
                        </div>
                    </div>

                    <!-- Frontend Validation Error for Day Leave -->
                    <div v-if="startDate && endDate && new Date(startDate) > new Date(endDate) && !hasError('leave_start') && !hasError('leave_end')"
                         class="text-sm text-red-500 bg-red-50 p-2 rounded border border-red-200">
                        End date must be after or same as start date
                    </div>
                </div>

                <!-- Hour Leave - Time Range -->
                <div v-if="leaveType === 'hour'" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="start_hour">
                                {{ t('attendances.Start') }} (JST) <span class="text-red-500">*</span>
                            </Label>
                            <Input
                                id="start_hour"
                                type="time"
                                v-model="startHour"
                                :class="{ 'border-red-500': hasError('leave_start_hour') }"
                                class="w-full"
                            />
                            <p v-if="hasError('leave_start_hour')" class="text-sm text-red-500">{{ getError('leave_start_hour') }}</p>
                            <!-- <p v-else-if="startHour" class="text-xs text-blue-600">
                                ⏰ {{ formatHour(startHour) }} JST
                            </p> -->
                        </div>
                        <div class="space-y-2">
                            <Label for="end_hour">
                                {{ t('attendances.End') }} (JST) <span class="text-red-500">*</span>
                            </Label>
                            <Input
                                id="end_hour"
                                type="time"
                                v-model="endHour"
                                :class="{ 'border-red-500': hasError('leave_end_hour') }"
                                class="w-full"
                            />
                            <p v-if="hasError('leave_end_hour')" class="text-sm text-red-500">{{ getError('leave_end_hour') }}</p>
                            <!-- <p v-else-if="endHour" class="text-xs text-blue-600">
                                ⏰ {{ formatHour(endHour) }} JST
                            </p> -->
                        </div>
                    </div>

                    <!-- Enhanced Total Hours Display -->
                    <div v-if="startHour && endHour && !hasError('leave_start_hour') && !hasError('leave_end_hour')" class="bg-amber-50 border border-amber-200 p-3 rounded-lg">
                        <div class="flex items-center gap-2 text-amber-800">
                            <Clock class="h-4 w-4" />
                            <span class="font-medium">
                                Duration: {{ totalLeaveHours }} {{ parseFloat(totalLeaveHours) === 1 ? 'hour' : 'hours' }}
                            </span>
                        </div>
                        <div class="mt-1 text-amber-600 text-xs">
                            From {{ formatHour(startHour) }} to {{ formatHour(endHour) }} (JST)
                        </div>
                        <div class="mt-1 text-amber-700 text-xs">
                            📅 Today: {{ currentJSTTime.dateShort }}
                        </div>
                    </div>

                    <!-- Frontend Validation Error for Hour Leave -->
                    <div v-if="startHour && endHour && timeToMinutes(startHour) >= timeToMinutes(endHour) && !hasError('leave_start_hour') && !hasError('leave_end_hour')"
                         class="text-sm text-red-500 bg-red-50 p-2 rounded border border-red-200">
                        End time must be after start time
                    </div>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="description">
                        {{ t('attendances.Description') }} <span class="text-red-500">*</span>
                        <span class="text-sm text-gray-500 ml-2">
                            ({{ description.length }}/30 minimum)
                        </span>
                    </Label>
                    <Textarea
                        id="description"
                        v-model="description"
                        placeholder="Please provide detailed reason for your leave request..."
                        rows="4"
                        :class="{
                            'border-red-500': hasError('description') || (description.length > 0 && description.length < 30),
                            'border-green-500': description.length >= 30
                        }"
                        class="resize-none"
                    />
                    <p v-if="hasError('description')" class="text-sm text-red-500">{{ getError('description') }}</p>
                    <div v-else class="flex justify-between text-xs">
                        <span class="text-gray-500">
                            {{ t('attendances.Provide additional details about your leave request') }}
                        </span>
                        <span :class="description.length >= 30 ? 'text-green-600' : 'text-gray-400'">
                            {{ description.length >= 30 ? '✓ Valid length' : 'Minimum 30 characters' }}
                        </span>
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button
                    variant="outline"
                    @click="handleCancel"
                    :disabled="loading"
                >
                    {{ t('general.Cancel') }}
                </Button>
                <Button
                    @click="handleSubmit"
                    :disabled="!isValid || loading"
                    class="bg-blue-600 hover:bg-blue-700"
                >
                    <span v-if="loading">Submitting...</span>
                    <span v-else>{{ t('attendances.Submit Leave Request') }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
