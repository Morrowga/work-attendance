<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Plus, Minus, Calendar, AlertCircle } from 'lucide-vue-next';
import { ref, computed } from 'vue';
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

interface Props {
    projects: Project[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Schedule Management',
        href: '/schedules',
    },
    {
        title: 'Registration',
        href: '/schedules/create',
    },
];

interface Schedule {
    id: number;
    project_id: string;
    start_date: string;
    end_date: string;
    planned_hours: string;
    working_days: number;
    total_holidays: number;
    total_hours: number;
}

// Form data - array of schedules
const schedules = ref<Schedule[]>([
    {
        id: 1,
        project_id: '',
        start_date: '',
        end_date: '',
        planned_hours: '',
        working_days: 0,
        total_holidays: 0,
        total_hours: 0,
    }
]);

// Inertia form setup
const form = useForm({
    schedules: [] as any[]
});

let scheduleIdCounter = 1;

// Add new schedule
const addSchedule = () => {
    scheduleIdCounter++;
    schedules.value.push({
        id: scheduleIdCounter,
        project_id: '',
        start_date: '',
        end_date: '',
        planned_hours: '',
        working_days: 0,
        total_holidays: 0,
        total_hours: 0,
    });
};

// Remove schedule
const removeSchedule = (id: number) => {
    if (schedules.value.length > 1) {
        schedules.value = schedules.value.filter(schedule => schedule.id !== id);
    }
};

// Calculate working days (excluding weekends)
const calculateWorkingDays = (startDate: string, endDate: string): number => {
    if (!startDate || !endDate) return 0;

    const start = new Date(startDate);
    const end = new Date(endDate);

    if (start > end) return 0;

    let workingDays = 0;
    const currentDate = new Date(start);

    while (currentDate <= end) {
        const dayOfWeek = currentDate.getDay();
        // 0 = Sunday, 6 = Saturday
        if (dayOfWeek !== 0 && dayOfWeek !== 6) {
            workingDays++;
        }
        currentDate.setDate(currentDate.getDate() + 1);
    }

    return workingDays;
};

// Calculate total days between dates
const calculateTotalDays = (startDate: string, endDate: string): number => {
    if (!startDate || !endDate) return 0;

    const start = new Date(startDate);
    const end = new Date(endDate);

    if (start > end) return 0;

    const timeDiff = end.getTime() - start.getTime();
    return Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1; // +1 to include both start and end dates
};

// Update working days and holidays when dates change
const updateWorkingDays = (schedule: Schedule) => {
    const totalDays = calculateTotalDays(schedule.start_date, schedule.end_date);
    schedule.working_days = calculateWorkingDays(schedule.start_date, schedule.end_date);
    schedule.total_holidays = totalDays - schedule.working_days;
    updateTotalHours(schedule);
};

// Update total hours when planned hours or working days change
const updateTotalHours = (schedule: Schedule) => {
    const plannedHours = parseFloat(schedule.planned_hours);
    if (isNaN(plannedHours) || schedule.working_days === 0) {
        schedule.total_hours = 0;
    } else {
        schedule.total_hours = plannedHours * schedule.working_days;
    }
};

// Handle project selection
const selectProject = (schedule: Schedule, projectId: string) => {
    schedule.project_id = projectId;
};

// Form validation
const isFormValid = computed(() => {
    return schedules.value.every(schedule => {
        const hasProject = schedule.project_id && schedule.project_id.trim() !== '';
        const hasStartDate = schedule.start_date && schedule.start_date.trim() !== '';
        const hasEndDate = schedule.end_date && schedule.end_date.trim() !== '';
        const hasValidHours = schedule.planned_hours &&
            schedule.planned_hours !== '' &&
            !isNaN(parseFloat(schedule.planned_hours)) &&
            parseFloat(schedule.planned_hours) > 0;
        const hasValidDays = schedule.working_days > 0;

        return hasProject && hasStartDate && hasEndDate && hasValidHours && hasValidDays;
    });
});

const handleSubmit = () => {
    if (!isFormValid.value) {
        return;
    }

    const formData = schedules.value.map(schedule => ({
        project_id: parseInt(schedule.project_id),
        start_date: schedule.start_date,
        end_date: schedule.end_date,
        planned_hours: parseFloat(schedule.planned_hours),
        working_days: schedule.working_days,
        total_holidays: schedule.total_holidays,
        total_hours: schedule.total_hours,
    }));

    form.schedules = formData;

    form.post('/schedule-registrations', {
        onSuccess: () => {
            console.log('Schedules registered successfully!');
        },
        onError: (errors) => {
            console.error('Form validation errors:', errors);
        }
    });
};

// Helper function to safely get nested error messages
const getFieldError = (fieldPath: string): string | undefined => {
    return (form.errors as any)[fieldPath];
};

const handleCancel = () => {
    if (form.isDirty) {
        if (confirm('You have unsaved changes. Are you sure you want to leave?')) {
            form.get('/schedule-registrations');
        }
    } else {
        form.get('/schedule-registrations');
    }
};
</script>

