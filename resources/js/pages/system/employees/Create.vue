<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription } from '@/components/ui/alert';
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
import { AlertCircle, Check, ChevronsUpDown, X } from 'lucide-vue-next';
import { ref, computed, nextTick, onUnmounted } from 'vue';
import { cn } from '@/lib/utils';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
// Define project interface
interface Project {
    id: number;
    project_name: string;
    project_code?: string;
    budget_amount?: string;
    status?: string;
    created_at?: string;
    updated_at?: string;
    deleted_at?: string | null;
}

// Props
interface Props {
    projects: Project[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Employee',
        href: '/employees',
    },
    {
        title: 'Creation',
        href: '/employees/create',
    },
];

// Inertia form setup - now includes lang field and holiday field
const form = useForm({
    name: '',
    email: '',
    hourly: '',
    extra_hourly: '',
    position: '',
    department: '',
    project_ids: [] as number[],
    employee_id: '',
    lang: 'en', // Default language
    holiday: 'ja' // Default holiday setting
});

// Language options
const languageOptions = [
    { value: 'en', label: 'English' },
    { value: 'ja', label: '日本語' }
];

// Holiday options
const holidayOptions = [
    { value: 'mm', label: 'Myanmar' },
    { value: 'ja', label: 'Japan' }
];

// Projects autocomplete state
const projectsOpen = ref(false);
const projectSearchValue = ref('');

// Computed properties for projects handling
const selectedProjects = computed(() =>
    props.projects.filter(project => form.project_ids.includes(project.id))
);

const filteredProjects = computed(() =>
    props.projects.filter(project =>
        project.project_name.toLowerCase().includes(projectSearchValue.value.toLowerCase()) &&
        !form.project_ids.includes(project.id)
    )
);

// Project selection handlers with better error handling
const selectProject = async (project: Project) => {
    if (!form.project_ids.includes(project.id)) {
        form.project_ids.push(project.id);
    }

    // Use nextTick to ensure DOM updates are complete
    await nextTick();
    projectSearchValue.value = '';
    projectsOpen.value = false;
};

const removeProject = (projectId: number) => {
    const index = form.project_ids.indexOf(projectId);
    if (index > -1) {
        form.project_ids.splice(index, 1);
    }
};

const handleSubmit = () => {
    // Prevent double submission
    if (form.processing) return;

    form.post('/employees', {
        onSuccess: () => {
            console.log('Employee created successfully!');
        },
        onError: (errors) => {
            console.error('Form validation errors:', errors);
        }
    });
};

const handleCancel = () => {
    if (form.isDirty) {
        if (confirm('You have unsaved changes. Are you sure you want to leave?')) {
            form.get('/employees');
        }
    } else {
        form.get('/employees');
    }
};

// Cleanup on component unmount
onUnmounted(() => {
    projectsOpen.value = false;
    projectSearchValue.value = '';
});
</script>

