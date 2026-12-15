<template>
    <div class="@container/page">
        <div
            v-if="!config.web_analytics"
            class="grid grow grid-cols-4 gap-8 mt-16"
        >
            <StatsBox
                :delay="0"
                :number="counts.page ?? '-'"
                title="Antal sidor"
            />
            <StatsBox
                :delay="0"
                :number="counts.article ?? '-'"
                title="Antal nyheter"
            />
            <StatsBox
                :delay="0"
                :number="counts.image ?? '-'"
                title="Antal bilder"
            />
            <StatsBox
                :delay="0"
                :number="counts.file ?? '-'"
                title="Antal filer"
            />
        </div>

        <div>
            <h2 class="font-light text-3xl md:text-4xl">
                Att göra
            </h2>

            <UiCard
                class="overflow-hidden rounded-xl"
                :padding="false"
                no-shadow
            >
                <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-gray-200">
                    <div>
                        <h3 class="font-medium text-gray-800">
                            Sidor som saknar SEO
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Komplettera sidornas SEO för att hjälpa dem synas i sökresultat.
                        </p>
                    </div>
                    <SpinIcon v-if="loadingTodos" class="size-5 animate-spin text-royal-500" />
                </div>

                <div
                    v-if="loadingTodos"
                    class="space-y-3 px-6 py-5"
                    aria-label="Laddar SEO-sidor"
                >
                    <Skeleton
                        v-for="row in 3"
                        :key="row"
                        class="h-12 w-full rounded-lg"
                    />
                </div>
                <div
                    v-else-if="pageTodos?.seo?.length"
                    class="grid gap-3 p-4 @xl:grid-cols-2 @5xl:grid-cols-3"
                >
                    <RouterLink
                        v-for="page in pageTodos.seo"
                        :key="page.id"
                        :to="{ name: 'pages.edit', params: { id: page.id } }"
                        class="group gap-3 rounded-lg border border-gray-200 bg-white p-4 duration-50 hover:border-royal-300 hover:bg-royal-50"
                    >
                        <div class="flex justify-between w-full gap-2">
                            <span class="block truncate font-medium text-gray-800">{{ page.name }}</span>
                            <span class="shrink-0 rounded-full bg-gold-500 px-2.5 py-1 h-max text-xs/tight font-semibold text-white">Lägg till SEO</span>
                        </div>

                        <div class="mt-3 min-w-0 flex-1 space-y-2">
                            <ul
                                v-if="Object.keys(page.issues)?.length"
                                class="flex flex-wrap gap-1.5"
                            >
                                <li
                                    v-for="issue in page.issues"
                                    :key="issue"
                                    class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600"
                                >
                                    {{ issue }}
                                </li>
                            </ul>

                        </div>
                    </RouterLink>
                </div>
                <div v-else class="px-6 py-8 text-center">
                    <div class="mx-auto mb-3 flex size-10 items-center justify-center rounded-full bg-green-50 text-green-600">
                        <CheckIcon class="size-4 stroke-2" />
                    </div>
                    <p class="font-medium text-gray-800">
                        Alla sidor har SEO
                    </p>
                    <p class="mt-1 text-sm text-gray-500">
                        Snyggt jobbat! Inget att göra här just nu.
                    </p>
                </div>
            </UiCard>
        </div>

        <div
            v-if="config.web_analytics"
            class="flex mt-5 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <h2 class="font-light text-3xl md:text-4xl">
                Statistik
            </h2>
            <div class="flex items-center gap-3">
                <SpinIcon
                    v-if="analyticsLoading"
                    class="w-6 h-6 animate-spin text-royal-500"
                />
                <FSelect
                    v-model="analyticsPeriod"
                    name="analytics-period"
                    :options="analyticsPeriods"
                    :disabled="analyticsLoading"
                    :clearable="false"
                    class="w-full sm:w-64"
                    @update:model-value="changeAnalyticsPeriod"
                />
            </div>
        </div>

        <template v-if="chartData && config.web_analytics">
            <UiCard
                class="rounded-xl"
                no-shadow
            >
                <div class="flex gap-4">
                    <HelpText>Totalt antal besökare: {{ chartData.total.visits }}</HelpText>
                    <HelpText>Totalt antal visningar: {{ chartData.total.pageViews }}</HelpText>
                </div>
                <LineChart
                    v-if="chartData"
                    :options="{}"
                    :data="chartData.daily"
                />
            </UiCard>
            <AnalyticsStats
                v-if="chartData"
                :data="chartData"
            />
        </template>
        <template v-else-if="analyticsLoading && config.web_analytics">
            <UiCard
                class="rounded-xl"
                no-shadow
            >
                <div class="h-6 flex gap-4">
                    <Skeleton class="h-4 w-48" />
                    <Skeleton class="h-4 w-48" />
                </div>
                <div class="flex h-80 items-end gap-3 px-2">
                    <Skeleton
                        v-for="height in ['35%', '55%', '42%', '72%', '50%', '85%', '62%', '95%', '68%', '78%', '48%', '88%']"
                        :key="height"
                        class="flex-1 rounded-t"
                        :style="{ height }"
                    />
                </div>
            </UiCard>
            <UiCard
                class="overflow-hidden rounded-xl"
                :padding="false"
                no-shadow
            >
                <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-gray-200">
                    <div>
                        <h3 class="font-medium text-gray-800">
                            Besök per källa
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Här kan du se var besökare kommer ifrån
                        </p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-px bg-gray-200 md:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="section in 6"
                        :key="section"
                        class="space-y-4 bg-white px-6 py-5"
                    >
                        <Skeleton class="h-5 w-28" />
                        <Skeleton
                            v-for="row in 6"
                            :key="row"
                            class="h-4 w-full"
                        />
                    </div>
                </div>
            </UiCard>
        </template>

        <UiCard
            v-if="config.search_console_analytics"
            class="rounded-xl"
            :padding="false"
            no-shadow
        >
            <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-gray-200">
                <div>
                    <h3 class="font-medium text-gray-800">
                        Sökfrågor som leder till din webbplats
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Se vilka sökfrågor som har visat din webbplats i Google och hur många klick och exponeringar de fått.
                    </p>
                </div>
            </div>
            <div
                v-if="searchConsoleLoading"
                class="border-t border-gray-200"
            >
                <div class="grid grid-cols-[minmax(0,1fr)_5rem_7rem] gap-4 border-b border-gray-200 px-6 py-3">
                    <Skeleton class="h-3 w-36" />
                    <Skeleton class="ml-auto h-3 w-10" />
                    <Skeleton class="ml-auto h-3 w-20" />
                </div>
                <div
                    v-for="row in 5"
                    :key="row"
                    class="grid grid-cols-[minmax(0,1fr)_5rem_7rem] items-center gap-4 border-b border-gray-100 px-6 py-4 last:border-b-0"
                >
                    <Skeleton class="h-3 w-3/4" />
                    <Skeleton class="ml-auto h-3 w-8" />
                    <Skeleton class="ml-auto h-3 w-14" />
                </div>
            </div>
            <FTable
                v-else
                :columns="searchConsoleColumns"
                :rows="searchTermsRows"
                :options="{ shadow: false, emptyText: 'Inga sökfrågor att visa' }"
                :paginated="false"
                class="px-5"
            />
        </UiCard>
    </div>
