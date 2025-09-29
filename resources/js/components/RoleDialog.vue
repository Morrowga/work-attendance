<script setup lang="ts">
import { watch, computed } from 'vue';
import { Save, X } from 'lucide-vue-next';
import { useForm } from '@inertiajs/vue3';

import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { ScrollArea } from '@/components/ui/scroll-area';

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
    open: boolean;
    permissions: Permission[];
    editingRole?: Role | null;
}

interface Emits {
    (e: 'close'): void;
    (e: 'success'): void;
}

const props = withDefaults(defineProps<Props>(), {
    editingRole: null,
});

const emit = defineEmits<Emits>();

const isEditing = computed(() => props.editingRole !== null);
const dialogTitle = computed(() => isEditing.value ? 'Edit Role' : 'Create Role');

// Inertia form setup
const form = useForm({
    name: '',
    permissions: [] as number[],
    guard_name: 'web'
});

const formatPermissionName = (permission: string) => {
    return permission
        .replace(/-/g, ' ')
        .replace(/\b\w/g, l => l.toUpperCase());
};

// Group permissions by category (assuming permission names follow a pattern like 'category-action')
const groupedPermissions = computed(() => {
    const groups: Record<string, Permission[]> = {};

    props.permissions.forEach(permission => {
        const parts = permission.name.split('-');
        const category = parts.length > 1 ? parts[0] : 'general';

        if (!groups[category]) {
            groups[category] = [];
        }
        groups[category].push(permission);
    });

    return groups;
});

const isPermissionSelected = (permissionId: number) => {
    return form.permissions.includes(permissionId);
};

const handlePermissionToggle = (permissionId: number, checked: boolean) => {
    console.log('Permission toggle:', permissionId, checked); // Debug log

    if (checked) {
        // Add permission if not already present
        if (!form.permissions.includes(permissionId)) {
            form.permissions.push(permissionId);
        }
    } else {
        // Remove permission
        const index = form.permissions.indexOf(permissionId);
        if (index > -1) {
            form.permissions.splice(index, 1);
        }
    }

    console.log('Updated permissions:', form.permissions); // Debug log
};

const handleCategoryToggle = (categoryPermissions: Permission[], checked: boolean) => {
    console.log('Category toggle:', checked, categoryPermissions.length); // Debug log

    const categoryIds = categoryPermissions.map(p => p.id);

    if (checked) {
        // Add all permissions from this category that aren't already selected
        categoryIds.forEach(id => {
            if (!form.permissions.includes(id)) {
                form.permissions.push(id);
            }
        });
    } else {
        // Remove all permissions from this category
        categoryIds.forEach(id => {
            const index = form.permissions.indexOf(id);
            if (index > -1) {
                form.permissions.splice(index, 1);
            }
        });
    }

    console.log('Updated permissions after category toggle:', form.permissions); // Debug log
};

const isCategoryFullySelected = (categoryPermissions: Permission[]) => {
    return categoryPermissions.length > 0 && categoryPermissions.every(p => form.permissions.includes(p.id));
};

// const isCategoryPartiallySelected = (categoryPermissions: Permission[]) => {
//     return categoryPermissions.some(p => form.permissions.includes(p.id)) &&
//            !categoryPermissions.every(p => form.permissions.includes(p.id));
// };

const resetForm = () => {
    form.reset();
    form.clearErrors();
};

const populateForm = () => {
    if (props.editingRole) {
        form.name = props.editingRole.name;
        // Clear and repopulate permissions array
        form.permissions.splice(0, form.permissions.length);
        form.permissions.push(...props.editingRole.permissions.map(p => p.id));
        form.guard_name = props.editingRole.guard_name || 'web';
    } else {
        resetForm();
    }
};

const handleSave = async () => {
    if (!form.name.trim()) return;

    if (isEditing.value && props.editingRole) {
        // Update existing role
        form.put(`/settings/roles/${props.editingRole.id}`, {
            onSuccess: () => {
                emit('success');
                emit('close');
                resetForm();
            },
            onError: (errors) => {
                console.error('Update role errors:', errors);
            }
        });
    } else {
        // Create new role
        form.post('/settings/roles', {
            onSuccess: () => {
                emit('success');
                emit('close');
                resetForm();
            },
            onError: (errors) => {
                console.error('Create role errors:', errors);
            }
        });
    }
};

const handleClose = () => {
    if (!form.processing) {
        emit('close');
    }
};

