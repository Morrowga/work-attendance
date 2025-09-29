<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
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
import { Check, ChevronsUpDown, X } from 'lucide-vue-next';
import { ref, onMounted, computed, nextTick, onUnmounted } from 'vue';
import { cn } from '@/lib/utils';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();

// Project interface - matches your Laravel data structure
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

// Employee interface - updated to include language and holiday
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
    holiday: string; // Added holiday field
    user: {
        email: string;
        name: string;
        lang: string;
    };
    projects?: Project[]; // Employee's assigned projects
}

interface Props {
    employee: Employee;
    projects: Project[]; // All available projects
}

// Language options
const languageOptions = [
    { value: 'en', label: 'English' },
    { value: 'ja', label: '日本語' },
];

// Holiday options
const holidayOptions = [
    { value: 'mm', label: 'Myanmar' },
    { value: 'ja', label: 'Japan' }
];

// Helper function to get language label
const getLanguageLabel = (langCode: string): string => {
    const language = languageOptions.find(opt => opt.value === langCode);
    return language ? language.label : langCode;
};

// Helper function to get holiday label
const getHolidayLabel = (holidayCode: string): string => {
    const holiday = holidayOptions.find(opt => opt.value === holidayCode);
    return holiday ? holiday.label : holidayCode;
};

// Define props to receive employee data from Laravel controller
const props = defineProps<Props>();

// Get page data including errors
const page = usePage();
const errors = computed(() => page.props.errors as Record<string, string>);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('employees.Employees'),
        href: '/employees',
    },
    {
        title: 'Details',
        href: `/employees/${props.employee.id}`,
    },
];

// Form data - updated to include language and holiday
const form = ref({
    employee_id: '',
    name: '',
    email: '',
    position: '',
    department: '',
    hourly: '',
    extra_hourly: '',
    lang: '',
    holiday: '',
    project_ids: [] as number[]
});

// Edit mode state
const isEditing = ref(false);
const isSubmitting = ref(false);

// Projects autocomplete state
const projectsOpen = ref(false);
const projectSearchValue = ref('');

// Computed properties for projects handling
const selectedProjects = computed(() => {
    if (!props.projects || props.projects.length === 0) return [];
    return props.projects.filter(project => form.value.project_ids.includes(project.id));
});

const filteredProjects = computed(() => {
    if (!props.projects || props.projects.length === 0) return [];

    const searchTerm = projectSearchValue.value.toLowerCase();
    return props.projects.filter(project => {
        const matchesSearch = project.project_name.toLowerCase().includes(searchTerm) ||
                            (project.project_code && project.project_code.toLowerCase().includes(searchTerm));
        const notSelected = !form.value.project_ids.includes(project.id);
        return matchesSearch && notSelected;
    });
});

// Initialize form with employee data
onMounted(() => {
    // Debug: Log the projects data to verify it's being received
    console.log('Projects from props:', props.projects);
    console.log('Employee projects:', props.employee.projects);

    form.value = {
        employee_id: props.employee.employee_id,
        name: props.employee.name,
        email: props.employee.user.email,
        position: props.employee.position,
        department: props.employee.department,
        hourly: props.employee.hourly.toString(),
        extra_hourly: props.employee.extra_hourly ? props.employee.extra_hourly.toString() : '',
        lang: props.employee.user.lang || 'en', // Default to English if not set
        holiday: props.employee.holiday || 'ja', // Default to Japan if not set
        project_ids: props.employee.projects ? props.employee.projects.map(p => p.id) : []
    };

    console.log('Initialized form project_ids:', form.value.project_ids);
    console.log('Initialized form lang:', form.value.lang);
    console.log('Initialized form holiday:', form.value.holiday);
});

// Project selection handlers
const selectProject = async (project: Project) => {
    console.log('Selecting project:', project.project_name, 'with ID:', project.id);

    if (!form.value.project_ids.includes(project.id)) {
        form.value.project_ids.push(project.id);
        console.log('Updated project_ids:', form.value.project_ids);
    }

    await nextTick();
    projectSearchValue.value = '';
    projectsOpen.value = false;
};

const removeProject = (projectId: number) => {
    console.log('Removing project ID:', projectId);
    const index = form.value.project_ids.indexOf(projectId);
    if (index > -1) {
        form.value.project_ids.splice(index, 1);
        console.log('Updated project_ids after removal:', form.value.project_ids);
    }
};

