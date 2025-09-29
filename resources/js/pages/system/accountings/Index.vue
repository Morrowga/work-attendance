<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h, ref, computed, onMounted, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Folder,
  FolderOpen,
  FileText,
  Upload,
  ChevronLeft,
  User,
  Loader2
} from 'lucide-vue-next';
import axios from 'axios';
import { usePermissions } from '@/composables/usePermissions';

interface Employee {
    id: number;
    employee_id: string;
    name: string;
    email: string;
    position: string;
    department: string;
}

interface PDFFile {
    id: string;
    name: string;
    url: string;
    size: string;
    uploadedAt: string;
}

interface MonthData {
    month: number;
    monthName: string;
    files: PDFFile[];
}

interface YearData {
    year: number;
    months: MonthData[];
}

interface EmployeeSlipData {
    employee: Employee;
    years: YearData[];
}

// Props from backend
interface Props {
    employeeSlipsData?: EmployeeSlipData[];
    employees?: Employee[];
}

const props = withDefaults(defineProps<Props>(), {
    employeeSlipsData: () => [],
    employees: () => []
});

const { hasPermission, canCreate, canEdit, canDelete, canView } = usePermissions();

// Navigation state
const currentView = ref<'employees' | 'years' | 'months' | 'files'>('employees');
const selectedEmployeeData = ref<EmployeeSlipData | null>(null);
const selectedYear = ref<number | null>(null);
const selectedMonth = ref<MonthData | null>(null);

// UI state
const selectedEmployee = ref<string>('all');
const isLoading = ref(false);
const isUploading = ref(false);
const uploadProgress = ref(0);
const errorMessage = ref<string>('');
const successMessage = ref<string>('');

// Data
const employees = ref<Employee[]>(props.employees);
const employeeSlipsData = ref<EmployeeSlipData[]>(props.employeeSlipsData);

// Current date for highlighting
const currentDate = new Date();
const currentYear = currentDate.getFullYear();
const currentMonth = currentDate.getMonth() + 1;

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Employees',
        href: '/employees',
    },
    {
        title: 'Employees Slips Gallery',
        href: '/employees/slips-gallery/view',
    },
];

// Watch for prop changes
watch(() => props.employeeSlipsData, (newData) => {
    console.log('EmployeeSlipsData received:', newData?.map(e => ({
        slipDataId: e.employee.id,
        name: e.employee.name
    })));
    employeeSlipsData.value = newData || [];
}, { immediate: true });

watch(() => props.employees, (newData) => {
    console.log('Employees list received:', newData?.map(e => ({
        employeeId: e.id,
        name: e.name
    })));
    employees.value = newData || [];
}, { immediate: true });

// Navigation methods
const selectEmployee = (employeeData: EmployeeSlipData) => {
    console.log('Selecting employee:', {
        clickedEmployee: employeeData.employee,
        previousSelection: selectedEmployeeData.value?.employee
    });

    selectedEmployeeData.value = employeeData;
    currentView.value = 'years';
};

const selectYear = (year: number) => {
    selectedYear.value = year;
    currentView.value = 'months';
};

const selectMonth = (monthData: MonthData) => {
    selectedMonth.value = monthData;
    currentView.value = 'files';
};

const backToEmployees = () => {
    currentView.value = 'employees';
    selectedEmployeeData.value = null;
    selectedYear.value = null;
    selectedMonth.value = null;
};

const backToYears = () => {
    currentView.value = 'years';
    selectedYear.value = null;
    selectedMonth.value = null;
};

const backToMonths = () => {
    currentView.value = 'months';
    selectedMonth.value = null;
};

