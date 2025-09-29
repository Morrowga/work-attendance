<script setup lang="ts">
import { ref, watch, computed, onUnmounted } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/composables/useTranslation';


const { t } = useTranslation();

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
}

interface Props {
    open: boolean;
    mode: 'create' | 'modify';
    attendance: Attendance | null;
    users?: User[];
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    'update': [data: any];
}>();

// Form data for create mode
const createForm = ref({
    user_id: '',
    date: '',
    clock_in_time: '',
    clock_out_time: ''
});

// Form data for modify mode
const modifyForm = ref({
    clock_in_time: '',
    clock_out_time: ''
});

// Computed properties
const dialogTitle = computed(() => {
    return props.mode === 'create' ? t('attendances.Add Attendance') : t('attendances.Edit Attendance');
});

const isCreateMode = computed(() => props.mode === 'create');

const selectedUser = computed(() => {
    if (props.mode === 'modify' && props.attendance) {
        return props.attendance.user;
    }
    if (props.mode === 'create' && createForm.value.user_id) {
        return props.users?.find(user => user.id.toString() === createForm.value.user_id);
    }
    return null;
});

// Watch for attendance changes to populate modify form
watch(() => props.attendance, (newAttendance) => {
    if (newAttendance && props.mode === 'modify') {
        const currentTime = getCurrentJSTTime();
        modifyForm.value.clock_in_time = formatTimeForInput(newAttendance.clock_in_time) || currentTime;
        modifyForm.value.clock_out_time = formatTimeForInput(newAttendance.clock_out_time) || '';
    }
}, { immediate: true });

// Helper function to get current JST time with seconds
const getCurrentJSTTimeWithSeconds = () => {
    const now = new Date();
    const jstTime = new Date(now.toLocaleString("en-US", { timeZone: "Asia/Tokyo" }));
    const hours = jstTime.getHours().toString().padStart(2, '0');
    const minutes = jstTime.getMinutes().toString().padStart(2, '0');
    const seconds = jstTime.getSeconds().toString().padStart(2, '0');
    return `${hours}:${minutes}:${seconds}`;
};

// Helper function to get current JST time
const getCurrentJSTTime = () => {
    const now = new Date();
    const jstTime = new Date(now.toLocaleString("en-US", { timeZone: "Asia/Tokyo" }));
    const hours = jstTime.getHours().toString().padStart(2, '0');
    const minutes = jstTime.getMinutes().toString().padStart(2, '0');
    return `${hours}:${minutes}`;
};

// Helper function to get current JST date
const getCurrentJSTDate = () => {
    const now = new Date();
    const jstDate = new Date(now.toLocaleString("en-US", { timeZone: "Asia/Tokyo" }));
    return jstDate.toISOString().split('T')[0];
};

// Current JST time for display
const currentJSTTime = ref('');
const currentJSTDate = ref('');

// Initialize current time immediately
const updateCurrentTime = () => {
    currentJSTTime.value = getCurrentJSTTimeWithSeconds();
    currentJSTDate.value = getCurrentJSTDate();
};

// Initialize immediately
updateCurrentTime();

// Update current time display every second when dialog is open
let timeInterval: number | null = null;

// Initialize immediately and start interval
updateCurrentTime();
timeInterval = setInterval(updateCurrentTime, 1000);

// Watch dialog open state to handle form resets
watch(() => props.open, (isOpen) => {
    if (isOpen) {
        if (props.mode === 'create') {
            // Reset create form with today's JST date and current time for clock_in only
            const todayJST = getCurrentJSTDate();
            const currentTime = getCurrentJSTTime();
            createForm.value = {
                user_id: '',
                date: todayJST,
                clock_in_time: currentTime,  // Auto-fill clock_in with current time
                clock_out_time: ''           // Leave clock_out empty by default
            };
        } else if (props.attendance) {
            // Populate modify form - use current time if field is empty
            const currentTime = getCurrentJSTTime();
            modifyForm.value.clock_in_time = formatTimeForInput(props.attendance.clock_in_time) || currentTime;
            modifyForm.value.clock_out_time = formatTimeForInput(props.attendance.clock_out_time) || '';
        }
    }
});

