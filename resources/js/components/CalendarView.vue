<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

// Type definitions to match API response
interface ProjectPlan {
  project_name: string;
  actual_hour: string | number;
  planned_hour: string | number;
}

interface EmployeeDay {
  name: string;
  position: string;
  department: string;
  hourly: string | number;
  project_plans: ProjectPlan[];
}

interface EmployeeInfo {
  name: string;
  position: string;
  department: string;
  hourly: string | number;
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

// Props - Direct array of DayData and projects
interface Props {
  comparisons: DayData[];
  projects: Project[];
}

const props = defineProps<Props>();

// Current date
const currentDate = new Date();
const selectedMonth = ref(currentDate.getMonth().toString());
const selectedYear = ref(currentDate.getFullYear().toString());
const currentSlide = ref(0);

// Pending selections for the form (before submit)
const pendingMonth = ref(currentDate.getMonth().toString());
const pendingYear = ref(currentDate.getFullYear().toString());

// Initialize values from URL query params if available
const initializeFromURL = () => {
  const urlParams = new URLSearchParams(window.location.search);
  const monthParam = urlParams.get('month');
  const yearParam = urlParams.get('year');

  if (monthParam && yearParam) {
    // Convert 1-based month from URL to 0-based for JavaScript Date
    const monthIndex = parseInt(monthParam) - 1;
    const year = parseInt(yearParam);

    if (monthIndex >= 0 && monthIndex <= 11 && year > 0) {
      selectedMonth.value = monthIndex.toString();
      selectedYear.value = year.toString();
      pendingMonth.value = monthIndex.toString();
      pendingYear.value = year.toString();
    }
  }
};

// Initialize on component mount
initializeFromURL();

// Check if there are pending changes
const hasChanges = computed(() => {
  return pendingMonth.value !== selectedMonth.value || pendingYear.value !== selectedYear.value;
});

// Months array
const months = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
];

// Years array (current year ± 5 years)
const years = computed(() => {
  const currentYear = currentDate.getFullYear();
  const yearArray = [];
  for (let i = currentYear - 5; i <= currentYear + 5; i++) {
    yearArray.push(i);
  }
  return yearArray;
});

// Get unique employees from the comparison data for selected month/year
const employees = computed(() => {
  const employeeMap = new Map<string, EmployeeInfo>();

  props.comparisons.forEach((dayData: DayData) => {
    const date = new Date(dayData.date);
    const month = date.getMonth();
    const year = date.getFullYear();

    // Only include employees from the selected month/year
    if (month === parseInt(selectedMonth.value) && year === parseInt(selectedYear.value)) {
      dayData.employees.forEach((emp: EmployeeDay) => {
        if (!employeeMap.has(emp.name)) {
          employeeMap.set(emp.name, {
            name: emp.name,
            position: emp.position,
            department: emp.department,
            hourly: emp.hourly
          });
        }
      });
    }
  });

  return Array.from(employeeMap.values());
});

// Create a map of date -> all employees data for quick lookup
const employeeDataByDate = computed(() => {
  const dataMap = new Map<number, EmployeeDay[]>();

  props.comparisons.forEach((dayData: DayData) => {
    const date = new Date(dayData.date);
    const dayOfMonth = date.getDate();
    const month = date.getMonth();
    const year = date.getFullYear();

    // Only include data for the selected month/year
    if (month === parseInt(selectedMonth.value) && year === parseInt(selectedYear.value)) {
      // Store all employees for this day
      dataMap.set(dayOfMonth, dayData.employees);
    }
  });

  return dataMap;
});

// Calculate all days in selected month
const allDaysInMonth = computed(() => {
  const date = new Date(parseInt(selectedYear.value), parseInt(selectedMonth.value) + 1, 0);
  return Array.from({ length: date.getDate() }, (_, i) => i + 1);
});

// Calculate days per slide (10 days max)
const DAYS_PER_SLIDE = 10;

const totalSlides = computed(() => {
  return Math.ceil(allDaysInMonth.value.length / DAYS_PER_SLIDE);
});

