<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger
} from '@/components/ui/popover';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Clock, Coffee, LogOut, UserMinus, Plus, Minus, Check, ChevronsUpDown, AlertTriangle } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { useTranslation } from '@/composables/useTranslation';

interface BreakRecord {
    break_start: string;
    break_end: string | null;
}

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

interface Attendance {
    id: number;
    clock_in_time?: string | null;
    breaking_hours?: number;
    break_records?: BreakRecord[];
    user: {
        employee: {
            projects: Project[];
        };
    };
}

interface ReportEntry {
    project_id: number | null;
    hours: string;
    tempId: number;
}

interface OvertimeRequest {
    id: number;
    from: string;
    to: string;
    reason: string;
    status: string;
}

interface Props {
    open: boolean;
    action: 'clock_in' | 'break' | 'clock_out' | 'leave_temporarily' | null;
    loading?: boolean;
    isOnBreak?: boolean;
    attendance?: Attendance;
    isInOvertimePeriod?: boolean;
    activeOvertimeRequests?: OvertimeRequest[];
}

interface Emits {
    (e: 'update:open', value: boolean): void;
    (e: 'submit', data: { message?: string; reports?: { project_id: number; hours: string }[] }): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();
const { t } = useTranslation();

// Local state
const message = ref('');
const reports = ref<ReportEntry[]>([]);
const nextTempId = ref(1);

// Project selection state for each report entry
const openProjectSelectors = ref<{ [key: number]: boolean }>({});
const projectSearchValues = ref<{ [key: number]: string }>({});

// ===== OVERTIME CHECKING =====
const isClockOutBlockedByOvertime = computed(() => {
    return props.action === 'clock_out' && props.isInOvertimePeriod;
});

const overtimeWarningMessage = computed(() => {
    if (!isClockOutBlockedByOvertime.value || !props.activeOvertimeRequests?.length) {
        return '';
    }

    const activeRequest = props.activeOvertimeRequests[0];
    const fromTime = new Date(activeRequest.from).toLocaleTimeString('en-US', {
        timeZone: 'Asia/Tokyo',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
    const toTime = new Date(activeRequest.to).toLocaleTimeString('en-US', {
        timeZone: 'Asia/Tokyo',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });

    return `You are currently in an approved overtime period (${fromTime} - ${toTime}). You cannot clock out until the overtime period ends.`;
});

// ===== TIME FORMAT HELPER FUNCTIONS =====
// const decimalHoursToTime = (decimalHours: number): string => {
//     const hours = Math.floor(decimalHours);
//     const minutes = Math.round((decimalHours - hours) * 60);
//     return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;
// };

const timeToDecimalHours = (timeString: string): number => {
    if (!timeString || !timeString.includes(':')) return 0;
    const [hours, minutes] = timeString.split(':').map(Number);
    return hours + (minutes / 60);
};

const isValidTimeFormat = (timeString: string): boolean => {
    if (!timeString) return false;
    const timeRegex = /^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/;
    return timeRegex.test(timeString);
};

// ===== JST TIME HANDLING =====
const getCurrentJSTDateTime = () => {
    const now = new Date();
    return {
        date: now.toLocaleDateString('en-CA', { timeZone: 'Asia/Tokyo' }),
        time: now.toLocaleTimeString('en-GB', {
            timeZone: 'Asia/Tokyo',
            hour12: false
        }),
        timeFormatted: now.toLocaleTimeString('en-US', {
            timeZone: 'Asia/Tokyo',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        }),
        dateTime: now.toLocaleString('en-US', {
            timeZone: 'Asia/Tokyo',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        }),
        dateTimeShort: now.toLocaleString('en-US', {
            timeZone: 'Asia/Tokyo',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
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
        updateCurrentTime();
        timeInterval = setInterval(updateCurrentTime, 1000) as number;

        if (props.action === 'clock_out' && reports.value.length === 0) {
            console.log('Initializing first report entry for clock_out');
            addReportEntry();
        }
    } else {
        if (timeInterval) {
            clearInterval(timeInterval);
            timeInterval = null;
        }
        console.log('Resetting dialog state');
        message.value = '';
        reports.value = [];
        nextTempId.value = 1;
        openProjectSelectors.value = {};
        projectSearchValues.value = {};
    }
});

onUnmounted(() => {
    if (timeInterval) {
        clearInterval(timeInterval);
    }
});

// Report management functions
const addReportEntry = () => {
    console.log('Adding new report entry');
    reports.value.push({
        project_id: null,
        hours: '',
        tempId: nextTempId.value++
    });
    console.log('Current reports:', reports.value);
};

const removeReportEntry = (tempId: number) => {
    console.log('Removing report entry:', tempId);
    const index = reports.value.findIndex(r => r.tempId === tempId);
    if (index > -1) {
        reports.value.splice(index, 1);
        delete openProjectSelectors.value[tempId];
        delete projectSearchValues.value[tempId];
        console.log('Remaining reports:', reports.value.length);
    }
};

const getAvailableProjectsForEntry = (currentTempId: number) => {
    const projects = props.attendance?.user?.employee?.projects;
    if (!projects) return [];

    const selectedProjectIds = reports.value
        .filter(r => r.tempId !== currentTempId && r.project_id !== null)
        .map(r => r.project_id);

    return projects.filter(project => !selectedProjectIds.includes(project.id));
};

const getFilteredProjects = (tempId: number) => {
    const availableProjects = getAvailableProjectsForEntry(tempId);
    const searchTerm = projectSearchValues.value[tempId]?.toLowerCase() || '';

    if (!searchTerm) return availableProjects;

    return availableProjects.filter(project =>
        project.project_name.toLowerCase().includes(searchTerm) ||
        project.project_code.toLowerCase().includes(searchTerm)
    );
};

const selectProjectForEntry = (tempId: number, project: Project) => {
    console.log('Selecting project for entry:', tempId, project.project_name);
    const reportIndex = reports.value.findIndex(r => r.tempId === tempId);
    if (reportIndex > -1) {
        reports.value[reportIndex].project_id = project.id;
        openProjectSelectors.value[tempId] = false;
        projectSearchValues.value[tempId] = '';
        console.log('Updated report:', reports.value[reportIndex]);
    }
};

// const formatTime = (timeString: string | null) => {
//     if (!timeString) return 'Not recorded';

//     if (timeString.includes(':') && !timeString.includes(' ') && !timeString.includes('T')) {
//         const [hours, minutes] = timeString.split(':');
//         const hour24 = parseInt(hours);
//         const min = parseInt(minutes);

//         const hour12 = hour24 === 0 ? 12 : hour24 > 12 ? hour24 - 12 : hour24;
//         const ampm = hour24 >= 12 ? 'PM' : 'AM';
//         const formattedHour = hour12.toString().padStart(2, '0');
//         const formattedMin = min.toString().padStart(2, '0');

//         return `${formattedHour}:${formattedMin} ${ampm}`;
//     } else {
//         const date = new Date(timeString);
//         return date.toLocaleTimeString('en-US', {
//             timeZone: 'Asia/Tokyo',
//             hour: '2-digit',
//             minute: '2-digit',
//             hour12: true
//         });
//     }
// };

// const calculateTotalBreakHours = (breakRecords: BreakRecord[]): number => {
//     if (!breakRecords || breakRecords.length === 0) return 0;

//     let totalBreakMinutes = 0;

//     breakRecords.forEach(record => {
//         if (record.break_start && record.break_end) {
//             const parseTimeInJST = (timeStr: string): number => {
//                 if (timeStr.includes(':') && !timeStr.includes(' ') && !timeStr.includes('T')) {
//                     const [hours, minutes, seconds] = timeStr.split(':').map(Number);
//                     return (hours * 3600) + (minutes * 60) + (seconds || 0);
//                 } else {
//                     const date = new Date(timeStr);
//                     const jstTimeString = date.toLocaleTimeString('en-GB', {
//                         timeZone: 'Asia/Tokyo',
//                         hour12: false
//                     });
//                     const [hours, minutes, seconds] = jstTimeString.split(':').map(Number);
//                     return (hours * 3600) + (minutes * 60) + seconds;
//                 }
//             };

//             const breakStartSeconds = parseTimeInJST(record.break_start);
//             const breakEndSeconds = parseTimeInJST(record.break_end);
//             const breakDurationSeconds = breakEndSeconds - breakStartSeconds;

//             if (breakDurationSeconds > 0) {
//                 totalBreakMinutes += breakDurationSeconds / 60;
//             }
//         }
//     });

//     console.log('Break Records Debug:', {
//         recordCount: breakRecords.length,
//         totalBreakMinutes: totalBreakMinutes.toFixed(2),
//         totalBreakHours: (totalBreakMinutes / 60).toFixed(2)
//     });

//     return totalBreakMinutes / 60;
// };

// const actualWorkingHours = computed(() => {
//     if (props.action !== 'clock_out' || !props.attendance?.clock_in_time) {
//         return null;
//     }

//     const clockInTime = props.attendance.clock_in_time;
//     const currentJST = getCurrentJSTDateTime();

//     let clockInJSTHours: number;
//     let clockInJSTMinutes: number;
//     let clockInJSTSeconds: number = 0;

//     if (clockInTime.includes(':') && !clockInTime.includes(' ') && !clockInTime.includes('T')) {
//         const timeParts = clockInTime.split(':');
//         clockInJSTHours = parseInt(timeParts[0]);
//         clockInJSTMinutes = parseInt(timeParts[1]);
//         clockInJSTSeconds = timeParts[2] ? parseInt(timeParts[2]) : 0;
//     } else {
//         const date = new Date(clockInTime);
//         const jstTimeString = date.toLocaleTimeString('en-GB', {
//             timeZone: 'Asia/Tokyo',
//             hour12: false
//         });
//         const timeParts = jstTimeString.split(':');
//         clockInJSTHours = parseInt(timeParts[0]);
//         clockInJSTMinutes = parseInt(timeParts[1]);
//         clockInJSTSeconds = parseInt(timeParts[2]);
//     }

//     const currentTimeParts = currentJST.time.split(':');
//     const currentJSTHours = parseInt(currentTimeParts[0]);
//     const currentJSTMinutes = parseInt(currentTimeParts[1]);
//     const currentJSTSeconds = parseInt(currentTimeParts[2]);

//     const clockInTotalSeconds = (clockInJSTHours * 3600) + (clockInJSTMinutes * 60) + clockInJSTSeconds;
//     const currentTotalSeconds = (currentJSTHours * 3600) + (currentJSTMinutes * 60) + currentJSTSeconds;

//     const diffInSeconds = currentTotalSeconds - clockInTotalSeconds;
//     const diffInHours = diffInSeconds / 3600;

//     let breakHours = 0;

//     if (props.action === 'clock_out' && props.attendance.break_records) {
//         breakHours = calculateTotalBreakHours(props.attendance.break_records);
//     } else {
//         breakHours = (props.attendance.breaking_hours || 0) / 60;
//     }

//     const actualHours = Math.max(0, diffInHours - breakHours);

//     console.log('Working Hours Debug (JST):', {
//         action: props.action,
//         clockInTime,
//         clockInJST: `${clockInJSTHours.toString().padStart(2, '0')}:${clockInJSTMinutes.toString().padStart(2, '0')}:${clockInJSTSeconds.toString().padStart(2, '0')}`,
//         currentJST: currentJST.time,
//         diffInHours: diffInHours.toFixed(2),
//         breakHours: breakHours.toFixed(2),
//         actualHours: actualHours.toFixed(2),
//         breakRecordsCount: props.attendance.break_records?.length || 0
//     });

//     return decimalHoursToTime(actualHours);
// });

const hasInvalidTimeEntries = computed(() => {
    if (props.action !== 'clock_out') return false;

    return reports.value.some(report => {
        if (!report.project_id) return true;
        if (!report.hours) return true;
        if (!isValidTimeFormat(report.hours)) return true;
        if (timeToDecimalHours(report.hours) <= 0) return true;
        return false;
    });
});

const getSelectedProject = (tempId: number): Project | null => {
    const report = reports.value.find(r => r.tempId === tempId);
    const projects = props.attendance?.user?.employee?.projects;
    if (!report || !report.project_id || !projects) return null;

    return projects.find(p => p.id === report.project_id) || null;
};

const actionConfig = computed(() => {
    if (!props.action) return null;

    const configs = {
        clock_in: {
            title: t('attendances.Clock In'),
            description: '',
            icon: Clock,
            color: 'text-green-600',
            submitText: t('attendances.Clock In'),
            required: false,
            showInput: true
        },
        break: {
            title: props.isOnBreak ? t('attendances.Resume') : t('attendances.Start Break'),
            description: props.isOnBreak
                ? t('attendances.resume_text')
                : '',
            icon: Coffee,
            color: 'text-amber-600',
            submitText: props.isOnBreak ? t('attendances.Resume') : t('attendances.Start Break'),
            required: false,
            showInput: false
        },
        clock_out: {
            title: t('attendances.Clock Out'),
            description: t('attendances.Record your clock out time and report hours worked on each project'),
            icon: LogOut,
            color: 'text-red-600',
            submitText: t('attendances.Clock Out'),
            required: true,
            showInput: false
        },
        leave_temporarily: {
            title: t('attendances.Leave Temporarily'),
            description: t('attendances.Record temporary leave in Japan Standard Time. Message is optional'),
            icon: UserMinus,
            color: 'text-blue-600',
            submitText: t('attendances.Leave Temporarily'),
            required: false,
            showInput: true
        }
    };

    return configs[props.action];
});

// Updated validation - removed hours validation
const isValid = computed(() => {
    if (!actionConfig.value) return false;

    // Block clock out if in overtime period
    if (isClockOutBlockedByOvertime.value) {
        return false;
    }

    // For clock_out, validate reports (but not hours matching)
    if (props.action === 'clock_out') {
        if (reports.value.length === 0) return false;

        if (hasInvalidTimeEntries.value) return false;

        // REMOVED: Hours matching validation

        return true;
    }

    if (!actionConfig.value.showInput) return true;

    if (actionConfig.value.required && !message.value.trim()) {
        return false;
    }

    return true;
});

const placeholderText = computed(() => {
    if (!actionConfig.value || !actionConfig.value.showInput) return '';

    switch (props.action) {
        case 'clock_in':
            return t('attendances.Clock In Placeholder');
        case 'leave_temporarily':
            return 'Enter reason for leaving (optional)...';
        default:
            return 'Enter a message...';
    }
});

watch(() => props.loading, (newValue, oldValue) => {
    if (oldValue === true && newValue === false) {
        message.value = '';
        reports.value = [];
        nextTempId.value = 1;
        openProjectSelectors.value = {};
        projectSearchValues.value = {};
    }
});

const handleSubmit = async () => {
    if (!isValid.value || props.loading) return;

    const submitData: { message?: string; reports?: { project_id: number; hours: string }[] } = {};

    if (props.action === 'clock_out') {
        submitData.message = 'Finished Work';
        submitData.reports = reports.value
            .filter(r => r.project_id !== null && r.hours.trim() !== '' && isValidTimeFormat(r.hours))
            .map(r => ({
                project_id: r.project_id!,
                hours: r.hours
            }));
    } else if (props.action === 'clock_in') {
        submitData.message = message.value.trim() || '';
    } else {
        submitData.message = message.value.trim() || undefined;
    }

    emit('submit', submitData);
    handleCancel();
};

const handleCancel = () => {
    emit('update:open', false);
};

const preventClose = (event: Event) => {
    event.preventDefault();
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-2xl max-h-[90vh] overflow-y-auto" @pointer-down-outside="preventClose">
            <DialogHeader v-if="actionConfig">
                <div class="flex items-center gap-3 mb-2">
                    <div :class="['p-2 rounded-lg bg-gray-100', actionConfig.color]">
                        <component :is="actionConfig.icon" class="h-5 w-5" />
                    </div>
                    <DialogTitle class="text-lg">
                        {{ actionConfig.title }}
                    </DialogTitle>
                </div>
                <DialogDescription>
                    {{ actionConfig.description }}
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4 py-4">
                <!-- OVERTIME WARNING FOR CLOCK OUT -->
                <div v-if="isClockOutBlockedByOvertime" class="bg-red-50 border border-red-200 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <AlertTriangle class="h-5 w-5 text-red-500 mt-0.5 flex-shrink-0" />
                        <div class="space-y-2">
                            <h4 class="font-medium text-red-800">Cannot Clock Out During Overtime</h4>
                            <p class="text-sm text-red-700">
                                {{ overtimeWarningMessage }}
                            </p>
                            <p class="text-xs text-red-600">
                                Please wait until your approved overtime period ends before clocking out.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Clock Out Project Reports -->
                <div v-if="action === 'clock_out'" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <Label class="text-sm font-medium">{{t('Project Work Reports')}}</Label>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="addReportEntry"
                            :disabled="loading || isClockOutBlockedByOvertime"
                            class="flex items-center gap-1 hover:bg-green-50 hover:border-green-300 hover:text-green-700"
                        >
                            <Plus class="h-4 w-4" />
                            {{t('attendances.Add Project')}}
                        </Button>
                    </div>

                    <!-- Report entries -->
                    <div v-if="reports.length > 0" class="space-y-3 max-h-64 overflow-y-auto">
                        <div
                            v-for="report in reports"
                            :key="report.tempId"
                            class="flex items-end gap-3 p-3 border rounded-lg bg-gray-50"
                            :class="{ 'opacity-50': isClockOutBlockedByOvertime }"
                        >
                            <!-- Project Selection -->
                            <div class="flex-1 space-y-2">
                                <Label class="text-xs">{{ t('attendances.Project') }} *</Label>
                                <Popover v-model:open="openProjectSelectors[report.tempId]">
                                    <PopoverTrigger as-child>
                                        <Button
                                            variant="outline"
                                            role="combobox"
                                            :aria-expanded="openProjectSelectors[report.tempId]"
                                            class="w-full justify-between text-left"
                                            :disabled="loading || isClockOutBlockedByOvertime"
                                        >
                                            <span v-if="!getSelectedProject(report.tempId)" class="text-muted-foreground">
                                                {{ t('attendances.Select Project') }}...
                                            </span>
                                            <span v-else class="truncate">
                                                {{ getSelectedProject(report.tempId)?.project_name }}
                                            </span>
                                            <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent class="w-full p-0" align="start">
                                        <Command v-if="props.attendance?.user?.employee?.projects && props.attendance.user.employee.projects.length > 0">
                                            <CommandInput
                                                v-model:value="projectSearchValues[report.tempId]"
                                                placeholder="Search projects..."
                                            />
                                            <CommandEmpty>No projects found.</CommandEmpty>
                                            <CommandGroup>
                                                <CommandList class="max-h-48 overflow-y-auto">
                                                    <CommandItem
                                                        v-for="project in getFilteredProjects(report.tempId)"
                                                        :key="project.id"
                                                        :value="`${project.project_name}-${project.id}`"
                                                        @select="selectProjectForEntry(report.tempId, project)"
                                                        class="cursor-pointer"
                                                    >
                                                        <Check
                                                            :class="cn(
                                                                'mr-2 h-4 w-4',
                                                                report.project_id === project.id ? 'opacity-100' : 'opacity-0'
                                                            )"
                                                        />
                                                        <div class="flex flex-col flex-1">
                                                            <span class="font-medium">{{ project.project_name }}</span>
                                                            <span class="text-sm text-muted-foreground">
                                                                {{ project.project_code }} • {{ project.status }}
                                                            </span>
                                                        </div>
                                                    </CommandItem>
                                                </CommandList>
                                            </CommandGroup>
                                        </Command>
                                        <div v-else class="p-4 text-center text-muted-foreground">
                                            No projects assigned to employee
                                        </div>
                                    </PopoverContent>
                                </Popover>
                            </div>

                            <!-- Time Input (HH:MM) -->
                            <div class="w-28 space-y-2">
                                <Label class="text-xs">{{ t('attendances.Time') }} *</Label>
                                <Input
                                    v-model="report.hours"
                                    type="time"
                                    placeholder="00:00"
                                    class="text-center"
                                    :disabled="loading || isClockOutBlockedByOvertime"
                                    :class="{
                                        'border-red-500': report.hours && !isValidTimeFormat(report.hours)
                                    }"
                                />
                                <div v-if="report.hours && !isValidTimeFormat(report.hours)" class="text-xs text-red-500">
                                    Invalid time format
                                </div>
                            </div>

                            <!-- Remove Button -->
                            <Button
                                variant="outline"
                                size="sm"
                                @click="removeReportEntry(report.tempId)"
                                :disabled="loading || reports.length === 1 || isClockOutBlockedByOvertime"
                                :class="[
                                    'mb-0',
                                    (reports.length === 1 || isClockOutBlockedByOvertime) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-red-50 hover:border-red-300 hover:text-red-700'
                                ]"
                                :title="reports.length === 1 ? 'At least one report is required' : 'Remove this project report'"
                            >
                                <Minus class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>

                    <!-- Working Hours Info (only if not blocked by overtime) -->
                    <div v-if="action === 'clock_out' && !isClockOutBlockedByOvertime" class="space-y-3">
                        <!-- Simple working hours info -->
                        <!-- <div class="bg-blue-50 border border-blue-200 p-3 rounded-lg">
                            <div class="flex items-center justify-between text-sm">
                                <div class="space-y-1">
                                    <div class="font-medium text-blue-800">{{t('attendances.Todays Working Hours')}}</div>
                                    <div class="text-blue-600 text-xs">
                                        {{t('attendances.Clock In')}}: {{ formatTime(props.attendance?.clock_in_time || '') }}
                                        • {{ t('attendances.Current') }}: {{ currentJSTTime.timeFormatted }}
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-lg font-bold text-blue-700">
                                        {{ actualWorkingHours || '00:00' }}
                                    </div>
                                    <div class="text-xs text-blue-600">
                                        Total working time
                                    </div>
                                </div>
                            </div>
                        </div> -->

                        <!-- Invalid Time Entries -->
                        <!-- <div v-if="hasInvalidTimeEntries" class="bg-red-50 border border-red-200 p-3 rounded-lg">
                            <div class="flex items-start gap-2">
                                <div class="text-red-500 mt-0.5">⚠️</div>
                                <div class="text-sm text-red-700">
                                    <div class="font-medium">Invalid Entries</div>
                                    <div>
                                        Please select a project and enter valid time (HH:MM format, greater than 00:00) for all report entries.
                                    </div>
                                </div>
                            </div>
                        </div> -->

                        <!-- Other Validation Messages -->
                        <div v-if="reports.length === 0" class="text-sm text-red-500">
                            Please add at least one project report
                        </div>
                    </div>
                </div>

                <!-- Message input (for non-clock_out actions) -->
                <div v-else-if="actionConfig?.showInput" class="space-y-2">
                    <Label for="message">
                        {{ action === 'clock_in' ? t('attendances.Clock In Description') :
                           action === 'leave_temporarily' ? 'Leave Reason' : 'Message' }}
                        <span v-if="actionConfig?.required" class="text-red-500 ml-1">*</span>
                        <span v-else class="text-gray-500 ml-1">({{ t('attendances.optional') }})</span>
                    </Label>
                    <Textarea
                        id="message"
                        v-model="message"
                        :placeholder="placeholderText"
                        rows="3"
                        class="resize-none w-full break-words whitespace-pre-wrap overflow-hidden"
                        :class="{ 'border-red-500': actionConfig?.required && !message.trim() }"
                        style="word-wrap: break-word; word-break: break-word; white-space: pre-wrap;"
                    />
                    <p v-if="actionConfig?.required && !message.trim()" class="text-sm text-red-500">
                        This field is required
                    </p>
                </div>

                <!-- Info message for actions without input -->
                <div v-else-if="action === 'break'" class="text-sm text-gray-600 bg-gray-50 p-3 rounded-lg">
                    <div class="flex items-center gap-2">
                        <Coffee class="h-4 w-4" />
                        <span v-if="isOnBreak">
                            {{ t('attendances.resume_text_two')}}
                        </span>
                        <span v-else>
                            {{ t('attendances.break_text')}}
                        </span>
                    </div>
                </div>

                <!-- Enhanced JST time display -->
                <div class="text-sm text-gray-600 bg-blue-50 border border-blue-200 p-3 rounded-lg">
                    <div class="space-y-2">
                        <!-- Primary time display -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <Clock class="h-4 w-4 text-blue-600" />
                                <span class="font-medium text-gray-700">{{ t('attendances.Record Time') }} (JST):</span>
                            </div>
                            <div class="text-right">
                                <div class="font-mono font-bold text-lg text-blue-700">
                                    {{ currentJSTTime.timeFormatted }}
                                </div>
                                <div class="text-xs text-blue-600">
                                    {{ currentJSTTime.dateTimeShort }}
                                </div>
                            </div>
                        </div>

                        <!-- Timezone indicator -->
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-blue-600 bg-blue-100 px-2 py-1 rounded-full">
                                {{ t('attendances.Japan Standard Time') }}
                            </span>
                            <span class="text-gray-500">
                                UTC+9 (No DST)
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Additional context for different actions -->
                <div v-if="action === 'clock_in'" class="text-xs text-gray-500 bg-green-50 p-2 rounded">
                    <div class="flex items-center gap-1">
                        <Clock class="h-3 w-3" />
                        <span>{{ t('attendances.Your work session will begin at') }} {{ currentJSTTime.timeFormatted }} JST</span>
                    </div>
                </div>

                <div v-else-if="action === 'clock_out'" class="text-xs text-gray-500 bg-red-50 p-2 rounded">
                    <div class="flex items-center gap-1">
                        <Clock class="h-3 w-3" />
                        <span>{{ t('attendances.Your work session will end at') }} {{ currentJSTTime.timeFormatted }} JST</span>
                    </div>
                </div>

                <div v-else-if="action === 'break'" class="text-xs text-gray-500 bg-amber-50 p-2 rounded">
                    <div class="flex items-center gap-1">
                        <Clock class="h-3 w-3" />
                        <span v-if="isOnBreak">
                             {{t('attendances.Break will end at')}} {{ currentJSTTime.timeFormatted }} JST
                        </span>
                        <span v-else>
                            {{t('attendances.Break will start at')}} {{ currentJSTTime.timeFormatted }} JST
                        </span>
                    </div>
                </div>

                <div v-else-if="action === 'leave_temporarily'" class="text-xs text-gray-500 bg-blue-50 p-2 rounded">
                    <div class="flex items-center gap-1">
                        <Clock class="h-3 w-3" />
                        <span>Temporary leave will be recorded at {{ currentJSTTime.timeFormatted }} JST</span>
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
                    :class="[
                        action === 'clock_out'
                            ? 'bg-red-600 hover:bg-red-700'
                            : action === 'clock_in'
                            ? 'bg-green-600 hover:bg-green-700'
                            : action === 'break'
                            ? isOnBreak
                                ? 'bg-amber-600 hover:bg-amber-700'
                                : 'bg-gray-600 hover:bg-gray-700'
                            : 'bg-blue-600 hover:bg-blue-700',
                        isClockOutBlockedByOvertime ? 'opacity-50 cursor-not-allowed' : ''
                    ]"
                >
                    <span v-if="loading">Processing...</span>
                    <span v-else-if="isClockOutBlockedByOvertime && action === 'clock_out'">
                        Cannot Clock Out (Overtime Active)
                    </span>
                    <span v-else>{{ actionConfig?.submitText || t('general.Submit') }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
