<template>
    <div>
        <UiSectionHeader>
            Redigera inställning
            <template #subtitle>
                {{ section?.name }}
            </template>
            <template #tools>
                <div class="space-x-4 whitespace-nowrap">
                    <RouterLink
                        :to="{name: 'globals.index'}"
                        class="inline-flex px-6 py-2.5 my-0 leading-none fabriq-btn btn-link"
                    >
                        Avbryt
                    </RouterLink>
                    <FButton
                        :click="save"
                        class="px-6 py-2.5 leading-none fabriq-btn btn-royal"
                    >
                        Spara
                    </FButton>
                </div>
            </template>
        </UiSectionHeader>
        <FTabs
            v-if="Object.keys(locales).length > 0"
            @change="setLanguage"
        >
            <FTab
                v-for="(locale, code) in locales"
                :key="code"
                :value-key="code"
                :title="locale.native"
                class="py-0!"
            />
        </FTabs>


        <UiCard class="max-w-3xl">
            <p
                v-if="error"
                class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                role="alert"
            >
                {{ error }}
            </p>
            <div
                v-if="loading"
                class="py-12 text-center text-sm text-gray-500"
                aria-live="polite"
            >
                Hämtar inställningar...
            </div>
            <template v-else-if="section">
                <div
                    v-if="groups.length > 1"
                    class="mb-6 flex flex-wrap gap-x-6 border-b border-gray-200"
                >
                    <button
                        v-for="group in groups"
                        :key="group"
                        type="button"
                        class="-mb-px border-b-2 px-1 pb-3 text-sm transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-royal-500"
                        :class="activeGroup === group ? 'border-royal-500 font-semibold text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-800'"
                        :aria-pressed="activeGroup === group"
                        @click="activeGroup = group"
                    >
                        {{ group }}
                    </button>
                </div>
                <div
                    v-if="!section.fields.length"
                    class="rounded-md border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center"
                >
                    <p class="text-sm font-medium text-gray-800">
                        Inga fält ännu
                    </p>
                    <p class="mt-1 text-sm text-gray-500">
                        Inga fält har skapats för denna sektion.
                    </p>
                </div>
                <div
                    v-for="field in visibleFields"
                    :key="field.key"
                    class="mb-6 last:mb-0"
                >
                    <FInput
                        v-if="field.type === 'text' || field.type === 'textarea'"
                        :model-value="contents[config.activeLocale]?.[field.key]"
                        :type="field.type"
                        :label="field.name"
                        :name="field.key"
                        @update:model-value="value => setFieldValue(field, value)"
                    />
                    <div
                        v-else-if="field.type === 'image'"
                        class="w-full max-w-sm"
                    >
                        <FImageInput
                            :model-value="contents[config.activeLocale]?.[field.key]"
                            :label="field.name"
                            :name="field.key"
                            :field-key="field.key"
                            :model-id="section.id"
                            @update:model-value="value => setFieldValue(field, value)"
                        />
                    </div>
                </div>
            </template>
        </UiCard>
    </div>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FImageInput from '@fabriq/components/forms/FImageInput.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FTab from '@fabriq/components/forms/tabs/FTab.vue'
import FTabs from '@fabriq/components/forms/tabs/FTabs.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import axios from 'axios'
import { computed, onActivated, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useConfigStore } from '@fabriq/stores'
import { toast } from '@fabriq/components/toast/toast'

const route = useRoute()
const config = useConfigStore()
const section = ref(null)
const contents = ref({})
const activeGroup = ref('')
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const locales = computed(() => config.supportedLocales)
const groups = computed(() => [...new Set((section.value?.fields ?? []).map(field => field.group || 'Default'))])
const visibleFields = computed(() => section.value.fields.filter(field => (field.group || 'Default') === activeGroup.value))

onActivated(async () => {
    loading.value = true
    section.value = null
    contents.value = {}
    error.value = ''

    try {
        await config.initiated
        const localeKeys = Object.keys(locales.value)

        if (!localeKeys.length) {
            throw new Error('No enabled locales')
        }

        const results = await Promise.all(localeKeys.map(async locale => {
            const response = await axios.get(`/api/admin/globals/${encodeURIComponent(route.params.handle)}`, {
                params: {
                    locale_override: locale,
                },
            })

            return [locale, response.data.data]
        }))

        section.value = results[0][1]
        contents.value = Object.fromEntries(results.map(([locale, data]) => [locale, data.content]))

        if (!localeKeys.includes(config.activeLocale)) {
            config.setActiveLocale(localeKeys[0])
        }

        activeGroup.value = groups.value[0] ?? ''
    } catch (exception) {
        console.error(exception)
        error.value = 'Kunde inte hämta globala inställningar.'
    } finally {
        loading.value = false
    }
})

function setFieldValue(field, value) {
    const localeKeys = field.translated ? [config.activeLocale] : Object.keys(contents.value)

    for (const locale of localeKeys) {
        contents.value[locale][field.key] = value
    }
}

async function save() {
    saving.value = true
    error.value = ''

    try {
        const content = Object.fromEntries(section.value.fields.map(field => {
            const value = contents.value[config.activeLocale][field.key]

            return [field.key, field.type === 'image' ? value?.id ?? null : value ?? null]
        }))

        await axios.put(`/api/admin/globals/${encodeURIComponent(section.value.handle)}`, {
            locale: config.activeLocale,
            content,
        })
        toast.success({
            title: 'Globala inställningar har sparats',
        })
    } catch (exception) {
        console.error(exception)
        error.value = exception.response?.data?.message ?? 'Kunde inte spara globala inställningar.'
    } finally {
        saving.value = false
    }
}

function setLanguage(key) {
    config.setActiveLocale(key)
}
</script>
