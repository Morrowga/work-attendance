<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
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
    status:string;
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

const handleBackToList = () => {
    router.get('/expenses');
};

// Form for status updates
const form = useForm({
    status: ''
});

const handleApprove = () => {
    form.status = 'completed';
    form.post(`/expenses/${props.expense.id}/status`, {
        onSuccess: () => {
            console.log('Expense approved successfully!');
        },
        onError: (errors) => {
            console.error('Error approving expense:', errors);
        }
    });
};

const handleCancel = () => {
    form.status = 'cancel';
    form.post(`/expenses/${props.expense.id}/status`, {
        onSuccess: () => {
            console.log('Expense cancelled successfully!');
        },
        onError: (errors) => {
            console.error('Error cancelling expense:', errors);
        }
    });
};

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
                                {{t('attendances.Expense Details')}}
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6 pb-8">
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
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Fixed buttons area - completely outside scrollable content -->
            <div class="shrink-0 border-t bg-background p-4">
                <div class="flex gap-3 max-w-lg mx-auto">
                    <Button
                        v-if="props.expense.status !== 'completed'"
                        @click="handleApprove"
                        class="flex-1 bg-green-500"
                        :disabled="form.processing"
                    >
                        <span v-if="form.processing">Processing...</span>
                        <span v-else>{{ t('attendances.Approve') }}</span>
                    </Button>
                    <Button
                        variant="destructive"
                        @click="handleCancel"
                        v-if="props.expense.status !== 'cancel'"
                        class="flex-1"
                        :disabled="form.processing"
                    >
                        <span v-if="form.processing">Processing...</span>
                        <span v-else>{{ t('general.Cancel') }}</span>
                    </Button>
                    <Button
                        variant="outline"
                        class="flex-1"
                        @click="handleBackToList"
                        :disabled="form.processing"
                    >
                        {{ t('general.Back To List') }}
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
