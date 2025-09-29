<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Cog, Plus } from 'lucide-vue-next';
import SearchComponent from '@/components/SearchComponent.vue';
import { type SearchField } from '@/composables/useSearch';
import Badge from '@/components/ui/badge/Badge.vue';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
// Your data interface
interface Expense {
    id: number;
    type: string;
    amount: any;
    summary: string;
    user: any;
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

const searchFields: SearchField[] = [
    {
        key: 'keyword',
        type: 'text',
        label: 'Search',
        placeholder: 'Search employees...'
    }
];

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
        label: t('project.Status'),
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
        class: 'w-24 text-center',
        render: (expense: Expense) => {
            return h(Button, {
                size: 'sm',
                variant: 'ghost',
                title: t('attendnaces.Edit Expense'),
                onClick: () => router.get(`/expenses/${expense.id}/edit`),
            }, () => h(Cog, { class: 'h-4 w-4' }));
        },
    },
];

const handleRowClick = (expense: Expense) => {
    console.log('Clicked expense:', expense);
};

const handleCreate = () => {
    router.get('/expenses/create');
};
</script>

<template>
    <Head title="Expenses" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">

            <div class="flex justify-end items-start gap-4">
                <div class="flex-shrink-0">
                    <Button
                        @click="handleCreate"
                    >
                        <Plus class="h-4 w-4" />
                        {{ t('attendances.Expense Request') }}
                    </Button>
                </div>
            </div>

            <ServerTable
                :data="props.expenses.data"
                :columns="columns"
                :pagination="props.expenses.pagination"
                @row-click="handleRowClick"
            />
        </div>
    </AppLayout>
</template>
