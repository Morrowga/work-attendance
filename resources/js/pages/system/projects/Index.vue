<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { h } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ServerTable, { type TableColumn } from '@/components/ServerTable.vue';
import SearchComponent from '@/components/SearchComponent.vue';
import Deletion from '@/components/Deletion.vue';
import { type PaginationMeta } from '@/composables/useServerPagination';
import { type BreadcrumbItem } from '@/types';
import { type SearchField } from '@/composables/useSearch';
import { Head, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Cog, Calendar, Plus } from 'lucide-vue-next';
import { usePermissions } from '@/composables/usePermissions';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
const { hasPermission, canCreate, canEdit, canDelete, canView } = usePermissions();

// Project data interface
interface Project {
    id: number;
    project_code: string;
    project_name: string;
    budget_amount: number;
    status: string;
    created_at: string;
}

interface Props {
    projects: {
        data: Project[];
        pagination: PaginationMeta;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: t('project.Project Management'),
        href: '/projects',
    },
];

// Search configuration for projects
const searchFields: SearchField[] = [
    {
        key: 'keyword',
        type: 'text',
        label: 'Search',
        placeholder: 'Search projects...'
    }
];

const handleDeleteSuccess = () => {
    console.log('Project deleted successfully');
    // Optionally refresh the page or update the data
    // router.reload({ only: ['projects'] });
};

const handleDeleteError = (error: any) => {
    console.error('Failed to delete project:', error);
    // Optionally show a toast notification
};

// Define columns
const columns: TableColumn<Project>[] = [
    {
        key: 'id',
        label: 'ID',
        class: 'w-16',
    },
    {
        key: 'project_code',
        label: t('project.Project Code'),
        sortable: true,
        class: 'w-32',
        render: (project: Project) => {
            return h('span', {
                class: 'font-mono text-sm',
            }, project.project_code);
        },
    },
    {
        key: 'project_name',
        label: t('project.Project Name'),
        sortable: true,
        class: 'min-w-64',
    },
    {
        key: 'budget_amount',
        label: t('project.Budget Amount'),
        sortable: true,
        class: 'w-32 text-right',
        render: (project: Project) => {
            return h('span', {
                class: 'font-medium',
            }, new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: 'JPY',
            }).format(project.budget_amount));
        },
    },
    {
        key: 'status',
        label: t('project.Status'),
        class: 'w-24',
        render: (project: Project) => {
            const statusColors = {
                'active': 'bg-blue-100 text-blue-800',
                'planning': 'bg-yellow-100 text-yellow-800',
                'on_hold': 'bg-orange-100 text-orange-800',
                'completed': 'bg-green-100 text-green-800',
            };

            return h('span', {
                class: `inline-flex items-center px-2.5 py-0.5 rounded-full text-xs capitalize font-medium ${statusColors[project.status?.trim() as keyof typeof statusColors] || 'bg-gray-100 text-gray-800'}`,
            }, project.status);
        },
    },
    {
        key: 'created_at',
        label: t('project.Start Date'),
        class: 'w-28',
        render: (project: Project) => {
            return h('span', {
                class: 'text-sm',
            }, new Date(project.created_at).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
            }));
        },
    },
    {
        key: 'actions',
        label: '',
        class: 'w-32 text-center',
        render: (project: Project) => {
             const actions = [];

            // Edit button - only show if user has edit permission
            if (canEdit('project')) {
                actions.push(
                    h(Button, {
                        size: 'sm',
                        variant: 'ghost',
                        onClick: (e: Event) => {
                            e.stopPropagation();
                            router.get(`/projects/${project.id}/edit`);
                        },
                        title: t('project.Edit Project'),
                    }, () => h(Cog, { class: 'h-4 w-4' }))
                );
            }

            // Delete button - only show if user has delete permission
            if (canDelete('project')) {
                actions.push(
                    h(Deletion, {
                        id: project.id,
                        url: '/projects',
                        title: t('project.Delete Project'),
                        description: t('project.delete_project_text'),
                        cancelText: t('general.Cancel'),
                        confirmText: t('general.Delete'),
                        onSuccess: handleDeleteSuccess,
                        onError: handleDeleteError,
                    })
                );
            }

            // If no actions available, show empty div
            if (actions.length === 0) {
                return h('div', { class: 'text-center text-gray-400 text-sm' }, '-');
            }

            return h('div', {
                class: 'flex items-center justify-center gap-1',
            }, actions);
        },
    },
];

const handleRowClick = (project: Project) => {
    router.get(`/projects/${project.id}/edit`);
};

const handleCreate = () => {
    router.get('/projects/create');
};
</script>

<template>
    <Head title="Projects" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Add Search Component -->
            <!-- <div class="flex justify-between items-center gap-4">
                <div class="flex-1 max-w-md">
                    <SearchComponent
                        placeholder="Search projects..."
                    />
                </div>
            </div> -->
            <div class="flex justify-between items-start gap-4">
                    <div class="flex-1 max-w-md">
                        <SearchComponent
                            :search-url="'/projects'"
                            :fields="searchFields"
                            placeholder="Search..."
                        />
                    </div>
                    <div>
                        <Button
                            @click="handleCreate"
                            v-if="canCreate('project')"
                        >
                            <Plus class="h-4 w-4" />
                            {{t('project.Add Project')}}
                        </Button>
                    </div>
                </div>

            <ServerTable
                :data="props.projects.data"
                :columns="columns"
                :pagination="props.projects.pagination"
                @row-click="handleRowClick"
            />
        </div>
    </AppLayout>
</template>
