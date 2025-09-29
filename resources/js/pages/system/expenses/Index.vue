<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Cog, MonitorCheck, Plus } from 'lucide-vue-next';
import SearchComponent from '@/components/SearchComponent.vue';
import { type SearchField } from '@/composables/useSearch';
import Badge from '@/components/ui/badge/Badge.vue';
import { usePermissions } from '@/composables/usePermissions';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
const { hasPermission, canCreate, canEdit, canDelete, canView } = usePermissions();

// Your data interface
interface Expense {
    id: number;
    type: string;
    amount: any;
    user: any;
    summary: string;
    method: string;
    status: string;
    created_at: string;
}

interface Props {
    expenses: {
        data: Expense[];
        pagination: PaginationMeta;
    };
}

// Define props to receive data from Laravel controller
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Expenses',
        href: '/expenses',
    },
];

const searchFields: SearchField[] = [
    {
        key: 'keyword',
        type: 'text',
        label: 'Search',
        placeholder: 'Search employees...'
    }
];

const getStatusVariant = (status: string) => {
    switch (status) {
        case 'pending':
            return 'secondary';
        case 'completed':
            return 'default';
        case 'cancel':
            return 'destructive';
        default:
            return 'outline';
    }
};

// Define columns
const columns: TableColumn<Expense>[] = [
    {
        key: 'id',
        label: 'ID',
        class: 'w-16',
    },
    {
        key: 'email',
        label: t('employees.Email'),
        sortable: true,
        class: 'w-48',
        render: (expense: Expense) => {
             return h('span', {
            class: 'font-medium',
        }, expense.user.name);
        },
    },
    {
        key: 'type',
        sortable: true,
        label: t('attendances.Expense Type'),
        class: 'w-20',
        render: (expense: Expense) => {
             return h('span', {
            class: 'font-medium capitalize',
        }, expense.type);
        },
    },
    {
        key: 'summary',
        label: t('attendances.Description'),
        sortable: true,
        class: 'w-32',
    },
    {
        key: 'amount',
        label: t('attendances.Amount'),
        sortable: true,
        class: 'w-32',
    },
    {
        key: 'method',
        label: t('attendances.Method'),
        sortable: true,
        class: 'w-32',
        render: (expense: Expense) => {
             return h('span', {
            class: 'font-medium capitalize',
        }, expense.method);
        },
    },
    {
        key: 'status',
        label: t('attendances.Status'),
        class: 'w-32',
        render: (expense: Expense) => {
            const variant = getStatusVariant(expense.status);
            const isApproved = expense.status === 'completed';

            return h(Badge, {
                variant: variant,
                class: isApproved
                    ? 'capitalize bg-green-100 text-green-800 border-green-200 hover:bg-green-200'
                    : 'capitalize',
            }, () => expense.status);
        },
    },
    {
        key: 'actions',
        label: '',
        class: 'w-32 text-center',
        render: (expense: Expense) => {
             const actions = [];

            if (canEdit('expense')) {
                actions.push(
                    h(Button, {
                    size: 'sm',
                    variant: 'ghost',
                    title: 'Edit Expense',
                    onClick: () => handleRowClick(expense),
                }, () => h(MonitorCheck, { class: 'h-4 w-4' }))
                );
            }

            if (actions.length === 0) {
                return h('div', { class: 'text-center text-gray-400 text-sm' }, '-');
            }

            return h('div', {
                class: 'flex items-center justify-center gap-1',
            }, actions);
        },
    },
];

const handleRowClick = (expense: Expense) => {
    console.log('Clicked expense:', expense);
    // Optionally navigate to employee detail page
    router.get(`/expenses/${expense.id}`);
};

</script>

<template>
    <Head title="Expenses" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <ServerTable
                :data="props.expenses.data"
                :columns="columns"
                :pagination="props.expenses.pagination"
                @row-click="handleRowClick"
            />
        </div>
    </AppLayout>
</template>
