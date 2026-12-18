<template>
    <div>
        <UiSectionHeader>
            Redigera nyhet
            <template #subtitle>
                {{ article.name }}
            </template>
            <template #tools>
                <div class="space-x-4 whitespace-nowrap">
                    <FButton
                        class="px-6 py-2.5 leading-none fabriq-btn btn-link"
                        back-button="articles.index"
                    >
                        Avbryt
                    </FButton>
                    <FButton
                        class="px-6 py-2.5 leading-none fabriq-btn btn-royal"
                        :click="updateArticle"
                    >
                        Spara
                    </FButton>
                </div>
            </template>
        </UiSectionHeader>

        <Transition name="fade" mode="out-in">
            <div
                v-if="article.id"
                class="relative flex flex-col-reverse gap-6 @4xl:flex-row @4xl:items-start"
            >
                <div class="min-w-0 flex-1">
                    <UiCard>
                        <template #header>
                            Innehåll
                        </template>

                        <div class="flex flex-col gap-6">
                            <FInput
                                v-model="article.name"
                                label="Internt namn"
                                class="max-w-sm"
                                name="name"
                                rules="required"
                                placeholder="Namnet för nyheten"
                                help-text="Syns endast internt"
                            />

                            <hr>

                            <div class="flex flex- flex-wrap gap-10">
                                <div class="flex-1 basis-sm flex flex-col gap-6">
                                    <FInput
                                        v-model="article.content.title"
                                        label="Titel"
                                        name="title"
                                        rules="required"
                                        placeholder="Skriv titel här..."
                                    />

                                    <FInput
                                        v-model="article.content.preamble"
                                        label="Ingress"
                                        name="preamble"
                                        input-type="textarea"
                                        :rows="3"
                                        placeholder="Skriv en kort sammanfattning..."
                                        help-text="Visas som inledning till nyheten"
                                    />
                                </div>

                                <FImageInput
                                    v-model="article.content.image"
                                    label="Huvudbild"
                                    name="image"
                                    class="basis-2xs flex-1"
                                    :model-id="article.id"
                                />
                            </div>

                            <FEditor
                                v-model="article.content.body"
                                label="Brödtext"
                            />
                        </div>
                    </UiCard>
                </div>

                <aside class="w-full @4xl:max-w-sm">
                    <UiCard>
                        <template #header>
                            Publicering
                        </template>

                        <div class="flex flex-col gap-5">
                            <div
                                class="flex items-start justify-between gap-4 rounded-lg border border-gray-200 bg-gray-50/70 px-4 py-3"
                            >
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">
                                        Publiceringsstatus
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ article.is_published ? 'Nyheten är synlig för besökare.' : 'Nyheten är inte publicerad.' }}
                                    </p>
                                </div>
                                <span
                                    :class="[
                                        'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                                        article.is_published ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-gray-100 text-gray-600 ring-gray-500/10'
                                    ]"
                                >
                                    <span
                                        :class="article.is_published ? 'bg-green-500' : 'bg-gray-400'"
                                        class="size-1.5 rounded-full"
                                    />
                                    {{ article.is_published ? 'Publicerad' : 'Utkast' }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-4">
                                <FDatePicker
                                    v-model="article.publishes_at"
                                    label="Publiceringstid"
                                    placeholder="Välj tid"
                                    mode="date"
                                    clearable
                                    name="publishes_at"
                                />

                                <FDatePicker
                                    v-model="article.unpublishes_at"
                                    label="Avpubliceringstid"
                                    name="unpublishes_at"
                                    placeholder="Välj tid"
                                    mode="date"
                                    clearable
                                    help-text="Lämna blank för att inte att inte avpublicera"
                                />
                            </div>
                        </div>
                    </UiCard>

                    <div class="px-3 pt-3">
                        <p class="text-xs text-gray-500">
                            Senast uppdaterad:
                            <span
                                v-tooltip="formatLocalTime(article.updated_at)"
                                class="cursor-help font-medium"
                            >{{ formatLocalTime(article.updated_at, null, true) }}</span>
                        </p>
                    </div>
                </aside>
            </div>

            <div
                v-else
                key="spinner"
                class="flex justify-center items-center h-44"
            >
                <SpinIcon class="size-8 animate-spin" />
            </div>
        </Transition>
    </div>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FDatePicker from '@fabriq/components/forms/FDatePicker.vue'
import FEditor from '@fabriq/components/forms/FEditor.vue'
import FImageInput from '@fabriq/components/forms/FImageInput.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FLabel from '@fabriq/components/forms/FLabel.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { toast } from '@fabriq/components/toast/toast'
import Article from '@fabriq/models/Article.js'
import { onActivated, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { formatLocalTime } from '@fabriq/utils/formatters'

const route = useRoute()

const id = ref(0)
const article = ref({
    id: 0,
    name: '',
    publishes_at: '',
    content: {
        title: '',
        image: null,
    },
})

watch(() => article.value.unpublishes_at, (unpublishes_at) => {
    article.value.has_unpublished_time = !!unpublishes_at
})

onActivated(() => {
    id.value = route.params.id
    fetchArticle()
})

async function fetchArticle () {
    try {
        const payload = {
            params: {
                include: 'content,template',
            },
        }
        const { data } = await Article.show(route.params.id, payload)

        article.value = {
            ...data,
            content: Array.isArray(data.content) ? {
                title: '',
                image: null,
            } : data.content,
        }
    } catch (error) {
        console.error(error)
    }
}

async function updateArticle () {
    try {
        await Article.update(route.params.id, article.value)
        toast.success({
            title: 'Nyheten har uppdaterats',
        })
        fetchArticle()
    } catch (error) {
        console.error(error)
    }
}
</script>
