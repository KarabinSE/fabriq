<template>
    <FModal
        name="support-modal"
        title="Support"
        width="max-w-2xl"
    >
        <div class="flex flex-col gap-6">
            <section class="rounded-xl border border-gray-200 bg-gray-50 p-4 sm:p-5">
                <h2 class="text-base font-semibold text-gray-900">
                    Vad behöver du hjälp med?
                </h2>
                <p class="mt-1 text-sm leading-6 text-gray-600">
                    Berätta gärna vad du gjorde, vad du förväntade dig och vad som hände i stället.
                </p>
                <p class="mt-3 rounded-lg bg-white px-3 py-2.5 text-xs leading-5 text-gray-500 ring-1 ring-inset ring-gray-200">
                    Vi bifogar aktuell vy, sidstatus och grundläggande webbläsarinformation. Sidinnehåll och personuppgifter från kontot följer inte med.
                </p>
            </section>

            <FInput
                v-model="form.description"
                name="support-description"
                label="Beskriv vad som hände"
                input-type="textarea"
                placeholder="Exempel: När jag försöker spara sidan visas ett felmeddelande..."
                help-text="Ta gärna med eventuella felmeddelanden och stegen som ledde fram till problemet."
                :rows="6"
                :maxlength="5000"
                :disabled="isSubmitting"
                :character-count="true"
                rules="required"
            />
        </div>

        <details class="group mt-5 overflow-hidden rounded-xl border border-gray-200">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <span>
                    <span class="block">Tekniska uppgifter</span>
                    <span class="mt-0.5 block text-xs font-normal text-gray-500">Förhandsgranska informationen som bifogas.</span>
                </span>
                <ChevronDownIcon class="size-4 shrink-0 text-gray-500 transition-transform group-open:rotate-180" />
            </summary>
            <div class="border-t border-gray-200 bg-gray-50 p-3">
                <pre class="max-h-56 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-white p-3 font-mono text-xs leading-5 text-gray-600">{{ formattedDiagnostics }}</pre>
            </div>
        </details>

        <p
            v-if="submitError"
            class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            role="alert"
        >
            {{ submitError }}
        </p>

        <template #actions="{ close }">
            <div class="flex justify-end gap-3">
                <button
                    class="px-5 py-2.5 leading-none fabriq-btn btn-link disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="isSubmitting"
                    @click="close"
                >
                    Avbryt
                </button>
                <button
                    class="px-5 py-2.5 leading-none fabriq-btn btn-royal disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="isSubmitting"
                    @click="submitReport(close)"
                >
                    {{ isSubmitting ? 'Skickar...' : 'Skicka' }}
                </button>
            </div>
        </template>
    </FModal>
</template>

<script setup>
import { route } from '@/generated/helpers/route'
import FInput from '@fabriq/components/forms/FInput.vue'
import FModal from '@fabriq/components/forms/FModal.vue'
import { toast } from '@fabriq/components/toast/toast'
import { useConfigStore, usePageStore, useUserStore } from '@fabriq/stores'
import { ChevronDownIcon } from '@lucide/vue'
import axios from 'axios'
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'

const configStore = useConfigStore()
const pageStore = usePageStore()
const currentRoute = useRoute()
const userStore = useUserStore()

const form = ref({
    email: userStore.user.email,
    description: '',
})
const isSubmitting = ref(false)
const submitError = ref('')


const diagnostics = computed(() => {
    const config = configStore.config
    const page = pageStore.page

    return {
        capturedAt: new Date().toISOString(),
        route: {
            routeName: currentRoute.name ?? null,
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
        pageStore: currentRoute.name === 'pages.edit' ? {
            pageId: page.id || null,
            templateId: page.template?.id ?? null,
            templateSlug: page.template?.data?.slug ?? null,
            published: page.published ?? null,
            activeLocale: configStore.activeLocale,
            blockCount: pageStore.blocks.flat.length,
            content: page.localizedContent,
            blocks: pageStore.blocks.index,
        } : undefined,
    }
})

const formattedDiagnostics = computed(() => JSON.stringify(diagnostics.value, null, 2))

async function submitReport(close) {
    submitError.value = ''

    if (!form.value.description.trim()) {
        submitError.value = 'Beskriv problemet innan du fortsätter.'

        return
    }

    const report = {
        description: form.value.description.trim(),
        diagnostics: diagnostics.value,
    }

    isSubmitting.value = true

    try {
        await axios.post(route('support'), report)
        toast.success({ title: 'Supportärendet har skickats' })

        close()
    } finally {
        isSubmitting.value = false
    }
}
</script>
