<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { AlertCircle } from 'lucide-vue-next';
import FileUpload from '@/components/FileUpload.vue';
import { watch } from 'vue';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Expenses',
        href: '/expenses',
    },
    {
        title: 'Creation',
        href: '/expenses/create',
    },
];

// Expense types
const expenseTypes = [
    { value: 'transportation', label: 'Transportation' },
    { value: 'purchases/other', label: 'Purchases/Other' }
];

// Transportation methods
const transportationMethods = [
    { value: 'taxi', label: 'Taxi' },
    { value: 'bus', label: 'Bus' },
    { value: 'train', label: 'Train' },
    { value: 'flight', label: 'Flight' },
    { value: 'rental_car', label: 'Rental Car' },
    { value: 'gas', label: 'Gas/Fuel' },
    { value: 'parking', label: 'Parking' },
    { value: 'other', label: 'Other' }
];

// Inertia form setup
const form = useForm({
    type: '',
    method: '',
    summary: '',
    amount: '',
    files: [] as File[]
});

const handleSubmit = () => {
    form.post('/expenses', {
        onSuccess: () => {
            console.log('Expense created successfully!');
        },
        onError: (errors) => {
            console.error('Form validation errors:', errors);
        }
    });
};

const handleCancel = () => {
    if (form.isDirty) {
        if (confirm('You have unsaved changes. Are you sure you want to leave?')) {
            form.get('/expenses');
        }
    } else {
        form.get('/expenses');
    }
};

const handleFilesUpdate = (files: File[]) => {
    form.files = files;
};

const isFormValid = () => {
    const baseValid = form.type && form.summary.trim() && form.amount && parseFloat(form.amount) > 0;

    // For transportation type, method is also required
    if (form.type === 'transportation') {
        return baseValid && form.method;
    }

    return baseValid;
};

// Watch for type changes and clear method when switching from transportation
watch(() => form.type, (newType) => {
    if (newType !== 'transportation') {
        form.method = '';
    }
});
</script>

<template>
    <Head :title="t('attendances.Create Expense')" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4">
                    <Card class="border-0 shadow-none">
                        <CardHeader>
                            <CardTitle class="text-2xl font-bold">{{ t('attendances.Create Expense') }}</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6 pb-8">
                            <!-- Show general errors if any -->
                            <Alert v-if="Object.keys(form.errors).length > 0" variant="destructive">
                                <AlertCircle class="h-4 w-4" />
                                <AlertDescription>
                                    {{ t('employees.employee_text') }}
                                </AlertDescription>
                            </Alert>

                            <form @submit.prevent="handleSubmit" enctype="multipart/form-data">
                                <!-- Grid Container - Dynamic columns based on expense type -->
                                <div :class="form.type === 'transportation' ? 'grid grid-cols-3 gap-4' : 'grid grid-cols-2 gap-4'">
                                    <!-- First Row: Type, Method (conditional), Amount -->
                                    <!-- Expense Type Field -->
                                    <div class="space-y-2">
                                        <Label for="type">{{ t('attendances.Expense Type') }} <span class="text-red-500">*</span></Label>
                                        <Select v-model="form.type" :disabled="form.processing">
                                            <SelectTrigger class="w-full" :class="{ 'border-red-500': form.errors.type }">
                                                <SelectValue placeholder="Select expense type" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="type in expenseTypes"
                                                    :key="type.value"
                                                    :value="type.value"
                                                >
                                                    {{ type.label }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p v-if="form.errors.type" class="text-sm text-red-500">
                                            {{ form.errors.type }}
                                        </p>
                                    </div>

                                    <!-- Method Field - Only show for transportation -->
                                    <div v-if="form.type === 'transportation'" class="space-y-2">
                                        <Label for="method">{{ t('attendances.Method') }} <span class="text-red-500">*</span></Label>
                                        <Select v-model="form.method" :disabled="form.processing">
                                            <SelectTrigger class="w-full" :class="{ 'border-red-500': form.errors.method }">
                                                <SelectValue placeholder="Select method" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="method in transportationMethods"
                                                    :key="method.value"
                                                    :value="method.value"
                                                >
                                                    {{ method.label }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p v-if="form.errors.method" class="text-sm text-red-500">
                                            {{ form.errors.method }}
                                        </p>
                                    </div>

                                    <!-- Amount Field -->
                                    <div class="space-y-2">
                                        <Label for="amount">{{ t('attendances.Amount') }} <span class="text-red-500">*</span></Label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">¥</span>
                                            <Input
                                                id="amount"
                                                v-model="form.amount"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                placeholder="0.00"
                                                class="w-full pl-8"
                                                :class="{ 'border-red-500': form.errors.amount }"
                                                :disabled="form.processing"
                                                required
                                            />
                                        </div>
                                        <p v-if="form.errors.amount" class="text-sm text-red-500">
                                            {{ form.errors.amount }}
                                        </p>
                                    </div>

                                    <!-- Second Row: Summary Field (Full Width) -->
                                    <div :class="form.type === 'transportation' ? 'col-span-3' : 'col-span-2'" class="space-y-2">
                                        <Label for="summary">{{ t('attendances.Description') }} <span class="text-red-500">*</span></Label>
                                        <Textarea
                                            id="summary"
                                            v-model="form.summary"
                                            placeholder="Describe the expense details..."
                                            :rows="6"
                                            class="w-full resize-none"
                                            :class="{ 'border-red-500': form.errors.summary }"
                                            :disabled="form.processing"
                                            required
                                        />
                                        <p v-if="form.errors.summary" class="text-sm text-red-500">
                                            {{ form.errors.summary }}
                                        </p>
                                    </div>

                                    <!-- Third Row: File Upload Field (Full Width) -->
                                    <div :class="form.type === 'transportation' ? 'col-span-3' : 'col-span-2'" class="space-y-2">
                                        <Label>{{ t('attendances.Supporting Documents') }}</Label>
                                        <FileUpload
                                            :files="form.files"
                                            @update:files="handleFilesUpdate"
                                            :disabled="form.processing"
                                            :error="form.errors.files"
                                            class="w-full"
                                        />
                                        <p v-if="form.errors.files" class="text-sm text-red-500">
                                            {{ form.errors.files }}
                                        </p>
                                        <!-- <p class="text-sm text-muted-foreground">
                                            Upload receipts, invoices, or other supporting documents (max 2MB per file)
                                        </p> -->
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
                        :disabled="form.processing || !isFormValid()"
                    >
                        <span v-if="form.processing">Creating...</span>
                        <span v-else>{{ t('attendances.Create Expense') }}</span>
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
