<script setup lang="ts">
import SearchInput from './SearchInput.vue';
import SearchDialog from './SearchDialog.vue';
import { useSearch, type SearchField } from '@/composables/useSearch';

interface Props {
  searchUrl: string;
  fields: SearchField[];
  placeholder?: string;
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Search...'
});

const {
  isOpen,
  isLoading,
  filters,
  openSearch,
  closeSearch,
  executeSearch,
  resetSearch
} = useSearch(props.searchUrl, props.fields);

const handleSearch = () => {
  executeSearch();
};

const handleClear = () => {
  resetSearch();
};

const handleUpdateFilters = (newFilters: any) => {
  Object.assign(filters, newFilters);
};
</script>

<template>
  <div>
    <SearchInput
      :placeholder="placeholder"
      :filters="filters"
      :fields="fields"
      @click="openSearch"
      @clear="handleClear"
    />

    <SearchDialog
      :open="isOpen"
      :fields="fields"
      :filters="filters"
      :loading="isLoading"
      @update:open="closeSearch"
      @search="handleSearch"
      @clear="handleClear"
      @update:filters="handleUpdateFilters"
    />
  </div>
</template>
