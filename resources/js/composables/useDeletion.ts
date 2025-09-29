import { readonly, ref } from 'vue';
import { router } from '@inertiajs/vue3';

export function useDeletion() {
    const isDeleting = ref(false);
    const error = ref<string | null>(null);

    const deleteItem = async (url: string, id: number | string): Promise<void> => {
        if (isDeleting.value) return;

        return new Promise((resolve, reject) => {
            isDeleting.value = true;
            error.value = null;

            const deleteUrl = url.includes(':id')
                ? url.replace(':id', String(id))
                : `${url}/${id}`;

            router.delete(deleteUrl, {
                onSuccess: () => {
                    isDeleting.value = false;
                    resolve();
                },
                onError: (errors) => {
                    isDeleting.value = false;
                    error.value = errors.message || 'An error occurred while deleting the item';
                    reject(new Error(error.value));
                },
                onFinish: () => {
                    isDeleting.value = false;
                }
            });
        });
    };

    const clearError = () => {
        error.value = null;
    };

    return {
        isDeleting: readonly(isDeleting),
        error: readonly(error),
        deleteItem,
        clearError,
    };
}
