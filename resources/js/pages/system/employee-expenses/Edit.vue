<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { AlertCircle } from 'lucide-vue-next';
import FileUpload from '@/components/FileUpload.vue';
import { ref, onMounted, watch } from 'vue';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
// Document interface for Spatie MediaLibrary
interface Document {
    id: number;
    name: string;
    file_name: string;
    mime_type: string;
    size: number;
    original_url: string;
}

// Expense interface
interface Expense {
    id: number;
    type: string;
    method: string;
    amount: number;
    summary: string;
    created_at: string;
    documents: Document[];
}

interface Props {
    expense: Expense;
}

// Define props to receive expense data from Laravel controller
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Expenses',
        href: '/expenses',
    },
    {
        title: 'Details',
        href: `/expenses/${props.expense.id}`,
    },
];

// Expense types
const expenseTypes = [
    { value: 'transportation', label: 'Transportation' },
    { value: 'purchases', label: 'Purchases/Other' }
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
    amount: '',
    summary: '',
    files: [] as File[]
});

// Edit mode state
const isEditing = ref(false);

// Initialize form with expense data
onMounted(() => {
    form.type = props.expense.type;
    form.method = props.expense.method;
    form.amount = props.expense.amount.toString();
    form.summary = props.expense.summary;
});

const handleEdit = () => {
    isEditing.value = true;
    // Reset form to current expense data when entering edit mode
    form.type = props.expense.type;
    form.method = props.expense.method;
    form.amount = props.expense.amount.toString();
    form.summary = props.expense.summary;
    form.files = [];
    form.clearErrors();
};

const handleUpdate = () => {
    form.put(`/expenses/${props.expense.id}`, {
        onSuccess: () => {
            isEditing.value = false;
            console.log('Expense updated successfully!');
        },
        onError: (errors) => {
            console.error('Form validation errors:', errors);
        }
    });
};

const handleCancel = () => {
    if (isEditing.value) {
        // Cancel edit mode - revert to original data
        form.type = props.expense.type;
        form.method = props.expense.method;
        form.amount = props.expense.amount.toString();
        form.summary = props.expense.summary;
        form.files = [];
        form.clearErrors();
        isEditing.value = false;
    } else {
        // Cancel from view mode - go back to expenses list
        router.get('/expenses');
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

// Helper function to get expense type label
const getExpenseTypeLabel = (value: string) => {
    return expenseTypes.find(type => type.value === value)?.label || value;
};

// Helper function to get transportation method label
const getTransportationMethodLabel = (value: string) => {
    return transportationMethods.find(method => method.value === value)?.label || value;
};

// Helper function to format file size
const formatFileSize = (bytes: number): string => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};

// Helper function to get file icon based on mime type
const getFileIcon = (mimeType: string): string => {
    if (mimeType.startsWith('image/')) return '🖼️';
    if (mimeType.includes('pdf')) return '📄';
    if (mimeType.includes('word') || mimeType.includes('document')) return '📝';
    if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) return '📊';
    return '📎';
};

// Helper function to open document in new tab
const openDocument = (url: string) => {
    (window as any).open(url, '_blank');
};
</script>