const handleEdit = () => {
    isEditing.value = true;
    // Reset form to current employee data when entering edit mode
    form.value = {
        employee_id: props.employee.employee_id,
        name: props.employee.name,
        email: props.employee.user.email,
        position: props.employee.position,
        department: props.employee.department,
        hourly: props.employee.hourly.toString(),
        extra_hourly: props.employee.extra_hourly ? props.employee.extra_hourly.toString() : '',
        lang: props.employee.user.lang || 'en',
        holiday: props.employee.holiday || 'ja',
        project_ids: props.employee.projects ? props.employee.projects.map(p => p.id) : []
    };
};

const handleUpdate = () => {
    if (isSubmitting.value) return;

    isSubmitting.value = true;
    console.log('Form being submitted:', form.value);
    console.log('Project IDs being sent:', form.value.project_ids);
    console.log('Language being sent:', form.value.lang);
    console.log('Holiday being sent:', form.value.holiday);

    router.put(`/employees/${props.employee.id}`, {
        employee_id: form.value.employee_id,
        name: form.value.name,
        email: form.value.email,
        position: form.value.position,
        department: form.value.department,
        hourly: parseFloat(form.value.hourly),
        extra_hourly: form.value.extra_hourly ? parseFloat(form.value.extra_hourly) : null,
        lang: form.value.lang,
        holiday: form.value.holiday,
        project_ids: form.value.project_ids // This will be an array of numbers (project IDs)
    }, {
        onSuccess: () => {
            console.log('Employee updated successfully!');
            isEditing.value = false;
            isSubmitting.value = false;
        },
        onError: (errors) => {
            console.log('Validation errors:', errors);
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

const handleCancel = () => {
    if (isEditing.value) {
        // Cancel edit mode - revert to original data
        form.value = {
            employee_id: props.employee.employee_id,
            name: props.employee.name,
            email: props.employee.user.email,
            position: props.employee.position,
            department: props.employee.department,
            hourly: props.employee.hourly.toString(),
            extra_hourly: props.employee.extra_hourly ? props.employee.extra_hourly.toString() : '',
            lang: props.employee.user.lang || 'en',
            holiday: props.employee.holiday || 'ja',
            project_ids: props.employee.projects ? props.employee.projects.map(p => p.id) : []
        };
        isEditing.value = false;
    } else {
        // Cancel from view mode - go back to employees list
        router.get('/employees');
    }
};

// Helper function to get error message for a field
const getError = (field: string): string => {
    return errors.value[field] || '';
};

// Helper function to check if a field has an error
const hasError = (field: string): boolean => {
    return !!errors.value[field];
};

// Cleanup on component unmount
onUnmounted(() => {
    projectsOpen.value = false;
    projectSearchValue.value = '';
});
</script>

<template>
    <Head title="Employee Details" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4">
                    <Card class="border-0 shadow-none">
                        <CardHeader>
                            <CardTitle class="text-2xl font-bold">
                                {{ isEditing ? t('employees.Edit Employee') : 'Employee Details' }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6 pb-8">
                            <!-- View Mode -->
                            <template v-if="!isEditing">
                                <!-- Employee ID (only shown in view mode, not editable) -->
                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Employee ID') }}</Label>
                                    <div class="text-base font-mono">{{ props.employee.employee_id }}</div>
                                </div>

                                <!-- Row 1: Name, Email, Position -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Name') }}</Label>
                                        <div class="text-base">{{ props.employee.name }}</div>
                                    </div>

                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Email') }}</Label>
                                        <div class="text-base">{{ props.employee.user.email }}</div>
                                    </div>

                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Position') }}</Label>
                                        <div class="text-base">{{ props.employee.position }}</div>
                                    </div>
                                </div>

                                <!-- Row 2: Department, Hourly Rate, Extra Hourly Rate -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Department') }}</Label>
                                        <div class="text-base">{{ props.employee.department }}</div>
                                    </div>

                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Hourly') }}</Label>
                                        <div class="text-base">
                                            {{ new Intl.NumberFormat('en-US', {
                                                style: 'currency',
                                                currency: 'USD',
                                            }).format(props.employee.hourly) }}
                                        </div>
                                    </div>

                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Extra Hourly Rate') }}</Label>
                                        <div class="text-base">
                                            {{ props.employee.extra_hourly
                                                ? new Intl.NumberFormat('en-US', {
                                                    style: 'currency',
                                                    currency: 'USD',
                                                }).format(props.employee.extra_hourly)
                                                : 'Not set'
                                            }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Row 3: Language, Holiday, and Hire Date -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Language') }}</Label>
                                        <div class="text-base">{{ getLanguageLabel(props.employee.user.lang) }}</div>
                                    </div>

                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Holiday') }}</Label>
                                        <div class="text-base">{{ getHolidayLabel(props.employee.holiday) }}</div>
                                    </div>

                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">Hire Date</Label>
                                        <div class="text-base">
                                            {{ new Date(props.employee.created_at).toLocaleDateString('en-US', {
                                                year: 'numeric',
                                                month: 'long',
                                                day: 'numeric'
                                            }) }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Projects Display -->
                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('employees.Projects') }}</Label>
                                    <div v-if="props.employee.projects && props.employee.projects.length > 0" class="flex flex-wrap gap-2">
                                        <Badge
                                            v-for="project in props.employee.projects"
                                            :key="project.id"
                                            variant="secondary"
                                            class="text-sm"
                                        >
                                            {{ project.project_name }}
                                            <span v-if="project.project_code" class="ml-1 text-xs opacity-70">
                                                ({{ project.project_code }})
                                            </span>
                                        </Badge>
                                    </div>
                                    <div v-else class="text-base text-muted-foreground">
                                        No projects assigned
                                    </div>
                                </div>
                            </template>

                            <!-- Edit Mode -->
                            <template v-else>
                                <div class="space-y-8">
                                    <!-- Row 1: Name, Email, Position -->
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                        <div class="space-y-2">
                                            <Label for="name" :class="{ 'text-red-600': hasError('name') }">
                                                {{ t('employees.Name') }}
                                                <span class="text-red-500">*</span>
                                            </Label>
                                            <Input
                                                id="name"
                                                v-model="form.name"
                                                type="text"
                                                placeholder="Enter employee name"
                                                :class="{ 'border-red-500 focus:border-red-500': hasError('name') }"
                                            />
                                            <p v-if="hasError('name')" class="text-sm text-red-600 mt-1">
                                                {{ getError('name') }}
                                            </p>
                                        </div>

                                        <div class="space-y-2">
                                            <Label for="email" :class="{ 'text-red-600': hasError('email') }">
                                                {{ t('employees.Email') }}
                                                <span class="text-red-500">*</span>
                                            </Label>
                                            <Input
                                                id="email"
                                                v-model="form.email"
                                                type="email"
                                                placeholder="Enter email address"
                                                :class="{ 'border-red-500 focus:border-red-500': hasError('email') }"
                                            />
                                            <p v-if="hasError('email')" class="text-sm text-red-600 mt-1">
                                                {{ getError('email') }}
                                            </p>
                                        </div>

                                        <div class="space-y-2">
                                            <Label for="position" :class="{ 'text-red-600': hasError('position') }">
                                                {{ t('employees.Position') }}
                                                <span class="text-red-500">*</span>
                                            </Label>
                                            <Input
                                                id="position"
                                                v-model="form.position"
                                                type="text"
                                                placeholder="Enter job position"
                                                :class="{ 'border-red-500 focus:border-red-500': hasError('position') }"
                                            />
                                            <p v-if="hasError('position')" class="text-sm text-red-600 mt-1">
                                                {{ getError('position') }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Row 2: Department, Hourly Rate, Extra Hourly Rate -->
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                        <div class="space-y-2">
                                            <Label for="department" :class="{ 'text-red-600': hasError('department') }">
                                                {{ t('employees.Department') }}
                                                <span class="text-red-500">*</span>
                                            </Label>
                                            <Input
                                                id="department"
                                                v-model="form.department"
                                                type="text"
                                                placeholder="Enter department"
                                                :class="{ 'border-red-500 focus:border-red-500': hasError('department') }"
                                            />
                                            <p v-if="hasError('department')" class="text-sm text-red-600 mt-1">
                                                {{ getError('department') }}
                                            </p>
                                        </div>

                                        <div class="space-y-2">
                                            <Label for="hourly" :class="{ 'text-red-600': hasError('hourly') }">
                                                {{ t('employees.Hourly') }}
                                                <span class="text-red-500">*</span>
                                            </Label>
                                            <div class="relative">
                                                <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">$</span>
                                                <Input
                                                    id="hourly"
                                                    v-model="form.hourly"
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    placeholder="0.00"
                                                    class="pl-8"
                                                    :class="{ 'border-red-500 focus:border-red-500': hasError('hourly') }"
                                                />
                                            </div>
                                            <p v-if="hasError('hourly')" class="text-sm text-red-600 mt-1">
                                                {{ getError('hourly') }}
                                            </p>
                                            <p class="text-sm text-muted-foreground">
                                                Enter rate in USD
                                            </p>
                                        </div>

                                        <div class="space-y-2">
                                            <Label for="extra_hourly" :class="{ 'text-red-600': hasError('extra_hourly') }">
                                                {{ t('employees.Extra Hourly Rate') }}
                                            </Label>
                                            <div class="relative">
                                                <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">$</span>
                                                <Input
                                                    id="extra_hourly"
                                                    v-model="form.extra_hourly"
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    placeholder="0.00"
                                                    class="pl-8"
                                                    :class="{ 'border-red-500 focus:border-red-500': hasError('extra_hourly') }"
                                                />
                                            </div>
                                            <p v-if="hasError('extra_hourly')" class="text-sm text-red-600 mt-1">
                                                {{ getError('extra_hourly') }}
                                            </p>
                                            <p class="text-sm text-muted-foreground">
                                                Optional overtime rate
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Row 3: Employee ID, Language, Holiday -->
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                         <div class="space-y-2">
                                            <Label for="projects">{{ t('employees.Projects') }}</Label>

                                            <!-- Projects Combobox -->
                                            <Popover v-model:open="projectsOpen">
                                                <PopoverTrigger as-child>
                                                    <Button
                                                        variant="outline"
                                                        role="combobox"
                                                        :aria-expanded="projectsOpen"
                                                        class="w-full justify-between"
                                                        :class="{ 'border-red-500': hasError('project_ids') }"
                                                        :disabled="isSubmitting || !props.projects || props.projects.length === 0"
                                                    >
                                                        <span v-if="selectedProjects.length === 0" class="text-muted-foreground">
                                                            {{ !props.projects || props.projects.length === 0 ? 'No projects available' : t('employees.Select Projects') }}
                                                        </span>
                                                        <span v-else class="text-left">
                                                            {{ selectedProjects.length }} project{{ selectedProjects.length === 1 ? '' : 's' }} selected
                                                        </span>
                                                        <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                    </Button>
                                                </PopoverTrigger>
                                                <PopoverContent class="w-[400px] p-0" align="start">
                                                    <Command v-if="props.projects && props.projects.length > 0">
                                                        <CommandInput
                                                            v-model:value="projectSearchValue"
                                                            placeholder="Search projects..."
                                                        />
                                                        <CommandEmpty>
                                                            <div v-if="filteredProjects.length === 0 && projectSearchValue">
                                                                No projects found matching "{{ projectSearchValue }}"
                                                            </div>
                                                            <div v-else>
                                                                All available projects are already selected
                                                            </div>
                                                        </CommandEmpty>
                                                        <CommandGroup>
                                                            <CommandList class="max-h-[200px] overflow-y-auto">
                                                                <CommandItem
                                                                    v-for="project in filteredProjects"
                                                                    :key="project.id"
                                                                    :value="`${project.project_name}-${project.id}`"
                                                                    @select="selectProject(project)"
                                                                    class="cursor-pointer"
                                                                >
                                                                    <Check
                                                                        :class="cn(
                                                                            'mr-2 h-4 w-4',
                                                                            form.project_ids.includes(project.id) ? 'opacity-100' : 'opacity-0'
                                                                        )"
                                                                    />
                                                                    <div class="flex flex-col flex-1">
                                                                        <span class="font-medium">{{ project.project_name }}</span>
                                                                        <span class="text-sm text-muted-foreground">
                                                                            ID: {{ project.id }} | Code: {{ project.project_code }} | Status: {{ project.status }}
                                                                        </span>
                                                                    </div>
                                                                </CommandItem>
                                                            </CommandList>
                                                        </CommandGroup>
                                                    </Command>
                                                    <div v-else class="p-4 text-center text-muted-foreground">
                                                        No projects available
                                                    </div>
                                                </PopoverContent>
                                            </Popover>

                                            <!-- Selected Projects Display -->
                                            <div v-if="selectedProjects.length > 0" class="flex flex-wrap gap-2 mt-2">
                                                <Badge
                                                    v-for="project in selectedProjects"
                                                    :key="`badge-${project.id}`"
                                                    variant="secondary"
                                                    class="text-sm flex items-center gap-1"
                                                >
                                                    <span>{{ project.project_name }} ({{ project.project_code }})</span>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        class="h-auto p-0 ml-1 text-muted-foreground hover:text-foreground"
                                                        @click="removeProject(project.id)"
                                                        :disabled="isSubmitting"
                                                    >
                                                        <X class="h-3 w-3" />
                                                    </Button>
                                                </Badge>
                                            </div>
                                            <div v-else class="text-sm text-muted-foreground mt-2">
                                                No projects selected. Current project_ids: {{ JSON.stringify(form.project_ids) }}
                                            </div>

                                            <p v-if="hasError('project_ids')" class="text-sm text-red-600 mt-1">
                                                {{ getError('project_ids') }}
                                            </p>
                                        </div>
                                        <div class="space-y-2">
                                            <Label for="employee_id" :class="{ 'text-red-600': hasError('employee_id') }">
                                                {{ t('employees.Employee ID') }}
                                                <span class="text-red-500">*</span>
                                            </Label>
                                            <Input
                                                id="employee_id"
                                                v-model="form.employee_id"
                                                type="text"
                                                placeholder="Enter employee ID"
                                                :class="{ 'border-red-500 focus:border-red-500': hasError('employee_id') }"
                                            />
                                            <p v-if="hasError('employee_id')" class="text-sm text-red-600 mt-1">
                                                {{ getError('employee_id') }}
                                            </p>
                                        </div>

                                        <div class="space-y-2">
                                            <Label>{{ t('employees.Language') }} <span class="text-red-500">*</span></Label>
                                            <RadioGroup
                                                v-model="form.lang"
                                                class="flex flex-row flex-wrap gap-4"
                                                :disabled="isSubmitting"
                                            >
                                                <div
                                                    v-for="option in languageOptions"
                                                    :key="option.value"
                                                    class="flex items-center space-x-2"
                                                >
                                                    <RadioGroupItem
                                                        :id="`lang-${option.value}`"
                                                        :value="option.value"
                                                        :class="{ 'border-red-500': hasError('lang') }"
                                                    />
                                                    <Label
                                                        :for="`lang-${option.value}`"
                                                        class="text-sm font-normal cursor-pointer"
                                                    >
                                                        {{ option.label }}
                                                    </Label>
                                                </div>
                                            </RadioGroup>
                                            <p v-if="hasError('lang')" class="text-sm text-red-500">
                                                {{ getError('lang') }}
                                            </p>
                                        </div>

                                        <div class="space-y-2">
                                            <Label for="holiday">{{ t('employees.Holiday') }} <span class="text-red-500">*</span></Label>
                                            <Select
                                                v-model="form.holiday"
                                                :disabled="isSubmitting"
                                            >
                                                <SelectTrigger
                                                    id="holiday"
                                                    :class="{ 'border-red-500': hasError('holiday') } + ' w-full'"
                                                >
                                                    <SelectValue placeholder="Select holiday region" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem
                                                        v-for="option in holidayOptions"
                                                        :key="option.value"
                                                        :value="option.value"
                                                    >
                                                        {{ option.label }}
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                            <p v-if="hasError('holiday')" class="text-sm text-red-500">
                                                {{ getError('holiday') }}
                                            </p>
                                            <p class="text-sm text-muted-foreground">
                                                Select the holiday calendar to apply
                                            </p>
                                        </div>
                                    </div>
                                </div>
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
                            {{ t('general.Edit') }}
                        </Button>
                        <Button
                            variant="outline"
                            class="flex-1"
                            @click="handleCancel"
                        >
                            {{ t('general.Back To List') }}
                        </Button>
                    </template>

                    <!-- Edit Mode Buttons -->
                    <template v-else>
                        <Button
                            @click="handleUpdate"
                            class="flex-1"
                            :disabled="isSubmitting"
                        >
                            {{ isSubmitting ? 'Updating...' : t('general.Update') }}
                        </Button>
                        <Button
                            variant="outline"
                            class="flex-1"
                            @click="handleCancel"
                            :disabled="isSubmitting"
                        >
                            {{ t('general.Cancel') }}
                        </Button>
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
