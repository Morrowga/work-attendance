<!-- eslint-disable @typescript-eslint/no-unused-vars -->
<script setup lang="ts">
import { ref } from 'vue';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';

interface Props {
    open: boolean;
}

interface Emits {
    (e: 'update:open', value: boolean): void;
    (e: 'confirm', reason: string): void;
    (e: 'cancel'): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const rejectionReason = ref('');
const isSubmitting = ref(false);

// const handleClose = () => {
//     emit('update:open', false);
//     resetForm();
// };

const handleCancel = () => {
    emit('cancel');
    resetForm();
};

const handleConfirm = async () => {
    if (!rejectionReason.value.trim()) {
        return;
    }

    isSubmitting.value = true;

    try {
        emit('confirm', rejectionReason.value.trim());
        resetForm();
    } finally {
        isSubmitting.value = false;
    }
};

const resetForm = () => {
    rejectionReason.value = '';
    isSubmitting.value = false;
};

// Reset form when dialog opens
const handleOpenChange = (open: boolean) => {
    if (open) {
        resetForm();
    }
    emit('update:open', open);
};
</script>

<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="max-w-md" :show-close="false">
            <DialogHeader>
                <DialogTitle class="text-lg font-semibold text-red-600">
                    Reject Leave Request
                </DialogTitle>
            </DialogHeader>

            <div class="space-y-4">
                <p class="text-sm text-muted-foreground">
                    Please provide a reason for rejecting this leave request. This will be sent to the employee.
                </p>

                <div class="space-y-2">
                    <Label for="rejection-reason" class="text-sm font-medium">
                        Rejection Reason <span class="text-red-500">*</span>
                    </Label>
                    <Textarea
                        id="rejection-reason"
                        v-model="rejectionReason"
                        placeholder="Enter the reason for rejection..."
                        rows="4"
                        class="resize-none"
                        :disabled="isSubmitting"
                    />
                    <p class="text-xs text-muted-foreground">
                        Minimum 1 character required
                    </p>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <Button
                        variant="outline"
                        @click="handleCancel"
                        :disabled="isSubmitting"
                        class="text-gray-600 hover:text-gray-800"
                    >
                        Cancel
                    </Button>

                    <Button
                        variant="destructive"
                        @click="handleConfirm"
                        :disabled="!rejectionReason.trim() || isSubmitting"
                        class="bg-red-600 hover:bg-red-700"
                    >
                        <span v-if="isSubmitting">Processing...</span>
                        <span v-else>Confirm Rejection</span>
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
