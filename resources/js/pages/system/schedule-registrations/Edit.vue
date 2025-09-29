<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { AlertCircle } from 'lucide-vue-next';
import { ref, computed, onMounted } from 'vue';
import { useTranslation } from '@/composables/useTranslation';

// Project interface
interface Project {
    id: number;
    project_code: string;
    project_name: string;
    budget_amount: number;
    status: string;
    created_at: string;
}

// Schedule Registration interface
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
    schedule: ScheduleRegistration;
}

const props = defineProps<Props>();
const { t } = useTranslation();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Schedule Management',
        href: '/schedule-registrations',
    },
    {
        title: 'Details',
        href: `/schedule-registrations/${props.schedule.id}`,
    },
];

// Inertia form setup
const form = useForm({
    start_date: '',
    end_date: '',
    planned_hours: '',
    working_days: 0,
    total_holidays: 0,
    total_hours: 0,
});

// Edit mode state
const isEditing = ref(false);

// Initialize form with schedule data
onMounted(() => {
    form.start_date = props.schedule.start_date;
    form.end_date = props.schedule.end_date;
    form.planned_hours = props.schedule.planned_hours.toString();
    form.working_days = props.schedule.working_days;
    form.total_holidays = props.schedule.total_holidays;
    form.total_hours = props.schedule.total_hours;
});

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

// Update calculations when dates or hours change
const updateCalculations = () => {
    const totalDays = calculateTotalDays(form.start_date, form.end_date);
    form.working_days = calculateWorkingDays(form.start_date, form.end_date);
    form.total_holidays = totalDays - form.working_days;

    const plannedHours = parseFloat(form.planned_hours);
    if (isNaN(plannedHours) || form.working_days === 0) {
        form.total_hours = 0;
    } else {
        form.total_hours = plannedHours * form.working_days;
    }
};

// Working days calculation for display
const workingDays = computed(() => {
    if (isEditing.value) {
        return form.working_days;
    } else {
        return props.schedule.working_days;
    }
});

// Total planned hours calculation for display
const totalPlannedHours = computed(() => {
    if (isEditing.value) {
        return form.total_hours;
    } else {
        return props.schedule.total_hours;
    }
});

// Total holidays for display
const totalHolidays = computed(() => {
    if (isEditing.value) {
        return form.total_holidays;
    } else {
        return props.schedule.total_holidays;
    }
});

const handleEdit = () => {
    isEditing.value = true;
    // Reset form to current schedule data when entering edit mode
    form.start_date = props.schedule.start_date;
    form.end_date = props.schedule.end_date;
    form.planned_hours = props.schedule.planned_hours.toString();
    form.working_days = props.schedule.working_days;
    form.total_holidays = props.schedule.total_holidays;
    form.total_hours = props.schedule.total_hours;
    form.clearErrors();
};

const handleUpdate = () => {
    updateCalculations();

    form.put(`/schedule-registrations/${props.schedule.id}`, {
        onSuccess: () => {
            isEditing.value = false;
            console.log('Schedule updated successfully!');
        },
        onError: (errors) => {
            console.error('Form validation errors:', errors);
        }
    });
};

const handleCancel = () => {
    if (isEditing.value) {
        // Cancel edit mode - revert to original data
        form.start_date = props.schedule.start_date;
        form.end_date = props.schedule.end_date;
        form.planned_hours = props.schedule.planned_hours.toString();
        form.working_days = props.schedule.working_days;
        form.total_holidays = props.schedule.total_holidays;
        form.total_hours = props.schedule.total_hours;
        form.clearErrors();
        isEditing.value = false;
    } else {
        // Cancel from view mode - go back to schedules list
        router.get('/schedule-registrations');
    }
};
</script>

