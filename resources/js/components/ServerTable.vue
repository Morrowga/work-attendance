<script setup lang="ts" generic="T extends Record<string, any>">
import { computed, ref } from 'vue';
import { useServerPagination, type PaginationMeta } from '@/composables/useServerPagination';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Button } from '@/components/ui/button';
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Loader2,
    ChevronDown,
    ChevronUp,
    ChevronsUpDown,
} from 'lucide-vue-next';
import { useTranslation } from '@/composables/useTranslation';

export interface TableColumn<T = any> {
    key: keyof T | string;
    label: string;
    sortable?: boolean;
    class?: string;
    render?: (item: T) => any;
}

interface Props {
    data: T[];
    columns: TableColumn<T>[];
    pagination?: PaginationMeta;
    loading?: boolean;
    expandable?: boolean;
}

const { t } = useTranslation();

const props = withDefaults(defineProps<Props>(), {
    loading: false,
    createLabel: 'Create',
    expandable: false,
    create: true,
});

const emit = defineEmits<{
    rowClick: [item: T];
    expandedRowClick: [item: T];
}>();

// Track expanded rows
const expandedRows = ref<Set<string | number>>(new Set());

// Client-side sorting state
const sortBy = ref<string>('');
const sortDirection = ref<'asc' | 'desc'>('asc');

const {
    loading: paginationLoading,
    goToPage,
    nextPage,
    previousPage,
    firstPage,
    lastPage,
    paginationRange,
    canGoNext,
    canGoPrevious,
    showStartEllipsis,
    showEndEllipsis,
} = useServerPagination(
    props.pagination?.current_page || 1,
    props.pagination?.last_page || 1
);

const isLoading = computed(() => props.loading || paginationLoading.value);

// Sorted data computed property
const sortedData = computed(() => {
    if (!sortBy.value) {
        return props.data;
    }

    const sorted = [...props.data].sort((a, b) => {
        const aValue = a[sortBy.value as keyof T];
        const bValue = b[sortBy.value as keyof T];

        // Handle null/undefined values
        if (aValue == null && bValue == null) return 0;
        if (aValue == null) return 1;
        if (bValue == null) return -1;

        // Convert to strings for comparison and check types
        const aStr = String(aValue);
        const bStr = String(bValue);

        // Check if both values are numbers
        const aNum = Number(aValue);
        const bNum = Number(bValue);
        if (!isNaN(aNum) && !isNaN(bNum) && aStr === aNum.toString() && bStr === bNum.toString()) {
            return aNum - bNum;
        }

        // Check if both values are date strings
        const aDate = new Date(aStr);
        const bDate = new Date(bStr);
        if (!isNaN(aDate.getTime()) && !isNaN(bDate.getTime()) &&
            (aStr.includes('-') || aStr.includes('/')) &&
            (bStr.includes('-') || bStr.includes('/'))) {
            return aDate.getTime() - bDate.getTime();
        }

        // Default string comparison
        return aStr.localeCompare(bStr);
    });

    return sortDirection.value === 'desc' ? sorted.reverse() : sorted;
});

const getCellContent = (item: T, column: TableColumn<T>) => {
    if (column.render) {
        return column.render(item);
    }
    return item[column.key as keyof T];
};

const toggleExpand = (item: T) => {
    const id = (item as any).id;
    if (expandedRows.value.has(id)) {
        expandedRows.value.delete(id);
    } else {
        expandedRows.value.add(id);
    }
};

const isExpanded = (item: T) => {
    const id = (item as any).id;
    return expandedRows.value.has(id);
};

const handleRowClick = (item: T, event: Event) => {
    // Don't trigger row click if clicking on expand button
    if ((event.target as HTMLElement).closest('.expand-button')) {
        return;
    }
    emit('rowClick', item);
};

// Client-side sorting functionality
const handleSort = (column: TableColumn<T>) => {
    if (!column.sortable) return;

    const columnKey = column.key as string;

    // If clicking on the same column, toggle direction
    if (sortBy.value === columnKey) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
    } else {
        // New column, set to ascending
        sortBy.value = columnKey;
        sortDirection.value = 'asc';
    }
};

const getSortIcon = (column: TableColumn<T>) => {
    if (!column.sortable) return null;

    const columnKey = column.key as string;

    if (sortBy.value !== columnKey) {
        return ChevronsUpDown;
    }

    return sortDirection.value === 'asc' ? ChevronUp : ChevronDown;
};

const getSortIconClass = (column: TableColumn<T>) => {
    if (!column.sortable) return '';

    const columnKey = column.key as string;
    const baseClass = 'h-4 w-4 transition-colors';

    if (sortBy.value !== columnKey) {
        return `${baseClass} text-muted-foreground`;
    }

    return `${baseClass} text-foreground`;
};

// Get border color class based on action type
const getBorderColorClass = (action: string) => {
    switch (action) {
        case 'clock_in':
            return 'border-green-500';
        case 'clock_out':
            return 'border-red-500';
        case 'break_start':
        case 'break_end':
            return 'border-gray-400';
        default:
            return 'border-blue-200';
    }
};

// Get label background color class based on action type
const getLabelBgClass = (action: string) => {
    switch (action) {
        case 'clock_in':
            return 'bg-green-100 text-green-800';
        case 'clock_out':
            return 'bg-red-100 text-red-800';
        case 'break_start':
        case 'break_end':
            return 'bg-gray-100 text-gray-800';
        default:
            return 'bg-blue-100 text-blue-800';
    }
};
</script>