<template>
    <Head title="Register Schedule" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4">
                    <Card class="border-0 shadow-none">
                        <CardHeader class="flex flex-row items-center justify-between">
                            <CardTitle class="text-2xl font-bold">{{ t('schedule.Register New Schedules') }}</CardTitle>
                            <Button
                                @click="addSchedule"
                                size="sm"
                                variant="outline"
                                class="flex items-center gap-2"
                                :disabled="form.processing"
                            >
                                <Plus class="h-4 w-4" />
                                {{ t('schedule.Add Schedule') }}
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-8 pb-8">
                            <!-- Show general errors if any -->
                            <Alert v-if="Object.keys(form.errors).length > 0" variant="destructive">
                                <AlertCircle class="h-4 w-4" />
                                <AlertDescription>
                                    Please correct the errors below and try again.
                                </AlertDescription>
                            </Alert>

                            <!-- Schedule Items -->
                            <div
                                v-for="(schedule, index) in schedules"
                                :key="schedule.id"
                                class="border rounded-lg p-6 space-y-6 relative"
                            >
                                <!-- Remove button -->
                                <Button
                                    v-if="schedules.length > 1"
                                    @click="removeSchedule(schedule.id)"
                                    size="sm"
                                    variant="ghost"
                                    class="absolute top-2 right-2 text-red-500 hover:text-red-700"
                                    :disabled="form.processing"
                                >
                                    <Minus class="h-4 w-4" />
                                </Button>

                                <div class="flex items-center gap-2 mb-4">
                                    <Calendar class="h-5 w-5 text-blue-600" />
                                    <h3 class="text-lg font-semibold">{{t('schedule.Schedule')}} {{ index + 1 }}</h3>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <!-- Project Selection -->
                                    <div class="space-y-2 md:col-span-2">
                                        <Label for="project">{{t('schedule.Project')}} <span class="text-red-500">*</span></Label>
                                        <Select
                                            v-model="schedule.project_id"
                                            @update:model-value="(value:any) => selectProject(schedule, value)"
                                            :disabled="form.processing"
                                        >
                                            <SelectTrigger class="max-w-md" :class="{ 'border-red-500': getFieldError(`schedules.${index}.project_id`) }">
                                                <SelectValue :placeholder="t('schedule.Select Project')" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="project in props.projects"
                                                    :key="project.id"
                                                    :value="project.id.toString()"
                                                >
                                                    {{ project.project_code }} - {{ project.project_name }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p v-if="getFieldError(`schedules.${index}.project_id`)" class="text-sm text-red-500">
                                            {{ getFieldError(`schedules.${index}.project_id`) }}
                                        </p>
                                    </div>

                                    <!-- Start Date -->
                                    <div class="space-y-2">
                                        <Label for="start_date">{{ t('schedule.Start Date') }} <span class="text-red-500">*</span></Label>
                                        <Input
                                            v-model="schedule.start_date"
                                            type="date"
                                            class="max-w-md"
                                            :class="{ 'border-red-500': getFieldError(`schedules.${index}.start_date`) }"
                                            :disabled="form.processing"
                                            @input="updateWorkingDays(schedule)"
                                            required
                                        />
                                        <p v-if="getFieldError(`schedules.${index}.start_date`)" class="text-sm text-red-500">
                                            {{ getFieldError(`schedules.${index}.start_date`) }}
                                        </p>
                                    </div>

                                    <!-- End Date -->
                                    <div class="space-y-2">
                                        <Label for="end_date">{{ t('schedule.End Date') }} <span class="text-red-500">*</span></Label>
                                        <Input
                                            v-model="schedule.end_date"
                                            type="date"
                                            class="max-w-md"
                                            :class="{ 'border-red-500': getFieldError(`schedules.${index}.end_date`) }"
                                            :disabled="form.processing"
                                            @input="updateWorkingDays(schedule)"
                                            required
                                        />
                                        <p v-if="getFieldError(`schedules.${index}.end_date`)" class="text-sm text-red-500">
                                            {{ getFieldError(`schedules.${index}.end_date`) }}
                                        </p>
                                    </div>

                                    <!-- Planned Hours -->
                                    <div class="space-y-2">
                                        <Label for="planned_hours">{{ t('schedule.Planned Hours Per Day') }} <span class="text-red-500">*</span></Label>
                                        <Input
                                            v-model="schedule.planned_hours"
                                            type="number"
                                            step="0.5"
                                            min="0.5"
                                            max="24"
                                            placeholder="Enter daily hours (e.g., 8)"
                                            class="max-w-md"
                                            :class="{ 'border-red-500': getFieldError(`schedules.${index}.planned_hours`) }"
                                            :disabled="form.processing"
                                            @input="updateTotalHours(schedule)"
                                            required
                                        />
                                        <p v-if="getFieldError(`schedules.${index}.planned_hours`)" class="text-sm text-red-500">
                                            {{ getFieldError(`schedules.${index}.planned_hours`) }}
                                        </p>
                                    </div>

                                    <!-- Working Days Display -->
                                    <div class="space-y-2">
                                        <Label>{{ t('schedule.Working Days') }}</Label>
                                        <div class="flex items-center gap-4">
                                            <div class="text-2xl font-bold text-blue-600">
                                                {{ schedule.working_days }}
                                            </div>
                                            <div class="text-sm text-muted-foreground">
                                                days ({{t('schedule.excluding weekends')}})
                                            </div>
                                        </div>
                                        <div v-if="schedule.total_holidays > 0" class="text-sm text-orange-600">
                                            {{ t('schedule.Total Holidays') }}: <strong>{{ schedule.total_holidays }} days</strong>
                                        </div>
                                        <div v-if="schedule.planned_hours && schedule.working_days > 0" class="text-sm text-green-600">
                                            Total Planned Hours: <strong>{{ schedule.total_hours }}h</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Fixed buttons area - completely outside scrollable content -->
            <div class="shrink-0 border-t bg-background p-4">
                <div class="flex gap-3 max-w-md mx-auto">
                    <Button
                        @click="handleSubmit"
                        class="flex-1"
                        :disabled="form.processing || !isFormValid"
                    >
                        <span v-if="form.processing">Registering...</span>
                        <span v-else>{{ t('schedule.Register New Schedules') }}</span>
                    </Button>
                    <Button
                        variant="outline"
                        class="flex-1"
                        @click="handleCancel"
                        :disabled="form.processing"
                    >
                        {{t('general.Cancel')}}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

