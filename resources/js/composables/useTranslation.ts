import { usePage, router } from '@inertiajs/vue3'
import { computed } from 'vue'

export function useTranslation() {
    const page = usePage()

    const locale = computed(() => (page.props as any).locale as string || 'en')
    const availableLocales = computed(() => (page.props as any).availableLocales as Record<string, string> || {})
    const translations = computed(() => (page.props as any).translations as Record<string, any> || {})

    const t = (key: string, replacements: Record<string, string> = {}): string => {
        const translationObj = translations.value

        // Support nested keys like 'nav.Dashboard'
        let translation = getNestedValue(translationObj, key) || key

        Object.keys(replacements).forEach(placeholder => {
            translation = translation.replace(`:${placeholder}`, replacements[placeholder])
        })

        return translation
    }

    // Helper function to get nested values
    const getNestedValue = (obj: any, path: string): string | null => {
        return path.split('.').reduce((current, key) => {
            return current && current[key] !== undefined ? current[key] : null
        }, obj)
    }

    const switchLocale = async (newLocale: string) => {
        await router.post('/locale', {
            locale: newLocale
        }, {
            preserveScroll: true,
            preserveState: false,
            onSuccess: () => {
            console.log('Locale switch successful');
            },
            onError: (errors) => {
                console.log('Locale switch error:', errors);
            }
        })
    }

    return {
        locale,
        availableLocales,
        translations,
        t,
        switchLocale
    }
}
