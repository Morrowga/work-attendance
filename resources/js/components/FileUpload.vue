<script setup lang="ts">
import { ref, computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Upload, X, File, Image, FileText, AlertCircle } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { useTranslation } from '@/composables/useTranslation';

const { t } = useTranslation();
interface Props {
    files?: File[];
    disabled?: boolean;
    error?: string;
    maxFileSize?: number; // in MB
    maxFiles?: number;
    acceptedTypes?: string[];
}

interface Emits {
    (e: 'update:files', files: File[]): void;
}

const props = withDefaults(defineProps<Props>(), {
    files: () => [],
    disabled: false,
    maxFileSize: 2,
    maxFiles: 10,
    acceptedTypes: () => ['image/*', 'application/pdf', '.doc', '.docx', '.txt']
});

const emit = defineEmits<Emits>();

const fileInput = ref<HTMLInputElement>();
const isDragOver = ref(false);
const uploadError = ref<string>('');

const formatFileSize = (bytes: number): string => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};

const getFileIcon = (file: File) => {
    if (file.type.startsWith('image/')) return Image;
    if (file.type === 'application/pdf') return FileText;
    if (file.type.includes('document') || file.type.includes('text')) return FileText;
    return File;
};

const validateFile = (file: File): string | null => {
    const maxSizeBytes = props.maxFileSize * 1024 * 1024;

    if (file.size > maxSizeBytes) {
        return `File "${file.name}" is too large. Maximum size is ${props.maxFileSize}MB.`;
    }

    // Check if file type is accepted
    const isAccepted = props.acceptedTypes.some(type => {
        if (type.startsWith('.')) {
            return file.name.toLowerCase().endsWith(type.toLowerCase());
        }
        if (type.includes('/*')) {
            const baseType = type.split('/')[0];
            return file.type.startsWith(baseType);
        }
        return file.type === type;
    });

    if (!isAccepted) {
        return `File type "${file.type}" is not accepted.`;
    }

    return null;
};

const addFiles = (newFiles: FileList | File[]) => {
    uploadError.value = '';
    const filesArray = Array.from(newFiles);
    const validFiles: File[] = [];
    const errors: string[] = [];

    // Check total file count
    if (props.files.length + filesArray.length > props.maxFiles) {
        uploadError.value = `Cannot upload more than ${props.maxFiles} files.`;
        return;
    }

    // Validate each file
    filesArray.forEach(file => {
        const error = validateFile(file);
        if (error) {
            errors.push(error);
        } else {
            // Check for duplicates
            const isDuplicate = props.files.some(existingFile =>
                existingFile.name === file.name && existingFile.size === file.size
            );
            if (!isDuplicate) {
                validFiles.push(file);
            } else {
                errors.push(`File "${file.name}" is already selected.`);
            }
        }
    });

    if (errors.length > 0) {
        uploadError.value = errors.join(' ');
    }

    if (validFiles.length > 0) {
        emit('update:files', [...props.files, ...validFiles]);
    }
};

const removeFile = (index: number) => {
    const newFiles = [...props.files];
    newFiles.splice(index, 1);
    emit('update:files', newFiles);
    uploadError.value = '';
};

const handleFileSelect = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files.length > 0) {
        addFiles(target.files);
        // Reset input
        target.value = '';
    }
};

const handleDrop = (event: DragEvent) => {
    event.preventDefault();
    isDragOver.value = false;

    if (props.disabled) return;

    const files = event.dataTransfer?.files;
    if (files && files.length > 0) {
        addFiles(files);
    }
};

const handleDragOver = (event: DragEvent) => {
    event.preventDefault();
    if (!props.disabled) {
        isDragOver.value = true;
    }
};

const handleDragLeave = (event: DragEvent) => {
    event.preventDefault();
    isDragOver.value = false;
};

const triggerFileSelect = () => {
    if (!props.disabled) {
        fileInput.value?.click();
    }
};

const canAddMoreFiles = computed(() => {
    return props.files.length < props.maxFiles && !props.disabled;
});
</script>

<template>
    <div class="space-y-4">
        <!-- Upload Area -->
        <div
            @drop="handleDrop"
            @dragover="handleDragOver"
            @dragleave="handleDragLeave"
            @click="triggerFileSelect"
            :class="cn(
                'border-2 border-dashed rounded-lg p-6 transition-colors',
                isDragOver ? 'border-blue-500 bg-blue-50' : 'border-gray-300',
                disabled ? 'opacity-50 cursor-not-allowed bg-gray-50' : 'hover:border-gray-400 hover:bg-gray-50',
                error ? 'border-red-500 bg-red-50' : ''
            )"
        >
            <!-- Upload Interface (always visible) -->
            <div class="text-center cursor-pointer">
                <Upload class="mx-auto h-8 w-8 text-gray-400 mb-3" />
                <div class="space-y-1">
                    <p class="text-sm font-medium text-gray-700">
                        <span v-if="canAddMoreFiles">{{ t('attendances.Click to upload or drag and drop') }}</span>
                        <span v-else>Maximum files reached ({{ maxFiles }})</span>
                    </p>
                    <p class="text-xs text-gray-500">
                        {{ t('attendances.Supported: Images, PDF, Documents (max 2 MB each)') }}
                    </p>
                    <p v-if="files.length > 0" class="text-xs text-blue-600">
                        {{ files.length }} / {{ maxFiles }} files selected
                    </p>
                </div>
            </div>

            <!-- File List (inside upload area) -->
            <div v-if="files.length > 0" class="mt-6 pt-6 border-t border-gray-200">
                <h4 class="text-sm font-medium text-gray-700 mb-3">Uploaded Files</h4>
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    <div
                        v-for="(file, index) in files"
                        :key="`${file.name}-${index}`"
                        class="flex items-center gap-3 p-3 bg-white rounded-lg border border-gray-200 shadow-sm"
                        @click.stop
                    >
                        <component
                            :is="getFileIcon(file)"
                            class="h-5 w-5 text-gray-500 flex-shrink-0"
                        />
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-700 truncate">
                                {{ file.name }}
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ formatFileSize(file.size) }}
                            </p>
                        </div>
                        <Button
                            variant="ghost"
                            size="sm"
                            @click.stop="removeFile(index)"
                            :disabled="disabled"
                            class="text-red-500 hover:text-red-700 hover:bg-red-50 h-8 w-8 p-0"
                        >
                            <X class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </div>

            <input
                ref="fileInput"
                type="file"
                multiple
                class="hidden"
                :accept="acceptedTypes.join(',')"
                @change="handleFileSelect"
                :disabled="disabled || !canAddMoreFiles"
            />
        </div>

        <!-- Upload Error -->
        <Alert v-if="uploadError" variant="destructive">
            <AlertCircle class="h-4 w-4" />
            <AlertDescription>{{ uploadError }}</AlertDescription>
        </Alert>
    </div>
</template>
