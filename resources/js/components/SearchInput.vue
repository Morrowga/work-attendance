<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { computed } from 'vue';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Search, X } from 'lucide-vue-next';
import { type SearchField, type SearchFilters } from '@/composables/useSearch';

interface Props {
  placeholder?: string;
  filters: SearchFilters;
  hasActiveFilters?: boolean;
  fields?: SearchField[];
}

interface Emits {
  (e: 'click'): void;
  (e: 'clear'): void;
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Search...'
});

const emit = defineEmits<Emits>();

// Check if there are any active filters
const hasFilters = computed(() => {
  return Object.values(props.filters).some(value => {
    if (value === null || value === undefined) return false;
    if (value === '' || value === 'all') return false;
    if (typeof value === 'number') return !isNaN(value) && value > 0;
    if (typeof value === 'string') return value.trim() !== '' && value !== 'all';
    return true;
  });
});

// Create a display text for active filters
const filterDisplayText = computed(() => {
  const activeFilters: string[] = [];

  Object.entries(props.filters).forEach(([key, value]) => {
    const isActiveValue = (() => {
      if (value === null || value === undefined) return false;
      if (value === '' || value === 'all') return false;
      if (typeof value === 'number') return !isNaN(value) && value > 0;
      if (typeof value === 'string') return value.trim() !== '' && value !== 'all';
      return true;
    })();

    if (isActiveValue) {
      const field = props.fields?.find(f => f.key === key);
      const fieldLabel = field?.label || key;

      if (field?.type === 'date') {
        try {
          const date = new Date(value);
          const formattedDate = date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
          });
          activeFilters.push(`${fieldLabel}: ${formattedDate}`);
        } catch {
          activeFilters.push(`${fieldLabel}: ${value}`);
        }
      } else if (field?.type === 'select' || field?.type === 'searchable-select') {
        const option = field.options?.find(opt =>
          opt.value.toString() === value.toString()
        );
        const displayValue = option?.label || value;
        activeFilters.push(`${fieldLabel}: ${displayValue}`);
      } else {
        activeFilters.push(`${fieldLabel}: ${value}`);
      }
    }
  });

  if (activeFilters.length === 0) {
    return props.placeholder;
  }

  if (activeFilters.length === 1) {
    return activeFilters[0];
  }

  return `${activeFilters.length} filters active`;
});

// Get active filter badges for detailed view
const activeFilterBadges = computed(() => {
  const badges: Array<{ key: string; label: string; value: string }> = [];

  Object.entries(props.filters).forEach(([key, value]) => {
    const isActiveValue = (() => {
      if (value === null || value === undefined) return false;
      if (value === '' || value === 'all') return false;
      if (typeof value === 'number') return !isNaN(value) && value > 0;
      if (typeof value === 'string') return value.trim() !== '' && value !== 'all';
      return true;
    })();

    if (isActiveValue) {
      const field = props.fields?.find(f => f.key === key);
      const fieldLabel = field?.label || key;

      let displayValue = value;

      if (field?.type === 'date') {
        try {
          const date = new Date(value);
          displayValue = date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric'
          });
        } catch {
          displayValue = value;
        }
      } else if (field?.type === 'select' || field?.type === 'searchable-select') {
        const option = field.options?.find(opt =>
          opt.value.toString() === value.toString()
        );
        displayValue = option?.label || value;
      }

      badges.push({
        key,
        label: fieldLabel,
        value: displayValue
      });
    }
  });

  return badges;
});

const handleInputClick = () => {
  emit('click');
};

const handleClear = () => {
  emit('clear');
};
</script>

<template>
  <div class="space-y-2">
    <div class="relative flex items-center gap-2">
      <div class="relative flex-1">
        <Input
          :value="filterDisplayText"
          readonly
          class="pl-10 cursor-pointer"
          :class="{ 'text-foreground': hasFilters, 'text-muted-foreground': !hasFilters }"
          @click="handleInputClick"
        />
        <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
      </div>

      <Button
        v-if="hasFilters"
        variant="outline"
        size="sm"
        @click="handleClear"
        class="px-3"
      >
        <X class="h-4 w-4" />
      </Button>
    </div>

    <!-- Display active filter badges -->
    <div v-if="activeFilterBadges.length > 0" class="flex flex-wrap gap-2">
      <Badge
        v-for="badge in activeFilterBadges"
        :key="badge.key"
        variant="secondary"
        class="text-xs"
      >
        {{ badge.label }}: {{ badge.value }}
      </Badge>
    </div>
  </div>
</template>