const handleCancel = () => {
    emit('update:open', false);
    // Reset forms
    if (props.mode === 'create') {
        const todayJST = getCurrentJSTDate();
        const currentTime = getCurrentJSTTime();
        createForm.value = {
            user_id: '',
            date: todayJST,
            clock_in_time: currentTime,  // Auto-fill clock_in with current time
            clock_out_time: ''           // Leave clock_out empty by default
        };
    } else if (props.attendance) {
        const currentTime = getCurrentJSTTime();
        modifyForm.value.clock_in_time = formatTimeForInput(props.attendance.clock_in_time) || currentTime;
        modifyForm.value.clock_out_time = formatTimeForInput(props.attendance.clock_out_time) || '';
    }
};

const handleSubmit = () => {
    if (props.mode === 'create') {
        // Create new attendance
        emit('update', {
            attendance_id: null,  // null for create mode
            user_id: parseInt(createForm.value.user_id),
            date: createForm.value.date,
            clock_in_time: createForm.value.clock_in_time || null,
            clock_out_time: createForm.value.clock_out_time || null
        });
    } else if (props.attendance) {
        // Update existing attendance
        emit('update', {
            attendance_id: props.attendance.id,  // existing ID for update mode
            user_id: parseInt(props.attendance.user_id),
            date: props.attendance.date,
            clock_in_time: modifyForm.value.clock_in_time || null,
            clock_out_time: modifyForm.value.clock_out_time || null
        });
    }
    emit('update:open', false);
};

// Convert time format for input (handle various time formats)
const formatTimeForInput = (time: string | null): string => {
    if (!time) return '';

    // If time is already in HH:MM format, return as is
    if (time.match(/^\d{2}:\d{2}$/)) return time;

    // If time includes seconds (HH:MM:SS), remove seconds
    if (time.match(/^\d{2}:\d{2}:\d{2}$/)) {
        return time.substring(0, 5);
    }

    // Handle full datetime strings
    if (time.includes('T') || time.includes(' ')) {
        const date = new Date(time);
        const hours = date.getHours().toString().padStart(2, '0');
        const minutes = date.getMinutes().toString().padStart(2, '0');
        return `${hours}:${minutes}`;
    }

    return time;
};

// Cleanup interval on component unmount
onUnmounted(() => {
    if (timeInterval) {
        clearInterval(timeInterval);
    }
});

// Validation
const canSubmit = computed(() => {
    if (props.mode === 'create') {
        // Create mode requirements:
        // 1. Must have user_id and date
        // 2. Must have clock_in_time (required)
        // 3. Cannot have clock_out_time without clock_in_time
        if (!createForm.value.user_id || !createForm.value.date) {
            return false;
        }

        // clock_in_time is required for creation
        if (!createForm.value.clock_in_time) {
            return false;
        }

        // If clock_out_time is provided, clock_in_time must also be provided (already checked above)
        return true;
    } else {
        // Modify mode: always valid since admin can update any field
        return true;
    }
});