// Watch for dialog open/close and editing role changes
watch(() => props.open, (newValue) => {
    if (newValue) {
        populateForm();
    } else {
        // Clear errors when dialog closes
        form.clearErrors();
    }
});

watch(() => props.editingRole, () => {
    if (props.open) {
        populateForm();
    }
});
</script>

<template>
    <Dialog :open="open" @update:open="handleClose">
        <DialogContent class="!max-w-screen-xl max-h-[90vh] flex flex-col">
            <DialogHeader>
                <DialogTitle>{{ dialogTitle }}</DialogTitle>
                <DialogDescription>
                    {{ isEditing ? 'Update the role name and permissions.' : 'Create a new role with specific permissions.' }}
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="handleSave" class="space-y-6 px-5">
                <!-- Role Name -->
                <div class="space-y-2">
                    <Label for="role-name">Role Name</Label>
                    <Input
                        id="role-name"
                        type="text"
                        v-model="form.name"
                        placeholder="Enter role name (e.g., Manager, Editor, Viewer)"
                        :disabled="form.processing"
                        :class="{ 'border-red-500': form.errors.name }"
                        @keydown.enter="handleSave"
                    />
                    <p v-if="form.errors.name" class="text-sm text-red-500">{{ form.errors.name }}</p>
                </div>

                <!-- Permissions -->
                <div class="space-y-4">
                    <div>
                        <Label class="text-base font-semibold">Permissions</Label>
                        <p class="text-sm text-muted-foreground">
                            Select the permissions for this role by toggling the switches.
                        </p>
                    </div>

                    <ScrollArea class="h-[400px]">
                        <div class="space-y-4 pr-4">
                            <div
                                v-for="(categoryPermissions, category) in groupedPermissions"
                                :key="category"
                            >
                                <Card class="shadow-none">
                                    <CardHeader class="pb-3">
                                        <div class="flex items-center gap-3 select-none">
                                            <!-- Category Switch using correct Reka UI API -->
                                            <Switch
                                                :model-value="isCategoryFullySelected(categoryPermissions)"
                                                @update:model-value="(checked: boolean) => handleCategoryToggle(categoryPermissions, checked)"
                                                :disabled="form.processing"
                                            />
                                            <CardTitle
                                                class="text-sm capitalize font-medium cursor-pointer"
                                                @click="handleCategoryToggle(categoryPermissions, !isCategoryFullySelected(categoryPermissions))"
                                            >
                                                {{ category }}
                                                <span class="text-muted-foreground font-normal">
                                                    ({{ categoryPermissions.filter(p => isPermissionSelected(p.id)).length }}/{{ categoryPermissions.length }})
                                                </span>
                                                <!-- <span v-if="isCategoryPartiallySelected(categoryPermissions)" class="text-orange-500 ml-1">
                                                    (partial)
                                                </span> -->
                                            </CardTitle>
                                        </div>
                                    </CardHeader>
                                    <CardContent class="pt-0">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                            <div
                                                v-for="permission in categoryPermissions"
                                                :key="permission.id"
                                                class="flex items-center space-x-3 p-2 rounded-md hover:bg-muted/50"
                                            >
                                                <!-- Individual Permission Switch using correct Reka UI API -->
                                                <Switch
                                                    :model-value="isPermissionSelected(permission.id)"
                                                    @update:model-value="(checked: boolean) => handlePermissionToggle(permission.id, checked)"
                                                    :disabled="form.processing"
                                                />
                                                <Label
                                                    class="text-sm select-none flex-1 cursor-pointer"
                                                    @click="handlePermissionToggle(permission.id, !isPermissionSelected(permission.id))"
                                                >
                                                    {{ formatPermissionName(permission.name) }}
                                                </Label>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>
                        </div>
                    </ScrollArea>

                    <p v-if="form.errors.permissions" class="text-sm text-red-500">{{ form.errors.permissions }}</p>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-between pt-4 border-t">
                    <div class="text-sm text-muted-foreground">
                        {{ form.permissions.length }} of {{ permissions.length }} permissions selected
                    </div>

                    <div class="flex items-center gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            @click="handleClose"
                            :disabled="form.processing"
                        >
                            <X class="h-4 w-4 mr-2" />
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="!form.name.trim() || form.processing"
                        >
                            <Save class="h-4 w-4 mr-2" />
                            {{ form.processing ? 'Saving...' : (isEditing ? 'Update Role' : 'Create Role') }}
                        </Button>
                    </div>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