// Get current visible days (10 days per slide)
const visibleDays = computed(() => {
  const startIndex = currentSlide.value * DAYS_PER_SLIDE;
  const endIndex = Math.min(startIndex + DAYS_PER_SLIDE, allDaysInMonth.value.length);
  return allDaysInMonth.value.slice(startIndex, endIndex);
});

// Navigation functions
const goToPreviousSlide = () => {
  if (currentSlide.value > 0) {
    currentSlide.value--;
  }
};

const goToNextSlide = () => {
  if (currentSlide.value < totalSlides.value - 1) {
    currentSlide.value++;
  }
};

// Handle select value changes (only update pending values)
const handleMonthChange = (value: string) => {
  pendingMonth.value = value;
};

const handleYearChange = (value: string) => {
  pendingYear.value = value;
};

// Submit function to navigate with new query params
const submitMonthYear = () => {
  const month = parseInt(pendingMonth.value) + 1; // Convert to 1-based month for URL
  const year = parseInt(pendingYear.value);

  // Navigate to the same URL with updated query parameters
  const url = new URL(window.location.href);
  url.searchParams.set('month', month.toString());
  url.searchParams.set('year', year.toString());

  // Navigate to the new URL (this will reload the page with new data)
  window.location.href = url.toString();
};

// Helper functions
// eslint-disable-next-line @typescript-eslint/no-unused-vars
const getDayFormat = (day: number): string => {
  return ''; // Japanese format suffix
};

const isWeekend = (day: number): boolean => {
  const date = new Date(parseInt(selectedYear.value), parseInt(selectedMonth.value), day);
  const dayOfWeek = date.getDay();
  return dayOfWeek === 0 || dayOfWeek === 6; // Sunday or Saturday
};

const getProjectCellClass = (day: number, employeeName: string): string => {
  const projects = getProjectsForDay(day, employeeName);
  if (projects.length === 0) return 'bg-gray-100';

  // Use the first project to determine color for all projects on this day
  const firstProjectName = projects[0]?.project_name?.toLowerCase() || '';

  if (firstProjectName.includes('ecommerce') || firstProjectName.includes('e-commerce')) return 'bg-blue-50';
  if (firstProjectName.includes('mobile')) return 'bg-green-50';
  if (firstProjectName.includes('api')) return 'bg-yellow-50';
  if (firstProjectName.includes('website')) return 'bg-indigo-50';
  if (firstProjectName.includes('development')) return 'bg-cyan-50';
  return 'bg-gray-50';
};

const getProjectsForDay = (day: number, employeeName: string): ProjectPlan[] => {
  const dayEmployees = employeeDataByDate.value.get(day);
  if (!dayEmployees || dayEmployees.length === 0) {
    return [];
  }

  const employee = dayEmployees.find((emp: EmployeeDay) => emp.name === employeeName);
  if (!employee || !employee.project_plans || employee.project_plans.length === 0) {
    return [];
  }

  return employee.project_plans;
};

const getTotalPlan = (day: number, employeeName: string): string | number => {
  const projects = getProjectsForDay(day, employeeName);
  if (projects.length === 0) {
    return '';
  }

  let total = 0;
  projects.forEach((project: ProjectPlan) => {
    const hours = parseFloat(project.planned_hour?.toString() || '0');
    total += hours;
  });

  return total;
};

const getTotalActual = (day: number, employeeName: string): string | number => {
  const projects = getProjectsForDay(day, employeeName);
  if (projects.length === 0) {
    return '';
  }

  let total = 0;
  projects.forEach((project: ProjectPlan) => {
    const hours = parseFloat(project.actual_hour?.toString() || '0');
    total += hours;
  });

  return total;
};

const getMaxProjectsForEmployee = (employeeName: string): number => {
  let maxProjects = 0;

  for (const day of visibleDays.value) {
    const projects = getProjectsForDay(day, employeeName);
    if (projects.length > maxProjects) {
      maxProjects = projects.length;
    }
  }

  return maxProjects;
};

