// composables/useSearch.ts
import { ref, reactive } from 'vue';
import { router } from '@inertiajs/vue3';

export interface SearchField {
  key: string;
  type: 'text' | 'select' | 'date' | 'autocomplete' | 'searchable-select';
  label: string;
  placeholder?: string;
  options?: Array<{
    label: string;
    value: string | number;
    email?: string; // Additional data for user display
    employee_id?: string;
  }>;
  autocompleteUrl?: string;
  autocompleteSearchKey?: string;
  autocompleteValueKey?: string;
  autocompleLabelKey?: string;
}

export interface SearchFilters {
  [key: string]: any;
}

export function useSearch(searchUrl: string, fields: SearchField[]) {
  const isOpen = ref(false);
  const isLoading = ref(false);

  // Initialize filters object based on fields
  const filters = reactive<SearchFilters>(
    fields.reduce((acc, field) => {
      acc[field.key] = (field.type === 'select' || field.type === 'searchable-select') ? 'all' : '';
      return acc;
    }, {} as SearchFilters)
  );

  console.log('🏁 useSearch initialized with filters:', filters);

  const openSearch = () => {
    isOpen.value = true;
  };

  const closeSearch = () => {
    isOpen.value = false;
  };

  const clearFilters = () => {
    console.log('🧹 Clearing filters...');
    fields.forEach(field => {
      filters[field.key] = (field.type === 'select' || field.type === 'searchable-select') ? 'all' : '';
    });
    console.log('🧹 Filters cleared to:', filters);
  };

  const executeSearch = () => {
    isLoading.value = true;

    console.log('🚀 === EXECUTE SEARCH START ===');
    console.log('📋 Current filters before cleaning:', JSON.stringify(filters, null, 2));

    // Filter out empty values and "all" selections
    const cleanFilters = Object.entries(filters).reduce((acc, [key, value]) => {
      console.log(`🔍 Checking filter "${key}":`, {
        value,
        type: typeof value,
        isNull: value === null,
        isUndefined: value === undefined,
        isEmpty: value === '',
        isAll: value === 'all'
      });

      // Handle different value types
      const isValidValue = (() => {
        if (value === null || value === undefined) {
          console.log(`❌ ${key}: Invalid - null or undefined`);
          return false;
        }
        if (value === '' || value === 'all') {
          console.log(`❌ ${key}: Invalid - empty string or 'all'`);
          return false;
        }

        // For numbers (like user_id), check if it's a valid number
        if (typeof value === 'number') {
          const isValid = !isNaN(value) && value > 0;
          console.log(`${isValid ? '✅' : '❌'} ${key}: Number check - ${value} (valid: ${isValid})`);
          return isValid;
        }

        // For strings, check if not empty and not 'all'
        if (typeof value === 'string') {
          const trimmed = value.trim();
          const isValid = trimmed !== '' && trimmed !== 'all';
          console.log(`${isValid ? '✅' : '❌'} ${key}: String check - "${value}" -> "${trimmed}" (valid: ${isValid})`);
          return isValid;
        }

        console.log(`✅ ${key}: Other type accepted - ${value} (${typeof value})`);
        return true;
      })();

      if (isValidValue) {
        acc[key] = value;
        console.log(`✅ Added ${key} to cleanFilters:`, value);
      } else {
        console.log(`❌ Filtered out ${key}:`, value);
      }
      return acc;
    }, {} as SearchFilters);

    console.log('🎯 Clean filters to send:', JSON.stringify(cleanFilters, null, 2));
    console.log('🌐 Search URL:', searchUrl);
    console.log('🔗 Final URL will be:', `${searchUrl}?${new URLSearchParams(cleanFilters).toString()}`);

    router.get(searchUrl, cleanFilters, {
      preserveState: true,
      preserveScroll: true,
      onStart: () => {
        console.log('🌐 Router request started');
      },
      onSuccess: (page) => {
        console.log('✅ Router request successful', page);
      },
      onError: (errors) => {
        console.error('❌ Router request failed', errors);
      },
      onFinish: () => {
        console.log('🏁 Router request finished');
        isLoading.value = false;
        closeSearch();
      }
    });

    console.log('🚀 === EXECUTE SEARCH END ===');
  };

  const resetSearch = () => {
    console.log('🔄 Resetting search...');
    clearFilters();
    router.get(searchUrl, {}, {
      preserveState: true,
      preserveScroll: true,
    });
  };

  return {
    isOpen,
    isLoading,
    filters,
    openSearch,
    closeSearch,
    clearFilters,
    executeSearch,
    resetSearch
  };
}