// Get data from backend
const handleGet = async () => {
    if (isLoading.value) return;

    try {
        isLoading.value = true;
        errorMessage.value = '';

        console.log('Selected employee for fetch:', selectedEmployee.value);

        const url = new URL(window.location.href);
        if (selectedEmployee.value !== 'all') {
            url.searchParams.set('employee', selectedEmployee.value);
        } else {
            url.searchParams.delete('employee');
        }

        router.get(url.pathname + url.search, {}, {
            preserveState: false,
            preserveScroll: true,
            onSuccess: (page) => {
                console.log('Data received from backend:', page.props);
                successMessage.value = 'Data loaded successfully';
                setTimeout(() => successMessage.value = '', 3000);
            },
            onError: (errors) => {
                console.error('Backend errors:', errors);
                errorMessage.value = errors.message || 'Failed to load data';
            },
            onFinish: () => {
                isLoading.value = false;
            }
        });
    } catch (error) {
        console.error('Error fetching data:', error);
        errorMessage.value = 'An error occurred while fetching data';
        isLoading.value = false;
    }
};

// Upload file to backend
const handleFileUpload = async (event: Event) => {
    const target = event.target as HTMLInputElement;
    const files = target.files;

    if (!files || files.length === 0) return;

    if (!selectedEmployeeData.value || !selectedYear.value || !selectedMonth.value) {
        errorMessage.value = 'Missing upload context';
        return;
    }

    const file = files[0];

    // Only check file size - no MIME type restrictions
    if (file.size > 100 * 1024 * 1024) { // 100MB
        errorMessage.value = 'File size must be less than 100MB';
        target.value = ''; // Clear the input
        return;
    }

    // Debug logging to check employee ID
    console.log('Upload Debug Info:', {
        selectedEmployeeFromDropdown: selectedEmployee.value,
        selectedEmployeeData: selectedEmployeeData.value?.employee,
        year: selectedYear.value,
        month: selectedMonth.value?.month,
        fileType: file.type,
        fileName: file.name,
        fileSize: `${(file.size / (1024 * 1024)).toFixed(2)} MB`
    });

    // Validation: Make sure the selected employee matches the dropdown selection
    if (selectedEmployee.value !== 'all' &&
        selectedEmployeeData.value.employee.id.toString() !== selectedEmployee.value) {
        errorMessage.value = `Employee ID mismatch: Expected ${selectedEmployee.value}, got ${selectedEmployeeData.value.employee.id}`;
        return;
    }

    try {
        isUploading.value = true;
        errorMessage.value = '';
        uploadProgress.value = 0;

        const formData = new FormData();
        formData.append('file', file);
        formData.append('employee_id', selectedEmployeeData.value.employee.id.toString());
        formData.append('year', selectedYear.value.toString());
        formData.append('month', selectedMonth.value.month.toString());
        formData.append('slip_type', 'salary'); // Default type, you can make this dynamic

        const response = await axios.post('/accountings/slips/upload', formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            onUploadProgress: (progressEvent) => {
                if (progressEvent.total) {
                    uploadProgress.value = Math.round((progressEvent.loaded * 100) / progressEvent.total);
                }
            }
        });

        if (response.data.success) {
            // Add the new file to the current month's files
            const newFile: PDFFile = {
                id: response.data.data.slip_id.toString(),
                name: response.data.data.file_name,
                url: response.data.data.file_url,
                size: response.data.data.file_size,
                uploadedAt: response.data.data.uploaded_at
            };

            if (selectedMonth.value) {
                selectedMonth.value.files.push(newFile);
            }

            successMessage.value = 'File uploaded successfully';
            setTimeout(() => successMessage.value = '', 3000);

            // Clear the file input
            target.value = '';
        } else {
            errorMessage.value = response.data.message || 'Upload failed';
        }
    } catch (error: any) {
        console.error('Upload error:', error);
        if (error.response?.data?.message) {
            errorMessage.value = error.response.data.message;
        } else if (error.response?.data?.errors) {
            const errors = Object.values(error.response.data.errors).flat();
            errorMessage.value = Array.isArray(errors) ? errors.join(', ') : 'Upload failed';
        } else {
            errorMessage.value = 'An error occurred during upload';
        }
    } finally {
        isUploading.value = false;
        uploadProgress.value = 0;
    }
};

// Download file
const handleFileDownload = (file: PDFFile) => {
    if (file.url && file.url !== '#') {
        window.open(file.url, '_blank');
    } else {
        errorMessage.value = 'File URL not available';
    }
};

// Clear messages
const clearMessages = () => {
    errorMessage.value = '';
    successMessage.value = '';
};