// Helper functions for project statistics
const getProjectStatForDay = (day: number, projectId: number): ProjectStat | null => {
  const dayData = props.comparisons.find((data: DayData) => {
    const date = new Date(data.date);
    const dayOfMonth = date.getDate();
    const month = date.getMonth();
    const year = date.getFullYear();

    return dayOfMonth === day &&
           month === parseInt(selectedMonth.value) &&
           year === parseInt(selectedYear.value);
  });

  if (!dayData || !dayData.total_project_stat) {
    return null;
  }

  return dayData.total_project_stat.find((stat: ProjectStat) => stat.project_id === projectId) || null;
};

const getProjectPlannedHours = (day: number, projectId: number): string | number => {
  const stat = getProjectStatForDay(day, projectId);
  return stat ? stat.total_planned_hours : '';
};

const getProjectActualHours = (day: number, projectId: number): string | number => {
  const stat = getProjectStatForDay(day, projectId);
  return stat ? stat.total_actual_hours : '';
};

const getProjectCellClassForStat = (day: number, projectId: number): string => {
  const stat = getProjectStatForDay(day, projectId);
  if (!stat) return 'bg-gray-100';

  const projectName = stat.project_name?.toLowerCase() || '';

  if (projectName.includes('ecommerce') || projectName.includes('e-commerce')) return 'bg-blue-50';
  if (projectName.includes('mobile')) return 'bg-green-50';
  if (projectName.includes('api')) return 'bg-yellow-50';
  if (projectName.includes('website')) return 'bg-indigo-50';
  if (projectName.includes('development')) return 'bg-cyan-50';
  return 'bg-gray-50';
};

// Watch for changes to reset slide position
watch([selectedMonth, selectedYear], () => {
  currentSlide.value = 0;
});
</script>

