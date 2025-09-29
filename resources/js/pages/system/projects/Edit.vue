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
import { ref, onMounted } from 'vue';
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
    project: Project;
}

// Define props to receive project data from Laravel controller
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Projects',
        href: '/projects',
    },
    {
        title: 'Details',
        href: `/projects/${props.project.id}`,
    },
];

// Inertia form setup
const form = useForm({
    project_name: '',
    project_code: '',
    budget_amount: ''
});

// Edit mode state
const isEditing = ref(false);

// Initialize form with project data
onMounted(() => {
    form.project_name = props.project.project_name;
    form.project_code = props.project.project_code;
    form.budget_amount = props.project.budget_amount.toString();
});

const handleEdit = () => {
    isEditing.value = true;
    // Reset form to current project data when entering edit mode
    form.project_name = props.project.project_name;
    form.project_code = props.project.project_code;
    form.budget_amount = props.project.budget_amount.toString();
    form.clearErrors();
};

const handleUpdate = () => {
    form.put(`/projects/${props.project.id}`, {
        onSuccess: () => {
            isEditing.value = false;
            console.log('Project updated successfully!');
        },
        onError: (errors) => {
            console.error('Form validation errors:', errors);
        }
    });
};

const handleCancel = () => {
    if (isEditing.value) {
        // Cancel edit mode - revert to original data
        form.project_name = props.project.project_name;
        form.project_code = props.project.project_code;
        form.budget_amount = props.project.budget_amount.toString();
        form.clearErrors();
        isEditing.value = false;
    } else {
        // Cancel from view mode - go back to projects list
        router.get('/projects');
    }
};
</script>

<template>
    <Head :title="t('project.Project Details')" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4">
                    <Card class="border-0 shadow-none">
                        <CardHeader>
                            <CardTitle class="text-2xl font-bold">
                                {{ isEditing ? t('project.Edit Project') : t('project.Project Details') }}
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
                                <!-- Project ID (only shown in view mode, not editable) -->
                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">Project ID</Label>
                                    <div class="text-base">#{{ props.project.id }}</div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{t('project.Project Code')}}</Label>
                                    <div class="text-base font-mono">{{ props.project.project_code }}</div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('project.Project Name') }}</Label>
                                    <div class="text-base">{{ props.project.project_name }}</div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('project.Budget Amount') }}</Label>
                                    <div class="text-base font-medium">
                                        {{ new Intl.NumberFormat('en-US', {
                                            style: 'currency',
                                            currency: 'JPY',
                                        }).format(props.project.budget_amount) }}
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('project.Status') }}</Label>
                                    <div class="text-base">{{ props.project.status }}</div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('project.Created Date') }}</Label>
                                    <div class="text-base">
                                        {{ new Date(props.project.created_at).toLocaleDateString('en-US', {
                                            year: 'numeric',
                                            month: 'long',
                                            day: 'numeric'
                                        }) }}
                                    </div>
                                </div>
                            </template>

                            <!-- Edit Mode (Project ID is not shown/editable) -->
                            <template v-else>
                                <form @submit.prevent="handleUpdate" class="space-y-6">
                                    <!-- Project Name Field -->
                                    <div class="space-y-2">
                                        <Label for="project_name">{{ t('project.Project Name') }} <span class="text-red-500">*</span></Label>
                                        <Input
                                            id="project_name"
                                            v-model="form.project_name"
                                            type="text"
                                            placeholder="Enter project name"
                                            class="max-w-md"
                                            :class="{ 'border-red-500': form.errors.project_name }"
                                            :disabled="form.processing"
                                            required
                                        />
                                        <p v-if="form.errors.project_name" class="text-sm text-red-500">
                                            {{ form.errors.project_name }}
                                        </p>
                                    </div>

                                    <!-- Project Code Field -->
                                    <div class="space-y-2">
                                        <Label for="project_code">{{ t('project.Project Code') }} <span class="text-red-500">*</span></Label>
                                        <Input
                                            id="project_code"
                                            v-model="form.project_code"
                                            type="text"
                                            placeholder="Enter project code (e.g., PRJ-2024-001)"
                                            class="max-w-md"
                                            :class="{ 'border-red-500': form.errors.project_code }"
                                            :disabled="form.processing"
                                            required
                                        />
                                        <p v-if="form.errors.project_code" class="text-sm text-red-500">
                                            {{ form.errors.project_code }}
                                        </p>
                                    </div>

                                    <!-- Budget Amount Field -->
                                    <div class="space-y-2">
                                        <Label for="budget_amount">{{ t('project.Budget Amount') }} <span class="text-red-500">*</span></Label>
                                        <div class="relative max-w-md">
                                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">¥</span>
                                            <Input
                                                id="budget_amount"
                                                v-model="form.budget_amount"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                placeholder="0.00"
                                                class="pl-8"
                                                :class="{ 'border-red-500': form.errors.budget_amount }"
                                                :disabled="form.processing"
                                                required
                                            />
                                        </div>
                                        <p v-if="form.errors.budget_amount" class="text-sm text-red-500">
                                            {{ form.errors.budget_amount }}
                                        </p>
                                        <!-- <p class="text-sm text-muted-foreground">
                                            Enter the budget amount in USD
                                        </p> -->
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
                            {{ t('project.Edit Project') }}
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
                            :disabled="form.processing || !form.project_name || !form.project_code || !form.budget_amount"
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
                            {{ t('general.Cancel') }}
                        </Button>
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>