<template>
    <div class="space-y-4">
        <!-- Table -->
        <div class="rounded-md border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <!-- Expand column header if expandable -->
                        <TableHead v-if="expandable" class="w-12"></TableHead>
                        <TableHead
                            v-for="column in columns"
                            :key="column.key as string"
                            :class="[
                                column.class,
                                column.sortable ? 'cursor-pointer select-none hover:bg-muted/50' : ''
                            ]"
                            @click="handleSort(column)"
                        >
                            <div class="flex items-center space-x-2">
                                <span>{{ column.label }}</span>
                                <component
                                    v-if="column.sortable"
                                    :is="getSortIcon(column)"
                                    :class="getSortIconClass(column)"
                                />
                            </div>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <!-- Loading -->
                    <TableRow v-if="isLoading">
                        <TableCell :colspan="columns.length + (expandable ? 1 : 0)" class="text-center py-8">
                            <div class="flex items-center justify-center space-x-2">
                                <Loader2 class="h-4 w-4 animate-spin" />
                                <span>Loading...</span>
                            </div>
                        </TableCell>
                    </TableRow>

                    <!-- Empty -->
                    <TableRow v-else-if="sortedData.length === 0">
                        <TableCell :colspan="columns.length + (expandable ? 1 : 0)" class="text-center py-8">
                            {{ t('general.no_data_text') }}
                        </TableCell>
                    </TableRow>

                    <!-- Data -->
                    <template v-else v-for="(item, index) in sortedData" :key="index">
                        <!-- Main Row -->
                        <TableRow
                            class="cursor-pointer hover:bg-muted/50"
                            @click="handleRowClick(item, $event)"
                        >
                            <!-- Expand button -->
                            <TableCell v-if="expandable" class="w-12 p-2">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="expand-button h-8 w-8 p-0"
                                    @click.stop="toggleExpand(item)"
                                >
                                    <ChevronDown v-if="!isExpanded(item)" class="h-4 w-4" />
                                    <ChevronUp v-else class="h-4 w-4" />
                                </Button>
                            </TableCell>

                            <!-- Regular columns -->
                            <TableCell
                                v-for="column in columns"
                                :key="column.key as string"
                                :class="column.class"
                            >
                                <component
                                    v-if="column.render"
                                    :is="getCellContent(item, column)"
                                />
                                <span v-else>
                                    {{ getCellContent(item, column) }}
                                </span>
                            </TableCell>
                        </TableRow>

                        <!-- Expanded Row -->
                        <TableRow v-if="expandable && isExpanded(item)" class="bg-muted/30">
                            <TableCell :colspan="columns.length + 1" class="p-4">
                                <div class="space-y-3">
                                    <h4 class="font-medium text-sm text-muted-foreground">Activity Logs</h4>
                                    <div class="bg-background rounded-lg p-4 max-h-60 overflow-y-auto">
                                        <div class="space-y-3 text-sm">
                                            <!-- Actual logs from data -->
                                            <div
                                                v-for="log in (item as any).logs || []"
                                                :key="log.id"
                                                :class="[
                                                    'pl-4 py-2 ',
                                                    getBorderColorClass(log.action)
                                                ]"
                                            >
                                                <div class="flex items-center justify-between mb-1">
                                                    <span
                                                        :class="[
                                                            'inline-block px-2 py-1 rounded-full text-xs font-medium',
                                                            getLabelBgClass(log.action)
                                                        ]"
                                                    >
                                                        {{ log.label }}
                                                    </span>
                                                    <div class="text-xs text-muted-foreground font-mono">
                                                        {{ log.timestamp }}
                                                    </div>
                                                </div>
                                                <div class="text-sm text-gray-700 break-words whitespace-pre-wrap leading-relaxed">
                                                    {{ log.message }}
                                                </div>
                                            </div>
                                            <!-- Show message if no logs available -->
                                            <div v-if="!(item as any).logs || (item as any).logs.length === 0" class="text-center py-8 text-muted-foreground">
                                                <div class="text-gray-400">
                                                    <svg class="mx-auto h-12 w-12 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                    </svg>
                                                    No attendance records yet
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination && pagination.last_page > 1" class="flex items-center justify-between">
            <div class="text-sm text-muted-foreground">
                Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }} results
            </div>

            <div class="flex items-center space-x-1">
                <!-- First -->
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="pagination.current_page === 1 || isLoading"
                    @click="firstPage"
                >
                    <ChevronsLeft class="h-4 w-4" />
                </Button>

                <!-- Previous -->
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!canGoPrevious || isLoading"
                    @click="previousPage"
                >
                    <ChevronLeft class="h-4 w-4" />
                </Button>

                <!-- Start ... -->
                <span v-if="showStartEllipsis" class="px-2">...</span>

                <!-- Page numbers -->
                <Button
                    v-for="page in paginationRange"
                    :key="page"
                    :variant="page === pagination.current_page ? 'default' : 'outline'"
                    size="sm"
                    :disabled="isLoading"
                    @click="goToPage(page)"
                >
                    {{ page }}
                </Button>

                <!-- End ... -->
                <span v-if="showEndEllipsis" class="px-2">...</span>

                <!-- Next -->
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!canGoNext || isLoading"
                    @click="nextPage"
                >
                    <ChevronRight class="h-4 w-4" />
                </Button>

                <!-- Last -->
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="pagination.current_page === pagination.last_page || isLoading"
                    @click="lastPage"
                >
                    <ChevronsRight class="h-4 w-4" />
                </Button>
            </div>
        </div>
    </div>
</template>
