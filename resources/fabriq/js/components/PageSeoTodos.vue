<template>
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
                <SpinIcon v-if="loading" class="size-5 animate-spin text-royal-500" />
            </div>

            <div
                v-if="loading"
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
                v-else-if="todos?.seo?.length"
                v-auto-animate
                class="grid gap-3 p-4 @xl:grid-cols-2 @5xl:grid-cols-3 *:min-h-32 *:h-max"
            >
                <RouterLink
                    v-for="page in visibleSeoTodos"
                    :key="page.id"
                    :to="{ name: 'pages.edit', params: { id: page.id } }"
                    class="group gap-3 rounded-lg border border-gray-200 bg-white p-4 duration-50 hover:border-royal-300 hover:bg-royal-50 overflow-hidden min-w-full"
                >
                    <div class="flex min-w-0 justify-between w-full gap-2">
                        <span class="flex w-full max-w-max min-w-0 items-center gap-2">
                            <span
                                v-if="Object.keys(page.issues)?.length"
                                class="size-2 shrink-0 rounded-full"
                                :class="Object.values(page.issues).some(issue => issue.severity === 'error') ? 'bg-red-500' : 'bg-amber-400'"
                                aria-hidden="true"
                            />
                            <span class="block truncate font-medium text-gray-800">{{ page.name }}</span>
                        </span>
                        <span class="shrink-0 rounded-full bg-gold-500 px-2.5 py-1 h-max text-xs/tight font-semibold text-white">Lägg till SEO</span>
                    </div>

                    <div class="mt-3 min-w-0 flex-1 space-y-2">
                        <ul
                            v-if="Object.keys(page.issues ?? {}).length"
                            class="gap-1.5 space-y-2"
                        >
                            <li
                                v-for="issue in page.issues"
                                :key="issue.message"
                                class="max-w-max w-full rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600"
                            >
                                {{ issue.message }}
                            </li>
                        </ul>
                    </div>
                </RouterLink>

                <button
                    v-if="todos.seo.length > 6"
                    type="button"
                    class="flex min-h-24 flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-royal-300 bg-royal-50/50 p-4 text-center duration-50 hover:border-royal-500 hover:bg-royal-50"
                    @click="showAllSeoTodos = !showAllSeoTodos"
                >
                    <span class="font-semibold text-royal-700">
                        {{ showAllSeoTodos ? 'Visa färre' : 'Visa alla sidor' }}
                    </span>
                    <span class="text-sm text-gray-500">
                        {{ showAllSeoTodos ? 'Visa bara de första 5' : `+${todos.seo.length - 5} sidor saknar SEO` }}
                    </span>
                </button>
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
</template>

<script setup>
import { onActivated } from 'vue'
import { computed, ref } from 'vue'
import { useFetch } from '@vueuse/core'
import { CheckIcon } from '@lucide/vue'
import SpinIcon from '@fabriq/icons/SpinIcon.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import Skeleton from './ui/Skeleton.vue'
import { route } from '@/generated/helpers/route'

const {
    data: todos,
    isFetching: loading,
    execute: fetchTodos,
} = useFetch(route('analytics.page-seo')).get().json()

const showAllSeoTodos = ref(false)
const visibleSeoTodos = computed(() => {
    if (todos.value?.seo?.length > 6 && !showAllSeoTodos.value) {
        return todos.value.seo.slice(0, 5)
    }

    return todos.value?.seo ?? []
})

onActivated(() => fetchTodos())
</script>
