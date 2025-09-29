<template>
  <Dialog v-model:open="isOpen">
    <DialogContent class="sm:max-w-md">
      <DialogHeader>
        <DialogTitle>Request Overtime</DialogTitle>
        <DialogDescription>
          Submit your overtime request by specifying the time period.
        </DialogDescription>
      </DialogHeader>

      <form @submit.prevent="handleSubmit" class="space-y-4">
        <div class="grid grid-cols-1 gap-4">
          <!-- From DateTime -->
          <div class="space-y-2">
            <Label for="from_datetime">From</Label>
            <div class="relative">
              <Input
                id="from_datetime"
                v-model="form.from_datetime"
                type="datetime-local"
                :class="{ 'border-red-500': errors.from_datetime }"
                required
              />
              <Calendar class="absolute right-3 top-3 h-4 w-4 text-gray-400 pointer-events-none" />
            </div>
            <p v-if="errors.from_datetime" class="text-sm text-red-600">
              {{ errors.from_datetime }}
            </p>
          </div>

          <!-- To DateTime -->
          <div class="space-y-2">
            <Label for="to_datetime">To</Label>
            <div class="relative">
              <Input
                id="to_datetime"
                v-model="form.to_datetime"
                type="datetime-local"
                :class="{ 'border-red-500': errors.to_datetime }"
                required
              />
              <Calendar class="absolute right-3 top-3 h-4 w-4 text-gray-400 pointer-events-none" />
            </div>
            <p v-if="errors.to_datetime" class="text-sm text-red-600">
              {{ errors.to_datetime }}
            </p>
          </div>

          <!-- Duration Display -->
          <div v-if="calculatedDuration" class="p-3 bg-gray-50 rounded-md">
            <p class="text-sm text-gray-600">
              <strong>Duration:</strong> {{ calculatedDuration }}
            </p>
          </div>

          <!-- General Error -->
          <div v-if="errors.general" class="p-3 bg-red-50 border border-red-200 rounded-md">
            <p class="text-sm text-red-600">{{ errors.general }}</p>
          </div>
        </div>

        <DialogFooter>
          <Button
            type="button"
            variant="outline"
            @click="handleCancel"
            :disabled="loading"
          >
            Cancel
          </Button>
          <Button
            type="submit"
            :disabled="loading || !isFormValid"
          >
            <Loader2 v-if="loading" class="w-4 h-4 mr-2 animate-spin" />
            Submit Request
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Calendar, Loader2 } from 'lucide-vue-next'

// Types
interface OvertimeForm {
  from_datetime: string
  to_datetime: string
}

interface FormErrors {
  from_datetime?: string
  to_datetime?: string
  general?: string
}

// Emits
const emit = defineEmits<{
  'submitted': [data: { from: string; to: string }]
  'cancelled': []
}>()

// Reactive data
const isOpen = ref(false)
const loading = ref(false)

const form = ref<OvertimeForm>({
  from_datetime: '',
  to_datetime: '',
})

const errors = ref<FormErrors>({})

// Internal handle functions
const handleOpen = () => {
  isOpen.value = true
  resetForm()

  // Auto-fill current time for from_datetime in Japan Standard Time (JST)
  if (!form.value.from_datetime) {
    // Get current time in JST (UTC+9)
    const now = new Date()
    const jstOffset = 9 * 60 * 60 * 1000 // 9 hours in milliseconds
    const jstTime = new Date(now.getTime() + jstOffset - (now.getTimezoneOffset() * 60 * 1000))

    // Round to nearest 15 minutes
    const minutes = Math.ceil(jstTime.getMinutes() / 15) * 15
    jstTime.setMinutes(minutes)
    jstTime.setSeconds(0)
    jstTime.setMilliseconds(0)

    // Format for datetime-local input (YYYY-MM-DDTHH:MM)
    const year = jstTime.getFullYear()
    const month = String(jstTime.getMonth() + 1).padStart(2, '0')
    const day = String(jstTime.getDate()).padStart(2, '0')
    const hours = String(jstTime.getHours()).padStart(2, '0')
    const mins = String(jstTime.getMinutes()).padStart(2, '0')

    form.value.from_datetime = `${year}-${month}-${day}T${hours}:${mins}`
  }
}

const handleClose = () => {
  isOpen.value = false
  resetForm()
}

const handleCancel = () => {
  handleClose()
  emit('cancelled')
}

const handleSubmit = async () => {
  if (!validateForm()) return

  loading.value = true
  errors.value = {} // Clear previous errors

  try {
    // Only pass 'from' and 'to' to the server
    const requestData = {
      from: form.value.from_datetime,
      to: form.value.to_datetime
    }

    await router.post('/overtime-requests', requestData, {
      onSuccess: () => {
        emit('submitted', requestData)
        handleClose()
      },
      onError: (serverErrors) => {
        console.error('Server errors:', serverErrors)
        errors.value = serverErrors as FormErrors
      }
    })
  } catch (error) {
    console.error('Request failed:', error)
    errors.value.general = 'An unexpected error occurred. Please try again.'
  } finally {
    loading.value = false
  }
}

// Computed properties
const isFormValid = computed(() => {
  return form.value.from_datetime &&
         form.value.to_datetime &&
         new Date(form.value.from_datetime) < new Date(form.value.to_datetime)
})

const calculatedDuration = computed(() => {
  if (!form.value.from_datetime || !form.value.to_datetime) return null

  const from = new Date(form.value.from_datetime)
  const to = new Date(form.value.to_datetime)

  if (from >= to) return null

  const diffMs = to.getTime() - from.getTime()
  const diffHours = Math.floor(diffMs / (1000 * 60 * 60))
  const diffMinutes = Math.floor((diffMs % (1000 * 60 * 60)) / (1000 * 60))

  return `${diffHours}h ${diffMinutes}m`
})

// Validation
const validateForm = (): boolean => {
  errors.value = {}

  if (!form.value.from_datetime) {
    errors.value.from_datetime = 'Start time is required'
  }

  if (!form.value.to_datetime) {
    errors.value.to_datetime = 'End time is required'
  }

  if (form.value.from_datetime && form.value.to_datetime) {
    const from = new Date(form.value.from_datetime)
    const to = new Date(form.value.to_datetime)

    if (from >= to) {
      errors.value.to_datetime = 'End time must be after start time'
      return false
    }

    // Check if from time is in the past (more than 5 minutes ago)
    const now = new Date()
    const fiveMinutesAgo = new Date(now.getTime() - 5 * 60 * 1000)
    if (from < fiveMinutesAgo) {
      errors.value.from_datetime = 'Start time cannot be in the past'
      return false
    }

    // Validate that the times are not too far in the future
    const maxFuture = new Date()
    maxFuture.setMonth(maxFuture.getMonth() + 1)

    if (to > maxFuture) {
      errors.value.to_datetime = 'End time cannot be more than 1 month in the future'
      return false
    }
  }

  return Object.keys(errors.value).length === 0
}

const resetForm = () => {
  form.value = {
    from_datetime: '',
    to_datetime: '',
  }
  errors.value = {}
}

// Expose methods to parent component
defineExpose({
  open: handleOpen,
  close: handleClose,
  isOpen: computed(() => isOpen.value)
})
</script>