// Helper functions
const isCurrentYear = (year: number) => year === currentYear;
const isCurrentMonth = (year: number, month: number) => year === currentYear && month === currentMonth;

// Computed properties
const filteredEmployeeData = computed(() => {
    console.log('Filtering employees:', {
        selectedEmployee: selectedEmployee.value,
        allEmployeeSlipsData: employeeSlipsData.value.map(e => ({ id: e.employee.id, name: e.employee.name }))
    });

    if (selectedEmployee.value === 'all') {
        return employeeSlipsData.value;
    }

    const filtered = employeeSlipsData.value.filter(data =>
        data.employee.id.toString() === selectedEmployee.value
    );

    console.log('Filtered result:', filtered.map(e => ({ id: e.employee.id, name: e.employee.name })));

    return filtered;
});

const selectedYearData = computed(() => {
    if (!selectedEmployeeData.value || !selectedYear.value) return null;
    return selectedEmployeeData.value.years.find(y => y.year === selectedYear.value);
});

const selectedMonthFiles = computed(() => {
    return selectedMonth.value?.files || [];
});

// Initialize component
onMounted(() => {
    // Get initial employee selection from URL
    const urlParams = new URLSearchParams(window.location.search);
    const employeeParam = urlParams.get('employee');
    if (employeeParam && employeeParam !== 'all') {
        selectedEmployee.value = employeeParam;
    }
});
</script>