</template>

<script setup>
import FSelect from '@fabriq/components/forms/FSelect.vue'
import HelpText from '@fabriq/components/forms/HelpText.vue'
import FTable from '@fabriq/components/table/FTable.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'

import StatsBox from '@fabriq/dashboard/StatsBox.vue'
import Article from '@fabriq/models/Article.js'
import File from '@fabriq/models/File.js'
import Image from '@fabriq/models/Image.js'
import Page from '@fabriq/models/Page.js'
import LineChart from './analytics/LineChart.vue'
import axios from 'axios'
import AnalyticsStats from './analytics/AnalyticsStats.vue'
import Skeleton from './components/ui/Skeleton.vue'
import { useConfigStore } from './stores'
import { route } from '@/generated/helpers/route'
import { onActivated, onMounted, ref, watch } from 'vue'
import { computed } from 'vue'
import { computedAsync } from '@vueuse/core'
import SpinIcon from '@fabriq/icons/SpinIcon.vue'
import { useFetch } from '@vueuse/core'
import { CheckIcon } from '@lucide/vue'

defineOptions({
    name: 'HomeIndex',
})

const configStore = useConfigStore()
const config = computed(() =>  configStore.config)

const analyticsPeriod = ref('7d')
const analyticsPeriods = ref([
    {
        label: 'Senaste 7 dagarna',
        value: '7d',
    },
    {
        label: 'Senaste 30 dagarna',
        value: '30d',
    },
    {
        label: 'Senaste 90 dagarna',
        value: '3m',
    },
])

const searchConsoleColumns = ref([
    {
        key: 'query',
        title: 'Vanligaste frågorna',
    },
    {
        key: 'clicks',
        title: 'Klick',
        thClasses: 'text-right',
        tdClasses: 'text-right',
    },
    {
        key: 'impressions',
        title: 'Exponeringar',
        thClasses: 'text-right',
        tdClasses: 'text-right',
    },
])

const searchTermsRows = computed(() =>  {
    return (searchConsoleData.value?.rows ?? []).map(row => ({
        query: row.keys?.[0] ?? '',
        clicks: row.clicks,
        impressions: row.impressions,
    }))
})

onActivated(async () => {
    await config.value.initiated

    if (config.value.search_console_analytics) {
        fetchSearchConsole()
    }

    if (config.value.web_analytics) {
        fetchAnalytics()
    }

    fetchSeoTodos()
})

const counts = computedAsync(async() => {
    const [ page, article, image, file ] = await Promise.all([
        Page.count(),
        Article.count(),
        Image.count(),
        File.count(),
    ])

    return {
        page: page.data.count,
        article: article.data.count,
        image: image.data.count,
        file: file.data.count,
    }
}, {})

function changeAnalyticsPeriod (period) {
    analyticsPeriod.value = period
    fetchAnalytics()
    fetchSearchConsole()
}


const {
    data: chartData,
    isFetching: analyticsLoading,
    execute: fetchAnalytics,
} = useFetch(computed(() => {
    const query = new URLSearchParams({ period: analyticsPeriod.value })

    return `${route('analytics.web-analytics')}?${query}`
})).get().json()

const {
    data: searchConsoleData,
    isFetching: searchConsoleLoading,
    execute: fetchSearchConsole,
} = useFetch(computed(() => {
    const query = new URLSearchParams({ period: analyticsPeriod.value })

    return `${route('analytics.search-console')}?${query}`
})).get().json()

const {
    data: pageTodos,
    isFetching: loadingTodos,
    execute: fetchSeoTodos,
} = useFetch(route('analytics.page-seo')).get().json()

</script>