<template>
    <Head title="Create Employee" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4">
                    <Card class="border-0 shadow-none">
                        <CardHeader>
                            <CardTitle class="text-2xl font-bold">{{ t('employees.Add Employee') }}</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6 pb-8">
                            <!-- Show general errors if any -->
                            <Alert v-if="Object.keys(form.errors).length > 0" variant="destructive">
                                <AlertCircle class="h-4 w-4" />
                                <AlertDescription>
                                    {{ t('employees.employee_text') }}
                                </AlertDescription>
                            </Alert>

                            <form @submit.prevent="handleSubmit" class="space-y-8">
                                <!-- Row 1: Name, Email, Position -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <!-- Name Field -->
                                    <div class="space-y-2">
                                        <Label for="name">{{t('employees.Name')}} <span class="text-red-500">*</span></Label>
                                        <Input
                                            id="name"
                                            v-model="form.name"
                                            type="text"
                                            placeholder="Enter employee name"
                                            :class="{ 'border-red-500': form.errors.name }"
                                            :disabled="form.processing"
                                            required
                                        />
                                        <p v-if="form.errors.name" class="text-sm text-red-500">
                                            {{ form.errors.name }}
                                        </p>
                                    </div>

                                    <!-- Email Field -->
                                    <div class="space-y-2">
                                        <Label for="email">{{t('employees.Email')}} <span class="text-red-500">*</span></Label>
                                        <Input
                                            id="email"
                                            v-model="form.email"
                                            type="email"
                                            placeholder="Enter email address"
                                            :class="{ 'border-red-500': form.errors.email }"
                                            :disabled="form.processing"
                                            required
                                        />
                                        <p v-if="form.errors.email" class="text-sm text-red-500">
                                            {{ form.errors.email }}
                                        </p>
                                    </div>

                                    <!-- Position Field -->
                                    <div class="space-y-2">
                                        <Label for="position">{{t('employees.Position')}} <span class="text-red-500">*</span></Label>
                                        <Input
                                            id="position"
                                            v-model="form.position"
                                            type="text"
                                            placeholder="Enter job position"
                                            :class="{ 'border-red-500': form.errors.position }"
                                            :disabled="form.processing"
                                            required
                                        />
                                        <p v-if="form.errors.position" class="text-sm text-red-500">
                                            {{ form.errors.position }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Row 2: Department, Hourly Rate, Extra Hourly Rate -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <!-- Department Field -->
                                    <div class="space-y-2">
                                        <Label for="department">{{t('employees.Department')}} <span class="text-red-500">*</span></Label>
                                        <Input
                                            id="department"
                                            v-model="form.department"
                                            type="text"
                                            placeholder="Enter department"
                                            :class="{ 'border-red-500': form.errors.department }"
                                            :disabled="form.processing"
                                            required
                                        />
                                        <p v-if="form.errors.department" class="text-sm text-red-500">
                                            {{ form.errors.department }}
                                        </p>
                                    </div>

                                    <!-- Hourly Rate Field -->
                                    <div class="space-y-2">
                                        <Label for="hourly">{{t('employees.Hourly')}} <span class="text-red-500">*</span></Label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">¥</span>
                                            <Input
                                                id="hourly"
                                                v-model="form.hourly"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                placeholder="0.00"
                                                class="pl-8"
                                                :class="{ 'border-red-500': form.errors.hourly }"
                                                :disabled="form.processing"
                                                required
                                            />
                                        </div>
                                        <p v-if="form.errors.hourly" class="text-sm text-red-500">
                                            {{ form.errors.hourly }}
                                        </p>
                                        <p class="text-sm text-muted-foreground">
                                            Enter rate in JPY
                                        </p>
                                    </div>

                                    <!-- Extra Hourly Rate Field -->
                                    <div class="space-y-2">
                                        <Label for="extra_hourly">{{t('employees.Extra Hourly Rate')}}</Label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">¥</span>
                                            <Input
                                                id="extra_hourly"
                                                v-model="form.extra_hourly"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                placeholder="0.00"
                                                class="pl-8"
                                                :class="{ 'border-red-500': form.errors.extra_hourly }"
                                                :disabled="form.processing"
                                            />
                                        </div>
                                        <p v-if="form.errors.extra_hourly" class="text-sm text-red-500">
                                            {{ form.errors.extra_hourly }}
                                        </p>
                                        <p class="text-sm text-muted-foreground">
                                            Optional overtime rate
                                        </p>
                                    </div>
                                </div>

                                <!-- Row 3: Projects, Employee ID -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <!-- Projects Field -->
                                    <div class="space-y-2">
                                        <Label for="projects">{{ t('employees.Projects') }}</Label>

                                        <!-- Projects Combobox with key for better re-rendering -->
                                        <Popover v-model:open="projectsOpen" :key="`popover-${selectedProjects.length}`">
                                            <PopoverTrigger as-child>
                                                <Button
                                                    variant="outline"
                                                    role="combobox"
                                                    :aria-expanded="projectsOpen"
                                                    class="w-full justify-between"
                                                    :class="{ 'border-red-500': form.errors.project_ids }"
                                                    :disabled="form.processing"
                                                >
                                                    <span v-if="selectedProjects.length === 0" class="text-muted-foreground">
                                                        {{t('employees.Select Projects')}}
                                                    </span>
                                                    <span v-else class="text-left">
                                                        {{ selectedProjects.length }} project{{ selectedProjects.length === 1 ? '' : 's' }} selected
                                                    </span>
                                                    <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                </Button>
                                            </PopoverTrigger>
                                            <PopoverContent class="w-full p-0" align="start">
                                                <Command>
                                                    <CommandInput
                                                        v-model:value="projectSearchValue"
                                                        placeholder="Search projects..."
                                                    />
                                                    <CommandEmpty>No projects found.</CommandEmpty>
                                                    <CommandGroup>
                                                        <CommandList>
                                                            <CommandItem
                                                                v-for="project in filteredProjects"
                                                                :key="project.id"
                                                                :value="project.project_name"
                                                                @select="selectProject(project)"
                                                                class="cursor-pointer"
                                                            >
                                                                <Check
                                                                    :class="cn(
                                                                        'mr-2 h-4 w-4',
                                                                        form.project_ids.includes(project.id) ? 'opacity-100' : 'opacity-0'
                                                                    )"
                                                                />
                                                                <div class="flex flex-col">
                                                                    <span>{{ project.project_name }}</span>
                                                                    <span v-if="project.project_code" class="text-sm text-muted-foreground">
                                                                        {{ project.project_code }} • {{ project.status }}
                                                                    </span>
                                                                </div>
                                                            </CommandItem>
                                                        </CommandList>
                                                    </CommandGroup>
                                                </Command>
                                            </PopoverContent>
                                        </Popover>

                                        <!-- Selected Projects Display -->
                                        <div v-if="selectedProjects.length > 0" class="flex flex-wrap gap-2 mt-2">
                                            <Badge
                                                v-for="project in selectedProjects"
                                                :key="`badge-${project.id}`"
                                                variant="secondary"
                                                class="text-sm"
                                            >
                                                {{ project.project_name }}
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    class="ml-1 h-auto p-0 text-muted-foreground hover:text-foreground"
                                                    @click="removeProject(project.id)"
                                                    :disabled="form.processing"
                                                >
                                                    <X class="h-3 w-3" />
                                                </Button>
                                            </Badge>
                                        </div>

                                        <p v-if="form.errors.project_ids" class="text-sm text-red-500">
                                            {{ form.errors.project_ids }}
                                        </p>
                                    </div>

                                    <!-- Employee ID Field -->
                                    <div class="space-y-2">
                                        <Label for="employee_id">{{t('employees.Employee ID')}}</Label>
                                        <Input
                                            id="employee_id"
                                            v-model="form.employee_id"
                                            type="text"
                                            placeholder="Enter Employee ID"
                                            :class="{ 'border-red-500': form.errors.employee_id }"
                                            :disabled="form.processing"
                                        />
                                        <p v-if="form.errors.employee_id" class="text-sm text-red-500">
                                            {{ form.errors.employee_id }}
                                        </p>
                                    </div>

                                    <div class="space-y-2">
                                        <Label>{{t('employees.Language')}} <span class="text-red-500">*</span></Label>
                                        <RadioGroup
                                            v-model="form.lang"
                                            class="flex flex-row space-x-4"
                                            :disabled="form.processing"
                                        >
                                            <div
                                                v-for="option in languageOptions"
                                                :key="option.value"
                                                class="flex items-center space-x-2"
                                            >
                                                <RadioGroupItem
                                                    :id="`lang-${option.value}`"
                                                    :value="option.value"
                                                    :class="{ 'border-red-500': form.errors.lang }"
                                                />
                                                <Label
                                                    :for="`lang-${option.value}`"
                                                    class="text-sm font-normal cursor-pointer"
                                                >
                                                    {{ option.label }}
                                                </Label>
                                            </div>
                                        </RadioGroup>
                                        <p v-if="form.errors.lang" class="text-sm text-red-500">
                                            {{ form.errors.lang }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Row 4: Language and Holiday -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <!-- Language Field -->


                                    <!-- Holiday Field -->
                                    <div class="space-y-2">
                                        <Label for="holiday">{{t('employees.Holiday')}} <span class="text-red-500">*</span></Label>
                                        <Select
                                            v-model="form.holiday"
                                            :disabled="form.processing"
                                        >
                                            <SelectTrigger
                                                id="holiday"
                                                :class="{ 'border-red-500': form.errors.holiday } + ' w-full'"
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
                                        <p v-if="form.errors.holiday" class="text-sm text-red-500">
                                            {{ form.errors.holiday }}
                                        </p>
                                    </div>
                                </div>
                            </form>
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
                        :disabled="form.processing || !form.name || !form.email || !form.hourly || !form.position || !form.department || !form.lang || !form.holiday"
                    >
                        <span v-if="form.processing">Creating...</span>
                        <span v-else>{{ t('employees.Add Employee') }}</span>
                    </Button>
                    <Button
                        variant="outline"
                        class="flex-1"
                        @click="handleCancel"
                        :disabled="form.processing"
                    >
                        {{ t('general.Cancel') }}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
