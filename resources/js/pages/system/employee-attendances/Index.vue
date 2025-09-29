<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h, ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Clock, Coffee, LogOut, UserMinus, History, CalendarX, HandCoins, Sun, ClockArrowUp } from 'lucide-vue-next';
import EmployeeAttendanceActionDialog from '@/components/EmployeeAttendanceActionDialog.vue';
import LeaveRequestDialog from '@/components/LeaveRequestDialog.vue';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
// Project interface
interface Project {
    id: number;
    project_name: string;
    project_code: string;
    budget_amount: string;
    status: string;
    created_at: string;
    updated_at: string;
    deleted_at: string | null;
}

// Employee interface
interface Employee {
    id: number;
    employee_id: string;
    name: string;
    email: string;
    created_at: string;
    hourly: number;
    extra_hourly: number | null;
    position: string;
    department: string;
    user: {
        email: string;
        name: string;
    };
    projects: Project[];
}

// User interface
interface User {
    id: number;
    name: string;
    email: string;
    employee: Employee;
}

// Attendance data interface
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
    breaking_hours: number;
    break_records?: BreakRecord[];
    user: User; // Add user relationship with employee and projects
}

interface BreakRecord {
    id: number;
    attendance_id: number;
    break_start: string;
    break_end: string | null;
}

interface LeaveRequest {
    id: number;
    user_id: string;
    type: string;
    leave_start: string;
    leave_end: string;
    leave_start_hour: string;
    leave_end_hour: string;
    reason: string;
    description: string;
    status: string;
}

interface Props {
    currentAttendance?: Attendance;
    isOnBreak?: boolean;
    canClockIn?: boolean;
    canBreak?: boolean;
    canResume?: boolean;
    canClockOut?: boolean;
    activeLeaveRequest?: LeaveRequest;
    activeOvertimeRequests?: any,
    upcomingOvertimeRequests?: any,
    isInOvertimePeriod?: any,
    currentJSTTime?: any,
}

const props = defineProps<Props>();
const page = usePage();

// Get holiday information from page props
const holidayInfo = computed(() => page.props.holiday as {
    isHoliday: boolean;
    isWeekend: boolean;
    holidayName: string | null;
    holidayPreference: string;
    date: string;
});

// Check if today is a holiday
const isOnHoliday = computed(() => {
    return holidayInfo.value?.isHoliday || false;
});

// State management
const isDialogOpen = ref(false);
const isLeaveDialogOpen = ref(false);
const selectedAction = ref<'clock_in' | 'break' | 'clock_out' | 'leave_temporarily' | null>(null);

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
        dateTime: now.toLocaleString('sv-SE', { timeZone: 'Asia/Tokyo' }) // YYYY-MM-DD HH:MM:SS
    };
};

// Check if user is currently on leave (Japan timezone)
const isOnLeave = computed(() => {
    if (!props.activeLeaveRequest) return false;

    const leave = props.activeLeaveRequest;
    const { date: japanDate, time: japanTime } = getCurrentJSTDateTime();

    if (leave.type === 'day') {
        // Extract date part from leave dates
        const leaveStart = leave.leave_start.split('T')[0];
        const leaveEnd = leave.leave_end.split('T')[0];

        return japanDate >= leaveStart && japanDate <= leaveEnd;
    } else if (leave.type === 'hour') {
        // For hourly leave, check if current JST time falls within leave hours
        const currentTime = japanTime; // Already in HH:MM:SS format

        // Ensure leave times are in HH:MM:SS format
        const startTime = leave.leave_start_hour.includes(':') && leave.leave_start_hour.split(':').length === 2
            ? leave.leave_start_hour + ':00'
            : leave.leave_start_hour;
        const endTime = leave.leave_end_hour.includes(':') && leave.leave_end_hour.split(':').length === 2
            ? leave.leave_end_hour + ':00'
            : leave.leave_end_hour;

        return currentTime >= startTime && currentTime <= endTime;
    }

    return false;
});

// Check if attendance actions should be disabled
const isAttendanceDisabled = computed(() => {
    return isOnLeave.value || isOnHoliday.value;
});