<template>
    <Head title="Employees Slips Gallery" />

    <AppLayout :breadcrumbs="breadcrumbs" class="h-screen">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4 overflow-x-auto overflow-y-auto custom-scrollbar">
            <!-- Success/Error Messages -->
            <div v-if="successMessage" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative">
                <span>{{ successMessage }}</span>
                <button @click="clearMessages" class="absolute top-0 bottom-0 right-0 px-4 py-3">
                    <span class="sr-only">Close</span>×
                </button>
            </div>

            <div v-if="errorMessage" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
                <span>{{ errorMessage }}</span>
                <button @click="clearMessages" class="absolute top-0 bottom-0 right-0 px-4 py-3">
                    <span class="sr-only">Close</span>×
                </button>
            </div>

            <!-- Filter Section - Only show on employees view -->
            <div v-if="currentView === 'employees' && canCreate('accounting')" class="flex items-center gap-4 p-4 bg-white rounded-lg">
                <div class="flex items-center gap-2">
                    <label class="text-sm font-medium text-gray-700">Employee:</label>
                    <Select v-model="selectedEmployee">
                        <SelectTrigger class="w-64">
                            <SelectValue placeholder="Select Employee" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All Employees</SelectItem>
                            <SelectItem
                                v-for="employee in employees"
                                :key="employee.id"
                                :value="employee.id.toString()"
                            >
                                {{ employee.name }} ({{ employee.employee_id }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <Button @click="handleGet" :disabled="isLoading" class="px-6">
                    <Loader2 v-if="isLoading" class="h-4 w-4 animate-spin mr-2" />
                    {{ isLoading ? 'Loading...' : 'Get' }}
                </Button>
            </div>

            <!-- Navigation Header -->
            <div v-if="currentView !== 'employees'" class="flex items-center gap-4 p-4 bg-white rounded-lg">
                <Button
                    v-if="currentView === 'years'"
                    @click="backToEmployees"
                    variant="outline"
                    size="sm"
                    class="flex items-center gap-2"
                >
                    <ChevronLeft class="h-4 w-4" />
                    Back to Employees
                </Button>
                <Button
                    v-if="currentView === 'months'"
                    @click="backToYears"
                    variant="outline"
                    size="sm"
                    class="flex items-center gap-2"
                >
                    <ChevronLeft class="h-4 w-4" />
                    Back to Years
                </Button>
                <Button
                    v-if="currentView === 'files'"
                    @click="backToMonths"
                    variant="outline"
                    size="sm"
                    class="flex items-center gap-2"
                >
                    <ChevronLeft class="h-4 w-4" />
                    Back to Months
                </Button>

                <!-- Current Path -->
                <div class="flex items-center gap-2 text-sm text-gray-600">
                    <span v-if="selectedEmployeeData">{{ selectedEmployeeData.employee.name }}</span>
                    <span v-if="selectedYear"> > {{ selectedYear }}</span>
                    <span v-if="selectedMonth"> > {{ selectedMonth.monthName }}</span>
                </div>
            </div>

            <!-- Loading State -->
            <div v-if="isLoading" class="flex items-center justify-center py-12">
                <Loader2 class="h-8 w-8 animate-spin text-blue-600" />
                <span class="ml-2 text-gray-600">Loading employee data...</span>
            </div>

            <!-- Employees View -->
            <div v-else-if="currentView === 'employees'" class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Card
                    v-for="employeeData in filteredEmployeeData"
                    :key="employeeData.employee.id"
                    class="cursor-pointer transition-all shadow-none duration-200 hover:shadow-lg hover:scale-105"
                    @click="selectEmployee(employeeData)"
                >
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-3 text-lg">
                            <User class="h-6 w-6 text-blue-600" />
                            <div class="flex flex-col">
                                <span>{{ employeeData.employee.name }}</span>
                                <span class="text-sm font-normal text-gray-600">{{ employeeData.employee.employee_id }}</span>
                            </div>
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-2 text-sm text-gray-600">
                            <p><strong>Position:</strong> {{ employeeData.employee.position }}</p>
                            <p><strong>Department:</strong> {{ employeeData.employee.department }}</p>
                            <p><strong>Email:</strong> {{ employeeData.employee.email }}</p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Years View -->
            <div v-else-if="currentView === 'years' && selectedEmployeeData" class="space-y-6">
                <div class="bg-slate-50 p-4 rounded-lg border-l-4 border-blue-500">
                    <h3 class="text-xl font-semibold text-gray-900">
                        {{ selectedEmployeeData.employee.name }} - Years
                    </h3>
                    <p class="text-sm text-gray-600">
                        {{ selectedEmployeeData.employee.employee_id }} • {{ selectedEmployeeData.employee.position }} • {{ selectedEmployeeData.employee.department }}
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <Card
                        v-for="yearData in selectedEmployeeData.years"
                        :key="yearData.year"
                        :class="[
                            'cursor-pointer transition-all duration-200 shadow-none hover:shadow-lg hover:scale-105',
                            isCurrentYear(yearData.year) ? 'border-blue-500 border-2 bg-blue-50' : 'border-gray-200'
                        ]"
                        @click="selectYear(yearData.year)"
                    >
                        <CardHeader class="pb-3">
                            <CardTitle class="flex items-center gap-3 text-xl">
                                <Folder class="h-8 w-8 text-amber-500" />
                                <div class="flex flex-col">
                                    <span>{{ yearData.year }}</span>
                                    <span
                                        v-if="isCurrentYear(yearData.year)"
                                        class="text-xs bg-blue-100 text-blue-700 px-3 py-1 rounded-full w-fit"
                                    >
                                        Current Year
                                    </span>
                                </div>
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p class="text-sm text-gray-600">{{ yearData.months.length }} months available</p>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Months View -->
            <div v-else-if="currentView === 'months' && selectedEmployeeData && selectedYear" class="space-y-6">
                <div class="bg-slate-50 p-4 rounded-lg border-l-4 border-amber-500">
                    <h3 class="text-xl font-semibold text-gray-900">
                        {{ selectedEmployeeData.employee.name }} - {{ selectedYear }} - Months
                    </h3>
                    <p class="text-sm text-gray-600">
                        Select a month to view and manage slip files
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-3 lg:grid-cols-4">
                    <Card
                        v-for="monthData in selectedYearData?.months"
                        :key="monthData.month"
                        :class="[
                            'cursor-pointer transition-all shadow-none duration-200 hover:shadow-lg hover:scale-105',
                            isCurrentMonth(selectedYear, monthData.month) ? 'border-green-500 border-2 bg-green-50' : 'border-gray-200'
                        ]"
                        @click="selectMonth(monthData)"
                    >
                        <CardHeader class="pb-3">
                            <CardTitle class="flex items-center gap-3 text-lg">
                                <Folder class="h-6 w-6 text-amber-500" />
                                <div class="flex flex-col">
                                    <span>{{ monthData.monthName }}</span>
                                    <span
                                        v-if="isCurrentMonth(selectedYear, monthData.month)"
                                        class="text-xs bg-green-100 text-green-700 px-3 py-1 rounded-full w-fit"
                                    >
                                        Current Month
                                    </span>
                                </div>
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p class="text-sm text-gray-600">{{ monthData.files.length }} files</p>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Files View -->
            <div v-else-if="currentView === 'files' && selectedMonth && selectedEmployeeData && selectedYear" class="space-y-6">
                <div class="bg-slate-50 p-4 rounded-lg border-l-4 border-green-500">
                    <h3 class="text-xl font-semibold text-gray-900">
                        {{ selectedEmployeeData.employee.name }} - {{ selectedYear }} - {{ selectedMonth.monthName }} - Files
                    </h3>
                    <p class="text-sm text-gray-600">
                        Manage slip files for this month
                    </p>
                </div>

                <!-- Files Grid (Upload Area + PDF Files) -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Upload Area -->
                    <Card v-if="canCreate('accounting')" class="border-2 border-dashed border-gray-300 shadow-none hover:border-gray-400 transition-colors">
                        <CardContent class="p-4">
                            <div class="flex flex-col items-center text-center space-y-3">
                                <Upload v-if="!isUploading" class="h-12 w-12 text-gray-400" />
                                <Loader2 v-else class="h-12 w-12 text-blue-600 animate-spin" />

                                <div class="w-full">
                                    <p class="text-sm font-medium text-gray-900 mb-2">
                                        {{ isUploading ? 'Uploading...' : 'Upload New File' }}
                                    </p>
                                    <p class="text-xs text-gray-600 mb-3">
                                        {{ selectedMonth.monthName }} {{ selectedYear }}
                                    </p>
                                    <p class="text-xs text-gray-500 mb-3">
                                        All file types allowed (max 100MB)
                                    </p>

                                    <!-- Upload Progress -->
                                    <div v-if="isUploading" class="w-full bg-gray-200 rounded-full h-2 mb-3">
                                        <div
                                            class="bg-blue-600 h-2 rounded-full transition-all duration-300"
                                            :style="{ width: uploadProgress + '%' }"
                                        ></div>
                                    </div>
                                </div>

                                <input
                                    type="file"
                                    accept="*/*"
                                    class="hidden"
                                    id="upload-file"
                                    @change="handleFileUpload"
                                    :disabled="isUploading"
                                />
                                <label for="upload-file" class="cursor-pointer w-full">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        as="span"
                                        class="w-full"
                                        :disabled="isUploading"
                                    >
                                        {{ isUploading ? `${uploadProgress}%` : 'Choose File' }}
                                    </Button>
                                </label>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- PDF Files -->
                    <Card
                        v-for="file in selectedMonthFiles"
                        :key="file.id"
                        class="hover:shadow-lg shadow-none transition-shadow duration-200"
                    >
                        <CardContent class="p-4">
                            <div class="flex flex-col items-center text-center space-y-3">
                                <FileText class="h-12 w-12 text-red-600" />
                                <div class="w-full">
                                    <p class="text-sm font-medium text-gray-900 truncate" :title="file.name">
                                        {{ file.name }}
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">{{ file.size }}</p>
                                    <p class="text-xs text-gray-400 mt-1">Uploaded: {{ file.uploadedAt }}</p>
                                </div>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="w-full"
                                    @click="handleFileDownload(file)"
                                >
                                    Download
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="!isLoading && currentView === 'employees' && filteredEmployeeData.length === 0" class="text-center py-12">
                <User class="h-16 w-16 text-gray-400 mx-auto mb-4" />
                <h3 class="text-lg font-medium text-gray-900 mb-2">No employee data found</h3>
                <p class="text-gray-600">Select an employee and click "Get" to view their slips.</p>
            </div>
        </div>
    </AppLayout>
</template>
