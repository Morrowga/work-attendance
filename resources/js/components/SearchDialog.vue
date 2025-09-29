<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Search, X } from 'lucide-vue-next';
import { type SearchField, type SearchFilters } from '@/composables/useSearch';

interface Props {
  open: boolean;
  fields: SearchField[];
  filters: SearchFilters;
  loading?: boolean;
}

interface Emits {
  (e: 'update:open', value: boolean): void;
  (e: 'search'): void;
  (e: 'clear'): void;
  (e: 'update:filters', filters: SearchFilters): void;
}

const props = withDefaults(defineProps<Props>(), {
  loading: false
});

const emit = defineEmits<Emits>();

// Local form values - only sent when search is clicked
const formValues = ref<SearchFilters>({ ...props.filters });

// Autocomplete state
const autocompleteOptions = ref<{ [key: string]: any[] }>({});
const autocompleteLoading = ref<{ [key: string]: boolean }>({});

// Watch for prop changes and update local state
watch(() => props.filters, (newFilters) => {
  formValues.value = { ...newFilters };
}, { deep: true });

// Watch for dialog open/close to sync form values
watch(() => props.open, (isOpen) => {
  if (isOpen) {
    formValues.value = { ...props.filters };
  }
});

const handleSearch = () => {
  // Only now do we emit the form values to parent
  const cleanedFilters = { ...formValues.value };

  // Handle user_id specifically
  Object.keys(cleanedFilters).forEach(key => {
    const value = cleanedFilters[key];

    if (key === 'user_id') {
      if (value === 'all' || value === '' || value === null || value === undefined) {
        cleanedFilters[key] = 'all';
      } else {
        const numericValue = typeof value === 'string' ? parseInt(value, 10) : value;
        cleanedFilters[key] = numericValue;
      }
    }
  });

  emit('update:filters', cleanedFilters);
  emit('search');
};

const handleClear = () => {
  formValues.value = {};
  emit('clear');
};

const handleClose = () => {
  emit('update:open', false);
};

// Update form value locally (no external emission)
const updateFormValue = (key: string, value: any) => {
  formValues.value[key] = value;
};

// Get the current value for select
const getCurrentSelectValue = (field: SearchField) => {
  const value = formValues.value[field.key];

  if (value === null || value === undefined || value === '' || value === 'all') {
    return 'all';
  }

  return value.toString();
};

// Ensure date format is correct for HTML date input (YYYY-MM-DD)
const formatDateForInput = (dateString: string): string => {
  if (!dateString) return '';

  if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
    return dateString;
  }

  try {
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return '';
    return date.toISOString().split('T')[0];
  } catch (error) {
    console.error('Date formatting error:', error);
    return '';
  }
};

// Clear specific date field
const clearDateField = (key: string) => {
  updateFormValue(key, '');
};

// Handle autocomplete search for users
const searchAutocomplete = async (field: SearchField, query: string) => {
  if (query.length < 2) {
    autocompleteOptions.value[field.key] = [];
    return;
  }

  autocompleteLoading.value[field.key] = true;

  try {
    if (field.autocompleteUrl) {
      const response = await fetch(`${field.autocompleteUrl}?q=${encodeURIComponent(query)}`);
      const data = await response.json();
      autocompleteOptions.value[field.key] = data;
    } else if (field.options) {
      autocompleteOptions.value[field.key] = field.options.filter(option =>
        option.label.toLowerCase().includes(query.toLowerCase())
      );
    }
  } catch (error) {
    console.error('Autocomplete search error:', error);
    autocompleteOptions.value[field.key] = [];
  } finally {
    autocompleteLoading.value[field.key] = false;
  }
};

// Handle user selection from autocomplete
const selectAutocompleteOption = (fieldKey: string, option: any) => {
  updateFormValue(fieldKey, option.value);
  autocompleteOptions.value[fieldKey] = [];
};

// Get display value for selected option
const getSelectedOptionLabel = (field: SearchField, value: any) => {
  if (!value || value === 'all') return '';

  const option = field.options?.find(opt => opt.value.toString() === value.toString());
  return option?.label || value;
};

// Check if any filters are active in the current form
const hasActiveFormValues = computed(() => {
  return Object.values(formValues.value).some(value => value && value !== '' && value !== 'all');
});
</script>