// Form for submission
const form = useForm({
    action: '',
    message: '',
    reports: [] as { project_id: number; hours: number }[]
});

// Leave form for submission
const leaveForm = useForm({
    type: '',
    leave_start: '',
    leave_end: '',
    leave_start_hour: '',
    leave_end_hour: '',
    reason: '',
    description: ''
});

// Action configuration based on current state
const actions = computed(() => [
    {
        id: 'clock_in',
        label: '出勤',
        icon: Clock,
        color: 'bg-green-500 hover:bg-green-600',
        disabled: !props.canClockIn || isAttendanceDisabled.value
    },
    {
        id: 'break',
        label: props.isOnBreak ? '再開' : '休憩',
        icon: Coffee,
        color: props.isOnBreak ? 'bg-amber-500 hover:bg-amber-600' : 'bg-gray-500 hover:bg-gray-600',
        disabled: (!props.canBreak && !props.canResume) || isAttendanceDisabled.value
    },
    {
        id: 'clock_out',
        label: '退勤',
        icon: LogOut,
        color: 'bg-red-500 hover:bg-red-600',
        disabled: !props.canClockOut || isAttendanceDisabled.value
    },
    {
        id: 'leave_temporarily',
        label: '休暇申請',
        icon: UserMinus,
        color: 'bg-blue-500 hover:bg-blue-600',
        disabled: isAttendanceDisabled.value
    }
]);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('attendances.Attendance'),
        href: '/employee-attendances',
    },
];

// Methods
const openActionDialog = (actionId: string) => {
    if (isAttendanceDisabled.value) return; // Prevent action if on leave or holiday

    if (actionId === 'leave_temporarily') {
        isLeaveDialogOpen.value = true;
        return;
    }

    selectedAction.value = actionId as any;
    form.action = actionId;
    form.message = '';
    form.reports = [];
    isDialogOpen.value = true;
};

const handleActionSubmit = async (data: { message?: string; reports?: { project_id: number; hours: number }[] }) => {
    form.message = data.message || '';
    form.reports = data.reports || [];

    console.log('Submitting attendance action:', {
        action: form.action,
        message: form.message,
        reports: form.reports
    });

    form.post('/employee-attendance/action', {
        onSuccess: () => {
            isDialogOpen.value = false;
            selectedAction.value = null;
            form.reset();
        },
        onError: () => {
            // Keep dialog open on error
        },
        onFinish: () => {
            form.clearErrors();
        }
    });
};

const handleLeaveSubmit = async (data: {
    type: string;
    leave_start?: string;
    leave_end?: string;
    leave_start_hour?: string;
    leave_end_hour?: string;
    reason: string;
    description: string;
}) => {
    leaveForm.type = data.type;
    leaveForm.reason = data.reason;
    leaveForm.description = data.description;

    if (data.type === 'day') {
        leaveForm.leave_start = data.leave_start || '';
        leaveForm.leave_end = data.leave_end || '';
        leaveForm.leave_start_hour = '';
        leaveForm.leave_end_hour = '';
    } else {
        leaveForm.leave_start_hour = data.leave_start_hour || '';
        leaveForm.leave_end_hour = data.leave_end_hour || '';
        leaveForm.leave_start = '';
        leaveForm.leave_end = '';
    }

    leaveForm.post('/employee-attendance/leave-request', {
        onSuccess: () => {
            isLeaveDialogOpen.value = false;
            leaveForm.reset();
        },
        onError: () => {
            // Keep dialog open on error
        },
        onFinish: () => {
            leaveForm.clearErrors();
        }
    });
};

const goToAttendanceHistory = () => {
    router.visit('/employee-attendance/history');
};

const goToLeaveRequests = () => {
    router.visit('/employee-attendance/leave-requests');
};

const goToExpenseRequests = () => {
    router.visit('/expenses');
}

const overTimeRequests = () => {
    router.visit('/overtime-requests');
}

