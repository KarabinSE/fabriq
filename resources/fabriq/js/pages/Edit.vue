<template>
    <div>
        <RefreshObjectModal>
            <template #title>
                Sidan har uppdaterats
            </template>
            <template #default="{ params }">
                <p
                    v-if="params.model"
                    class="text-sm"
                >
                    Sidan har uppdaterats av <span class="font-medium">{{ params.model.updatedByName }}</span>, därför behöver sidan laddas om.
                </p>
            </template>
        </RefreshObjectModal>
        <div>
            <UiSectionHeader>
                <div class="flex items-center gap-2 min-h-10">
                    <div
                        :class="page.published ? 'bg-green-400' : 'bg-gray-300'"
                        class="w-2 h-2 rounded-full  transition-colors"
                    />
                    {{ page.name }}
                </div>

                <template #subtitle>
                    <div class="flex items-end space-x-4">
                        <span v-if="devMode && page.locked">
                            <RouterLink
                                :to="{name: 'pages.edit', params: {id: page.template.data.source_model_id}}"
                                class="flex items-center text-sm link"
                            >
                                Redigera mall
                            </RouterLink>
                        </span>
                    </div>
                </template>
            </UiSectionHeader>

            <div>
                <FTabs
                    v-if="Object.keys(locales).length > 0"
                    @change="setLanguage"
                >
                    <FTab
                        v-for="(locale, lIndex) in locales"
                        :key="lIndex"
                        :value-key="lIndex"
                        :title="locale.native"
                        class="py-0!"
                    />
                </FTabs>

                <div class="relative flex flex-wrap-reverse items-end gap-10 @container">
                    <div class="flex-1">
                        <UiCard
                            collapsible
                            group="pages-settings"
                            sync-groups
                        >
                            <template #header>
                                Sidinställningar
                            </template>
                            <div
                                v-if="Object.keys(pageStore.activeLocaleContent).length > 0"
                                class="grid @xl/card:grid-cols-12 gap-6"
                            >
                                <FInput
                                    v-model="page.name"
                                    label="Namn"
                                    name="name"
                                    help-text="Internt namn"
                                    class="@xl/card:col-span-4"
                                />

                                <FInput
                                    v-model="pageStore.activeLocaleContent.page_title"
                                    name="*.page_title"
                                    label="Sidtitel"
                                    help-text="Visas utåt i menyer"
                                    class="@xl/card:col-span-4"
                                />

                                <FInput
                                    v-model="page.template.data.name"
                                    label="Sidtyp"
                                    name="template.data.name"
                                    disabled
                                    class="@xl/card:col-span-4"
                                />

                                <PagePaths class="@xl/card:col-span-6" />
                            </div>
                        </UiCard>

                        <div
                            v-for="(fieldGroup, group) in pageStore.filteredGroupedFields"
                            :key="'g' + group"
                        >
                            <UiCard
                                v-if="!repeaterKeys.includes(group)"
                                :group="group"
                                sync-groups
                                collapsible
                            >
                                <template #header>
                                    <h2>
                                        <span v-if="group === 'main_content'">Sidtypsegenskaper</span>
                                        <span v-else>{{ group }}</span>
                                    </h2>
                                </template>

                                <div class="grid @xl/card:grid-cols-12 gap-6">
                                    <FDynamicField
                                        v-for="(field, fieldIndex) in fieldGroup"
                                        :key="'f' + fieldIndex"
                                        v-model="pageStore.activeLocaleContent[field.key]"
                                        :class="[
                                            field.options?.classes ?? '',
                                            '@max-xl/card:col-span-full!'
                                        ]"
                                        :field
                                        :model-id="page.id"
                                    />
                                    <pre>{{ fieldGroup }}</pre>
                                </div>
                            </UiCard>
                        </div>

                        <UiCard
                            group="meta"
                            sync-groups
                            collapsible
                        >
                            <template #header>
                                <div class="flex items-center gap-3">
                                    <h3>Meta-fält</h3>
                                    <CircleExclamationIcon
                                        v-if="!metaLengthsOptimal"
                                        v-tooltip="{
                                            html: true,
                                            content: metaWarningTooltip
                                        }"
                                        class="size-4.5 text-amber-600 mt-0.5"
                                    />
                                </div>
                            </template>

                            <div
                                v-if="pageStore.metaFields"
                                class="flex flex-col @xl/card:flex-row gap-6"
                            >
                                <div class="flex flex-col gap-6 basis-3/5">
                                    <div>
                                        <div class="flex justify-between items-baseline">
                                            <FLabel>Meta-titel</FLabel>
                                            <span
                                                :class="['text-xs', metaTitleLengthColor]"
                                            >
                                                {{ pageStore.activeLocaleContent.meta_title?.length ?? 0 }} tecken
                                            </span>
                                        </div>

                                        <FInput
                                            v-model="pageStore.activeLocaleContent.meta_title"
                                            name="meta_title"
                                            help-text="Sikta på 50–60 tecken. Kortare titlar kan ge mindre utrymme i sökresultatet, längre titlar kan kapas."
                                        />
                                    </div>

                                    <div>
                                        <div class="flex justify-between items-baseline">
                                            <FLabel>Meta-beskrivning</FLabel>
                                            <span
                                                :class="['text-xs', metaDescriptionLengthColor]"
                                            >
                                                {{ pageStore.activeLocaleContent.meta_description?.length ?? 0 }} tecken
                                            </span>
                                        </div>
                                        <FInput
                                            v-model="pageStore.activeLocaleContent.meta_description"
                                            name="meta_description"
                                            help-text="Sikta på 120–160 tecken så att beskrivningen får plats och ger en tydlig sammanfattning i sökresultatet."
                                            input-type="textarea"
                                            :rows="4"
                                        />
                                    </div>
                                </div>

                                <div class="flex-1 @xl/card:min-w-xs">
                                    <FImageInput
                                        v-model="pageStore.activeLocaleContent.meta_og_image"
                                        label="Meta-bild"
                                        name="meta_og_image"
                                    />
                                    <HelpText>
                                        Välj en bild som representerar sidan när den delas i sociala medier. Inlägg med bild får fler klick.
                                    </HelpText>
                                </div>
                            </div>
                        </UiCard>

                        <BlockList
                            :key="'blocks-' + configStore.activeLocale"
                        />
                    </div>

                    <div class="@4xl:sticky top-6 w-full @4xl:max-w-sm">
                        <UiCard>
                            <div class="flex flex-col">
                                <div class="flex flex-col items-stretch gap-4">
                                    <FButton
                                        class="flex-1 px-6 py-2.5 leading-none text-sm fabriq-btn btn-link"
                                        back-button="pages.index"
                                        :click="pageStore.resetPage"
                                    >
                                        Avbryt
                                    </FButton>
                                    <FButton
                                        :click="updateContent"
                                        class="flex-1 px-6 py-2.5 leading-none text-sm fabriq-btn btn-royal whitespace-nowrap @4xl:min-w-[10rem]"
                                    >
                                        <span v-text="saveButtonText" />
                                    </FButton>
                                </div>

                                <hr class="my-5">

                                <FSwitch
                                    v-model="page.published"
                                >
                                    Publicerad
                                </FSwitch>
                            </div>
                        </UiCard>

                        <div class="flex pt-5">
                            <FButton
                                :click="openPreviewWindow"
                                spinner-color="text-royal-500"
                                class="flex-1 px-6 py-2.5 leading-none text-sm fabriq-btn btn-outline-royal bg-white"
                            >
                                Öppna förhandsgranskning
                            </FButton>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <PagePreview @save="updateContent" />
    </div>
