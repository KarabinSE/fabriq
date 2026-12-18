import { useConfigStore } from '@fabriq/stores/config'
import { usePageStore } from '@fabriq/stores/page'
import { useUserStore } from '@fabriq/stores/user'
import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'

export const useSupportStore = defineStore('support', () => {
    const configStore = useConfigStore()
    const pageStore = usePageStore()
    const userStore = useUserStore()
    const route = useRoute()

    const form = ref({
        email: userStore.user.email ?? '',
        description: '',
    })
    const axiosErrors = ref([])

    function logError(error) {
        const response = error?.response
        const request = error?.config ?? response?.config
        const url = request?.url?.split('?')[0] ?? null

        const loggedError = {
            capturedAt: new Date().toISOString(),
            status: response?.status ?? null,
            code: error?.code ?? null,
            method: request?.method?.toUpperCase() ?? null,
            url,
            data: {
                request: request ? {
                    headers: request.headers,
                    data: JSON.parse(request.data, null, 2),
                } : null,
                response: response ? {
                    data: response.data,
                } : null,
            },
        }

        axiosErrors.value = [...axiosErrors.value, loggedError].slice(-50)
    }

    const diagnostics = computed(() => {
        const config = configStore.config
        const page = pageStore.page

        return {
            capturedAt: new Date().toISOString(),
            route: {
                routeName: route.name,
                path: window.location.pathname,
            },
            config: {
                loaded: config.loaded,
                locale: configStore.activeLocale,
                supportedLocales: Object.keys(configStore.supportedLocales ?? {}),
                searchConsoleAnalytics: config.search_console_analytics,
                webAnalytics: config.web_analytics,
                developmentMode: configStore.devMode,
            },
            browser: {
                userAgent: navigator.userAgent,
                language: navigator.language,
                timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
                viewport: {
                    width: window.innerWidth,
                    height: window.innerHeight,
                },
            },
            pageStore: route.name === 'pages.edit' ? {
                pageId: page.id || null,
                templateId: page.template?.id ?? null,
                templateSlug: page.template?.data?.slug ?? null,
                published: page.published ?? null,
                activeLocale: configStore.activeLocale,
                blockCount: pageStore.blocks.flat.length,
                content: page.localizedContent,
                blocks: pageStore.blocks.index,
            } : undefined,
            axiosErrors: axiosErrors.value,
        }
    })

    function resetForm() {
        form.value = {
            email: userStore.user.email ?? '',
            description: '',
        }
        axiosErrors.value = []
    }

    return {
        form,
        diagnostics,
        resetForm,
        logError,
    }
})