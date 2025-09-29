<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Cog, Images, Plus } from 'lucide-vue-next';
import SearchComponent from '@/components/SearchComponent.vue';
import { type SearchField } from '@/composables/useSearch';
import { usePermissions } from '@/composables/usePermissions';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
const { hasPermission, canCreate, canEdit, canDelete, canView } = usePermissions();

// Your data interface
interface Employee {
    id: number;
    employee_id: string;
    name: string;
    email: string;
    user: any;
    position: string;
    department: string;
    created_at: string;
    hourly: number;
}

interface Props {
    employees: {
        data: Employee[];
        pagination: PaginationMeta;
    };
}

// Define props to receive data from Laravel controller
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('employees.Employees'),
        href: '/employees',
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

// Define columns
const columns: TableColumn<Employee>[] = [
    {
        key: 'id',
        label: t('employees.ID'),
        class: 'w-16',
    },
    {
        key: 'employee_id',
        sortable: true,
        label: t('employees.Employee ID'),
        class: 'w-20',
    },
    {
        key: 'name',
        label: t('employees.Name'),
        sortable: true,
        class: 'w-32',
    },
    {
        key: 'email',
        label: t('employees.Email'),
        sortable: true,
        class: 'w-48',
        render: (employee: Employee) => {
             return h('span', {
            class: 'font-medium',
        }, employee.user.email);
        },
    },
    {
        key: 'position',
        label: t('employees.Position'),
        sortable: true,
        class: 'w-32',
    },
    {
        key: 'department',
        label: t('employees.Department'),
        sortable: true,
        class: 'w-32',
    },
    {
        key: 'hourly',
        label: t('employees.Hourly'),
        sortable: true,
        class: 'w-28 text-left',
        render: (employee: Employee) => {
            return h('span', {
                class: 'font-medium',
            }, new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: 'JPY',
            }).format(employee.hourly));
        },
    },
    {
        key: 'actions',
        label: '',
        class: 'w-32 text-center',
        render: (employee: Employee) => {
             const actions = [];

            if (canEdit('employee')) {
                actions.push(
                    h(Button, {
                    size: 'sm',
                    variant: 'ghost',
                    title: 'Edit Employee',
                    onClick: () => router.get(`/employees/${employee.id}/edit`),
                }, () => h(Cog, { class: 'h-4 w-4' }))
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

const handleRowClick = (employee: Employee) => {
    console.log('Clicked employee:', employee);
    // Optionally navigate to employee detail page
    router.get(`/employees/${employee.id}/edit`);
};

const handleSlipsGallery = () => {
    router.get('/employees/slips-gallery/view');
};

const handleCreate = () => {
    router.get('/employees/create');
};
</script>

<template>
    <Head title="Employees" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">

            <div class="flex justify-between items-start gap-4">
                <div class="flex-1 max-w-md">
                    <SearchComponent
                        :search-url="'/employees'"
                        :fields="searchFields"
                        placeholder="Search..."
                    />
                </div>
                <div class="flex-shrink-0">
                    <Button
                        @click="handleCreate"
                        v-if="canCreate('employee')"
                    >
                        <Plus class="h-4 w-4" />
                    {{ t('employees.Add Employee') }}
                    </Button>
                </div>
            </div>

            <ServerTable
                :data="props.employees.data"
                :columns="columns"
                :pagination="props.employees.pagination"
                @row-click="handleRowClick"
            />
        </div>
    </AppLayout>
</template>
