<template>
    <aside class="@4xl:sticky top-0 w-full @4xl:max-w-sm">
        <UiCard>
            <div class="flex flex-col gap-6">
                <section aria-labelledby="page-status-title">
                    <div class="flex items-end justify-between gap-4">
                        <div>
                            <h2
                                id="page-status-title"
                                class="text-sm font-semibold text-gray-900"
                            >
                                Publiceringsstatus
                            </h2>
                        </div>
                        <span
                            :class="[
                                'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                                page.published ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-gray-100 text-gray-600 ring-gray-500/10'
                            ]"
                        >
                            <span
                                :class="page.published ? 'bg-green-500' : 'bg-gray-400'"
                                class="size-1.5 rounded-full"
                            />
                            {{ page.published ? 'Publicerad' : 'Utkast' }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ page.published ? 'Sidan är synlig för besökare.' : 'Sidan är sparad som utkast.' }}
                    </p>

                    <FLabel class="mt-5 rounded-lg border border-gray-200 bg-gray-50/70 px-4 py-3 flex justify-between items-center">
                        Publicera sidan
                        <FSwitch id v-model="page.published" />
                    </FLabel>
                </section>

                <div class="flex flex-col gap-2">
                    <FButton
                        :click="updateContent"
                        class="w-full justify-center px-5 py-4 text-sm fabriq-btn btn-royal"
                    >
                        <span v-text="saveButtonText" />
                    </FButton>
                    <button
                        spinner-color="text-royal-500"
                        class="w-full justify-center px-5 py-4 text-sm fabriq-btn btn-outline-royal bg-white"
                        @click="openPreviewWindow"
                    >
                        Öppna förhandsgranskning
                    </button>
                </div>

                <div class="border-t border-gray-100 pt-4">
                    <FButton
                        back-button="pages.index"
                        :click="pageStore.resetPage"
                        class="w-full justify-center px-4 py-4 text-sm fabriq-btn btn-link"
                    >
                        Avbryt och lämna sidan
                    </FButton>
                </div>
            </div>
        </UiCard>

        <div class="p-3">
            <p class="text-gray-500 text-xs">
                Senast uppdaterad:
                <span
                    v-tooltip="formatLocalTime(page.updated_at, 'yyyy-MM-dd')"
                    class="cursor-help"
                >{{ formatLocalTime(page.updated_at, null, true) }}</span>
            </p>
        </div>

        <PagePreview @save="updateContent" />
    </aside>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FLabel from '@fabriq/components/forms/FLabel.vue'
import FSwitch from '@fabriq/components/forms/FSwitch.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'

import { toast } from '@fabriq/components/toast/toast'
import PagePreview from '@fabriq/pages/PagePreview.vue'
import { useEventBus } from '@fabriq/services/eventBus'
import { usePageStore, usePreviewStore } from '@fabriq/stores'
import { computed } from 'vue'
import { formatLocalTime } from '@fabriq/utils/formatters'

const pageStore = usePageStore()
const eventBus = useEventBus()

const page = computed(() => pageStore.page)

async function updateContent () {
    try {
        await pageStore.update(page.value.id)
        toast.success({
            title: 'Utkastet har sparats',
        })
        eventBus.emit('page-updated')
    } catch (error) {
        console.error(error)
    }
}

const previewStore = usePreviewStore()

async function openPreviewWindow () {
    previewStore.showPreview()
    // createModal(PagePreview, {
    //     onSave: updateContent,
    // })
}

const saveButtonText = computed(() => {
    if (!page.value.published && pageStore.wasInitiallyPublished) {
        return 'Spara och avpublicera'
    }

    if (page.value.published && !pageStore.wasInitiallyPublished) {
        return 'Spara och publicera'
    }

    return 'Spara ändringar'
})
</script>