const formatTime = (timeString: string | null) => {
    if (!timeString) return 'Not recorded';

    if (timeString.includes(':') && !timeString.includes(' ') && !timeString.includes('T')) {
        // Handle time-only strings (HH:MM or HH:MM:SS) - data is already in JST
        const [hours, minutes] = timeString.split(':');
        const hour24 = parseInt(hours);
        const min = parseInt(minutes);

        // Convert to 12-hour format manually (no Date object needed)
        const hour12 = hour24 === 0 ? 12 : hour24 > 12 ? hour24 - 12 : hour24;
        const ampm = hour24 >= 12 ? 'PM' : 'AM';
        const formattedHour = hour12.toString().padStart(2, '0');
        const formattedMin = min.toString().padStart(2, '0');

        return `${formattedHour}:${formattedMin} ${ampm}`;
    } else {
        // Handle full datetime strings - convert UTC to JST
        const date = new Date(timeString);
        return date.toLocaleTimeString('en-US', {
            timeZone: 'Asia/Tokyo',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    }
};

const formatBreakTime = (minutes: number) => {
    if (minutes === 0) return '0 minutes';

    const hours = Math.floor(minutes / 60);
    const remainingMinutes = minutes % 60;

    if (hours === 0) {
        return `${remainingMinutes} minutes`;
    } else if (remainingMinutes === 0) {
        return `${hours} ${hours === 1 ? 'hour' : 'hours'}`;
    } else {
        return `${hours}h ${remainingMinutes}m`;
    }
};

const formatDate = (dateString: string) => {
    console.log('Formatting date:', dateString);
    if (!dateString) return '';

    // Handle different date string formats
    let date: Date;

    if (dateString.includes('T')) {
        // ISO format with time
        date = new Date(dateString);
    } else {
        // Date only format (YYYY-MM-DD)
        date = new Date(dateString + 'T00:00:00');
    }

    return date.toLocaleDateString('en-US', {
        timeZone: 'Asia/Tokyo',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

// Get today's formatted date
const getTodayFormatted = () => {
    const today = new Date();
    return today.toLocaleDateString('en-US', {
        timeZone: 'Asia/Tokyo',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        weekday: 'long'
    });
};

// Reason labels mapping
const reasonLabels: Record<string, string> = {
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

const getReasonLabel = (reason: string) => {
    return reasonLabels[reason] || reason;
};

// Format time for hour display (Japan timezone)
const formatTimeHour = (timeString: string) => {
    if (!timeString) return '';

    // Get current date in JST
    const today = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Tokyo' }); // YYYY-MM-DD format

    // Ensure timeString is in HH:MM:SS format
    const formattedTime = timeString.includes(':') && timeString.split(':').length === 2
        ? timeString + ':00'
        : timeString;

    // Create datetime string and parse as JST
    const dateTime = new Date(`${today}T${formattedTime}`);

    return dateTime.toLocaleTimeString('en-US', {
        timeZone: 'Asia/Tokyo',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
};

// Generate attendance logs from current attendance data
const attendanceLogs = computed(() => {
    if (!props.currentAttendance) return [];

    const logs = [];

    if (props.currentAttendance.clock_in && props.currentAttendance.clock_in_time) {
        logs.push({
            id: `clock_in_${props.currentAttendance.id}`,
            type: 'clock_in',
            timestamp: props.currentAttendance.clock_in_time,
            message: props.currentAttendance.clock_in_description ?? '',
        });
    }

    if (props.currentAttendance.break_records) {
        props.currentAttendance.break_records.forEach((break_record) => {
            logs.push({
                id: `break_start_${break_record.id}`,
                type: 'break_start',
                timestamp: break_record.break_start,
                message: ''
            });

            if (break_record.break_end) {
                logs.push({
                    id: `break_end_${break_record.id}`,
                    type: 'break_end',
                    timestamp: break_record.break_end,
                    message: ''
                });
            }
        });
    }

    if (props.currentAttendance.clock_out && props.currentAttendance.clock_out_time) {
        logs.push({
            id: `clock_out_${props.currentAttendance.id}`,
            type: 'clock_out',
            timestamp: props.currentAttendance.clock_out_time,
            message: props.currentAttendance.clock_out_description ?? '',
        });
    }

    // Sort by actual time value in JST
    return logs.sort((a, b) => {
        const timeA = new Date(a.timestamp).toLocaleString('sv-SE', { timeZone: 'Asia/Tokyo' });
        const timeB = new Date(b.timestamp).toLocaleString('sv-SE', { timeZone: 'Asia/Tokyo' });
        return timeA.localeCompare(timeB);
    });
});

const getStatusBadgeVariant = (type: string) => {
    switch (type) {
        case 'clock_in':
            return 'default';
        case 'clock_out':
            return 'destructive';
        case 'break_start':
            return 'secondary';
        case 'break_end':
            return 'outline';
        case 'break_ongoing':
            return 'default';
        case 'leave_temporarily':
            return 'secondary';
        default:
            return 'outline';
    }
};

const formatWorkHours = (totalMinutes: number) => {
    if (totalMinutes === 0) return '0:00';

    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    return `${hours}:${minutes.toString().padStart(2, '0')}`;
};

const getActionLabel = (type: string) => {
    switch (type) {
        case 'clock_in':
            return t('attendances.Clock In');
        case 'clock_out':
            return t('attendances.Clock Out');
        case 'break_start':
            return t('attendances.Start Break');
        case 'break_end':
            return t('attendances.End Break');
        case 'break_ongoing':
            return t('attendances.On Break');
        case 'leave_temporarily':
            return 'Temporarily Away';
        default:
            return type;
    }
};

// Debug info for current attendance data
const debugAttendanceData = computed(() => {
    if (!props.currentAttendance) return null;

    return {
        hasUser: !!props.currentAttendance.user,
        hasEmployee: !!props.currentAttendance.user?.employee,
        hasProjects: !!props.currentAttendance.user?.employee?.projects,
        projectCount: props.currentAttendance.user?.employee?.projects?.length || 0,
        projects: props.currentAttendance.user?.employee?.projects || []
    };
});
</script>

<template>
    <Head :title="t('attendances.Attendance')" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <div class="flex-1 flex flex-col min-h-0 relative">
            <!-- Holiday Overlay -->
            <div
                v-if="isOnHoliday"
                class="absolute inset-0 bg-black/50 backdrop-blur-sm z-40 flex items-center justify-center"
            >
                <div class="bg-white rounded-lg p-8 max-w-md mx-4 shadow-2xl">
                    <div class="text-center">
                        <Sun class="h-16 w-16 text-yellow-500 mx-auto mb-4" />
                        <h2 class="text-2xl font-bold text-gray-900 mb-2">Today is a Holiday</h2>
                        <p class="text-gray-600 mb-4">
                            Today is
                            <span class="font-semibold">{{ getTodayFormatted() }}</span>
                        </p>
                        <div class="bg-yellow-50 p-4 rounded-lg">
                            <p class="text-sm text-yellow-800">
                                <span class="font-medium">Holiday:</span>
                                {{ holidayInfo.holidayName || 'Holiday' }}
                            </p>
                            <p class="text-sm text-yellow-800 mt-1">
                                <span class="font-medium">Calendar:</span>
                                {{ holidayInfo.holidayPreference === 'mm' ? 'Myanmar' : 'Japan' }}
                            </p>
                        </div>
                        <p class="text-sm text-gray-500 mt-4">
                            Enjoy your day off! Attendance actions are disabled during holidays.
                        </p>
                        <p class="text-sm font-medium text-blue-600 mt-2">
                            Come back soon! 🌟
                        </p>
                    </div>
                </div>
            </div>

            <!-- Leave Overlay -->
            <div
                v-else-if="isOnLeave"
                class="absolute inset-0 bg-black/50 backdrop-blur-sm z-40 flex items-center justify-center"
            >
                <div class="bg-white rounded-lg p-8 max-w-md mx-4 shadow-2xl">
                    <div class="text-center">
                        <CalendarX class="h-16 w-16 text-blue-500 mx-auto mb-4" />
                        <h2 class="text-2xl font-bold text-gray-900 mb-2">You are on Leave</h2>
                        <p class="text-gray-600 mb-4">
                            You are currently on leave from
                            <span class="font-semibold">{{ formatDate(activeLeaveRequest!.leave_start) }}</span>
                            to
                            <span class="font-semibold">{{ formatDate(activeLeaveRequest!.leave_end) }}</span>
                        </p>
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <p class="text-sm text-blue-800">
                                <span class="font-medium">{{ t('attendances.Reason') }}:</span> {{ getReasonLabel(activeLeaveRequest!.reason) }}
                            </p>
                            <p class="text-sm text-blue-800 mt-1" v-if="activeLeaveRequest!.description">
                                <span class="font-medium">{{ t('attendances.Description') }}:</span> {{ activeLeaveRequest!.description }}
                            </p>
                        </div>
                        <p class="text-sm text-gray-500 mt-4">
                            Attendance actions are disabled during your leave period.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto overflow-y-auto custom-scrollbar">
                <!-- Error Alert -->
                <Alert v-if="$page.props.errors?.action || $page.props.errors?.message || $page.props.errors?.clock_in || $page.props.errors?.break || $page.props.errors?.clock_out || $page.props.errors?.leave" variant="destructive">
                    <AlertDescription>
                        {{ $page.props.errors.action || $page.props.errors.message || $page.props.errors.clock_in || $page.props.errors.break || $page.props.errors.clock_out || $page.props.errors.leave }}
                    </AlertDescription>
                </Alert>

                <!-- Header with History Button -->
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-2xl font-semibold">{{t('attendances.Attendance')}}</h1>
                        <p class="text-muted-foreground">{{ t('attendances.Please record your attendance for today') }}</p>
                    </div>
                    <div class="flex gap-2">
                          <Button
                            variant="outline"
                            @click="overTimeRequests"
                            class="gap-2"
                            :disabled="isAttendanceDisabled"
                        >
                            <ClockArrowUp class="h-4 w-4" />
                            {{ t('attendances.requestot') }}
                        </Button>
                        <Button
                            variant="outline"
                            @click="goToExpenseRequests"
                            class="gap-2"
                            :disabled="isAttendanceDisabled"
                        >
                            <HandCoins class="h-4 w-4" />
                            {{ t('attendances.Expense Requests') }}
                        </Button>
                        <Button
                            variant="outline"
                            @click="goToLeaveRequests"
                            class="gap-2"
                            :disabled="isAttendanceDisabled"
                        >
                            <UserMinus class="h-4 w-4" />
                            {{ t('attendances.Leave Requests') }}
                        </Button>
                        <Button
                            variant="outline"
                            @click="goToAttendanceHistory"
                            class="gap-2"
                            :disabled="isAttendanceDisabled"
                        >
                            <History class="h-4 w-4" />
                            {{ t('attendances.Attendance History') }}
                        </Button>
                    </div>
                </div>

                <!-- Current Status Card -->
                <Card v-if="currentAttendance" class="shadow-none" :class="{ 'opacity-50': isAttendanceDisabled }">
                    <CardHeader>
                        <CardTitle>{{ t('attendances.today_attendance_text') }}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                            <div>
                                <span class="text-muted-foreground">{{ t('attendances.Clock In') }}:</span>
                                <p class="font-medium">
                                    {{ formatTime(currentAttendance.clock_in_time) }}
                                </p>
                            </div>
                            <div>
                                <span class="text-muted-foreground">{{ t('attendances.Clock Out') }}:</span>
                                <p class="font-medium">
                                    {{ formatTime(currentAttendance.clock_out_time) }}
                                </p>
                            </div>
                            <div>
                                <span class="text-muted-foreground">{{ t('attendances.Working Hours') }}:</span>
                                <p class="font-medium">{{ formatWorkHours(currentAttendance.total_hours) }}</p>
                            </div>
                            <div>
                                <span class="text-muted-foreground">{{ t('attendances.Break Time') }}:</span>
                                <p>
                                    {{ formatWorkHours(currentAttendance.breaking_hours || 0) }}
                                    ({{ currentAttendance.total_breaks }} time{{ currentAttendance.total_breaks !== 1 ? 's' : '' }})
                                </p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-muted-foreground">{{ t('attendances.Current Status') }}:</span>
                            <Badge
                                v-if="!isAttendanceDisabled"
                                :variant="currentAttendance.status === 'work' ? 'default' :
                                         currentAttendance.status === 'break' ? 'secondary' :
                                         'destructive'"
                                class="ml-2"
                            >
                                {{ currentAttendance.status === 'work' ? t('attendances.Working') :
                                   currentAttendance.status === 'break' ? t('attendances.On Break') :
                                   currentAttendance.status === 'off' ? t('attendances.Clocked Out') :
                                   'Not Started' }}
                            </Badge>
                            <Badge v-else-if="isOnLeave" variant="outline" class="ml-2 bg-blue-100 text-blue-800 border-blue-300">
                                {{ t('attendances.On Leave') }}
                            </Badge>
                            <Badge v-else-if="isOnHoliday" variant="outline" class="ml-2 bg-yellow-100 text-yellow-800 border-yellow-300">
                                Holiday
                            </Badge>
                        </div>
                    </CardContent>
                </Card>

                <!-- Action Buttons -->
                <Card class="shadow-none" :class="{ 'opacity-50': isAttendanceDisabled }">
                    <CardHeader>
                        <CardTitle>{{ t('attendances.Attendance Actions') }}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="flex justify-center gap-6">
                            <div
                                v-for="action in actions"
                                :key="action.id"
                                class="flex flex-col items-center gap-2"
                            >
                                <Button
                                    :disabled="action.disabled || form.processing"
                                    @click="openActionDialog(action.id)"
                                    :class="[
                                        'w-20 h-20 rounded-full p-0 text-white transition-all duration-200',
                                        action.color,
                                        action.disabled || form.processing ? 'opacity-50 cursor-not-allowed' : 'shadow-lg hover:shadow-xl'
                                    ]"
                                >
                                    <component :is="action.icon" class="h-8 w-8" />
                                </Button>
                                <span class="text-sm font-medium text-center">
                                    {{ action.label }}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Attendance Logs -->
                <Card class="shadow-none" :class="{ 'opacity-50': isAttendanceDisabled }">
                    <CardHeader>
                        <CardTitle>{{ t('attendances.today_attendance_log') }}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div v-if="attendanceLogs.length > 0" class="space-y-3">
                            <div
                                v-for="log in attendanceLogs"
                                :key="log.id"
                                class="flex items-start gap-3 p-3 rounded-lg"
                            >
                               <Badge
                                    :variant="log.type === 'clock_in' ? 'default' : getStatusBadgeVariant(log.type)"
                                    :class="[
                                        'shrink-0',
                                        log.type === 'clock_in' ? 'bg-green-500 text-white border-green-500 hover:bg-green-600' : ''
                                    ]"
                                >
                                    {{ getActionLabel(log.type) }}
                                </Badge>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 text-sm text-muted-foreground mb-1">
                                        <Clock class="h-3 w-3" />
                                        <span class="font-medium">{{ formatTime(log.timestamp) }}</span>
                                    </div>
                                    <p class="text-sm text-gray-700 break-words whitespace-pre-wrap leading-relaxed">
                                        {{ log.message }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-8 text-muted-foreground">
                            <span v-if="isOnLeave">No attendance records - You are on leave</span>
                            <span v-else-if="isOnHoliday">No attendance records - Today is a holiday</span>
                            <span v-else>{{ t('attendances.No attendance records yet') }}</span>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Action Dialog -->
        <EmployeeAttendanceActionDialog
            v-model:open="isDialogOpen"
            :action="selectedAction"
            :loading="form.processing"
            :is-on-break="isOnBreak"
            :attendance="currentAttendance"
            :is-in-overtime-period="isInOvertimePeriod"
            :active-overtime-requests="activeOvertimeRequests"
            @submit="handleActionSubmit"
        />

        <!-- Leave Request Dialog -->
        <LeaveRequestDialog
            v-model:open="isLeaveDialogOpen"
            :loading="leaveForm.processing"
            :errors="leaveForm.errors"
            @submit="handleLeaveSubmit"
        />
    </AppLayout>
</template>
