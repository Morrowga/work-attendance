<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import CalendarView from '@/components/CalendarView.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

// Type definitions for props
interface ProjectPlan {
  project_name: string;
  actual_hour: number;
  planned_hour: number;
}

interface EmployeeDay {
  name: string;
  position: string;
  department: string;
  hourly: number;
  project_plans: ProjectPlan[];
}

interface ProjectStat {
  project_id: number;
  project_name: string;
  total_planned_hours: number;
  total_actual_hours: number;
}

interface Project {
  id: number;
  project_name: string;
}

interface DayData {
  date: string;
  employees: EmployeeDay[];
  total_project_stat: ProjectStat[];
}

// Define props interface - should include both comparisons and projects
interface Props {
  comparisons: DayData[];
  projects: Project[];
}

// Accept props from Laravel controller
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Comparison',
        href: '/comparisons',
    },
];
</script>

<template>
    <Head title="Budget vs Actual Comparison" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4 overflow-x-auto">
            <CalendarView
                :comparisons="props.comparisons"
                :projects="props.projects"
            />
        </div>
    </AppLayout>
</template>