</template>

<script setup>
import BlockList from '@fabriq/blocks/BlockList.vue'
import RefreshObjectModal from '@fabriq/components/modals/RefreshObjectModal.vue'
import PagePaths from '@fabriq/pages/PagePaths.vue'
import { usePageStore, useConfigStore } from '@fabriq/stores/index.js'

import PagePreview from './PagePreview.vue'
import CircleExclamationIcon from '@fabriq/icons/CircleExclamationIcon.vue'
import { usePreviewStore } from '@fabriq/stores/preview.js'
import { useVfm } from 'vue-final-modal'
import { toast } from '@fabriq/components/toast/toast.js'
import { useEventBus } from '@fabriq/services/eventBus'
import { onBeforeRouteLeave, useRoute } from 'vue-router'
import { computed, nextTick, onActivated, ref } from 'vue'
import { cn } from '@fabriq/helpers/utils.js'

defineOptions({ name: 'PagesEdit' })

onBeforeRouteLeave((from, to, next) =>{
    previewStore.reset()
    vfm.close('block-type-modal')
    eventBus.off('page-updated-echo', askToUpdatePage)
    next()
})

const pageStore = usePageStore()
const configStore = useConfigStore()
const route = useRoute()
const previewStore = usePreviewStore()
const vfm = useVfm()
const eventBus = useEventBus()

