<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { AlertCircle } from 'lucide-vue-next';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Projects',
        href: '/projects',
    },
    {
        title: 'Creation',
        href: '/projects/create',
    },
];

// Inertia form setup
const form = useForm({
    project_name: '',
    project_code: '',
    budget_amount: ''
});

const handleSubmit = () => {
    form.post('/projects', {
        onSuccess: () => {
            // Redirect will be handled by the server response
            console.log('Project created successfully!');
        },
        onError: (errors) => {
            console.error('Form validation errors:', errors);
        }
    });
};

const handleCancel = () => {
    if (form.isDirty) {
        if (confirm('You have unsaved changes. Are you sure you want to leave?')) {
            form.get('/projects');
        }
    } else {
        form.get('/projects');
    }
};
</script>

<template>
    <Head title="Create Project" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4">
                    <Card class="border-0 shadow-none">
                        <CardHeader>
                            <CardTitle class="text-2xl font-bold">{{t('project.Create Project')}}</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6 pb-8">
                            <!-- Show general errors if any -->
                            <Alert v-if="Object.keys(form.errors).length > 0" variant="destructive">
                                <AlertCircle class="h-4 w-4" />
                                <AlertDescription>
                                    Please correct the errors below and try again.
                                </AlertDescription>
                            </Alert>

                            <form @submit.prevent="handleSubmit" class="space-y-6">
                                <!-- Project Name Field -->
                                <div class="space-y-2">
                                    <Label for="project_name">{{t('project.Project Name')}} <span class="text-red-500">*</span></Label>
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
                        :disabled="form.processing || !form.project_name || !form.project_code || !form.budget_amount"
                    >
                        <span v-if="form.processing">Creating...</span>
                        <span v-else>{{ t('project.Create Project') }}</span>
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

