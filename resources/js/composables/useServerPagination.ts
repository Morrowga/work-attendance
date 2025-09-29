import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

export function useServerPagination(currentPage: number, lastPage: number) {
    const loading = ref(false);

    const goToPage = (page: number) => {
        if (page === currentPage || page < 1 || page > lastPage || loading.value) {
            return;
        }

        loading.value = true;

        router.get(
            window.location.pathname,
            {
                ...Object.fromEntries(new URLSearchParams(window.location.search)),
                page
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ['data'],
                onFinish: () => {
                    loading.value = false;
                },
            }
        );
    };

    const nextPage = () => goToPage(currentPage + 1);
    const previousPage = () => goToPage(currentPage - 1);
    const firstPage = () => goToPage(1);
    const lastPageGo = () => goToPage(lastPage);

    const paginationRange = computed(() => {
        const delta = 2;
        let start = Math.max(1, currentPage - delta);
        let end = Math.min(lastPage, currentPage + delta);

        if (currentPage <= delta) {
            end = Math.min(lastPage, 2 * delta + 1);
        }
        if (currentPage >= lastPage - delta) {
            start = Math.max(1, lastPage - 2 * delta);
        }

        const range = [];
        for (let i = start; i <= end; i++) {
            range.push(i);
        }
        return range;
    });

    const canGoNext = computed(() => currentPage < lastPage);
    const canGoPrevious = computed(() => currentPage > 1);
    const showStartEllipsis = computed(() => paginationRange.value[0] > 1);
    const showEndEllipsis = computed(() => paginationRange.value[paginationRange.value.length - 1] < lastPage);

    return {
        loading,
        goToPage,
        nextPage,
        previousPage,
        firstPage,
        lastPage: lastPageGo,
        paginationRange,
        canGoNext,
        canGoPrevious,
        showStartEllipsis,
        showEndEllipsis,
    };
}
