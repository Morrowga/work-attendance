<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus, Cog } from 'lucide-vue-next';
import { ref } from 'vue';

import HeadingSmall from '@/components/HeadingSmall.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from '@/components/ui/accordion';
import {
  CardContent,
} from '@/components/ui/card';

import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import RoleDialog from '@/components/RoleDialog.vue';

interface Permission {
    id: number;
    name: string;
    guard_name: string;
    created_at: string;
    updated_at: string;
}

interface Role {
    id: number;
    name: string;
    guard_name: string;
    permissions: Permission[];
    users_count?: number;
    created_at: string;
    updated_at: string;
}

interface Props {
    roles: {
        success: boolean;
        data: Role[];
        message: string;
    };
    permissions: Permission[];
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Roles settings',
        href: '/settings/roles',
    },
];

const showRoleDialog = ref(false);
const editingRole = ref<Role | null>(null);

const getRoleColor = (roleName: string) => {
    switch (roleName.toLowerCase()) {
        case 'admin':
            return 'bg-red-100 text-red-800 border-red-200';
        case 'staff':
            return 'bg-blue-100 text-blue-800 border-blue-200';
        case 'employee':
            return 'bg-green-100 text-green-800 border-green-200';
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
    }
};

const formatPermissionName = (permission: string) => {
    return permission
        .replace(/-/g, ' ')
        .replace(/\b\w/g, l => l.toUpperCase());
};

const openCreateDialog = () => {
    editingRole.value = null;
    showRoleDialog.value = true;
};

const openEditDialog = (role: Role) => {
    editingRole.value = role;
    showRoleDialog.value = true;
};

const handleDialogClose = () => {
    showRoleDialog.value = false;
    editingRole.value = null;
};

const handleRoleSave = (roleData: any) => {
    // Handle save logic here - you can emit to parent or make API call
    console.log('Save role:', roleData);
    handleDialogClose();
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Role settings" />

        <SettingsLayout>
            <div class="space-y-6">
                <!-- Header with Add Button -->
                <div class="flex items-center justify-between">
                    <HeadingSmall title="Role settings" description="Manage user roles and permissions" />
                    <Button @click="openCreateDialog" class="gap-2">
                        <Plus class="h-4 w-4" />
                        Create Role
                    </Button>
                </div>

                <!-- Roles List -->
                <div v-if="props.roles.success && props.roles.data.length > 0" class="space-y-3">
                    <Accordion type="single" collapsible class="space-y-3">
                        <AccordionItem
                            v-for="role in props.roles.data"
                            :key="role.id"
                            :value="`role-${role.id}`"
                            class="border rounded-lg"
                        >
                            <AccordionTrigger class="hover:no-underline [&[data-state=open]>div]:border-b [&>svg]:h-4 [&>svg]:w-4 [&>svg]:mr-2 [&>svg]:shrink-0">
                                <div class="flex justify-between w-full border-0">
                                    <div class="flex items-center gap-2 w-full">
                                        <div class="text-left w-full">
                                            <div class="flex items-center gap-2 pl-3">
                                                <h3 class="font-semibold text-sm capitalize">{{ role.name }}</h3>
                                                <Badge
                                                    variant="outline"
                                                    :class="getRoleColor(role.name)"
                                                    class="text-xs px-1.5 py-0.5"
                                                >
                                                    {{ role.name }}
                                                </Badge>
                                            </div>
                                            <div class="flex items-end justify-between pl-3 pb-4 mt-0.5">
                                                <p class="text-xs text-muted-foreground">
                                                    {{ role.permissions.length }} permissions
                                                    <span v-if="role.users_count !== undefined">
                                                        • {{ role.users_count }} users
                                                    </span>
                                                </p>
                                                <div @click.stop>
                                                    <Button
                                                        @click="openEditDialog(role)"
                                                        variant="ghost"
                                                        size="sm"
                                                        class="h-6 w-6 p-0 hover:bg-muted"
                                                    >
                                                        <Cog class="h-3 w-3" />
                                                    </Button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </AccordionTrigger>

                            <AccordionContent>
                                <CardContent class="px-4 pt-2 pb-3">
                                    <div class="space-y-3">
                                        <div>
                                            <h4 class="font-medium text-xs text-muted-foreground mb-2 uppercase tracking-wide">
                                                Permissions ({{ role.permissions.length }})
                                            </h4>

                                            <div v-if="role.permissions.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-1.5">
                                                <div
                                                    v-for="permission in role.permissions"
                                                    :key="permission.id"
                                                    class="flex items-center gap-1.5 p-1.5 bg-muted/50 rounded-md"
                                                >
                                                    <div class="w-1.5 h-1.5 bg-green-500 rounded-full flex-shrink-0"></div>
                                                    <span class="text-xs font-medium">
                                                        {{ formatPermissionName(permission.name) }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div v-else class="text-center py-4">
                                                <p class="text-muted-foreground text-xs">
                                                    No permissions assigned to this role
                                                </p>
                                                <Button
                                                    @click="openEditDialog(role)"
                                                    variant="outline"
                                                    size="sm"
                                                    class="mt-2 h-7 px-2.5 text-xs"
                                                >
                                                    Assign Permissions
                                                </Button>
                                            </div>
                                        </div>

                                        <!-- Role Info -->
                                        <!-- <div class="pt-2 border-t">
                                            <div class="grid grid-cols-2 gap-4 text-xs text-muted-foreground">
                                                <div>
                                                    <span class="font-medium">Guard:</span> {{ role.guard_name }}
                                                </div>
                                                <div>
                                                    <span class="font-medium">Created:</span>
                                                    {{ new Date(role.created_at).toLocaleDateString() }}
                                                </div>
                                            </div>
                                        </div> -->
                                    </div>
                                </CardContent>
                            </AccordionContent>
                        </AccordionItem>
                    </Accordion>
                </div>

                <!-- Empty State -->
                <div v-else-if="props.roles.success && props.roles.data.length === 0" class="text-center py-12">
                    <Settings class="h-12 w-12 text-muted-foreground mx-auto mb-4" />
                    <h3 class="text-lg font-semibold mb-2">No roles found</h3>
                    <p class="text-muted-foreground mb-4">Get started by creating your first role.</p>
                    <Button @click="openCreateDialog" class="gap-2">
                        <Plus class="h-4 w-4" />
                        Create Role
                    </Button>
                </div>

                <!-- Error State -->
                <div v-else class="text-center py-12">
                    <div class="bg-destructive/10 text-destructive p-4 rounded-lg">
                        <h3 class="font-semibold mb-2">Error Loading Roles</h3>
                        <p class="text-sm">{{ props.roles.message || 'An error occurred while loading roles.' }}</p>
                    </div>
                </div>

                <!-- Role Dialog -->
                <RoleDialog
                    :open="showRoleDialog"
                    :permissions="props.permissions"
                    :editing-role="editingRole"
                    @close="handleDialogClose"
                    @save="handleRoleSave"
                />
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