<template>
  <div class="w-full">
    <!-- Month and Year Selector -->
    <div class="flex items-center gap-4 mb-6">
      <div class="flex items-center gap-2">
        <label class="text-sm font-medium">Month:</label>
        <Select :model-value="pendingMonth" @update:model-value="handleMonthChange">
          <SelectTrigger class="w-[140px]">
            <SelectValue placeholder="Select month" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem
              v-for="(month, index) in months"
              :key="index"
              :value="index.toString()"
            >
              {{ month }}
            </SelectItem>
          </SelectContent>
        </Select>
      </div>

      <div class="flex items-center gap-2">
        <label class="text-sm font-medium">Year:</label>
        <Select :model-value="pendingYear" @update:model-value="handleYearChange">
          <SelectTrigger class="w-[100px]">
            <SelectValue placeholder="Select year" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem
              v-for="year in years"
              :key="year"
              :value="year.toString()"
            >
              {{ year }}
            </SelectItem>
          </SelectContent>
        </Select>
      </div>

      <!-- Submit Button -->
      <button
        @click="submitMonthYear"
        :disabled="!hasChanges"
        class="px-4 py-2 rounded-md transition-colors"
        :class="hasChanges
          ? 'bg-[#000] text-white'
          : 'bg-gray-300 text-gray-500 cursor-not-allowed'"
      >
        Submit
      </button>

      <div class="ml-4 text-lg font-semibold">
        {{ months[parseInt(selectedMonth)] }} {{ selectedYear }}
      </div>
    </div>

    <!-- Navigation Controls -->
    <div class="flex items-center justify-between mb-4">
      <button
        @click="goToPreviousSlide"
        :disabled="currentSlide === 0"
        class="flex items-center px-4 py-2 bg-[#000] text-white rounded-md disabled:bg-gray-300 disabled:cursor-not-allowed"
      >
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
        </svg>
        Previous
      </button>

      <div class="flex items-center gap-2">
        <span class="text-sm text-gray-600">
          Days {{ (currentSlide * DAYS_PER_SLIDE) + 1 }} - {{ Math.min((currentSlide + 1) * DAYS_PER_SLIDE, allDaysInMonth.length) }}
          of {{ allDaysInMonth.length }}
        </span>
        <div class="flex gap-1">
          <div
            v-for="(slide, index) in totalSlides"
            :key="index"
            class="w-2 h-2 rounded-full"
            :class="index === currentSlide ? 'bg-[#000]' : 'bg-gray-300'"
          ></div>
        </div>
      </div>

      <button
        @click="goToNextSlide"
        :disabled="currentSlide === totalSlides - 1"
        class="flex items-center px-4 py-2 bg-[#000] text-white rounded-md disabled:bg-gray-300 disabled:cursor-not-allowed"
      >
        Next
        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
        </svg>
      </button>
    </div>

    <!-- Calendar Table -->
    <div class="overflow-x-auto border border-gray-300 rounded-lg">
      <table class="w-full border-collapse bg-white">
        <!-- Header Rows -->
        <thead>
          <!-- Day Numbers Row -->
          <tr class="bg-gray-50">
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td
              v-for="day in visibleDays"
              :key="`day-${day}`"
              class="border border-gray-300 p-1 text-center text-xs font-medium"
            >
              {{ day }}{{ getDayFormat(day) }}
            </td>
          </tr>

          <!-- JP Date Row -->
          <tr class="bg-gray-100">
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2 text-xs font-medium">JP date</td>
            <td
              v-for="day in visibleDays"
              :key="`jp-${day}`"
              class="border border-gray-300 p-1 text-center text-xs"
            >
              {{ isWeekend(day) ? 'off' : '' }}
            </td>
          </tr>

          <!-- MM Date Row -->
          <tr class="bg-gray-100">
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2"></td>
            <td class="border border-gray-300 p-2 text-xs">MM date</td>
            <td
              v-for="day in visibleDays"
              :key="`mm-${day}`"
              class="border border-gray-300 p-1 text-center text-xs"
            >
              {{ isWeekend(day) ? 'off' : '' }}
            </td>
          </tr>
        </thead>

        <!-- Employee Data - Loop through all employees -->
        <tbody v-if="employees.length > 0">
          <!-- Loop through each employee -->
          <template v-for="(employee, employeeIndex) in employees" :key="employee.name">
            <!-- Employee Header Row -->
            <tr class="bg-blue-50">
              <td class="border border-gray-300 p-2 font-bold text-xs" colspan="5">{{ employee.name }} - {{ employee.position }} - Hourly Rate: {{ parseFloat(employee.hourly.toString()).toLocaleString() }}</td>
              <td
                v-for="day in visibleDays"
                :key="`header-${employee.name}-${day}`"
                class="border border-gray-300 p-1 bg-blue-50"
              ></td>
            </tr>

            <!-- Dynamic Project Rows -->
            <template v-for="projectIndex in getMaxProjectsForEmployee(employee.name)" :key="`project-${employee.name}-${projectIndex}`">
              <!-- Project Name Row -->
              <tr>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2 text-xs font-medium">Project {{ projectIndex }}</td>
                <td
                  v-for="day in visibleDays"
                  :key="`project-${projectIndex}-name-${employee.name}-${day}`"
                  class="border border-gray-300 p-1 text-center text-xs"
                  :class="getProjectCellClass(day, employee.name)"
                >
                  {{ getProjectsForDay(day, employee.name)[projectIndex - 1]?.project_name || '' }}
                </td>
              </tr>

              <!-- Project Plan Row -->
              <tr>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2 text-xs font-medium">Plan</td>
                <td
                  v-for="day in visibleDays"
                  :key="`project-${projectIndex}-plan-${employee.name}-${day}`"
                  class="border border-gray-300 p-1 text-center text-xs"
                >
                  {{ getProjectsForDay(day, employee.name)[projectIndex - 1]?.planned_hour || '' }}
                </td>
              </tr>

              <!-- Project Actual Row -->
              <tr>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2 text-xs font-medium">Actual</td>
                <td
                  v-for="day in visibleDays"
                  :key="`project-${projectIndex}-actual-${employee.name}-${day}`"
                  class="border border-gray-300 p-1 text-center text-xs"
                >
                  {{ getProjectsForDay(day, employee.name)[projectIndex - 1]?.actual_hour || '' }}
                </td>
              </tr>
            </template>

            <!-- Handle case when no projects -->
            <template v-if="getMaxProjectsForEmployee(employee.name) === 0">
              <tr>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2 text-xs font-medium">No Projects</td>
                <td
                  v-for="day in visibleDays"
                  :key="`no-project-${employee.name}-${day}`"
                  class="border border-gray-300 p-1 text-center text-xs bg-gray-100"
                >
                  -
                </td>
              </tr>
            </template>

            <!-- Total Plan Row -->
            <tr class="bg-gray-50">
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2 text-xs font-medium">Total plan</td>
              <td
                v-for="day in visibleDays"
                :key="`total-plan-${employee.name}-${day}`"
                class="border border-gray-300 p-1 text-center text-xs font-medium"
              >
                {{ getTotalPlan(day, employee.name) }}
              </td>
            </tr>

            <!-- Total Actual Row -->
            <tr class="bg-gray-50">
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2 text-xs font-medium">Total actual</td>
              <td
                v-for="day in visibleDays"
                :key="`total-actual-${employee.name}-${day}`"
                class="border border-gray-300 p-1 text-center text-xs font-medium"
              >
                {{ getTotalActual(day, employee.name) }}
              </td>
            </tr>

            <!-- Add spacing between employees (except for the last one) -->
            <tr v-if="employeeIndex < employees.length - 1" class="bg-gray-200">
              <td class="border border-gray-300 p-1" colspan="5"></td>
              <td
                v-for="day in visibleDays"
                :key="`spacer-${employee.name}-${day}`"
                class="border border-gray-300 p-1"
              ></td>
            </tr>
          </template>
        </tbody>

        <!-- Project Statistics Section -->
        <tbody v-if="projects && projects.length > 0">
          <!-- Spacer Row -->
          <tr class="bg-gray-300">
            <td class="border border-gray-300 p-2" colspan="5"></td>
            <td
              v-for="day in visibleDays"
              :key="`project-spacer-${day}`"
              class="border border-gray-300 p-1"
            ></td>
          </tr>

          <!-- Project Section Header -->
          <tr class="bg-orange-100">
            <td class="border border-gray-300 p-2 font-bold text-sm" colspan="5">PROJECT STATISTICS</td>
            <td
              v-for="day in visibleDays"
              :key="`project-header-${day}`"
              class="border border-gray-300 p-1 bg-orange-100"
            ></td>
          </tr>

          <!-- Loop through each project -->
          <template v-for="(project, projectIndex) in projects" :key="project.id">
            <!-- Project Header Row -->
            <tr class="bg-purple-50">
              <td class="border border-gray-300 p-2 font-bold text-xs" colspan="5">{{ project.project_name }}</td>
              <td
                v-for="day in visibleDays"
                :key="`project-header-${project.id}-${day}`"
                class="border border-gray-300 p-1 bg-purple-50"
              ></td>
            </tr>

            <!-- Project Total Plan Row -->
            <tr>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2 text-xs font-medium">Total Plan</td>
              <td
                v-for="day in visibleDays"
                :key="`project-plan-${project.id}-${day}`"
                class="border border-gray-300 p-1 text-center text-xs font-medium"
                :class="getProjectCellClassForStat(day, project.id)"
              >
                {{ getProjectPlannedHours(day, project.id) }}
              </td>
            </tr>

            <!-- Project Total Actual Row -->
            <tr>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2"></td>
              <td class="border border-gray-300 p-2 text-xs font-medium">Total Actual</td>
              <td
                v-for="day in visibleDays"
                :key="`project-actual-${project.id}-${day}`"
                class="border border-gray-300 p-1 text-center text-xs font-medium"
                :class="getProjectCellClassForStat(day, project.id)"
              >
                {{ getProjectActualHours(day, project.id) }}
              </td>
            </tr>

            <!-- Add spacing between projects (except for the last one) -->
            <tr v-if="projectIndex < projects.length - 1" class="bg-gray-200">
              <td class="border border-gray-300 p-1" colspan="5"></td>
              <td
                v-for="day in visibleDays"
                :key="`project-spacer-${project.id}-${day}`"
                class="border border-gray-300 p-1"
              ></td>
            </tr>
          </template>
        </tbody>

        <!-- Empty state when no employee data -->
        <tbody v-else-if="employees.length === 0">
          <tr>
            <td colspan="5" class="border border-gray-300 p-4 text-center text-gray-500">
              No employee data available for selected month/year
            </td>
            <td
              v-for="day in visibleDays"
              :key="`empty-${day}`"
              class="border border-gray-300 p-1"
            ></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