const pageId = ref(0)
const repeaterKeys = ref(['boxes'])

const page = computed(() => pageStore.page)
const locales = computed(() => configStore.supportedLocales)
const devMode = computed(() => configStore.devMode)
const metaTitleLengthColor = computed(() => {
    const length = pageStore.activeLocaleContent.meta_title?.length ?? 0

    if (length > 60) {
        return 'text-red-600'
    }

    if (length >= 50) {
        return 'text-green-600'
    }

    return 'text-amber-600'
})
const metaDescriptionLengthColor = computed(() => {
    const length = pageStore.activeLocaleContent.meta_description?.length ?? 0

    if (length > 160) {
        return 'text-red-600'
    }

    if (length >= 120) {
        return 'text-green-600'
    }

    return 'text-amber-600'
})
const metaLengthsOptimal = computed(() => {
    const titleLength = pageStore.activeLocaleContent.meta_title?.length ?? 0
    const descriptionLength = pageStore.activeLocaleContent.meta_description?.length ?? 0

    return titleLength >= 50 && titleLength <= 60
        && descriptionLength >= 120 && descriptionLength <= 160
        && Boolean(pageStore.activeLocaleContent.meta_og_image)
})
const metaWarningTooltip = computed(() => {
    const warnings = []
    const titleLength = pageStore.activeLocaleContent.meta_title?.length ?? 0
    const descriptionLength = pageStore.activeLocaleContent.meta_description?.length ?? 0

    if (titleLength < 50 || titleLength > 60) {
        warnings.push('Meta-titel bör vara 50–60 tecken')
    }

    if (descriptionLength < 120 || descriptionLength > 160) {
        warnings.push('Meta-beskrivning bör vara 120–160 tecken')
    }

    if (!pageStore.activeLocaleContent.meta_og_image) {
        warnings.push('Välj en meta-bild')
    }

    return warnings.join('<br>')
})

const saveButtonText = computed(() => {
    if(!page.value.published && pageStore.wasInitiallyPublished) {
        return 'Spara & avpublicera'
    }

    if(page.value.published && !pageStore.wasInitiallyPublished) {
        return 'Spara & publicera'
    }

    return 'Spara'
})

onActivated(() => {
    pageId.value = route.params.id
    eventBus.on('page-updated-echo', askToUpdatePage)
    pageStore.resetPage()
    pageStore.fetchPage(pageId.value)
    nextTick(() => {
        if (route.query.openComments) {
            eventBus.emit('open-comment-section')
        }
    })

})

function askToUpdatePage(event) {
    vfm.open('RefreshObjectModal', event)
}

async function updateContent () {
    try {
        await pageStore.update(pageId.value)
        toast.success({
            title: 'Utkastet har sparats',
        })
        eventBus.emit('page-updated')
    } catch (error) {
        console.error(error)
    }
}

function setLanguage (key) {
    configStore.setActiveLocale(key)
    nextTick(() => {
        eventBus.emit('page-updated')
    })
}

async function openPreviewWindow() {
    previewStore.showPreview()
}
</script>