<template>
  <Dialog :open="open" @update:open="handleClose">
    <DialogContent class="sm:max-w-md">
      <DialogHeader>
        <DialogTitle class="flex items-center gap-2">
          <Search class="h-5 w-5" />
          Search Filters
        </DialogTitle>
      </DialogHeader>

      <div class="space-y-4 py-4">
        <div v-for="field in fields" :key="field?.key || 'unknown'" class="space-y-2">
          <Label v-if="field" :for="field.key">{{ field.label }}</Label>

          <!-- Text Input - Direct v-model binding to form values -->
          <Input
            v-if="field && field.type === 'text'"
            :id="field.key"
            v-model="formValues[field.key]"
            :placeholder="field.placeholder"
            class="w-full"
          />

          <!-- Select Dropdown -->
          <Select
            v-else-if="field.type === 'select' && field.options"
            :value="getCurrentSelectValue(field)"
            @update:value="(value:any) => updateFormValue(field.key, value)"
          >
            <SelectTrigger class="w-full">
              <SelectValue :placeholder="field.placeholder || 'Select option'" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem
                value="all"
                @click="() => updateFormValue(field.key, 'all')"
              >
                All
              </SelectItem>
              <SelectItem
                v-for="option in field.options"
                :key="option.value"
                :value="option.value.toString()"
                @click="() => updateFormValue(field.key, option.value.toString())"
              >
                {{ option.label }}
              </SelectItem>
            </SelectContent>
          </Select>

          <!-- Searchable Select for Users -->
          <div v-else-if="field && field.type === 'searchable-select'" class="relative">
            <div class="relative">
              <Input
                :id="field.key"
                :value="getSelectedOptionLabel(field, formValues[field.key])"
                :placeholder="field.placeholder || 'Search and select...'"
                class="w-full pr-8"
                @input="searchAutocomplete(field, ($event.target as HTMLInputElement)?.value || '')"
                @focus="searchAutocomplete(field, ($event.target as HTMLInputElement)?.value || '')"
              />

              <!-- Clear button -->
              <Button
                v-if="formValues[field.key] && formValues[field.key] !== 'all'"
                variant="ghost"
                size="sm"
                @click="updateFormValue(field.key, '')"
                class="absolute right-1 top-1/2 transform -translate-y-1/2 h-6 w-6 p-0"
              >
                <X class="h-3 w-3" />
              </Button>

              <!-- Dropdown with search results -->
              <div
                v-if="autocompleteOptions[field.key]?.length > 0"
                class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-md shadow-lg max-h-60 overflow-auto"
              >
                <div
                  v-for="option in autocompleteOptions[field.key]"
                  :key="option.value"
                  class="px-3 py-2 hover:bg-gray-100 cursor-pointer border-b border-gray-100 last:border-b-0"
                  @click="selectAutocompleteOption(field.key, option)"
                >
                  <div class="font-medium">{{ option.label }}</div>
                  <div v-if="option.email" class="text-sm text-gray-500">{{ option.email }}</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Date Input -->
          <div v-else-if="field && field.type === 'date'" class="flex gap-2">
            <Input
              :id="field.key"
              type="date"
              :model-value="formatDateForInput(formValues[field.key] || '')"
              :placeholder="field.placeholder"
              class="flex-1"
              @update:model-value="updateFormValue(field.key, $event)"
            />
            <Button
              v-if="formValues[field.key]"
              variant="outline"
              size="sm"
              @click="clearDateField(field.key)"
              class="px-2"
            >
              <X class="h-4 w-4" />
            </Button>
          </div>

          <!-- Enhanced Autocomplete -->
          <div v-else-if="field && field.type === 'autocomplete'" class="relative">
            <Input
              :id="field.key"
              :value="getSelectedOptionLabel(field, formValues[field.key]) || formValues[field.key]"
              :placeholder="field.placeholder"
              class="w-full"
              @input="searchAutocomplete(field, ($event.target as HTMLInputElement)?.value || '')"
              @focus="searchAutocomplete(field, formValues[field.key] || '')"
            />

            <!-- Loading indicator -->
            <div v-if="autocompleteLoading[field.key]" class="absolute right-3 top-1/2 transform -translate-y-1/2">
              <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-gray-900"></div>
            </div>

            <!-- Autocomplete dropdown -->
            <div
              v-if="autocompleteOptions[field.key]?.length > 0"
              class="absolute z-10 w-full mt-1 bg-white border border-gray-200 rounded-md shadow-lg max-h-60 overflow-auto"
            >
              <div
                v-for="option in autocompleteOptions[field.key]"
                :key="option.value || option.id"
                class="px-3 py-2 hover:bg-gray-100 cursor-pointer border-b border-gray-100 last:border-b-0"
                @click="selectAutocompleteOption(field.key, option)"
              >
                <div class="font-medium">{{ option.label || option.name }}</div>
                <div v-if="option.email" class="text-sm text-gray-500">{{ option.email }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <DialogFooter class="gap-2">
        <Button
          variant="outline"
          @click="handleClear"
          :disabled="!hasActiveFormValues || loading"
          class="flex items-center gap-2"
        >
          <X class="h-4 w-4" />
          Clear
        </Button>

        <Button
          variant="outline"
          @click="handleClose"
          :disabled="loading"
        >
          Cancel
        </Button>

        <Button
          @click="handleSearch"
          :disabled="loading"
          class="flex items-center gap-2"
        >
          <Search class="h-4 w-4" />
          {{ loading ? 'Searching...' : 'Search' }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