// Error messages for validation
const validationErrors = computed(() => {
    const errors: string[] = [];

    if (props.mode === 'create') {
        if (!createForm.value.user_id) {
            errors.push('Employee is required');
        }
        if (!createForm.value.date) {
            errors.push('Date is required');
        }
        if (!createForm.value.clock_in_time) {
            errors.push('Clock in time is required');
        }
    }

    return errors;
});
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ dialogTitle }}</DialogTitle>
                <div class="space-y-2">
                    <div v-if="selectedUser" class="text-sm text-muted-foreground">
                        {{ selectedUser.name }}
                        <span v-if="selectedUser.employee_id">({{ selectedUser.employee_id }})</span>
                    </div>
                    <div class="flex items-center justify-between bg-blue-50 border border-blue-200 px-3 py-2 rounded-md">
                        <div class="text-sm font-medium text-blue-900">
                            {{ t('attendances.Current') }}
                        </div>
                        <div class="text-lg font-mono font-bold text-blue-600">
                            {{ currentJSTTime }}
                        </div>
                    </div>
                </div>
            </DialogHeader>

            <div class="space-y-4 py-4">
                <!-- Validation Errors -->
                <div v-if="validationErrors.length > 0 && props.mode === 'create'" class="bg-red-50 border border-red-200 rounded-md p-3">
                    <div class="text-sm text-red-800">
                        <div class="font-medium mb-1">{{ t('attendances.Please fix the following') }}:</div>
                        <ul class="list-disc list-inside space-y-1">
                            <li v-for="error in validationErrors" :key="error">{{ error }}</li>
                        </ul>
                    </div>
                </div>

                <!-- Create Mode Fields -->
                <template v-if="isCreateMode">
                    <!-- Employee and Date in same row -->
                    <div class="flex gap-4">
                        <div class="flex-1 space-y-2">
                            <Label for="user_id">{{t('attendances.Employee')}} <span class="text-red-500">*</span></Label>
                            <Select v-model="createForm.user_id">
                                <SelectTrigger class="w-full">
                                    <SelectValue placeholder="Select employee" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="user in users"
                                        :key="user.id"
                                        :value="user.id.toString()"
                                    >
                                        {{ user.name }}
                                        <span v-if="user.employee_id" class="text-muted-foreground ml-2">
                                            ({{ user.employee_id }})
                                        </span>
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="flex-1 space-y-2">
                            <Label for="date">{{t('attendances.Date')}} <span class="text-red-500">*</span></Label>
                            <Input
                                id="date"
                                v-model="createForm.date"
                                type="date"
                                class="w-full"
                            />
                        </div>
                    </div>

                    <!-- Clock In and Clock Out in same row -->
                    <div class="flex gap-4">
                        <div class="flex-1 space-y-2">
                            <Label for="create_clock_in">{{t('attendances.Clock In')}} <span class="text-red-500">*</span></Label>
                            <Input
                                id="create_clock_in"
                                v-model="createForm.clock_in_time"
                                type="time"
                                placeholder="Select clock in time"
                                class="w-full"
                                :class="{ 'border-red-500': !createForm.clock_in_time }"
                            />
                            <p v-if="!createForm.clock_in_time" class="text-sm text-red-500">
                                Clock in time is required for new attendance
                            </p>
                        </div>

                        <div class="flex-1 space-y-2">
                            <Label for="create_clock_out">{{t('attendances.Clock Out')}} (Optional)</Label>
                            <Input
                                id="create_clock_out"
                                v-model="createForm.clock_out_time"
                                type="time"
                                placeholder="Select clock out time"
                                class="w-full"
                            />
                            <p class="text-xs text-muted-foreground">
                                Leave empty if employee is still working
                            </p>
                        </div>
                    </div>
                </template>

                <!-- Modify Mode Fields -->
                <template v-else>
                    <div v-if="attendance" class="space-y-2 p-3 bg-muted rounded-md">
                        <div class="text-sm">
                            <span class="font-medium">Date:</span>
                            {{ new Date(attendance.date).toLocaleDateString('en-US', {
                                timeZone: 'Asia/Tokyo',
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            }) }}
                            <span class="text-muted-foreground text-xs ml-1">(JST)</span>
                        </div>
                    </div>

                    <!-- Clock In and Clock Out in same row for modify mode -->
                    <div class="flex gap-4">
                        <div class="flex-1 space-y-2">
                            <Label for="modify_clock_in">Clock In Time</Label>
                            <Input
                                id="modify_clock_in"
                                v-model="modifyForm.clock_in_time"
                                type="time"
                                placeholder="Select clock in time"
                                class="w-full"
                            />
                        </div>

                        <div class="flex-1 space-y-2">
                            <Label for="modify_clock_out">Clock Out Time</Label>
                            <Input
                                id="modify_clock_out"
                                v-model="modifyForm.clock_out_time"
                                type="time"
                                placeholder="Select clock out time"
                                class="w-full"
                            />
                        </div>
                    </div>
                </template>
            </div>

            <DialogFooter class="gap-2">
                <Button
                    variant="outline"
                    @click="handleCancel"
                >
                    {{ t('general.Cancel') }}
                </Button>
                <Button
                    @click="handleSubmit"
                    :disabled="!canSubmit"
                >
                    {{ isCreateMode ? t('attendances.Create Attendance') : t('attendances.Update Attendance') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
