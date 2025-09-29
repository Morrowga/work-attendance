<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Label } from '@/components/ui/label';
import { Download } from 'lucide-vue-next';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();

interface User {
    id: number;
    name: string;
    email: string;
    employee_id?: string;
}

interface Props {
    open: boolean;
    users?: User[];
}

interface Emits {
    (e: 'update:open', value: boolean): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

// Filter state
const selectedMonth = ref<string>('');
const selectedUserId = ref<number | null>(null);
const isDownloading = ref(false);

// Generate month options (current year and previous year)
const monthOptions = computed(() => {
    const options = [];
    const currentDate = new Date();
    const currentYear = currentDate.getFullYear();

    // Add months for current year and previous year
    for (let year = currentYear; year >= currentYear - 1; year--) {
        for (let month = (year === currentYear ? currentDate.getMonth() : 11); month >= 0; month--) {
            const date = new Date(year, month, 1);
            const value = `${year}-${String(month + 1).padStart(2, '0')}`;
            const label = date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long'
            });
            options.push({ value, label });

            // Stop after 12 months
            if (options.length >= 12) break;
        }
        if (options.length >= 12) break;
    }

    console.log(options);

    return options;
});

// Set default month to current month
onMounted(() => {
    const currentDate = new Date();
    const currentMonth = `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}`;
    selectedMonth.value = currentMonth;
});

// Handle CSV download
const handleCSVDownload = async () => {
    if (!selectedMonth.value) return;

    isDownloading.value = true;

    try {
        // Build query parameters
        const params = new URLSearchParams();
        params.append('month', selectedMonth.value);

        if (selectedUserId.value) {
            params.append('user_id', selectedUserId.value.toString());
        }

        // Create download URL with filters
        const downloadUrl = `/attendances/csv?${params.toString()}`;

        // Get current JST date for filename
        const jstDate = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Tokyo' });

        // Create a temporary link and trigger download
        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = `attendances_${selectedMonth.value}_${jstDate}.csv`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        // Close dialog after successful download
        emit('update:open', false);
    } catch (error) {
        console.error('CSV download failed:', error);
    } finally {
        isDownloading.value = false;
    }
};

// Reset filters when dialog opens
const handleOpenChange = (open: boolean) => {
    emit('update:open', open);
    if (open) {
        // Reset to current month when dialog opens
        const currentDate = new Date();
        const currentMonth = `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}`;
        selectedMonth.value = currentMonth;
        selectedUserId.value = null;
    }
};

// Check if download button should be enabled
const canDownload = computed(() => {
    return selectedMonth.value && !isDownloading.value;
});
</script>

<template>
    <Dialog :open="props.open" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ t('attendances.Export CSV') }}</DialogTitle>
            </DialogHeader>

            <div class="space-y-6 py-4">
                <!-- Month and Employee Selection - Stacked -->
                <div class="space-y-4">
                    <!-- Month Selection -->
                    <div class="space-y-2">
                        <Label for="month-select">{{ t('attendances.Month') }}</Label>
                        <Select v-model="selectedMonth">
                            <SelectTrigger id="month-select" class="w-full">
                                <SelectValue placeholder="Select month" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in monthOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- Employee Selection -->
                    <div class="space-y-2">
                        <Label for="employee-select">{{ t('attendances.Employee') }}</Label>
                        <Select v-model="selectedUserId">
                            <SelectTrigger id="employee-select" class="w-full">
                                <SelectValue placeholder="All employees" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="null">All employees</SelectItem>
                                <SelectItem
                                    v-for="user in props.users"
                                    :key="user.id"
                                    :value="user.id"
                                >
                                    {{ user.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex justify-end gap-3 pt-4">
                <Button
                    variant="outline"
                    @click="handleOpenChange(false)"
                    :disabled="isDownloading"
                >
                    {{ t('general.Cancel') }}
                </Button>
                <Button
                    @click="handleCSVDownload"
                    :disabled="!canDownload"
                    class="min-w-[120px]"
                >
                    <Download v-if="!isDownloading" class="h-4 w-4 mr-2" />
                    <div v-else class="h-4 w-4 mr-2 animate-spin rounded-full border-2 border-current border-t-transparent"></div>
                    {{ isDownloading ? t('general.Downloading...') : t('general.Download') }}
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
