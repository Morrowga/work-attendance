<script setup lang="ts">
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { BadgeCheck, XCircle, AlertTriangle, Info, X } from 'lucide-vue-next';

interface SnackbarMessage {
    id: string;
    type: 'success' | 'error' | 'warning' | 'info';
    message: string;
    duration?: number;
}

// State
const messages = ref<SnackbarMessage[]>([]);
const page = usePage();

// Auto-remove timeout refs
const timeouts = new Map<string, number>();

// Icons for different message types
const icons = {
    success: BadgeCheck,
    error: XCircle,
    warning: AlertTriangle,
    info: Info,
};

// Colors for different message types
const getVariant = (type: string) => {
    switch (type) {
        case 'success':
            return 'default';
        case 'error':
            return 'destructive';
        case 'warning':
            return 'default';
        case 'info':
            return 'default';
        default:
            return 'default';
    }
};

const getColorClasses = (type: string) => {
    switch (type) {
        case 'success':
            return 'border-green-200 bg-green-50 text-green-800';
        case 'error':
            return 'border-red-200 bg-red-50 text-red-800';
        case 'warning':
            return 'border-yellow-200 bg-yellow-50 text-yellow-800';
        case 'info':
            return 'border-blue-200 bg-blue-50 text-blue-800';
        default:
            return 'border-gray-200 bg-gray-50 text-gray-800';
    }
};

const getIconColorClass = (type: string) => {
    switch (type) {
        case 'success':
            return 'text-green-600';
        case 'error':
            return 'text-red-600';
        case 'warning':
            return 'text-yellow-600';
        case 'info':
            return 'text-blue-600';
        default:
            return 'text-gray-600';
    }
};

// Add message to queue
const addMessage = (type: SnackbarMessage['type'], message: string, duration = 5000) => {
    const id = Date.now().toString() + Math.random().toString(36).substr(2, 9);
    const newMessage: SnackbarMessage = {
        id,
        type,
        message,
        duration,
    };

    messages.value.push(newMessage);

    // Auto-remove after duration
    if (duration > 0) {
        const timeout = setTimeout(() => {
            removeMessage(id);
        }, duration);
        timeouts.set(id, timeout);
    }
};

// Remove message
const removeMessage = (id: string) => {
    const index = messages.value.findIndex(msg => msg.id === id);
    if (index > -1) {
        messages.value.splice(index, 1);
    }

    // Clear timeout if exists
    const timeout = timeouts.get(id);
    if (timeout) {
        clearTimeout(timeout);
        timeouts.delete(id);
    }
};

// Keep track of processed flash messages to avoid duplicates
const processedFlash = ref<string | null>(null);

// Watch for flash messages from Laravel
watch(
    () => page.props.flash,
    (flash: any) => {
        if (flash) {
            // Create a unique key for this flash message set
            const flashKey = JSON.stringify(flash);

            // Skip if we've already processed this exact flash message set
            if (processedFlash.value === flashKey) {
                return;
            }

            // Mark this flash message set as processed
            processedFlash.value = flashKey;

            if (flash.success) {
                addMessage('success', flash.success);
            }
            if (flash.error) {
                addMessage('error', flash.error);
            }
            if (flash.warning) {
                addMessage('warning', flash.warning);
            }
            if (flash.info) {
                addMessage('info', flash.info);
            }
        }
    },
    { immediate: true, deep: true }
);

// Expose methods for manual use
defineExpose({
    addMessage,
    removeMessage,
});
</script>

<template>
    <!-- Snackbar Container -->
    <div class="fixed top-4 right-4 z-50 space-y-2 max-w-md w-full">
        <TransitionGroup
            name="snackbar"
            tag="div"
            class="space-y-2"
        >
            <div
                v-for="message in messages"
                :key="message.id"
                class="transform transition-all duration-300 ease-in-out"
            >
                <Alert
                    :variant="getVariant(message.type)"
                    :class="[
                        getColorClasses(message.type),
                        'shadow-lg border-l-4 pr-2'
                    ]"
                >
                    <component
                        :is="icons[message.type]"
                        :class="['h-4 w-4', getIconColorClass(message.type)]"
                    />
                    <AlertDescription class="flex items-center justify-between">
                        <span class="flex-1 pr-2">{{ message.message }}</span>
                        <Button
                            variant="ghost"
                            size="sm"
                            @click="removeMessage(message.id)"
                            class="h-6 w-6 p-0 hover:bg-black/5 rounded-full flex-shrink-0"
                        >
                            <X class="h-3 w-3" />
                        </Button>
                    </AlertDescription>
                </Alert>
            </div>
        </TransitionGroup>
    </div>
</template>

<style scoped>
/* Snackbar animations */
.snackbar-enter-active {
    transition: all 0.3s ease-out;
}

.snackbar-leave-active {
    transition: all 0.3s ease-in;
}

.snackbar-enter-from {
    transform: translateX(100%);
    opacity: 0;
}

.snackbar-leave-to {
    transform: translateX(100%);
    opacity: 0;
}

.snackbar-move {
    transition: transform 0.3s ease;
}
</style>
