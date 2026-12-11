<template>
    <div>
        <UiSectionHeader class="mb-4">
            Globala inställningar
        </UiSectionHeader>
        <UiCard :padding="false">
            <template #header>
                <div class="px-6">
                    Inställningar
                </div>
            </template>

            <ul class="p-2">
                <li
                    v-if="sections.loading"
                    class="px-6 py-8 text-center text-sm text-gray-500"
                    aria-live="polite"
                >
                    Hämtar globala inställningar...
                </li>

                <li
                    v-else-if="sections.error"
                    class="px-6 py-8 text-center text-sm text-red-600"
                    role="alert"
                >
                    {{ sections.error }}
                </li>

                <li
                    v-else-if="sections.data.length === 0"
                    class="px-6 py-10 text-center"
                >
                    <p class="text-base font-medium text-gray-900">
                        Inga globala inställningar ännu
                    </p>
                    <p class="mt-1 text-sm text-gray-500">
                        När inställningar har lagts till visas de här.
                    </p>
                </li>

                <li
                    v-for="section in sections.data"
                    :key="section.handle"
                    class="px-2 my-1 group"
                >
                    <RouterLink
                        class="flex items-center w-full justify-between  text-sm border border-gray-300 rounded group py-2 px-4 mb-2 group-hover:bg-gray-50"
                        :to="{ name: 'globals.edit', params: { handle: section.handle } }"
                    >
                        {{ section.name }}
                        <span class="text-gray-400 transition-transform group-hover:translate-x-1 group-hover:text-royal-600" aria-hidden="true">→</span>
                    </RouterLink>
                </li>
            </ul>
        </UiCard>
    </div>
</template>

<script setup>
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { computedAsync } from '@vueuse/core'
import axios from 'axios'

const sections = computedAsync(async() => {
    try {
        const response = await axios.get('/api/admin/globals')

        return {
            data: response.data.data,
            loading: false,
            error: null,
        }
    } catch (exception) {
        console.error(exception)

        return {
            data: null,
            loading: false,
            error: 'Kunde inte hämta globala inställningar.',
        }
    }
}, {
    data: [],
    loading: true,
    error: null,
})
</script>