<template>
    <Head :title="t('schedule.Schedule Details')" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4">
                    <Card class="border-0 shadow-none">
                        <CardHeader>
                            <CardTitle class="text-2xl font-bold">
                                {{ isEditing ? t('schedule.Edit Schedule') : t('schedule.Schedule Details') }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6 pb-8">
                            <!-- Show general errors if any -->
                            <Alert v-if="isEditing && Object.keys(form.errors).length > 0" variant="destructive">
                                <AlertCircle class="h-4 w-4" />
                                <AlertDescription>
                                    Please correct the errors below and try again.
                                </AlertDescription>
                            </Alert>

                            <!-- View Mode -->
                            <template v-if="!isEditing">
                                <!-- Project Information -->
                                <div class="border-b pb-4 mb-6">
                                    <h3 class="text-lg font-semibold mb-4">{{ t('schedule.Project Information') }}</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{t('project.Project Name')}}</Label>
                                            <div class="text-base">{{ props.schedule.project.project_name }}</div>
                                        </div>
                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('project.Project Code') }}</Label>
                                            <div class="text-base font-mono">{{ props.schedule.project.project_code }}</div>
                                        </div>
                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('project.Status') }}</Label>
                                            <div class="text-base">{{ props.schedule.project.status }}</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Schedule Information -->
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">{{ t('schedule.Schedule Information') }}</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('schedule.Start Date') }}</Label>
                                            <div class="text-base">
                                                {{ new Date(props.schedule.start_date).toLocaleDateString('en-US', {
                                                    year: 'numeric',
                                                    month: 'long',
                                                    day: 'numeric',
                                                }) }}
                                            </div>
                                        </div>

                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('schedule.End Date') }}</Label>
                                            <div class="text-base">
                                                {{ new Date(props.schedule.end_date).toLocaleDateString('en-US', {
                                                    year: 'numeric',
                                                    month: 'long',
                                                    day: 'numeric',
                                                }) }}
                                            </div>
                                        </div>

                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('schedule.Planned Hours Per Day') }}</Label>
                                            <div class="text-base font-medium">{{ props.schedule.planned_hours }}h</div>
                                        </div>

                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('schedule.Working Days') }}</Label>
                                            <div class="text-2xl font-bold text-blue-600">{{ workingDays }}</div>
                                            <div class="text-sm text-muted-foreground">days ({{ t('schedule.excluding weekends') }})</div>
                                        </div>

                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('schedule.Total Holidays') }}</Label>
                                            <div class="text-xl font-bold text-orange-600">{{ totalHolidays }}</div>
                                            <div class="text-sm text-muted-foreground">{{ t('schedule.weekend and holiday days') }}</div>
                                        </div>

                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">Total Planned Hours</Label>
                                            <div class="text-2xl font-bold text-green-600">{{ totalPlannedHours }}h</div>
                                            <div class="text-sm text-muted-foreground">{{ workingDays }} days × {{ props.schedule.planned_hours }}h = {{ totalPlannedHours }}h</div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- Edit Mode -->
                            <template v-else>
                                <!-- Project Information (Read-only in edit mode) -->
                                <div class="border-b pb-4 mb-6">
                                    <h3 class="text-lg font-semibold mb-4">{{ t('schedule.Project Information') }}</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('project.Project Name') }}</Label>
                                            <div class="text-base text-muted-foreground">{{ props.schedule.project.project_name }}</div>
                                        </div>
                                        <div class="space-y-2">
                                            <Label class="text-sm font-medium text-muted-foreground">{{ t('project.Project Code') }}</Label>
                                            <div class="text-base font-mono text-muted-foreground">{{ props.schedule.project.project_code }}</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Schedule Information (Editable) -->
                                <form @submit.prevent="handleUpdate" class="space-y-6">
                                    <h3 class="text-lg font-semibold mb-4">{{ t('schedule.Schedule Information') }}</h3>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <!-- Start Date Field -->
                                        <div class="space-y-2">
                                            <Label for="start_date">{{ t('schedule.Start Date') }} <span class="text-red-500">*</span></Label>
                                            <Input
                                                id="start_date"
                                                v-model="form.start_date"
                                                type="date"
                                                class="max-w-md"
                                                :class="{ 'border-red-500': form.errors.start_date }"
                                                :disabled="form.processing"
                                                @input="updateCalculations"
                                                required
                                            />
                                            <p v-if="form.errors.start_date" class="text-sm text-red-500">
                                                {{ form.errors.start_date }}
                                            </p>
                                        </div>

                                        <!-- End Date Field -->
                                        <div class="space-y-2">
                                            <Label for="end_date">{{ t('schedule.End Date') }} <span class="text-red-500">*</span></Label>
                                            <Input
                                                id="end_date"
                                                v-model="form.end_date"
                                                type="date"
                                                class="max-w-md"
                                                :class="{ 'border-red-500': form.errors.end_date }"
                                                :disabled="form.processing"
                                                @input="updateCalculations"
                                                required
                                            />
                                            <p v-if="form.errors.end_date" class="text-sm text-red-500">
                                                {{ form.errors.end_date }}
                                            </p>
                                        </div>

                                        <!-- Planned Hours Field -->
                                        <div class="space-y-2">
                                            <Label for="planned_hours">{{ t('schedule.Planned Hours Per Day') }} <span class="text-red-500">*</span></Label>
                                            <Input
                                                id="planned_hours"
                                                v-model="form.planned_hours"
                                                type="number"
                                                step="0.5"
                                                min="0.5"
                                                max="24"
                                                placeholder="Enter daily hours"
                                                class="max-w-md"
                                                :class="{ 'border-red-500': form.errors.planned_hours }"
                                                :disabled="form.processing"
                                                @input="updateCalculations"
                                                required
                                            />
                                            <p v-if="form.errors.planned_hours" class="text-sm text-red-500">
                                                {{ form.errors.planned_hours }}
                                            </p>
                                        </div>

                                        <!-- Working Days Display -->
                                        <div class="space-y-2">
                                            <Label>{{ t('schedule.Working Days') }}</Label>
                                            <div class="text-2xl font-bold text-blue-600">{{ form.working_days }}</div>
                                            <div class="text-sm text-muted-foreground">days (excluding weekends)</div>
                                        </div>

                                        <!-- Total Holidays Display -->
                                        <div class="space-y-2">
                                            <Label>{{ t('schedule.Total Holidays') }}</Label>
                                            <div class="text-xl font-bold text-orange-600">{{ form.total_holidays }}</div>
                                            <div class="text-sm text-muted-foreground">{{ t('schedule.weekend and holiday days') }}</div>
                                        </div>

                                        <!-- Total Hours Display -->
                                        <div class="space-y-2">
                                            <Label>Total Planned Hours</Label>
                                            <div class="text-2xl font-bold text-green-600">{{ form.total_hours }}h</div>
                                            <div class="text-sm text-muted-foreground">{{ form.working_days }} days × {{ form.planned_hours }}h = {{ form.total_hours }}h</div>
                                        </div>
                                    </div>
                                </form>
                            </template>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Fixed buttons area - completely outside scrollable content -->
            <div class="shrink-0 border-t bg-background p-4">
                <div class="flex gap-3 max-w-md mx-auto">
                    <!-- View Mode Buttons -->
                    <template v-if="!isEditing">
                        <Button
                            @click="handleEdit"
                            class="flex-1"
                        >
                            {{t('schedule.Edit Schedule')}}
                        </Button>
                        <Button
                            variant="outline"
                            class="flex-1"
                            @click="handleCancel"
                        >
                            {{t('general.Back To List')}}
                        </Button>
                    </template>

                    <!-- Edit Mode Buttons -->
                    <template v-else>
                        <Button
                            @click="handleUpdate"
                            class="flex-1"
                            :disabled="form.processing || !form.start_date || !form.end_date || !form.planned_hours"
                        >
                            <span v-if="form.processing">Updating...</span>
                            <span v-else>{{ t('general.Update') }}</span>
                        </Button>
                        <Button
                            variant="outline"
                            class="flex-1"
                            @click="handleCancel"
                            :disabled="form.processing"
                        >
                            {{t('general.Cancel')}}
                        </Button>
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
