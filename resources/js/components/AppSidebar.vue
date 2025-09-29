<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
// import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Activity, Calculator, CalendarCog, FolderCog, HandCoins, Languages, LayoutGrid, MonitorCheck, Users } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';
import NavFooter from './NavFooter.vue';
import { useTranslation } from '@/composables/useTranslation';
import { usePermissions } from '@/composables/usePermissions';
import { computed } from 'vue';

const { locale, switchLocale, t } = useTranslation();
const { canView, hasPermission, permissions } = usePermissions();

// Define navigation items with their required permissions
const navigationItems = computed(() => [
    {
        title: t('nav.Dashboard'),  // Changed from t('Dashboard')
        href: '/dashboard',
        icon: LayoutGrid,
        permission: 'view-dashboard',
    },
    {
        title: t('employees.Employees'),  // Changed from t('Employees')
        href: '/employees',
        icon: Users,
        permission: 'view-employees',
    },
    {
        title: t('attendances.Attendance'),  // Changed from t('Attendance')
        href: '/attendances',
        icon: MonitorCheck,
        permission: 'view-attendances',
    },
    {
        title: t('attendances.Attendance'),  // Changed from t('Attendance')
        href: '/employee-attendance',
        icon: MonitorCheck,
        permission: 'view-employee-attendances',
    },
    {
        title: t('project.Project Management'),  // Changed from t('Project Management')
        href: '/projects',
        icon: FolderCog,
        permission: 'view-projects',
    },
    {
        title: t('schedule.Schedule Registration'),  // Changed from t('Schedule Registration')
        href: '/schedule-registrations',
        icon: CalendarCog,
        permission: 'view-schedule',
    },
    {
        title: t('comparison.Comparison'),  // Changed from t('Comparison')
        href: '/comparisons',
        icon: Calculator,
        permission: 'view-comparison',
    },
    {
        title: t('nav.Accounting'),  // Changed from t('Accounting')
        href: '/accountings',
        icon: Activity,
        permission: 'view-accountings',
    },
    {
        title: t('attendances.Expense Registration'),  // Changed from t('Expense Registration')
        href: '/expenses',
        icon: HandCoins,
        permission: 'view-expenses',
    },
]);
// Filter navigation items based on user permissions
const mainNavItems = computed(() => {
    return navigationItems.value.filter(item => {
        // If no permission is specified, show the item
        if (!item.permission) return true;

        // Check if user has the specific permission
        return hasPermission(item.permission);
    }).map(item => ({
        title: item.title,
        href: item.href,
        icon: item.icon,
    }));
});

// Alternative approach using canView helper
// const mainNavItems = computed(() => [
//     canView('dashboard') && {
//         title: t('Dashboard'),
//         href: '/dashboard',
//         icon: LayoutGrid,
//     },
//     canView('employees') && {
//         title: t('Employees'),
//         href: '/employees',
//         icon: Users,
//     },
//     canView('attendances') && {
//         title: t('Attendance'),
//         href: '/attendances',
//         icon: MonitorCheck,
//     },
//     canView('projects') && {
//         title: t('Project Management'),
//         href: '/projects',
//         icon: FolderCog,
//     },
//     canView('schedule_registrations') && {
//         title: t('Schedule Registration'),
//         href: '/schedule-registrations',
//         icon: CalendarCog,
//     },
//     canView('comparisons') && {
//         title: t('Comparison'),
//         href: '/comparisons',
//         icon: Calculator,
//     },
//     canView('accountings') && {
//         title: t('Accounting'),
//         href: '/accoutings',
//         icon: Activity,
//     },
//     canView('expense_registrations') && {
//         title: t('Expense Registration'),
//         href: '/expense-registrations',
//         icon: HandCoins,
//     },
// ].filter(Boolean));

// Dynamic footer nav items based on current locale
const footerNavItems = computed<NavItem[]>(() => [
    {
        title: locale.value === 'en' ? 'JP' : 'EN',
        href: '#',
        icon: Languages,
        onClick: () => {
            const newLocale = locale.value === 'en' ? 'ja' : 'en';
            switchLocale(newLocale);
        }
    },
]);

// Debug: Log user permissions (remove in production)
// console.log('User permissions:', permissions.value);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
