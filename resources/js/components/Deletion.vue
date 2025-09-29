<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { ref } from 'vue';
import { Trash2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { useDeletion } from '@/composables/useDeletion';

interface Props {
    id: number | string;
    url: string;
    title?: string;
    description?: string;
    confirmText?: string;
    cancelText?: string;
    disabled?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Are you absolutely sure?',
    description: 'This action cannot be undone. This will permanently delete this item.',
    confirmText: 'Delete',
    cancelText: 'Cancel',
    disabled: false,
});



const emit = defineEmits<{
    success: [];
    error: [error: any];
}>();

const { deleteItem, isDeleting } = useDeletion();
const open = ref(false);

const handleDelete = async () => {
    try {
        await deleteItem(props.url, props.id);
        open.value = false;
        emit('success');
    } catch (error) {
        emit('error', error);
    }
};

const handleClick = (e: Event) => {
    e.stopPropagation();
};
</script>

<template>
    <AlertDialog v-model:open="open">
        <AlertDialogTrigger as-child>
            <Button
                size="sm"
                variant="ghost"
                :disabled="disabled || isDeleting"
                @click="handleClick"
                title="Delete"
            >
                <Trash2 class="h-4 w-4 text-red-500" />
            </Button>
        </AlertDialogTrigger>
        <AlertDialogContent @click.stop>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription>
                    {{ description }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel :disabled="isDeleting">
                    {{ cancelText }}
                </AlertDialogCancel>
                <AlertDialogAction
                    @click="handleDelete"
                    :disabled="isDeleting"
                    class="bg-red-600 hover:bg-red-700 focus:ring-red-600"
                >
                    <span v-if="isDeleting">Deleting...</span>
                    <span v-else>{{ confirmText }}</span>
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
