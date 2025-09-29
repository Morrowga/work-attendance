// composables/usePermissions.ts
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function usePermissions() {
    const page = usePage();

    const permissions = computed(() => page.props.auth.permissions as string[] || []);
    const roles = computed(() => page.props.auth.roles as string[] || []);
    const user = computed(() => page.props.auth.user);

    /**
     * Check if user has a specific permission
     */
    const hasPermission = (permission: string): boolean => {
        return permissions.value.includes(permission);
    };

    /**
     * Check if user has any permission that starts with a prefix
     */
    const hasPermissionStartingWith = (prefix: string): boolean => {
        return permissions.value.some(permission => permission.startsWith(prefix));
    };

    /**
     * Check if user has a specific role
     */
    const hasRole = (role: string): boolean => {
        return roles.value.includes(role);
    };

    /**
     * Check if user has any of the specified roles
     */
    const hasAnyRole = (roleList: string[]): boolean => {
        return roleList.some(role => roles.value.includes(role));
    };

    /**
     * Check if user has all specified permissions
     */
    const hasAllPermissions = (permissionList: string[]): boolean => {
        return permissionList.every(permission => permissions.value.includes(permission));
    };

    /**
     * Check if user has any of the specified permissions
     */
    const hasAnyPermission = (permissionList: string[]): boolean => {
        return permissionList.some(permission => permissions.value.includes(permission));
    };

    /**
     * Check if user can view a specific resource
     */
    const canView = (resource: string): boolean => {
        return hasPermission(`view-${resource}`) || hasPermission(`view-${resource}s`);
    };

    /**
     * Check if user can create a specific resource
     */
    const canCreate = (resource: string): boolean => {
        return hasPermission(`create-${resource}`) || hasPermission(`create-${resource}s`);
    };

    /**
     * Check if user can edit a specific resource
     */
    const canEdit = (resource: string): boolean => {
        return hasPermission(`edit-${resource}`) || hasPermission(`edit-${resource}s`);
    };

    /**
     * Check if user can delete a specific resource
     */
    const canDelete = (resource: string): boolean => {
        return hasPermission(`delete-${resource}`) || hasPermission(`delete-${resource}s`);
    };

    /**
     * Check if user is authenticated
     */
    const isAuthenticated = computed(() => !!user.value);

    return {
        permissions,
        roles,
        user,
        hasPermission,
        hasPermissionStartingWith,
        hasRole,
        hasAnyRole,
        hasAllPermissions,
        hasAnyPermission,
        canView,
        canCreate,
        canEdit,
        canDelete,
        isAuthenticated,
    };
}