<template>
    <Head :title="t('attendances.Expense Details')" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <!-- Main content container with flexbox -->
        <div class="flex-1 flex flex-col min-h-0">
            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <div class="p-4">
                    <Card class="border-0 shadow-none">
                        <CardHeader>
                            <CardTitle class="text-2xl font-bold">
                                {{ isEditing ? t('attendances.Edit Expense') : t('attendances.Expense Details') }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6 pb-8">
                            <!-- Show general errors if any -->
                            <Alert v-if="isEditing && Object.keys(form.errors).length > 0" variant="destructive">
                                <AlertCircle class="h-4 w-4" />
                                <AlertDescription>
                                    {{ t('employees.employee_text') }}
                                </AlertDescription>
                            </Alert>

                            <!-- View Mode -->
                            <template v-if="!isEditing">
                                <!-- Expense details in same row -->
                                <div :class="props.expense.method ? 'grid grid-cols-4 gap-6' : 'grid grid-cols-3 gap-6'">
                                    <!-- Expense ID -->
                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">Expense ID</Label>
                                        <div class="text-base">#{{ props.expense.id }}</div>
                                    </div>

                                    <!-- Expense Type -->
                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('attendances.Expense Type') }}</Label>
                                        <div class="text-base">{{ getExpenseTypeLabel(props.expense.type) }}</div>
                                    </div>

                                    <!-- Method (only show if exists) -->
                                    <div v-if="props.expense.method" class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('attendances.Method') }}</Label>
                                        <div class="text-base">{{ getTransportationMethodLabel(props.expense.method) }}</div>
                                    </div>

                                    <!-- Amount -->
                                    <div class="space-y-2">
                                        <Label class="text-sm font-medium text-muted-foreground">{{ t('attendances.Amount') }}</Label>
                                        <div class="text-base font-medium">
                                            {{ new Intl.NumberFormat('en-US', {
                                                style: 'currency',
                                                currency: 'JPY',
                                            }).format(props.expense.amount) }}
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('attendances.Description') }}</Label>
                                    <div class="text-base whitespace-pre-wrap">{{ props.expense.summary }}</div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('attendances.Supporting Documents') }}</Label>
                                    <div v-if="props.expense.documents && props.expense.documents.length > 0" class="space-y-2">
                                        <div
                                            v-for="document in props.expense.documents"
                                            :key="document.id"
                                            class="flex items-center justify-between p-3 border rounded-lg hover:bg-muted/50"
                                        >
                                            <div class="flex items-center space-x-3">
                                                <span class="text-lg">{{ getFileIcon(document.mime_type) }}</span>
                                                <div>
                                                    <div class="text-sm font-medium">{{ document.name }}</div>
                                                    <div class="text-xs text-muted-foreground">
                                                        {{ formatFileSize(document.size) }}
                                                    </div>
                                                </div>
                                            </div>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                @click="openDocument(document.original_url)"
                                            >
                                                {{ t('general.View') }}
                                            </Button>
                                        </div>
                                    </div>
                                    <div v-else class="text-sm text-muted-foreground">
                                        No documents attached
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <Label class="text-sm font-medium text-muted-foreground">{{ t('attendances.Created Date') }}</Label>
                                    <div class="text-base">
                                        {{ new Date(props.expense.created_at).toLocaleDateString('en-US', {
                                            year: 'numeric',
                                            month: 'long',
                                            day: 'numeric'
                                        }) }}
                                    </div>
                                </div>
                            </template>

                            <!-- Edit Mode (Expense ID is not shown/editable) -->
                            <template v-else>
                                <form @submit.prevent="handleUpdate" enctype="multipart/form-data">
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
                                                <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground">$</span>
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
                                        <div :class="form.type === 'transportation' ? 'col-span-3' : 'col-span-2'" class="space-y-4">
                                            <!-- Existing Documents -->
                                            <div v-if="props.expense.documents && props.expense.documents.length > 0" class="space-y-2">
                                                <Label class="text-sm font-medium">Current Documents</Label>
                                                <div class="space-y-2">
                                                    <div
                                                        v-for="document in props.expense.documents"
                                                        :key="document.id"
                                                        class="flex items-center justify-between p-3 border rounded-lg bg-muted/30"
                                                    >
                                                        <div class="flex items-center space-x-3">
                                                            <span class="text-lg">{{ getFileIcon(document.mime_type) }}</span>
                                                            <div>
                                                                <div class="text-sm font-medium">{{ document.name }}</div>
                                                                <div class="text-xs text-muted-foreground">
                                                                    {{ formatFileSize(document.size) }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            @click="openDocument(document.original_url)"
                                                        >
                                                            {{ t('general.View') }}
                                                        </Button>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Add New Documents -->
                                            <div class="space-y-2">
                                                <Label>Add New Documents</Label>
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
                                                    Upload additional receipts, invoices, or other supporting documents (max 2MB per file)
                                                </p> -->
                                            </div>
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
                            :disabled="form.processing || !isFormValid()"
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
